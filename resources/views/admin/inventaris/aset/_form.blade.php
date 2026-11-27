@php
    $isEdit = isset($aset);
    $val = fn (string $field, mixed $default = null): mixed => old($field, $isEdit ? $aset->{$field} : $default);
    $toSqid = static fn (mixed $value): ?string => is_numeric($value)
        ? \App\Support\SqidCodec::encodeNullable($value)
        : (is_string($value) && $value !== '' ? $value : null);
    $selectedBarangSqid = $toSqid($val('data_barang_id'));
    $selectedRuanganSqid = $toSqid($val('ruangan_id'));
@endphp

<div class="row">
    @if ($isEdit)
        <div class="col-md-12">
            <div class="position-relative form-group">
                <label for="kode_inventaris">Kode Inventaris <span class="text-danger">*</span></label>
                <input name="kode_inventaris" id="kode_inventaris"
                    placeholder="Contoh: BRG-001.2026.0001" type="text" maxlength="60"
                    class="form-control text-uppercase @error('kode_inventaris') border-red-500 @enderror"
                    value="{{ $val('kode_inventaris') }}">
                <div class="small text-muted mt-1">
                    Pola kode standar: <code>{KODE_BARANG}.{TAHUN}.{0001}</code>.
                </div>
                @error('kode_inventaris')
                    <div class="text-danger mt-1" style="font-style: italic; font-size: 0.75rem;">
                        {{ strtolower($message) }}
                    </div>
                @enderror
            </div>
        </div>
    @endif

    <div class="col-md-6">
        <div class="position-relative form-group">
            <label for="data_barang_id">Data Barang (Aset Tetap) <span class="text-danger">*</span></label>
            <select name="data_barang_id" id="data_barang_id"
                data-placeholder="-- Pilih Barang Aset Tetap --"
                data-allow-clear="true"
                class="form-control select2 @error('data_barang_id') border-red-500 @enderror">
                <option value="">-- Pilih Barang Aset Tetap --</option>
                @foreach ($dataBarangOptions as $barang)
                    <option value="{{ $barang->sqid }}" @selected($selectedBarangSqid === $barang->sqid)>
                        {{ $barang->kode_barang }} - {{ $barang->nama_barang }} ({{ $barang->kategori?->nama ?? '-' }})
                    </option>
                @endforeach
            </select>
            @error('data_barang_id')
                <div class="text-danger mt-1" style="font-style: italic; font-size: 0.75rem;">
                    {{ strtolower($message) }}
                </div>
            @enderror
        </div>
    </div>

    <div class="col-md-6">
        <div class="position-relative form-group">
            <label for="ruangan_id">Lokasi Ruangan <span class="text-danger">*</span></label>
            <select name="ruangan_id" id="ruangan_id"
                data-placeholder="-- Pilih Ruangan --"
                data-allow-clear="true"
                class="form-control select2 @error('ruangan_id') border-red-500 @enderror">
                <option value="">-- Pilih Ruangan --</option>
                @foreach ($ruanganOptions as $ruangan)
                    <option value="{{ $ruangan->sqid }}" @selected($selectedRuanganSqid === $ruangan->sqid)>
                        {{ $ruangan->kode_ruangan }} - {{ $ruangan->nama_ruangan }} ({{ $ruangan->gedung?->nama_gedung ?? '-' }})
                    </option>
                @endforeach
            </select>
            @error('ruangan_id')
                <div class="text-danger mt-1" style="font-style: italic; font-size: 0.75rem;">
                    {{ strtolower($message) }}
                </div>
            @enderror
        </div>
    </div>

    @if (! $isEdit)
        <div class="col-md-6">
            <div class="position-relative form-group">
                <label for="tahun">Tahun Registrasi <span class="text-danger">*</span></label>
                <input name="tahun" id="tahun" type="number" min="2000" max="2100"
                    placeholder="{{ now()->year }}"
                    class="form-control @error('tahun') border-red-500 @enderror"
                    value="{{ old('tahun', now()->year) }}">
                <div class="small text-muted mt-1">
                    Membentuk kode unit otomatis dengan pola <code>{KODE_BARANG}.{TAHUN}.{0001}</code>.
                </div>
                @error('tahun')
                    <div class="text-danger mt-1" style="font-style: italic; font-size: 0.75rem;">
                        {{ strtolower($message) }}
                    </div>
                @enderror
            </div>
        </div>

        <div class="col-md-6">
            <div class="position-relative form-group">
                <label for="jumlah_unit">Jumlah Unit <span class="text-danger">*</span></label>
                <input name="jumlah_unit" id="jumlah_unit" type="number" min="1" max="500"
                    placeholder="1"
                    class="form-control @error('jumlah_unit') border-red-500 @enderror"
                    value="{{ old('jumlah_unit', 1) }}">
                <div class="small text-muted mt-1">
                    Isi lebih dari 1 untuk men-generate banyak unit berurutan sekaligus (maksimal 500).
                </div>
                @error('jumlah_unit')
                    <div class="text-danger mt-1" style="font-style: italic; font-size: 0.75rem;">
                        {{ strtolower($message) }}
                    </div>
                @enderror
            </div>
        </div>
    @endif

    <div class="col-md-6">
        <div class="position-relative form-group">
            <label for="kondisi">Kondisi Unit <span class="text-danger">*</span></label>
            <select name="kondisi" id="kondisi"
                data-placeholder="-- Pilih Kondisi --"
                class="form-control select2 @error('kondisi') border-red-500 @enderror">
                @foreach ($kondisiOptions as $value => $label)
                    <option value="{{ $value }}" @selected($val('kondisi', \App\Models\Admin\Inventaris\Aset::KONDISI_BAIK) === $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            @error('kondisi')
                <div class="text-danger mt-1" style="font-style: italic; font-size: 0.75rem;">
                    {{ strtolower($message) }}
                </div>
            @enderror
        </div>
    </div>

    <div class="col-md-6">
        <div class="position-relative form-group">
            <label for="status">Status Operasional <span class="text-danger">*</span></label>
            <select name="status" id="status"
                data-placeholder="-- Pilih Status --"
                class="form-control select2 @error('status') border-red-500 @enderror">
                @foreach ($statusOptions as $value => $label)
                    <option value="{{ $value }}" @selected($val('status', \App\Models\Admin\Inventaris\Aset::STATUS_AKTIF) === $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            @error('status')
                <div class="text-danger mt-1" style="font-style: italic; font-size: 0.75rem;">
                    {{ strtolower($message) }}
                </div>
            @enderror
        </div>
    </div>

    <div class="col-md-12">
        <div class="position-relative form-group">
            <label for="keterangan">Keterangan Unit</label>
            <textarea name="keterangan" id="keterangan" rows="3" maxlength="2000"
                placeholder="Catatan kondisi, merek/seri, atau posisi spesifik unit (Opsional)"
                class="form-control @error('keterangan') border-red-500 @enderror">{{ $val('keterangan') }}</textarea>
            @error('keterangan')
                <div class="text-danger mt-1" style="font-style: italic; font-size: 0.75rem;">
                    {{ strtolower($message) }}
                </div>
            @enderror
        </div>
    </div>

    @if ($isEdit)
        <div class="col-md-12">
            <div class="position-relative form-group">
                <label for="catatan">Catatan Perubahan / Mutasi (Riwayat)</label>
                <input name="catatan" id="catatan" type="text" maxlength="500"
                    placeholder="Contoh: Dipindah dari Ruang Guru, atau Engsel kursi diperbaiki (Opsional)"
                    class="form-control @error('catatan') border-red-500 @enderror"
                    value="{{ old('catatan') }}">
                @error('catatan')
                    <div class="text-danger mt-1" style="font-style: italic; font-size: 0.75rem;">
                        {{ strtolower($message) }}
                    </div>
                @enderror
            </div>
        </div>
    @endif
</div>

<div class="form-group mb-0">
    <button type="submit" class="btn btn-xl text-white shadow-sm fw-bold px-4" id="submitBtn"
        style="background: linear-gradient(135deg, #ea580c 0%, #d97706 100%) !important; border-radius: 8px; border: none;">
        <i class="fa fa-save mr-1"></i> Simpan
    </button>
</div>

