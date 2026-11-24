<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->activo && $actor->esAdmin();
    }

    public function create(User $actor): bool
    {
        return $actor->activo && $actor->esAdmin();
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->activo && $actor->esAdmin();
    }

    public function toggleActive(User $actor, User $target): bool
    {
        return $actor->activo && $actor->esAdmin() && $actor->id !== $target->id;
    }
}
