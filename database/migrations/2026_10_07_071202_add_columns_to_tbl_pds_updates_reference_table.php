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
        Schema::table('tblPDSUpdatesReference', function (Blueprint $table) {
            $table->renameColumn('id', 'ID');
            $table->string('Controlno', 50)->nullable();
            $table->string('Name', 100)->nullable();
            $table->string('Address', 200)->nullable();
            $table->string('Telno', 50)->nullable();
            $table->string('status', 50)->nullable();
            $table->string('remarks', 50)->nullable();
            $table->string('img', 50)->nullable();
            $table->date('RequestDate')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tblPDSUpdatesReference', function (Blueprint $table) {
            $table->renameColumn('ID', 'id');
            $table->dropColumn([
                'Controlno',
                'Name',
                'Address',
                'Telno',
                'status',
                'remarks',
                'img',
                'RequestDate',
            ]);
        });
    }
};
