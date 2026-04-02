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
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('discount_amount', 14, 2)->default(0)->after('subtotal');
            $table->decimal('cogs_total', 14, 2)->default(0)->after('total');
            $table->decimal('profit', 14, 2)->default(0)->after('cogs_total');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['discount_amount', 'cogs_total', 'profit']);
        });
    }
};
