<?php

namespace App\Model\Pyq;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PyqTopic extends Model
{
    protected $table = 'pyq_topics';

    protected $fillable = [
        'pyq_subject_id',
        'name',
        'sort_order',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public function subject(): BelongsTo
    {
        return $this->belongsTo(PyqSubject::class, 'pyq_subject_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(PyqQuestion::class, 'pyq_topic_id');
    }
}
