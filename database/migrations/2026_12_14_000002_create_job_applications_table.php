<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_posting_id')->constrained('job_postings')->cascadeOnDelete();
            $table->string('full_name');
            $table->string('birth_date', 50)->nullable();
            $table->string('gender', 40)->nullable();
            $table->string('email');
            $table->string('phone', 30);
            $table->string('address')->nullable();
            $table->string('cv_path');
            $table->string('status', 30)->default('new'); // new | reviewing | interviewed | hired | rejected
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_applications');
    }
};
