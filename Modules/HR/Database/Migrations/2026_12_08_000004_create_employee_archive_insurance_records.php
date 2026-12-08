<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_archive_insurance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('source', 20);
            $table->date('inquiry_date');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->unsignedInteger('duration_days');
            $table->text('notes')->nullable();
            $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['user_id', 'inquiry_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_archive_insurance_records');
    }
};
