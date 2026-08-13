<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('xCivilService', function (Blueprint $table) {
            $table->id('PMID');
            $table->string('ControlNo')->index();
            $table->string('Codes')->nullable();
            $table->string('CivilServe')->nullable();
            $table->date('Dates')->nullable();
            $table->string('Rates')->nullable();
            $table->string('Place')->nullable();
            $table->string('LNumber')->nullable();
            $table->date('LDate')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('xCivilService');
    }
};
