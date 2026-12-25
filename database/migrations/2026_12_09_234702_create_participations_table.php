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
        Schema::create('participations', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Relasi vendor dan paket
            $table->foreignUuid('vendor_id')
                ->constrained('vendors')
                ->restrictOnDelete();
            $table->foreignUuid('package_id')
                ->constrained('packages')
                ->restrictOnDelete();

            // Status dan linimasa keikutsertaan
            $table->string('status', 50)->default('terdaftar');
            $table->timestamp('registered_at')->nullable();
            $table->timestamp('invited_at')->nullable();
            $table->timestamp('document_submitted_at')->nullable();
            $table->timestamp('offer_submitted_at')->nullable();

            // Penutupan negosiasi dan evaluasi lanjutan
            $table->dateTime('negotiation_closed_at')->nullable();
            $table->text('negotiation_closing_note')->nullable();
            $table->string('additional_eval_status', 30)->nullable();
            $table->text('additional_eval_note')->nullable();

            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['vendor_id', 'package_id']);
            $table->index(['vendor_id', 'status']);
        });

        // Hubungkan foreign key penetapan pemenang pada tabel packages setelah vendors & participations tersedia
        Schema::table('packages', function (Blueprint $table) {
            $table->foreign('awarded_participation_id')
                ->references('id')
                ->on('participations')
                ->nullOnDelete();
            $table->foreign('awarded_vendor_id')
                ->references('id')
                ->on('vendors')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropForeign(['awarded_participation_id']);
            $table->dropForeign(['awarded_vendor_id']);
        });

        Schema::dropIfExists('participations');
    }
};
