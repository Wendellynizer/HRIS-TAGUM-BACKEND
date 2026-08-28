<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ymunicipality', function (Blueprint $table) {
            $table->id('municipality_id');
            $table->unsignedBigInteger('province_id')->nullable()->index();
            $table->string('municipality_name', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ymunicipality');
    }
};
