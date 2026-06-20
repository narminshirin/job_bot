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
            $table->boolean('viewed')->default(false)->after('sent');
            $table->timestamp('viewed_at')->nullable()->after('viewed');
            $table->boolean('applied')->default(false)->after('viewed_at');
            $table->timestamp('applied_at')->nullable()->after('applied');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vacancies', function (Blueprint $table) {
            $table->dropColumn(['viewed', 'viewed_at', 'applied', 'applied_at']);
        });
    }
};
