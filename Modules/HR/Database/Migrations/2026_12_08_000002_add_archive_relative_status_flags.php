<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_relatives', function (Blueprint $table) {
            $table->boolean('archive_is_divorced')->default(false);
            $table->boolean('archive_is_deceased')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('employee_relatives', function (Blueprint $table) {
            $table->dropColumn(['archive_is_divorced', 'archive_is_deceased']);
        });
    }
};
