<?php

use App\Support\ClassShare;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->unique()->constrained('fee_payments')->cascadeOnDelete();
            $table->foreignId('class_batch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('base_amount', 12, 2);
            $table->decimal('teacher_percent', 5, 2);
            $table->decimal('teacher_amount', 12, 2);
            $table->decimal('institute_percent', 5, 2);
            $table->decimal('institute_amount', 12, 2);
            $table->decimal('platform_percent', 5, 2);
            $table->decimal('platform_amount', 12, 2);
            $table->decimal('institute_net', 12, 2);
            $table->timestamps();

            $table->index(['tenant_id', 'teacher_id']);
            $table->index(['tenant_id', 'class_batch_id']);
        });

        $now = now();

        DB::table('fee_payments')->where('fee_kind', 'class')->orderBy('id')->lazy()->each(function (object $payment) use ($now): void {
            $class = $payment->class_batch_id
                ? DB::table('class_batches')->where('id', $payment->class_batch_id)->first()
                : null;
            $commission = DB::table('commissions')->where('payment_id', $payment->id)->first();
            $allocation = ClassShare::allocate(
                (string) $payment->amount,
                (string) ($class?->teacher_percent ?? '0'),
                (string) ($class?->institute_percent ?? '100'),
                (string) ($commission?->percent ?? '8'),
            );

            DB::table('fee_shares')->insert([
                'tenant_id' => $payment->tenant_id,
                'payment_id' => $payment->id,
                'class_batch_id' => $class?->id,
                'teacher_id' => $class?->teacher_id,
                'base_amount' => $payment->amount,
                ...$allocation,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_shares');
    }
};
