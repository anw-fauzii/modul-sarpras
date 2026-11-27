<?php

namespace App\Http\Requests\Admin\Master;

use App\Http\Requests\Admin\Master\Concerns\HasDataBarangValidation;
use Illuminate\Foundation\Http\FormRequest;

class StoreDataBarangRequest extends FormRequest
{
    use HasDataBarangValidation;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return $this->dataBarangRules();
    }
}

