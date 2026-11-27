<?php

namespace App\Http\Requests\Admin\Inventaris;

use App\Http\Requests\Admin\Inventaris\Concerns\HasAsetValidation;
use Illuminate\Foundation\Http\FormRequest;

class StoreAsetRequest extends FormRequest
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
        return array_merge($this->baseAsetRules(), [
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'jumlah_unit' => ['required', 'integer', 'min:1', 'max:500'],
        ]);
    }
}

