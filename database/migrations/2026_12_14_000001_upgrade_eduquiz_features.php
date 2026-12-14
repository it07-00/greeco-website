<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('eduquiz_participants', function (Blueprint $table) {
            $table->string('job_title', 150)->nullable()->after('phone');
            $table->string('company', 150)->nullable()->after('job_title');
            $table->timestamp('consent_accepted_at')->nullable()->after('company');
        });

        Schema::table('eduquiz_sessions', function (Blueprint $table) {
            $table->string('company_name', 150)->nullable()->after('course_title');
            $table->string('company_logo', 255)->nullable()->after('company_name');
        });

        Schema::table('eduquiz_settings', function (Blueprint $table) {
            $table->text('privacy_agreement')->nullable()->after('retention_days');
        });
    }

    public function down(): void
    {
        Schema::table('eduquiz_participants', function (Blueprint $table) {
            $table->dropColumn(['job_title', 'company', 'consent_accepted_at']);
        });

        Schema::table('eduquiz_sessions', function (Blueprint $table) {
            $table->dropColumn(['company_name', 'company_logo']);
        });

        Schema::table('eduquiz_settings', function (Blueprint $table) {
            $table->dropColumn(['privacy_agreement']);
        });
    }
};
