<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('xContractual', function (Blueprint $table) {
            $table->id('PMID');
            $table->string('PlantCode', 50)->nullable();
            $table->string('OffCode', 50)->nullable();
            $table->string('Office', 100)->nullable();
            $table->string('DivCode', 50)->nullable();
            $table->string('Divisions', 100)->nullable();
            $table->string('SecCode', 50)->nullable();
            $table->string('Sections', 100)->nullable();
            $table->string('FundCode', 50)->nullable();
            $table->string('Funds', 100)->nullable();
            $table->string('HRM', 100)->nullable();
            $table->string('Mayor', 100)->nullable();
            $table->string('Head1', 100)->nullable();
            $table->string('Head2', 100)->nullable();
            $table->dateTime('DateIssued')->nullable();
            $table->dateTime('DateIssued2')->nullable();
            $table->dateTime('DatePrepared')->nullable();
            $table->string('Remarks', 200)->nullable();
            $table->string('Heading', 200)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('xContractual');
    }
};
