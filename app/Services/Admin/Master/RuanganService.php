<?php

namespace App\Services\Admin\Master;

use App\Models\Admin\Master\Gedung;
use App\Models\Admin\Master\Ruangan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class RuanganService
{
    /**
     * Ambil seluruh data ruangan yang sesuai filter untuk DataTables (anti N+1).
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Ruangan>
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
     * @return Builder<Ruangan>
     */
    protected function buildListQuery(array $filters = []): Builder
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $gedungId = $filters['gedung_id'] ?? null;
        $status = $filters['status'] ?? null;

        return Ruangan::query()
            ->with(['gedung'])
            ->when(method_exists(Ruangan::class, 'asets'), fn (Builder $query): Builder => $query->withCount('asets'))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $keyword = "%{$search}%";
                $query->where(function (Builder $nested) use ($keyword): void {
                    $nested->where('kode_ruangan', 'like', $keyword)
                        ->orWhere('nama_ruangan', 'like', $keyword)
                        ->orWhereHas('gedung', function (Builder $gedungQuery) use ($keyword): void {
                            $gedungQuery->where('kode_gedung', 'like', $keyword)
                                ->orWhere('nama_gedung', 'like', $keyword);
                        });
                });
            })
            ->when($gedungId !== null && $gedungId !== '', fn (Builder $query): Builder => $query->where('gedung_id', (int) $gedungId))
            ->when($status === '1' || $status === '0', fn (Builder $query): Builder => $query->where('is_active', $status === '1'))
            ->orderBy('kode_ruangan')
            ->orderBy('nama_ruangan');
    }

    /**
     * @return Collection<int, Gedung>
     */
    public function getGedungOptions(?int $includeGedungId = null): Collection
    {
        return Gedung::query()
            ->select(['id', 'kode_gedung', 'nama_gedung', 'jumlah_lantai'])
            ->where(function (Builder $query) use ($includeGedungId): void {
                $query->where('is_active', true);

                if ($includeGedungId !== null) {
                    $query->orWhere('id', $includeGedungId);
                }
            })
            ->orderBy('kode_gedung')
            ->orderBy('nama_gedung')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data): Ruangan
    {
        return Ruangan::create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Ruangan $ruangan, array $data): bool
    {
        return $ruangan->update($data);
    }

    public function delete(Ruangan $ruangan): bool
    {
        if (method_exists($ruangan, 'asets')) {
            $hasRelated = array_key_exists('asets_count', $ruangan->getAttributes())
                ? (int) $ruangan->getAttribute('asets_count') > 0
                : $ruangan->asets()->exists();

            if ($hasRelated) {
                return false;
            }
        }

        return (bool) $ruangan->delete();
    }

    public function toggleActive(Ruangan $ruangan): bool
    {
        return $ruangan->update(['is_active' => ! $ruangan->is_active]);
    }
}
