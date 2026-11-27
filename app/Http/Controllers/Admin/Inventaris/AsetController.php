<?php

namespace App\Http\Controllers\Admin\Inventaris;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Inventaris\StoreAsetRequest;
use App\Http\Requests\Admin\Inventaris\UpdateAsetRequest;
use App\Models\Admin\Inventaris\Aset;
use App\Services\Admin\Inventaris\AsetService;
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
        $filters = $request->only(['ruangan_id', 'data_barang_id', 'kondisi', 'status']);
        $hasActiveFilter = $this->service->hasActiveFilter($filters);

        return view('admin.inventaris.aset.index', [
            'asets' => $hasActiveFilter ? $this->service->listAll($filters) : new EloquentCollection,
            'hasActiveFilter' => $hasActiveFilter,
            'summary' => $this->service->getSummaryStats($filters),
            'ruanganOptions' => $this->service->getRuanganOptions(activeOnly: false),
            'dataBarangOptions' => $this->service->getDataBarangOptions(),
            'kondisiOptions' => Aset::kondisiOptions(),
            'statusOptions' => Aset::statusOptions(),
            'filters' => $filters,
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

        return redirect()->route('admin.inventaris.aset.index', [
            'ruangan_id' => $validated['ruangan_id'],
            'data_barang_id' => $validated['data_barang_id'],
        ])->with('success', $message);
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

        return redirect()->route('admin.inventaris.aset.index', [
            'ruangan_id' => $updated->ruangan_id,
            'data_barang_id' => $updated->data_barang_id,
        ])->with('success', 'Data inventaris aset berhasil diupdate');
    }

    public function destroy(Aset $aset): RedirectResponse
    {
        $ruanganId = $aset->ruangan_id;
        $dataBarangId = $aset->data_barang_id;

        $this->service->delete($aset);

        return redirect()->route('admin.inventaris.aset.index', [
            'ruangan_id' => $ruanganId,
            'data_barang_id' => $dataBarangId,
        ])->with('success', 'Unit aset berhasil dihapus');
    }
}
