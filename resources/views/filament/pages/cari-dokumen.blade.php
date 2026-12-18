<x-filament-panels::page>
    <div class="cd-page">
        @php
            $hasQuery = $this->hasSearchQuery();
            $canManageMarkup = auth()->user()?->hasPermission('evidence.manage_markup');
            $ownSummary = $this->getOwnSubmissionSummary();
        @endphp

        {{-- Judul Halaman & Pilihan Kategori LK --}}
        <div class="cd-header">
            <div class="cd-header-text">
                <h1 class="cd-title">
                    Cari Dokumen Bukti Dukung
                </h1>
                <p class="cd-subtitle">
                    Ketik nama atau nomor dokumen. Klik tanda centang hijau (✔) untuk mengunduh berkas.
                </p>
            </div>

            <div class="cd-segmented" role="group" aria-label="Filter kategori Lembar Kerja">
                <button
                    type="button"
                    wire:click="setCategory(null)"
                    aria-pressed="{{ $category === null ? 'true' : 'false' }}"
                    class="cd-seg-btn {{ $category === null ? 'cd-seg-btn-active' : '' }}">
                    Semua LK
                </button>
                <button
                    type="button"
                    wire:click="setCategory('internal')"
                    aria-pressed="{{ $category === 'internal' ? 'true' : 'false' }}"
                    class="cd-seg-btn {{ $category === 'internal' ? 'cd-seg-btn-active' : '' }}">
                    Internal
                </button>
                <button
                    type="button"
                    wire:click="setCategory('eksternal')"
                    aria-pressed="{{ $category === 'eksternal' ? 'true' : 'false' }}"
                    class="cd-seg-btn {{ $category === 'eksternal' ? 'cd-seg-btn-active' : '' }}">
                    Eksternal
                </button>
            </div>
        </div>

        {{-- Kotak Pencarian & Filter --}}
        <form wire:submit.prevent="search" class="studio-search-card studio-fade-in">
            <div class="studio-search-wrap">
                <svg class="studio-search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input
                    type="text"
                    wire:model.live.debounce.300ms="query"
                    placeholder="Ketikkan nama dokumen, nomor SK, atau kata kunci..."
                    class="w-full studio-search-input studio-search-input-with-icon" />
                <div
                    wire:loading.flex
                    wire:target="query"
                    role="status"
                    aria-live="polite"
                    class="studio-search-loading">
                    <span class="studio-spinner" aria-hidden="true"></span>
                    <span>Mencari...</span>
                </div>
            </div>

            <div class="cd-filter-wrap">
                <select
                    wire:model.live="document_type"
                    aria-label="Filter jenis dokumen"
                    class="w-full studio-filter-pill">
                    <option value="">Semua Jenis</option>
                    <option value="SK">Surat Keputusan (SK)</option>
                    <option value="SOP">SOP</option>
                    <option value="Laporan">Laporan</option>
                    <option value="Surat Edaran">Surat Edaran</option>
                    <option value="Data">Data / Statistik</option>
                    <option value="Lainnya">Lainnya</option>
                </select>
            </div>

            <div class="cd-filter-wrap">
                <select
                    wire:model.live="year"
                    aria-label="Filter tahun dokumen"
                    class="w-full studio-filter-pill">
                    <option value="">Semua Tahun</option>
                    @for ($y = (int) date('Y'); $y >= 2020; $y--)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endfor
                </select>
            </div>

            <div class="cd-search-btn-wrap">
                <button
                    type="submit"
                    class="w-full cd-btn-primary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <span>Cari Dokumen</span>
                </button>
            </div>
        </form>

        {{-- Cek Berkas Sebelum Unggah --}}
        <div class="studio-check-card studio-fade-in studio-stagger-1">
            <div class="studio-check-head">
                <span class="studio-icon-tile studio-icon-tile-blue" aria-hidden="true">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
                <div>
                    <h2 class="studio-card-title">
                        Cek Berkas Sebelum Unggah
                    </h2>
                    <p class="studio-card-note">
                        Pilih berkas untuk mengecek apakah sudah ada di perpustakaan. Berkas tidak disimpan.
                    </p>
                </div>
            </div>

            <div class="studio-check-row">
                <input
                    type="file"
                    wire:model="checkFile"
                    accept=".pdf,.docx,.xlsx,.jpg,.jpeg,.png"
                    class="cd-file-input" />

                <button
                    type="button"
                    wire:click="checkUploadedFile"
                    wire:loading.attr="disabled"
                    class="cd-btn-secondary">
                    <span>Periksa Berkas</span>
                </button>
            </div>

            @error('checkFile')
                <p class="cd-error-text">{{ $message }}</p>
            @enderror

            @if ($checkStatus === 'identical' && $checkIdentical)
                <div class="space-y-1.5 studio-status-box studio-fade-in" style="background-color: var(--status-rejected-bg); border: 1px solid var(--status-rejected-border); color: var(--status-rejected-text);">
                    <div class="cd-status-title">Ditolak — Dokumen Sudah Ada</div>
                    <div><strong>Judul:</strong> {{ $checkIdentical['judul'] }}</div>
                    <div><strong>Pengunggah:</strong> {{ $checkIdentical['uploader_name'] }}</div>
                    <div><strong>Status:</strong> {{ $checkIdentical['approval_status'] }}</div>
                    <div>
                        <strong>Lembar Kerja:</strong>
                        {{ ! empty($checkIdentical['lks']) ? implode(', ', $checkIdentical['lks']) : 'Belum terhubung ke LK resmi' }}
                    </div>
                </div>
            @elseif ($checkStatus === 'similar')
                <div class="space-y-2 studio-status-box studio-fade-in" style="background-color: var(--status-pending-bg); border: 1px solid var(--status-pending-border); color: var(--status-pending-text);">
                    <div class="cd-status-title">Peringatan: Ditemukan Dokumen Mirip (Boleh Tetap Unggah)</div>
                    <p>{{ $checkMessage }}</p>
                    <ul class="space-y-1.5 list-disc pl-5">
                        @foreach ($checkSimilar as $cand)
                            <li>
                                <strong>{{ $cand['document_name'] }}</strong>
                                — Kemiripan {{ $cand['similarity_score'] }}%
                                • Status: {{ $cand['approval_status'] }}
                                @if (! empty($cand['lks']))
                                    • LK: {{ implode(', ', $cand['lks']) }}
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    <div class="pt-2">
                        <a href="/admin/evidence-documents/create" class="cd-btn-primary cd-btn-sm">
                            Tetap Lanjutkan ke Halaman Unggah
                        </a>
                    </div>
                </div>
            @elseif ($checkStatus === 'clear')
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 studio-status-box studio-fade-in" style="background-color: var(--status-approved-bg); border: 1px solid var(--status-approved-border); color: var(--status-approved-text);">
                    <div class="cd-status-title">
                        {{ $checkMessage }}
                    </div>
                    <a href="/admin/evidence-documents/create" class="cd-btn-success cd-btn-sm">
                        Unggah Dokumen Baru
                    </a>
                </div>
            @endif
        </div>

        {{-- Ringkasan Status Pengajuan Milik Sendiri (Tanpa Centang di Matriks Resmi) --}}
        @if ($ownSummary['total'] > 0)
            <div class="cd-own-summary">
                <div>
                    <strong>Status Pengajuan Anda (belum masuk matriks resmi tanpa centang):</strong>
                    Menunggu ({{ $ownSummary['menunggu'] }}),
                    Perlu Revisi ({{ $ownSummary['revisi'] }}),
                    Ditolak ({{ $ownSummary['ditolak'] }}).
                </div>
                <a href="/admin/evidence-documents" class="cd-link whitespace-nowrap">
                    Lihat Pengajuan Saya &rarr;
                </a>
            </div>
        @endif

        {{-- Tabel Matriks 6 Lembar Kerja (Hanya tampil bila kata kunci pencarian terisi) --}}
        @if (! $hasQuery)
            <div class="vintage-hint-card studio-fade-in studio-stagger-2">
                <div class="cd-hint-icon" aria-hidden="true">
                    <div class="cd-hint-books">
                        <span class="cd-hint-book cd-hint-book-1"></span>
                        <span class="cd-hint-book cd-hint-book-2"></span>
                        <span class="cd-hint-book cd-hint-book-3"></span>
                        <span class="cd-hint-book cd-hint-book-4"></span>
                        <span class="cd-hint-book cd-hint-book-5"></span>
                        <span class="cd-hint-book cd-hint-book-6"></span>
                    </div>
                    <span class="cd-hint-shelf"></span>
                </div>
                <p class="cd-hint-text">
                    Ketik nama dokumen di kotak pencarian untuk melihat dokumen itu ada di Lembar Kerja mana saja.
                </p>
            </div>
        @else
            @php
                $matrixData = $this->getMatrixData();
                $allLks = $matrixData['columns']['internal']->merge($matrixData['columns']['eksternal']);
            @endphp
            <div class="cd-matrix-card overflow-hidden studio-fade-in studio-stagger-2">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse cd-matrix-table">
                        <thead>
                            <tr>
                                <th class="sticky left-0 z-10 studio-doc-name-cell">
                                    Dokumen Bukti Dukung Resmi
                                </th>
                                <th class="text-center studio-col-year">Tahun</th>
                                <th class="text-center studio-col-type">Jenis</th>
                                @foreach ($allLks as $lk)
                                    <th class="studio-lk-col" title="{{ $lk->name }} ({{ ucfirst($lk->category) }})">
                                        <div class="inline-flex font-semibold" data-lk="{{ $lk->code }}">{{ $lk->code }}</div>
                                    </th>
                                @endforeach
                                @if ($canManageMarkup)
                                    <th class="text-center studio-col-action">
                                        Aksi
                                    </th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($matrixData['rows'] as $row)
                                <tr class="studio-table-row">
                                    <td class="sticky left-0 z-10 studio-doc-name-cell">
                                        <div class="cd-doc-name">
                                            {{ $row['document_name'] }}
                                        </div>
                                        @if ($row['document_number'])
                                            <div class="cd-doc-number">
                                                Nomor: {{ $row['document_number'] }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="text-center num cd-doc-year">
                                        {{ $row['year'] }}
                                    </td>
                                    <td class="text-center">
                                        @if (filled($row['document_type']))
                                            <span class="inline-flex studio-badge-type cd-type-badge">
                                                {{ $row['document_type'] }}
                                            </span>
                                        @else
                                            <span class="cd-muted-dash">-</span>
                                        @endif
                                    </td>
                                    @foreach ($allLks as $lk)
                                        @php
                                            $cell = $row['cells'][$lk->code] ?? ['has_match' => false, 'symbol' => ''];
                                        @endphp
                                        <td class="text-center cd-lk-cell">
                                            @if ($cell['has_match'])
                                                <button
                                                    type="button"
                                                    wire:click="toggleDownloadSection('{{ $row['document_id'] }}')"
                                                    class="vintage-check-btn"
                                                    title="Klik untuk mengunduh atau membuka tautan dokumen">
                                                    {{ $cell['symbol'] }}
                                                </button>
                                            @endif
                                        </td>
                                    @endforeach
                                    @if ($canManageMarkup)
                                        <td class="text-center cd-action-cell">
                                            <button
                                                type="button"
                                                wire:click="openEditMarkup('{{ $row['document_id'] }}', {{ json_encode($row['selected_lk_ids'] ?? []) }})"
                                                class="cd-btn-secondary cd-btn-xs">
                                                Ubah LK
                                            </button>
                                        </td>
                                    @endif
                                </tr>

                                @if ($expandedDocId === $row['document_id'])
                                    @php
                                        $safeExternalLink = (! empty($row['external_link']) && preg_match('/^https?:\/\//i', (string) $row['external_link']))
                                            ? (string) $row['external_link']
                                            : null;
                                    @endphp
                                    <tr class="cd-expanded-row">
                                        <td colspan="{{ count($allLks) + ($canManageMarkup ? 4 : 3) }}">
                                            <div class="studio-panel-fade flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                                <div>
                                                    <div class="cd-expanded-title">
                                                        Unduh / Akses Dokumen: {{ $row['document_name'] }}
                                                    </div>
                                                    @if ($row['document_number'])
                                                        <div class="cd-doc-number">
                                                            Nomor: {{ $row['document_number'] }}
                                                        </div>
                                                    @endif
                                                </div>
                                                <div class="flex flex-wrap items-center gap-2.5">
                                                    @if (! empty($row['has_file']))
                                                        <a
                                                            href="{{ route('evidence.download', $row['document_id']) }}"
                                                            target="_blank"
                                                            class="cd-btn-primary cd-btn-sm">
                                                            <span>Unduh Dokumen</span>
                                                        </a>
                                                    @endif

                                                    @if ($safeExternalLink !== null)
                                                        <a
                                                            href="{{ $safeExternalLink }}"
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            class="cd-btn-secondary cd-btn-sm">
                                                            <span>Buka Tautan</span>
                                                        </a>
                                                    @endif

                                                    <button
                                                        type="button"
                                                        wire:click="toggleDownloadSection('{{ $row['document_id'] }}')"
                                                        class="cd-btn-secondary cd-btn-sm">
                                                        Tutup
                                                    </button>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                            @empty
                                <tr>
                                    <td colspan="{{ count($allLks) + ($canManageMarkup ? 4 : 3) }}" class="cd-matrix-empty">
                                        Dokumen belum ada di perpustakaan. Silakan unggah lewat menu Unggah Bukti.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($matrixData['paginator']->hasPages())
                    <div class="cd-matrix-pagination">
                        {{ $matrixData['paginator']->links() }}
                    </div>
                @endif
            </div>
        @endif

        {{-- Modal Ubah Pemetaan LK oleh Admin --}}
        @if ($editingDocId)
            <div class="fixed inset-0 z-50 flex items-center justify-center p-4 studio-modal-backdrop">
                <div class="w-full max-w-lg cd-modal-card p-6 space-y-4 studio-fade-in">
                    <div class="flex items-start justify-between gap-3 pb-3 cd-modal-head">
                        <div>
                            <h3 class="cd-modal-title">
                                Ubah Pilihan Lembar Kerja
                            </h3>
                            <p class="cd-modal-sub truncate max-w-md">
                                {{ $editingDocName }}
                            </p>
                        </div>
                        <button
                            type="button"
                            wire:click="closeEditMarkup"
                            class="cd-btn-secondary cd-btn-xs"
                            aria-label="Tutup">
                            ✕
                        </button>
                    </div>

                    <div class="space-y-3">
                        <label class="block cd-modal-label">
                            Pilih Lembar Kerja Resmi yang Terkait:
                        </label>
                        <div class="grid grid-cols-2 gap-2 max-h-60 overflow-y-auto p-1">
                            @foreach ($this->getAllActiveLks() as $alk)
                                <label class="flex items-center gap-2.5 p-3 cursor-pointer cd-lk-option" data-lk="{{ $alk->code }}">
                                    <input
                                        type="checkbox"
                                        wire:model="editingLkIds"
                                        value="{{ $alk->id }}"
                                        class="w-4 h-4 rounded" />
                                    <span class="font-bold">{{ $alk->code }}</span>
                                    <span class="cd-lk-option-name truncate">({{ $alk->name }})</span>
                                </label>
                            @endforeach
                        </div>
                        @error('editingLkIds')
                            <p class="cd-error-text">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-3 cd-modal-foot">
                        <button
                            type="button"
                            wire:click="closeEditMarkup"
                            class="cd-btn-secondary">
                            Batal
                        </button>
                        <button
                            type="button"
                            wire:click="saveRevisedMarkup"
                            class="cd-btn-primary cd-btn-sm">
                            Simpan Perubahan
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
