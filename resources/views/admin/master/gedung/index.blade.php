@extends('layouts.appui')

@section('title')
    <title>Master Data Gedung</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <!-- PAGE TITLE & BREADCRUMB -->
        <div class="app-page-title">
            <div class="page-title-wrapper">
                <div class="page-title-heading">
                    <div class="page-title-icon text-white shadow-sm"
                        style="background: linear-gradient(135deg, #ea580c 0%, #d97706 100%) !important; border-radius: 12px;">
                        <i class="pe-7s-culture" style="color: white;"></i>
                    </div>
                <div>
                        Gedung
                        <div class="page-title-subheading">
                            Kelola data master gedung sarpras.
                        </div>
                    </div>
                </div>

                <div class="page-title-actions">
                    @can('create', \App\Models\Admin\Master\Gedung::class)
                        <a href="{{ route('admin.master.gedung.create') }}" class="btn text-white shadow-sm"
                            style="background: linear-gradient(135deg, #ea580c 0%, #d97706 100%) !important; border-radius: 8px;">
                            <i class="fa fa-plus-circle mr-1"></i> TAMBAH BARU
                        </a>
                    @endcan
                </div>
            </div>
        </div>

        <!-- MAIN CARD -->
        <div class="main-card card mb-3">
            <div class="card-body">
                <!-- Tabel Data -->
                <div class="table-responsive">
                    <table class="mb-0 table table-hover table-striped" id="myTable2">
                        <thead>
                            <tr>
                                <th style="width: 5%;">No</th>
                                <th>Kode</th>
                                <th>Nama Gedung</th>
                                <th>Lokasi</th>
                                <th class="text-center">Jumlah Lantai</th>
                                <th class="text-center">Status</th>
                                <th style="width: 15%; text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($gedung as $index => $item)
                                <tr>
                                    <td>{{ ($gedung->firstItem() ?? 1) + $index }}</td>
                                    <td><strong>{{ $item->kode_gedung }}</strong></td>
                                    <td>
                                        {{ $item->nama_gedung }}
                                        @if ($item->keterangan)
                                            <div class="small text-muted">{{ $item->keterangan }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $item->lokasi ?: '-' }}</td>
                                    <td class="text-center">{{ $item->jumlah_lantai }}</td>
                                    <td class="text-center">
                                        @can('update', $item)
                                            <form action="{{ route('admin.master.gedung.toggle-active', $item) }}" method="POST"
                                                class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="border-0 bg-transparent p-0"
                                                    style="cursor: pointer;" title="Ubah Status">
                                                    @if ($item->is_active)
                                                        <span class="badge badge-success">Aktif</span>
                                                    @else
                                                        <span class="badge badge-secondary">Nonaktif</span>
                                                    @endif
                                                </button>
                                            </form>
                                        @else
                                            @if ($item->is_active)
                                                <span class="badge badge-success">Aktif</span>
                                            @else
                                                <span class="badge badge-secondary">Nonaktif</span>
                                            @endif
                                        @endcan
                                    </td>
                                    <td class="text-center">
                                        @canany(['update', 'delete'], $item)
                                            <div class="inline-block text-left">
                                                <button type="button"
                                                    class="btn btn-sm btn-secondary shadow-sm action-dropdown-btn"
                                                    style="border-radius: 8px; width: 32px; height: 32px; padding: 0;"
                                                    title="Aksi"
                                                    aria-expanded="false">
                                                    <i class="fa fa-ellipsis-v"></i>
                                                </button>

                                                <div class="action-dropdown-menu hidden fixed z-50 w-44 rounded-xl bg-white p-1.5 shadow-xl border border-slate-200 text-left">
                                                    @can('update', $item)
                                                        <a href="{{ route('admin.master.gedung.edit', $item) }}"
                                                            class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-orange-50 hover:text-orange-600 transition-colors">
                                                            <i class="fa fa-edit text-orange-500" style="width: 14px;"></i>
                                                            <span>Edit Data</span>
                                                        </a>

                                                        <form action="{{ route('admin.master.gedung.toggle-active', $item) }}" method="POST">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="submit"
                                                                class="w-full flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition-colors border-0 bg-transparent text-left"
                                                                style="cursor: pointer;">
                                                                <i class="fa fa-power-off text-slate-500" style="width: 14px;"></i>
                                                                <span>{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                                                            </button>
                                                        </form>
                                                    @endcan

                                                    @can('delete', $item)
                                                        <form action="{{ route('admin.master.gedung.destroy', $item) }}" method="POST"
                                                            class="delete-form">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="button"
                                                                class="delete-button w-full flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 transition-colors border-0 bg-transparent text-left"
                                                                style="cursor: pointer;">
                                                                <i class="fa fa-trash text-rose-500" style="width: 14px;"></i>
                                                                <span>Hapus Data</span>
                                                            </button>
                                                        </form>
                                                    @endcan
                                                </div>
                                            </div>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endcanany
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        <i class="fa fa-info-circle mr-1"></i> Belum ada data gedung tersimpan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($gedung->hasPages())
                    <div class="mt-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="small text-muted">
                            Menampilkan {{ $gedung->firstItem() }} s/d {{ $gedung->lastItem() }} dari {{ $gedung->total() }} data
                        </div>
                        <div>
                            {{ $gedung->links() }}
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const closeAllDropdowns = () => {
                document.querySelectorAll('.action-dropdown-menu').forEach((menu) => {
                    menu.classList.add('hidden');
                });
                document.querySelectorAll('.action-dropdown-btn').forEach((btn) => {
                    btn.setAttribute('aria-expanded', 'false');
                });
            };

            document.addEventListener('click', (event) => {
                const btn = event.target.closest('.action-dropdown-btn');
                if (btn) {
                    event.stopPropagation();
                    const menu = btn.nextElementSibling;
                    const isHidden = menu.classList.contains('hidden');

                    closeAllDropdowns();

                    if (isHidden) {
                        menu.classList.remove('hidden');
                        const rect = btn.getBoundingClientRect();
                        const menuHeight = menu.offsetHeight;
                        const spaceBelow = window.innerHeight - rect.bottom;
                        const top = spaceBelow < menuHeight + 12
                            ? Math.max(12, rect.top - menuHeight - 6)
                            : rect.bottom + 6;
                        const left = Math.max(12, rect.right - menu.offsetWidth);

                        menu.style.top = `${top}px`;
                        menu.style.left = `${left}px`;
                        btn.setAttribute('aria-expanded', 'true');
                    }
                    return;
                }

                if (!event.target.closest('.action-dropdown-menu') || event.target.closest('.delete-button')) {
                    closeAllDropdowns();
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    closeAllDropdowns();
                }
            });

            window.addEventListener('scroll', closeAllDropdowns, true);
            window.addEventListener('resize', closeAllDropdowns);
        });
    </script>
@endsection
