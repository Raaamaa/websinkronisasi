<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\LkDocumentHistory;
use App\Services\Evidence\DocumentNameNormalizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ImportLkHistoryCommand extends Command
{
    protected $signature = 'elka:import-lk-history
                            {file : Path berkas CSV atau "-" untuk membaca dari STDIN}
                            {--replace-lk : Ganti data riwayat hanya untuk kode LK yang ada pada berkas CSV ini}';

    protected $description = 'Impor riwayat nama dokumen LK dari CSV secara idempoten (tanpa menyimpan kolom folder/jenis atau mencetak nama berkas).';

    public function handle(): int
    {
        $file = (string) $this->argument('file');
        $replaceLk = (bool) $this->option('replace-lk');

        $shouldClose = false;
        if ($file === '-') {
            $stream = STDIN;
        } else {
            if (! is_file($file) || ! is_readable($file)) {
                $this->error('Berkas CSV tidak ditemukan atau tidak dapat dibaca.');

                return self::FAILURE;
            }

            $stream = fopen($file, 'rb');
            if ($stream === false) {
                $this->error('Gagal membuka berkas CSV.');

                return self::FAILURE;
            }
            $shouldClose = true;
        }

        try {
            $summary = $this->importFromStream($stream, $replaceLk);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } finally {
            if ($shouldClose && is_resource($stream)) {
                fclose($stream);
            }
        }

        // Opsi B privasi: hanya tampilkan angka ringkasan, tidak pernah mencetak nama dokumen atau folder dari CSV
        $perLkParts = [];
        ksort($summary['per_lk']);
        foreach ($summary['per_lk'] as $code => $count) {
            $perLkParts[] = "{$code}={$count}";
        }
        $perLkText = $perLkParts !== [] ? implode(', ', $perLkParts) : '-';

        $this->info('Impor riwayat LK selesai.');
        $this->line("Baris dibaca: {$summary['read']}");
        $this->line("Unik diimpor: {$summary['imported']} ({$perLkText})");
        $this->line("Duplikat intra-CSV digabung: {$summary['deduplicated']}");
        $this->line("Dilewati (nama kosong/tidak bermakna): {$summary['skipped_meaningless']}");
        $this->line("Dilewati (kode LK tidak dikenal): {$summary['skipped_invalid_lk']}");

        return self::SUCCESS;
    }

    /**
     * @param  resource  $stream
     * @return array{
     *     read: int,
     *     imported: int,
     *     deduplicated: int,
     *     skipped_meaningless: int,
     *     skipped_invalid_lk: int,
     *     per_lk: array<string, int>
     * }
     */
    public function importFromStream(mixed $stream, bool $replaceLk = false): array
    {
        $header = fgetcsv($stream);
        if (! is_array($header) || $header === []) {
            throw new InvalidArgumentException('Berkas CSV kosong atau header tidak dapat dibaca.');
        }

        // Kupas UTF-8 BOM pada kolom pertama header bila ada
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]) ?? (string) $header[0];
        $normalizedHeaders = array_map(
            static fn (mixed $col): string => strtolower(trim((string) $col)),
            $header
        );

        $lkIndex = array_search('lk', $normalizedHeaders, true);
        $nameIndex = array_search('nama', $normalizedHeaders, true);

        if ($lkIndex === false || $nameIndex === false) {
            throw new InvalidArgumentException('Header CSV wajib memuat kolom "lk" dan "nama".');
        }

        $read = 0;
        $skippedInvalidLk = 0;
        $skippedMeaningless = 0;
        $deduplicated = 0;

        /** @var array<string, array{lk_code: string, source_name: string, normalized_name: string}> $uniqueRecords */
        $uniqueRecords = [];
        /** @var array<string, int> $perLk */
        $perLk = [];

        while (($row = fgetcsv($stream)) !== false) {
            if ($row === [null] || $row === []) {
                continue;
            }

            $read++;
            $rawLk = trim((string) ($row[$lkIndex] ?? ''));
            $rawName = trim((string) ($row[$nameIndex] ?? ''));

            $lkCode = (string) preg_replace('/[\s\-]+/', '_', strtoupper($rawLk));
            if (! in_array($lkCode, LkDocumentHistory::VALID_LK_CODES, true)) {
                $skippedInvalidLk++;

                continue;
            }

            $normalized = DocumentNameNormalizer::normalize($rawName);
            if (! DocumentNameNormalizer::isMeaningful($normalized)) {
                $skippedMeaningless++;

                continue;
            }

            $dedupKey = $lkCode."\0".$normalized;
            if (isset($uniqueRecords[$dedupKey])) {
                $deduplicated++;

                continue;
            }

            $uniqueRecords[$dedupKey] = [
                'lk_code' => $lkCode,
                'source_name' => $rawName,
                'normalized_name' => $normalized,
            ];
            $perLk[$lkCode] = ($perLk[$lkCode] ?? 0) + 1;
        }

        $now = now();
        $rowsToUpsert = [];
        foreach ($uniqueRecords as $item) {
            $rowsToUpsert[] = [
                'id' => (string) Str::uuid(),
                'lk_code' => $item['lk_code'],
                'source_name' => $item['source_name'],
                'normalized_name' => $item['normalized_name'],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::transaction(function () use ($replaceLk, $perLk, $rowsToUpsert): void {
            if ($replaceLk && $perLk !== []) {
                LkDocumentHistory::query()
                    ->whereIn('lk_code', array_keys($perLk))
                    ->delete();
            }

            foreach (array_chunk($rowsToUpsert, 500) as $chunk) {
                LkDocumentHistory::upsert(
                    $chunk,
                    ['lk_code', 'normalized_name'],
                    ['source_name', 'updated_at']
                );
            }
        });

        return [
            'read' => $read,
            'imported' => count($rowsToUpsert),
            'deduplicated' => $deduplicated,
            'skipped_meaningless' => $skippedMeaningless,
            'skipped_invalid_lk' => $skippedInvalidLk,
            'per_lk' => $perLk,
        ];
    }
}
