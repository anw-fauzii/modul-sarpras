<?php

namespace App\Services\Admin\Master;

use App\Models\Admin\Master\Kategori;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

class KategoriService
{
    /**
     * Ambil seluruh data kategori yang sesuai filter untuk DataTables (anti N+1).
     *
     * @param  array<string, mixed>  $filters
     * @return EloquentCollection<int, Kategori>
     */
    public function listAll(array $filters = []): EloquentCollection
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
     * @return Builder<Kategori>
     */
    protected function buildListQuery(array $filters = []): Builder
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $jenis = $filters['jenis'] ?? null;

        return Kategori::query()
            ->when(method_exists(Kategori::class, 'dataBarangs'), fn (Builder $query): Builder => $query->withCount('dataBarangs'))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $keyword = "%{$search}%";
                $query->where(function (Builder $nested) use ($keyword): void {
                    $nested->where('kode', 'like', $keyword)
                        ->orWhere('nama', 'like', $keyword);
                });
            })
            ->when(
                is_string($jenis) && array_key_exists($jenis, Kategori::jenisOptions()),
                fn (Builder $query): Builder => $query->where('jenis', $jenis)
            )
            ->orderBy('kode')
            ->orderBy('nama');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data): Kategori
    {
        return Kategori::create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Kategori $kategori, array $data): bool
    {
        return $kategori->update($data);
    }

    public function delete(Kategori $kategori): bool
    {
        if (method_exists($kategori, 'dataBarangs')) {
            $hasRelated = array_key_exists('data_barangs_count', $kategori->getAttributes())
                ? (int) $kategori->getAttribute('data_barangs_count') > 0
                : $kategori->dataBarangs()->exists();

            if ($hasRelated) {
                return false;
            }
        }

        return (bool) $kategori->delete();
    }
}
