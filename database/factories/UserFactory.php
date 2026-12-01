<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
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
        $code = 'S26'.fake()->unique()->numerify('###');

        return [
            'user_code' => $code,
            'name' => fake()->name(),
            'email' => strtolower($code).'@edu.my',
            'password_hash' => static::$password ??= Hash::driver('argon2id')->make('Campus@2026!'),
            'activation_code_hash' => null,
            'status' => 'active',
            'role' => 'student',
            'programme' => 'BIT',
            'id_number_encrypted' => null,
            'phone_encrypted' => null,
            'is_banned' => false,
            'failed_attempts' => 0,
            'locked_until' => null,
        ];
    }

    /**
     * Indicate that the user is pending account activation.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
            'password_hash' => null,
            'activation_code_hash' => hash('sha256', 'ACT-'.fake()->numerify('#####')),
        ]);
    }
}
