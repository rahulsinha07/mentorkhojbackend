<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFollowupFieldsToDemoBookingsTable extends Migration
{
    public function up(): void
    {
        Schema::table('demo_bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('demo_bookings', 'last_followup_at')) {
                $table->timestamp('last_followup_at')->nullable()->after('last_communication_at');
            }
            if (!Schema::hasColumn('demo_bookings', 'followup_count')) {
                $table->unsignedInteger('followup_count')->default(0)->after('last_followup_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('demo_bookings', function (Blueprint $table) {
            if (Schema::hasColumn('demo_bookings', 'followup_count')) {
                $table->dropColumn('followup_count');
            }
            if (Schema::hasColumn('demo_bookings', 'last_followup_at')) {
                $table->dropColumn('last_followup_at');
            }
        });
    }
}
