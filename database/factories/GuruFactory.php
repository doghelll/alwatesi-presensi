<?php

namespace Database\Factories;

use App\Models\Guru;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Guru>
 */
class GuruFactory extends Factory
{
    protected $model = Guru::class;

    public function definition(): array
    {
        return [
            'nama' => fake('id_ID')->name(),
            'username' => fake()->unique()->userName(),
            'nuptk' => fake()->unique()->numerify('################'),
            'password' => 'password',
            'peran' => 'guru',
            'status' => 'aktif',
            'harus_ganti_password' => false,
            'remember_token' => Str::random(10),
        ];
    }

    public function guru(): static
    {
        return $this->state(fn (array $attributes) => [
            'peran' => 'guru',
        ]);
    }

    public function piket(): static
    {
        return $this->state(fn (array $attributes) => [
            'peran' => 'guru_piket',
        ]);
    }

    public function nonaktif(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'nonaktif',
        ]);
    }

    public function harusGantiPassword(): static
    {
        return $this->state(fn (array $attributes) => [
            'harus_ganti_password' => true,
        ]);
    }
}
