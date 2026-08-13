<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('xTrainings', function (Blueprint $table) {
            $table->id('PMID');
            $table->string('ControlNo')->index();
            $table->string('Training')->nullable();
            $table->string('Dates')->nullable();
            $table->string('NumHours')->nullable();
            $table->string('Conductor')->nullable();
            $table->date('DateFrom')->nullable();
            $table->date('DateTo')->nullable();
            $table->string('type')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('xTrainings');
    }
};
