<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\AbsenceLetter;
use Illuminate\Auth\Access\HandlesAuthorization;

class AbsenceLetterPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:AbsenceLetter');
    }

    public function view(AuthUser $authUser, AbsenceLetter $absenceLetter): bool
    {
        return $authUser->can('View:AbsenceLetter');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:AbsenceLetter');
    }

    public function update(AuthUser $authUser, AbsenceLetter $absenceLetter): bool
    {
        return $authUser->can('Update:AbsenceLetter');
    }

    public function delete(AuthUser $authUser, AbsenceLetter $absenceLetter): bool
    {
        return $authUser->can('Delete:AbsenceLetter');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:AbsenceLetter');
    }

    public function restore(AuthUser $authUser, AbsenceLetter $absenceLetter): bool
    {
        return $authUser->can('Restore:AbsenceLetter');
    }

    public function forceDelete(AuthUser $authUser, AbsenceLetter $absenceLetter): bool
    {
        return $authUser->can('ForceDelete:AbsenceLetter');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:AbsenceLetter');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:AbsenceLetter');
    }

    public function replicate(AuthUser $authUser, AbsenceLetter $absenceLetter): bool
    {
        return $authUser->can('Replicate:AbsenceLetter');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:AbsenceLetter');
    }

}