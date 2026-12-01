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
        Schema::table('tblSalarySchedule', function (Blueprint $table) {
            $table->smallInteger('Tranche')->nullable();
            $table->date('EffectivityDate')->nullable();
            $table->text('IssuanceReference')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tblSalarySchedule', function (Blueprint $table) {
            $table->dropColumn(['Tranche', 'EffectivityDate', 'IssuanceReference']);
        });
    }
};

