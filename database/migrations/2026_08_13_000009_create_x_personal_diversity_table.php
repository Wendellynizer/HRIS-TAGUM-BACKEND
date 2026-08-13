<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('xPersonalDiversity', function (Blueprint $table) {
            $table->id();
            $table->string('controlno')->index();
            $table->string('Religion')->nullable();
            $table->string('ethnicity')->nullable();
            $table->string('indigenousGroup')->nullable();
            $table->string('PWD')->nullable();
            $table->string('SoloParent')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('xPersonalDiversity');
    }
};
