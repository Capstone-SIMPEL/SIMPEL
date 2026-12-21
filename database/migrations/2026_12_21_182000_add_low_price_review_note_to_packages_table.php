<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->text('low_price_review_note')->nullable()->after('batas_administrasi');
            $table->foreignUuid('low_price_reviewed_by')
                ->nullable()
                ->after('low_price_review_note')
                ->constrained('users')
                ->nullOnDelete();
            $table->dateTime('low_price_reviewed_at')->nullable()->after('low_price_reviewed_by');
        });
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('low_price_reviewed_by');
            $table->dropColumn(['low_price_review_note', 'low_price_reviewed_at']);
        });
    }
};
