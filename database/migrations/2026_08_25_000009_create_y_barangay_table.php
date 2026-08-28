<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ybarangay', function (Blueprint $table) {
            $table->id('barangay_id');
            $table->unsignedBigInteger('municipality_id')->nullable()->index();
            $table->string('barangay_name', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ybarangay');
    }
};
