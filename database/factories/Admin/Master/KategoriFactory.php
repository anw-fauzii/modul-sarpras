<?php

namespace Database\Factories\Admin\Master;

use App\Models\Admin\Master\Kategori;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kategori>
 */
class KategoriFactory extends Factory
{
    protected $model = Kategori::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode' => strtoupper(fake()->unique()->bothify('KTG-###')),
            'nama' => 'Kategori '.fake()->words(2, true),
            'jenis' => fake()->randomElement(array_keys(Kategori::jenisOptions())),
        ];
    }
}

