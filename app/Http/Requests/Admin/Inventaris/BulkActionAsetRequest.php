<?php

namespace App\Http\Requests\Admin\Inventaris;

use App\Models\Admin\Inventaris\Aset;
use App\Support\SqidCodec;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BulkActionAsetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $catatan = $this->input('catatan');

        $payload = [
            'catatan' => is_string($catatan) && trim($catatan) !== '' ? trim($catatan) : null,
        ];

        if ($this->has('aset_ids') && is_array($this->input('aset_ids'))) {
            $payload['aset_ids'] = array_map(
                static fn (mixed $value): int => SqidCodec::decode($value) ?? 0,
                $this->input('aset_ids')
            );
        }

        if (filled($this->input('ruangan_id'))) {
            $payload['ruangan_id'] = SqidCodec::decode($this->input('ruangan_id')) ?? 0;
        }

        $this->merge($payload);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'aset_ids' => ['required', 'array', 'min:1', 'max:500'],
            'aset_ids.*' => [
                'required',
                'integer',
                Rule::exists('sarpras_aset', 'id')->whereNull('deleted_at'),
            ],
            'ruangan_id' => [
                'nullable',
                'integer',
                Rule::exists('sarpras_master_ruangan', 'id')->whereNull('deleted_at'),
            ],
            'kondisi' => [
                'nullable',
                'string',
                Rule::in(array_keys(Aset::kondisiOptions())),
            ],
            'status' => [
                'nullable',
                'string',
                Rule::in(array_keys(Aset::statusOptions())),
            ],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $hasTargetField = filled($this->input('ruangan_id'))
                || filled($this->input('kondisi'))
                || filled($this->input('status'));

            if (! $hasTargetField) {
                $validator->errors()->add(
                    'ruangan_id',
                    'Pilih minimal satu perubahan (ruangan tujuan, kondisi, atau status) untuk aksi massal.'
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'aset_ids.required' => 'Pilih minimal satu unit aset untuk diproses.',
            'aset_ids.array' => 'Daftar unit aset tidak valid.',
            'aset_ids.min' => 'Pilih minimal satu unit aset untuk diproses.',
            'aset_ids.max' => 'Maksimal 500 unit aset per aksi massal.',
            'aset_ids.*.exists' => 'Sebagian unit aset yang dipilih sudah tidak tersedia.',
            'ruangan_id.exists' => 'Ruangan tujuan yang dipilih tidak ditemukan.',
            'kondisi.in' => 'Kondisi tujuan tidak valid.',
            'status.in' => 'Status tujuan tidak valid.',
            'catatan.max' => 'Catatan aksi massal maksimal 500 karakter.',
        ];
    }
}
