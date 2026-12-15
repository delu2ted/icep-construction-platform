<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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

        foreach ($permissions as $permissionData) {
            DB::table('permissions')->updateOrInsert(
                ['slug' => $permissionData['slug']],
                [
                    ...$permissionData,
                    'is_active' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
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
        $permissionIds = DB::table('permissions')
            ->whereIn('slug', [
                'projects.archive',
                'projects.restore',
            ])
            ->pluck('id');

        $adminRoleIds = DB::table('roles')
            ->where('scope', 'project')
            ->where('slug', 'project-administrator')
            ->pluck('id');

        DB::table('role_permissions')
            ->whereIn('role_id', $adminRoleIds)
            ->whereIn('permission_id', $permissionIds)
            ->delete();

        DB::table('permissions')
            ->whereIn('slug', [
                'projects.archive',
                'projects.restore',
            ])
            ->delete();
    }
};