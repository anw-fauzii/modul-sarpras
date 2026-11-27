<?php

namespace App\Http\Requests\Admin\Inventaris\Concerns;

use App\Models\Admin\Inventaris\Aset;
use App\Models\Admin\Master\DataBarang;
use App\Models\Admin\Master\Kategori;
use App\Support\SqidCodec;
use Closure;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

trait HasAsetValidation
{
    protected function prepareForValidation(): void
    {
        $kode = $this->input('kode_inventaris');
        $keterangan = $this->input('keterangan');
        $catatan = $this->input('catatan');

        $payload = [
            'keterangan' => is_string($keterangan) && trim($keterangan) !== '' ? trim($keterangan) : null,
            'catatan' => is_string($catatan) && trim($catatan) !== '' ? trim($catatan) : null,
        ];

        if (filled($this->input('data_barang_id'))) {
            $payload['data_barang_id'] = SqidCodec::decode($this->input('data_barang_id')) ?? 0;
        }

        if (filled($this->input('ruangan_id'))) {
            $payload['ruangan_id'] = SqidCodec::decode($this->input('ruangan_id')) ?? 0;
        }

        if ($this->has('kode_inventaris')) {
            $payload['kode_inventaris'] = is_string($kode) ? Str::upper(trim($kode)) : $kode;
        }

        if (! $this->filled('tahun') && $this->isMethod('POST')) {
            $payload['tahun'] = (int) now()->year;
        }

        if (! $this->filled('jumlah_unit') && $this->isMethod('POST')) {
            $payload['jumlah_unit'] = 1;
        }

        $this->merge($payload);
    }

    /**
     * Aturan validasi bersama untuk data inti unit aset.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function baseAsetRules(): array
    {
        return [
            'data_barang_id' => [
                'required',
                'integer',
                Rule::exists('sarpras_master_data_barang', 'id')->whereNull('deleted_at'),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_numeric($value)) {
                        return;
                    }

                    $isAsetTetap = DataBarang::query()
                        ->whereKey((int) $value)
                        ->whereHas('kategori', function ($query): void {
                            $query->where('jenis', Kategori::JENIS_ASET_TETAP)
                                ->whereNull('deleted_at');
                        })
                        ->exists();

                    if (! $isAsetTetap) {
                        $fail('Barang yang dipilih harus berasal dari kategori Aset Tetap.');
                    }
                },
            ],
            'ruangan_id' => [
                'required',
                'integer',
                Rule::exists('sarpras_master_ruangan', 'id')->whereNull('deleted_at'),
            ],
            'kondisi' => [
                'required',
                'string',
                Rule::in(array_keys(Aset::kondisiOptions())),
            ],
            'status' => [
                'required',
                'string',
                Rule::in(array_keys(Aset::statusOptions())),
            ],
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'data_barang_id.required' => 'Data barang wajib dipilih.',
            'data_barang_id.integer' => 'Data barang tidak valid.',
            'data_barang_id.exists' => 'Data barang yang dipilih tidak ditemukan.',
            'ruangan_id.required' => 'Ruangan wajib dipilih.',
            'ruangan_id.integer' => 'Ruangan tidak valid.',
            'ruangan_id.exists' => 'Ruangan yang dipilih tidak ditemukan.',
            'kode_inventaris.required' => 'Kode inventaris wajib diisi.',
            'kode_inventaris.max' => 'Kode inventaris maksimal 60 karakter.',
            'kode_inventaris.regex' => 'Kode inventaris hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'kode_inventaris.unique' => 'Kode inventaris sudah terdaftar pada unit aset lain.',
            'tahun.required' => 'Tahun inventaris wajib diisi.',
            'tahun.integer' => 'Tahun inventaris harus berupa angka.',
            'tahun.min' => 'Tahun inventaris minimal 2000.',
            'tahun.max' => 'Tahun inventaris maksimal 2100.',
            'jumlah_unit.required' => 'Jumlah unit wajib diisi.',
            'jumlah_unit.integer' => 'Jumlah unit harus berupa angka.',
            'jumlah_unit.min' => 'Jumlah unit minimal 1 unit.',
            'jumlah_unit.max' => 'Jumlah unit maksimal 500 unit per input.',
            'kondisi.required' => 'Kondisi aset wajib dipilih.',
            'kondisi.in' => 'Kondisi aset tidak valid.',
            'status.required' => 'Status aset wajib dipilih.',
            'status.in' => 'Status aset tidak valid.',
            'keterangan.max' => 'Keterangan maksimal 2000 karakter.',
            'catatan.max' => 'Catatan perubahan maksimal 500 karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'data_barang_id' => 'data barang',
            'ruangan_id' => 'ruangan',
            'kode_inventaris' => 'kode inventaris',
            'tahun' => 'tahun inventaris',
            'jumlah_unit' => 'jumlah unit',
            'kondisi' => 'kondisi',
            'status' => 'status',
            'keterangan' => 'keterangan',
            'catatan' => 'catatan perubahan',
        ];
    }
}
