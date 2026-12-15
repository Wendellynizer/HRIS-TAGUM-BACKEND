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
        Schema::create('tblEmployeeDocument', function (Blueprint $table) {
            $table->id();
            $table->string('control_no');
            $table->foreignId('document_category_id')->constrained('tblDocumentCategory');
            $table->foreignId('document_group_id')->nullable()->constrained('tblDocumentGroup');
            $table->string('title');
            $table->string('file_name');
            $table->string('file_path');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->foreignId('created_by')->constrained('tblHrisUser');
            $table->foreignId('updated_by')->nullable()->constrained('tblHrisUser');
            $table->timestamps();

            $table->index(['control_no', 'document_category_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tblEmployeeDocument');
    }
};
