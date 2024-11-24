<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
{
    Schema::table('meter_readings', function (Blueprint $table) {
        $table->integer('synced')->default(0);
        $table->timestamp('synced_on')->nullable()->default(null); // Allow NULL values
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('meter_readings', function (Blueprint $table) {
            //
        });
    }
};
