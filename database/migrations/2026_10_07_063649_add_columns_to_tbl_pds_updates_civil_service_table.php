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
        Schema::table('tblPDSUpdatesCivilService', function (Blueprint $table) {
            $table->renameColumn('id', 'ID');
            $table->string('ControlNo');
            $table->string('Codes');
            $table->string('CivilServe');
            $table->string('Dates');
            $table->float('Rates');
            $table->string('Place');
            $table->string('Lnumber')->default('');
            $table->date('Ldate');
            $table->string('status', 50);
            $table->string('img');
            $table->text('remarks')->default('');
            $table->date('RequestDate')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tblPDSUpdatesCivilService', function (Blueprint $table) {
            $table->renameColumn('ID', 'id');
            $table->dropColumn([
                'ControlNo',
                'Codes',
                'CivilServe',
                'Dates',
                'Rates',
                'Place',
                'Lnumber',
                'Ldate',
                'status',
                'img',
                'remarks',
                'RequestDate',
            ]);
        });
    }
};
