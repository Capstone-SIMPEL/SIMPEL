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
        Schema::table('packages', function (Blueprint $table) {
            $table->string('unit_penyelenggara')->nullable()->after('kategori');
            $table->date('tanggal_pengadaan')->nullable()->after('unit_penyelenggara');
            $table->unsignedBigInteger('hps_sebelum_ppn')->nullable()->after('deskripsi');
            $table->unsignedTinyInteger('ppn_persen')->default(11)->after('hps_sebelum_ppn');
            $table->unsignedBigInteger('hps_setelah_ppn')->nullable()->after('ppn_persen');
            $table->json('dokumen')->nullable()->after('kebutuhan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn([
                'unit_penyelenggara',
                'tanggal_pengadaan',
                'hps_sebelum_ppn',
                'ppn_persen',
                'hps_setelah_ppn',
                'dokumen',
            ]);
        });
    }
};
