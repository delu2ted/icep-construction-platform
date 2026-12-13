<?php

namespace App\Services\Project;

use App\Models\Project;
use Illuminate\Support\Facades\DB;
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
        return DB::transaction(function () use ($project, $newStatus) {

            // Lock the project row to prevent concurrent status changes.
            $lockedProject = Project::query()
                ->whereKey($project->id)
                ->lockForUpdate()
                ->firstOrFail();

            $currentStatus = $lockedProject->status;

            // Validate the current project status.
            if (!array_key_exists($currentStatus, self::TRANSITIONS)) {
                throw ValidationException::withMessages([
                    'status' => ['The current project status is invalid.'],
                ]);
            }

            // Validate the requested transition.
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

            $lockedProject->status = $newStatus;

            // Record the actual completion date.
            if ($newStatus === 'completed') {
                $lockedProject->actual_end_date ??= now()->toDateString();
            }

            // Clear the completion date when reopening.
            if ($currentStatus === 'completed' && $newStatus === 'active') {
                $lockedProject->actual_end_date = null;
            }

            $lockedProject->save();

            return $lockedProject->fresh();
        });
    }
}