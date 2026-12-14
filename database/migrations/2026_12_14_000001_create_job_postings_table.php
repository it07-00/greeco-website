<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_postings', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('title_en')->nullable();
            $table->string('slug')->unique();
            $table->string('status', 20)->default('open'); // open | closed
            $table->string('quantity', 30)->nullable();
            $table->date('deadline')->nullable();
            $table->string('salary')->nullable();
            $table->string('work_type')->nullable();
            $table->string('experience')->nullable();
            $table->string('gender', 60)->nullable();
            $table->string('education')->nullable();
            $table->string('department')->nullable();
            $table->string('location')->nullable();
            $table->longText('description')->nullable();
            $table->longText('requirements')->nullable();
            $table->longText('benefits')->nullable();
            $table->string('application_form_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_postings');
    }
};
