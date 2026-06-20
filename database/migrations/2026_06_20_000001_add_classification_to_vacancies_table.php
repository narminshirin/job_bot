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
            // PHP/Laravel fokusuna uyğundurmu (qeyri-PHP / Symfony-only / Magento / Moodle / CakePHP xaric).
            $table->boolean('relevant')->default(true)->after('source');
            // Tam remote elandırmı.
            $table->boolean('remote')->default(false)->after('relevant');
            // Vəzifə səviyyəsi: senior | mid | junior | unknown.
            $table->string('seniority', 16)->default('unknown')->after('remote');
            // Sıralama balı: Senior/Mid Laravel + remote + USD/EUR yuxarı.
            $table->unsignedSmallInteger('priority_score')->default(0)->after('seniority');

            $table->index(['relevant', 'remote', 'priority_score'], 'vacancies_relevance_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vacancies', function (Blueprint $table) {
            $table->dropIndex('vacancies_relevance_idx');
            $table->dropColumn(['relevant', 'remote', 'seniority', 'priority_score']);
        });
    }
};
