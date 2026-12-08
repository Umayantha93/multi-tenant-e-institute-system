<?php

namespace App\Actions;

use App\Enums\AttendanceMethod;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\TenantContext;

class MarkAttendance
{
    public function __construct(private TenantContext $tenants) {}

    /**
     * @return array{attendance: Attendance, already_recorded: bool}
     */
    public function handle(Enrollment $enrollment, User $marker, AttendanceMethod $method, ?string $attendedOn = null): array
    {
        $date = $attendedOn ?? now()->toDateString();

        $existing = Attendance::query()
            ->where('enrollment_id', $enrollment->id)
            ->whereDate('attended_on', $date)
            ->first();

        if ($existing) {
            return [
                'attendance' => $existing->load(['student', 'classBatch']),
                'already_recorded' => true,
            ];
        }

        $attendance = Attendance::query()->create([
            'tenant_id' => $this->tenants->tenantId ?? $enrollment->tenant_id,
            'enrollment_id' => $enrollment->id,
            'class_batch_id' => $enrollment->class_batch_id,
            'student_id' => $enrollment->student_id,
            'marked_by' => $marker->id,
            'attended_on' => $date,
            'marked_at' => now(),
            'method' => $method,
        ]);

        return [
            'attendance' => $attendance->load(['student', 'classBatch']),
            'already_recorded' => false,
        ];
    }
}
