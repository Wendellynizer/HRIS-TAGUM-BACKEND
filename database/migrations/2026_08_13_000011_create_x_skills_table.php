<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('xSkills', function (Blueprint $table) {
            $table->id('ID');
            $table->string('ControlNo')->index();
            $table->string('Skills')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('xSkills');
    }
};
