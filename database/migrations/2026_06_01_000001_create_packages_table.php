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
        Schema::create('packages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('kode', 32)->unique();
            $table->string('nama');
            $table->string('jenis', 50)->nullable();
            $table->string('kategori', 100)->index();
            $table->string('unit_penyelenggara')->nullable();
            $table->date('tanggal_pengadaan')->nullable();
            $table->string('metode', 100)->nullable();
            $table->text('deskripsi')->nullable();
            $table->unsignedBigInteger('hps_sebelum_ppn')->nullable();
            $table->unsignedTinyInteger('ppn_persen')->default(11);
            $table->unsignedBigInteger('hps_setelah_ppn')->nullable();
            $table->json('kebutuhan')->nullable();
            $table->json('dokumen')->nullable();
            $table->json('persyaratan')->nullable();
            $table->json('jadwal')->nullable();
            $table->dateTime('batas_administrasi')->nullable();
            $table->enum('tahap', ['administrasi', 'pendaftaran', 'evaluasi', 'selesai'])
                ->default('pendaftaran')
                ->index();
            $table->dateTime('published_at')->nullable()->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('packages');
    }
};
