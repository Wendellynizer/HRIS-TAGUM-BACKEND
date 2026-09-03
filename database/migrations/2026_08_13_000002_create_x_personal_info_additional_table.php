<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('xPersonalAddt', function (Blueprint $table) {
            $table->id('ID');
            $table->string('ControlNo')->index();
            $table->string('EmailAdd')->nullable();
            $table->string('CellphoneNo')->nullable();
            $table->string('SpouseFirstname')->nullable();
            $table->string('SpouseMiddlename')->nullable();
            $table->string('SpouseEmployer')->nullable();
            $table->text('SpouseEmpAddress')->nullable();
            $table->string('SpouseEmpTel')->nullable();
            $table->string('FatherFirstname')->nullable();
            $table->string('FatherMiddlename')->nullable();
            $table->string('MotherFirstname')->nullable();
            $table->string('MotherMiddlename')->nullable();
            $table->string('IP')->nullable();
            $table->string('IPR')->nullable();
            $table->string('PWD')->nullable();
            $table->string('PWDR')->nullable();
            $table->string('SoloP')->nullable();
            $table->string('SoloPR')->nullable();
            $table->string('Rhouse')->nullable();
            $table->string('Rstreet')->nullable();
            $table->string('Rsubdivision')->nullable();
            $table->string('Rbarangay')->nullable();
            $table->string('Rcity')->nullable();
            $table->string('Rprovince')->nullable();
            $table->string('Rregion')->nullable();
            $table->string('Rzip')->nullable();
            $table->string('Pregion')->nullable();
            $table->string('Phouse')->nullable();
            $table->string('Pstreet')->nullable();
            $table->string('Psubdivision')->nullable();
            $table->string('Pbarangay')->nullable();
            $table->string('Pcity')->nullable();
            $table->string('Pprovince')->nullable();
            $table->string('Pzip')->nullable();
            $table->string('local')->nullable();
            $table->text('localdetails')->nullable();
            $table->string('country')->nullable();
            $table->text('countrydetails')->nullable();
            $table->date('datefiled')->nullable();
            $table->string('gender')->nullable();
            $table->string('citizenshipStatus')->nullable();
            $table->string('birthcountry')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('xPersonalAddt');
    }
};
