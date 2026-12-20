<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->string('additional_eval_method', 120)->nullable()->after('batas_administrasi');
            $table->dateTime('additional_eval_at')->nullable()->after('additional_eval_method');
            $table->foreignUuid('awarded_participation_id')
                ->nullable()
                ->after('additional_eval_at')
                ->constrained('participations')
                ->nullOnDelete();
            $table->foreignUuid('awarded_vendor_id')
                ->nullable()
                ->after('awarded_participation_id')
                ->constrained('vendors')
                ->nullOnDelete();
            $table->text('awarded_reason')->nullable()->after('awarded_vendor_id');
            $table->foreignUuid('awarded_by')
                ->nullable()
                ->after('awarded_reason')
                ->constrained('users')
                ->nullOnDelete();
            $table->dateTime('awarded_at')->nullable()->after('awarded_by');
            $table->text('result_summary')->nullable()->after('awarded_at');
            $table->dateTime('result_published_at')->nullable()->after('result_summary');
        });

        Schema::table('participations', function (Blueprint $table) {
            $table->string('additional_eval_status', 30)->nullable()->after('negotiation_closing_note');
            $table->text('additional_eval_note')->nullable()->after('additional_eval_status');
        });
    }

    public function down(): void
    {
        Schema::table('participations', function (Blueprint $table) {
            $table->dropColumn(['additional_eval_status', 'additional_eval_note']);
        });

        Schema::table('packages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('awarded_participation_id');
            $table->dropConstrainedForeignId('awarded_vendor_id');
            $table->dropConstrainedForeignId('awarded_by');
            $table->dropColumn([
                'additional_eval_method',
                'additional_eval_at',
                'awarded_reason',
                'awarded_at',
                'result_summary',
                'result_published_at',
            ]);
        });
    }
};
