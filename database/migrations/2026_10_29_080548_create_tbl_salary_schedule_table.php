<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tblSalarySchedule', function (Blueprint $table) {
            $table->id('ID');
            $table->string('Status', 255)->nullable();
            $table->string('Grade', 255)->nullable();
            $table->string('Steps', 50)->nullable();
            $table->decimal('Salary', 18, 2)->default(0.00);
            $table->smallInteger('Tranche')->nullable();
            $table->date('EffectivityDate')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tblSalarySchedule');
    }
};

