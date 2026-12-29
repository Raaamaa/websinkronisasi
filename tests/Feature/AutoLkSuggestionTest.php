<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Resources\EvidenceDocumentResource\Pages\CreateEvidenceDocument;
use App\Filament\Resources\EvidenceDocumentResource\Pages\EditEvidenceDocument;
use App\Models\DocumentLkLink;
use App\Models\EvidenceDocument;
use App\Models\LembarKerja;
use App\Models\LkDocumentHistory;
use App\Models\User;
use App\Services\Evidence\DocumentNameNormalizer;
use App\Services\Evidence\LkSuggestionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class AutoLkSuggestionTest extends TestCase
{
    use DatabaseTransactions;

    private User $pegawai;

    private User $admin;

    /** @var array<string, LembarKerja> */
    private array $lks = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->pegawai = User::firstOrCreate(
            ['email' => 'pegawai.autolk147@bps.go.id'],
            [
                'name' => 'Pegawai Uji AutoLK 14.7',
                'role' => 'pegawai',
                'nip' => '199401012020011147',
                'password_hash' => bcrypt('password'),
                'is_active' => true,
                'must_change_password' => false,
            ]
        );
        $this->pegawai->update(['role' => 'pegawai', 'is_active' => true, 'must_change_password' => false]);

        $this->admin = User::firstOrCreate(
            ['email' => 'admin.autolk147@bps.go.id'],
            [
                'name' => 'Admin Uji AutoLK 14.7',
                'role' => 'admin',
                'nip' => '198801012014011147',
                'password_hash' => bcrypt('password'),
                'is_active' => true,
                'must_change_password' => false,
            ]
        );
        $this->admin->update(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);

        $definitions = [
            'KIP' => ['name' => 'Evaluasi KIP', 'category' => 'internal', 'interval' => '3 Bulan'],
            'PEKPPP' => ['name' => 'Evaluasi PEKPPP', 'category' => 'internal', 'interval' => '6 Bulan'],
            'ZI' => ['name' => 'Zona Integritas', 'category' => 'internal', 'interval' => '12 Bulan'],
            'SAKIP' => ['name' => 'Evaluasi SAKIP', 'category' => 'internal', 'interval' => '12 Bulan'],
            'DATA_SEKTORAL' => ['name' => 'Data Sektoral', 'category' => 'eksternal', 'interval' => '1 Bulan'],
            'DATA_SEKUNDER' => ['name' => 'Data Sekunder', 'category' => 'eksternal', 'interval' => '1 Bulan'],
        ];

        foreach ($definitions as $code => $meta) {
            $active = LembarKerja::query()
                ->where('code', $code)
                ->where('is_active', true)
                ->whereNull('deleted_at')
                ->orderByDesc('period')
                ->first();

            if ($active === null) {
                $active = LembarKerja::create([
                    'code' => $code,
                    'name' => $meta['name'],
                    'category' => $meta['category'],
                    'period' => 2026,
                    'evaluation_interval' => $meta['interval'],
                    'is_active' => true,
                ]);
            }

            $this->lks[$code] = $active;
        }
    }

    private function createDoc(string $name, string $status = 'disetujui', array $officialLkCodes = [], array $proposedLkCodes = []): EvidenceDocument
    {
        $doc = EvidenceDocument::create([
            'document_name' => $name,
            'year' => 2025,
            'source_type' => 'link',
            'external_link' => 'https://drive.google.com/file/d/dummy'.Str::random(6).'/view',
            'approval_status' => $status,
            'processing_status' => 'selesai',
            'uploaded_by' => $this->pegawai->id,
        ]);

        foreach ($officialLkCodes as $code) {
            DocumentLkLink::create([
                'document_id' => $doc->id,
                'lk_id' => $this->lks[$code]->id,
                'link_source' => 'admin',
                'created_by' => $this->admin->id,
            ]);
        }

        foreach ($proposedLkCodes as $code) {
            DocumentLkLink::create([
                'document_id' => $doc->id,
                'lk_id' => $this->lks[$code]->id,
                'link_source' => 'proposed',
                'created_by' => $this->pegawai->id,
            ]);
        }

        return $doc;
    }

    public function test_suggests_from_history_with_privacy_option_b_and_never_exposes_raw_csv_name(): void
    {
        $rawPrivateName = 'SK Penetapan Tim Khusus Budi Dummy Rahasia 2025';
        $normalized = DocumentNameNormalizer::normalize($rawPrivateName);

        LkDocumentHistory::create([
            'lk_code' => 'ZI',
            'source_name' => $rawPrivateName,
            'normalized_name' => $normalized,
        ]);
        LkDocumentHistory::create([
            'lk_code' => 'PEKPPP',
            'source_name' => $rawPrivateName,
            'normalized_name' => $normalized,
        ]);

        /** @var LkSuggestionService $service */
        $service = app(LkSuggestionService::class);
        $suggestion = $service->suggest('SK Penetapan Tim Khusus Budi Dummy Rahasia 2026');

        $this->assertNotNull($suggestion);
        $this->assertSame('history', $suggestion['source']);
        $this->assertNull($suggestion['matched_name']);
        $this->assertSame(['PEKPPP', 'ZI'], $suggestion['lk_codes']);
        $this->assertEqualsCanonicalizing(
            [$this->lks['PEKPPP']->id, $this->lks['ZI']->id],
            $suggestion['lk_ids']
        );

        // Livewire Create: tampil teks generik Opsi B, tidak pernah membocorkan rawPrivateName ke HTML/snapshot
        $component = Livewire::actingAs($this->pegawai)
            ->test(CreateEvidenceDocument::class)
            ->set('data.document_name', 'SK Penetapan Tim Khusus Budi Dummy Rahasia 2026')
            ->assertSee('Disarankan dari riwayat dokumen serupa (LK: PEKPPP, ZI). Ubah bila perlu.')
            ->assertDontSee($rawPrivateName);

        $selectedIds = (array) $component->get('data.lk_ids');
        $this->assertEqualsCanonicalizing(
            [$this->lks['PEKPPP']->id, $this->lks['ZI']->id],
            $selectedIds
        );
        $this->assertStringNotContainsString($rawPrivateName, $component->html());
    }

    public function test_suggests_from_approved_document_with_official_links_and_ignores_unapproved_or_proposed(): void
    {
        $approvedTitle = 'Pedoman Standar Pelayanan Terpadu DummyX 2025';
        $this->createDoc($approvedTitle, 'disetujui', ['PEKPPP'], ['KIP']);
        $this->createDoc('Dokumen Menunggu DummyY 2025', 'menunggu', ['ZI']);
        $this->createDoc('Dokumen Ditolak DummyZ 2025', 'ditolak', ['SAKIP']);

        /** @var LkSuggestionService $service */
        $service = app(LkSuggestionService::class);

        $resApproved = $service->suggest('Pedoman Standar Pelayanan Terpadu DummyX 2026');
        $this->assertNotNull($resApproved);
        $this->assertSame('approved', $resApproved['source']);
        $this->assertSame($approvedTitle, $resApproved['matched_name']);
        $this->assertSame(['PEKPPP'], $resApproved['lk_codes']);
        $this->assertSame([$this->lks['PEKPPP']->id], $resApproved['lk_ids']);

        // Dokumen menunggu & ditolak tidak boleh menjadi sumber saran
        $this->assertNull($service->suggest('Dokumen Menunggu DummyY 2026'));
        $this->assertNull($service->suggest('Dokumen Ditolak DummyZ 2026'));

        Livewire::actingAs($this->pegawai)
            ->test(CreateEvidenceDocument::class)
            ->set('data.document_name', 'Pedoman Standar Pelayanan Terpadu DummyX 2026')
            ->assertSee("Disarankan dari dokumen serupa: {$approvedTitle}. Ubah bila perlu.")
            ->assertSet('data.lk_ids', [$this->lks['PEKPPP']->id]);
    }

    public function test_merges_lks_and_shows_approved_name_when_same_normalized_name_exists_in_both_sources(): void
    {
        $csvRawName = 'Rencana Aksi Reformasi Birokrasi DummyMerge CSV Rahasia 2024';
        $approvedName = 'Rencana Aksi Reformasi Birokrasi DummyMerge Tahun 2025';
        $normalized = DocumentNameNormalizer::normalize($approvedName);

        LkDocumentHistory::create([
            'lk_code' => 'ZI',
            'source_name' => $csvRawName,
            'normalized_name' => $normalized,
        ]);

        $this->createDoc($approvedName, 'disetujui', ['SAKIP']);

        /** @var LkSuggestionService $service */
        $service = app(LkSuggestionService::class);
        $suggestion = $service->suggest('Rencana Aksi Reformasi Birokrasi DummyMerge 2026');

        $this->assertNotNull($suggestion);
        $this->assertSame('approved', $suggestion['source']);
        $this->assertSame($approvedName, $suggestion['matched_name']);
        $this->assertSame(['SAKIP', 'ZI'], $suggestion['lk_codes']);

        $component = Livewire::actingAs($this->pegawai)
            ->test(CreateEvidenceDocument::class)
            ->set('data.document_name', 'Rencana Aksi Reformasi Birokrasi DummyMerge 2026')
            ->assertSee("Disarankan dari dokumen serupa: {$approvedName}. Ubah bila perlu.")
            ->assertDontSee($csvRawName);

        $this->assertEqualsCanonicalizing(
            [$this->lks['SAKIP']->id, $this->lks['ZI']->id],
            (array) $component->get('data.lk_ids')
        );
    }

    public function test_respects_configurable_threshold_and_rejects_meaningless_names(): void
    {
        LkDocumentHistory::create([
            'lk_code' => 'KIP',
            'source_name' => 'Daftar Informasi Publik Pejabat Pengelola Informasi',
            'normalized_name' => 'daftar informasi publik pejabat pengelola informasi',
        ]);

        /** @var LkSuggestionService $service */
        $service = app(LkSuggestionService::class);

        // Nama tidak bermakna -> selalu null
        $this->assertNull($service->suggest('scan001'));
        $this->assertNull($service->suggest('IMG_20260401_001.jpg'));

        // Ambang tinggi 0.95 -> kecocokan parsial ditolak
        config(['evidence.auto_lk.similarity_threshold' => 0.95]);
        $this->assertNull($service->suggest('Daftar Informasi Publik PPID'));

        // Ambang longgar 0.35 -> kecocokan parsial diterima
        config(['evidence.auto_lk.similarity_threshold' => 0.35]);
        $match = $service->suggest('Daftar Informasi Publik PPID');
        $this->assertNotNull($match);
        $this->assertSame(['KIP'], $match['lk_codes']);
    }

    public function test_deterministic_tie_breaking_between_different_normalized_names(): void
    {
        // Dua nama BERBEDA dengan panjang & overlap trigram IDENTIK terhadap query
        $query = 'evaluasi kinerja layanan statistik unikq';

        // Kandidat A: dokumen disetujui pada SAKIP
        $approvedTie = 'evaluasi kinerja layanan statistik unikq alfa';
        $this->createDoc($approvedTie, 'disetujui', ['SAKIP']);

        // Kandidat B: riwayat CSV pada ZI
        LkDocumentHistory::create([
            'lk_code' => 'ZI',
            'source_name' => 'evaluasi kinerja layanan statistik unikq beta',
            'normalized_name' => 'evaluasi kinerja layanan statistik unikq beta',
        ]);

        /** @var LkSuggestionService $service */
        $service = app(LkSuggestionService::class);
        $winner = $service->suggest($query);

        $this->assertNotNull($winner);
        // Dokumen disetujui menang atas CSV pada skor seri, dan LK tidak dicampur dengan kandidat lain
        $this->assertSame('approved', $winner['source']);
        $this->assertSame(['SAKIP'], $winner['lk_codes']);

        // Seri antar 2 riwayat CSV dengan panjang & skor identik -> deterministik (urutan abjad)
        $query2 = 'dokumen audit internal khusus tiebreak';
        LkDocumentHistory::create([
            'lk_code' => 'PEKPPP',
            'source_name' => 'dokumen audit internal khusus tiebreak zeta',
            'normalized_name' => 'dokumen audit internal khusus tiebreak zeta',
        ]);
        LkDocumentHistory::create([
            'lk_code' => 'KIP',
            'source_name' => 'dokumen audit internal khusus tiebreak alfa',
            'normalized_name' => 'dokumen audit internal khusus tiebreak alfa',
        ]);

        $tie1 = $service->suggest($query2);
        $tie2 = $service->suggest($query2);

        $this->assertNotNull($tie1);
        $this->assertSame(['KIP'], $tie1['lk_codes']);
        $this->assertSame($tie1['lk_codes'], $tie2['lk_codes']);
    }

    public function test_create_form_works_in_upload_and_link_modes_and_protects_manual_user_edits(): void
    {
        LkDocumentHistory::create([
            'lk_code' => 'ZI',
            'source_name' => 'Pakta Integritas Pegawai DummyFlow',
            'normalized_name' => 'pakta integritas pegawai dummyflow',
        ]);
        LkDocumentHistory::create([
            'lk_code' => 'SAKIP',
            'source_name' => 'Laporan Kinerja Instansi DummyFlow',
            'normalized_name' => 'laporan kinerja instansi dummyflow',
        ]);

        // 1. Mode link: ketik nama -> auto-centang; ubah nama sebelum sentuh LK -> saran ikut berubah; ubah ke scan001 -> kosong
        Livewire::actingAs($this->pegawai)
            ->test(CreateEvidenceDocument::class)
            ->set('data.source_type', 'link')
            ->set('data.document_name', 'Pakta Integritas Pegawai DummyFlow 2026')
            ->assertSet('data.lk_ids', [$this->lks['ZI']->id])
            ->assertSee('Disarankan dari riwayat dokumen serupa (LK: ZI). Ubah bila perlu.')
            ->set('data.document_name', 'Laporan Kinerja Instansi DummyFlow 2026')
            ->assertSet('data.lk_ids', [$this->lks['SAKIP']->id])
            ->assertSee('Disarankan dari riwayat dokumen serupa (LK: SAKIP). Ubah bila perlu.')
            ->set('data.document_name', 'scan001')
            ->assertSet('data.lk_ids', [])
            ->assertDontSee('Disarankan dari');

        // 2. Mode upload + manual override SETELAH saran: user ubah ke KIP, lalu ubah nama -> tetap KIP
        Livewire::actingAs($this->pegawai)
            ->test(CreateEvidenceDocument::class)
            ->set('data.source_type', 'upload')
            ->set('data.document_name', 'Pakta Integritas Pegawai DummyFlow 2026')
            ->assertSet('data.lk_ids', [$this->lks['ZI']->id])
            ->set('data.lk_ids', [$this->lks['KIP']->id])
            ->assertDontSee('Disarankan dari')
            ->set('data.document_name', 'Laporan Kinerja Instansi DummyFlow 2026')
            ->assertSet('data.lk_ids', [$this->lks['KIP']->id])
            ->assertDontSee('Disarankan dari');

        // 3. Manual override: user kosongkan pilihan LK setelah saran -> ubah nama lagi tetap kosong
        Livewire::actingAs($this->pegawai)
            ->test(CreateEvidenceDocument::class)
            ->set('data.document_name', 'Pakta Integritas Pegawai DummyFlow 2026')
            ->assertSet('data.lk_ids', [$this->lks['ZI']->id])
            ->set('data.lk_ids', [])
            ->set('data.document_name', 'Laporan Kinerja Instansi DummyFlow 2026')
            ->assertSet('data.lk_ids', [])
            ->assertDontSee('Disarankan dari');

        // 4. Manual override SEBELUM ketik nama: user pilih KIP duluan, lalu ketik nama cocok ZI -> tetap KIP
        Livewire::actingAs($this->pegawai)
            ->test(CreateEvidenceDocument::class)
            ->set('data.lk_ids', [$this->lks['KIP']->id])
            ->set('data.document_name', 'Pakta Integritas Pegawai DummyFlow 2026')
            ->assertSet('data.lk_ids', [$this->lks['KIP']->id])
            ->assertDontSee('Disarankan dari');
    }

    public function test_suggestion_never_runs_or_appears_on_edit_revisi_page(): void
    {
        LkDocumentHistory::create([
            'lk_code' => 'ZI',
            'source_name' => 'Dokumen Cocok ZI RevisiGuard',
            'normalized_name' => 'dokumen cocok zi revisiguard',
        ]);

        $revisiDoc = $this->createDoc('Dokumen Awal RevisiGuard', 'revisi', [], ['KIP']);

        Livewire::actingAs($this->pegawai)
            ->test(EditEvidenceDocument::class, ['record' => $revisiDoc->getRouteKey()])
            ->assertSet('data.lk_ids', [$this->lks['KIP']->id])
            ->set('data.document_name', 'Dokumen Cocok ZI RevisiGuard 2026')
            ->assertSet('data.lk_ids', [$this->lks['KIP']->id])
            ->assertDontSee('Disarankan dari');
    }

    public function test_coexists_cleanly_with_similar_warning_duplicate_detector(): void
    {
        $approvedTitle = 'SK Pembentukan Tim Pengelola PPID DummyCoexist 2025';
        $this->createDoc($approvedTitle, 'disetujui', ['KIP']);

        Livewire::actingAs($this->pegawai)
            ->test(CreateEvidenceDocument::class)
            ->set('data.document_name', 'SK Pembentukan Tim Pengelola PPID DummyCoexist 2026')
            ->assertSet('data.lk_ids', [$this->lks['KIP']->id])
            ->assertSee("Disarankan dari dokumen serupa: {$approvedTitle}. Ubah bila perlu.")
            ->assertSee('Perhatian: Ditemukan dokumen mirip di sistem')
            ->assertSee($approvedTitle);
    }
}
