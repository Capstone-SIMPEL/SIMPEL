<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participation_offers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('participation_id')
                ->unique()
                ->constrained('participations')
                ->cascadeOnDelete();
            $table->json('items');
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedTinyInteger('ppn_persen')->default(11);
            $table->unsignedBigInteger('ppn_nominal')->default(0);
            $table->unsignedBigInteger('total_penawaran')->default(0);
            $table->text('catatan')->nullable();
            $table->string('file_name', 255)->nullable();
            $table->string('file_path', 500)->nullable();
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('status', 40)->default('draf');
            $table->dateTime('submitted_at')->nullable();
            $table->timestamps();

            $table->index(['participation_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participation_offers');
    }
};
