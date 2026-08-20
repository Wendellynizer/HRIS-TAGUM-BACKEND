<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('xEducation', function (Blueprint $table) {
            $table->id('PMID');
            $table->string('ControlNo')->index();
            $table->string('Education')->nullable();
            $table->string('School')->nullable();
            $table->string('Codes')->nullable();
            $table->string('Degree')->nullable();
            $table->unsignedInteger('NumUnits')->nullable();
            $table->string('YearLevel')->nullable();
            $table->string('DateAttend')->nullable();
            $table->string('Honors')->nullable();
            $table->string('Graduated')->nullable();
            $table->string('Orders')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('xEducation');
    }
};
