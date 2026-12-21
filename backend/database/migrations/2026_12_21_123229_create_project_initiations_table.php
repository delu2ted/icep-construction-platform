```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_initiations', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Request identification
            $table->string('reference_number', 50)->unique();

            // How the construction project was initiated
            $table->string('initiation_method', 30);

            // People and company involved
            $table->uuid('submitted_by')->nullable();
            $table->uuid('company_id');
            $table->uuid('assigned_to')->nullable();

            // Client information
            $table->string('client_name', 200);
            $table->string('client_email', 255)->nullable();
            $table->string('client_phone', 30)->nullable();

            // Initial project information
            $table->string('project_type', 100);
            $table->text('project_description')->nullable();
            $table->string('location', 255)->nullable();
            $table->char('country_code', 2)->nullable();

            // Request review and lifecycle
            $table->string('status', 40)->default('submitted');
            $table->text('review_notes')->nullable();

            // Official project created after acceptance
            $table->uuid('converted_project_id')->nullable();

            $table->timestampTz('reviewed_at')->nullable();
            $table->timestampTz('converted_at')->nullable();

            $table->timestampsTz();

            // Foreign keys
            $table->foreign('submitted_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->foreign('company_id')
                ->references('id')
                ->on('companies')
                ->cascadeOnDelete();

            $table->foreign('assigned_to')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->foreign('converted_project_id')
                ->references('id')
                ->on('projects')
                ->nullOnDelete();

            // Indexes
            $table->index(['company_id', 'status']);
            $table->index(['assigned_to', 'status']);
            $table->index('initiation_method');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_initiations');
    }
};
```