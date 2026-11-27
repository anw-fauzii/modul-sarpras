<?php

namespace App\Models\Admin\Inventaris;

use App\Models\Admin\Master\Ruangan;
use App\Models\User;
use App\Traits\HasSqid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('sarpras_riwayat_aset')]
#[Fillable([
    'aset_id',
    'user_id',
    'jenis_aktivitas',
    'ruangan_lama_id',
    'ruangan_baru_id',
    'kondisi_lama',
    'kondisi_baru',
    'status_lama',
    'status_baru',
    'catatan',
])]
class RiwayatAset extends Model
{
    use HasFactory, HasSqid;

    public const AKTIVITAS_REGISTRASI = 'registrasi';

    public const AKTIVITAS_MUTASI_RUANGAN = 'mutasi_ruangan';

    public const AKTIVITAS_PERUBAHAN_KONDISI = 'perubahan_kondisi';

    public const AKTIVITAS_PERUBAHAN_STATUS = 'perubahan_status';

    public const AKTIVITAS_PERUBAHAN_DATA = 'perubahan_data';

    public const AKTIVITAS_PENGHAPUSAN = 'penghapusan';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'aset_id' => 'integer',
            'user_id' => 'integer',
            'ruangan_lama_id' => 'integer',
            'ruangan_baru_id' => 'integer',
        ];
    }

    /**
     * Daftar label aktivitas riwayat unit aset.
     *
     * @return array<string, string>
     */
    public static function aktivitasOptions(): array
    {
        return [
            self::AKTIVITAS_REGISTRASI => 'Registrasi Unit',
            self::AKTIVITAS_MUTASI_RUANGAN => 'Mutasi Ruangan',
            self::AKTIVITAS_PERUBAHAN_KONDISI => 'Perubahan Kondisi',
            self::AKTIVITAS_PERUBAHAN_STATUS => 'Perubahan Status',
            self::AKTIVITAS_PERUBAHAN_DATA => 'Pembaruan Data',
            self::AKTIVITAS_PENGHAPUSAN => 'Penghapusan Unit',
        ];
    }

    public function getAktivitasLabelAttribute(): string
    {
        return self::aktivitasOptions()[$this->jenis_aktivitas] ?? (string) $this->jenis_aktivitas;
    }

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class, 'aset_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function ruanganLama(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_lama_id');
    }

    public function ruanganBaru(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_baru_id');
    }
}

