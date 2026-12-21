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
        Schema::create('tblDocumentGroup', function (Blueprint $table) {
            $table->id();
            $table->string('employee_control_no')->index();
            $table->string('name');
            $table->foreignId('created_by')->constrained('tblHrisUser');
            $table->foreignId('updated_by')->nullable()->constrained('tblHrisUser');
            $table->timestamps();

            $table->unique(['employee_control_no', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tblDocumentGroup');
    }
};
