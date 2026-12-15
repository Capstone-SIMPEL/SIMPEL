<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('participations', function (Blueprint $table) {
            $table->timestamp('invited_at')->nullable();
            $table->timestamp('document_submitted_at')->nullable();
            $table->timestamp('offer_submitted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('participations', function (Blueprint $table) {
            $table->dropColumn([
                'invited_at',
                'document_submitted_at',
                'offer_submitted_at',
            ]);
        });
    }
};