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
        Schema::create('xPWD', function (Blueprint $table) {
            $table->id('ID');
            $table->string('Controlno', 20);
            $table->boolean('chronic')->default(0);
            $table->boolean('Psychosocial')->default(0);
            $table->boolean('Orthopedic')->default(0);
            $table->boolean('Communication')->default(0);
            $table->boolean('Learning')->default(0);
            $table->boolean('Mental')->default(0);
            $table->boolean('Visual');
            $table->bigInteger('submission_id')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('p_w_d_s');
    }
};
