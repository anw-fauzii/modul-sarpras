<?php

namespace Database\Factories\Admin\Inventaris;

use App\Models\Admin\Inventaris\Aset;
use App\Models\Admin\Master\DataBarang;
use App\Models\Admin\Master\Ruangan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Aset>
 */
class AsetFactory extends Factory
{
    protected $model = Aset::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'data_barang_id' => DataBarang::factory(),
            'ruangan_id' => Ruangan::factory(),
            'kode_inventaris' => Aset::formatKodeInventaris(
                strtoupper(fake()->bothify('BRG-###')),
                (int) now()->year,
                fake()->unique()->numberBetween(1, 9999)
            ),
            'kondisi' => fake()->randomElement(array_keys(Aset::kondisiOptions())),
            'status' => fake()->randomElement(array_keys(Aset::statusOptions())),
            'keterangan' => fake()->optional()->sentence(),
        ];
    }
}

