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

            // Identitas paket pengadaan
            $table->string('kode', 32)->unique();
            $table->string('nama');
            $table->string('jenis', 50)->nullable();
            $table->string('kategori', 100)->index();
            $table->string('unit_penyelenggara')->nullable();
            $table->date('tanggal_pengadaan')->nullable();
            $table->string('metode', 100)->nullable();
            $table->text('deskripsi')->nullable();

            // Nilai HPS dan PPN
            $table->unsignedBigInteger('hps_sebelum_ppn')->nullable();
            $table->unsignedTinyInteger('ppn_persen')->default(11);
            $table->unsignedBigInteger('hps_setelah_ppn')->nullable();

            // Spesifikasi, dokumen, persyaratan, dan jadwal
            $table->json('kebutuhan')->nullable();
            $table->json('dokumen')->nullable();
            $table->json('persyaratan')->nullable();
            $table->json('jadwal')->nullable();
            $table->dateTime('batas_administrasi')->nullable();

            // Tinjauan kewajaran harga di bawah HPS
            $table->text('low_price_review_note')->nullable();
            $table->foreignUuid('low_price_reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->dateTime('low_price_reviewed_at')->nullable();

            // Evaluasi lanjutan, penetapan pemenang, dan publikasi hasil
            $table->string('additional_eval_method', 120)->nullable();
            $table->dateTime('additional_eval_at')->nullable();
            $table->uuid('awarded_participation_id')->nullable()->index();
            $table->uuid('awarded_vendor_id')->nullable()->index();
            $table->text('awarded_reason')->nullable();
            $table->foreignUuid('awarded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->dateTime('awarded_at')->nullable();
            $table->text('result_summary')->nullable();
            $table->dateTime('result_published_at')->nullable();

            // Status tahap dan publikasi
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
