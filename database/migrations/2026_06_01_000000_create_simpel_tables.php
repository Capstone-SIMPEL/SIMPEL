<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $t) {
            $t->id();
            $t->string('kode')->unique();          // PKT-2026-014
            $t->string('nama');
            $t->string('kategori');
            $t->dateTime('batas_administrasi');    // disimpan UTC, ditampilkan WIB
            $t->enum('tahap', ['administrasi', 'pendaftaran', 'evaluasi', 'selesai']);
            $t->dateTime('published_at')->nullable();
            $t->timestamps();
        });

        Schema::create('announcements', function (Blueprint $t) {
            $t->id();
            $t->string('judul');
            $t->text('isi');
            $t->dateTime('published_at');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('packages');
    }
};
