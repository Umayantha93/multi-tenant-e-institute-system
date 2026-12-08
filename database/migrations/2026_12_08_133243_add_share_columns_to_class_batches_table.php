<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_batches', function (Blueprint $table) {
            $table->string('format')->default('hall')->after('grade');
            $table->decimal('teacher_percent', 5, 2)->default(60)->after('fee_cadence');
            $table->decimal('institute_percent', 5, 2)->default(40)->after('teacher_percent');
        });
    }

    public function down(): void
    {
        Schema::table('class_batches', function (Blueprint $table) {
            $table->dropColumn(['format', 'teacher_percent', 'institute_percent']);
        });
    }
};
