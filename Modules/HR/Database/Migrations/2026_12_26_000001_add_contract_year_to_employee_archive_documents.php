<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_archive_documents', function (Blueprint $table) {
            $table->unsignedSmallInteger('contract_year')->nullable()->after('document_type');
            $table->index(['user_id', 'document_type', 'contract_year'], 'archive_contract_year_idx');
        });
    }

    public function down(): void
    {
        Schema::table('employee_archive_documents', function (Blueprint $table) {
            $table->dropIndex('archive_contract_year_idx');
            $table->dropColumn('contract_year');
        });
    }
};
