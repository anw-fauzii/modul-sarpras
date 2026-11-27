<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cetak Stiker Label QR Aset - PION SARPRAS</title>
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
            font-size: 11px;
        }

        .toolbar {
            max-width: 960px;
            margin: 0 auto 16px;
            display: flex;
            flex-wrap: wrap;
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
            max-width: 960px;
            margin: 0 auto;
            background: #ffffff;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.08);
        }

        .labels-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
        }

        .sticker {
            border: 1.5px dashed #94a3b8;
            border-radius: 8px;
            padding: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
            background: #ffffff;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .qr-box {
            width: 68px;
            height: 68px;
            flex-shrink: 0;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #ffffff;
        }

        .sticker-info {
            min-width: 0;
            flex: 1;
        }

        .sticker-org {
            font-size: 8.5px;
            font-weight: 800;
            letter-spacing: 0.05em;
            color: #ea580c;
            text-transform: uppercase;
            margin-bottom: 3px;
        }

        .sticker-code {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 12px;
            font-weight: 800;
            color: #0f172a;
            word-break: break-all;
            margin-bottom: 2px;
        }

        .sticker-item {
            font-size: 10.5px;
            font-weight: 600;
            color: #334155;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sticker-room {
            font-size: 9.5px;
            color: #64748b;
            margin-top: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .empty-state {
            text-align: center;
            padding: 40px 16px;
            color: #64748b;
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
                max-width: 100%;
                border-radius: 0;
            }
        }
    </style>
</head>

<body>
    <div class="toolbar">
        <a href="{{ route('admin.inventaris.aset.index', $urlFilters ?? \App\Services\Admin\Inventaris\AsetService::encodeFiltersForUrl($filters ?? [])) }}" class="btn">
            &larr; Kembali ke Inventaris
        </a>
        <div style="display: flex; align-items: center; gap: 12px;">
            <span style="font-size: 12px; color: #475569; font-weight: 600;">
                Total {{ number_format($asets->count()) }} stiker siap cetak
            </span>
            <button type="button" onclick="window.print()" class="btn btn-primary">
                Cetak Stiker QR
            </button>
        </div>
    </div>

    <div class="sheet">
        @if ($asets->isEmpty())
            <div class="empty-state">
                Tidak ada unit aset untuk dicetak. Silakan pilih unit atau filter terlebih dahulu.
            </div>
        @else
            <div class="labels-grid">
                @foreach ($asets as $item)
                    <div class="sticker">
                        <div class="qr-box js-qr-target"
                            data-qr-value="{{ route('admin.inventaris.aset.show', $item) }}">
                            <span style="font-size: 8px; color: #94a3b8;">QR</span>
                        </div>
                        <div class="sticker-info">
                            <div class="sticker-org">SARPRAS PRIMA INSANI</div>
                            <div class="sticker-code">{{ $item->kode_inventaris }}</div>
                            <div class="sticker-item">{{ $item->dataBarang?->nama_barang ?? '-' }}</div>
                            <div class="sticker-room">
                                {{ $item->ruangan?->kode_ruangan ?? '-' }} &bull; {{ $item->ruangan?->nama_ruangan ?? '-' }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.4.4/qrcode.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof qrcode !== 'function') {
                return;
            }

            document.querySelectorAll('.js-qr-target').forEach(function(box) {
                const value = box.getAttribute('data-qr-value');
                if (!value) {
                    return;
                }

                const qr = qrcode(0, 'M');
                qr.addData(value);
                qr.make();
                box.innerHTML = qr.createSvgTag({ cellSize: 3, margin: 0, scalable: true });

                const svg = box.querySelector('svg');
                if (svg) {
                    svg.style.width = '100%';
                    svg.style.height = '100%';
                }
            });
        });
    </script>
</body>

</html>

