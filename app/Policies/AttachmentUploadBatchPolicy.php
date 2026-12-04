<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AttachmentUploadBatch;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class AttachmentUploadBatchPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:AttachmentUploadBatch');
    }

    public function view(AuthUser $authUser, AttachmentUploadBatch $batch): bool
    {
        return $authUser->can('View:AttachmentUploadBatch');
    }
}
