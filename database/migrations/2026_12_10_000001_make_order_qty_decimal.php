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
        Schema::table('sales_order_details', function (Blueprint $table) {
            $table->decimal('qty', 10, 1)->default(0)->change();
        });

        Schema::table('delivery_order_details', function (Blueprint $table) {
            $table->decimal('qty', 10, 1)->unsigned()->default(0)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales_order_details', function (Blueprint $table) {
            $table->integer('qty')->default(0)->change();
        });

        Schema::table('delivery_order_details', function (Blueprint $table) {
            $table->unsignedInteger('qty')->default(0)->change();
        });
    }
};
