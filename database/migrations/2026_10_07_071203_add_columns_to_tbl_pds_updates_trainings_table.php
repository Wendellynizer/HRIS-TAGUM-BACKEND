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
        Schema::table('tblPDSUpdatesTrainings', function (Blueprint $table) {
            $table->renameColumn('id', 'ID');
            $table->string('Controlno', 50)->nullable();
            $table->text('Training')->nullable();
            $table->date('Dates')->nullable();
            $table->decimal('NumHours', 18, 0)->nullable();
            $table->string('Conductor', 200)->nullable();
            $table->date('Datefrom')->nullable();
            $table->date('Dateto')->nullable();
            $table->string('type', 50)->nullable();
            $table->string('img', 50)->nullable();
            $table->string('status', 50)->nullable();
            $table->string('remarks', 50)->nullable();
            $table->date('RequestDate')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tblPDSUpdatesTrainings', function (Blueprint $table) {
            $table->renameColumn('ID', 'id');
            $table->dropColumn([
                'Controlno',
                'Training',
                'Dates',
                'NumHours',
                'Conductor',
                'Datefrom',
                'Dateto',
                'type',
                'img',
                'status',
                'remarks',
                'RequestDate',
            ]);
        });
    }
};
