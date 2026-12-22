<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_initiations', function (Blueprint $table) {
            $table->foreignUuid('submission_group_id')
                ->nullable()
                ->after('id')
                ->constrained('project_initiation_groups')
                ->nullOnDelete();

            $table->index('submission_group_id');
        });
    }

    public function down(): void
    {
        Schema::table('project_initiations', function (Blueprint $table) {
            $table->dropForeign(['submission_group_id']);
            $table->dropIndex(['submission_group_id']);
            $table->dropColumn('submission_group_id');
        });
    }
};