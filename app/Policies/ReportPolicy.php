<?php

namespace App\Policies;

use App\Models\Report;
use App\Models\User;

class ReportPolicy
{
    public function delete(User $user, Report $report): bool
    {
        return $user->hasRole('citizen')
            && $report->citizen_id === $user->id
            && $report->status === 'received'
            && $report->assigned_to === null;
    }

    public function requestCancellation(User $user, Report $report): bool
    {
        return $user->hasRole('citizen')
            && $report->citizen_id === $user->id
            && in_array($report->status, ['assigned', 'in_progress'], true);
    }

    public function moderate(User $user): bool
    {
        return $user->hasRole('admin');
    }
}
