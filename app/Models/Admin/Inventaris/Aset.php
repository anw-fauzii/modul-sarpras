<?php

namespace App\Models\Admin\Inventaris;

use App\Models\Admin\Master\DataBarang;
use App\Models\Admin\Master\Ruangan;
use App\Traits\HasSqid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('sarpras_aset')]
#[Fillable(['data_barang_id', 'ruangan_id', 'kode_inventaris', 'kondisi', 'status', 'keterangan'])]
class Aset extends Model
{
    use HasFactory, HasSqid, SoftDeletes;

    public const KONDISI_BAIK = 'baik';

    public const KONDISI_RUSAK_RINGAN = 'rusak_ringan';

    public const KONDISI_RUSAK_BERAT = 'rusak_berat';

    public const KONDISI_HILANG = 'hilang';

    public const STATUS_AKTIF = 'aktif';

    public const STATUS_PERBAIKAN = 'perbaikan';

    public const STATUS_AFKIR = 'afkir';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data_barang_id' => 'integer',
            'ruangan_id' => 'integer',
        ];
    }

    /**
     * Daftar opsi kondisi fisik unit aset.
     *
     * @return array<string, string>
     */
    public static function kondisiOptions(): array
    {
        return [
            self::KONDISI_BAIK => 'Baik',
            self::KONDISI_RUSAK_RINGAN => 'Rusak Ringan',
            self::KONDISI_RUSAK_BERAT => 'Rusak Berat',
            self::KONDISI_HILANG => 'Hilang',
        ];
    }

    /**
     * Daftar opsi status operasional unit aset.
     *
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_AKTIF => 'Aktif',
            self::STATUS_PERBAIKAN => 'Perbaikan',
            self::STATUS_AFKIR => 'Afkir',
        ];
    }

    /**
     * Format kode inventaris unit aset mengikuti pola {KODE_BARANG}.{TAHUN}.{0001}.
     */
    public static function formatKodeInventaris(string $kodeBarang, int $tahun, int $sequence): string
    {
        return sprintf('%s.%d.%04d', strtoupper(trim($kodeBarang)), $tahun, $sequence);
    }

    public function getKondisiLabelAttribute(): string
    {
        return self::kondisiOptions()[$this->kondisi] ?? (string) $this->kondisi;
    }

    public function getKondisiBadgeClassAttribute(): string
    {
        return match ($this->kondisi) {
            self::KONDISI_BAIK => 'badge-success',
            self::KONDISI_RUSAK_RINGAN => 'badge-warning',
            self::KONDISI_RUSAK_BERAT => 'badge-danger',
            self::KONDISI_HILANG => 'badge-dark',
            default => 'badge-secondary',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statusOptions()[$this->status] ?? (string) $this->status;
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_AKTIF => 'badge-success',
            self::STATUS_PERBAIKAN => 'badge-warning',
            self::STATUS_AFKIR => 'badge-secondary',
            default => 'badge-secondary',
        };
    }

    public function dataBarang(): BelongsTo
    {
        return $this->belongsTo(DataBarang::class, 'data_barang_id');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_id');
    }

    /**
     * @return HasMany<RiwayatAset, $this>
     */
    public function riwayats(): HasMany
    {
        return $this->hasMany(RiwayatAset::class, 'aset_id')
            ->latest('created_at')
            ->latest('id');
    }
}
