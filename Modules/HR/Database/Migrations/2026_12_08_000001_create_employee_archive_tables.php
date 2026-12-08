<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_archive_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('birth_certificate_serial', 100)->nullable();
            $table->string('national_card_serial', 100)->nullable();
            $table->string('birth_place', 150)->nullable();
            $table->string('birth_issue_place', 150)->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->date('marriage_date')->nullable();
            $table->date('divorce_date')->nullable();
            $table->timestamps();
        });

        Schema::create('employee_archive_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('relative_id')->nullable()->constrained('employee_relatives')->cascadeOnDelete();
            $table->string('document_type', 60);
            $table->string('original_name');
            $table->string('disk_path');
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('size');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['user_id', 'document_type']);
        });

        Schema::table('employee_relatives', function (Blueprint $table) {
            $table->string('birth_place', 150)->nullable();
            $table->string('birth_issue_place', 150)->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->date('marriage_date')->nullable();
            $table->date('divorce_date')->nullable();
            $table->date('child_birth_date')->nullable();
            $table->date('death_date')->nullable();
            $table->boolean('archive_dependent_active')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('employee_relatives', function (Blueprint $table) {
            $table->dropColumn([
                'birth_place', 'birth_issue_place', 'phone', 'address', 'marriage_date',
                'divorce_date', 'child_birth_date', 'death_date', 'archive_dependent_active',
            ]);
        });
        Schema::dropIfExists('employee_archive_documents');
        Schema::dropIfExists('employee_archive_profiles');
    }
};
