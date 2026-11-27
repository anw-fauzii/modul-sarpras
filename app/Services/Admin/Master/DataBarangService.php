<?php

namespace App\Services\Admin\Master;

use App\Models\Admin\Master\DataBarang;
use App\Models\Admin\Master\Kategori;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class DataBarangService
{
    /**
     * Ambil seluruh data barang yang sesuai filter untuk DataTables (anti N+1).
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, DataBarang>
     */
    public function listAll(array $filters = []): Collection
    {
        return $this->buildListQuery($filters)->get();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return $this->buildListQuery($filters)
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<DataBarang>
     */
    protected function buildListQuery(array $filters = []): Builder
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $kategoriId = $filters['kategori_id'] ?? null;

        return DataBarang::query()
            ->with(['kategori'])
            ->when(method_exists(DataBarang::class, 'asets'), fn (Builder $query): Builder => $query->withCount('asets'))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $keyword = "%{$search}%";
                $query->where(function (Builder $nested) use ($keyword): void {
                    $nested->where('kode_barang', 'like', $keyword)
                        ->orWhere('nama_barang', 'like', $keyword)
                        ->orWhere('satuan', 'like', $keyword)
                        ->orWhereHas('kategori', function (Builder $kategoriQuery) use ($keyword): void {
                            $kategoriQuery->where('kode', 'like', $keyword)
                                ->orWhere('nama', 'like', $keyword);
                        });
                });
            })
            ->when($kategoriId !== null && $kategoriId !== '', fn (Builder $query): Builder => $query->where('kategori_id', (int) $kategoriId))
            ->orderBy('kode_barang')
            ->orderBy('nama_barang');
    }

    /**
     * @return Collection<int, Kategori>
     */
    public function getKategoriOptions(): Collection
    {
        return Kategori::query()
            ->select(['id', 'kode', 'nama', 'jenis'])
            ->orderBy('kode')
            ->orderBy('nama')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data): DataBarang
    {
        return DataBarang::create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(DataBarang $dataBarang, array $data): bool
    {
        return $dataBarang->update($data);
    }

    public function delete(DataBarang $dataBarang): bool
    {
        if (method_exists($dataBarang, 'asets')) {
            $hasRelated = array_key_exists('asets_count', $dataBarang->getAttributes())
                ? (int) $dataBarang->getAttribute('asets_count') > 0
                : $dataBarang->asets()->exists();

            if ($hasRelated) {
                return false;
            }
        }

        return (bool) $dataBarang->delete();
    }
}
