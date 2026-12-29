<?php

namespace Database\Factories;

use App\Models\CampusMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CampusMember>
 */
class CampusMemberFactory extends Factory
{
    protected $model = CampusMember::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $sequence = fake()->unique()->numerify('########');

        return [
            'identity_number' => 'C2C'.$sequence,
            'name' => fake()->name(),
            'email' => "civitas.{$sequence}@unimus.ac.id",
            'study_program' => fake()->randomElement([
                'S1 Informatika',
                'S1 Sistem Informasi',
                'S1 Keperawatan',
                'S1 Kedokteran',
                'S1 Manajemen',
            ]),
            'phone' => '08'.fake()->numerify('##########'),
            'role' => User::ROLE_MAHASISWA,
            'is_active' => true,
        ];
    }

    public function mahasiswa(): static
    {
        return $this->state(fn () => [
            'role' => User::ROLE_MAHASISWA,
        ]);
    }

    public function dosen(): static
    {
        return $this->state(fn () => [
            'identity_number' => '06'.fake()->unique()->numerify('########'),
            'role' => User::ROLE_DOSEN,
        ]);
    }

    public function security(): static
    {
        return $this->state(fn () => [
            'identity_number' => 'SEC'.fake()->unique()->numerify('#####'),
            'study_program' => 'Unit Keamanan Kampus',
            'role' => User::ROLE_SECURITY,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'identity_number' => 'ADM'.fake()->unique()->numerify('#####'),
            'study_program' => 'Biro Administrasi Umum',
            'role' => User::ROLE_ADMIN,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => [
            'is_active' => false,
        ]);
    }
}
