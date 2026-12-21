<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_evaluations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('package_id')
                ->constrained('packages')
                ->cascadeOnDelete();
            $table->foreignUuid('vendor_id')
                ->constrained('vendors')
                ->cascadeOnDelete();
            $table->json('aspect_scores');
            $table->decimal('average_score', 3, 2);
            $table->text('notes');
            $table->foreignUuid('evaluated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->dateTime('evaluated_at')->nullable();
            $table->timestamps();

            $table->unique(['package_id', 'vendor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_evaluations');
    }
};
