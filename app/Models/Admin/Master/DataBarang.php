<?php

namespace App\Models\Admin\Master;

use App\Models\Admin\Inventaris\Aset;
use App\Traits\HasSqid;
use Database\Factories\Admin\Master\DataBarangFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('sarpras_master_data_barang')]
#[Fillable(['kategori_id', 'kode_barang', 'nama_barang', 'satuan', 'spesifikasi_umum'])]
class DataBarang extends Model
{
    /** @use HasFactory<DataBarangFactory> */
    use HasFactory, HasSqid, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kategori_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Kategori, $this>
     */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    public function asets(): HasMany
    {
        return $this->hasMany(Aset::class, 'data_barang_id');
    }
}
