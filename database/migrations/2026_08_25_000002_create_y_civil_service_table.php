<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('yCivilService', function (Blueprint $table) {
            $table->id('PMID');
            $table->string('Codes', 50)->nullable();
            $table->string('Descriptions', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('yCivilService');
    }
};
