<?php

namespace App\Services\Admin\Inventaris;

use App\Models\Admin\Inventaris\Aset;
use App\Models\Admin\Inventaris\RiwayatAset;
use App\Models\Admin\Master\DataBarang;
use App\Models\Admin\Master\Kategori;
use App\Models\Admin\Master\Ruangan;
use App\Support\SqidCodec;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AsetService
{
    /**
     * Decode parameter filter dari URL/form (SQID ruangan/barang -> integer ID untuk query).
     *
     * @param  array<string, mixed>  $rawFilters
     * @return array<string, mixed>
     */
    public static function decodeFilters(array $rawFilters): array
    {
        return [
            'ruangan_id' => SqidCodec::decode($rawFilters['ruangan_id'] ?? null),
            'data_barang_id' => SqidCodec::decode($rawFilters['data_barang_id'] ?? null),
            'kondisi' => filled($rawFilters['kondisi'] ?? null) ? (string) $rawFilters['kondisi'] : null,
            'status' => filled($rawFilters['status'] ?? null) ? (string) $rawFilters['status'] : null,
        ];
    }

    /**
     * Encode filter internal menjadi parameter URL berbasis SQID (tanpa expose integer ID).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, string>
     */
    public static function encodeFiltersForUrl(array $filters): array
    {
        $encoded = [];

        if (filled($filters['ruangan_id'] ?? null)) {
            $ruanganSqid = SqidCodec::encodeNullable($filters['ruangan_id']);
            if ($ruanganSqid !== null) {
                $encoded['ruangan_id'] = $ruanganSqid;
            }
        }

        if (filled($filters['data_barang_id'] ?? null)) {
            $barangSqid = SqidCodec::encodeNullable($filters['data_barang_id']);
            if ($barangSqid !== null) {
                $encoded['data_barang_id'] = $barangSqid;
            }
        }

        if (filled($filters['kondisi'] ?? null)) {
            $encoded['kondisi'] = (string) $filters['kondisi'];
        }

        if (filled($filters['status'] ?? null)) {
            $encoded['status'] = (string) $filters['status'];
        }

        return $encoded;
    }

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
     * Ambil rekap statistik jumlah dan kondisi unit dikelompokkan per data barang (anti N+1).
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    public function getRekapPerBarang(array $filters = []): Collection
    {
        $query = Aset::query();
        $this->applyFilters($query, $filters);

        $aggregated = $query
            ->selectRaw('data_barang_id')
            ->selectRaw('COUNT(*) as total_unit')
            ->selectRaw('SUM(CASE WHEN kondisi = ? THEN 1 ELSE 0 END) as total_baik', [Aset::KONDISI_BAIK])
            ->selectRaw('SUM(CASE WHEN kondisi = ? THEN 1 ELSE 0 END) as total_rusak_ringan', [Aset::KONDISI_RUSAK_RINGAN])
            ->selectRaw('SUM(CASE WHEN kondisi = ? THEN 1 ELSE 0 END) as total_rusak_berat', [Aset::KONDISI_RUSAK_BERAT])
            ->selectRaw('SUM(CASE WHEN kondisi = ? THEN 1 ELSE 0 END) as total_hilang', [Aset::KONDISI_HILANG])
            ->groupBy('data_barang_id')
            ->get()
            ->keyBy('data_barang_id');

        if ($aggregated->isEmpty()) {
            return collect();
        }

        $barangs = DataBarang::query()
            ->with('kategori')
            ->whereIn('id', $aggregated->keys()->all())
            ->orderBy('nama_barang')
            ->get(['id', 'kategori_id', 'kode_barang', 'nama_barang', 'satuan']);

        return self::formatRekapPerBarang($barangs, $aggregated);
    }

    /**
     * Format hasil agregasi stok unit per data barang untuk ditampilkan pada tab statistik barang.
     *
     * @param  iterable<int, DataBarang>  $barangs
     * @param  Collection<int|string, mixed>  $aggregated
     * @return Collection<int, array<string, mixed>>
     */
    public static function formatRekapPerBarang(iterable $barangs, Collection $aggregated): Collection
    {
        $rows = [];

        foreach ($barangs as $barang) {
            $stat = $aggregated->get($barang->id);
            $total = (int) data_get($stat, 'total_unit', 0);

            if ($total <= 0) {
                continue;
            }

            $rusakRingan = (int) data_get($stat, 'total_rusak_ringan', 0);
            $rusakBerat = (int) data_get($stat, 'total_rusak_berat', 0);

            $rows[] = [
                'data_barang_id' => $barang->id,
                'data_barang_sqid' => SqidCodec::encode((int) $barang->id),
                'kode_barang' => $barang->kode_barang,
                'nama_barang' => $barang->nama_barang,
                'kategori_nama' => $barang->kategori?->nama ?? '-',
                'satuan' => $barang->satuan,
                'total' => $total,
                Aset::KONDISI_BAIK => (int) data_get($stat, 'total_baik', 0),
                Aset::KONDISI_RUSAK_RINGAN => $rusakRingan,
                Aset::KONDISI_RUSAK_BERAT => $rusakBerat,
                'rusak_total' => $rusakRingan + $rusakBerat,
                Aset::KONDISI_HILANG => (int) data_get($stat, 'total_hilang', 0),
            ];
        }

        return collect($rows)->values();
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
     * Buat satu atau banyak unit aset sekaligus dengan penomoran otomatis {KODE_BARANG}.{TAHUN}.{0001}
     * serta mencatat riwayat registrasi awal unit.
     *
     * @param  array<string, mixed>  $data
     * @return EloquentCollection<int, Aset>
     */
    public function storeBulk(array $data, ?int $actorId = null): EloquentCollection
    {
        $tahun = (int) ($data['tahun'] ?? now()->year);
        $jumlahUnit = max(1, (int) ($data['jumlah_unit'] ?? 1));
        $userId = $actorId ?? Auth::id();

        return DB::transaction(function () use ($data, $tahun, $jumlahUnit, $userId): EloquentCollection {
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

                RiwayatAset::create([
                    'aset_id' => $aset->id,
                    'user_id' => $userId,
                    'jenis_aktivitas' => RiwayatAset::AKTIVITAS_REGISTRASI,
                    'ruangan_baru_id' => $aset->ruangan_id,
                    'kondisi_baru' => $aset->kondisi,
                    'status_baru' => $aset->status,
                    'catatan' => $jumlahUnit > 1
                        ? "Registrasi massal ({$jumlahUnit} unit)"
                        : ($data['keterangan'] ?? 'Registrasi unit awal'),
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
     * Perbarui data unit aset individual sekaligus mencatat log perubahan ke riwayat aset.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Aset $aset, array $data, ?int $actorId = null): Aset
    {
        $userId = $actorId ?? Auth::id();

        return DB::transaction(function () use ($aset, $data, $userId): Aset {
            $before = $aset->only(['data_barang_id', 'ruangan_id', 'kode_inventaris', 'kondisi', 'status', 'keterangan']);

            $aset->update([
                'data_barang_id' => (int) $data['data_barang_id'],
                'ruangan_id' => (int) $data['ruangan_id'],
                'kode_inventaris' => Str::upper(trim((string) $data['kode_inventaris'])),
                'kondisi' => $data['kondisi'],
                'status' => $data['status'],
                'keterangan' => $data['keterangan'] ?? null,
            ]);

            $updated = $aset->refresh();
            $after = $updated->only(['data_barang_id', 'ruangan_id', 'kode_inventaris', 'kondisi', 'status', 'keterangan']);

            $this->recordChanges($updated, $before, $after, $userId, $data['catatan'] ?? null);

            return $updated;
        });
    }

    /**
     * Jalankan mutasi ruangan atau perubahan kondisi/status massal dengan audit trail lengkap.
     *
     * @param  array<string, mixed>  $data
     */
    public function bulkUpdate(array $data, ?int $actorId = null): int
    {
        $userId = $actorId ?? Auth::id();
        $asetIds = array_values(array_unique(array_map('intval', $data['aset_ids'] ?? [])));

        if ($asetIds === []) {
            return 0;
        }

        return DB::transaction(function () use ($data, $asetIds, $userId): int {
            $asets = Aset::query()
                ->whereIn('id', $asetIds)
                ->lockForUpdate()
                ->get();

            $updatedCount = 0;

            foreach ($asets as $aset) {
                $before = $aset->only(['data_barang_id', 'ruangan_id', 'kode_inventaris', 'kondisi', 'status', 'keterangan']);
                $attributes = [];

                if (filled($data['ruangan_id'] ?? null) && (int) $data['ruangan_id'] !== (int) $aset->ruangan_id) {
                    $attributes['ruangan_id'] = (int) $data['ruangan_id'];
                }

                if (filled($data['kondisi'] ?? null) && $data['kondisi'] !== $aset->kondisi) {
                    $attributes['kondisi'] = $data['kondisi'];
                }

                if (filled($data['status'] ?? null) && $data['status'] !== $aset->status) {
                    $attributes['status'] = $data['status'];
                }

                if ($attributes === []) {
                    continue;
                }

                $aset->update($attributes);
                $updated = $aset->refresh();
                $after = $updated->only(['data_barang_id', 'ruangan_id', 'kode_inventaris', 'kondisi', 'status', 'keterangan']);

                $this->recordChanges($updated, $before, $after, $userId, $data['catatan'] ?? null);
                $updatedCount++;
            }

            return $updatedCount;
        });
    }

    /**
     * Soft delete unit aset beserta pencatatan log penghapusan.
     */
    public function delete(Aset $aset, ?int $actorId = null): bool
    {
        $userId = $actorId ?? Auth::id();

        return DB::transaction(function () use ($aset, $userId): bool {
            RiwayatAset::create([
                'aset_id' => $aset->id,
                'user_id' => $userId,
                'jenis_aktivitas' => RiwayatAset::AKTIVITAS_PENGHAPUSAN,
                'ruangan_lama_id' => $aset->ruangan_id,
                'kondisi_lama' => $aset->kondisi,
                'status_lama' => $aset->status,
                'catatan' => 'Unit aset dihapus (soft delete)',
            ]);

            return (bool) $aset->delete();
        });
    }

    /**
     * Muat detail lengkap unit aset beserta seluruh riwayat dan relasinya (anti N+1).
     */
    public function loadDetail(Aset $aset): Aset
    {
        return $aset->loadMissing([
            'dataBarang.kategori',
            'ruangan.gedung',
            'riwayats.user',
            'riwayats.ruanganLama.gedung',
            'riwayats.ruanganBaru.gedung',
        ]);
    }

    /**
     * Ambil daftar unit aset untuk pencetakan label stiker QR (baik terpilih maupun berdasar filter).
     *
     * @param  array<string, mixed>  $filters
     * @param  array<int, int>  $asetIds
     * @return EloquentCollection<int, Aset>
     */
    public function getForLabels(array $filters = [], array $asetIds = []): EloquentCollection
    {
        if ($asetIds !== []) {
            return Aset::query()
                ->with(['dataBarang.kategori', 'ruangan.gedung'])
                ->whereIn('id', $asetIds)
                ->orderBy('kode_inventaris')
                ->get();
        }

        return $this->listAll($filters);
    }

    /**
     * Rekap daftar unit aset menjadi ringkasan per jenis barang untuk Kartu Inventaris Ruangan (KIR).
     *
     * @param  iterable<int, Aset>  $asets
     * @return Collection<int, array<string, mixed>>
     */
    public static function summarizeForKir(iterable $asets): Collection
    {
        $grouped = [];

        foreach ($asets as $aset) {
            $barangId = (int) $aset->data_barang_id;

            if (! isset($grouped[$barangId])) {
                $grouped[$barangId] = [
                    'kode_barang' => $aset->dataBarang?->kode_barang ?? '-',
                    'nama_barang' => $aset->dataBarang?->nama_barang ?? '-',
                    'kategori_nama' => $aset->dataBarang?->kategori?->nama ?? '-',
                    'satuan' => $aset->dataBarang?->satuan ?? 'Unit',
                    'total' => 0,
                    Aset::KONDISI_BAIK => 0,
                    Aset::KONDISI_RUSAK_RINGAN => 0,
                    Aset::KONDISI_RUSAK_BERAT => 0,
                    Aset::KONDISI_HILANG => 0,
                    'kodes' => [],
                ];
            }

            $grouped[$barangId]['total']++;

            if (array_key_exists($aset->kondisi, $grouped[$barangId])) {
                $grouped[$barangId][$aset->kondisi]++;
            }

            $grouped[$barangId]['kodes'][] = $aset->kode_inventaris;
        }

        return collect($grouped)
            ->sortBy('nama_barang')
            ->values();
    }

    /**
     * Susun payload entri riwayat dari selisih data sebelum dan sesudah pembaruan unit.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array<int, array<string, mixed>>
     */
    public static function buildUpdateChangePayloads(
        array $before,
        array $after,
        ?int $actorId = null,
        ?string $catatan = null
    ): array {
        $entries = [];

        if ((int) ($before['ruangan_id'] ?? 0) !== (int) ($after['ruangan_id'] ?? 0)) {
            $entries[] = [
                'user_id' => $actorId,
                'jenis_aktivitas' => RiwayatAset::AKTIVITAS_MUTASI_RUANGAN,
                'ruangan_lama_id' => $before['ruangan_id'] ?? null,
                'ruangan_baru_id' => $after['ruangan_id'] ?? null,
                'catatan' => $catatan,
            ];
        }

        if (($before['kondisi'] ?? null) !== ($after['kondisi'] ?? null)) {
            $entries[] = [
                'user_id' => $actorId,
                'jenis_aktivitas' => RiwayatAset::AKTIVITAS_PERUBAHAN_KONDISI,
                'kondisi_lama' => $before['kondisi'] ?? null,
                'kondisi_baru' => $after['kondisi'] ?? null,
                'catatan' => $catatan,
            ];
        }

        if (($before['status'] ?? null) !== ($after['status'] ?? null)) {
            $entries[] = [
                'user_id' => $actorId,
                'jenis_aktivitas' => RiwayatAset::AKTIVITAS_PERUBAHAN_STATUS,
                'status_lama' => $before['status'] ?? null,
                'status_baru' => $after['status'] ?? null,
                'catatan' => $catatan,
            ];
        }

        $metadataChanged = ($before['kode_inventaris'] ?? null) !== ($after['kode_inventaris'] ?? null)
            || (int) ($before['data_barang_id'] ?? 0) !== (int) ($after['data_barang_id'] ?? 0)
            || ($before['keterangan'] ?? null) !== ($after['keterangan'] ?? null);

        if ($entries === [] && $metadataChanged) {
            $entries[] = [
                'user_id' => $actorId,
                'jenis_aktivitas' => RiwayatAset::AKTIVITAS_PERUBAHAN_DATA,
                'catatan' => $catatan ?? 'Pembaruan detail kode atau keterangan unit',
            ];
        }

        return $entries;
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    protected function recordChanges(
        Aset $aset,
        array $before,
        array $after,
        ?int $actorId = null,
        ?string $catatan = null
    ): void {
        $payloads = self::buildUpdateChangePayloads($before, $after, $actorId, $catatan);

        foreach ($payloads as $payload) {
            RiwayatAset::create(array_merge($payload, [
                'aset_id' => $aset->id,
            ]));
        }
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
