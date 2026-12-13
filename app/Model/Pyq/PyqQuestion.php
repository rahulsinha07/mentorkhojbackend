<?php

namespace App\Model\Pyq;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PyqQuestion extends Model
{
    protected $table = 'pyq_questions';

    protected $fillable = [
        'pyq_paper_id',
        'pyq_subject_id',
        'pyq_topic_id',
        'question_number',
        'question_text',
        'question_image_path',
        'options',
        'correct_answer',
        'explanation',
        'marks',
        'difficulty',
    ];

    protected $casts = [
        'question_number' => 'integer',
        'options' => 'array',
        'marks' => 'float',
    ];

    public function paper(): BelongsTo
    {
        return $this->belongsTo(PyqPaper::class, 'pyq_paper_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(PyqSubject::class, 'pyq_subject_id');
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(PyqTopic::class, 'pyq_topic_id');
    }
}
