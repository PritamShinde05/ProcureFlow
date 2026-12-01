<?php

namespace App\Models\Scopes;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class OrganizationScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (Auth::guard('web')->hasUser()) {
            $user = Auth::guard('web')->user();

            if ($user instanceof User && $user->organization_id !== null) {
                $builder->where($model->qualifyColumn('organization_id'), $user->organization_id);
            }
        }
    }
}
