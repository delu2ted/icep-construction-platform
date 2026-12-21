<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Related project initiation and company
            $table->uuid('project_initiation_id');
            $table->uuid('company_id');

            // People involved
            $table->uuid('client_id')->nullable();
            $table->uuid('assigned_to')->nullable();
            $table->uuid('created_by')->nullable();

            // Appointment details
            $table->string('appointment_type', 50);
            $table->string('meeting_method', 30);

            // Proposed and confirmed schedule
            $table->timestampTz('proposed_start_at');
            $table->timestampTz('proposed_end_at')->nullable();
            $table->timestampTz('confirmed_start_at')->nullable();
            $table->timestampTz('confirmed_end_at')->nullable();

            // Meeting location and online meeting details
            $table->string('location', 255)->nullable();
            $table->text('meeting_link')->nullable();

            // Appointment lifecycle
            $table->string('status', 30)->default('proposed');

            $table->text('notes')->nullable();
            $table->text('cancellation_reason')->nullable();

            $table->timestampsTz();

            // Foreign keys
            $table->foreign('project_initiation_id')
                ->references('id')
                ->on('project_initiations')
                ->cascadeOnDelete();

            $table->foreign('company_id')
                ->references('id')
                ->on('companies')
                ->cascadeOnDelete();

            $table->foreign('client_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->foreign('assigned_to')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->foreign('created_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            // Indexes
            $table->index(
                ['company_id', 'status'],
                'appointments_company_status_index'
            );

            $table->index(
                ['assigned_to', 'status'],
                'appointments_assignee_status_index'
            );

            $table->index('proposed_start_at');
            $table->index('confirmed_start_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};