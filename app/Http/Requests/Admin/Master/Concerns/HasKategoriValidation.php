<?php

namespace App\Http\Requests\Admin\Master\Concerns;

use App\Models\Admin\Master\Kategori;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

trait HasKategoriValidation
{
    protected function prepareForValidation(): void
    {
        $kode = $this->input('kode');
        $nama = $this->input('nama');
        $jenis = $this->input('jenis');

        $this->merge([
            'kode' => is_string($kode) ? Str::upper(trim($kode)) : $kode,
            'nama' => is_string($nama) ? trim($nama) : $nama,
            'jenis' => is_string($jenis) ? trim($jenis) : $jenis,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function kategoriRules(?int $ignoreId = null): array
    {
        $uniqueKode = Rule::unique('sarpras_master_kategori', 'kode')
            ->whereNull('deleted_at');

        if ($ignoreId !== null) {
            $uniqueKode->ignore($ignoreId);
        }

        return [
            'kode' => [
                'required',
                'string',
                'max:30',
                'regex:/^[A-Za-z0-9._-]+$/',
                $uniqueKode,
            ],
            'nama' => ['required', 'string', 'max:150'],
            'jenis' => ['required', 'string', Rule::in(array_keys(Kategori::jenisOptions()))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode.required' => 'Kode kategori wajib diisi.',
            'kode.max' => 'Kode kategori maksimal 30 karakter.',
            'kode.regex' => 'Kode kategori hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'kode.unique' => 'Kode kategori sudah digunakan oleh data kategori aktif lain.',
            'nama.required' => 'Nama kategori wajib diisi.',
            'nama.max' => 'Nama kategori maksimal 150 karakter.',
            'jenis.required' => 'Jenis kategori wajib dipilih.',
            'jenis.in' => 'Jenis kategori harus Aset Tetap atau Habis Pakai.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kode' => 'kode kategori',
            'nama' => 'nama kategori',
            'jenis' => 'jenis kategori',
        ];
    }
}

