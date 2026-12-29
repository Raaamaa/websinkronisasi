<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class LkDocumentHistory extends Model
{
    use HasUuids;

    /**
     * Kode Lembar Kerja resmi yang diterima oleh tabel riwayat Auto-LK.
     *
     * @var list<string>
     */
    public const VALID_LK_CODES = [
        'KIP',
        'PEKPPP',
        'ZI',
        'SAKIP',
        'DATA_SEKTORAL',
        'DATA_SEKUNDER',
    ];

    protected $table = 'lk_document_history';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'lk_code',
        'source_name',
        'normalized_name',
    ];

    /**
     * Opsi B privasi: nama mentah dari CSV dilarang terserialisasi ke payload publik/UI.
     *
     * @var list<string>
     */
    protected $hidden = [
        'source_name',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
