<?php

namespace App\Http\Requests\Admin\Master\Concerns;

use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

trait HasRuanganValidation
{
    protected function prepareForValidation(): void
    {
        $kode = $this->input('kode_ruangan');
        $nama = $this->input('nama_ruangan');
        $kapasitas = $this->input('kapasitas');
        $keterangan = $this->input('keterangan');

        $this->merge([
            'kode_ruangan' => is_string($kode) ? Str::upper(trim($kode)) : $kode,
            'nama_ruangan' => is_string($nama) ? trim($nama) : $nama,
            'kapasitas' => $kapasitas === '' ? null : $kapasitas,
            'keterangan' => is_string($keterangan) && trim($keterangan) !== '' ? trim($keterangan) : null,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function ruanganRules(?int $ignoreId = null): array
    {
        $uniqueKode = Rule::unique('sarpras_master_ruangan', 'kode_ruangan')
            ->whereNull('deleted_at');

        if ($ignoreId !== null) {
            $uniqueKode->ignore($ignoreId);
        }

        return [
            'gedung_id' => [
                'required',
                'integer',
                Rule::exists('sarpras_master_gedung', 'id')->whereNull('deleted_at'),
            ],
            'kode_ruangan' => [
                'required',
                'string',
                'max:30',
                'regex:/^[A-Za-z0-9._-]+$/',
                $uniqueKode,
            ],
            'nama_ruangan' => ['required', 'string', 'max:150'],
            'lantai' => ['required', 'integer', 'min:1', 'max:200'],
            'kapasitas' => ['nullable', 'integer', 'min:1', 'max:10000'],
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
            'gedung_id.required' => 'Gedung wajib dipilih.',
            'gedung_id.integer' => 'Gedung tidak valid.',
            'gedung_id.exists' => 'Gedung yang dipilih tidak ditemukan atau tidak aktif.',
            'kode_ruangan.required' => 'Kode ruangan wajib diisi.',
            'kode_ruangan.max' => 'Kode ruangan maksimal 30 karakter.',
            'kode_ruangan.regex' => 'Kode ruangan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'kode_ruangan.unique' => 'Kode ruangan sudah digunakan oleh data ruangan aktif lain.',
            'nama_ruangan.required' => 'Nama ruangan wajib diisi.',
            'nama_ruangan.max' => 'Nama ruangan maksimal 150 karakter.',
            'lantai.required' => 'Lantai wajib diisi.',
            'lantai.integer' => 'Lantai harus berupa angka bulat.',
            'lantai.min' => 'Lantai minimal lantai 1.',
            'lantai.max' => 'Lantai maksimal 200.',
            'kapasitas.integer' => 'Kapasitas harus berupa angka bulat.',
            'kapasitas.min' => 'Kapasitas minimal 1 orang.',
            'kapasitas.max' => 'Kapasitas maksimal 10000 orang.',
            'keterangan.max' => 'Keterangan maksimal 1000 karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'gedung_id' => 'gedung',
            'kode_ruangan' => 'kode ruangan',
            'nama_ruangan' => 'nama ruangan',
            'lantai' => 'lantai',
            'kapasitas' => 'kapasitas',
            'keterangan' => 'keterangan',
            'is_active' => 'status aktif',
        ];
    }
}

