<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seat_pi_launchpad_notes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('character_id');
            $table->unsignedBigInteger('planet_id');
            $table->unsignedBigInteger('pin_id');
            $table->string('label', 100)->nullable();
            $table->string('role', 20)->default('unassigned');
            $table->text('materials')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'character_id', 'planet_id', 'pin_id'], 'seat_pi_launchpad_notes_unique');
            $table->index(['character_id', 'planet_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seat_pi_launchpad_notes');
    }
};
