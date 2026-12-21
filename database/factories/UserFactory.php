<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Exhibitor;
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

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => Str::lower(fake()->unique()->userName()).fake()->numberBetween(10, 99),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('Password@123'),
            'role' => UserRole::SuperAdmin,
            'is_active' => true,
            'must_change_password' => false,
            'remember_token' => Str::random(10),
            // Super admins must have 2FA; give factory admins a confirmed secret by default.
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_recovery_codes' => encrypt(json_encode(['code-one-aaaa', 'code-two-bbbb'])),
            'two_factor_confirmed_at' => now(),
        ];
    }

    public function withoutTwoFactor(): static
    {
        return $this->state(fn () => [
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ]);
    }

    public function exhibitor(?Exhibitor $exhibitor = null): static
    {
        return $this->withoutTwoFactor()->state(fn () => [
            'role' => UserRole::Exhibitor,
            'exhibitor_id' => $exhibitor?->id ?? Exhibitor::factory(),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }
}
