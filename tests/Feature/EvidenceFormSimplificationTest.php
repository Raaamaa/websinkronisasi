<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Pages\CariDokumenPage;
use App\Filament\Pages\VerificationQueuePage;
use App\Filament\Resources\EvidenceDocumentResource\Pages\CreateEvidenceDocument;
use App\Filament\Resources\EvidenceDocumentResource\Pages\EditEvidenceDocument;
use App\Models\DocumentLkLink;
use App\Models\EvidenceDocument;
use App\Models\LembarKerja;
use App\Models\User;
use App\Services\Evidence\EvidenceUploadService;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Hidden;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class EvidenceFormSimplificationTest extends TestCase
{
    use DatabaseTransactions;

    private User $pegawai;

    private User $admin;

    private LembarKerja $lkZi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pegawai = User::firstOrCreate(
            ['email' => 'pegawai.form146@bps.go.id'],
            [
                'name' => 'Pegawai Uji Form 14.6',
                'role' => 'pegawai',
                'nip' => '199401012020011046',
                'password_hash' => bcrypt('password'),
                'is_active' => true,
                'must_change_password' => false,
            ]
        );
        $this->pegawai->update(['role' => 'pegawai', 'is_active' => true, 'must_change_password' => false]);

        $this->admin = User::firstOrCreate(
            ['email' => 'admin.form146@bps.go.id'],
            [
                'name' => 'Admin Uji Form 14.6',
                'role' => 'admin',
                'nip' => '198801012014011046',
                'password_hash' => bcrypt('password'),
                'is_active' => true,
                'must_change_password' => false,
            ]
        );
        $this->admin->update(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);

        $this->lkZi = LembarKerja::firstOrCreate(
            ['code' => 'ZI', 'period' => 2026],
            [
                'name' => 'Zona Integritas',
                'category' => 'internal',
                'evaluation_interval' => '12 Bulan',
                'is_active' => true,
            ]
        );
    }

    private function makeValidPdfContent(string $label): string
    {
        $unique = Str::random(10);

        return "%PDF-1.4\n%âãÏÓ\n1 0 obj\n<< /Title ({$label} {$unique}) >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF";
    }

    public function test_create_form_hides_year_with_current_year_default_and_omits_type_and_number(): void
    {
        Carbon::setTestNow('2027-03-10 09:00:00');

        try {
            $response = $this->actingAs($this->pegawai)->get('/admin/evidence-documents/create');
            $response->assertOk();
            $response->assertSee('Tahun 2027');
            $response->assertDontSee('Jenis Dokumen');
            $response->assertDontSee('Nomor Dokumen / SK');
            $response->assertDontSee('Tahun / Periode');

            Livewire::actingAs($this->pegawai)
                ->test(CreateEvidenceDocument::class)
                ->assertFormFieldDoesNotExist('document_type')
                ->assertFormFieldDoesNotExist('document_number')
                ->assertFormFieldExists('year', fn (Field $field): bool => $field instanceof Hidden)
                ->assertFormSet(['year' => 2027]);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_create_link_and_upload_submissions_save_null_type_number_and_current_year(): void
    {
        Storage::fake('private');
        Queue::fake();
        Carbon::setTestNow('2026-08-15 10:00:00');

        try {
            $linkTitle = 'Video Sosialisasi Tautan 146 '.Str::random(6);

            Livewire::actingAs($this->pegawai)
                ->test(CreateEvidenceDocument::class)
                ->fillForm([
                    'source_type' => 'link',
                    'external_link' => 'https://drive.google.com/file/d/uji146link/view',
                    'document_name' => $linkTitle,
                    'lk_ids' => [$this->lkZi->id],
                ])
                ->call('create')
                ->assertHasNoFormErrors();

            $linkDoc = EvidenceDocument::where('document_name', $linkTitle)->first();
            $this->assertNotNull($linkDoc);
            $this->assertNull($linkDoc->document_type);
            $this->assertNull($linkDoc->document_number);
            $this->assertSame(2026, $linkDoc->year);
            $this->assertSame('menunggu', $linkDoc->approval_status);
            $this->assertSame('link', $linkDoc->source_type);
            $this->assertTrue(
                DocumentLkLink::where('document_id', $linkDoc->id)
                    ->where('lk_id', $this->lkZi->id)
                    ->where('link_source', 'proposed')
                    ->exists()
            );

            $uploadTitle = 'Laporan Unggah Fisik 146 '.Str::random(6);
            $pdfFile = UploadedFile::fake()->createWithContent(
                'uji_form_146.pdf',
                $this->makeValidPdfContent('Uji Upload 146')
            );

            Livewire::actingAs($this->pegawai)
                ->test(CreateEvidenceDocument::class)
                ->fillForm([
                    'source_type' => 'upload',
                    'attachment' => $pdfFile,
                    'document_name' => $uploadTitle,
                    'lk_ids' => [$this->lkZi->id],
                ])
                ->call('create')
                ->assertHasNoFormErrors();

            $uploadDoc = EvidenceDocument::where('document_name', $uploadTitle)->first();
            $this->assertNotNull($uploadDoc);
            $this->assertNull($uploadDoc->document_type);
            $this->assertNull($uploadDoc->document_number);
            $this->assertSame(2026, $uploadDoc->year);
            $this->assertSame('menunggu', $uploadDoc->approval_status);
            $this->assertSame('upload', $uploadDoc->source_type);
            $this->assertTrue(
                DocumentLkLink::where('document_id', $uploadDoc->id)
                    ->where('lk_id', $this->lkZi->id)
                    ->where('link_source', 'proposed')
                    ->exists()
            );
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_edit_revisi_preserves_old_year_type_and_number_across_calendar_years_and_client_tampering(): void
    {
        Storage::fake('private');
        Queue::fake();
        Carbon::setTestNow('2026-12-29 10:00:00');

        try {
            // 1. Kasus Revisi mode tautan (tahun lama 2024)
            $linkDoc = EvidenceDocument::create([
                'document_name' => 'Dokumen Revisi Tautan Lama '.Str::random(6),
                'document_number' => 'B-LAMA-LINK/2024',
                'year' => 2024,
                'document_type' => 'SK',
                'source_type' => 'link',
                'external_link' => 'https://drive.google.com/file/d/lama2024/view',
                'approval_status' => 'revisi',
                'approval_notes' => 'Mohon perbaiki nama dokumen',
                'processing_status' => 'selesai',
                'uploaded_by' => $this->pegawai->id,
            ]);
            DocumentLkLink::create([
                'document_id' => $linkDoc->id,
                'lk_id' => $this->lkZi->id,
                'link_source' => 'proposed',
                'created_by' => $this->pegawai->id,
            ]);

            $revisedLinkTitle = 'Dokumen Revisi Tautan Diperbarui '.Str::random(6);

            Livewire::actingAs($this->pegawai)
                ->test(EditEvidenceDocument::class, ['record' => $linkDoc->getRouteKey()])
                ->assertFormFieldDoesNotExist('document_type')
                ->assertFormFieldDoesNotExist('document_number')
                ->assertFormFieldExists('year', fn (Field $field): bool => $field instanceof Hidden)
                ->assertFormSet(['year' => 2024])
                ->fillForm([
                    'document_name' => $revisedLinkTitle,
                    'external_link' => 'https://drive.google.com/file/d/lama2024/view',
                    'lk_ids' => [$this->lkZi->id],
                ])
                ->set('data.year', 2026)
                ->call('save')
                ->assertHasNoFormErrors();

            $linkDoc->refresh();
            $this->assertSame($revisedLinkTitle, $linkDoc->document_name);
            $this->assertSame(2024, $linkDoc->year);
            $this->assertSame('B-LAMA-LINK/2024', $linkDoc->document_number);
            $this->assertSame('SK', $linkDoc->document_type);
            $this->assertSame('menunggu', $linkDoc->approval_status);
            $this->assertNull($linkDoc->approval_notes);

            // 2. Kasus Revisi mode unggah berkas (tahun lama 2023)
            $oldPdfPath = 'evidence/'.Str::uuid().'.pdf';
            $oldPdfContent = $this->makeValidPdfContent('Versi Lama 2023');
            Storage::disk('private')->put($oldPdfPath, $oldPdfContent);

            $uploadDoc = EvidenceDocument::create([
                'document_name' => 'Dokumen Revisi Unggah Lama '.Str::random(6),
                'document_number' => 'B-LAMA-UP/2023',
                'year' => 2023,
                'document_type' => 'Laporan',
                'source_type' => 'upload',
                'file_path' => $oldPdfPath,
                'original_filename' => 'lama_2023.pdf',
                'mime_type' => 'application/pdf',
                'file_size_bytes' => strlen($oldPdfContent),
                'file_hash' => hash('sha256', $oldPdfContent),
                'approval_status' => 'revisi',
                'approval_notes' => 'Lampirkan berkas bertanda tangan',
                'processing_status' => 'selesai',
                'uploaded_by' => $this->pegawai->id,
            ]);
            DocumentLkLink::create([
                'document_id' => $uploadDoc->id,
                'lk_id' => $this->lkZi->id,
                'link_source' => 'proposed',
                'created_by' => $this->pegawai->id,
            ]);

            $revisedUploadTitle = 'Dokumen Revisi Unggah Diperbarui '.Str::random(6);
            $newPdfFile = UploadedFile::fake()->createWithContent(
                'revisi_2023.pdf',
                $this->makeValidPdfContent('Versi Revisi Baru')
            );

            Livewire::actingAs($this->pegawai)
                ->test(EditEvidenceDocument::class, ['record' => $uploadDoc->getRouteKey()])
                ->assertFormFieldDoesNotExist('document_type')
                ->assertFormFieldDoesNotExist('document_number')
                ->assertFormFieldExists('year', fn (Field $field): bool => $field instanceof Hidden)
                ->assertFormSet(['year' => 2023])
                ->fillForm([
                    'document_name' => $revisedUploadTitle,
                    'attachment' => $newPdfFile,
                    'lk_ids' => [$this->lkZi->id],
                ])
                ->set('data.year', 2026)
                ->call('save')
                ->assertHasNoFormErrors();

            $uploadDoc->refresh();
            $this->assertSame($revisedUploadTitle, $uploadDoc->document_name);
            $this->assertSame(2023, $uploadDoc->year);
            $this->assertSame('B-LAMA-UP/2023', $uploadDoc->document_number);
            $this->assertSame('Laporan', $uploadDoc->document_type);
            $this->assertSame('menunggu', $uploadDoc->approval_status);
            $this->assertNull($uploadDoc->approval_notes);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_null_type_and_number_render_cleanly_in_queue_detail_cari_similarity_and_download(): void
    {
        Storage::fake('private');

        $newPdfPath = 'evidence/'.Str::uuid().'.pdf';
        $newPdfContent = $this->makeValidPdfContent('Dokumen Baru Tanpa Jenis Nomor');
        Storage::disk('private')->put($newPdfPath, $newPdfContent);

        $newDoc = EvidenceDocument::create([
            'document_name' => 'Dokumen Baru KosongMeta '.Str::random(6),
            'document_number' => null,
            'year' => 2026,
            'document_type' => null,
            'source_type' => 'upload',
            'file_path' => $newPdfPath,
            'original_filename' => 'dokumen_baru.pdf',
            'mime_type' => 'application/pdf',
            'file_size_bytes' => strlen($newPdfContent),
            'file_hash' => hash('sha256', $newPdfContent),
            'approval_status' => 'menunggu',
            'processing_status' => 'selesai',
            'uploaded_by' => $this->pegawai->id,
        ]);

        $legacyPdfPath = 'evidence/'.Str::uuid().'.pdf';
        $legacyPdfContent = $this->makeValidPdfContent('Dokumen Lama Lengkap');
        Storage::disk('private')->put($legacyPdfPath, $legacyPdfContent);

        $legacyDoc = EvidenceDocument::create([
            'document_name' => 'Dokumen Lama LengkapMeta '.Str::random(6),
            'document_number' => 'B-01/2026',
            'year' => 2025,
            'document_type' => 'SK',
            'source_type' => 'upload',
            'file_path' => $legacyPdfPath,
            'original_filename' => 'dokumen_lama.pdf',
            'mime_type' => 'application/pdf',
            'file_size_bytes' => strlen($legacyPdfContent),
            'file_hash' => hash('sha256', $legacyPdfContent),
            'approval_status' => 'menunggu',
            'processing_status' => 'selesai',
            'uploaded_by' => $this->pegawai->id,
        ]);

        // 1. Antrean Verifikasi: dokumen baru tanpa label Jenis/Nomor menggantung; dokumen lama tetap tampil
        Livewire::actingAs($this->admin)
            ->test(VerificationQueuePage::class)
            ->set('search', $newDoc->document_name)
            ->assertSee($newDoc->document_name)
            ->assertSee('Tahun 2026')
            ->assertDontSee('Jenis:')
            ->assertDontSee('Nomor:');

        Livewire::actingAs($this->admin)
            ->test(VerificationQueuePage::class)
            ->set('search', $legacyDoc->document_name)
            ->assertSee($legacyDoc->document_name)
            ->assertSee('Tahun 2025')
            ->assertSee('Jenis: SK')
            ->assertSee('Nomor: B-01/2026');

        // 2. Halaman Detail (View / Infolist)
        $this->actingAs($this->pegawai)
            ->get("/admin/evidence-documents/{$newDoc->id}")
            ->assertOk()
            ->assertSee('Tahun Dokumen')
            ->assertSee('2026')
            ->assertDontSee('Nomor Dokumen')
            ->assertDontSee('Jenis Dokumen');

        $this->actingAs($this->pegawai)
            ->get("/admin/evidence-documents/{$legacyDoc->id}")
            ->assertOk()
            ->assertSee('Nomor Dokumen')
            ->assertSee('B-01/2026')
            ->assertSee('Jenis Dokumen')
            ->assertSee('SK');

        // 3. Cari Dokumen (tidak diubah) + Unduhan Aman untuk dokumen baru yang disetujui
        $newDoc->update(['approval_status' => 'disetujui']);
        DocumentLkLink::create([
            'document_id' => $newDoc->id,
            'lk_id' => $this->lkZi->id,
            'link_source' => 'admin',
            'created_by' => $this->admin->id,
        ]);

        Livewire::actingAs($this->pegawai)
            ->test(CariDokumenPage::class)
            ->set('query', $newDoc->document_name)
            ->call('search')
            ->assertSee($newDoc->document_name)
            ->assertSee('2026')
            ->assertSee('✔')
            ->assertDontSee('Nomor:');

        $downloadResp = $this->actingAs($this->pegawai)->get("/evidence/download/{$newDoc->id}");
        $downloadResp->assertOk();
        $this->assertStringContainsString('ZI_', (string) $downloadResp->headers->get('content-disposition'));

        // 4. similar_warning di form tidak memunculkan kotak peringatan kuning palsu saat tidak ada kandidat mirip
        Livewire::actingAs($this->pegawai)
            ->test(CreateEvidenceDocument::class)
            ->set('data.document_name', 'JudulSuperUnikZxq987654321'.Str::random(6))
            ->assertSee('Belum ada dokumen serupa yang terdaftar')
            ->assertDontSee('Perhatian: Ditemukan dokumen mirip di sistem');
    }

    public function test_upload_service_defaults_year_to_current_year_when_omitted(): void
    {
        Storage::fake('private');
        Queue::fake();
        Carbon::setTestNow('2027-05-01 08:00:00');

        try {
            /** @var EvidenceUploadService $service */
            $service = app(EvidenceUploadService::class);

            $file1 = UploadedFile::fake()->createWithContent('tanpa_tahun.pdf', $this->makeValidPdfContent('Tanpa Tahun'));
            $doc1 = $service->upload($file1, [
                'document_name' => 'Dokumen Upload Tanpa Key Year',
            ], $this->pegawai);

            $this->assertSame(2027, $doc1->year);
            $this->assertNull($doc1->document_type);
            $this->assertNull($doc1->document_number);

            $file2 = UploadedFile::fake()->createWithContent('tahun_kosong.pdf', $this->makeValidPdfContent('Tahun Kosong'));
            $doc2 = $service->upload($file2, [
                'document_name' => 'Dokumen Upload Year String Kosong',
                'year' => '',
            ], $this->pegawai);

            $this->assertSame(2027, $doc2->year);

            $doc3 = $service->createLinkSubmission([
                'document_name' => 'Dokumen Link Year String Kosong',
                'external_link' => 'https://drive.google.com/file/d/link2027/view',
                'year' => '',
            ], $this->pegawai);

            $this->assertSame(2027, $doc3->year);
        } finally {
            Carbon::setTestNow();
        }
    }
}
