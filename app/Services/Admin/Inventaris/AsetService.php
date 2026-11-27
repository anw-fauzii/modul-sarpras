<?php

namespace App\Services\Admin\Inventaris;

use App\Models\Admin\Inventaris\Aset;
use App\Models\Admin\Master\DataBarang;
use App\Models\Admin\Master\Kategori;
use App\Models\Admin\Master\Ruangan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AsetService
{
    /**
     * Tentukan apakah ada minimal satu filter aktif untuk memuat data tabel.
     *
     * @param  array<string, mixed>  $filters
     */
    public function hasActiveFilter(array $filters): bool
    {
        foreach (['ruangan_id', 'data_barang_id', 'kondisi', 'status', 'search'] as $key) {
            if (filled($filters[$key] ?? null)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Ambil seluruh unit aset yang sesuai filter untuk DataTables dengan eager loading (anti N+1).
     *
     * @param  array<string, mixed>  $filters
     * @return EloquentCollection<int, Aset>
     */
    public function listAll(array $filters = []): EloquentCollection
    {
        return $this->buildListQuery($filters)->get();
    }

    /**
     * Ambil daftar unit aset terpaginasi dengan eager loading relasi barang/kategori dan ruangan/gedung (anti N+1).
     *
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->buildListQuery($filters)
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Aset>
     */
    protected function buildListQuery(array $filters = []): Builder
    {
        $query = Aset::query()
            ->with(['dataBarang.kategori', 'ruangan.gedung']);

        $this->applyFilters($query, $filters);

        return $query->orderBy('kode_inventaris');
    }

    /**
     * Hitung ringkasan jumlah unit aset per kondisi dengan satu query agregasi.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, int>
     */
    public function getSummaryStats(array $filters = []): array
    {
        $query = Aset::query();
        $this->applyFilters($query, $filters);

        $counts = $query
            ->selectRaw('kondisi, COUNT(*) as total')
            ->groupBy('kondisi')
            ->pluck('total', 'kondisi');

        $baik = (int) ($counts[Aset::KONDISI_BAIK] ?? 0);
        $rusakRingan = (int) ($counts[Aset::KONDISI_RUSAK_RINGAN] ?? 0);
        $rusakBerat = (int) ($counts[Aset::KONDISI_RUSAK_BERAT] ?? 0);
        $hilang = (int) ($counts[Aset::KONDISI_HILANG] ?? 0);

        return [
            'total' => $baik + $rusakRingan + $rusakBerat + $hilang,
            Aset::KONDISI_BAIK => $baik,
            Aset::KONDISI_RUSAK_RINGAN => $rusakRingan,
            Aset::KONDISI_RUSAK_BERAT => $rusakBerat,
            Aset::KONDISI_HILANG => $hilang,
        ];
    }

    /**
     * Ambil daftar master barang berkategori Aset Tetap untuk dropdown Select2.
     *
     * @return EloquentCollection<int, DataBarang>
     */
    public function getDataBarangOptions(): EloquentCollection
    {
        return DataBarang::query()
            ->with('kategori')
            ->whereHas('kategori', function (Builder $query): void {
                $query->where('jenis', Kategori::JENIS_ASET_TETAP);
            })
            ->orderBy('nama_barang')
            ->get(['id', 'kategori_id', 'kode_barang', 'nama_barang', 'satuan']);
    }

    /**
     * Ambil daftar ruangan aktif (termasuk ruangan saat ini jika sedang edit) beserta gedungnya.
     *
     * @return EloquentCollection<int, Ruangan>
     */
    public function getRuanganOptions(?int $includeRuanganId = null, bool $activeOnly = true): EloquentCollection
    {
        return Ruangan::query()
            ->with('gedung')
            ->when($activeOnly, function (Builder $query) use ($includeRuanganId): void {
                $query->where(function (Builder $subQuery) use ($includeRuanganId): void {
                    $subQuery->where('is_active', true);

                    if ($includeRuanganId !== null) {
                        $subQuery->orWhere('id', $includeRuanganId);
                    }
                });
            })
            ->orderBy('nama_ruangan')
            ->get(['id', 'gedung_id', 'kode_ruangan', 'nama_ruangan', 'lantai']);
    }

    /**
     * Buat satu atau banyak unit aset sekaligus dengan penomoran otomatis {KODE_BARANG}.{TAHUN}.{0001}.
     *
     * @param  array<string, mixed>  $data
     * @return EloquentCollection<int, Aset>
     */
    public function storeBulk(array $data): EloquentCollection
    {
        $tahun = (int) ($data['tahun'] ?? now()->year);
        $jumlahUnit = max(1, (int) ($data['jumlah_unit'] ?? 1));

        return DB::transaction(function () use ($data, $tahun, $jumlahUnit): EloquentCollection {
            $dataBarang = DataBarang::query()
                ->with('kategori')
                ->findOrFail((int) $data['data_barang_id']);

            if ($dataBarang->kategori?->jenis !== Kategori::JENIS_ASET_TETAP) {
                throw ValidationException::withMessages([
                    'data_barang_id' => 'Barang yang dipilih harus berasal dari kategori Aset Tetap.',
                ]);
            }

            $prefix = strtoupper(trim($dataBarang->kode_barang)).'.'.$tahun.'.';

            $existingCodes = Aset::withTrashed()
                ->where('kode_inventaris', 'like', $prefix.'%')
                ->lockForUpdate()
                ->pluck('kode_inventaris');

            $nextSequence = self::nextSequenceFromExistingCodes($existingCodes, $prefix);
            $created = new EloquentCollection;

            for ($offset = 0; $offset < $jumlahUnit; $offset++) {
                $aset = Aset::create([
                    'data_barang_id' => $dataBarang->id,
                    'ruangan_id' => (int) $data['ruangan_id'],
                    'kode_inventaris' => Aset::formatKodeInventaris($dataBarang->kode_barang, $tahun, $nextSequence + $offset),
                    'kondisi' => $data['kondisi'] ?? Aset::KONDISI_BAIK,
                    'status' => $data['status'] ?? Aset::STATUS_AKTIF,
                    'keterangan' => $data['keterangan'] ?? null,
                ]);

                $created->push($aset);
            }

            return $created;
        });
    }

    /**
     * Hitung nomor urut berikutnya berdasarkan daftar kode inventaris yang sudah ada (termasuk soft deleted).
     *
     * @param  iterable<int, string>  $existingCodes
     */
    public static function nextSequenceFromExistingCodes(iterable $existingCodes, string $prefix): int
    {
        $maxSequence = 0;
        $normalizedPrefix = strtoupper($prefix);

        foreach ($existingCodes as $code) {
            $upperCode = strtoupper((string) $code);

            if (! str_starts_with($upperCode, $normalizedPrefix)) {
                continue;
            }

            $suffix = Str::after($upperCode, $normalizedPrefix);

            if ($suffix !== '' && ctype_digit($suffix)) {
                $maxSequence = max($maxSequence, (int) $suffix);
            }
        }

        return $maxSequence + 1;
    }

    /**
     * Perbarui data unit aset individual.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Aset $aset, array $data): Aset
    {
        return DB::transaction(function () use ($aset, $data): Aset {
            $aset->update([
                'data_barang_id' => (int) $data['data_barang_id'],
                'ruangan_id' => (int) $data['ruangan_id'],
                'kode_inventaris' => Str::upper(trim((string) $data['kode_inventaris'])),
                'kondisi' => $data['kondisi'],
                'status' => $data['status'],
                'keterangan' => $data['keterangan'] ?? null,
            ]);

            return $aset->refresh();
        });
    }

    /**
     * Soft delete unit aset.
     */
    public function delete(Aset $aset): bool
    {
        return DB::transaction(fn (): bool => (bool) $aset->delete());
    }

    /**
     * Terapkan filter pencarian dan atribut ke query aset.
     *
     * @param  Builder<Aset>  $query
     * @param  array<string, mixed>  $filters
     */
    protected function applyFilters(Builder $query, array $filters): void
    {
        $search = trim((string) ($filters['search'] ?? ''));

        $query
            ->when($search !== '', function (Builder $builder) use ($search): void {
                $builder->where(function (Builder $subQuery) use ($search): void {
                    $subQuery->where('kode_inventaris', 'like', "%{$search}%")
                        ->orWhere('keterangan', 'like', "%{$search}%")
                        ->orWhereHas('dataBarang', function (Builder $barangQuery) use ($search): void {
                            $barangQuery->where('nama_barang', 'like', "%{$search}%")
                                ->orWhere('kode_barang', 'like', "%{$search}%");
                        })
                        ->orWhereHas('ruangan', function (Builder $ruanganQuery) use ($search): void {
                            $ruanganQuery->where('nama_ruangan', 'like', "%{$search}%")
                                ->orWhere('kode_ruangan', 'like', "%{$search}%");
                        });
                });
            })
            ->when(! empty($filters['ruangan_id']), function (Builder $builder) use ($filters): void {
                $builder->where('ruangan_id', (int) $filters['ruangan_id']);
            })
            ->when(! empty($filters['data_barang_id']), function (Builder $builder) use ($filters): void {
                $builder->where('data_barang_id', (int) $filters['data_barang_id']);
            })
            ->when(! empty($filters['kondisi']), function (Builder $builder) use ($filters): void {
                $builder->where('kondisi', $filters['kondisi']);
            })
            ->when(! empty($filters['status']), function (Builder $builder) use ($filters): void {
                $builder->where('status', $filters['status']);
            });
    }
}
