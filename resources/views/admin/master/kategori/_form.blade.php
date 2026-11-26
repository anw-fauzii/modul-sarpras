@php
    $isEdit = isset($kategori);
    $val = fn (string $field, mixed $default = null): mixed => old($field, $isEdit ? $kategori->{$field} : $default);
    $jenisOptions = \App\Models\Admin\Master\Kategori::jenisOptions();
@endphp

<div class="row">
    <div class="col-md-6">
        <div class="position-relative form-group">
            <label for="kode">Kode Kategori <span class="text-danger">*</span></label>
            <input name="kode" id="kode" placeholder="Masukkan Kode Kategori (Contoh: KTG-ELK)" type="text"
                maxlength="30"
                class="form-control text-uppercase @error('kode') border-red-500 @enderror"
                value="{{ $val('kode') }}">
            @error('kode')
                <div class="text-danger mt-1" style="font-style: italic; font-size: 0.75rem;">
                    {{ strtolower($message) }}
                </div>
            @enderror
        </div>
    </div>

    <div class="col-md-6">
        <div class="position-relative form-group">
            <label for="jenis">Jenis Kategori <span class="text-danger">*</span></label>
            <select name="jenis" id="jenis"
                data-placeholder="-- Pilih Jenis Kategori --"
                data-allow-clear="true"
                class="form-control select2 @error('jenis') border-red-500 @enderror">
                <option value="">-- Pilih Jenis Kategori --</option>
                @foreach ($jenisOptions as $key => $label)
                    <option value="{{ $key }}" @selected((string) $val('jenis') === (string) $key)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            @error('jenis')
                <div class="text-danger mt-1" style="font-style: italic; font-size: 0.75rem;">
                    {{ strtolower($message) }}
                </div>
            @enderror
        </div>
    </div>

    <div class="col-md-12">
        <div class="position-relative form-group">
            <label for="nama">Nama Kategori <span class="text-danger">*</span></label>
            <input name="nama" id="nama" placeholder="Masukkan Nama Kategori" type="text"
                maxlength="150"
                class="form-control @error('nama') border-red-500 @enderror"
                value="{{ $val('nama') }}">
            @error('nama')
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

