<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamSession extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    // Casts digunakan agar format tanggal dan status terbaca dengan baik di frontend
    protected $casts = [
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'score' => 'integer',
        'total_questions' => 'integer'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    // Mengambil daftar soal yang sudah DIKUNCI (di-random) untuk sesi ini
    public function questions()
    {
        return $this->belongsToMany(Question::class, 'exam_session_questions')
                    ->withPivot('order_num')
                    ->orderBy('exam_session_questions.order_num', 'asc') // Pastikan urutan selalu sama
                    ->withTimestamps();
    }

    // Mengambil rekaman jawaban user di sesi ini
    public function answers()
    {
        return $this->hasMany(ExamAnswer::class);
    }
}