<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\Gestion;
use Illuminate\Auth\Access\HandlesAuthorization;

class GestionPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Gestion');
    }

    public function view(AuthUser $authUser, Gestion $gestion): bool
    {
        return $authUser->can('View:Gestion');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Gestion');
    }

    public function update(AuthUser $authUser, Gestion $gestion): bool
    {
        return $authUser->can('Update:Gestion');
    }

    public function delete(AuthUser $authUser, Gestion $gestion): bool
    {
        return $authUser->can('Delete:Gestion');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Gestion');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Gestion');
    }

}