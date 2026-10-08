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
        Schema::table('tblPDSUpdatesVoluntary', function (Blueprint $table) {
            $table->renameColumn('id', 'ID');
            $table->string('controlno', 50)->nullable();
            $table->text('Orgname')->nullable();
            $table->date('Datefrom')->nullable();
            $table->date('Dateto')->nullable();
            $table->decimal('Nohours', 18, 0)->nullable();
            $table->text('Orgposition')->nullable();
            $table->string('status', 50)->nullable();
            $table->text('Img')->nullable();
            $table->text('remarks')->nullable();
            $table->date('RequestDate')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tblPDSUpdatesVoluntary', function (Blueprint $table) {
            $table->renameColumn('ID', 'id');
            $table->dropColumn([
                'controlno',
                'Orgname',
                'Datefrom',
                'Dateto',
                'Nohours',
                'Orgposition',
                'status',
                'Img',
                'remarks',
                'RequestDate',
            ]);
        });
    }
};
