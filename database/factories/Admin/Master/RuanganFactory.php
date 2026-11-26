<?php

namespace Database\Factories\Admin\Master;

use App\Models\Admin\Master\Gedung;
use App\Models\Admin\Master\Ruangan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ruangan>
 */
class RuanganFactory extends Factory
{
    protected $model = Ruangan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'gedung_id' => Gedung::factory(),
            'kode_ruangan' => strtoupper(fake()->unique()->bothify('RG-###')),
            'nama_ruangan' => 'Ruang '.fake()->words(2, true),
            'lantai' => fake()->numberBetween(1, 3),
            'kapasitas' => fake()->numberBetween(15, 45),
            'keterangan' => fake()->optional()->sentence(),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }
}

