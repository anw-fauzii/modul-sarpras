@extends('layouts.appui')

@section('title')
    <title>Inventaris Aset</title>
@endsection

@section('content')
    @php
        $selectedRuangan = filled($filters['ruangan_id'] ?? null)
            ? $ruanganOptions->firstWhere('id', (int) $filters['ruangan_id'])
            : null;
        $selectedBarang = filled($filters['data_barang_id'] ?? null)
            ? $dataBarangOptions->firstWhere('id', (int) $filters['data_barang_id'])
            : null;
        $selectedKondisi = filled($filters['kondisi'] ?? null)
            ? ($kondisiOptions[$filters['kondisi']] ?? null)
            : null;
        $selectedStatus = filled($filters['status'] ?? null)
            ? ($statusOptions[$filters['status']] ?? null)
            : null;

        $activeFilterLabels = array_filter([
            $selectedRuangan ? 'Ruangan: ' . $selectedRuangan->nama_ruangan : null,
            $selectedBarang ? 'Barang: ' . $selectedBarang->nama_barang : null,
            $selectedKondisi ? 'Kondisi: ' . $selectedKondisi : null,
            $selectedStatus ? 'Status: ' . $selectedStatus : null,
        ]);

        $scopeText = $hasActiveFilter ? 'Sesuai filter aktif' : 'Seluruh ruangan';

        $summaryCards = [
            [
                'label' => 'Total Unit',
                'value' => $summary['total'] ?? 0,
                'dot' => 'bg-slate-400',
                'valueClass' => 'text-slate-800',
            ],
            [
                'label' => 'Baik',
                'value' => $summary[\App\Models\Admin\Inventaris\Aset::KONDISI_BAIK] ?? 0,
                'dot' => 'bg-emerald-500',
                'valueClass' => 'text-emerald-600',
            ],
            [
                'label' => 'Rusak Ringan',
                'value' => $summary[\App\Models\Admin\Inventaris\Aset::KONDISI_RUSAK_RINGAN] ?? 0,
                'dot' => 'bg-amber-500',
                'valueClass' => 'text-amber-600',
            ],
            [
                'label' => 'Rusak Berat',
                'value' => $summary[\App\Models\Admin\Inventaris\Aset::KONDISI_RUSAK_BERAT] ?? 0,
                'dot' => 'bg-rose-500',
                'valueClass' => 'text-rose-600',
            ],
            [
                'label' => 'Hilang',
                'value' => $summary[\App\Models\Admin\Inventaris\Aset::KONDISI_HILANG] ?? 0,
                'dot' => 'bg-slate-500',
                'valueClass' => 'text-slate-600',
            ],
        ];
    @endphp

    <div class="app-main__inner">
        <!-- PAGE TITLE & BREADCRUMB -->
        <div class="app-page-title">
            <div class="page-title-wrapper">
                <div class="page-title-heading">
                    <div class="page-title-icon text-white shadow-sm"
                        style="background: linear-gradient(135deg, #ea580c 0%, #d97706 100%) !important; border-radius: 12px;">
                        <i class="pe-7s-albums" style="color: white;"></i>
                    </div>
                    <div>
                        Inventaris Aset
                        <div class="page-title-subheading">
                            Pantau dan kelola unit fisik aset tetap beserta kondisinya di setiap ruangan.
                        </div>
                    </div>
                </div>

                <div class="page-title-actions">
                    @can('create', \App\Models\Admin\Inventaris\Aset::class)
                        <a href="{{ route('admin.inventaris.aset.create') }}" class="btn text-white shadow-sm"
                            style="background: linear-gradient(135deg, #ea580c 0%, #d97706 100%) !important; border-radius: 10px;">
                            <i class="fa fa-plus-circle mr-1"></i> TAMBAH BARU
                        </a>
                    @endcan
                </div>
            </div>
        </div>

        <!-- RINGKASAN STATISTIK MINIMALIS -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 mb-4">
            @foreach ($summaryCards as $card)
                <div class="rounded-2xl border border-slate-200/90 bg-white px-4 py-3.5 shadow-xs transition-all hover:border-slate-300 {{ $loop->last ? 'col-span-2 sm:col-span-1' : '' }}">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            {{ $card['label'] }}
                        </span>
                        <span class="h-2 w-2 rounded-full {{ $card['dot'] }}"></span>
                    </div>
                    <div class="mt-1.5 flex items-baseline justify-between gap-2">
                        <span class="text-2xl font-bold tracking-tight {{ $card['valueClass'] }}">
                            {{ number_format($card['value']) }}
                        </span>
                        <span class="text-[11px] text-slate-400">{{ $scopeText }}</span>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- FILTER PANEL MINIMALIS -->
        <div class="rounded-2xl border border-slate-200/90 bg-white p-5 mb-4 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-sm font-semibold text-slate-800 m-0">Filter Inventaris</h2>
                    <p class="text-xs text-slate-500 mt-0.5 mb-0">
                        Pilih minimal satu kriteria di bawah untuk memuat data unit aset.
                    </p>
                </div>

                @if ($hasActiveFilter)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-orange-50 px-3 py-1 text-xs font-semibold text-orange-600 ring-1 ring-inset ring-orange-500/20">
                        <span class="h-1.5 w-1.5 rounded-full bg-orange-500"></span>
                        {{ count($activeFilterLabels) }} Filter Aktif
                    </span>
                @endif
            </div>

            <form method="GET" action="{{ route('admin.inventaris.aset.index') }}">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                    <div>
                        <label for="filter_ruangan_id" class="block text-xs font-medium text-slate-600 mb-1.5">
                            Ruangan
                        </label>
                        <select name="ruangan_id" id="filter_ruangan_id"
                            data-placeholder="-- Semua Ruangan --"
                            data-allow-clear="true"
                            class="form-control select2">
                            <option value="">-- Semua Ruangan --</option>
                            @foreach ($ruanganOptions as $ruanganOption)
                                <option value="{{ $ruanganOption->id }}" @selected((string) ($filters['ruangan_id'] ?? '') === (string) $ruanganOption->id)>
                                    {{ $ruanganOption->kode_ruangan }} - {{ $ruanganOption->nama_ruangan }} ({{ $ruanganOption->gedung?->nama_gedung ?? '-' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="filter_data_barang_id" class="block text-xs font-medium text-slate-600 mb-1.5">
                            Data Barang
                        </label>
                        <select name="data_barang_id" id="filter_data_barang_id"
                            data-placeholder="-- Semua Barang --"
                            data-allow-clear="true"
                            class="form-control select2">
                            <option value="">-- Semua Barang --</option>
                            @foreach ($dataBarangOptions as $barangOption)
                                <option value="{{ $barangOption->id }}" @selected((string) ($filters['data_barang_id'] ?? '') === (string) $barangOption->id)>
                                    {{ $barangOption->kode_barang }} - {{ $barangOption->nama_barang }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="filter_kondisi" class="block text-xs font-medium text-slate-600 mb-1.5">
                            Kondisi
                        </label>
                        <select name="kondisi" id="filter_kondisi"
                            data-placeholder="-- Semua Kondisi --"
                            data-allow-clear="true"
                            class="form-control select2">
                            <option value="">-- Semua Kondisi --</option>
                            @foreach ($kondisiOptions as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['kondisi'] ?? '') === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="filter_status" class="block text-xs font-medium text-slate-600 mb-1.5">
                            Status
                        </label>
                        <select name="status" id="filter_status"
                            data-placeholder="-- Semua Status --"
                            data-allow-clear="true"
                            class="form-control select2">
                            <option value="">-- Semua Status --</option>
                            @foreach ($statusOptions as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mt-4 pt-3.5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-1.5">
                        @if ($hasActiveFilter)
                            @foreach ($activeFilterLabels as $chip)
                                <span class="inline-flex items-center rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                                    {{ $chip }}
                                </span>
                            @endforeach
                        @else
                            <span class="text-xs text-slate-400">
                                Gunakan kombinasi filter untuk mempercepat pencarian unit di ruangan tertentu.
                            </span>
                        @endif
                    </div>

                    <div class="flex items-center gap-2 ml-auto">
                        @if ($hasActiveFilter)
                            <a href="{{ route('admin.inventaris.aset.index') }}"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 hover:text-slate-800 transition-colors">
                                <i class="fa fa-undo"></i>
                                <span>Reset</span>
                            </a>
                        @endif
                        <button type="submit"
                            class="btn text-white shadow-sm px-4 py-2 text-xs font-semibold"
                            style="background: linear-gradient(135deg, #ea580c 0%, #d97706 100%) !important; border-radius: 10px;">
                            <i class="fa fa-filter mr-1.5"></i> Tampilkan Data
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- DATA CARD -->
        <div class="main-card card mb-3">
            <div class="card-header">
                <div class="flex items-center gap-2">
                    <span class="text-sm font-semibold text-slate-800">Daftar Unit Aset</span>
                </div>
                <div>
                    @if ($hasActiveFilter)
                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                            {{ number_format($asets->count()) }} unit ditemukan
                        </span>
                    @else
                        <span class="text-xs font-medium text-slate-400">Menunggu filter</span>
                    @endif
                </div>
            </div>

            <div class="card-body">
                @if (! $hasActiveFilter)
                    <div class="py-12 px-4 text-center">
                        <div class="mx-auto mb-3.5 flex h-14 w-14 items-center justify-center rounded-2xl bg-orange-50 text-orange-500">
                            <i class="fa fa-filter text-xl"></i>
                        </div>
                        <h3 class="text-base font-semibold text-slate-800 mb-1">Data Belum Ditampilkan</h3>
                        <p class="text-sm text-slate-500 max-w-md mx-auto mb-0">
                            Pilih minimal satu filter di atas (misalnya <strong>Ruangan</strong> atau <strong>Data Barang</strong>), lalu klik <strong>Tampilkan Data</strong> untuk memuat unit aset agar tampilan tetap ringan dan fokus.
                        </p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="mb-0 table table-hover" id="myTable2">
                            <thead>
                                <tr>
                                    <th style="width: 5%;">No</th>
                                    <th>Kode Inventaris</th>
                                    <th>Barang</th>
                                    <th>Ruangan</th>
                                    <th class="text-center">Kondisi</th>
                                    <th class="text-center">Status</th>
                                    <th style="width: 10%; text-align: center;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($asets as $item)
                                    @php
                                        $kondisiPillClass = match ($item->kondisi) {
                                            \App\Models\Admin\Inventaris\Aset::KONDISI_BAIK => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
                                            \App\Models\Admin\Inventaris\Aset::KONDISI_RUSAK_RINGAN => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20',
                                            \App\Models\Admin\Inventaris\Aset::KONDISI_RUSAK_BERAT => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20',
                                            \App\Models\Admin\Inventaris\Aset::KONDISI_HILANG => 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-500/20',
                                            default => 'bg-slate-100 text-slate-600',
                                        };
                                        $statusPillClass = match ($item->status) {
                                            \App\Models\Admin\Inventaris\Aset::STATUS_AKTIF => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
                                            \App\Models\Admin\Inventaris\Aset::STATUS_PERBAIKAN => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20',
                                            \App\Models\Admin\Inventaris\Aset::STATUS_AFKIR => 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-500/20',
                                            default => 'bg-slate-100 text-slate-600',
                                        };
                                    @endphp
                                    <tr>
                                        <td class="text-slate-500">{{ $loop->iteration }}</td>
                                        <td>
                                            <div class="font-semibold text-slate-800">{{ $item->kode_inventaris }}</div>
                                            @if ($item->keterangan)
                                                <div class="text-xs text-slate-500 mt-0.5">{{ $item->keterangan }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="font-medium text-slate-800">{{ $item->dataBarang?->nama_barang ?? '-' }}</div>
                                            <div class="text-xs text-slate-500 mt-0.5">
                                                {{ $item->dataBarang?->kode_barang ?? '-' }}
                                                @if ($item->dataBarang?->kategori)
                                                    &bull; {{ $item->dataBarang->kategori->nama }}
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            <div class="font-medium text-slate-800">{{ $item->ruangan?->nama_ruangan ?? '-' }}</div>
                                            <div class="text-xs text-slate-500 mt-0.5">
                                                {{ $item->ruangan?->kode_ruangan ?? '-' }}
                                                @if ($item->ruangan?->gedung)
                                                    &bull; {{ $item->ruangan->gedung->nama_gedung }}
                                                @endif
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $kondisiPillClass }}">
                                                {{ $item->kondisi_label }}
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusPillClass }}">
                                                {{ $item->status_label }}
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            @canany(['update', 'delete'], $item)
                                                <div class="inline-block text-left">
                                                    <button type="button"
                                                        class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 hover:bg-slate-50 hover:text-orange-600 transition-colors action-dropdown-btn"
                                                        style="width: 32px; height: 32px; cursor: pointer;"
                                                        title="Aksi"
                                                        aria-expanded="false">
                                                        <i class="fa fa-ellipsis-v"></i>
                                                    </button>

                                                    <div class="action-dropdown-menu hidden fixed z-50 w-44 rounded-xl bg-white p-1.5 shadow-xl border border-slate-200 text-left">
                                                        @can('update', $item)
                                                            <a href="{{ route('admin.inventaris.aset.edit', $item) }}"
                                                                class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-orange-50 hover:text-orange-600 transition-colors">
                                                                <i class="fa fa-edit text-orange-500" style="width: 14px;"></i>
                                                                <span>Edit Unit</span>
                                                            </a>
                                                        @endcan

                                                        @can('delete', $item)
                                                            <form action="{{ route('admin.inventaris.aset.destroy', $item) }}" method="POST"
                                                                class="delete-form">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="button"
                                                                    class="delete-button w-full flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 transition-colors border-0 bg-transparent text-left"
                                                                    style="cursor: pointer;">
                                                                    <i class="fa fa-trash text-rose-500" style="width: 14px;"></i>
                                                                    <span>Hapus Unit</span>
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
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
