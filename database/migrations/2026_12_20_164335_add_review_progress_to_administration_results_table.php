
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('administration_results', function (Blueprint $table) {

            $table->timestamp('read_at')
                ->nullable()
                ->after('catatan');

            $table->timestamp('review_started_at')
                ->nullable()
                ->after('read_at');

        });
    }

    public function down(): void
    {
        Schema::table('administration_results', function (Blueprint $table) {

            $table->dropColumn([
                'read_at',
                'review_started_at',
            ]);

        });
    }
};
