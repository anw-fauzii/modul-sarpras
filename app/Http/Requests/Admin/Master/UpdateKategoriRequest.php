<?php

namespace App\Http\Requests\Admin\Master;

use App\Http\Requests\Admin\Master\Concerns\HasKategoriValidation;
use App\Models\Admin\Master\Kategori;
use Illuminate\Foundation\Http\FormRequest;

class UpdateKategoriRequest extends FormRequest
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
        $kategori = $this->route('kategori');
        $ignoreId = $kategori instanceof Kategori ? (int) $kategori->getKey() : null;

        return $this->kategoriRules($ignoreId);
    }
}

