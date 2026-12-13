<?php

namespace App\Services\Project;

use App\Models\Project;
use Illuminate\Validation\ValidationException;

class ProjectStatusService
{
    private const TRANSITIONS = [
        'draft' => ['active', 'cancelled'],
        'active' => ['on-hold', 'completed', 'cancelled'],
        'on-hold' => ['active', 'cancelled'],
        'completed' => ['active'],
        'cancelled' => [],
    ];

    public function changeStatus(
        Project $project,
        string $newStatus
    ): Project {
        $currentStatus = $project->status;

        if (!array_key_exists($currentStatus, self::TRANSITIONS)) {
            throw ValidationException::withMessages([
                'status' => ['The current project status is invalid.'],
            ]);
        }

        if (!in_array(
            $newStatus,
            self::TRANSITIONS[$currentStatus],
            true
        )) {
            throw ValidationException::withMessages([
                'status' => [
                    "A project cannot transition from {$currentStatus} to {$newStatus}.",
                ],
            ]);
        }

        $project->status = $newStatus;

        if ($newStatus === 'completed') {
            $project->actual_end_date ??= now()->toDateString();
        }

        if ($currentStatus === 'completed' && $newStatus === 'active') {
            $project->actual_end_date = null;
        }

        $project->save();

        return $project->fresh();
    }
}