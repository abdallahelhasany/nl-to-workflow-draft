<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workflow;

/**
 * Owners work on their own workflows. Admins can read every workflow (useful
 * for support) but cannot change someone else's definition.
 */
class WorkflowPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Workflow $workflow): bool
    {
        return $workflow->user_id === $user->id || $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Workflow $workflow): bool
    {
        return $workflow->user_id === $user->id;
    }

    public function delete(User $user, Workflow $workflow): bool
    {
        return $workflow->user_id === $user->id;
    }

    public function activate(User $user, Workflow $workflow): bool
    {
        return $workflow->user_id === $user->id;
    }

    public function archive(User $user, Workflow $workflow): bool
    {
        return $workflow->user_id === $user->id;
    }
}
