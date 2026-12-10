<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_notifications', function (Blueprint $table) {

            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->uuid('id')->primary();

            $table->foreignUuid('vendor_id')
                ->constrained('vendors')
                ->restrictOnDelete();

            $table->foreignUuid('package_id')
                ->nullable()
                ->constrained('packages')
                ->nullOnDelete();

            $table->string('title', 255);

            $table->text('message');

            $table->string('type', 50)
                ->default('info');

            $table->timestamp('read_at')->nullable();

            $table->timestamps();

            $table->index(['vendor_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_notifications');
    }
};
