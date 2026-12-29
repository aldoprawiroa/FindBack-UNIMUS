<?php

namespace Database\Factories;

use App\Models\SecurityPost;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'role' => User::ROLE_ADMIN,
        ]);
    }

    public function security(?SecurityPost $securityPost = null): static
    {
        return $this->state(fn () => [
            'role' => User::ROLE_SECURITY,
            'security_post_id' => $securityPost?->id,
        ]);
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
            'role' => User::ROLE_DOSEN,
        ]);
    }

    public function withCampusProfile(
        ?string $identityNumber = null,
        ?string $studyProgram = 'S1 Informatika',
        ?string $phone = '081234567890'
    ): static {
        return $this->state(fn () => [
            'identity_number' => $identityNumber ?? 'C2C'.fake()->unique()->numerify('######'),
            'study_program' => $studyProgram,
            'phone' => $phone,
        ]);
    }
}
