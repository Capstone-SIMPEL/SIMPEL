
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participations', function (Blueprint $table) {

            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            // Primary key menggunakan UUID
            $table->uuid('id')->primary();

            // Relasi dengan tabel vendors
            $table->foreignUuid('vendor_id')
                ->constrained('vendors')
                ->restrictOnDelete();

            // Relasi dengan tabel packages
            $table->foreignUuid('package_id')
                ->constrained('packages')
                ->restrictOnDelete();

            // Status keikutsertaan vendor
            $table->string('status', 50)
                ->default('terdaftar');

            // Waktu keikutsertaan
            $table->timestamp('registered_at')->nullable();

            // Waktu penyelesaian pengadaan
            $table->timestamp('completed_at')->nullable();

            // Waktu pembuatan dan pembaruan data
            $table->timestamps();

            // Mencegah vendor mendaftar paket yang sama dua kali
            $table->unique(['vendor_id', 'package_id']);

            // Index untuk pencarian status vendor
            $table->index(['vendor_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participations');
    }
};
