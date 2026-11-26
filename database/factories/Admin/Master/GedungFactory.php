<?php

namespace Database\Factories\Admin\Master;

use App\Models\Admin\Master\Gedung;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Gedung>
 */
class GedungFactory extends Factory
{
    protected $model = Gedung::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode_gedung' => strtoupper(fake()->unique()->bothify('GD-###')),
            'nama_gedung' => 'Gedung '.fake()->words(2, true),
            'lokasi' => fake()->randomElement(['Kampus Utama', 'Kompleks Barat', 'Kompleks Timur']),
            'jumlah_lantai' => fake()->numberBetween(1, 5),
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

