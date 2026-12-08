<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_batch_id')->constrained()->cascadeOnDelete();
            $table->string('qr_token', 80)->unique();
            $table->string('status')->default('active');
            $table->string('discount_type')->default('none');
            $table->decimal('discount_value', 12, 2)->default(0);
            $table->date('enrolled_on');
            $table->timestamps();

            $table->unique(['student_id', 'class_batch_id']);
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
