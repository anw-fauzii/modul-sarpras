@php
    $isEdit = isset($dataBarang);
    $val = fn (string $field, mixed $default = null): mixed => old($field, $isEdit ? $dataBarang->{$field} : $default);
@endphp

<div class="row">
    <div class="col-md-12">
        <div class="position-relative form-group">
            <label for="kategori_id">Kategori <span class="text-danger">*</span></label>
            <select name="kategori_id" id="kategori_id"
                data-placeholder="-- Pilih Kategori --"
                data-allow-clear="true"
                class="form-control select2 @error('kategori_id') border-red-500 @enderror">
                <option value="">-- Pilih Kategori --</option>
                @foreach ($kategoriOptions as $item)
                    <option value="{{ $item->id }}" @selected((string) $val('kategori_id') === (string) $item->id)>
                        {{ $item->kode }} - {{ $item->nama }} ({{ $item->jenis_label }})
                    </option>
                @endforeach
            </select>
            @error('kategori_id')
                <div class="text-danger mt-1" style="font-style: italic; font-size: 0.75rem;">
                    {{ strtolower($message) }}
                </div>
            @enderror
        </div>
    </div>

    <div class="col-md-6">
        <div class="position-relative form-group">
            <label for="kode_barang">Kode Barang <span class="text-danger">*</span></label>
            <input name="kode_barang" id="kode_barang" placeholder="Masukkan Kode Barang (Contoh: BRG-001)" type="text"
                maxlength="30"
                class="form-control text-uppercase @error('kode_barang') border-red-500 @enderror"
                value="{{ $val('kode_barang') }}">
            @error('kode_barang')
                <div class="text-danger mt-1" style="font-style: italic; font-size: 0.75rem;">
                    {{ strtolower($message) }}
                </div>
            @enderror
        </div>
    </div>

    <div class="col-md-6">
        <div class="position-relative form-group">
            <label for="satuan">Satuan <span class="text-danger">*</span></label>
            <input name="satuan" id="satuan" placeholder="Contoh: Unit, Buah, Set, Pack" type="text"
                maxlength="50"
                class="form-control @error('satuan') border-red-500 @enderror"
                value="{{ $val('satuan') }}">
            @error('satuan')
                <div class="text-danger mt-1" style="font-style: italic; font-size: 0.75rem;">
                    {{ strtolower($message) }}
                </div>
            @enderror
        </div>
    </div>

    <div class="col-md-12">
        <div class="position-relative form-group">
            <label for="nama_barang">Nama Barang <span class="text-danger">*</span></label>
            <input name="nama_barang" id="nama_barang" placeholder="Masukkan Nama Barang" type="text"
                maxlength="150"
                class="form-control @error('nama_barang') border-red-500 @enderror"
                value="{{ $val('nama_barang') }}">
            @error('nama_barang')
                <div class="text-danger mt-1" style="font-style: italic; font-size: 0.75rem;">
                    {{ strtolower($message) }}
                </div>
            @enderror
        </div>
    </div>

    <div class="col-md-12">
        <div class="position-relative form-group">
            <label for="spesifikasi_umum">Spesifikasi Umum</label>
            <textarea name="spesifikasi_umum" id="spesifikasi_umum" rows="3" maxlength="2000"
                placeholder="Masukkan Spesifikasi Umum Barang (Opsional)"
                class="form-control @error('spesifikasi_umum') border-red-500 @enderror">{{ $val('spesifikasi_umum') }}</textarea>
            @error('spesifikasi_umum')
                <div class="text-danger mt-1" style="font-style: italic; font-size: 0.75rem;">
                    {{ strtolower($message) }}
                </div>
            @enderror
        </div>
    </div>
</div>

<div class="form-group mb-0">
    <button type="submit" class="btn btn-xl text-white shadow-sm fw-bold px-4" id="submitBtn"
        style="background: linear-gradient(135deg, #ea580c 0%, #d97706 100%) !important; border-radius: 8px; border: none;">
        <i class="fa fa-save mr-1"></i> Simpan
    </button>
</div>

