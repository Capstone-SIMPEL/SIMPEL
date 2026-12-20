<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('participation_documents', function (Blueprint $table) {
            $table->text('review_note')->nullable()->after('status');
            $table->foreignUuid('reviewed_by')
                ->nullable()
                ->after('review_note')
                ->constrained('users')
                ->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable()->after('reviewed_by');
            $table->dateTime('published_at')->nullable()->after('reviewed_at');
        });
    }

    public function down(): void
    {
        Schema::table('participation_documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['review_note', 'reviewed_at', 'published_at']);
        });
    }
};
