<?php

use App\Services\JobFingerprintService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1) Add columns (fingerprint nullable so we can backfill before indexing).
        Schema::table('vacancies', function (Blueprint $table) {
            $table->string('fingerprint', 32)->nullable()->after('source');
            $table->boolean('is_az_related')->default(false)->after('is_available_for_azerbaijan');
        });

        // 2) Backfill fingerprints for existing rows using the canonical formula.
        $fingerprints = new JobFingerprintService();

        DB::table('vacancies')->orderBy('id')->chunkById(500, function ($rows) use ($fingerprints) {
            foreach ($rows as $row) {
                DB::table('vacancies')->where('id', $row->id)->update([
                    'fingerprint' => $fingerprints->make(
                        (string) ($row->title ?? ''),
                        $row->company,
                        (string) ($row->url ?? ''),
                    ),
                ]);
            }
        });

        // 3) Collapse any pre-existing duplicates, keeping the lowest id per group.
        $duplicates = DB::table('vacancies')
            ->select('fingerprint', DB::raw('MIN(id) as keep_id'), DB::raw('COUNT(*) as total'))
            ->whereNotNull('fingerprint')
            ->groupBy('fingerprint')
            ->having('total', '>', 1)
            ->get();

        foreach ($duplicates as $group) {
            DB::table('vacancies')
                ->where('fingerprint', $group->fingerprint)
                ->where('id', '!=', $group->keep_id)
                ->delete();
        }

        // 4) Enforce uniqueness — the deduplication guarantee.
        Schema::table('vacancies', function (Blueprint $table) {
            $table->unique('fingerprint', 'vacancies_fingerprint_unique');
            $table->index('is_az_related', 'vacancies_is_az_related_idx');
        });
    }

    public function down(): void
    {
        Schema::table('vacancies', function (Blueprint $table) {
            $table->dropUnique('vacancies_fingerprint_unique');
            $table->dropIndex('vacancies_is_az_related_idx');
            $table->dropColumn(['fingerprint', 'is_az_related']);
        });
    }
};
