<?php

declare(strict_types=1);

use App\Services\Evidence\DocumentNameNormalizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buat tabel riwayat dokumen LK untuk Auto-LK serta tambahkan kolom
     * normalized_name + indeks GIN pg_trgm pada evidence_documents (additive).
     */
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE lk_document_history (
                id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
                lk_code VARCHAR(32) NOT NULL,
                source_name TEXT NOT NULL,
                normalized_name TEXT NOT NULL,
                created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

                CONSTRAINT uq_lk_doc_history_code_norm UNIQUE (lk_code, normalized_name),
                CONSTRAINT chk_lk_doc_history_code CHECK (
                    lk_code IN ('KIP', 'PEKPPP', 'ZI', 'SAKIP', 'DATA_SEKTORAL', 'DATA_SEKUNDER')
                )
            )
        SQL);

        DB::statement('CREATE INDEX idx_lk_doc_history_trgm_norm ON lk_document_history USING GIN (normalized_name gin_trgm_ops)');
        DB::statement('CREATE INDEX idx_lk_doc_history_norm_lookup ON lk_document_history (normalized_name)');

        if (! Schema::hasColumn('evidence_documents', 'normalized_name')) {
            DB::statement('ALTER TABLE evidence_documents ADD COLUMN normalized_name TEXT NULL');
        }

        // Backfill normalized_name untuk dokumen eksisting secara bertahap tanpa mengubah data asli
        DB::table('evidence_documents')
            ->select(['id', 'document_name'])
            ->whereNull('normalized_name')
            ->orderBy('id')
            ->chunk(500, function ($rows): void {
                foreach ($rows as $row) {
                    $normalized = DocumentNameNormalizer::normalize((string) $row->document_name);
                    if ($normalized !== '') {
                        DB::table('evidence_documents')
                            ->where('id', $row->id)
                            ->update(['normalized_name' => $normalized]);
                    }
                }
            });

        DB::statement(<<<'SQL'
            CREATE INDEX IF NOT EXISTS idx_documents_trgm_normalized_name
                ON evidence_documents USING GIN (normalized_name gin_trgm_ops)
                WHERE deleted_at IS NULL AND approval_status = 'disetujui' AND normalized_name IS NOT NULL
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS idx_documents_trgm_normalized_name');

        if (Schema::hasColumn('evidence_documents', 'normalized_name')) {
            DB::statement('ALTER TABLE evidence_documents DROP COLUMN normalized_name');
        }

        Schema::dropIfExists('lk_document_history');
    }
};
