<?php

namespace App\Model\Pyq;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PyqSubject extends Model
{
    protected $table = 'pyq_subjects';

    protected $fillable = [
        'exam_id',
        'name',
        'sort_order',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function topics(): HasMany
    {
        return $this->hasMany(PyqTopic::class);
    }
}
