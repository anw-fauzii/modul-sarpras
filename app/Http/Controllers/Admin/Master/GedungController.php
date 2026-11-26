<?php

namespace App\Http\Controllers\Admin\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Master\StoreGedungRequest;
use App\Http\Requests\Admin\Master\UpdateGedungRequest;
use App\Models\Admin\Master\Gedung;
use App\Services\Admin\Master\GedungService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GedungController extends Controller
{
    public function __construct(
        protected GedungService $service
    ) {
        $this->middleware('role:super admin');
        $this->authorizeResource(Gedung::class, 'gedung');
    }

    public function index(Request $request): View
    {
        return view('admin.master.gedung.index', [
            'gedung' => $this->service->paginate($request->only(['search', 'status'])),
        ]);
    }

    public function create(): View
    {
        return view('admin.master.gedung.create');
    }

    public function store(StoreGedungRequest $request): RedirectResponse
    {
        $this->service->store($request->validated());

        return redirect()->route('admin.master.gedung.index')
            ->with('success', 'Gedung berhasil disimpan');
    }

    public function edit(Gedung $gedung): View
    {
        return view('admin.master.gedung.edit', compact('gedung'));
    }

    public function update(UpdateGedungRequest $request, Gedung $gedung): RedirectResponse
    {
        $this->service->update($gedung, $request->validated());

        return redirect()->route('admin.master.gedung.index')
            ->with('success', 'Gedung berhasil diupdate');
    }

    public function destroy(Gedung $gedung): RedirectResponse
    {
        if (! $this->service->delete($gedung)) {
            return redirect()->route('admin.master.gedung.index')
                ->with('error', 'Gedung tidak dapat dihapus karena masih memiliki data terkait');
        }

        return redirect()->route('admin.master.gedung.index')
            ->with('success', 'Gedung berhasil dihapus');
    }

    public function toggleActive(Gedung $gedung): RedirectResponse
    {
        $this->authorize('update', $gedung);

        $this->service->toggleActive($gedung);

        $status = $gedung->fresh()->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('admin.master.gedung.index')
            ->with('success', "Gedung berhasil {$status}");
    }
}
