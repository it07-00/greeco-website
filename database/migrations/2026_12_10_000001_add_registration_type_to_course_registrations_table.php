<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_registrations', function (Blueprint $table) {
            $table->string('registration_type', 20)->default('company')->after('code');
            $table->string('company_name')->nullable()->change();
            $table->text('company_address')->nullable()->change();
            $table->string('tax_code', 50)->nullable()->change();
            $table->string('invoice_email')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('course_registrations', function (Blueprint $table) {
            $table->dropColumn('registration_type');
        });
    }
};
