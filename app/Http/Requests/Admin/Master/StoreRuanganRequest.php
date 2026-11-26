<?php

namespace App\Http\Requests\Admin\Master;

use App\Http\Requests\Admin\Master\Concerns\HasRuanganValidation;
use Illuminate\Foundation\Http\FormRequest;

class StoreRuanganRequest extends FormRequest
{
    use HasRuanganValidation;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return $this->ruanganRules();
    }
}

