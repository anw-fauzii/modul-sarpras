<?php

namespace App\Http\Requests\Admin\Master\Concerns;

use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

trait HasGedungValidation
{
    protected function prepareForValidation(): void
    {
        $kode = $this->input('kode_gedung');
        $nama = $this->input('nama_gedung');
        $lokasi = $this->input('lokasi');
        $keterangan = $this->input('keterangan');

        $this->merge([
            'kode_gedung' => is_string($kode) ? Str::upper(trim($kode)) : $kode,
            'nama_gedung' => is_string($nama) ? trim($nama) : $nama,
            'lokasi' => is_string($lokasi) && trim($lokasi) !== '' ? trim($lokasi) : null,
            'keterangan' => is_string($keterangan) && trim($keterangan) !== '' ? trim($keterangan) : null,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function gedungRules(?int $ignoreId = null): array
    {
        $uniqueKode = Rule::unique('sarpras_master_gedung', 'kode_gedung')
            ->whereNull('deleted_at');

        if ($ignoreId !== null) {
            $uniqueKode->ignore($ignoreId);
        }

        return [
            'kode_gedung' => [
                'required',
                'string',
                'max:30',
                'regex:/^[A-Za-z0-9._-]+$/',
                $uniqueKode,
            ],
            'nama_gedung' => ['required', 'string', 'max:150'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'jumlah_lantai' => ['required', 'integer', 'min:1', 'max:200'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode_gedung.required' => 'Kode gedung wajib diisi.',
            'kode_gedung.max' => 'Kode gedung maksimal 30 karakter.',
            'kode_gedung.regex' => 'Kode gedung hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'kode_gedung.unique' => 'Kode gedung sudah digunakan oleh data gedung aktif lain.',
            'nama_gedung.required' => 'Nama gedung wajib diisi.',
            'nama_gedung.max' => 'Nama gedung maksimal 150 karakter.',
            'lokasi.max' => 'Lokasi gedung maksimal 255 karakter.',
            'jumlah_lantai.required' => 'Jumlah lantai wajib diisi.',
            'jumlah_lantai.integer' => 'Jumlah lantai harus berupa angka bulat.',
            'jumlah_lantai.min' => 'Jumlah lantai minimal 1 lantai.',
            'jumlah_lantai.max' => 'Jumlah lantai maksimal 200 lantai.',
            'keterangan.max' => 'Keterangan maksimal 1000 karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kode_gedung' => 'kode gedung',
            'nama_gedung' => 'nama gedung',
            'lokasi' => 'lokasi',
            'jumlah_lantai' => 'jumlah lantai',
            'keterangan' => 'keterangan',
            'is_active' => 'status aktif',
        ];
    }
}

