<?php

namespace Database\Factories;

use App\GuardEnum;
use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'guard_name' => GuardEnum::Admin->value,
        ];
    }

    /**
     * Indicate that the role is locked: it passes every permission check and can't be changed or deleted.
     */
    public function locked(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_locked' => true,
        ]);
    }

    /**
     * Indicate that the role belongs to the app users' guard.
     */
    public function user(): static
    {
        return $this->state(fn (array $attributes) => [
            'guard_name' => GuardEnum::User->value,
        ]);
    }
}
