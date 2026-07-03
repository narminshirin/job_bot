<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vacancies', function (Blueprint $table) {
            // Texnologiya kateqoriyası: php | java | null. AZ bazarı bölməsini
            // (yalnız PHP və Java elanları) qidalandırır. Qlobal remote axını
            // dəyişmir — bu sahə yalnız zənginləşdirmədir.
            $table->string('category', 8)->nullable()->after('relevant');

            // AZ bazarı sorğusu: is_az_related + category (php/java) üzrə filtrlər.
            $table->index(['is_az_related', 'category'], 'vacancies_az_market_idx');
        });
    }

    public function down(): void
    {
        Schema::table('vacancies', function (Blueprint $table) {
            $table->dropIndex('vacancies_az_market_idx');
            $table->dropColumn('category');
        });
    }
};
