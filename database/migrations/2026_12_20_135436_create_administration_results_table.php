
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('administration_results', function (Blueprint $table) {

            $table->uuid('id')->primary();

            $table->foreignUuid('participation_id')
                ->constrained('participations')
                ->cascadeOnDelete();

            $table->foreignUuid('document_type_id')
                ->constrained('requirement_document_types')
                ->restrictOnDelete();

            $table->enum('hasil', [
                'belum_diperiksa',
                'sesuai',
                'tidak_sesuai',
            ])->default('belum_diperiksa');

            $table->text('catatan')->nullable();

            $table->foreignUuid('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')->nullable();

            $table->timestamp('published_at')->nullable();

            $table->timestamps();

            $table->unique([
                'participation_id',
                'document_type_id',
            ]);

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('administration_results');
    }
};
