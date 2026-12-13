<?php

namespace App\CentralLogics;

use App\Model\Pyq\StudentPyqAccess;
use App\User;
use Illuminate\Support\Facades\DB;

class PyqAccessLogic
{
    /**
     * Grant (or renew) PYQ access for one student across several exams at once.
     *
     * @param  int[]  $examIds
     * @return StudentPyqAccess[]
     */
    public static function grant(
        User $student,
        array $examIds,
        int $validityValue,
        string $validityUnit,
        ?string $notes,
        ?int $adminId
    ): array {
        if (empty($examIds)) {
            throw new \InvalidArgumentException('Select at least one exam.');
        }
        if ($validityValue < 1) {
            throw new \InvalidArgumentException('Validity must be at least 1.');
        }
        if (! in_array($validityUnit, ['days', 'months'], true)) {
            throw new \InvalidArgumentException('Validity unit must be days or months.');
        }

        return DB::transaction(function () use ($student, $examIds, $validityValue, $validityUnit, $notes, $adminId) {
            $now = now();
            $expiresAt = $validityUnit === 'days'
                ? $now->copy()->addDays($validityValue)
                : $now->copy()->addMonths($validityValue);
            $rows = [];

            foreach (array_unique($examIds) as $examId) {
                $access = StudentPyqAccess::query()
                    ->where('user_id', $student->id)
                    ->where('exam_id', $examId)
                    ->lockForUpdate()
                    ->first();

                $attributes = [
                    'granted_by_admin_id' => $adminId,
                    'notes' => $notes,
                    'is_active' => true,
                    'granted_at' => $now,
                    'expires_at' => $expiresAt,
                ];

                if ($access) {
                    $access->update($attributes);
                } else {
                    $access = StudentPyqAccess::create($attributes + [
                        'user_id' => $student->id,
                        'exam_id' => $examId,
                    ]);
                }

                $rows[] = $access;
            }

            return $rows;
        });
    }

    public static function hasAccess(int $userId, int $examId): bool
    {
        return StudentPyqAccess::query()
            ->where('user_id', $userId)
            ->where('exam_id', $examId)
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->exists();
    }
}
