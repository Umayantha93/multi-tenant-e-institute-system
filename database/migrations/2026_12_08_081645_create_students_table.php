<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('admission_number');
            $table->string('full_name');
            $table->string('phone')->nullable();
            $table->string('parent_name');
            $table->string('parent_phone');
            $table->string('grade');
            $table->string('school')->nullable();
            $table->string('address')->nullable();
            $table->string('status')->default('active');
            $table->string('portal_token', 80)->unique();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'admission_number']);
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
