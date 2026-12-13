<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePyqTables extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('exams')) {
            Schema::create('exams', function (Blueprint $table) {
                $table->id();
                $table->string('name', 64);
                $table->string('slug', 64)->unique();
                $table->boolean('is_enabled')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('pyq_subjects')) {
            Schema::create('pyq_subjects', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('exam_id');
                $table->string('name', 64);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();

                $table->foreign('exam_id')->references('id')->on('exams')->cascadeOnDelete();
                $table->index('exam_id');
            });
        }

        if (!Schema::hasTable('pyq_topics')) {
            Schema::create('pyq_topics', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('pyq_subject_id');
                $table->string('name', 128);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();

                $table->foreign('pyq_subject_id')->references('id')->on('pyq_subjects')->cascadeOnDelete();
                $table->index('pyq_subject_id');
            });
        }

        if (!Schema::hasTable('pyq_papers')) {
            Schema::create('pyq_papers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('exam_id');
                $table->unsignedSmallInteger('year');
                $table->string('session_label', 64)->nullable();
                $table->string('title', 191);
                $table->string('source_file_path', 255)->nullable();
                $table->timestamps();

                $table->foreign('exam_id')->references('id')->on('exams')->cascadeOnDelete();
                $table->index(['exam_id', 'year']);
            });
        }

        if (!Schema::hasTable('pyq_questions')) {
            Schema::create('pyq_questions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('pyq_paper_id');
                $table->unsignedBigInteger('pyq_subject_id');
                $table->unsignedBigInteger('pyq_topic_id');
                $table->unsignedInteger('question_number')->nullable();
                $table->text('question_text');
                $table->string('question_image_path', 255)->nullable();
                $table->json('options')->nullable();
                $table->string('correct_answer', 255)->nullable();
                $table->text('explanation')->nullable();
                $table->decimal('marks', 5, 2)->nullable();
                $table->string('difficulty', 16)->nullable();
                $table->timestamps();

                $table->foreign('pyq_paper_id')->references('id')->on('pyq_papers')->cascadeOnDelete();
                $table->foreign('pyq_subject_id')->references('id')->on('pyq_subjects')->cascadeOnDelete();
                $table->foreign('pyq_topic_id')->references('id')->on('pyq_topics')->cascadeOnDelete();
                $table->index(['pyq_topic_id', 'pyq_paper_id']);
            });
        }

        if (!Schema::hasTable('student_pyq_access')) {
            Schema::create('student_pyq_access', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('exam_id');
                $table->unsignedBigInteger('granted_by_admin_id')->nullable();
                $table->text('notes')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamp('granted_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'exam_id'], 'student_pyq_access_user_exam_unique');
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                $table->foreign('exam_id')->references('id')->on('exams')->cascadeOnDelete();
                $table->index('exam_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_pyq_access');
        Schema::dropIfExists('pyq_questions');
        Schema::dropIfExists('pyq_papers');
        Schema::dropIfExists('pyq_topics');
        Schema::dropIfExists('pyq_subjects');
        Schema::dropIfExists('exams');
    }
}
