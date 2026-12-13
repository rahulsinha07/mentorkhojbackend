<?php

namespace App\Model\Pyq;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    protected $table = 'exams';

    protected $fillable = [
        'name',
        'slug',
        'is_enabled',
        'sort_order',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function subjects(): HasMany
    {
        return $this->hasMany(PyqSubject::class);
    }

    public function papers(): HasMany
    {
        return $this->hasMany(PyqPaper::class);
    }

    public function access(): HasMany
    {
        return $this->hasMany(StudentPyqAccess::class);
    }
}
