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
        if (!Schema::hasColumn('pelaporans', 'titik_koordinat')) {
            Schema::table('pelaporans', function (Blueprint $table) {
                $table->string('titik_koordinat')->nullable()->after('judul');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('pelaporans', 'titik_koordinat')) {
            Schema::table('pelaporans', function (Blueprint $table) {
                $table->dropColumn('titik_koordinat');
            });
        }
    }
};
