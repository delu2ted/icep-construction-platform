<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_initiation_groups', function (Blueprint $table) {
            $table->string('tracking_token_hash', 64)
                ->nullable()
                ->unique();

            $table->timestampTz('tracking_token_expires_at')
                ->nullable();

            $table->timestampTz('tracking_token_revoked_at')
                ->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('project_initiation_groups', function (Blueprint $table) {
            $table->dropUnique([
                'tracking_token_hash',
            ]);

            $table->dropColumn([
                'tracking_token_hash',
                'tracking_token_expires_at',
                'tracking_token_revoked_at',
            ]);
        });
    }
};