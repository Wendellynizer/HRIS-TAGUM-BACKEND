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
        Schema::create('tblHrisUserAccess', function (Blueprint $table) {
            $table->id();
            $table->integer('module_id')->index();
            $table->foreignId('user_id')->constrained('tblHrisUser')->cascadeOnDelete();
            $table->boolean('tview')->default(false);
            $table->boolean('tadd')->default(false);
            $table->boolean('tedit')->default(false);
            $table->boolean('tdelete')->default(false);
            $table->boolean('tprint')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'module_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tblHrisUserAccess');
    }
};
