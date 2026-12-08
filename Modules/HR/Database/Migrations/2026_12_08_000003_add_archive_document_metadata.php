<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_archive_documents', function (Blueprint $table) {
            $table->date('document_date')->nullable();
            $table->text('description')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('employee_archive_documents', function (Blueprint $table) {
            $table->dropColumn(['document_date', 'description']);
        });
    }
};
