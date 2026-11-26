<?php

namespace App\Http\Requests\Admin\Master;

use App\Http\Requests\Admin\Master\Concerns\HasGedungValidation;
use App\Models\Admin\Master\Gedung;
use Illuminate\Foundation\Http\FormRequest;

class UpdateGedungRequest extends FormRequest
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
        $gedung = $this->route('gedung');
        $ignoreId = $gedung instanceof Gedung ? (int) $gedung->getKey() : null;

        return $this->gedungRules($ignoreId);
    }
}
