<?php

namespace App\Model\Pyq;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PyqPaper extends Model
{
    protected $table = 'pyq_papers';

    protected $fillable = [
        'exam_id',
        'year',
        'session_label',
        'title',
        'source_file_path',
    ];

    protected $casts = [
        'year' => 'integer',
    ];

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(PyqQuestion::class, 'pyq_paper_id');
    }
}
