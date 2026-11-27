<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kartu Inventaris Ruangan (KIR) - PION SARPRAS</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: #0f172a;
            background: #f1f5f9;
            margin: 0;
            padding: 24px;
            font-size: 12px;
            line-height: 1.45;
        }

        .toolbar {
            max-width: 900px;
            margin: 0 auto 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
        }

        .btn-primary {
            background: linear-gradient(135deg, #ea580c 0%, #d97706 100%);
            border-color: transparent;
            color: #ffffff;
        }

        .sheet {
            max-width: 900px;
            margin: 0 auto;
            background: #ffffff;
            padding: 28px 32px;
            border-radius: 12px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.08);
        }

        .doc-header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .doc-title h1 {
            margin: 0;
            font-size: 17px;
            font-weight: 800;
            letter-spacing: 0.02em;
            text-transform: uppercase;
        }

        .doc-title p {
            margin: 3px 0 0;
            font-size: 11px;
            color: #475569;
        }

        .meta-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 6px 24px;
            margin-bottom: 16px;
            padding: 10px 14px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 11.5px;
        }

        .meta-row {
            display: flex;
            gap: 8px;
        }

        .meta-label {
            width: 115px;
            color: #64748b;
            flex-shrink: 0;
        }

        .meta-val {
            font-weight: 600;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }

        th,
        td {
            border: 1px solid #cbd5e1;
            padding: 7px 9px;
            vertical-align: top;
        }

        th {
            background: #f8fafc;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            text-align: left;
            color: #334155;
        }

        .text-center {
            text-align: center;
        }

        .code-list {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 10px;
            color: #475569;
            margin-top: 3px;
            word-break: break-word;
        }

        .signatures {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            margin-top: 28px;
            text-align: center;
            font-size: 11px;
        }

        .sign-space {
            height: 58px;
        }

        .sign-line {
            border-top: 1px solid #334155;
            width: 80%;
            margin: 0 auto 4px;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }

            .toolbar {
                display: none !important;
            }

            .sheet {
                box-shadow: none;
                padding: 0;
                border-radius: 0;
                max-width: 100%;
            }
        }
    </style>
</head>

<body>
    <div class="toolbar">
        <a href="{{ route('admin.inventaris.aset.index', $urlFilters ?? \App\Services\Admin\Inventaris\AsetService::encodeFiltersForUrl($filters ?? [])) }}" class="btn">
            &larr; Kembali ke Inventaris
        </a>
        <button type="button" onclick="window.print()" class="btn btn-primary">
            Cetak / Simpan PDF KIR
        </button>
    </div>

    <div class="sheet">
        <div class="doc-header">
            <div class="doc-title">
                <h1>Kartu Inventaris Ruangan (KIR)</h1>
                <p>PION SARPRAS &bull; Sistem Informasi Sarana & Prasarana Yayasan Prima Insani</p>
            </div>
            <div style="text-align: right; font-size: 11px; color: #475569;">
                Dicetak: <strong>{{ now()->format('d M Y H:i') }}</strong>
            </div>
        </div>

        <div class="meta-grid">
            <div class="meta-row">
                <span class="meta-label">Ruangan</span>
                <span class="meta-val">: {{ $selectedRuangan ? $selectedRuangan->nama_ruangan : 'Semua Ruangan (Sesuai Filter)' }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Total Unit</span>
                <span class="meta-val">: {{ number_format($summary['total'] ?? 0) }} unit</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Kode Ruangan</span>
                <span class="meta-val">: {{ $selectedRuangan?->kode_ruangan ?? '-' }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Ringkasan Kondisi</span>
                <span class="meta-val">
                    : Baik ({{ $summary[\App\Models\Admin\Inventaris\Aset::KONDISI_BAIK] ?? 0 }}),
                    R. Ringan ({{ $summary[\App\Models\Admin\Inventaris\Aset::KONDISI_RUSAK_RINGAN] ?? 0 }}),
                    R. Berat ({{ $summary[\App\Models\Admin\Inventaris\Aset::KONDISI_RUSAK_BERAT] ?? 0 }}),
                    Hilang ({{ $summary[\App\Models\Admin\Inventaris\Aset::KONDISI_HILANG] ?? 0 }})
                </span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Gedung</span>
                <span class="meta-val">: {{ $selectedRuangan?->gedung?->nama_gedung ?? '-' }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Lantai</span>
                <span class="meta-val">: {{ $selectedRuangan ? 'Lantai ' . $selectedRuangan->lantai : '-' }}</span>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th class="text-center" style="width: 5%;">No</th>
                    <th style="width: 14%;">Kode Barang</th>
                    <th>Nama Barang &amp; Daftar Kode Unit</th>
                    <th class="text-center" style="width: 8%;">Total</th>
                    <th class="text-center" style="width: 8%;">Baik</th>
                    <th class="text-center" style="width: 9%;">R. Ringan</th>
                    <th class="text-center" style="width: 9%;">R. Berat</th>
                    <th class="text-center" style="width: 8%;">Hilang</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($kirRows as $row)
                    <tr>
                        <td class="text-center">{{ $loop->iteration }}</td>
                        <td><strong>{{ $row['kode_barang'] }}</strong></td>
                        <td>
                            <div><strong>{{ $row['nama_barang'] }}</strong> ({{ $row['kategori_nama'] }})</div>
                            <div class="code-list">
                                Unit: {{ implode(', ', $row['kodes']) }}
                            </div>
                        </td>
                        <td class="text-center"><strong>{{ $row['total'] }}</strong></td>
                        <td class="text-center">{{ $row[\App\Models\Admin\Inventaris\Aset::KONDISI_BAIK] }}</td>
                        <td class="text-center">{{ $row[\App\Models\Admin\Inventaris\Aset::KONDISI_RUSAK_RINGAN] }}</td>
                        <td class="text-center">{{ $row[\App\Models\Admin\Inventaris\Aset::KONDISI_RUSAK_BERAT] }}</td>
                        <td class="text-center">{{ $row[\App\Models\Admin\Inventaris\Aset::KONDISI_HILANG] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center" style="padding: 20px; color: #64748b;">
                            Tidak ada data unit aset pada filter yang dipilih.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="signatures">
            <div>
                <div>Mengetahui,</div>
                <div>Kepala Unit / Sekolah</div>
                <div class="sign-space"></div>
                <div class="sign-line"></div>
                <div style="color: #64748b;">NIP / No. Induk: ....................</div>
            </div>
            <div>
                <div>Diperiksa Oleh,</div>
                <div>Penanggung Jawab Sarpras</div>
                <div class="sign-space"></div>
                <div class="sign-line"></div>
                <div style="color: #64748b;">NIP / No. Induk: ....................</div>
            </div>
            <div>
                <div>Penanggung Jawab Ruangan,</div>
                <div>{{ $selectedRuangan?->nama_ruangan ?? 'Pengelola Ruangan' }}</div>
                <div class="sign-space"></div>
                <div class="sign-line"></div>
                <div style="color: #64748b;">NIP / No. Induk: ....................</div>
            </div>
        </div>
    </div>
</body>

</html>

