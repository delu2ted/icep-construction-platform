<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add composite keys required by the project-role assignments.
        Schema::table('project_memberships', function (Blueprint $table) {
            $table->unique(
                ['id', 'project_id', 'company_id'],
                'project_memberships_id_project_company_unique'
            );
        });

        Schema::table('roles', function (Blueprint $table) {
            $table->unique(
                ['id', 'company_id', 'scope'],
                'roles_id_company_scope_unique'
            );
        });

        Schema::create('project_membership_roles', function (Blueprint $table) {
            $table->uuid('project_membership_id');
            $table->uuid('role_id');
            $table->uuid('project_id');
            $table->uuid('company_id');

            $table->timestampsTz();

            $table->primary(
                ['project_membership_id', 'role_id'],
                'project_membership_roles_primary'
            );

            // Membership must belong to the specified project and company.
            $table->foreign(
                ['project_membership_id', 'project_id', 'company_id'],
                'pmr_membership_project_company_fk'
            )->references(['id', 'project_id', 'company_id'])
                ->on('project_memberships')
                ->cascadeOnDelete();

            // Assigned role must belong to the same company and be project-scoped.
            $table->foreign(
                ['role_id', 'company_id'],
                'pmr_role_company_fk'
            )->references(['id', 'company_id'])
                ->on('roles')
                ->cascadeOnDelete();

            $table->index('role_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_membership_roles');

        Schema::table('project_memberships', function (Blueprint $table) {
            $table->dropUnique(
                'project_memberships_id_project_company_unique'
            );
        });

        Schema::table('roles', function (Blueprint $table) {
            $table->dropUnique('roles_id_company_scope_unique');
        });
    }
};