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
        Schema::table('vacancies', function (Blueprint $table) {
            // İş rejimi: remote | hybrid | onsite | unknown. Yalnız remote saxlanılır.
            $table->string('workplace_type', 16)->default('unknown')->after('remote');
            // Remote coğrafi uyğunluq: worldwide | emea | europe | specific_countries | unknown.
            $table->string('remote_eligibility', 20)->default('unknown')->after('workplace_type');
            // Azərbaycandan remote işləməyə uyğundurmu.
            $table->boolean('is_available_for_azerbaijan')->default(false)->after('remote_eligibility');
            // Coğrafi məhdudiyyət qeyri-müəyyəndir — əl ilə baxılmalıdır.
            $table->boolean('needs_review')->default(false)->after('is_available_for_azerbaijan');

            $table->index(['is_available_for_azerbaijan', 'needs_review'], 'vacancies_az_availability_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vacancies', function (Blueprint $table) {
            $table->dropIndex('vacancies_az_availability_idx');
            $table->dropColumn([
                'workplace_type',
                'remote_eligibility',
                'is_available_for_azerbaijan',
                'needs_review',
            ]);
        });
    }
};
