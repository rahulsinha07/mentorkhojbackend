<?php

namespace App\Model\Pyq;

use App\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentPyqAccess extends Model
{
    protected $table = 'student_pyq_access';

    protected $fillable = [
        'user_id',
        'exam_id',
        'granted_by_admin_id',
        'notes',
        'is_active',
        'granted_at',
        'expires_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'granted_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function isCurrentlyActive(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        return !$this->expires_at || $this->expires_at->isFuture();
    }
}
