<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMentorBookingCancellationsTable extends Migration
{
    public function up(): void
    {
        Schema::create('mentor_booking_cancellations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('mentor_booking_id');
            $table->unsignedBigInteger('cancelled_by_admin_id')->nullable();
            $table->text('reason')->nullable();
            $table->string('resolved_as', 32)->nullable(); // 'refund' | 'reassign'
            $table->unsignedBigInteger('resolved_by_admin_id')->nullable();
            $table->unsignedBigInteger('refund_wallet_transaction_id')->nullable();
            $table->unsignedBigInteger('reassigned_to_booking_id')->nullable();
            $table->decimal('reversed_mentor_net', 10, 2)->nullable();
            $table->text('resolution_note')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->foreign('mentor_booking_id')->references('id')->on('mentor_bookings')->cascadeOnDelete();
            $table->foreign('reassigned_to_booking_id')->references('id')->on('mentor_bookings')->nullOnDelete();
            $table->index('resolved_as');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mentor_booking_cancellations');
    }
}
