<?php

namespace App\Models\Admin\Master;

use App\Traits\HasSqid;
use Database\Factories\Admin\Master\KategoriFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('sarpras_master_kategori')]
#[Fillable(['kode', 'nama', 'jenis'])]
class Kategori extends Model
{
    /** @use HasFactory<KategoriFactory> */
    use HasFactory, HasSqid, SoftDeletes;

    public const JENIS_ASET_TETAP = 'aset_tetap';

    public const JENIS_HABIS_PAKAI = 'habis_pakai';

    /**
     * @return array<string, string>
     */
    public static function jenisOptions(): array
    {
        return [
            self::JENIS_ASET_TETAP => 'Aset Tetap',
            self::JENIS_HABIS_PAKAI => 'Habis Pakai',
        ];
    }

    public function getJenisLabelAttribute(): string
    {
        return self::jenisOptions()[$this->jenis] ?? (string) $this->jenis;
    }

    /**
     * @return HasMany<DataBarang, $this>
     */
    public function dataBarangs(): HasMany
    {
        return $this->hasMany(DataBarang::class, 'kategori_id');
    }
}
