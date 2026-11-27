<?php

namespace App\Http\Requests\Admin\Master;

use App\Http\Requests\Admin\Master\Concerns\HasDataBarangValidation;
use App\Models\Admin\Master\DataBarang;
use Illuminate\Foundation\Http\FormRequest;

class UpdateDataBarangRequest extends FormRequest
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
        $dataBarang = $this->route('data_barang');
        $ignoreId = $dataBarang instanceof DataBarang ? (int) $dataBarang->getKey() : null;

        return $this->dataBarangRules($ignoreId);
    }
}

