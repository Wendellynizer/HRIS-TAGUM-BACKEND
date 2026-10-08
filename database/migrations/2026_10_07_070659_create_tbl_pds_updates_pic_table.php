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
        Schema::create('tblPDSUpdatesPic', function (Blueprint $table) {
            $table->id('ID');
            $table->string('controlno', 50)->nullable();
            $table->string('img', 50)->nullable();
            $table->string('status', 50)->nullable();
            $table->string('remarks', 50)->nullable();
            $table->date('RequestDate')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tblPDSUpdatesPic');
    }
};
