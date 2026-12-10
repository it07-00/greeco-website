<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qa_questions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('sender_name', 191);
            $table->string('company_name', 191)->nullable();
            $table->string('industrial_park', 191)->nullable();
            $table->string('email', 191)->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('topic', 64)->default('general');
            $table->string('title', 255);
            $table->text('question');
            $table->longText('answer')->nullable();
            $table->string('answered_by', 191)->nullable();
            $table->timestamp('answered_at')->nullable();
            $table->string('status', 30)->default('pending');
            $table->boolean('is_public')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('views_count')->default(0);
            $table->text('admin_notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'is_public']);
            $table->index(['topic', 'is_public']);
            $table->index('industrial_park');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qa_questions');
    }
};
