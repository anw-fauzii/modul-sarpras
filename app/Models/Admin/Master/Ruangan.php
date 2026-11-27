<?php

namespace App\Models\Admin\Master;

use App\Models\Admin\Inventaris\Aset;
use App\Traits\HasSqid;
use Database\Factories\Admin\Master\RuanganFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('sarpras_master_ruangan')]
#[Fillable(['gedung_id', 'kode_ruangan', 'nama_ruangan', 'lantai', 'kapasitas', 'keterangan', 'is_active'])]
class Ruangan extends Model
{
    /** @use HasFactory<RuanganFactory> */
    use HasFactory, HasSqid, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gedung_id' => 'integer',
            'lantai' => 'integer',
            'kapasitas' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Gedung, $this>
     */
    public function gedung(): BelongsTo
    {
        return $this->belongsTo(Gedung::class, 'gedung_id');
    }

    public function asets(): HasMany
    {
        return $this->hasMany(Aset::class, 'ruangan_id');
    }
}
