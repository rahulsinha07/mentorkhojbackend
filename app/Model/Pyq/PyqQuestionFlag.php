<?php

namespace App\Model\Pyq;

use App\Model\Mentor\Mentor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PyqQuestionFlag extends Model
{
    protected $table = 'pyq_question_flags';

    protected $fillable = [
        'pyq_question_id',
        'mentor_id',
        'reason',
        'note',
        'status',
        'resolved_by_admin_id',
        'resolved_at',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];

    public function question(): BelongsTo
    {
        return $this->belongsTo(PyqQuestion::class, 'pyq_question_id');
    }

    public function mentor(): BelongsTo
    {
        return $this->belongsTo(Mentor::class);
    }
}
