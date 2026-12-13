<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produks', function (Blueprint $table) {
            $table->string('sku', 32)->nullable()->unique()->after('id');
        });

        // Inline CHECK constraint kompatibel dengan SQLite 3 dan MariaDB 11.4
        DB::statement(
            'ALTER TABLE produks ADD COLUMN diskon_persen INTEGER NOT NULL DEFAULT 0 CHECK (diskon_persen >= 0 AND diskon_persen <= 80)'
        );
    }

    public function down(): void
    {
        Schema::table('produks', function (Blueprint $table) {
            $table->dropUnique(['sku']);
            $table->dropColumn(['sku', 'diskon_persen']);
        });
    }
};
