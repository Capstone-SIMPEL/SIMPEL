
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->string('jenis')->nullable();
            $table->string('metode')->nullable();
            $table->text('deskripsi')->nullable();
            $table->json('kebutuhan')->nullable();
            $table->json('persyaratan')->nullable();
            $table->json('jadwal')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn([
                'jenis',
                'metode',
                'deskripsi',
                'kebutuhan',
                'persyaratan',
                'jadwal',
            ]);
        });
    }
};
