<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\AttachmentUploadBatch;
use Illuminate\Auth\Access\HandlesAuthorization;

class AttachmentUploadBatchPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:AttachmentUploadBatch');
    }

    public function view(AuthUser $authUser, AttachmentUploadBatch $attachmentUploadBatch): bool
    {
        return $authUser->can('View:AttachmentUploadBatch');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:AttachmentUploadBatch');
    }

    public function update(AuthUser $authUser, AttachmentUploadBatch $attachmentUploadBatch): bool
    {
        return $authUser->can('Update:AttachmentUploadBatch');
    }

    public function delete(AuthUser $authUser, AttachmentUploadBatch $attachmentUploadBatch): bool
    {
        return $authUser->can('Delete:AttachmentUploadBatch');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:AttachmentUploadBatch');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:AttachmentUploadBatch');
    }

}