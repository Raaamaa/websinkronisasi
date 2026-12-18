<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Resources\EvidenceDocumentResource\Pages\ListEvidenceDocuments;
use App\Models\DocumentLkLink;
use App\Models\EvidenceDocument;
use App\Models\LembarKerja;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class EvidenceDocumentListUiTest extends TestCase
{
    use DatabaseTransactions;

    private User $pegawai;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pegawai = User::firstOrCreate(
            ['email' => 'pegawai.listui@bps.go.id'],
            [
                'name' => 'Pegawai Uji Daftar',
                'role' => 'pegawai',
                'nip' => '199105052019011005',
                'password_hash' => bcrypt('password'),
                'is_active' => true,
                'must_change_password' => false,
            ]
        );
        $this->pegawai->update(['role' => 'pegawai', 'is_active' => true, 'must_change_password' => false]);
    }

    public function test_unggah_bukti_list_renders_header_three_columns_per_lk_badges_and_conditional_admin_notes(): void
    {
        $codes = ['KIP', 'PEKPPP', 'ZI', 'SAKIP', 'DATA_SEKTORAL', 'DATA_SEKUNDER'];
        $lks = [];
        foreach ($codes as $code) {
            $lks[$code] = LembarKerja::firstOrCreate(
                ['code' => $code, 'period' => 2026],
                [
                    'name' => $code,
                    'category' => str_starts_with($code, 'DATA_') ? 'eksternal' : 'internal',
                    'evaluation_interval' => '12 Bulan',
                    'is_active' => true,
                ]
            );
        }

        $approvedDoc = $this->createDoc('Dokumen Disetujui ListUI', 'disetujui', 'Catatan tersembunyi pada status disetujui');
        $pendingDoc = $this->createDoc('Dokumen Menunggu ListUI', 'menunggu', 'Catatan tersembunyi pada status menunggu');
        $revisionDoc = $this->createDoc('Dokumen Revisi ListUI', 'revisi', 'Lampiran halaman 2 belum ditandatangani');
        $rejectedDoc = $this->createDoc('Dokumen Ditolak ListUI', 'ditolak', 'Berkas bukan tahun berjalan');

        DocumentLkLink::create(['document_id' => $approvedDoc->id, 'lk_id' => $lks['KIP']->id, 'link_source' => 'proposed']);
        DocumentLkLink::create(['document_id' => $approvedDoc->id, 'lk_id' => $lks['PEKPPP']->id, 'link_source' => 'proposed']);
        DocumentLkLink::create(['document_id' => $pendingDoc->id, 'lk_id' => $lks['ZI']->id, 'link_source' => 'proposed']);
        DocumentLkLink::create(['document_id' => $revisionDoc->id, 'lk_id' => $lks['SAKIP']->id, 'link_source' => 'proposed']);
        DocumentLkLink::create(['document_id' => $rejectedDoc->id, 'lk_id' => $lks['DATA_SEKTORAL']->id, 'link_source' => 'proposed']);
        DocumentLkLink::create(['document_id' => $rejectedDoc->id, 'lk_id' => $lks['DATA_SEKUNDER']->id, 'link_source' => 'proposed']);

        $response = $this->actingAs($this->pegawai)->get('/admin/evidence-documents');
        $response->assertOk();

        // Header: title, single-line subheading, single upload button
        $response->assertSee('Unggah Bukti');
        $response->assertSee('Kirim bukti dukung baru, atau lihat status kiriman Anda.');

        // Only 3 visible data columns
        $response->assertSee('Nama Dokumen');
        $response->assertSee('Usulan LK');
        $response->assertSee('Status Pengajuan');
        $response->assertDontSee('fi-table-header-cell-document-number', false);
        $response->assertDontSee('fi-table-header-cell-year', false);
        $response->assertDontSee('fi-table-header-cell-source-type', false);
        $response->assertDontSee('fi-table-header-cell-approval-notes', false);
        $response->assertDontSee('fi-table-header-cell-created-at', false);
        $response->assertDontSee('fi-table-header-cell-uploader-name', false);

        // Toolbar search, filter, and column toggle are removed
        $response->assertDontSee('fi-ta-search-field', false);
        $response->assertDontSee('fi-ta-filters', false);
        $response->assertDontSee('fi-ta-col-toggle', false);

        // Per-LK color classes & preserved status labels
        foreach (['lk-kip', 'lk-pekppp', 'lk-zi', 'lk-sakip', 'lk-sektoral', 'lk-sekunder'] as $colorClass) {
            $response->assertSee("fi-color-{$colorClass}", false);
        }
        $response->assertSee('Disetujui');
        $response->assertSee('Menunggu Verifikasi');
        $response->assertSee('Perlu Revisi');
        $response->assertSee('Ditolak');

        // Admin notes shown ONLY on revisi/ditolak rows
        $response->assertSee('Lampiran halaman 2 belum ditandatangani');
        $response->assertSee('Berkas bukan tahun berjalan');
        $response->assertDontSee('Catatan tersembunyi pada status disetujui');
        $response->assertDontSee('Catatan tersembunyi pada status menunggu');
    }

    public function test_unggah_bukti_list_uses_fixed_ten_per_page_pagination_without_per_page_selector(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            $this->createDoc(sprintf('Dokumen Halaman %02d', $i), 'menunggu', null);
        }

        $response = $this->actingAs($this->pegawai)->get('/admin/evidence-documents');
        $response->assertOk();
        $response->assertSee('fi-pagination-overview', false);
        $response->assertDontSee('fi-pagination-records-per-page-select', false);

        Livewire::actingAs($this->pegawai)
            ->test(ListEvidenceDocuments::class)
            ->assertSet('tableRecordsPerPage', 10);
    }

    public function test_unggah_bukti_empty_state_shows_belum_ada_kiriman_and_upload_button(): void
    {
        $freshPegawai = User::create([
            'name' => 'Pegawai Kosong ListUI',
            'email' => 'pegawai.empty.'.Str::random(6).'@bps.go.id',
            'role' => 'pegawai',
            'nip' => '199501012022011'.random_int(100, 999),
            'password_hash' => bcrypt('password'),
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $response = $this->actingAs($freshPegawai)->get('/admin/evidence-documents');
        $response->assertOk();
        $response->assertSee('Belum ada kiriman');
        $response->assertSee('fi-ta-empty-state', false);
        $response->assertSee('/admin/evidence-documents/create', false);
    }

    public function test_status_tabs_filter_correctly_count_scoped_badges_and_isolate_pegawai_data(): void
    {
        $otherPegawai = User::create([
            'name' => 'Pegawai Lain TabUI',
            'email' => 'pegawai.other.'.Str::random(6).'@bps.go.id',
            'role' => 'pegawai',
            'nip' => '199301012020011'.random_int(100, 999),
            'password_hash' => bcrypt('password'),
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $ownMenunggu = $this->createDoc('Milik Sendiri Menunggu', 'menunggu', null);
        $ownRevisi = $this->createDoc('Milik Sendiri Revisi', 'revisi', 'Lengkapi tanda tangan');
        $ownDisetujui = $this->createDoc('Milik Sendiri Disetujui', 'disetujui', null);
        $ownDitolak = $this->createDoc('Milik Sendiri Ditolak', 'ditolak', 'Salah periode');

        // Documents belonging to another pegawai must never appear or inflate badges
        $otherDocs = [
            $this->createDocFor($otherPegawai, 'Milik Orang Menunggu', 'menunggu', null),
            $this->createDocFor($otherPegawai, 'Milik Orang Revisi', 'revisi', 'Catatan orang'),
            $this->createDocFor($otherPegawai, 'Milik Orang Disetujui', 'disetujui', null),
            $this->createDocFor($otherPegawai, 'Milik Orang Ditolak', 'ditolak', 'Ditolak orang'),
        ];

        $component = Livewire::actingAs($this->pegawai)
            ->test(ListEvidenceDocuments::class)
            ->assertSet('activeTab', 'semua')
            ->assertSee('Semua')
            ->assertSee('Menunggu')
            ->assertSee('Perlu Revisi')
            ->assertSee('Disetujui')
            ->assertSee('Ditolak')
            ->assertSee($ownMenunggu->document_name)
            ->assertSee($ownRevisi->document_name)
            ->assertSee($ownDisetujui->document_name)
            ->assertSee($ownDitolak->document_name);

        foreach ($otherDocs as $otherDoc) {
            $component->assertDontSee($otherDoc->document_name);
        }

        // Badge counts match strictly scoped query (4 total, 1 per status)
        /** @var ListEvidenceDocuments $instance */
        $instance = $component->instance();
        $tabs = $instance->getTabs();
        $this->assertSame(['semua', 'menunggu', 'revisi', 'disetujui', 'ditolak'], array_keys($tabs));
        $this->assertSame(4, $tabs['semua']->getBadge());
        $this->assertSame(1, $tabs['menunggu']->getBadge());
        $this->assertSame(1, $tabs['revisi']->getBadge());
        $this->assertSame(1, $tabs['disetujui']->getBadge());
        $this->assertSame(1, $tabs['ditolak']->getBadge());

        // Each tab filters exclusively to its own status
        $component->set('activeTab', 'menunggu')
            ->assertSee($ownMenunggu->document_name)
            ->assertDontSee($ownRevisi->document_name)
            ->assertDontSee($ownDisetujui->document_name)
            ->assertDontSee($ownDitolak->document_name)
            ->assertDontSee($otherDocs[0]->document_name);

        $component->set('activeTab', 'revisi')
            ->assertSee($ownRevisi->document_name)
            ->assertDontSee($ownMenunggu->document_name)
            ->assertDontSee($ownDisetujui->document_name)
            ->assertDontSee($ownDitolak->document_name)
            ->assertDontSee($otherDocs[1]->document_name);

        $component->set('activeTab', 'disetujui')
            ->assertSee($ownDisetujui->document_name)
            ->assertDontSee($ownMenunggu->document_name)
            ->assertDontSee($ownRevisi->document_name)
            ->assertDontSee($ownDitolak->document_name)
            ->assertDontSee($otherDocs[2]->document_name);

        $component->set('activeTab', 'ditolak')
            ->assertSee($ownDitolak->document_name)
            ->assertDontSee($ownMenunggu->document_name)
            ->assertDontSee($ownRevisi->document_name)
            ->assertDontSee($ownDisetujui->document_name)
            ->assertDontSee($otherDocs[3]->document_name);

        // Tab choice persists in URL via Filament built-in #[Url] activeTab
        $urlResponse = $this->actingAs($this->pegawai)->get('/admin/evidence-documents?activeTab=revisi');
        $urlResponse->assertOk();
        $urlResponse->assertSee($ownRevisi->document_name);
        $urlResponse->assertDontSee($ownMenunggu->document_name);
    }

    public function test_empty_status_tab_shows_status_empty_message_without_upload_button(): void
    {
        $this->createDoc('Hanya Menunggu TabUI', 'menunggu', null);

        $response = $this->actingAs($this->pegawai)->get('/admin/evidence-documents?activeTab=ditolak');
        $response->assertOk();
        $response->assertSee('Tidak ada kiriman dengan status ini.');
        $response->assertDontSee('Belum ada kiriman');
        $response->assertDontSee('fi-ta-actions', false);
    }

    public function test_unggah_bukti_list_css_enforces_minimal_layout_mobile_stack_and_contrast(): void
    {
        $css = (string) file_get_contents(public_path('css/filament-custom.css'));

        // Header button (48px, 12px radius, #0077B6), subheading visible, 42px icon tile, 68px row height, 13px #FCE9E4 note
        $this->assertStringContainsString('.fi-resource-list-records-page .fi-header-subheading', $css);
        $this->assertStringContainsString('height: 48px !important;', $css);
        $this->assertStringContainsString('border-radius: 12px !important;', $css);
        $this->assertStringContainsString('.fi-table-cell-document-name .fi-ta-text-item-icon', $css);
        $this->assertStringContainsString('width: 42px !important;', $css);
        $this->assertStringContainsString('min-height: 68px;', $css);
        $this->assertStringContainsString('.fi-badge.fi-color-lk-kip', $css);
        $this->assertStringContainsString('.fi-badge.fi-color-lk-sekunder', $css);
        $this->assertStringContainsString('@media (max-width: 759px)', $css);

        // Status filter pill tabs: 44px height, left-aligned, active #F9C78A/#1B2430, horizontal scroll nowrap
        $this->assertStringContainsString('.fi-resource-list-records-page .fi-tabs', $css);
        $this->assertStringContainsString('.fi-resource-list-records-page .fi-tabs-item', $css);
        $this->assertStringContainsString('height: 44px !important;', $css);
        $this->assertStringContainsString('flex-wrap: nowrap;', $css);
        $this->assertStringContainsString('overflow-x: auto;', $css);

        // Dead toolbar/search CSS pruned; dark mode container kept; no disallowed rules
        $this->assertStringNotContainsString('.fi-ta-search-field', $css);
        $this->assertStringNotContainsString('.fi-ta-search-input', $css);
        $this->assertStringNotContainsString('.fi-ta-header-toolbar', $css);
        $this->assertStringContainsString('html.dark .fi-ta-ctn', $css);
        $this->assertStringNotContainsString('transition: all', $css);
        $this->assertDoesNotMatchRegularExpression('/(?<![a-z-])filter:\s*blur/i', $css);

        // Contrast checks (AA >= 4.5:1)
        $this->assertGreaterThanOrEqual(4.5, $this->contrastRatio('#9F1239', '#FCE9E4'));
        $this->assertGreaterThanOrEqual(4.5, $this->contrastRatio('#004E7A', '#E6F4FC'));
        $this->assertGreaterThanOrEqual(4.5, $this->contrastRatio('#526071', '#F3F5F8'));
        $this->assertGreaterThanOrEqual(4.5, $this->contrastRatio('#9DB0C4', '#1B2A3B'));
        $this->assertGreaterThanOrEqual(4.5, $this->contrastRatio('#1B2430', '#F9C78A'));
    }

    private function createDoc(string $name, string $status, ?string $notes): EvidenceDocument
    {
        return $this->createDocFor($this->pegawai, $name, $status, $notes);
    }

    private function createDocFor(User $owner, string $name, string $status, ?string $notes): EvidenceDocument
    {
        return EvidenceDocument::create([
            'document_name' => $name.' '.Str::random(5),
            'document_number' => 'B-UI/2026',
            'year' => 2026,
            'source_type' => 'upload',
            'approval_status' => $status,
            'approval_notes' => $notes,
            'uploaded_by' => $owner->id,
            'file_hash' => hash('sha256', Str::random(24)),
            'file_path' => 'evidence/list_ui_'.Str::random(8).'.pdf',
            'original_filename' => 'list_ui.pdf',
            'mime_type' => 'application/pdf',
            'file_size_bytes' => 1024,
            'processing_status' => 'selesai',
        ]);
    }

    private function contrastRatio(string $hex1, string $hex2): float
    {
        $l1 = $this->luminance($hex1);
        $l2 = $this->luminance($hex2);

        return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
    }

    private function luminance(string $hex): float
    {
        $hex = ltrim($hex, '#');
        $r = hexdec(substr($hex, 0, 2)) / 255;
        $g = hexdec(substr($hex, 2, 2)) / 255;
        $b = hexdec(substr($hex, 4, 2)) / 255;

        $r = $r <= 0.03928 ? $r / 12.92 : (($r + 0.055) / 1.055) ** 2.4;
        $g = $g <= 0.03928 ? $g / 12.92 : (($g + 0.055) / 1.055) ** 2.4;
        $b = $b <= 0.03928 ? $b / 12.92 : (($b + 0.055) / 1.055) ** 2.4;

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }
}
