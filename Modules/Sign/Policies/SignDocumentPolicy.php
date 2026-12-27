<?php

namespace Modules\Sign\Policies;

use App\Models\User;
use Modules\Sign\Models\SignDocument;

class SignDocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_super_admin || $user->can('access Sign');
    }

    public function create(User $user): bool
    {
        return $user->is_super_admin || $user->can('access Sign');
    }

    public function view(User $user, SignDocument $document): bool
    {
        if ($user->is_super_admin) {
            return true;
        }

        if ((int) $document->created_by === (int) $user->id) {
            return true;
        }

        return $document->signers()->where('user_id', $user->id)->exists();
    }

    public function updateRoute(User $user, SignDocument $document): bool
    {
        return $this->isOwnerOrSuperAdmin($user, $document);
    }

    public function publish(User $user, SignDocument $document): bool
    {
        return $this->isOwnerOrSuperAdmin($user, $document);
    }

    public function issueInvitations(User $user, SignDocument $document): bool
    {
        return $this->isOwnerOrSuperAdmin($user, $document);
    }

    /**
     * Who may request AI-01 / AI-02 analysis on a sign document (SIG-MF-06/07, SYS-02).
     */
    public function requestAiAnalysis(User $user, SignDocument $document): bool
    {
        return $this->view($user, $document);
    }

    /**
     * Who may accept/reject AI suggestions on a sign document (SIG-MF-06/07, SYS-03).
     * Restricted to document owner, designated approvers/reviewers, or Super Admin.
     */
    public function reviewAiProposal(User $user, SignDocument $document): bool
    {
        if ($this->isOwnerOrSuperAdmin($user, $document)) {
            return true;
        }

        return $document->signers()
            ->where('user_id', $user->id)
            ->whereIn('role', ['approver', 'reviewer'])
            ->exists();
    }

    private function isOwnerOrSuperAdmin(User $user, SignDocument $document): bool
    {
        return $user->is_super_admin || (int) $document->created_by === (int) $user->id;
    }
}
