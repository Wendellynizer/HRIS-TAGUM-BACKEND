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
        Schema::table('tblPDSUpdatesOrganization', function (Blueprint $table) {
            $table->renameColumn('id', 'ID');
            $table->string('Controlno', 50)->nullable();
            $table->string('Organization', 200)->nullable();
            $table->string('status', 50)->nullable();
            $table->string('Img', 50)->nullable();
            $table->string('remarks', 50)->nullable();
            $table->date('RequestDate')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tblPDSUpdatesOrganization', function (Blueprint $table) {
            $table->renameColumn('ID', 'id');
            $table->dropColumn([
                'Controlno',
                'Organization',
                'status',
                'Img',
                'remarks',
                'RequestDate',
            ]);
        });
    }
};
