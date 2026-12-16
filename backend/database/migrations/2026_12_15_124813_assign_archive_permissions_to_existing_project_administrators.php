<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $permissions = [
            [
                'name' => 'Archive Project',
                'slug' => 'projects.archive',
                'module' => 'projects',
                'description' => 'Archive completed or cancelled projects.',
            ],
            [
                'name' => 'Restore Project',
                'slug' => 'projects.restore',
                'module' => 'projects',
                'description' => 'Restore archived projects.',
            ],
        ];

        // Create permissions only when they do not already exist.
        foreach ($permissions as $permission) {
            DB::table('permissions')->insertOrIgnore([
                'id' => (string) \Illuminate\Support\Str::uuid(),
                ...$permission,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $permissionIds = DB::table('permissions')
            ->whereIn('slug', [
                'projects.archive',
                'projects.restore',
            ])
            ->pluck('id');

        $adminRoles = DB::table('roles')
            ->where('scope', 'project')
            ->where('slug', 'project-administrator')
            ->whereNotNull('project_id')
            ->pluck('id');

        // Add permissions without removing existing assignments.
        foreach ($adminRoles as $roleId) {
            foreach ($permissionIds as $permissionId) {
                DB::table('role_permissions')->insertOrIgnore([
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Intentionally retain these permission records and assignments.
        // They may be used by projects created after this migration.
    }
};