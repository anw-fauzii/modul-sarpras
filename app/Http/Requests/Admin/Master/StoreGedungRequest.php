<?php

namespace App\Http\Requests\Admin\Master;

use App\Http\Requests\Admin\Master\Concerns\HasGedungValidation;
use Illuminate\Foundation\Http\FormRequest;

class StoreGedungRequest extends FormRequest
{
    use HasGedungValidation;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return $this->gedungRules();
    }
}
