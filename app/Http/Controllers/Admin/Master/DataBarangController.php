<?php

namespace App\Http\Controllers\Admin\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Master\StoreDataBarangRequest;
use App\Http\Requests\Admin\Master\UpdateDataBarangRequest;
use App\Models\Admin\Master\DataBarang;
use App\Services\Admin\Master\DataBarangService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DataBarangController extends Controller
{
    public function __construct(
        protected DataBarangService $service
    ) {
        $this->middleware('role:super admin');
        $this->authorizeResource(DataBarang::class, 'data_barang');
    }

    public function index(Request $request): View
    {
        return view('admin.master.dataBarang.index', [
            'dataBarang' => $this->service->paginate($request->only(['search', 'kategori_id'])),
        ]);
    }

    public function create(): View
    {
        return view('admin.master.dataBarang.create', [
            'kategoriOptions' => $this->service->getKategoriOptions(),
        ]);
    }

    public function store(StoreDataBarangRequest $request): RedirectResponse
    {
        $this->service->store($request->validated());

        return redirect()->route('admin.master.data-barang.index')
            ->with('success', 'Data Barang berhasil disimpan');
    }

    public function edit(DataBarang $dataBarang): View
    {
        return view('admin.master.dataBarang.edit', [
            'dataBarang' => $dataBarang,
            'kategoriOptions' => $this->service->getKategoriOptions(),
        ]);
    }

    public function update(UpdateDataBarangRequest $request, DataBarang $dataBarang): RedirectResponse
    {
        $this->service->update($dataBarang, $request->validated());

        return redirect()->route('admin.master.data-barang.index')
            ->with('success', 'Data Barang berhasil diupdate');
    }

    public function destroy(DataBarang $dataBarang): RedirectResponse
    {
        if (! $this->service->delete($dataBarang)) {
            return redirect()->route('admin.master.data-barang.index')
                ->with('error', 'Data Barang tidak dapat dihapus karena masih memiliki data terkait');
        }

        return redirect()->route('admin.master.data-barang.index')
            ->with('success', 'Data Barang berhasil dihapus');
    }
}

