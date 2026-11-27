<?php

namespace App\Http\Controllers\Admin\Inventaris;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Inventaris\BulkActionAsetRequest;
use App\Http\Requests\Admin\Inventaris\StoreAsetRequest;
use App\Http\Requests\Admin\Inventaris\UpdateAsetRequest;
use App\Models\Admin\Inventaris\Aset;
use App\Services\Admin\Inventaris\AsetService;
use App\Support\SqidCodec;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AsetController extends Controller
{
    public function __construct(
        protected AsetService $service
    ) {
        $this->middleware('role:super admin');
        $this->authorizeResource(Aset::class, 'aset');
    }

    public function index(Request $request): View
    {
        $filters = AsetService::decodeFilters($request->only(['ruangan_id', 'data_barang_id', 'kondisi', 'status']));
        $hasActiveFilter = $this->service->hasActiveFilter($filters);
        $activeTab = in_array($request->query('tab'), ['unit', 'barang'], true)
            ? (string) $request->query('tab')
            : 'unit';

        return view('admin.inventaris.aset.index', [
            'asets' => $hasActiveFilter ? $this->service->listAll($filters) : new EloquentCollection,
            'hasActiveFilter' => $hasActiveFilter,
            'activeTab' => $activeTab,
            'summary' => $this->service->getSummaryStats($filters),
            'barangStats' => $this->service->getRekapPerBarang($filters),
            'ruanganOptions' => $this->service->getRuanganOptions(activeOnly: false),
            'dataBarangOptions' => $this->service->getDataBarangOptions(),
            'kondisiOptions' => Aset::kondisiOptions(),
            'statusOptions' => Aset::statusOptions(),
            'filters' => $filters,
            'urlFilters' => AsetService::encodeFiltersForUrl($filters),
        ]);
    }

    public function create(): View
    {
        return view('admin.inventaris.aset.create', [
            'dataBarangOptions' => $this->service->getDataBarangOptions(),
            'ruanganOptions' => $this->service->getRuanganOptions(),
            'kondisiOptions' => Aset::kondisiOptions(),
            'statusOptions' => Aset::statusOptions(),
        ]);
    }

    public function store(StoreAsetRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $created = $this->service->storeBulk($validated);
        $count = $created->count();

        $message = $count > 1
            ? "{$count} unit aset berhasil ditambahkan ke inventaris"
            : "Unit aset {$created->first()?->kode_inventaris} berhasil disimpan";

        return redirect()->route('admin.inventaris.aset.index', AsetService::encodeFiltersForUrl([
            'ruangan_id' => $validated['ruangan_id'],
            'data_barang_id' => $validated['data_barang_id'],
        ]))->with('success', $message);
    }

    public function show(Aset $aset): View
    {
        return view('admin.inventaris.aset.show', [
            'aset' => $this->service->loadDetail($aset),
        ]);
    }

    public function edit(Aset $aset): View
    {
        $aset->loadMissing(['dataBarang.kategori', 'ruangan.gedung']);

        return view('admin.inventaris.aset.edit', [
            'aset' => $aset,
            'dataBarangOptions' => $this->service->getDataBarangOptions(),
            'ruanganOptions' => $this->service->getRuanganOptions($aset->ruangan_id),
            'kondisiOptions' => Aset::kondisiOptions(),
            'statusOptions' => Aset::statusOptions(),
        ]);
    }

    public function update(UpdateAsetRequest $request, Aset $aset): RedirectResponse
    {
        $updated = $this->service->update($aset, $request->validated());

        return redirect()->route('admin.inventaris.aset.index', AsetService::encodeFiltersForUrl([
            'ruangan_id' => $updated->ruangan_id,
            'data_barang_id' => $updated->data_barang_id,
        ]))->with('success', 'Data inventaris aset berhasil diupdate');
    }

    public function destroy(Aset $aset): RedirectResponse
    {
        $ruanganId = $aset->ruangan_id;
        $dataBarangId = $aset->data_barang_id;

        $this->service->delete($aset);

        return redirect()->route('admin.inventaris.aset.index', AsetService::encodeFiltersForUrl([
            'ruangan_id' => $ruanganId,
            'data_barang_id' => $dataBarangId,
        ]))->with('success', 'Unit aset berhasil dihapus');
    }

    public function bulkAction(BulkActionAsetRequest $request): RedirectResponse
    {
        $this->authorize('bulkUpdate', Aset::class);

        $validated = $request->validated();
        $updatedCount = $this->service->bulkUpdate($validated);

        $previousFilters = AsetService::decodeFilters([
            'ruangan_id' => $request->input('filter_ruangan_id'),
            'data_barang_id' => $request->input('filter_data_barang_id'),
            'kondisi' => $request->input('filter_kondisi'),
            'status' => $request->input('filter_status'),
        ]);

        $redirectFilters = AsetService::encodeFiltersForUrl([
            'ruangan_id' => $validated['ruangan_id'] ?? $previousFilters['ruangan_id'],
            'data_barang_id' => $previousFilters['data_barang_id'],
            'kondisi' => $validated['kondisi'] ?? $previousFilters['kondisi'],
            'status' => $validated['status'] ?? $previousFilters['status'],
        ]);

        $message = $updatedCount > 0
            ? "{$updatedCount} unit aset berhasil diperbarui"
            : 'Tidak ada perubahan data pada unit aset yang dipilih';

        return redirect()->route('admin.inventaris.aset.index', $redirectFilters)
            ->with($updatedCount > 0 ? 'success' : 'info', $message);
    }

    public function printKir(Request $request): View
    {
        $this->authorize('viewAny', Aset::class);

        $filters = AsetService::decodeFilters($request->only(['ruangan_id', 'data_barang_id', 'kondisi', 'status']));
        $asets = $this->service->listAll($filters);

        $selectedRuangan = filled($filters['ruangan_id'] ?? null)
            ? $this->service->getRuanganOptions(activeOnly: false)->firstWhere('id', (int) $filters['ruangan_id'])
            : null;

        return view('admin.inventaris.aset.print-kir', [
            'asets' => $asets,
            'kirRows' => AsetService::summarizeForKir($asets),
            'summary' => $this->service->getSummaryStats($filters),
            'selectedRuangan' => $selectedRuangan,
            'filters' => $filters,
            'urlFilters' => AsetService::encodeFiltersForUrl($filters),
        ]);
    }

    public function printLabels(Request $request): View
    {
        $this->authorize('viewAny', Aset::class);

        $filters = AsetService::decodeFilters($request->only(['ruangan_id', 'data_barang_id', 'kondisi', 'status']));
        $asetIds = SqidCodec::decodeArray((array) $request->input('aset_ids', []));

        $asets = $this->service->getForLabels($filters, $asetIds);

        return view('admin.inventaris.aset.print-labels', [
            'asets' => $asets,
            'filters' => $filters,
            'urlFilters' => AsetService::encodeFiltersForUrl($filters),
        ]);
    }
}
