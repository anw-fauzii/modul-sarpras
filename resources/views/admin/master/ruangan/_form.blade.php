@php
    $isEdit = isset($ruangan);
    $val = fn (string $field, mixed $default = null): mixed => old($field, $isEdit ? $ruangan->{$field} : $default);
    $statusChecked = old('is_active', $isEdit ? $ruangan->is_active : true);
@endphp

<div class="row">
    <div class="col-md-12">
        <div class="position-relative form-group">
            <label for="gedung_id">Gedung <span class="text-danger">*</span></label>
            <select name="gedung_id" id="gedung_id"
                data-placeholder="-- Pilih Gedung --"
                data-allow-clear="true"
                class="form-control select2 @error('gedung_id') border-red-500 @enderror">
                <option value="">-- Pilih Gedung --</option>
                @foreach ($gedungOptions as $item)
                    <option value="{{ $item->id }}" @selected((string) $val('gedung_id') === (string) $item->id)>
                        {{ $item->kode_gedung }} - {{ $item->nama_gedung }}
                    </option>
                @endforeach
            </select>
            @error('gedung_id')
                <div class="text-danger mt-1" style="font-style: italic; font-size: 0.75rem;">
                    {{ strtolower($message) }}
                </div>
            @enderror
        </div>
    </div>

    <div class="col-md-6">
        <div class="position-relative form-group">
            <label for="kode_ruangan">Kode Ruangan <span class="text-danger">*</span></label>
            <input name="kode_ruangan" id="kode_ruangan" placeholder="Masukkan Kode Ruangan (Contoh: RG-101)" type="text"
                maxlength="30"
                class="form-control text-uppercase @error('kode_ruangan') border-red-500 @enderror"
                value="{{ $val('kode_ruangan') }}">
            @error('kode_ruangan')
                <div class="text-danger mt-1" style="font-style: italic; font-size: 0.75rem;">
                    {{ strtolower($message) }}
                </div>
            @enderror
        </div>
    </div>

    <div class="col-md-6">
        <div class="position-relative form-group">
            <label for="nama_ruangan">Nama Ruangan <span class="text-danger">*</span></label>
            <input name="nama_ruangan" id="nama_ruangan" placeholder="Masukkan Nama Ruangan" type="text"
                maxlength="150"
                class="form-control @error('nama_ruangan') border-red-500 @enderror"
                value="{{ $val('nama_ruangan') }}">
            @error('nama_ruangan')
                <div class="text-danger mt-1" style="font-style: italic; font-size: 0.75rem;">
                    {{ strtolower($message) }}
                </div>
            @enderror
        </div>
    </div>

    <div class="col-md-6">
        <div class="position-relative form-group">
            <label for="lantai">Lantai <span class="text-danger">*</span></label>
            <input name="lantai" id="lantai" placeholder="Masukkan Nomor Lantai" type="number"
                min="1" max="200"
                class="form-control @error('lantai') border-red-500 @enderror"
                value="{{ $val('lantai', 1) }}">
            @error('lantai')
                <div class="text-danger mt-1" style="font-style: italic; font-size: 0.75rem;">
                    {{ strtolower($message) }}
                </div>
            @enderror
        </div>
    </div>

    <div class="col-md-6">
        <div class="position-relative form-group">
            <label for="kapasitas">Kapasitas (Orang)</label>
            <input name="kapasitas" id="kapasitas" placeholder="Masukkan Kapasitas (Opsional)" type="number"
                min="1" max="10000"
                class="form-control @error('kapasitas') border-red-500 @enderror"
                value="{{ $val('kapasitas') }}">
            @error('kapasitas')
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

