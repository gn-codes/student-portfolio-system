<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
        ];
    }

    // role and is_active are guarded, but factories may set them.
    public function admin(): static
    {
        return $this->state(['role' => User::ROLE_ADMIN]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
