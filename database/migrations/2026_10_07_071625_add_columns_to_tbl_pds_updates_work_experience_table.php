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
        Schema::table('tblPDSUpdatesWorkExperience', function (Blueprint $table) {
            $table->renameColumn('id', 'ID');
            $table->string('controlno', 50)->nullable();
            $table->date('Wfrom')->nullable();
            $table->date('Wto')->nullable();
            $table->string('Wposition', 100)->nullable();
            $table->string('Wcompany', 200)->nullable();
            $table->float('Wsalary')->nullable();
            $table->string('Wgrade', 50)->nullable();
            $table->string('wstatus', 50)->nullable();
            $table->string('Wgov', 50)->nullable();
            $table->string('status', 50)->nullable();
            $table->string('img', 200)->nullable();
            $table->string('remarks', 200)->nullable();
            $table->date('RequestDate')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tblPDSUpdatesWorkExperience', function (Blueprint $table) {
            $table->renameColumn('ID', 'id');
            $table->dropColumn([
                'controlno',
                'Wfrom',
                'Wto',
                'Wposition',
                'Wcompany',
                'Wsalary',
                'Wgrade',
                'wstatus',
                'Wgov',
                'status',
                'img',
                'remarks',
                'RequestDate',
            ]);
        });
    }
};
