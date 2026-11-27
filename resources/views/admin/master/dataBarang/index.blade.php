@extends('layouts.appui')

@section('title')
    <title>Master Data Barang</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <!-- PAGE TITLE & BREADCRUMB -->
        <div class="app-page-title">
            <div class="page-title-wrapper">
                <div class="page-title-heading">
                    <div class="page-title-icon text-white shadow-sm"
                        style="background: linear-gradient(135deg, #ea580c 0%, #d97706 100%) !important; border-radius: 12px;">
                        <i class="pe-7s-box2" style="color: white;"></i>
                    </div>
                    <div>
                        Data Barang
                        <div class="page-title-subheading">
                            Kelola data master barang dan perlengkapan sarpras.
                        </div>
                    </div>
                </div>

                <div class="page-title-actions">
                    @can('create', \App\Models\Admin\Master\DataBarang::class)
                        <a href="{{ route('admin.master.data-barang.create') }}" class="btn text-white shadow-sm"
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
                                <th>Kode Barang</th>
                                <th>Nama Barang</th>
                                <th>Kategori</th>
                                <th class="text-center">Satuan</th>
                                <th style="width: 12%; text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($dataBarang as $index => $item)
                                <tr>
                                    <td>{{ ($dataBarang->firstItem() ?? 1) + $index }}</td>
                                    <td><strong>{{ $item->kode_barang }}</strong></td>
                                    <td>
                                        {{ $item->nama_barang }}
                                        @if ($item->spesifikasi_umum)
                                            <div class="small text-muted">{{ $item->spesifikasi_umum }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $item->kategori?->nama ?? '-' }}
                                        @if ($item->kategori)
                                            <div class="small text-muted">{{ $item->kategori->jenis_label }}</div>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-secondary">{{ $item->satuan }}</span>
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
                                                        <a href="{{ route('admin.master.data-barang.edit', $item) }}"
                                                            class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-orange-50 hover:text-orange-600 transition-colors">
                                                            <i class="fa fa-edit text-orange-500" style="width: 14px;"></i>
                                                            <span>Edit Data</span>
                                                        </a>
                                                    @endcan

                                                    @can('delete', $item)
                                                        <form action="{{ route('admin.master.data-barang.destroy', $item) }}" method="POST"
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
                                    <td colspan="6" class="text-center text-muted py-4">
                                        <i class="fa fa-info-circle mr-1"></i> Belum ada data barang tersimpan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($dataBarang->hasPages())
                    <div class="mt-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="small text-muted">
                            Menampilkan {{ $dataBarang->firstItem() }} s/d {{ $dataBarang->lastItem() }} dari {{ $dataBarang->total() }} data
                        </div>
                        <div>
                            {{ $dataBarang->links() }}
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

