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
        Schema::create('price_negotiations', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Relasi keikutsertaan, paket, dan vendor
            $table->foreignUuid('participation_id')
                ->constrained('participations')
                ->cascadeOnDelete();
            $table->foreignUuid('package_id')
                ->constrained('packages')
                ->cascadeOnDelete();
            $table->foreignUuid('vendor_id')
                ->constrained('vendors')
                ->cascadeOnDelete();

            // Rincian putaran dan nilai negosiasi harga
            $table->unsignedTinyInteger('round')->default(1);
            $table->unsignedBigInteger('harga_awal_sebelum_ppn')->default(0);
            $table->unsignedBigInteger('harga_negosiasi_sebelum_ppn')->default(0);
            $table->unsignedTinyInteger('ppn_persen')->default(11);
            $table->unsignedBigInteger('ppn_nominal')->default(0);
            $table->unsignedBigInteger('total_setelah_ppn')->default(0);

            // Catatan, tanggapan, dan status putaran
            $table->text('catatan_admin')->nullable();
            $table->text('tanggapan_vendor')->nullable();
            $table->string('status', 40)->default('menunggu_vendor');

            $table->foreignUuid('recorded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->dateTime('recorded_at')->nullable();
            $table->timestamps();

            $table->unique(['participation_id', 'round']);
            $table->index(['package_id', 'vendor_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('price_negotiations');
    }
};
