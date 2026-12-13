<?php

namespace App\Services\Project;

use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProjectArchivingService
{
    public function archive(Project $project, User $user): Project
    {
        return DB::transaction(function () use ($project, $user) {
            $lockedProject = Project::query()
                ->whereKey($project->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedProject->archived_at !== null) {
                throw ValidationException::withMessages([
                    'project' => ['This project is already archived.'],
                ]);
            }

            if (!in_array(
                $lockedProject->status,
                ['completed', 'cancelled'],
                true
            )) {
                throw ValidationException::withMessages([
                    'status' => [
                        'Only completed or cancelled projects can be archived.',
                    ],
                ]);
            }

            $lockedProject->archived_at = now();
            $lockedProject->archived_by = $user->id;
            $lockedProject->save();

            return $lockedProject->fresh();
        });
    }

    public function restore(Project $project): Project
    {
        return DB::transaction(function () use ($project) {
            $lockedProject = Project::query()
                ->whereKey($project->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedProject->archived_at === null) {
                throw ValidationException::withMessages([
                    'project' => ['This project is not archived.'],
                ]);
            }

            $lockedProject->archived_at = null;
            $lockedProject->archived_by = null;
            $lockedProject->save();

            return $lockedProject->fresh();
        });
    }
}