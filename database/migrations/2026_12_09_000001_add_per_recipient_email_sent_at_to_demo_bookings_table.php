<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The old shared email_sent_at was set when EITHER the student or the admin
 * email succeeded, which then skipped BOTH on any retry -- so a student
 * whose email failed while the admin alert went through could never get a
 * confirmation. Split tracking per recipient like mentor bookings already do.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demo_bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('demo_bookings', 'email_student_sent_at')) {
                $table->timestamp('email_student_sent_at')->nullable()->after('email_sent_at');
            }
            if (!Schema::hasColumn('demo_bookings', 'email_admin_sent_at')) {
                $table->timestamp('email_admin_sent_at')->nullable()->after('email_student_sent_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('demo_bookings', function (Blueprint $table) {
            if (Schema::hasColumn('demo_bookings', 'email_student_sent_at')) {
                $table->dropColumn('email_student_sent_at');
            }
            if (Schema::hasColumn('demo_bookings', 'email_admin_sent_at')) {
                $table->dropColumn('email_admin_sent_at');
            }
        });
    }
};
