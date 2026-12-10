<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_memberships', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->uuid('company_id');
            $table->uuid('user_id');

            $table->string('membership_status', 20)->default('pending');

            $table->uuid('invited_by')->nullable();

            $table->timestampTz('invited_at')->nullable();
            $table->timestampTz('joined_at')->nullable();

            $table->timestampsTz();

            // Foreign keys
            $table->foreign('company_id')
                ->references('id')
                ->on('companies')
                ->cascadeOnDelete();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();

            $table->foreign('invited_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            // Prevent duplicate memberships
            $table->unique(
                ['company_id', 'user_id'],
                'company_memberships_company_user_unique'
            );

            // Query optimization
            $table->index('membership_status');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_memberships');
    }
};