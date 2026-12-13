<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPyqAccessEnabledToMentors extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('mentors', 'pyq_access_enabled')) {
            Schema::table('mentors', function (Blueprint $table) {
                $table->boolean('pyq_access_enabled')->default(false)->after('is_featured');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('mentors', 'pyq_access_enabled')) {
            Schema::table('mentors', function (Blueprint $table) {
                $table->dropColumn('pyq_access_enabled');
            });
        }
    }
}
