<?php

namespace App\Modules;

use App\Models\Company;
use App\Models\Project;
use App\Models\User;
use App\Services\Authorization\PermissionService;

class ModuleAccessService
{
    public function __construct(
        private IcepModuleRegistry $moduleRegistry,
        private PermissionService $permissionService
    ) {}

    /**
     * Return all modules accessible to a user in the current context.
     */
    public function accessibleModules(
        User $user,
        Company $company,
        ?Project $project = null
    ): array {
        $accessibleModules = [];

        foreach ($this->moduleRegistry->all() as $key => $module) {
            if (!$this->hasAccess(
                $user,
                $company,
                $project,
                $module
            )) {
                continue;
            }

            $accessibleModules[$key] = [
                'key' => $key,
                'name' => $module['name'],
                'description' => $module['description'],
                'scope' => $module['scope'],
                'group' => $module['group'],
                'icon' => $module['icon'],
                'route' => $module['route'],
            ];
        }

        return $accessibleModules;
    }

    /**
     * Check whether the user can access a particular module.
     */
    private function hasAccess(
        User $user,
        Company $company,
        ?Project $project,
        array $module
    ): bool {
        $permissions = $module['permissions'];

        // A module is visible if the user has at least one
        // of its required permissions in the correct scope.
        foreach ($permissions as $permission) {
            if ($module['scope'] === 'company') {
                if ($this->permissionService->userCanInCompany(
                    $user,
                    $company,
                    $permission
                )) {
                    return true;
                }
            }

            if ($module['scope'] === 'project' && $project !== null) {
                if ($this->permissionService->userCanInProject(
                    $user,
                    $project,
                    $permission
                )) {
                    return true;
                }
            }
        }

        return false;
    }
}