<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class ExamSessionQuestion extends Pivot
{
    protected $table = 'exam_session_questions';
    protected $guarded = ['id'];
}
