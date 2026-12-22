<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_initiation_groups', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // User who submitted the original request.
            // Nullable to support guest submissions.
            $table->foreignUuid('submitted_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Original client information.
            $table->string('client_name', 200);
            $table->string('client_email')->nullable();
            $table->string('client_phone', 30)->nullable();

            // Original construction request.
            $table->string('project_type', 100);
            $table->text('project_description')->nullable();
            $table->string('location')->nullable();
            $table->char('country_code', 2)->nullable();

            $table->timestampsTz();

            $table->index('submitted_by');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_initiation_groups');
    }
};