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
        Schema::create('vendors', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->unique()->constrained('users')->cascadeOnDelete();

            // Identitas dan legalitas perusahaan
            $table->string('nama_perusahaan');
            $table->string('bentuk_badan_usaha', 120);
            $table->unsignedSmallInteger('tahun_berdiri')->nullable();
            $table->string('kategori_usaha', 120)->index();
            $table->json('kategori_usaha_tags')->nullable();
            $table->string('nib', 40)->nullable();
            $table->string('npwp', 40)->nullable();

            // Alamat dan kontak resmi
            $table->text('alamat')->nullable();
            $table->string('kota_kabupaten', 100)->nullable();
            $table->string('provinsi', 100)->nullable();
            $table->string('kode_pos', 10)->nullable();
            $table->string('nama_penanggung_jawab');
            $table->string('nomor_telepon', 30);
            $table->string('email_perusahaan')->nullable();

            // Ringkasan legalitas dan status verifikasi
            $table->json('legalitas')->nullable();
            $table->enum('status_verifikasi', [
                'belum_lengkap',
                'menunggu_verifikasi',
                'terverifikasi',
                'ditolak',
            ])->default('belum_lengkap')->index();
            $table->dateTime('persetujuan_privasi_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendors');
    }
};
