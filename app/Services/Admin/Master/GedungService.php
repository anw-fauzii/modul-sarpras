<?php

namespace App\Services\Admin\Master;

use App\Models\Admin\Master\Gedung;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

class GedungService
{
    /**
     * Ambil seluruh data gedung yang sesuai filter untuk DataTables (anti N+1).
     *
     * @param  array<string, mixed>  $filters
     * @return EloquentCollection<int, Gedung>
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
     * @return Builder<Gedung>
     */
    protected function buildListQuery(array $filters = []): Builder
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $status = $filters['status'] ?? null;

        return Gedung::query()
            ->when(method_exists(Gedung::class, 'ruangans'), fn (Builder $query): Builder => $query->withCount('ruangans'))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $keyword = "%{$search}%";
                $query->where(function (Builder $nested) use ($keyword): void {
                    $nested->where('kode_gedung', 'like', $keyword)
                        ->orWhere('nama_gedung', 'like', $keyword)
                        ->orWhere('lokasi', 'like', $keyword);
                });
            })
            ->when($status === '1' || $status === '0', fn (Builder $query): Builder => $query->where('is_active', $status === '1'))
            ->orderBy('kode_gedung')
            ->orderBy('nama_gedung');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data): Gedung
    {
        return Gedung::create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Gedung $gedung, array $data): bool
    {
        return $gedung->update($data);
    }

    public function delete(Gedung $gedung): bool
    {
        if (method_exists($gedung, 'ruangans')) {
            $hasRelated = array_key_exists('ruangans_count', $gedung->getAttributes())
                ? (int) $gedung->getAttribute('ruangans_count') > 0
                : $gedung->ruangans()->exists();

            if ($hasRelated) {
                return false;
            }
        }

        return (bool) $gedung->delete();
    }

    public function toggleActive(Gedung $gedung): bool
    {
        return $gedung->update(['is_active' => ! $gedung->is_active]);
    }
}
