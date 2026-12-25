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
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('event_code', 40)->unique();

            // Identitas pelaku tindakan
            $table->foreignUuid('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name')->nullable();
            $table->string('actor_role', 40)->nullable()->index();
            $table->string('actor_org')->nullable();

            // Referensi objek terdampak
            $table->foreignUuid('target_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('package_id')->nullable()->constrained('packages')->nullOnDelete();
            $table->string('package_code', 40)->nullable()->index();

            // Detail aktivitas dan perubahan data
            $table->string('action', 60)->index();
            $table->string('target_label');
            $table->text('reason');
            $table->string('result_status', 30)->default('berhasil');
            $table->string('source_ref')->nullable();
            $table->json('changes')->nullable();

            // Metadata waktu dan alamat IP
            $table->string('ip_address', 45)->nullable();
            $table->dateTime('occurred_at')->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
