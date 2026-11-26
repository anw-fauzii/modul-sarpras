<?php

namespace App\Http\Controllers\Admin\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Master\StoreKategoriRequest;
use App\Http\Requests\Admin\Master\UpdateKategoriRequest;
use App\Models\Admin\Master\Kategori;
use App\Services\Admin\Master\KategoriService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KategoriController extends Controller
{
    public function __construct(
        protected KategoriService $service
    ) {
        $this->middleware('role:super admin');
        $this->authorizeResource(Kategori::class, 'kategori');
    }

    public function index(Request $request): View
    {
        return view('admin.master.kategori.index', [
            'kategori' => $this->service->paginate($request->only(['search', 'jenis'])),
        ]);
    }

    public function create(): View
    {
        return view('admin.master.kategori.create');
    }

    public function store(StoreKategoriRequest $request): RedirectResponse
    {
        $this->service->store($request->validated());

        return redirect()->route('admin.master.kategori.index')
            ->with('success', 'Kategori berhasil disimpan');
    }

    public function edit(Kategori $kategori): View
    {
        return view('admin.master.kategori.edit', compact('kategori'));
    }

    public function update(UpdateKategoriRequest $request, Kategori $kategori): RedirectResponse
    {
        $this->service->update($kategori, $request->validated());

        return redirect()->route('admin.master.kategori.index')
            ->with('success', 'Kategori berhasil diupdate');
    }

    public function destroy(Kategori $kategori): RedirectResponse
    {
        if (! $this->service->delete($kategori)) {
            return redirect()->route('admin.master.kategori.index')
                ->with('error', 'Kategori tidak dapat dihapus karena masih memiliki data terkait');
        }

        return redirect()->route('admin.master.kategori.index')
            ->with('success', 'Kategori berhasil dihapus');
    }
}

