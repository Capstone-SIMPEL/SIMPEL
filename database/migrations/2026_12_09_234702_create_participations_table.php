<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('participations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('vendor_id')
                ->constrained('vendors')
                ->restrictOnDelete();
            $table->foreignUuid('package_id')
                ->constrained('packages')
                ->restrictOnDelete();
            $table->string('status', 50)->default('terdaftar');
            $table->timestamp('registered_at')->nullable();
            $table->timestamp('invited_at')->nullable();
            $table->timestamp('document_submitted_at')->nullable();
            $table->timestamp('offer_submitted_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['vendor_id', 'package_id']);
            $table->index(['vendor_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('participations');
    }
};
