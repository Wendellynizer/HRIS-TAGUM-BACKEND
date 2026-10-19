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
        Schema::create('tblReportTemplate', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('tblHrisUser')->cascadeOnDelete();
            $table->string('name', 100);
            $table->json('columns');
            $table->json('filters')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tblReportTemplate');
    }
};
