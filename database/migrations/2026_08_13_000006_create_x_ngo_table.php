<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('xNGO', function (Blueprint $table) {
            $table->id('ID');
            $table->string('CONTROLNO')->index();
            $table->string('OrgName')->nullable();
            $table->date('DateFrom')->nullable();
            $table->date('DateTo')->nullable();
            $table->string('NoHours')->nullable();
            $table->string('OrgPosition')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('xNGO');
    }
};
