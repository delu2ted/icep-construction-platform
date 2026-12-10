<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->string('name');
            $table->string('legal_name')->nullable();

            $table->string('slug')->unique();

            $table->string('registration_number')->nullable();

            $table->char('country_code', 2);
            $table->char('default_currency', 3)->default('RWF');

            $table->string('timezone')->default('Africa/Kigali');

            $table->string('contact_email')->nullable();
            $table->string('phone')->nullable();
            $table->string('website')->nullable();

            $table->string('status')->default('active');

            $table->uuid('created_by')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('created_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->index('status');
            $table->index('country_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};