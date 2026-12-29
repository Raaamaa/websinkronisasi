<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\Evidence\DocumentNameNormalizer;
use PHPUnit\Framework\TestCase;

class DocumentNameNormalizerTest extends TestCase
{
    public function test_normalizes_lowercase_extensions_brackets_periods_months_and_punctuation(): void
    {
        $this->assertSame(
            'sk tim kerja',
            DocumentNameNormalizer::normalize('SK_Tim_Kerja_[SAKIP-01]_TW-II_Tahun_2026.pdf')
        );

        $this->assertSame(
            'laporan evaluasi pelayanan',
            DocumentNameNormalizer::normalize('Laporan Evaluasi Pelayanan (ZI-1.1) Januari - Maret 2025.docx')
        );

        $this->assertSame(
            'rekapitulasi kehadiran',
            DocumentNameNormalizer::normalize('Rekapitulasi Kehadiran Semester II Periode 2024-2025.xlsx')
        );

        $this->assertSame(
            'daftar informasi publik',
            DocumentNameNormalizer::normalize('Daftar Informasi Publik TW1 2026')
        );

        $this->assertSame(
            'surat edaran',
            DocumentNameNormalizer::normalize('Surat Edaran Bulan Oktober s.d. Desember Thn 2025')
        );

        $this->assertSame(
            'notulen rapat koordinasi',
            DocumentNameNormalizer::normalize('Notulen Rapat Koordinasi Q3 2026 (Final)')
        );
    }

    public function test_preserves_normal_indonesian_words_similar_to_period_abbreviations(): void
    {
        $input = 'Program Inovasi Pelayanan dan Janji Layanan Semua Bidang Media Sosial Apresiasi Markas';

        $this->assertSame(
            'program inovasi pelayanan dan janji layanan semua bidang media sosial apresiasi markas',
            DocumentNameNormalizer::normalize($input)
        );
    }

    public function test_is_meaningful_rejects_generic_scanner_short_and_numeric_names(): void
    {
        $meaninglessSamples = [
            '',
            'ab',
            '12345',
            '2026',
            'scan001',
            'SCAN_0023.pdf',
            'IMG_20260401_001.jpg',
            'WhatsApp Image 2026-01-10.jpeg',
            'file.pdf',
            'dokumen 2026',
            'foto 1',
            'Screenshot 2026',
            'untitled',
            'lampiran 1',
            'a 123',
        ];

        foreach ($meaninglessSamples as $sample) {
            $normalized = DocumentNameNormalizer::normalize($sample);
            $this->assertFalse(
                DocumentNameNormalizer::isMeaningful($normalized),
                "Seharusnya dianggap tidak bermakna: '{$sample}' (normalized: '{$normalized}')"
            );
        }

        $meaningfulSamples = [
            'SK Tim Kerja Pembangunan Zona Integritas 2026',
            'Laporan Kinerja Instansi Pemerintah',
            'Standar Pelayanan Statistik Terpadu',
        ];

        foreach ($meaningfulSamples as $sample) {
            $normalized = DocumentNameNormalizer::normalize($sample);
            $this->assertTrue(
                DocumentNameNormalizer::isMeaningful($normalized),
                "Seharusnya dianggap bermakna: '{$sample}' (normalized: '{$normalized}')"
            );
        }
    }
}
