<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Console\Commands\ImportLkHistoryCommand;
use App\Models\LkDocumentHistory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ImportLkHistoryCommandTest extends TestCase
{
    use DatabaseTransactions;

    private function writeTempCsv(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'elka_hist_');
        $this->assertNotFalse($path);
        file_put_contents($path, $content);

        return $path;
    }

    public function test_imports_csv_with_utf8_bom_deduplicates_skips_invalid_and_never_outputs_raw_names(): void
    {
        $csv = "\xEF\xBB\xBFlk,folder,nama,jenis\n"
            ."ZI,Folder Privat A,SK Tim Reformasi Birokrasi Tahun 2025,pdf\n"
            ."ZI,Folder Privat B,SK Tim Reformasi Birokrasi Tahun 2026,pdf\n"
            ."SAKIP,Folder Privat C,[SAKIP-01] Laporan Kinerja Instansi Pemerintah 2025.docx,docx\n"
            ."ZI,Folder Privat D,scan001.jpg,jpg\n"
            ."KODE_SALAH,Folder Privat E,Dokumen Kode Tidak Valid 2026,pdf\n";

        $tmpFile = $this->writeTempCsv($csv);

        try {
            $exitCode = Artisan::call('elka:import-lk-history', ['file' => $tmpFile]);
            $output = Artisan::output();

            $this->assertSame(0, $exitCode);

            // Opsi B privasi: nama mentah & folder dari CSV tidak boleh tampil di output command
            $this->assertStringNotContainsString('SK Tim Reformasi Birokrasi', $output);
            $this->assertStringNotContainsString('Folder Privat', $output);
            $this->assertStringNotContainsString('Laporan Kinerja Instansi', $output);

            // Kolom folder dan jenis tidak disimpan di tabel riwayat (minimasi data)
            $this->assertFalse(Schema::hasColumn('lk_document_history', 'folder'));
            $this->assertFalse(Schema::hasColumn('lk_document_history', 'jenis'));

            // Hanya 2 baris unik yang valid
            $this->assertSame(
                1,
                LkDocumentHistory::where('lk_code', 'ZI')
                    ->where('normalized_name', 'sk tim reformasi birokrasi')
                    ->count()
            );
            $this->assertSame(
                1,
                LkDocumentHistory::where('lk_code', 'SAKIP')
                    ->where('normalized_name', 'laporan kinerja instansi pemerintah')
                    ->count()
            );
            $this->assertDatabaseMissing('lk_document_history', [
                'normalized_name' => 'scan001',
            ]);
            $this->assertDatabaseMissing('lk_document_history', [
                'lk_code' => 'KODE_SALAH',
            ]);
        } finally {
            @unlink($tmpFile);
        }
    }

    public function test_reimporting_same_csv_is_idempotent_and_incremental_lk_import_preserves_existing_lks(): void
    {
        $csvFirst = "lk,folder,nama,jenis\n"
            ."ZI,F1,Piagam Pembangunan Zona Integritas 2025,pdf\n"
            ."SAKIP,F2,Perjanjian Kinerja Kepala Kantor 2025,pdf\n";

        $csvSecond = "lk,folder,nama,jenis\n"
            ."Data Sektoral,F3,Rekomendasi Kegiatan Statistik Sektoral 2026,pdf\n"
            ."DATA-SEKUNDER,F4,Kompilasi Produk Administrasi Daerah 2026,xlsx\n";

        $file1 = $this->writeTempCsv($csvFirst);
        $file2 = $this->writeTempCsv($csvSecond);

        try {
            $this->artisan('elka:import-lk-history', ['file' => $file1])->assertExitCode(0);
            $countAfterFirst = LkDocumentHistory::whereIn('normalized_name', [
                'piagam pembangunan zona integritas',
                'perjanjian kinerja kepala kantor',
            ])->count();
            $this->assertSame(2, $countAfterFirst);

            // Ulangi impor file pertama -> tetap 2 baris (idempoten)
            $this->artisan('elka:import-lk-history', ['file' => $file1])->assertExitCode(0);
            $countAfterRepeat = LkDocumentHistory::whereIn('normalized_name', [
                'piagam pembangunan zona integritas',
                'perjanjian kinerja kepala kantor',
            ])->count();
            $this->assertSame(2, $countAfterRepeat);

            // Impor susulan DATA_SEKTORAL & DATA_SEKUNDER -> menambah tanpa menghapus ZI/SAKIP
            $this->artisan('elka:import-lk-history', ['file' => $file2])->assertExitCode(0);

            $this->assertDatabaseHas('lk_document_history', [
                'lk_code' => 'ZI',
                'normalized_name' => 'piagam pembangunan zona integritas',
            ]);
            $this->assertDatabaseHas('lk_document_history', [
                'lk_code' => 'SAKIP',
                'normalized_name' => 'perjanjian kinerja kepala kantor',
            ]);
            $this->assertDatabaseHas('lk_document_history', [
                'lk_code' => 'DATA_SEKTORAL',
                'normalized_name' => 'rekomendasi kegiatan statistik sektoral',
            ]);
            $this->assertDatabaseHas('lk_document_history', [
                'lk_code' => 'DATA_SEKUNDER',
                'normalized_name' => 'kompilasi produk administrasi daerah',
            ]);
        } finally {
            @unlink($file1);
            @unlink($file2);
        }
    }

    public function test_replace_lk_option_replaces_only_lks_present_in_csv(): void
    {
        LkDocumentHistory::create([
            'lk_code' => 'ZI',
            'source_name' => 'Dokumen Usang ZI 2023',
            'normalized_name' => 'dokumen usang zi',
        ]);
        LkDocumentHistory::create([
            'lk_code' => 'ZI',
            'source_name' => 'Dokumen Tetap ZI 2024',
            'normalized_name' => 'dokumen tetap zi',
        ]);
        LkDocumentHistory::create([
            'lk_code' => 'SAKIP',
            'source_name' => 'Dokumen Tetap SAKIP 2024',
            'normalized_name' => 'dokumen tetap sakip',
        ]);

        $csvRefreshZi = "lk,folder,nama,jenis\n"
            ."ZI,F1,Dokumen Tetap ZI 2026,pdf\n"
            ."ZI,F1,Dokumen Baru ZI 2026,pdf\n";

        $tmpFile = $this->writeTempCsv($csvRefreshZi);

        try {
            $this->artisan('elka:import-lk-history', [
                'file' => $tmpFile,
                '--replace-lk' => true,
            ])->assertExitCode(0);

            $this->assertDatabaseMissing('lk_document_history', [
                'lk_code' => 'ZI',
                'normalized_name' => 'dokumen usang zi',
            ]);
            $this->assertDatabaseHas('lk_document_history', [
                'lk_code' => 'ZI',
                'normalized_name' => 'dokumen tetap zi',
            ]);
            $this->assertDatabaseHas('lk_document_history', [
                'lk_code' => 'ZI',
                'normalized_name' => 'dokumen baru zi',
            ]);
            // SAKIP tidak ada di CSV -> wajib tetap utuh
            $this->assertDatabaseHas('lk_document_history', [
                'lk_code' => 'SAKIP',
                'normalized_name' => 'dokumen tetap sakip',
            ]);
        } finally {
            @unlink($tmpFile);
        }
    }

    public function test_import_from_stream_matches_stdin_behavior(): void
    {
        $stream = fopen('php://temp', 'r+b');
        $this->assertIsResource($stream);

        try {
            fwrite($stream, "\xEF\xBB\xBFlk,folder,nama,jenis\nKIP,F1,Daftar Informasi Publik PPID 2026,pdf\n");
            rewind($stream);

            /** @var ImportLkHistoryCommand $command */
            $command = app(ImportLkHistoryCommand::class);
            $summary = $command->importFromStream($stream, false);

            $this->assertSame(1, $summary['imported']);
            $this->assertDatabaseHas('lk_document_history', [
                'lk_code' => 'KIP',
                'normalized_name' => 'daftar informasi publik ppid',
            ]);
        } finally {
            fclose($stream);
        }
    }

    public function test_invalid_headers_fails_gracefully_without_modifying_database(): void
    {
        $beforeCount = LkDocumentHistory::count();
        $tmpFile = $this->writeTempCsv("kolom_a,kolom_b\nfoo,bar\n");

        try {
            $this->artisan('elka:import-lk-history', ['file' => $tmpFile])
                ->assertFailed();

            $this->assertSame($beforeCount, LkDocumentHistory::count());
        } finally {
            @unlink($tmpFile);
        }
    }
}
