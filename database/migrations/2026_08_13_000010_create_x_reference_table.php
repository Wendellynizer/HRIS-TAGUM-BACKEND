<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('xReference', function (Blueprint $table) {
            $table->id('PMID');
            $table->string('ControlNo')->index();
            $table->string('Names')->nullable();
            $table->text('Address')->nullable();
            $table->string('TelNo')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('xReference');
    }
};
