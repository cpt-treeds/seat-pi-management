<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('seat_pi_planets', function (Blueprint $table) {
            $table->string('solar_system_name')->nullable()->after('solar_system_id');
        });
    }

    public function down(): void
    {
        Schema::table('seat_pi_planets', function (Blueprint $table) {
            $table->dropColumn('solar_system_name');
        });
    }
};
