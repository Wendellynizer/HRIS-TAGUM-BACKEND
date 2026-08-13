<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('xChildren', function (Blueprint $table) {
            $table->id('PMID');
            $table->string('ControlNo')->index();
            $table->string('ChildName')->nullable();
            $table->date('BirthDate')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('xChildren');
    }
};
