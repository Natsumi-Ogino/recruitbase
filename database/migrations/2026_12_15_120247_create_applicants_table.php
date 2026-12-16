<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('applicants', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('name_kana', 100);
            $table->string('email', 254)->unique();
            $table->string('phone', 30)->nullable();
            $table->string('university', 150)->nullable();
            $table->string('faculty', 150)->nullable();
            $table->foreignId('job_position_id')->constrained()->restrictOnUpdate()->restrictOnDelete();
            $table->date('application_date')->index();
            $table->foreignId('status_id')->constrained()->restrictOnUpdate()->restrictOnDelete();
            $table->date('interview_date')->nullable()->index();
            $table->text('notes')->nullable();
            $table->unsignedInteger('lock_version')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index('deleted_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('applicants');
    }
};
