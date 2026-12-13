<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePyqQuestionFlagsTable extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pyq_question_flags')) {
            Schema::create('pyq_question_flags', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('pyq_question_id');
                $table->unsignedBigInteger('mentor_id');
                $table->string('reason', 32);
                $table->text('note')->nullable();
                $table->string('status', 16)->default('open');
                $table->unsignedBigInteger('resolved_by_admin_id')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();

                $table->foreign('pyq_question_id')->references('id')->on('pyq_questions')->cascadeOnDelete();
                $table->foreign('mentor_id')->references('id')->on('mentors')->cascadeOnDelete();
                $table->index(['status', 'id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pyq_question_flags');
    }
}
