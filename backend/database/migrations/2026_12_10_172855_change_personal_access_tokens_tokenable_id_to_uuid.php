<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Convert Sanctum's tokenable_id from BIGINT to UUID.
     */
    public function up(): void
    {
        DB::statement("
            ALTER TABLE personal_access_tokens
            ALTER COLUMN tokenable_id TYPE UUID
            USING tokenable_id::text::uuid
        ");
    }

    /**
     * UUID values cannot safely be converted back to BIGINT.
     */
    public function down(): void
    {
        throw new RuntimeException(
            'Cannot automatically convert UUID tokenable_id values back to BIGINT.'
        );
    }
};