@extends('layouts.appui')

@section('title')
    <title>Inventaris Aset</title>
@endsection

@section('content')
    @php
        $resolvedUrlFilters = $urlFilters ?? \App\Services\Admin\Inventaris\AsetService::encodeFiltersForUrl($filters ?? []);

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
                <input type="hidden" name="tab" id="activeTabInput" value="{{ $activeTab }}">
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
                                <option value="{{ $ruanganOption->sqid }}" @selected(($resolvedUrlFilters['ruangan_id'] ?? '') === $ruanganOption->sqid)>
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
                                <option value="{{ $barangOption->sqid }}" @selected(($resolvedUrlFilters['data_barang_id'] ?? '') === $barangOption->sqid)>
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
        @if ($errors->hasAny(['aset_ids', 'aset_ids.*', 'ruangan_id', 'kondisi', 'status', 'catatan']))
            <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700">
                <i class="fa fa-exclamation-circle mr-1.5"></i>
                {{ $errors->first() }}
            </div>
        @endif

        <div class="main-card card mb-3">
            <div class="card-header flex-wrap gap-3">
                <!-- Tab Switcher Minimalis -->
                <div class="inline-flex rounded-xl bg-slate-100 p-1" role="tablist">
                    <button type="button" role="tab"
                        data-aset-tab="unit"
                        aria-selected="{{ $activeTab === 'unit' ? 'true' : 'false' }}"
                        class="aset-tab-btn inline-flex items-center gap-2 rounded-lg px-3.5 py-1.5 text-xs font-semibold transition-all cursor-pointer border-0 {{ $activeTab === 'unit' ? 'bg-white text-slate-800 shadow-xs' : 'bg-transparent text-slate-500 hover:text-slate-700' }}">
                        <i class="fa fa-list-ul"></i>
                        <span>Daftar Unit Aset</span>
                        @if ($hasActiveFilter)
                            <span class="rounded-full bg-orange-100 px-2 py-0.5 text-[11px] font-bold text-orange-700">
                                {{ number_format($asets->count()) }}
                            </span>
                        @endif
                    </button>
                    <button type="button" role="tab"
                        data-aset-tab="barang"
                        aria-selected="{{ $activeTab === 'barang' ? 'true' : 'false' }}"
                        class="aset-tab-btn inline-flex items-center gap-2 rounded-lg px-3.5 py-1.5 text-xs font-semibold transition-all cursor-pointer border-0 {{ $activeTab === 'barang' ? 'bg-white text-slate-800 shadow-xs' : 'bg-transparent text-slate-500 hover:text-slate-700' }}">
                        <i class="fa fa-chart-bar"></i>
                        <span>Statistik per Barang</span>
                        <span class="rounded-full bg-slate-200/80 px-2 py-0.5 text-[11px] font-bold text-slate-700">
                            {{ number_format($barangStats->count()) }}
                        </span>
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($hasActiveFilter)
                        <a href="{{ route('admin.inventaris.aset.print-kir', $resolvedUrlFilters) }}" target="_blank"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:border-orange-300 hover:bg-orange-50 hover:text-orange-600 transition-colors">
                            <i class="fa fa-print"></i>
                            <span>Cetak KIR</span>
                        </a>
                        <a href="{{ route('admin.inventaris.aset.print-labels', $resolvedUrlFilters) }}" target="_blank"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:border-orange-300 hover:bg-orange-50 hover:text-orange-600 transition-colors">
                            <i class="fa fa-qrcode"></i>
                            <span>Cetak Label QR</span>
                        </a>
                    @else
                        <span id="tabHeaderHint" class="text-xs font-medium text-slate-400">
                            {{ $activeTab === 'barang' ? $barangStats->count() . ' jenis barang tercatat' : 'Menunggu filter' }}
                        </span>
                    @endif
                </div>
            </div>

            <div class="card-body">
                <!-- TAB 1: DAFTAR UNIT ASET -->
                <div id="tabPaneUnit" class="{{ $activeTab === 'unit' ? '' : 'hidden' }}">
                @if (! $hasActiveFilter)
                    <div class="py-12 px-4 text-center">
                        <div class="mx-auto mb-3.5 flex h-14 w-14 items-center justify-center rounded-2xl bg-orange-50 text-orange-500">
                            <i class="fa fa-filter text-xl"></i>
                        </div>
                        <h3 class="text-base font-semibold text-slate-800 mb-1">Data Belum Ditampilkan</h3>
                        <p class="text-sm text-slate-500 max-w-md mx-auto mb-0">
                            Pilih minimal satu filter di atas (misalnya <strong>Ruangan</strong> atau <strong>Data Barang</strong>), lalu klik <strong>Tampilkan Data</strong>, atau buka tab <strong>Statistik per Barang</strong> untuk melihat ringkasan jumlah per barang.
                        </p>
                    </div>
                @else
                    <!-- Toolbar Aksi Massal -->
                    <div id="asetBulkBar"
                        class="hidden mb-3 rounded-xl border border-orange-200 bg-orange-50/70 px-4 py-2.5 flex flex-wrap items-center justify-between gap-2">
                        <div class="text-xs font-semibold text-orange-800">
                            <i class="fa fa-check-square mr-1.5"></i>
                            <span id="asetSelectedCount">0</span> unit dipilih
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" id="printSelectedLabelsBtn"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-orange-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:border-orange-400 hover:text-orange-600 transition-colors cursor-pointer">
                                <i class="fa fa-qrcode text-orange-500"></i>
                                <span>Cetak Label Terpilih</span>
                            </button>
                            @can('bulkUpdate', \App\Models\Admin\Inventaris\Aset::class)
                                <button type="button" id="openBulkModalBtn"
                                    class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold text-white shadow-xs cursor-pointer"
                                    style="background: linear-gradient(135deg, #ea580c 0%, #d97706 100%) !important;">
                                    <i class="fa fa-exchange-alt"></i>
                                    <span>Ubah / Pindah Massal</span>
                                </button>
                            @endcan
                            <button type="button" id="clearSelectedBtn"
                                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-500 hover:bg-slate-50 transition-colors cursor-pointer">
                                Batal Pilih
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="mb-0 table table-hover" id="myTable2">
                            <thead>
                                <tr>
                                    <th style="width: 4%; text-align: center;">
                                        <input type="checkbox" id="selectAllAsets"
                                            class="h-4 w-4 rounded border-slate-300 text-orange-600 cursor-pointer"
                                            title="Pilih semua unit di halaman ini">
                                    </th>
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
                                        <td class="text-center">
                                            <input type="checkbox" class="aset-checkbox h-4 w-4 rounded border-slate-300 text-orange-600 cursor-pointer"
                                                value="{{ $item->sqid }}">
                                        </td>
                                        <td class="text-slate-500">{{ $loop->iteration }}</td>
                                        <td>
                                            <a href="{{ route('admin.inventaris.aset.show', $item) }}"
                                                class="font-semibold text-slate-800 hover:text-orange-600 transition-colors">
                                                {{ $item->kode_inventaris }}
                                            </a>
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
                                            @canany(['view', 'update', 'delete'], $item)
                                                <div class="inline-block text-left">
                                                    <button type="button"
                                                        class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 hover:bg-slate-50 hover:text-orange-600 transition-colors action-dropdown-btn"
                                                        style="width: 32px; height: 32px; cursor: pointer;"
                                                        title="Aksi"
                                                        aria-expanded="false">
                                                        <i class="fa fa-ellipsis-v"></i>
                                                    </button>

                                                    <div class="action-dropdown-menu hidden fixed z-50 w-48 rounded-xl bg-white p-1.5 shadow-xl border border-slate-200 text-left">
                                                        @can('view', $item)
                                                            <a href="{{ route('admin.inventaris.aset.show', $item) }}"
                                                                class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-orange-600 transition-colors">
                                                                <i class="fa fa-history text-slate-500" style="width: 14px;"></i>
                                                                <span>Detail &amp; Riwayat</span>
                                                            </a>
                                                            <a href="{{ route('admin.inventaris.aset.print-labels', ['aset_ids' => [$item->sqid]]) }}"
                                                                target="_blank"
                                                                class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-orange-600 transition-colors">
                                                                <i class="fa fa-qrcode text-slate-500" style="width: 14px;"></i>
                                                                <span>Cetak Label QR</span>
                                                            </a>
                                                        @endcan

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

                    <form id="printSelectedForm" method="GET" action="{{ route('admin.inventaris.aset.print-labels') }}" target="_blank" class="hidden">
                        <div id="printSelectedInputs"></div>
                    </form>
                @endif
                </div>

                <!-- TAB 2: STATISTIK PER BARANG -->
                <div id="tabPaneBarang" class="{{ $activeTab === 'barang' ? '' : 'hidden' }}">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                        <div>
                            <div class="text-xs font-semibold text-slate-700">
                                Rekap Jumlah &amp; Kondisi per Barang ({{ $hasActiveFilter ? 'Sesuai Filter Aktif' : 'Seluruh Ruangan' }})
                            </div>
                            <div class="text-xs text-slate-400 mt-0.5">
                                Menampilkan total unit beserta rincian kondisi masing-masing jenis barang.
                            </div>
                        </div>

                        @if ($barangStats->isNotEmpty())
                            <div class="w-full sm:w-64">
                                <input type="text" id="barangStatSearch"
                                    placeholder="Cari kode atau nama barang..."
                                    class="form-control text-xs">
                            </div>
                        @endif
                    </div>

                    @if ($barangStats->isEmpty())
                        <div class="py-12 px-4 text-center text-sm text-slate-400">
                            <i class="fa fa-chart-bar text-2xl mb-2 block text-slate-300"></i>
                            Belum ada data statistik barang untuk filter yang dipilih.
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="mb-0 table table-hover" id="barangStatsTable">
                                <thead>
                                    <tr>
                                        <th style="width: 5%;">No</th>
                                        <th>Barang</th>
                                        <th class="text-center">Total Unit</th>
                                        <th class="text-center">Baik</th>
                                        <th class="text-center">Rusak Ringan</th>
                                        <th class="text-center">Rusak Berat</th>
                                        <th class="text-center">Hilang</th>
                                        <th style="width: 12%; text-align: center;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($barangStats as $stat)
                                        @php
                                            $detailBarangSqid = $stat['data_barang_sqid'] ?? \App\Support\SqidCodec::encode((int) $stat['data_barang_id']);
                                            $detailFilterUrl = route('admin.inventaris.aset.index', array_merge(
                                                $resolvedUrlFilters,
                                                [
                                                    'data_barang_id' => $detailBarangSqid,
                                                    'tab' => 'unit',
                                                ]
                                            ));
                                        @endphp
                                        <tr data-barang-search="{{ strtolower($stat['kode_barang'] . ' ' . $stat['nama_barang'] . ' ' . $stat['kategori_nama']) }}">
                                            <td class="text-slate-500">{{ $loop->iteration }}</td>
                                            <td>
                                                <div class="font-semibold text-slate-800">{{ $stat['nama_barang'] }}</div>
                                                <div class="text-xs text-slate-500 mt-0.5">
                                                    {{ $stat['kode_barang'] }} &bull; {{ $stat['kategori_nama'] }}
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-bold text-slate-800">
                                                    {{ number_format($stat['total']) }} {{ $stat['satuan'] }}
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                @if ($stat[\App\Models\Admin\Inventaris\Aset::KONDISI_BAIK] > 0)
                                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                                        {{ number_format($stat[\App\Models\Admin\Inventaris\Aset::KONDISI_BAIK]) }}
                                                    </span>
                                                @else
                                                    <span class="text-xs text-slate-400">0</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if ($stat[\App\Models\Admin\Inventaris\Aset::KONDISI_RUSAK_RINGAN] > 0)
                                                    <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-600/20">
                                                        {{ number_format($stat[\App\Models\Admin\Inventaris\Aset::KONDISI_RUSAK_RINGAN]) }}
                                                    </span>
                                                @else
                                                    <span class="text-xs text-slate-400">0</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if ($stat[\App\Models\Admin\Inventaris\Aset::KONDISI_RUSAK_BERAT] > 0)
                                                    <span class="inline-flex items-center rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700 ring-1 ring-inset ring-rose-600/20">
                                                        {{ number_format($stat[\App\Models\Admin\Inventaris\Aset::KONDISI_RUSAK_BERAT]) }}
                                                    </span>
                                                @else
                                                    <span class="text-xs text-slate-400">0</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if ($stat[\App\Models\Admin\Inventaris\Aset::KONDISI_HILANG] > 0)
                                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600 ring-1 ring-inset ring-slate-500/20">
                                                        {{ number_format($stat[\App\Models\Admin\Inventaris\Aset::KONDISI_HILANG]) }}
                                                    </span>
                                                @else
                                                    <span class="text-xs text-slate-400">0</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                <a href="{{ $detailFilterUrl }}"
                                                    class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:border-orange-300 hover:bg-orange-50 hover:text-orange-600 transition-colors">
                                                    <i class="fa fa-eye"></i>
                                                    <span>Lihat Unit</span>
                                                </a>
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
    </div>

    <!-- Modal Aksi Massal -->
    @if ($hasActiveFilter)
        <div id="bulkActionModal"
            class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4"
            aria-hidden="true">
            <div class="w-full max-w-lg modal-content">
                <div class="modal-header flex items-center justify-between">
                    <div>
                        <h3 class="modal-title m-0">Ubah / Pindah Unit Massal</h3>
                        <p class="text-xs text-slate-500 mt-0.5 mb-0">
                            Terapkan perubahan ruangan, kondisi, atau status ke <strong id="bulkModalCount">0</strong> unit terpilih.
                        </p>
                    </div>
                    <button type="button" id="closeBulkModalBtn"
                        class="flex h-8 w-8 items-center justify-center rounded-lg border-0 bg-transparent text-slate-400 hover:bg-slate-100 hover:text-slate-600 cursor-pointer">
                        <i class="fa fa-times"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('admin.inventaris.aset.bulk-action') }}" id="bulkActionForm">
                    @csrf
                    <div id="bulkSelectedInputs"></div>
                    <input type="hidden" name="filter_ruangan_id" value="{{ $resolvedUrlFilters['ruangan_id'] ?? '' }}">
                    <input type="hidden" name="filter_data_barang_id" value="{{ $resolvedUrlFilters['data_barang_id'] ?? '' }}">
                    <input type="hidden" name="filter_kondisi" value="{{ $resolvedUrlFilters['kondisi'] ?? '' }}">
                    <input type="hidden" name="filter_status" value="{{ $resolvedUrlFilters['status'] ?? '' }}">

                    <div class="modal-body space-y-3.5">
                        <div>
                            <label for="bulk_ruangan_id" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Pindahkan ke Ruangan (Opsional)
                            </label>
                            <select name="ruangan_id" id="bulk_ruangan_id"
                                data-placeholder="-- Jangan Ubah Ruangan --"
                                data-allow-clear="true"
                                class="form-control select2">
                                <option value="">-- Jangan Ubah Ruangan --</option>
                                @foreach ($ruanganOptions as $ruanganOption)
                                    <option value="{{ $ruanganOption->sqid }}">
                                        {{ $ruanganOption->kode_ruangan }} - {{ $ruanganOption->nama_ruangan }} ({{ $ruanganOption->gedung?->nama_gedung ?? '-' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="bulk_kondisi" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Ubah Kondisi (Opsional)
                                </label>
                                <select name="kondisi" id="bulk_kondisi"
                                    data-placeholder="-- Jangan Ubah Kondisi --"
                                    data-allow-clear="true"
                                    class="form-control select2">
                                    <option value="">-- Jangan Ubah Kondisi --</option>
                                    @foreach ($kondisiOptions as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="bulk_status" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Ubah Status (Opsional)
                                </label>
                                <select name="status" id="bulk_status"
                                    data-placeholder="-- Jangan Ubah Status --"
                                    data-allow-clear="true"
                                    class="form-control select2">
                                    <option value="">-- Jangan Ubah Status --</option>
                                    @foreach ($statusOptions as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="bulk_catatan" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Catatan Perubahan / Mutasi (Opsional)
                            </label>
                            <textarea name="catatan" id="bulk_catatan" rows="2" maxlength="500"
                                placeholder="Contoh: Mutasi semester genap atau dikirim ke bengkel perbaikan"
                                class="form-control"></textarea>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" id="cancelBulkModalBtn"
                            class="btn btn-outline-secondary text-xs font-semibold px-4 py-2" style="border-radius: 10px;">
                            Batal
                        </button>
                        <button type="submit"
                            class="btn text-white shadow-sm text-xs font-semibold px-4 py-2"
                            style="background: linear-gradient(135deg, #ea580c 0%, #d97706 100%) !important; border-radius: 10px;">
                            <i class="fa fa-save mr-1.5"></i> Terapkan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection

@section('js')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // 1. Tab Switcher (Daftar Unit Aset vs Statistik per Barang)
            const tabButtons = document.querySelectorAll('.aset-tab-btn');
            const tabPaneUnit = document.getElementById('tabPaneUnit');
            const tabPaneBarang = document.getElementById('tabPaneBarang');
            const activeTabInput = document.getElementById('activeTabInput');
            const tabHeaderHint = document.getElementById('tabHeaderHint');

            function setActiveTab(tab) {
                const isBarang = tab === 'barang';

                if (tabPaneUnit) {
                    tabPaneUnit.classList.toggle('hidden', isBarang);
                }
                if (tabPaneBarang) {
                    tabPaneBarang.classList.toggle('hidden', !isBarang);
                }
                if (activeTabInput) {
                    activeTabInput.value = isBarang ? 'barang' : 'unit';
                }
                if (tabHeaderHint) {
                    tabHeaderHint.textContent = isBarang
                        ? '{{ number_format($barangStats->count()) }} jenis barang tercatat'
                        : 'Menunggu filter';
                }

                tabButtons.forEach(function(btn) {
                    const isCurrent = btn.getAttribute('data-aset-tab') === (isBarang ? 'barang' : 'unit');
                    btn.setAttribute('aria-selected', isCurrent ? 'true' : 'false');
                    btn.classList.toggle('bg-white', isCurrent);
                    btn.classList.toggle('text-slate-800', isCurrent);
                    btn.classList.toggle('shadow-xs', isCurrent);
                    btn.classList.toggle('bg-transparent', !isCurrent);
                    btn.classList.toggle('text-slate-500', !isCurrent);
                });
            }

            tabButtons.forEach(function(btn) {
                btn.addEventListener('click', function() {
                    setActiveTab(btn.getAttribute('data-aset-tab') || 'unit');
                });
            });

            // 2. Pencarian Cepat di Tab Statistik per Barang
            const barangStatSearch = document.getElementById('barangStatSearch');
            if (barangStatSearch) {
                barangStatSearch.addEventListener('input', function() {
                    const keyword = barangStatSearch.value.trim().toLowerCase();
                    document.querySelectorAll('#barangStatsTable tbody tr').forEach(function(row) {
                        const haystack = row.getAttribute('data-barang-search') || '';
                        row.classList.toggle('hidden', keyword !== '' && !haystack.includes(keyword));
                    });
                });
            }

            // 3. Aksi Massal & Checkbox DataTables di Tab Daftar Unit
            const selectedIds = new Set();
            const bulkBar = document.getElementById('asetBulkBar');
            const countEl = document.getElementById('asetSelectedCount');
            const modalCountEl = document.getElementById('bulkModalCount');
            const selectAllCheckbox = document.getElementById('selectAllAsets');
            const modalEl = document.getElementById('bulkActionModal');

            function getVisibleCheckboxes() {
                if (window.jQuery && $.fn.dataTable && $.fn.dataTable.isDataTable('#myTable2')) {
                    return $('#myTable2').DataTable().rows({ page: 'current' }).nodes().to$().find('.aset-checkbox').toArray();
                }

                return Array.from(document.querySelectorAll('.aset-checkbox'));
            }

            function syncToolbar() {
                const count = selectedIds.size;
                if (countEl) {
                    countEl.textContent = String(count);
                }
                if (modalCountEl) {
                    modalCountEl.textContent = String(count);
                }
                if (bulkBar) {
                    bulkBar.classList.toggle('hidden', count === 0);
                }

                const visibleCheckboxes = getVisibleCheckboxes();
                if (selectAllCheckbox && visibleCheckboxes.length > 0) {
                    const allChecked = visibleCheckboxes.every((cb) => selectedIds.has(cb.value));
                    selectAllCheckbox.checked = allChecked;
                } else if (selectAllCheckbox) {
                    selectAllCheckbox.checked = false;
                }
            }

            document.addEventListener('change', function(event) {
                const checkbox = event.target.closest('.aset-checkbox');
                if (checkbox) {
                    if (checkbox.checked) {
                        selectedIds.add(checkbox.value);
                    } else {
                        selectedIds.delete(checkbox.value);
                    }
                    syncToolbar();
                    return;
                }

                if (event.target === selectAllCheckbox) {
                    getVisibleCheckboxes().forEach(function(cb) {
                        cb.checked = selectAllCheckbox.checked;
                        if (selectAllCheckbox.checked) {
                            selectedIds.add(cb.value);
                        } else {
                            selectedIds.delete(cb.value);
                        }
                    });
                    syncToolbar();
                }
            });

            if (window.jQuery && $('#myTable2').length) {
                $('#myTable2').on('draw.dt', function() {
                    getVisibleCheckboxes().forEach(function(cb) {
                        cb.checked = selectedIds.has(cb.value);
                    });
                    syncToolbar();
                });
            }

            function appendHiddenIds(containerId) {
                const container = document.getElementById(containerId);
                if (!container) {
                    return;
                }
                container.innerHTML = '';
                selectedIds.forEach(function(id) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'aset_ids[]';
                    input.value = id;
                    container.appendChild(input);
                });
            }

            function openModal() {
                if (!modalEl || selectedIds.size === 0) {
                    return;
                }
                appendHiddenIds('bulkSelectedInputs');
                modalEl.classList.remove('hidden');
                modalEl.classList.add('flex');
            }

            function closeModal() {
                if (!modalEl) {
                    return;
                }
                modalEl.classList.add('hidden');
                modalEl.classList.remove('flex');
            }

            document.getElementById('openBulkModalBtn')?.addEventListener('click', openModal);
            document.getElementById('closeBulkModalBtn')?.addEventListener('click', closeModal);
            document.getElementById('cancelBulkModalBtn')?.addEventListener('click', closeModal);

            modalEl?.addEventListener('click', function(event) {
                if (event.target === modalEl) {
                    closeModal();
                }
            });

            document.getElementById('clearSelectedBtn')?.addEventListener('click', function() {
                selectedIds.clear();
                document.querySelectorAll('.aset-checkbox').forEach(function(cb) {
                    cb.checked = false;
                });
                syncToolbar();
            });

            document.getElementById('printSelectedLabelsBtn')?.addEventListener('click', function() {
                if (selectedIds.size === 0) {
                    return;
                }
                appendHiddenIds('printSelectedInputs');
                document.getElementById('printSelectedForm')?.submit();
            });
        });
    </script>
@endsection
