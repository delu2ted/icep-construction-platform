<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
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

            $table->check("scope IN ('system', 'company', 'project')");
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);

            $table->timestampsTz();

            $table->unique(['company_id', 'slug']);

            $table->unique('slug')
                ->whereNull('company_id');

            $table->index(['scope', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};