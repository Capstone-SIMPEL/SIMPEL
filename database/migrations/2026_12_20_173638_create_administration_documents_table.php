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
        Schema::create('administration_documents', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Relasi keikutsertaan dan jenis dokumen persyaratan
            $table->foreignUuid('participation_id')
                ->constrained('participations')
                ->cascadeOnDelete();
            $table->foreignUuid('document_type_id')
                ->constrained('requirement_document_types')
                ->restrictOnDelete();

            // Metadata berkas administrasi
            $table->string('file_name');
            $table->string('file_path');
            $table->string('mime_type');
            $table->unsignedBigInteger('file_size');

            $table->timestamp('uploaded_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->unique(['participation_id', 'document_type_id'], 'adm_docs_part_type_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('administration_documents');
    }
};
