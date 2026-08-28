<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ySalary', function (Blueprint $table) {
            $table->id('PMID');
            $table->string('Grade', 50)->nullable();
            $table->integer('Step')->nullable();
            $table->double('Rate')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ySalary');
    }
};
