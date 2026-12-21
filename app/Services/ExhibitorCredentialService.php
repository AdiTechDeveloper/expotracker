<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Exhibitor;
use App\Models\User;
use App\Support\PasswordGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Creates or resets the login of an exhibitor. The plain password is returned once and never stored. */
class ExhibitorCredentialService
{
    /** @return array{user: User, password: string, created: bool} */
    public function generate(Exhibitor $exhibitor, ?string $username = null, ?string $email = null): array
    {
        return DB::transaction(function () use ($exhibitor, $username, $email) {
            $password = PasswordGenerator::make();
            $user = $exhibitor->users()->first();
            $created = $user === null;

            $user ??= new User([
                'role' => UserRole::Exhibitor,
                'exhibitor_id' => $exhibitor->id,
                'name' => $exhibitor->contact_person,
                'mobile' => $exhibitor->mobile,
            ]);

            $user->forceFill([
                'username' => $username ?: ($user->username ?: $this->suggestUsername($exhibitor)),
                'email' => $email ?: ($user->email ?: null),
                'password' => $password,
                'is_active' => true,
                'must_change_password' => true,
            ])->save();

            // A reset must not leave 2FA from a previous owner of the account.
            if (! $created) {
                $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
            }

            activity()->log($created ? 'exhibitor.credentials_generated' : 'exhibitor.password_reset', $exhibitor, ['username' => $user->username]);

            return ['user' => $user, 'password' => $password, 'created' => $created];
        });
    }

    public function suggestUsername(Exhibitor $exhibitor): string
    {
        $base = Str::of($exhibitor->company_name)
            ->lower()->ascii()
            ->replaceMatches('/\b(pvt|private|ltd|limited|llp|the|and|co|inc)\b/', '')
            ->replaceMatches('/[^a-z0-9]+/', '')
            ->limit(12, '')
            ->toString() ?: 'exhibitor';

        do {
            $candidate = $base.random_int(100, 999);
        } while (User::query()->where('username', $candidate)->exists());

        return $candidate;
    }
}
