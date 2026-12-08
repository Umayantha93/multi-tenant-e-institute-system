<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('city')->nullable();
            $table->string('address')->nullable();
            $table->string('brand_color', 7)->default('#2b88c4');
            $table->string('status')->default('active')->index();
            $table->decimal('onboarding_fee', 12, 2);
            $table->timestamp('onboarding_paid_at')->nullable();
            $table->string('onboarding_method')->nullable();
            $table->string('onboarding_reference')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
