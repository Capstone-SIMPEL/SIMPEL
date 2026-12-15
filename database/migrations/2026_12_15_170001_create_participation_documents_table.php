<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participation_documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('participation_id')
                ->constrained('participations')
                ->cascadeOnDelete();
            $table->foreignUuid('vendor_legal_document_id')
                ->nullable()
                ->constrained('vendor_legal_documents')
                ->nullOnDelete();
            $table->string('document_name', 180);
            $table->boolean('is_required')->default(true);
            $table->string('source_type', 30)->default('upload');
            $table->string('file_name', 255)->nullable();
            $table->string('file_path', 500)->nullable();
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('status', 40)->default('diunggah');
            $table->dateTime('uploaded_at')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->timestamps();

            $table->unique(['participation_id', 'document_name']);
            $table->index(['participation_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participation_documents');
    }
};
