<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('xExperience', function (Blueprint $table) {
            $table->id('ID');
            $table->string('CONTROLNO')->index();
            $table->date('WFrom')->nullable();
            $table->date('WTo')->nullable();
            $table->string('WPosition')->nullable();
            $table->string('WCompany')->nullable();
            $table->string('WSalary')->nullable();
            $table->string('WGrade')->nullable();
            $table->string('Status')->nullable();
            $table->string('WGov')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('xExperience');
    }
};
