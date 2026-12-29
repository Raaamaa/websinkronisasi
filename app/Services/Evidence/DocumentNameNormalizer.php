<?php

declare(strict_types=1);

namespace App\Services\Evidence;

class DocumentNameNormalizer
{
    /**
     * Normalisasi nama dokumen untuk pencocokan kemiripan Auto-LK:
     * huruf kecil, buang ekstensi akhir, buang kode dalam kurung, ganti tanda baca/underscore jadi spasi,
     * buang tahun/periode/triwulan/semester/bulan, dan rapikan spasi.
     */
    public static function normalize(string $name): string
    {
        $text = mb_strtolower(trim($name), 'UTF-8');
        if ($text === '') {
            return '';
        }

        // 1. Buang ekstensi berkas umum di akhir nama
        $text = (string) preg_replace(
            '/\.(pdf|docx?|xlsx?|xlsm|pptx?|jpe?g|png|mp4|txt|zip|rar|apk)$/u',
            '',
            $text
        );

        // 2. Buang kode/keterangan dalam kurung siku, biasa, maupun kurawal (mis. [SAKIP-01], (ZI-1.1))
        $text = (string) preg_replace('/\[[^\]]*\]|\([^)]*\)|\{[^}]*\}/u', ' ', $text);

        // 3. Ganti tanda baca & underscore menjadi spasi sebelum deteksi batas kata periode
        $text = (string) preg_replace('/[^a-z0-9\s]+/u', ' ', $text);

        // 4. Buang penanda tahun/periode, angka tahun 4 digit, triwulan/semester/kuartal, dan nama bulan
        $text = (string) preg_replace('/\b(tahun|thn|th|periode|ta)\b/u', ' ', $text);
        $text = (string) preg_replace('/\b(?:19|20)\d{2}\b/u', ' ', $text);
        $text = (string) preg_replace('/\b(?:tri\s+wulan|triwulan|tw|semester|smt|sem|kuartal)\s*(?:iv|iii|ii|i|[1-4])?\b/u', ' ', $text);
        $text = (string) preg_replace('/\b(?:tw|smt|sem|q)[1-4]\b/u', ' ', $text);
        $text = (string) preg_replace('/\b(?:tw|smt)(?:iv|iii|ii|i)\b/u', ' ', $text);
        $text = (string) preg_replace(
            '/\b(bulan|bln|januari|februari|pebruari|maret|april|mei|juni|juli|agustus|september|oktober|november|nopember|desember|jan|feb|mar|apr|jun|jul|agu|agt|sep|sept|okt|nov|des|sd)\b/u',
            ' ',
            $text
        );
        $text = (string) preg_replace('/\bs\s+d\b/u', ' ', $text);

        // 5. Lipat spasi berlebih
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * Tentukan apakah nama ternormalisasi cukup bermakna untuk pencocokan Auto-LK.
     * Menolak nama kosong, terlalu pendek, hanya angka, atau pola generik scanner/kamera (mis. scan001).
     */
    public static function isMeaningful(string $normalized): bool
    {
        $clean = trim($normalized);
        if (mb_strlen($clean, 'UTF-8') < 4) {
            return false;
        }

        $lettersOnly = (string) preg_replace('/[^a-z]/u', '', $clean);
        if (mb_strlen($lettersOnly, 'UTF-8') < 4) {
            return false;
        }

        $tokens = preg_split('/\s+/u', $clean, -1, PREG_SPLIT_NO_EMPTY);
        if (! is_array($tokens) || $tokens === []) {
            return false;
        }

        $alphaTokens = array_values(array_filter(
            $tokens,
            static fn (string $token): bool => preg_match('/[a-z]/u', $token) === 1
        ));

        if ($alphaTokens === []) {
            return false;
        }

        $genericPattern = '/^(scan|img|image|photo|foto|wa|whatsapp|doc|document|dokumen|file|untitled|new|screenshot|ss|vid|video|cam|dsc|pxl|mvimg|pdf|jpg|jpeg|png|lampiran|bukti|data|copy|salinan|revisi|final|draft)\d*$/u';

        foreach ($alphaTokens as $token) {
            if (preg_match($genericPattern, $token) !== 1) {
                return true;
            }
        }

        return false;
    }
}
