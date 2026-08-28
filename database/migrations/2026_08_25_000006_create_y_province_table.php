<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('yprovince', function (Blueprint $table) {
            $table->id('province_id');
            $table->unsignedBigInteger('region_id')->nullable()->index();
            $table->string('province_name', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('yprovince');
    }
};
