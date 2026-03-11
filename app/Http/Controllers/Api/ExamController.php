<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ExamSession;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExamController extends Controller
{
    public function start(Request $request)
    {
        $request->validate([
            'category_id' => 'required|exists:categories,id',
            'total_questions' => 'required|integer|min:5'
        ]);

        $user = $request->user();
        $categoryId = $request->category_id;
        $totalQuestions = $request->total_questions;

        $activeSession = ExamSession::where('user_id', $user->id)
            ->where('category_id', $categoryId)
            ->where('status', 'in_progress')
            ->first();

        if ($activeSession) {
            $questions = $activeSession->questions()->with('options')->get();

            return response()->json([
                'message' => 'Resuming active exam session',
                'data' => [
                    'exam_session_id' => $activeSession->id,
                    'questions' => $questions
                ]
            ], 200);
        }

        DB::beginTransaction();
        try {
            $session = ExamSession::create([
                'user_id' => $user->id,
                'category_id' => $categoryId,
                'total_questions' => $totalQuestions,
                'status' => 'in_progress',
                'started_at' => now(),
            ]);

            $allQuestions = Question::where('category_id', $categoryId)->get();

            if ($allQuestions->count() < $totalQuestions) {
                return response()->json(['message' => 'Bank soal tidak mencukupi di kategori ini'], 400);
            }

            $shuffledQuestions = $allQuestions->shuffle()->take($totalQuestions);

            $pivotData = [];
            $orderNum = 1;
            foreach ($shuffledQuestions as $question) {
                $pivotData[$question->id] = ['order_num' => $orderNum];
                $orderNum++;
            }

            $session->questions()->attach($pivotData);

            DB::commit();

            $questionsToReturn = $session->questions()->with('options')->get();

            return response()->json([
                'message' => 'Exam started successfully',
                'data' => [
                    'exam_session_id' => $session->id,
                    'questions' => $questionsToReturn
                ]
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Terjadi kesalahan sistem saat memulai ujian',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function submit(Request $request)
    {
        $request->validate([
            'exam_session_id' => 'required|exists:exam_sessions,id',
            'answers' => 'required|array',
            'answers.*.question_id' => 'required|exists:questions,id',
            'answers.*.selected_option_id' => 'nullable|exists:options,id',
        ]);

        $user = $request->user();

        $session = ExamSession::where('id', $request->exam_session_id)
            ->where('user_id', $user->id)
            ->first();

        if (!$session) {
            return response()->json(['message' => 'Sesi ujian tidak ditemukan atau bukan milik Anda.'], 403);
        }

        if ($session->status === 'completed') {
            return response()->json(['message' => 'Sesi ujian ini sudah disubmit sebelumnya.'], 400);
        }

        $validQuestionIds = $session->questions()->pluck('questions.id')->toArray();

        $correctAnswersCount = 0;
        $answersToInsert = [];

        DB::beginTransaction();
        try {
            // 4. PROSES PENCOCOKAN JAWABAN (Zero Trust Frontend)
            foreach ($request->answers as $answer) {
                if (!in_array($answer['question_id'], $validQuestionIds)) {
                    continue;
                }

                $isCorrect = false;

                if ($answer['selected_option_id']) {
                    $option = \App\Models\Option::where('id', $answer['selected_option_id'])
                        ->where('question_id', $answer['question_id'])
                        ->first();

                    if ($option && $option->is_correct) {
                        $isCorrect = true;
                        $correctAnswersCount++;
                    }
                }

                $answersToInsert[] = [
                    'exam_session_id' => $session->id,
                    'question_id' => $answer['question_id'],
                    'option_id' => $answer['selected_option_id'],
                    'is_correct' => $isCorrect,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            \App\Models\ExamAnswer::insert($answersToInsert);

            $totalQuestions = $session->total_questions;
            $score = ($totalQuestions > 0) ? round(($correctAnswersCount / $totalQuestions) * 100) : 0;

            $session->update([
                'status' => 'completed',
                'score' => $score,
                'finished_at' => now(),
            ]);

            $pointsEarned = $correctAnswersCount * 10;
            $user->increment('total_points', $pointsEarned);

            DB::commit();

            return response()->json([
                'message' => 'Ujian berhasil disubmit dan diselesaikan.',
                'data' => [
                    'score' => $score,
                    'correct_answers' => $correctAnswersCount,
                    'wrong_answers' => $totalQuestions - $correctAnswersCount,
                    'points_earned' => $pointsEarned,
                    'total_points_now' => $user->total_points,
                    'level_now' => $user->level
                ]
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Terjadi kesalahan sistem saat memproses jawaban',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function result(Request $request, $exam_session_id)
    {
        $user = $request->user();

        $session = ExamSession::with('category')
            ->where('id', $exam_session_id)
            ->where('user_id', $user->id)
            ->first();

        if (!$session) {
            return response()->json(['message' => 'Sesi ujian tidak ditemukan atau bukan milik Anda.'], 404);
        }

        if ($session->status !== 'completed') {
            return response()->json(['message' => 'Ujian belum selesai. Hasil belum bisa dilihat.'], 403);
        }

        $studentAnswers = \App\Models\ExamAnswer::where('exam_session_id', $session->id)
            ->pluck('option_id', 'question_id') // Format: [question_id => selected_option_id]
            ->toArray();

        $questions = $session->questions()->with('options')->get();

        $questions->each(function ($question) {
            $question->options->makeVisible('is_correct');
        });

        $totalQuestions = $session->total_questions;
        $correctAnswers = \App\Models\ExamAnswer::where('exam_session_id', $session->id)
            ->where('is_correct', true)
            ->count();

        return response()->json([
            'message' => 'Data hasil ujian berhasil diambil.',
            'data' => [
                'summary' => [
                    'category_name' => $session->category->name,
                    'score' => $session->score,
                    'correct_answers' => $correctAnswers,
                    'wrong_answers' => $totalQuestions - $correctAnswers,
                    'started_at' => $session->started_at->format('Y-m-d H:i:s'),
                    'finished_at' => $session->finished_at->format('Y-m-d H:i:s'),
                ],
                'student_answers_map' => $studentAnswers,
                'questions_and_feedback' => $questions
            ]
        ], 200);
    }
}
