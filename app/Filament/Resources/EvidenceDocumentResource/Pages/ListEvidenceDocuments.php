<?php

declare(strict_types=1);

namespace App\Filament\Resources\EvidenceDocumentResource\Pages;

use App\Filament\Resources\EvidenceDocumentResource;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ListEvidenceDocuments extends ListRecords
{
    protected static string $resource = EvidenceDocumentResource::class;

    protected static ?string $title = 'Unggah Bukti';

    protected ?string $subheading = 'Kirim bukti dukung baru, atau lihat status kiriman Anda.';

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $counts = EvidenceDocumentResource::getEloquentQuery()
            ->selectRaw('approval_status, COUNT(*) as total')
            ->groupBy('approval_status')
            ->pluck('total', 'approval_status');

        $totalAll = (int) $counts->sum();

        return [
            'semua' => Tab::make('Semua')
                ->badge($totalAll),
            'menunggu' => Tab::make('Menunggu')
                ->badge((int) ($counts['menunggu'] ?? 0))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('approval_status', 'menunggu')),
            'revisi' => Tab::make('Perlu Revisi')
                ->badge((int) ($counts['revisi'] ?? 0))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('approval_status', 'revisi')),
            'disetujui' => Tab::make('Disetujui')
                ->badge((int) ($counts['disetujui'] ?? 0))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('approval_status', 'disetujui')),
            'ditolak' => Tab::make('Ditolak')
                ->badge((int) ($counts['ditolak'] ?? 0))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('approval_status', 'ditolak')),
        ];
    }

    public function table(Table $table): Table
    {
        return parent::table($table)
            ->emptyStateHeading(fn (): string => $this->isAllTabActive()
                ? 'Belum ada kiriman'
                : 'Tidak ada kiriman dengan status ini.')
            ->emptyStateDescription(fn (): ?string => $this->isAllTabActive()
                ? 'Klik tombol di bawah untuk mengirim bukti dukung pertama Anda.'
                : null)
            ->emptyStateActions([
                Tables\Actions\CreateAction::make()
                    ->label('Unggah Bukti')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->button()
                    ->visible(fn (): bool => $this->isAllTabActive()),
            ], shouldOverwriteExistingActions: true);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Unggah Bukti')
                ->icon('heroicon-o-arrow-up-tray')
                ->button(),
        ];
    }

    private function isAllTabActive(): bool
    {
        return ! in_array($this->activeTab, ['menunggu', 'revisi', 'disetujui', 'ditolak'], true);
    }
}
