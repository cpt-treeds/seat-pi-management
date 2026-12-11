<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('seat_pi_characters', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('character_id')->unique();
            $table->string('character_name');
            $table->unsignedBigInteger('corporation_id')->index();
            $table->string('corporation_name')->nullable();
            $table->unsignedBigInteger('alliance_id')->nullable()->index();
            $table->string('alliance_name')->nullable();
            $table->boolean('opted_in')->default(true);
            $table->timestamp('last_synced_at')->nullable();
            $table->text('sync_error')->nullable();
            $table->timestamps();
        });

        Schema::create('seat_pi_planets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('character_id')->index();
            $table->unsignedBigInteger('corporation_id')->index();
            $table->unsignedBigInteger('alliance_id')->nullable()->index();
            $table->unsignedBigInteger('planet_id');
            $table->unsignedBigInteger('solar_system_id')->nullable()->index();
            $table->string('planet_type')->nullable();
            $table->unsignedTinyInteger('upgrade_level')->nullable();
            $table->unsignedSmallInteger('num_pins')->nullable();
            $table->unsignedBigInteger('owner_id')->nullable();
            $table->boolean('is_present')->default(true);
            $table->timestamp('last_update')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->json('layout')->nullable();
            $table->timestamps();
            $table->unique(['character_id', 'planet_id']);
        });

        Schema::create('seat_pi_types', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('type_id')->unique();
            $table->string('type_name');
            $table->enum('tier', ['P0', 'P1', 'P2', 'P3', 'P4'])->nullable();
            $table->timestamps();
        });

        Schema::create('seat_pi_stock_ledger', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('character_id')->index();
            $table->unsignedBigInteger('planet_id')->index();
            $table->unsignedBigInteger('type_id')->index();
            $table->bigInteger('quantity_delta');
            $table->string('source')->default('manual');
            $table->string('reference')->nullable();
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->timestamp('recorded_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('seat_pi_market_prices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('type_id')->unique();
            $table->decimal('adjusted_price', 20, 2)->nullable();
            $table->decimal('average_price', 20, 2)->nullable();
            $table->timestamp('price_updated_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seat_pi_market_prices');
        Schema::dropIfExists('seat_pi_stock_ledger');
        Schema::dropIfExists('seat_pi_types');
        Schema::dropIfExists('seat_pi_planets');
        Schema::dropIfExists('seat_pi_characters');
    }
};
