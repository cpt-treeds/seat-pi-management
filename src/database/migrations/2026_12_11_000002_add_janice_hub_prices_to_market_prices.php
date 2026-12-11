<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('seat_pi_market_prices', function (Blueprint $table) {
            $table->decimal('janice_amarr_price', 20, 2)->nullable()->after('average_price');
            $table->decimal('janice_jita_price', 20, 2)->nullable()->after('janice_amarr_price');
        });
    }

    public function down(): void
    {
        Schema::table('seat_pi_market_prices', function (Blueprint $table) {
            $table->dropColumn(['janice_amarr_price', 'janice_jita_price']);
        });
    }
};
