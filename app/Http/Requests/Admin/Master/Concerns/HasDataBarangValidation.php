<?php

namespace App\Http\Requests\Admin\Master\Concerns;

use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

trait HasDataBarangValidation
{
    protected function prepareForValidation(): void
    {
        $kode = $this->input('kode_barang');
        $nama = $this->input('nama_barang');
        $satuan = $this->input('satuan');
        $spesifikasi = $this->input('spesifikasi_umum');

        $this->merge([
            'kode_barang' => is_string($kode) ? Str::upper(trim($kode)) : $kode,
            'nama_barang' => is_string($nama) ? trim($nama) : $nama,
            'satuan' => is_string($satuan) ? trim($satuan) : $satuan,
            'spesifikasi_umum' => is_string($spesifikasi) && trim($spesifikasi) !== '' ? trim($spesifikasi) : null,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function dataBarangRules(?int $ignoreId = null): array
    {
        $uniqueKode = Rule::unique('sarpras_master_data_barang', 'kode_barang')
            ->whereNull('deleted_at');

        if ($ignoreId !== null) {
            $uniqueKode->ignore($ignoreId);
        }

        return [
            'kategori_id' => [
                'required',
                'integer',
                Rule::exists('sarpras_master_kategori', 'id')->whereNull('deleted_at'),
            ],
            'kode_barang' => [
                'required',
                'string',
                'max:30',
                'regex:/^[A-Za-z0-9._-]+$/',
                $uniqueKode,
            ],
            'nama_barang' => ['required', 'string', 'max:150'],
            'satuan' => ['required', 'string', 'max:50'],
            'spesifikasi_umum' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kategori_id.required' => 'Kategori wajib dipilih.',
            'kategori_id.integer' => 'Kategori tidak valid.',
            'kategori_id.exists' => 'Kategori yang dipilih tidak ditemukan.',
            'kode_barang.required' => 'Kode barang wajib diisi.',
            'kode_barang.max' => 'Kode barang maksimal 30 karakter.',
            'kode_barang.regex' => 'Kode barang hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'kode_barang.unique' => 'Kode barang sudah digunakan oleh data barang aktif lain.',
            'nama_barang.required' => 'Nama barang wajib diisi.',
            'nama_barang.max' => 'Nama barang maksimal 150 karakter.',
            'satuan.required' => 'Satuan wajib diisi.',
            'satuan.max' => 'Satuan maksimal 50 karakter.',
            'spesifikasi_umum.max' => 'Spesifikasi umum maksimal 2000 karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kategori_id' => 'kategori',
            'kode_barang' => 'kode barang',
            'nama_barang' => 'nama barang',
            'satuan' => 'satuan',
            'spesifikasi_umum' => 'spesifikasi umum',
        ];
    }
}

