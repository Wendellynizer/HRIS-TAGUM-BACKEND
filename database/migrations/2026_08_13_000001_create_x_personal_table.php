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
        Schema::create('xPersonal', function (Blueprint $table) {
            $table->id('PMID');
            $table->string('ControlNo')->unique();
            $table->string('Surname')->nullable();
            $table->string('Firstname')->nullable();
            $table->string('Middlename')->nullable();
            $table->string('Sex')->nullable();
            $table->string('CivilStatus')->nullable();
            $table->string('MaidenName')->nullable();
            $table->string('SpouseName')->nullable();
            $table->string('Occupation')->nullable();
            $table->string('TINNo')->nullable();
            $table->string('GSISNo')->nullable();
            $table->string('PAGIBIGNo')->nullable();
            $table->string('SSSNo')->nullable();
            $table->string('PHEALTHNo')->nullable();
            $table->string('Citizenship')->nullable();
            $table->string('Religion')->nullable();
            $table->date('BirthDate')->nullable();
            $table->string('BirthPlace')->nullable();
            $table->decimal('Heights', 5, 2)->nullable();
            $table->decimal('Weights', 5, 2)->nullable();
            $table->string('BloodType')->nullable();
            $table->text('Address')->nullable();
            $table->string('TelNo')->nullable();
            $table->string('FatherName')->nullable();
            $table->date('FatherBirth')->nullable();
            $table->string('MotherName')->nullable();
            $table->date('MotherBirth')->nullable();
            $table->text('Skills')->nullable();
            $table->text('Qualifications')->nullable();
            $table->string('Q1')->nullable();
            $table->string('R11')->nullable();
            $table->string('Q11')->nullable();
            $table->string('R1')->nullable();
            $table->string('Q2')->nullable();
            $table->string('Q22')->nullable();
            $table->string('R2')->nullable();
            $table->string('Q3')->nullable();
            $table->string('R3')->nullable();
            $table->string('Q4')->nullable();
            $table->string('R4')->nullable();
            $table->string('Q5')->nullable();
            $table->string('R5')->nullable();
            $table->string('Q6')->nullable();
            $table->string('R6')->nullable();
            $table->string('Q7')->nullable();
            $table->string('R7')->nullable();
            $table->string('Tax')->nullable();
            $table->string('IssuedAt')->nullable();
            $table->dateTime('IssuedOn')->nullable();
            $table->dateTime('DateAccom')->nullable();
            $table->string('Pics')->nullable();
            $table->index('ControlNo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('xPersonal');
    }
};
