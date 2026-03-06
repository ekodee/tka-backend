<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseQuestion;
use App\Models\StudentAnswer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LearningController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $my_courses = $user->courses()->with('category')->orderBy('id', 'desc')->get();

        foreach ($my_courses as $course) {
            $totalQuestionsCount = $course->questions()->count();

            $answerQuestionsCount = StudentAnswer::where('user_id', $user->id)
                ->whereHas('question', function ($query) use ($course) {
                    $query->where('course_id', $course->id);
                })->distinct()->count('course_question_id');

            if ($answerQuestionsCount < $totalQuestionsCount) {
                $firstUnansweredQuestion = CourseQuestion::where('course_id', $course->id)
                    ->whereNotIn('id', function ($query) use ($user) {
                        $query->select('course_question_id')->from('student_answers')->where('user_id', $user->id);
                    })->orderBy('id', 'asc')->first();

                $course->nextQuestionId = $firstUnansweredQuestion ? $firstUnansweredQuestion->id : null;
            } else {
                $course->nextQuestionId = null;
            }
        }


        return view('student.courses.index', compact('my_courses'));
    }

    // public function learning(Course $course, CourseQuestion $question = null)
    // {
    //     $user = Auth::user();

    //     $isEnrolled = $user->courses()->where('course_id', $course->id)->exists();

    //     if (!$isEnrolled) {
    //         // abort(404);
    //         dd('DETEKTIF 1: User terdeteksi belum terdaftar di course ini!');
    //     }

    //     $currentQuestion = CourseQuestion::where('course_id', $course->id)->where('id', $question)->firstOrFail();
    //     return view('student.courses.learning', compact(['course', 'question' => $currentQuestion]));
    // }

    public function learning(Course $course, CourseQuestion $question = null)
    {
        $user = Auth::user();

        // 1. Cek apakah user terdaftar di course ini
        $isEnrolled = $user->courses->contains($course->id);

        if (!$isEnrolled) {
            abort(404, 'Anda belum terdaftar di course ini.');
        }

        // 2. Jika URL tidak membawa ID soal (Klik tombol "Start Test" awal)
        if (!$question || !$question->id) {
            // Cari pertanyaan yang belum dijawab
            $firstUnansweredQuestion = CourseQuestion::where('course_id', $course->id)
                ->whereNotIn('id', function ($query) use ($user) {
                    $query->select('course_question_id')->from('student_answers')->where('user_id', $user->id);
                })->orderBy('id', 'asc')->first();

            // Jika semua sudah dijawab, lempar ke halaman Finished
            if (!$firstUnansweredQuestion) {
                return redirect()->route('dashboard.learning.finished.course', $course->id);
            }

            // Redirect ke soal yang belum dijawab
            return redirect()->route('dashboard.learning.course', [
                'course' => $course->id,
                'question' => $firstUnansweredQuestion->id
            ]);
        }

        // 3. Pastikan ID pertanyaan sesuai dengan ID course
        if ($question->course_id !== $course->id) {
            abort(404, 'Pertanyaan tidak cocok dengan Course.');
        }

        // 4. Tampilkan halaman
        return view('student.courses.learning', compact('course', 'question'));
    }

    public function learning_finished(Course $course)
    {
        return view('student.courses.learning_finished', compact('course'));
    }

    public function learning_rapport(Course $course)
    {

        $userId = Auth::id();

        $studentAnswers = StudentAnswer::with('question')
            ->whereHas('question', function ($query) use ($course) {
                $query->where('course_id', $course->id);
            })->where('user_id', $userId)->get();

        $totalQuestion = CourseQuestion::where('course_id', $course->id)->count();

        $correctAnswerCount = $studentAnswers->where('answer', 'correct')->count();

        $passed = $correctAnswerCount == $totalQuestion;

        return view('student.courses.learning_rapport', compact(['course', 'studentAnswers', 'passed', 'totalQuestion', 'correctAnswerCount']));
    }
}
