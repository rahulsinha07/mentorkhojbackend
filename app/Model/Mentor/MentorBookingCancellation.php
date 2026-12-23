<?php

namespace App\Model\Mentor;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MentorBookingCancellation extends Model
{
    protected $table = 'mentor_booking_cancellations';

    protected $casts = [
        'reversed_mentor_net' => 'float',
        'resolved_at' => 'datetime',
    ];

    protected $fillable = [
        'mentor_booking_id',
        'cancelled_by_admin_id',
        'reason',
        'resolved_as',
        'resolved_by_admin_id',
        'refund_wallet_transaction_id',
        'reassigned_to_booking_id',
        'reversed_mentor_net',
        'resolution_note',
        'resolved_at',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(MentorBooking::class, 'mentor_booking_id');
    }

    public function reassignedToBooking(): BelongsTo
    {
        return $this->belongsTo(MentorBooking::class, 'reassigned_to_booking_id');
    }

    public function cancelledByAdmin(): BelongsTo
    {
        return $this->belongsTo(\App\Model\Admin::class, 'cancelled_by_admin_id');
    }

    public function isResolved(): bool
    {
        return (bool) $this->resolved_at;
    }
}
