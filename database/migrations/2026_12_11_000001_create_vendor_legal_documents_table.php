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
        Schema::create('vendor_legal_documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('vendor_id')->constrained('vendors')->cascadeOnDelete();

            // Identitas dan masa berlaku dokumen
            $table->string('document_type', 120);
            $table->string('document_number', 100)->nullable();
            $table->date('document_date')->nullable();

            // Metadata berkas fisik
            $table->string('file_name', 255)->nullable();
            $table->string('file_path', 500)->nullable();
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();

            // Status penyimpanan
            $table->string('status', 40)->default('tersimpan');
            $table->text('notes')->nullable();
            $table->dateTime('uploaded_at')->nullable();
            $table->timestamps();

            $table->unique(['vendor_id', 'document_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendor_legal_documents');
    }
};
