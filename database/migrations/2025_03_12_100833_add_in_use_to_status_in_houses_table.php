<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        // Update the enum values in the status column
        DB::statement("ALTER TABLE houses MODIFY COLUMN status ENUM('occupied', 'vacant', 'under_maintenance', 'In Use') DEFAULT 'vacant'");
    }

    public function down()
    {
        // Revert the enum values in the status column
        DB::statement("ALTER TABLE houses MODIFY COLUMN status ENUM('occupied', 'vacant', 'under_maintenance') DEFAULT 'vacant'");
    }
};
