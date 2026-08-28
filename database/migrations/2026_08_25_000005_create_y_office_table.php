<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('yOffice', function (Blueprint $table) {
            $table->id('PMID');
            $table->string('Codes', 50)->nullable();
            $table->string('Descriptions', 200)->nullable();
            $table->string('Abbr', 100)->nullable();
            $table->string('NCode', 50)->nullable();
            $table->boolean('Active')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('yOffice');
    }
};
