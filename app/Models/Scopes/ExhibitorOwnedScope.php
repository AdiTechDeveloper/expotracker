<?php

namespace App\Models\Scopes;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Data isolation: when an exhibitor user is logged in, every query (including
 * route model binding) only sees rows of their own exhibitor. Another exhibitor's
 * ID therefore resolves to a 404. Admins, queue jobs and console are unaffected.
 */
class ExhibitorOwnedScope implements Scope
{
    public function __construct(private string $column = 'exhibitor_id') {}

    public function apply(Builder $builder, Model $model): void
    {
        $user = Auth::user();

        if ($user instanceof User && $user->isExhibitor()) {
            $builder->where($model->qualifyColumn($this->column), $user->exhibitor_id ?? 0);
        }
    }
}
