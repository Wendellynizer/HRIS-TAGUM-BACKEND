<?php

use App\Enums\ApprovalStatus;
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
        Schema::create('tblPDSUpdates', function (Blueprint $table) {
            $table->id('ID');
            $table->string('ControlNo', 50)->nullable()->index();
            $table->string('type', 50)->nullable();
            $table->string('col', 50);
            $table->string('label', 200)->nullable();
            $table->string('Dfrom', 200)->nullable();
            $table->string('Dto', 200)->nullable();
            $table->string('status', 50)->default(ApprovalStatus::Pending->value);
            $table->string('sessionID', 100)->nullable();
            $table->text('remarks')->nullable();
            $table->date('requestDate');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tblPDSUpdates');
    }
};
