<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PartConsumption;
use Illuminate\Auth\Access\HandlesAuthorization;

class PartConsumptionPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PartConsumption');
    }

    public function view(AuthUser $authUser, PartConsumption $partConsumption): bool
    {
        return $authUser->can('View:PartConsumption');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PartConsumption');
    }

    public function update(AuthUser $authUser, PartConsumption $partConsumption): bool
    {
        return $authUser->can('Update:PartConsumption');
    }

    public function delete(AuthUser $authUser, PartConsumption $partConsumption): bool
    {
        return $authUser->can('Delete:PartConsumption');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:PartConsumption');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PartConsumption');
    }

}