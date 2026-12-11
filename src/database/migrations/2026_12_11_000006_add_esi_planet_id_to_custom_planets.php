<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('seat_pi_custom_planets', function (Blueprint $table) {
            $table->unsignedBigInteger('esi_planet_id')->nullable()->after('system_id');
            $table->unique(['system_id', 'esi_planet_id'], 'seat_pi_planets_system_esi_unique');
        });
    }

    public function down(): void
    {
        Schema::table('seat_pi_custom_planets', function (Blueprint $table) {
            $table->dropUnique('seat_pi_planets_system_esi_unique');
            $table->dropColumn('esi_planet_id');
        });
    }
};
