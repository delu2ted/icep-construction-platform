<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add project_id to roles.
        Schema::table('roles', function (Blueprint $table) {
            $table->uuid('project_id')->nullable();

            $table->unique(
                ['id', 'project_id', 'company_id'],
                'roles_id_project_company_unique'
            );
        });

        // Ensure project and company match.
        DB::statement("
            ALTER TABLE roles
            ADD CONSTRAINT roles_project_company_fk
            FOREIGN KEY (project_id, company_id)
            REFERENCES projects (id, company_id)
            ON DELETE CASCADE
        ");

        // Replace the existing scope constraint.
        DB::statement("
            ALTER TABLE roles
            DROP CONSTRAINT roles_company_scope_check
        ");

        DB::statement("
            ALTER TABLE roles
            ADD CONSTRAINT roles_company_scope_check
            CHECK (
                (scope = 'system'
                    AND company_id IS NULL
                    AND project_id IS NULL
                    AND is_system = TRUE)
                OR
                (scope = 'company'
                    AND company_id IS NOT NULL
                    AND project_id IS NULL
                    AND is_system = FALSE)
                OR
                (scope = 'project'
                    AND company_id IS NOT NULL
                    AND project_id IS NOT NULL
                    AND is_system = FALSE)
            )
        ");

        // Project membership composite key.
        Schema::table('project_memberships', function (Blueprint $table) {
            $table->unique(
                ['id', 'project_id', 'company_id'],
                'project_memberships_id_project_company_unique'
            );
        });

        // Create the role assignment pivot.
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

            $table->foreign(
                ['project_membership_id', 'project_id', 'company_id'],
                'pmr_membership_project_company_fk'
            )->references(['id', 'project_id', 'company_id'])
                ->on('project_memberships')
                ->cascadeOnDelete();

            $table->foreign(
                ['role_id', 'project_id', 'company_id'],
                'pmr_role_project_company_fk'
            )->references(['id', 'project_id', 'company_id'])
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

        DB::statement("
            ALTER TABLE roles
            DROP CONSTRAINT roles_company_scope_check
        ");

        DB::statement("
            ALTER TABLE roles
            DROP CONSTRAINT roles_project_company_fk
        ");

        Schema::table('roles', function (Blueprint $table) {
            $table->dropUnique('roles_id_project_company_unique');
            $table->dropColumn('project_id');
        });

        DB::statement("
            ALTER TABLE roles
            ADD CONSTRAINT roles_company_scope_check
            CHECK (
                (scope = 'system' AND company_id IS NULL AND is_system = TRUE)
                OR
                (scope IN ('company', 'project')
                    AND company_id IS NOT NULL
                    AND is_system = FALSE)
            )
        ");
    }
};