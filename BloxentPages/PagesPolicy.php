<?php

namespace Paymenter\Extensions\Others\BloxentPages;

use App\Models\User;
use App\Policies\BasePolicy;
use Illuminate\Database\Eloquent\Model;

class PagesPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('admin.bxpages.view');
    }

    public function view(User $user, Model $one): bool
    {
        return $user->hasPermission('admin.bxpages.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('admin.bxpages.update');
    }

    public function update(User $user, Model $one): bool
    {
        return $user->hasPermission('admin.bxpages.update');
    }

    public function delete(User $user, Model $one): bool
    {
        return $user->hasPermission('admin.bxpages.update');
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasPermission('admin.bxpages.update');
    }
}
