<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('company_id')
                ->nullable()
                ->constrained('companies')
                ->cascadeOnDelete();

            $table->string('name', 100);
            $table->string('slug', 120);
            $table->text('description')->nullable();

            $table->string('scope', 20);
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);

            $table->timestampsTz();

            $table->unique(['company_id', 'slug']);
            $table->index(['scope', 'is_active']);
        });

        DB::statement("
            CREATE UNIQUE INDEX roles_system_slug_unique
            ON roles (slug)
            WHERE company_id IS NULL
        ");

        DB::statement("
            ALTER TABLE roles
            ADD CONSTRAINT roles_scope_check
            CHECK (scope IN ('system', 'company', 'project'))
        ");

        DB::statement("
            ALTER TABLE roles
            ADD CONSTRAINT roles_company_scope_check
            CHECK (
                (scope = 'system' AND company_id IS NULL AND is_system = TRUE)
                OR
                (scope IN ('company', 'project') AND company_id IS NOT NULL AND is_system = FALSE)
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};