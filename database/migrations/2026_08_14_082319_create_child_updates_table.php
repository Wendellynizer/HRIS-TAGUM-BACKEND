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
        Schema::create('tblPDSUpdatesChild', function (Blueprint $table) {
            $table->id('ID');
            $table->string('Controlno', 50);
            $table->string('ChildName', 200);
            $table->date('Birthdate');
            $table->string('type', 50);
            $table->string('status', 50);
            $table->string('img ', 200);
            $table->date('RequestDate');
            $table->string('remarks', 200);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tblPDSUpdatesChild');
    }
};
