<?php

namespace App\Http\Requests\Admin\Inventaris;

use App\Http\Requests\Admin\Inventaris\Concerns\HasAsetValidation;
use App\Models\Admin\Inventaris\Aset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAsetRequest extends FormRequest
{
    use HasAsetValidation;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $aset = $this->route('aset');
        $ignoreId = $aset instanceof Aset ? (int) $aset->getKey() : null;

        $uniqueKode = Rule::unique('sarpras_aset', 'kode_inventaris');

        if ($ignoreId !== null) {
            $uniqueKode->ignore($ignoreId);
        }

        return array_merge($this->baseAsetRules(), [
            'kode_inventaris' => [
                'required',
                'string',
                'max:60',
                'regex:/^[A-Za-z0-9._-]+$/',
                $uniqueKode,
            ],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);
    }
}
