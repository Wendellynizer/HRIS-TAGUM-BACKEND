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
        Schema::create('tblServiceChangeRequest', function (Blueprint $table) {
            $table->id();
            $table->string('control_no')->index();
            $table->foreignId('service_id')->nullable()->constrained('xService', 'PMID')->nullOnDelete();
            $table->string('type');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('status');
            $table->string('remarks')->nullable();
            $table->foreignId('requested_by')->constrained('tblHrisUser');
            $table->foreignId('reviewed_by')->nullable()->constrained('tblHrisUser');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tblServiceChangeRequest');
    }
};
