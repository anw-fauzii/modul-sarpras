<?php

namespace App\Http\Controllers\Admin\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Master\StoreRuanganRequest;
use App\Http\Requests\Admin\Master\UpdateRuanganRequest;
use App\Models\Admin\Master\Ruangan;
use App\Services\Admin\Master\RuanganService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RuanganController extends Controller
{
    public function __construct(
        protected RuanganService $service
    ) {
        $this->middleware('role:super admin');
        $this->authorizeResource(Ruangan::class, 'ruangan');
    }

    public function index(Request $request): View
    {
        return view('admin.master.ruangan.index', [
            'ruangan' => $this->service->paginate($request->only(['search', 'gedung_id', 'status'])),
            'gedungOptions' => $this->service->getGedungOptions(),
        ]);
    }

    public function create(): View
    {
        return view('admin.master.ruangan.create', [
            'gedungOptions' => $this->service->getGedungOptions(),
        ]);
    }

    public function store(StoreRuanganRequest $request): RedirectResponse
    {
        $this->service->store($request->validated());

        return redirect()->route('admin.master.ruangan.index')
            ->with('success', 'Ruangan berhasil disimpan');
    }

    public function edit(Ruangan $ruangan): View
    {
        return view('admin.master.ruangan.edit', [
            'ruangan' => $ruangan,
            'gedungOptions' => $this->service->getGedungOptions($ruangan->gedung_id),
        ]);
    }

    public function update(UpdateRuanganRequest $request, Ruangan $ruangan): RedirectResponse
    {
        $this->service->update($ruangan, $request->validated());

        return redirect()->route('admin.master.ruangan.index')
            ->with('success', 'Ruangan berhasil diupdate');
    }

    public function destroy(Ruangan $ruangan): RedirectResponse
    {
        if (! $this->service->delete($ruangan)) {
            return redirect()->route('admin.master.ruangan.index')
                ->with('error', 'Ruangan tidak dapat dihapus karena masih memiliki data terkait');
        }

        return redirect()->route('admin.master.ruangan.index')
            ->with('success', 'Ruangan berhasil dihapus');
    }

    public function toggleActive(Ruangan $ruangan): RedirectResponse
    {
        $this->authorize('update', $ruangan);

        $this->service->toggleActive($ruangan);

        $status = $ruangan->fresh()->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('admin.master.ruangan.index')
            ->with('success', "Ruangan berhasil {$status}");
    }
}

