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
        Schema::create('tblHrisDraft', function (Blueprint $table) {
            $table->id();
            $table->string('module')->index();
            $table->string('title')->nullable();
            $table->json('payload');
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('tblHrisUser');
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('tblHrisUser');
            $table->timestamps();

            $table->index(['module', 'updated_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tblHrisDraft');
    }
};
