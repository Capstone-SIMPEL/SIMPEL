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
        Schema::create('vendor_evaluation_aspects', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nama', 150)->unique();
            $table->unsignedTinyInteger('skala_min')->default(1);
            $table->unsignedTinyInteger('skala_max')->default(5);
            $table->boolean('is_required')->default(true);
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif')->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendor_evaluation_aspects');
    }
};
