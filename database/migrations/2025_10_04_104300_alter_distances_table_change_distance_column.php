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
        Schema::table('distances', function (Blueprint $table) {
            $table->dropColumn('distance_km');
            $table->integer('distance_m');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('distances', function (Blueprint $table) {
            $table->dropColumn('distance_m');
            $table->decimal('distance_km', 10, 2);
        });
    }
};
