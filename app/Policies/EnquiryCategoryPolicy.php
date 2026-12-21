<?php

namespace App\Policies;

use App\Models\EnquiryCategory;
use App\Models\User;

class EnquiryCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, EnquiryCategory $category): bool
    {
        return $user->isSuperAdmin();
    }

    public function delete(User $user, EnquiryCategory $category): bool
    {
        return $user->isSuperAdmin();
    }
}
