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
        Schema::create('vendor_notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Relasi vendor penerima dan paket terkait (opsional)
            $table->foreignUuid('vendor_id')
                ->constrained('vendors')
                ->restrictOnDelete();
            $table->foreignUuid('package_id')
                ->nullable()
                ->constrained('packages')
                ->nullOnDelete();

            // Isi dan status notifikasi
            $table->string('title', 255);
            $table->text('message');
            $table->string('type', 50)->default('info');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['vendor_id', 'read_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendor_notifications');
    }
};
