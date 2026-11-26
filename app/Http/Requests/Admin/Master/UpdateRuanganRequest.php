<?php

namespace App\Http\Requests\Admin\Master;

use App\Http\Requests\Admin\Master\Concerns\HasRuanganValidation;
use App\Models\Admin\Master\Ruangan;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRuanganRequest extends FormRequest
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
        $ruangan = $this->route('ruangan');
        $ignoreId = $ruangan instanceof Ruangan ? (int) $ruangan->getKey() : null;

        return $this->ruanganRules($ignoreId);
    }
}

