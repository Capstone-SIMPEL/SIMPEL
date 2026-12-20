<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('participations', function (Blueprint $table) {
            $table->dateTime('negotiation_closed_at')->nullable()->after('offer_submitted_at');
            $table->text('negotiation_closing_note')->nullable()->after('negotiation_closed_at');
        });
    }

    public function down(): void
    {
        Schema::table('participations', function (Blueprint $table) {
            $table->dropColumn(['negotiation_closed_at', 'negotiation_closing_note']);
        });
    }
};
