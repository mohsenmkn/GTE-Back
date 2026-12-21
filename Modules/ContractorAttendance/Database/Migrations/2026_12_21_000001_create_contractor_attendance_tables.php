<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('contractors', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('type', 20)->default('company');
            $table->string('phone', 30)->nullable(); $table->boolean('is_active')->default(true); $table->timestamps();
        });
        Schema::create('contractor_personnel', function (Blueprint $table) {
            $table->id(); $table->foreignId('contractor_id')->constrained('contractors')->cascadeOnDelete();
            $table->string('first_name'); $table->string('last_name'); $table->string('personnel_code', 50)->unique();
            $table->string('mobile', 30); $table->timestamps();
            $table->index(['contractor_id', 'personnel_code']);
        });
    }
    public function down(): void { Schema::dropIfExists('contractor_personnel'); Schema::dropIfExists('contractors'); }
};
