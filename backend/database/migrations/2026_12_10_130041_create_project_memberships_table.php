<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Allow composite foreign keys to reference project and company.
        Schema::table('projects', function (Blueprint $table) {
            $table->unique(
                ['id', 'company_id'],
                'projects_id_company_unique'
            );
        });

        // Add the composite unique key needed by the membership-user FK.
        Schema::table('company_memberships', function (Blueprint $table) {
            $table->unique(
                ['id', 'user_id'],
                'company_memberships_id_user_unique'
            );
        });
    

        Schema::create('project_memberships', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->uuid('project_id');
            $table->uuid('company_id');
            $table->uuid('user_id');
            $table->uuid('company_membership_id');

            $table->string('membership_status', 20)->default('pending');

            $table->uuid('invited_by')->nullable();
            $table->timestampTz('invited_at')->nullable();
            $table->timestampTz('joined_at')->nullable();

            $table->timestampsTz();

            $table->unique(
                ['project_id', 'user_id'],
                'project_memberships_project_user_unique'
            );

            // Project must belong to the specified company.
            $table->foreign(
                ['project_id', 'company_id'],
                'pm_project_company_fk'
            )->references(['id', 'company_id'])
                ->on('projects')
                ->cascadeOnDelete();

            // Company membership must belong to the same company.
            $table->foreign(
                ['company_membership_id', 'company_id'],
                'pm_company_membership_fk'
            )->references(['id', 'company_id'])
                ->on('company_memberships')
                ->cascadeOnDelete();

            // The user must be the owner of that company membership.
            $table->foreign(
                ['company_membership_id', 'user_id'],
                'pm_membership_user_fk'
            )->references(['id', 'user_id'])
                ->on('company_memberships')
                ->cascadeOnDelete();

            $table->foreign('invited_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->index(
                ['company_id', 'membership_status'],
                'project_memberships_company_status_index'
            );

            $table->index('user_id');
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('project_memberships');

        Schema::table('company_memberships', function (Blueprint $table) {
            $table->dropUnique('company_memberships_id_user_unique');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->dropUnique('projects_id_company_unique');
        });
    }
};