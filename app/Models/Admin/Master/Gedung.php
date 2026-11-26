<?php

namespace App\Models\Admin\Master;

use App\Traits\HasSqid;
use Database\Factories\Admin\Master\GedungFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('sarpras_master_gedung')]
#[Fillable(['kode_gedung', 'nama_gedung', 'lokasi', 'jumlah_lantai', 'keterangan', 'is_active'])]
class Gedung extends Model
{
    /** @use HasFactory<GedungFactory> */
    use HasFactory, HasSqid, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah_lantai' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Ruangan, $this>
     */
    public function ruangans(): HasMany
    {
        return $this->hasMany(Ruangan::class, 'gedung_id');
    }
}
