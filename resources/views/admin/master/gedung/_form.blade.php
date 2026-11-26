@php
    $isEdit = isset($gedung);
    $val = fn (string $field, mixed $default = null): mixed => old($field, $isEdit ? $gedung->{$field} : $default);
    $statusChecked = old('is_active', $isEdit ? $gedung->is_active : true);
@endphp

<div class="row">
    <div class="col-md-6">
        <div class="position-relative form-group">
            <label for="kode_gedung">Kode Gedung <span class="text-danger">*</span></label>
            <input name="kode_gedung" id="kode_gedung" placeholder="Masukkan Kode Gedung (Contoh: GD-UTAMA)" type="text"
                maxlength="30"
                class="form-control text-uppercase @error('kode_gedung') border-red-500 @enderror"
                value="{{ $val('kode_gedung') }}">
            @error('kode_gedung')
                <div class="text-danger mt-1" style="font-style: italic; font-size: 0.75rem;">
                    {{ strtolower($message) }}
                </div>
            @enderror
        </div>
    </div>

    <div class="col-md-6">
        <div class="position-relative form-group">
            <label for="jumlah_lantai">Jumlah Lantai <span class="text-danger">*</span></label>
            <input name="jumlah_lantai" id="jumlah_lantai" placeholder="Masukkan Jumlah Lantai" type="number"
                min="1" max="200"
                class="form-control @error('jumlah_lantai') border-red-500 @enderror"
                value="{{ $val('jumlah_lantai', 1) }}">
            @error('jumlah_lantai')
                <div class="text-danger mt-1" style="font-style: italic; font-size: 0.75rem;">
                    {{ strtolower($message) }}
                </div>
            @enderror
        </div>
    </div>

    <div class="col-md-12">
        <div class="position-relative form-group">
            <label for="nama_gedung">Nama Gedung <span class="text-danger">*</span></label>
            <input name="nama_gedung" id="nama_gedung" placeholder="Masukkan Nama Gedung" type="text"
                maxlength="150"
                class="form-control @error('nama_gedung') border-red-500 @enderror"
                value="{{ $val('nama_gedung') }}">
            @error('nama_gedung')
                <div class="text-danger mt-1" style="font-style: italic; font-size: 0.75rem;">
                    {{ strtolower($message) }}
                </div>
            @enderror
        </div>
    </div>

    <div class="col-md-12">
        <div class="position-relative form-group">
            <label for="lokasi">Lokasi</label>
            <input name="lokasi" id="lokasi" placeholder="Masukkan Lokasi / Area Gedung" type="text"
                maxlength="255"
                class="form-control @error('lokasi') border-red-500 @enderror"
                value="{{ $val('lokasi') }}">
            @error('lokasi')
                <div class="text-danger mt-1" style="font-style: italic; font-size: 0.75rem;">
                    {{ strtolower($message) }}
                </div>
            @enderror
        </div>
    </div>

    <div class="col-md-12">
        <div class="position-relative form-group">
            <label for="keterangan">Keterangan</label>
            <textarea name="keterangan" id="keterangan" rows="3" maxlength="1000"
                placeholder="Masukkan Keterangan (Opsional)"
                class="form-control @error('keterangan') border-red-500 @enderror">{{ $val('keterangan') }}</textarea>
            @error('keterangan')
                <div class="text-danger mt-1" style="font-style: italic; font-size: 0.75rem;">
                    {{ strtolower($message) }}
                </div>
            @enderror
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="position-relative form-group">
            <label class="d-block">Status</label>
            <input type="hidden" name="is_active" value="0">
            <label class="d-inline-flex align-items-center gap-2 mb-0" style="cursor: pointer; font-weight: 500;">
                <input type="checkbox" id="is_active" name="is_active" value="1"
                    @checked((bool) $statusChecked)>
                <span>Aktif</span>
            </label>
        </div>
    </div>
</div>

<div class="form-group mb-0">
    <button type="submit" class="btn btn-xl text-white shadow-sm fw-bold px-4" id="submitBtn"
        style="background: linear-gradient(135deg, #ea580c 0%, #d97706 100%) !important; border-radius: 8px; border: none;">
        <i class="fa fa-save mr-1"></i> Simpan
    </button>
</div>
