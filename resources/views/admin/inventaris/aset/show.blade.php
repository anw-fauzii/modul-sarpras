@extends('layouts.appui')

@section('title')
    <title>Detail Unit {{ $aset->kode_inventaris }} - Inventaris Aset</title>
@endsection

@section('content')
    @php
        $kondisiPillClass = match ($aset->kondisi) {
            \App\Models\Admin\Inventaris\Aset::KONDISI_BAIK => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
            \App\Models\Admin\Inventaris\Aset::KONDISI_RUSAK_RINGAN => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20',
            \App\Models\Admin\Inventaris\Aset::KONDISI_RUSAK_BERAT => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20',
            \App\Models\Admin\Inventaris\Aset::KONDISI_HILANG => 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-500/20',
            default => 'bg-slate-100 text-slate-600',
        };
        $statusPillClass = match ($aset->status) {
            \App\Models\Admin\Inventaris\Aset::STATUS_AKTIF => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
            \App\Models\Admin\Inventaris\Aset::STATUS_PERBAIKAN => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20',
            \App\Models\Admin\Inventaris\Aset::STATUS_AFKIR => 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-500/20',
            default => 'bg-slate-100 text-slate-600',
        };
        $kondisiLabels = \App\Models\Admin\Inventaris\Aset::kondisiOptions();
        $statusLabels = \App\Models\Admin\Inventaris\Aset::statusOptions();
    @endphp

    <div class="app-main__inner">
        <div class="app-page-title">
            <div class="page-title-wrapper">
                <div class="page-title-heading">
                    <div class="page-title-icon text-white shadow-sm"
                        style="background: linear-gradient(135deg, #ea580c 0%, #d97706 100%) !important; border-radius: 12px;">
                        <i class="pe-7s-albums" style="color: white;"></i>
                    </div>
                    <div>
                        Detail Unit {{ $aset->kode_inventaris }}
                        <div class="page-title-subheading">
                            Identitas unit fisik aset tetap serta rekam jejak mutasi dan perubahan kondisi.
                        </div>
                    </div>
                </div>

                <div class="page-title-actions flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.inventaris.aset.print-labels', ['aset_ids' => [$aset->sqid]]) }}"
                        target="_blank"
                        class="btn btn-outline-secondary shadow-sm" style="border-radius: 10px;">
                        <i class="fa fa-qrcode mr-1"></i> Cetak Label QR
                    </a>
                    @can('update', $aset)
                        <a href="{{ route('admin.inventaris.aset.edit', $aset) }}"
                            class="btn btn-outline-primary shadow-sm" style="border-radius: 10px;">
                            <i class="fa fa-edit mr-1"></i> Edit Unit
                        </a>
                    @endcan
                    <a href="{{ route('admin.inventaris.aset.index', \App\Services\Admin\Inventaris\AsetService::encodeFiltersForUrl(['ruangan_id' => $aset->ruangan_id, 'data_barang_id' => $aset->data_barang_id])) }}"
                        class="btn text-white shadow-sm"
                        style="background: linear-gradient(135deg, #ea580c 0%, #d97706 100%) !important; border-radius: 10px;">
                        <i class="fa fa-reply mr-1"></i> Kembali
                    </a>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <!-- Kartu Identitas & QR -->
            <div class="lg:col-span-1">
                <div class="main-card card">
                    <div class="card-body">
                        <div class="flex flex-col items-center text-center pb-4 mb-4 border-b border-slate-100">
                            <div id="asetDetailQr"
                                data-qr-value="{{ route('admin.inventaris.aset.show', $aset) }}"
                                class="flex h-36 w-36 items-center justify-center rounded-2xl border border-slate-200 bg-white p-2.5 shadow-xs mb-3">
                                <span class="text-xs font-mono text-slate-400">{{ $aset->kode_inventaris }}</span>
                            </div>
                            <div class="text-base font-bold text-slate-800 tracking-tight">{{ $aset->kode_inventaris }}</div>
                            <div class="text-xs text-slate-500 mt-0.5">{{ $aset->dataBarang?->nama_barang ?? '-' }}</div>
                            <div class="mt-2.5 flex flex-wrap items-center justify-center gap-1.5">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $kondisiPillClass }}">
                                    {{ $aset->kondisi_label }}
                                </span>
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusPillClass }}">
                                    {{ $aset->status_label }}
                                </span>
                            </div>
                        </div>

                        <dl class="space-y-3 text-xs mb-0">
                            <div class="flex justify-between gap-3">
                                <dt class="text-slate-400 font-medium">Kode Barang</dt>
                                <dd class="text-slate-700 font-semibold text-right m-0">{{ $aset->dataBarang?->kode_barang ?? '-' }}</dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-slate-400 font-medium">Kategori</dt>
                                <dd class="text-slate-700 font-semibold text-right m-0">{{ $aset->dataBarang?->kategori?->nama ?? '-' }}</dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-slate-400 font-medium">Ruangan</dt>
                                <dd class="text-slate-700 font-semibold text-right m-0">
                                    {{ $aset->ruangan?->kode_ruangan ?? '-' }} - {{ $aset->ruangan?->nama_ruangan ?? '-' }}
                                </dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-slate-400 font-medium">Gedung</dt>
                                <dd class="text-slate-700 font-semibold text-right m-0">{{ $aset->ruangan?->gedung?->nama_gedung ?? '-' }}</dd>
                            </div>
                            <div class="pt-2 border-t border-slate-100">
                                <dt class="text-slate-400 font-medium mb-1">Keterangan</dt>
                                <dd class="text-slate-600 m-0">{{ $aset->keterangan ?: 'Tidak ada keterangan tambahan.' }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </div>

            <!-- Timeline Riwayat Aset -->
            <div class="lg:col-span-2">
                <div class="main-card card">
                    <div class="card-header">
                        <span class="text-sm font-semibold text-slate-800">Riwayat Mutasi & Kondisi Unit</span>
                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600">
                            {{ $aset->riwayats->count() }} aktivitas
                        </span>
                    </div>

                    <div class="card-body">
                        @if ($aset->riwayats->isEmpty())
                            <div class="py-10 text-center text-sm text-slate-400">
                                <i class="fa fa-history text-2xl mb-2 block text-slate-300"></i>
                                Belum ada riwayat tercatat untuk unit aset ini.
                            </div>
                        @else
                            <div class="space-y-4">
                                @foreach ($aset->riwayats as $riwayat)
                                    @php
                                        $badgeStyle = match ($riwayat->jenis_aktivitas) {
                                            \App\Models\Admin\Inventaris\RiwayatAset::AKTIVITAS_REGISTRASI => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
                                            \App\Models\Admin\Inventaris\RiwayatAset::AKTIVITAS_MUTASI_RUANGAN => 'bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-600/20',
                                            \App\Models\Admin\Inventaris\RiwayatAset::AKTIVITAS_PERUBAHAN_KONDISI => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20',
                                            \App\Models\Admin\Inventaris\RiwayatAset::AKTIVITAS_PERUBAHAN_STATUS => 'bg-violet-50 text-violet-700 ring-1 ring-inset ring-violet-600/20',
                                            \App\Models\Admin\Inventaris\RiwayatAset::AKTIVITAS_PENGHAPUSAN => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20',
                                            default => 'bg-slate-100 text-slate-600',
                                        };
                                    @endphp
                                    <div class="rounded-xl border border-slate-200/80 bg-slate-50/50 p-4">
                                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badgeStyle }}">
                                                {{ $riwayat->aktivitas_label }}
                                            </span>
                                            <span class="text-xs text-slate-400">
                                                {{ $riwayat->created_at?->format('d M Y H:i') ?? '-' }}
                                                &bull; {{ $riwayat->user?->name ?? 'Sistem' }}
                                            </span>
                                        </div>

                                        <div class="text-xs text-slate-700 space-y-1">
                                            @if ($riwayat->ruanganLama || $riwayat->ruanganBaru)
                                                <div>
                                                    <span class="text-slate-400">Lokasi:</span>
                                                    @if ($riwayat->ruanganLama)
                                                        <span class="font-medium">{{ $riwayat->ruanganLama->nama_ruangan }}</span>
                                                        <span class="text-slate-400 mx-1">&rarr;</span>
                                                    @endif
                                                    <span class="font-semibold text-slate-800">{{ $riwayat->ruanganBaru?->nama_ruangan ?? '-' }}</span>
                                                </div>
                                            @endif

                                            @if ($riwayat->kondisi_lama || $riwayat->kondisi_baru)
                                                <div>
                                                    <span class="text-slate-400">Kondisi:</span>
                                                    @if ($riwayat->kondisi_lama)
                                                        <span class="font-medium">{{ $kondisiLabels[$riwayat->kondisi_lama] ?? $riwayat->kondisi_lama }}</span>
                                                        <span class="text-slate-400 mx-1">&rarr;</span>
                                                    @endif
                                                    <span class="font-semibold text-slate-800">{{ $kondisiLabels[$riwayat->kondisi_baru] ?? $riwayat->kondisi_baru ?? '-' }}</span>
                                                </div>
                                            @endif

                                            @if ($riwayat->status_lama || $riwayat->status_baru)
                                                <div>
                                                    <span class="text-slate-400">Status:</span>
                                                    @if ($riwayat->status_lama)
                                                        <span class="font-medium">{{ $statusLabels[$riwayat->status_lama] ?? $riwayat->status_lama }}</span>
                                                        <span class="text-slate-400 mx-1">&rarr;</span>
                                                    @endif
                                                    <span class="font-semibold text-slate-800">{{ $statusLabels[$riwayat->status_baru] ?? $riwayat->status_baru ?? '-' }}</span>
                                                </div>
                                            @endif

                                            @if ($riwayat->catatan)
                                                <div class="text-slate-500 pt-1">
                                                    "{{ $riwayat->catatan }}"
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.4.4/qrcode.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const target = document.getElementById('asetDetailQr');
            if (target && typeof qrcode === 'function') {
                const value = target.getAttribute('data-qr-value');
                if (value) {
                    const qr = qrcode(0, 'M');
                    qr.addData(value);
                    qr.make();
                    target.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
                    const svg = target.querySelector('svg');
                    if (svg) {
                        svg.style.width = '100%';
                        svg.style.height = '100%';
                    }
                }
            }
        });
    </script>
@endsection

