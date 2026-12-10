<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->uuid('company_id');
            $table->uuid('created_by')->nullable();

            $table->string('name', 200);
            $table->string('code', 50);
            $table->text('description')->nullable();

            $table->string('project_type', 100)->nullable();

            $table->string('client_name', 200)->nullable();

            $table->string('location', 255)->nullable();
            $table->char('country_code', 2);

            $table->char('currency', 3)->default('RWF');

            $table->string('status', 30)->default('draft');

            $table->date('start_date')->nullable();
            $table->date('expected_end_date')->nullable();
            $table->date('actual_end_date')->nullable();

            $table->timestampsTz();
            $table->softDeletesTz();

            $table->foreign('company_id')
                ->references('id')
                ->on('companies')
                ->cascadeOnDelete();

            $table->foreign('created_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->unique(
                ['company_id', 'code'],
                'projects_company_code_unique'
            );

            $table->index(['company_id', 'status']);
            $table->index('country_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};