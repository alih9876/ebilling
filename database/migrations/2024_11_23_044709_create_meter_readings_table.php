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
    Schema::create('meter_readings', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('user_id');
        $table->unsignedBigInteger('house_id');
        $table->string('image'); // Path to the uploaded image
        $table->integer('month');
        $table->integer('year');
        $table->timestamps();

        // Foreign key constraints (optional)
        $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        $table->foreign('house_id')->references('id')->on('houses')->onDelete('cascade'); // Assuming a houses table exists
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('meter_readings');
    }
};
