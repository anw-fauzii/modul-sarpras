<?php

namespace App\Http\Requests\Admin\Master;

use App\Http\Requests\Admin\Master\Concerns\HasKategoriValidation;
use Illuminate\Foundation\Http\FormRequest;

class StoreKategoriRequest extends FormRequest
{
    use HasKategoriValidation;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return $this->kategoriRules();
    }
}

