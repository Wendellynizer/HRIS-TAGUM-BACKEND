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
        Schema::table('tblServiceChangeRequest', function (Blueprint $table) {
            $table->foreignId('requested_by')->constrained('tblHrisUser');
            $table->foreignId('reviewed_by')->nullable()->constrained('tblHrisUser');
            $table->timestamp('reviewed_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tblServiceChangeRequest', function (Blueprint $table) {
            $table->dropColumn(['requested_by', 'reviewed_by', 'reviewed_at']);
        });
    }
};
