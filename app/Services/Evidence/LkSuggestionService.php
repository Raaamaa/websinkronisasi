<?php

declare(strict_types=1);

namespace App\Services\Evidence;

use App\Models\DocumentLkLink;
use App\Models\LembarKerja;
use Illuminate\Support\Facades\DB;

class LkSuggestionService
{
    /**
     * Sarankan daftar LK aktif berdasarkan kemiripan pg_trgm terhadap NAMA dokumen saja.
     * Sumber: tabel lk_document_history + evidence_documents 'disetujui' (tautan resmi saja).
     * Opsi B privasi: nama mentah dari CSV riwayat tidak pernah diambil atau dikembalikan ke UI.
     *
     * @return array{
     *     lk_ids: list<string>,
     *     lk_codes: list<string>,
     *     matched_name: string|null,
     *     source: 'approved'|'history',
     *     score: float,
     *     message: string
     * }|null
     */
    public function suggest(string $documentName): ?array
    {
        $queryNorm = DocumentNameNormalizer::normalize($documentName);
        if (! DocumentNameNormalizer::isMeaningful($queryNorm)) {
            return null;
        }

        $rawThreshold = (float) config('evidence.auto_lk.similarity_threshold', 0.5);
        $threshold = max(0.1, min(1.0, $rawThreshold));

        [$historyRows, $approvedRows] = DB::transaction(function () use ($queryNorm, $threshold): array {
            DB::select("SELECT set_config('pg_trgm.similarity_threshold', ?, true)", [(string) $threshold]);

            // Opsi B: tidak pernah memilih source_name dari tabel riwayat CSV
            $history = DB::select(<<<'SQL'
                SELECT
                    normalized_name,
                    lk_code,
                    ROUND(similarity(normalized_name, ?)::numeric, 4)::float AS score
                FROM lk_document_history
                WHERE normalized_name % ?
                  AND similarity(normalized_name, ?) >= ?
            SQL, [$queryNorm, $queryNorm, $queryNorm, $threshold]);

            $officialSources = DocumentLkLink::OFFICIAL_SOURCES;
            $placeholders = implode(', ', array_fill(0, count($officialSources), '?'));

            $approved = DB::select(<<<SQL
                SELECT
                    COALESCE(ed.normalized_name, lower(ed.document_name)) AS normalized_name,
                    ed.document_name AS approved_name,
                    ed.created_at AS doc_created_at,
                    lk.code AS lk_code,
                    ROUND(similarity(COALESCE(ed.normalized_name, lower(ed.document_name)), ?)::numeric, 4)::float AS score
                FROM evidence_documents AS ed
                INNER JOIN document_lk_links AS dll ON dll.document_id = ed.id
                INNER JOIN lembar_kerja AS lk ON lk.id = dll.lk_id
                WHERE ed.deleted_at IS NULL
                  AND ed.approval_status = 'disetujui'
                  AND dll.link_source IN ({$placeholders})
                  AND lk.is_active = true
                  AND lk.deleted_at IS NULL
                  AND COALESCE(ed.normalized_name, lower(ed.document_name)) % ?
                  AND similarity(COALESCE(ed.normalized_name, lower(ed.document_name)), ?) >= ?
            SQL, array_merge([$queryNorm], $officialSources, [$queryNorm, $queryNorm, $threshold]));

            return [$history, $approved];
        });

        if ($historyRows === [] && $approvedRows === []) {
            return null;
        }

        // Kelompokkan kandidat berdasarkan normalized_name lintas kedua sumber
        /** @var array<string, array{
         *     normalized_name: string,
         *     score: float,
         *     has_approved: bool,
         *     approved_name: string|null,
         *     approved_latest_at: string,
         *     lk_codes: array<string, true>,
         *     support_count: int
         * }> $groups
         */
        $groups = [];

        foreach ($historyRows as $row) {
            $norm = (string) $row->normalized_name;
            $lkCode = (string) $row->lk_code;
            $score = (float) $row->score;

            if (! isset($groups[$norm])) {
                $groups[$norm] = [
                    'normalized_name' => $norm,
                    'score' => $score,
                    'has_approved' => false,
                    'approved_name' => null,
                    'approved_latest_at' => '',
                    'lk_codes' => [],
                    'support_count' => 0,
                ];
            }

            $groups[$norm]['score'] = max($groups[$norm]['score'], $score);
            $groups[$norm]['lk_codes'][$lkCode] = true;
            $groups[$norm]['support_count']++;
        }

        foreach ($approvedRows as $row) {
            $norm = (string) $row->normalized_name;
            $lkCode = (string) $row->lk_code;
            $score = (float) $row->score;
            $approvedName = (string) $row->approved_name;
            $createdAt = (string) ($row->doc_created_at ?? '');

            if (! isset($groups[$norm])) {
                $groups[$norm] = [
                    'normalized_name' => $norm,
                    'score' => $score,
                    'has_approved' => false,
                    'approved_name' => null,
                    'approved_latest_at' => '',
                    'lk_codes' => [],
                    'support_count' => 0,
                ];
            }

            $groups[$norm]['score'] = max($groups[$norm]['score'], $score);
            $groups[$norm]['has_approved'] = true;
            if ($groups[$norm]['approved_name'] === null || $createdAt > $groups[$norm]['approved_latest_at']) {
                $groups[$norm]['approved_name'] = $approvedName;
                $groups[$norm]['approved_latest_at'] = $createdAt;
            }
            $groups[$norm]['lk_codes'][$lkCode] = true;
            $groups[$norm]['support_count']++;
        }

        // Petakan ke Lembar Kerja aktif (hanya is_active = true & deleted_at IS NULL)
        $activeLksByCode = LembarKerja::query()
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->orderByDesc('period')
            ->get()
            ->unique('code')
            ->keyBy('code');

        $candidates = [];
        foreach ($groups as $group) {
            $validCodes = array_values(array_filter(
                array_keys($group['lk_codes']),
                static fn (string $code): bool => $activeLksByCode->has($code)
            ));
            sort($validCodes);

            if ($validCodes === []) {
                continue;
            }

            $group['resolved_codes'] = $validCodes;
            $candidates[] = $group;
        }

        if ($candidates === []) {
            return null;
        }

        $queryLen = mb_strlen($queryNorm, 'UTF-8');

        // Tie-breaker deterministik antar nama berbeda:
        // 1) skor tertinggi, 2) dokumen disetujui > riwayat CSV, 3) panjang paling dekat,
        // 4) jumlah dukungan terbanyak, 5) abjad normalized_name
        usort($candidates, static function (array $a, array $b) use ($queryLen): int {
            $scoreCmp = $b['score'] <=> $a['score'];
            if ($scoreCmp !== 0) {
                return $scoreCmp;
            }

            $approvedCmp = ((int) $b['has_approved']) <=> ((int) $a['has_approved']);
            if ($approvedCmp !== 0) {
                return $approvedCmp;
            }

            $lenDiffA = abs(mb_strlen($a['normalized_name'], 'UTF-8') - $queryLen);
            $lenDiffB = abs(mb_strlen($b['normalized_name'], 'UTF-8') - $queryLen);
            $lenCmp = $lenDiffA <=> $lenDiffB;
            if ($lenCmp !== 0) {
                return $lenCmp;
            }

            $supportCmp = $b['support_count'] <=> $a['support_count'];
            if ($supportCmp !== 0) {
                return $supportCmp;
            }

            return strcmp($a['normalized_name'], $b['normalized_name']);
        });

        $winner = $candidates[0];
        /** @var list<string> $lkCodes */
        $lkCodes = $winner['resolved_codes'];
        /** @var list<string> $lkIds */
        $lkIds = array_values(array_map(
            static fn (string $code): string => (string) $activeLksByCode->get($code)->id,
            $lkCodes
        ));
        sort($lkIds);

        if ($winner['has_approved'] && $winner['approved_name'] !== null) {
            $approvedTitle = $winner['approved_name'];

            return [
                'lk_ids' => $lkIds,
                'lk_codes' => $lkCodes,
                'matched_name' => $approvedTitle,
                'source' => 'approved',
                'score' => $winner['score'],
                'message' => "Disarankan dari dokumen serupa: {$approvedTitle}. Ubah bila perlu.",
            ];
        }

        $codeList = implode(', ', $lkCodes);

        return [
            'lk_ids' => $lkIds,
            'lk_codes' => $lkCodes,
            'matched_name' => null,
            'source' => 'history',
            'score' => $winner['score'],
            'message' => "Disarankan dari riwayat dokumen serupa (LK: {$codeList}). Ubah bila perlu.",
        ];
    }
}
