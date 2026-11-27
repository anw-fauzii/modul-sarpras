<?php

namespace Database\Factories\Admin\Master;

use App\Models\Admin\Master\DataBarang;
use App\Models\Admin\Master\Kategori;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DataBarang>
 */
class DataBarangFactory extends Factory
{
    protected $model = DataBarang::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kategori_id' => Kategori::factory(),
            'kode_barang' => strtoupper(fake()->unique()->bothify('BRG-###')),
            'nama_barang' => ucfirst(fake()->words(2, true)),
            'satuan' => fake()->randomElement(['Unit', 'Buah', 'Set', 'Pack']),
            'spesifikasi_umum' => fake()->optional()->sentence(),
        ];
    }
}

