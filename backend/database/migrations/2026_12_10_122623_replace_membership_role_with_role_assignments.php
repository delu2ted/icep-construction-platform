<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;


return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
        // Add composite unique keys for tenant-safe foreign keys.
        Schema::table('company_memberships', function (Blueprint $table) {
            $table->unique(
                ['id', 'company_id'],
                'company_memberships_id_company_unique'
            );
        });

        Schema::table('roles', function (Blueprint $table) {
            $table->unique(
                ['id', 'company_id'],
                'roles_id_company_unique'
            );
        });

        // Create the company membership role assignments table.
        Schema::create('company_membership_roles', function (Blueprint $table) {
            $table->uuid('company_membership_id');
            $table->uuid('role_id');
            $table->uuid('company_id');

            $table->timestampsTz();

            $table->primary(
                ['company_membership_id', 'role_id'],
                'company_membership_roles_primary'
            );

            $table->foreign(
                ['company_membership_id', 'company_id'],
                'cmr_membership_company_fk'
            )->references(['id', 'company_id'])
                ->on('company_memberships')
                ->cascadeOnDelete();

            $table->foreign(
                ['role_id', 'company_id'],
                'cmr_role_company_fk'
            )->references(['id', 'company_id'])
                ->on('roles')
                ->cascadeOnDelete();

            $table->index('role_id');
        });

        // Preserve existing membership roles before removing the old column.
        $memberships = DB::table('company_memberships')->get();

        foreach ($memberships as $membership) {
            $roleName = trim($membership->role ?? 'member');

            if ($roleName === '') {
                $roleName = 'member';
            }

            $roleSlug = Str::slug($roleName);

            $role = DB::table('roles')
                ->where('company_id', $membership->company_id)
                ->where('slug', $roleSlug)
                ->first();

            if (!$role) {
                $roleId = (string) Str::uuid();
                $now = now();

                DB::table('roles')->insert([
                    'id' => $roleId,
                    'company_id' => $membership->company_id,
                    'name' => $roleName,
                    'slug' => $roleSlug,
                    'description' => 'Migrated from the previous membership role.',
                    'scope' => 'company',
                    'is_system' => false,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $roleId = $role->id;
            }

            DB::table('company_membership_roles')->insert([
                'company_membership_id' => $membership->id,
                'role_id' => $roleId,
                'company_id' => $membership->company_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        // Remove the old text-based role column.
        Schema::table('company_memberships', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    });

    }

    public function down(): void
    {
        Schema::dropIfExists('company_membership_roles');

        Schema::table('company_memberships', function (Blueprint $table) {
            $table->dropUnique('company_memberships_id_company_unique');

            $table->string('role', 30)->default('member');
        });

        Schema::table('roles', function (Blueprint $table) {
            $table->dropUnique('roles_id_company_unique');
        });
    }
};