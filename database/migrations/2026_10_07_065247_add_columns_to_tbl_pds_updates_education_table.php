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
        Schema::table('tblPDSUpdatesEducation', function (Blueprint $table) {
            $table->renameColumn('id', 'ID');
            $table->string('codes', 50)->nullable();
            $table->string('ControlNo', 50)->nullable();
            $table->string('DateAttend', 50)->nullable();
            $table->string('Education', 200)->nullable();
            $table->string('From', 50)->nullable();
            $table->string('Graduated', 50)->nullable();
            $table->string('Honors', 100)->nullable();
            $table->string('NumUnits', 50)->default('0');
            $table->decimal('Orders', 18, 0)->nullable();
            $table->string('School', 200)->nullable();
            $table->string('To', 50)->nullable();
            $table->string('YearLevel', 50)->nullable();
            $table->string('yeargraduated', 50)->nullable();
            $table->string('status', 50)->nullable();
            $table->string('remarks', 200)->nullable();
            $table->string('img', 200)->nullable();
            $table->string('Degree', 200)->nullable();
            $table->date('RequestDate')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tblPDSUpdatesEducation', function (Blueprint $table) {
            $table->renameColumn('ID', 'id');
            $table->dropColumn([
                'codes',
                'ControlNo',
                'DateAttend',
                'Education',
                'From',
                'Graduated',
                'Honors',
                'NumUnits',
                'Orders',
                'School',
                'To',
                'YearLevel',
                'yeargraduated',
                'status',
                'remarks',
                'img',
                'Degree',
                'RequestDate',
            ]);
        });
    }
};
