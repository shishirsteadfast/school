<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $prefix = fake()->randomElement(['017', '018', '019', '016', '015', '013']);
        $phone = $prefix.fake()->unique()->numerify('########');

        return [
            'name' => fake()->name(),
            'name_bn' => null,
            'phone' => $phone,
            'email' => fake()->optional(0.6)->unique()?->safeEmail(),
            'login_id' => null,
            'email_verified_at' => null,
            'password' => static::$password ??= Hash::make('Password123'),
            'is_active' => true,
            'must_change_password' => false,
            'remember_token' => Str::random(10),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
