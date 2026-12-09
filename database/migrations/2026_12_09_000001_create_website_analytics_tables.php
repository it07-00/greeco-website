<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_page_views', function (Blueprint $table): void {
            $table->id();
            $table->date('visited_date')->index();
            $table->string('path', 255)->index();
            $table->string('page_title', 255)->nullable();
            $table->string('locale', 5)->default('vi');
            $table->string('visitor_hash', 64)->index();
            $table->string('device_type', 16)->default('desktop');
            $table->string('referrer_host', 191)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['visited_date', 'path']);
            $table->index(['visited_date', 'visitor_hash']);
        });

        Schema::create('website_cta_clicks', function (Blueprint $table): void {
            $table->id();
            $table->date('clicked_date')->index();
            $table->string('cta_type', 40)->index();
            $table->string('cta_label', 191);
            $table->string('target_url', 500)->nullable();
            $table->string('source_path', 255)->index();
            $table->string('locale', 5)->default('vi');
            $table->string('visitor_hash', 64)->nullable();
            $table->string('device_type', 16)->default('desktop');
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['clicked_date', 'cta_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_cta_clicks');
        Schema::dropIfExists('website_page_views');
    }
};
