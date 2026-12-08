<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->string('phone')->nullable()->after('email');
            $table->string('role')->default('owner')->after('password');
            $table->string('status')->default('active')->after('role');
            $table->string('payout_basis')->nullable()->after('status');
            $table->decimal('payout_rate', 10, 2)->nullable()->after('payout_basis');
            $table->index(['tenant_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'role']);
            $table->dropConstrainedForeignId('tenant_id');
            $table->dropColumn(['phone', 'role', 'status', 'payout_basis', 'payout_rate']);
        });
    }
};
