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
        Schema::table('tblPDSUpdates', function (Blueprint $table) {
            $table->renameColumn('requestDate', 'RequestDate');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tblPDSUpdates', function (Blueprint $table) {
            $table->renameColumn('RequestDate', 'requestDate');
        });
    }
};
