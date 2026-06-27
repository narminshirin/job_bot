<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vacancies', function (Blueprint $table) {
            $table->string('english_level', 16)->nullable()->after('seniority');
            $table->unsignedInteger('salary_min')->nullable()->after('salary');
            $table->timestamp('posted_at')->nullable()->after('salary_min');
            $table->index('posted_at', 'vacancies_posted_at_idx');
        });
    }

    public function down(): void
    {
        Schema::table('vacancies', function (Blueprint $table) {
            $table->dropIndex('vacancies_posted_at_idx');
            $table->dropColumn(['english_level', 'salary_min', 'posted_at']);
        });
    }
};
