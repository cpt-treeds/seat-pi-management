<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('seat_pi_custom_systems', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('system_name');
            $table->unsignedBigInteger('solar_system_id')->nullable()->index();
            $table->string('region_name')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('seat_pi_custom_planets', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('system_id');
            $table->string('planet_name');
            $table->string('planet_type')->nullable();
            $table->unsignedSmallInteger('planet_number')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('system_id')
                ->references('id')
                ->on('seat_pi_custom_systems')
                ->onDelete('cascade');
            $table->index(['system_id', 'planet_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seat_pi_custom_planets');
        Schema::dropIfExists('seat_pi_custom_systems');
    }
};
