<?php

namespace App\Http\Controllers\Api;

use App\Enums\FeeCadence;
use App\Enums\FeeKind;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\FeePayment;
use App\Models\Student;
use App\Support\FeeMath;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;

class PortalController extends Controller
{
    public function show(string $token, TenantContext $context): JsonResponse
    {
        $payload = $context->unscoped(function () use ($token): array {
            $student = Student::query()
                ->where('portal_token', $token)
                ->where('status', 'active')
                ->with([
                    'tenant',
                    'enrollments' => fn ($query) => $query->where('status', 'active')->with('classBatch'),
                ])
                ->firstOrFail();

            $start = now()->startOfMonth()->toDateString();
            $end = now()->toDateString();

            $paid = FeePayment::query()
                ->where('student_id', $student->id)
                ->where('fee_kind', FeeKind::ClassFee)
                ->whereDate('paid_on', '>=', $start)
                ->whereDate('paid_on', '<=', $end)
                ->whereNotNull('enrollment_id')
                ->groupBy('enrollment_id')
                ->selectRaw('enrollment_id, SUM(amount) as paid')
                ->pluck('paid', 'enrollment_id');

            $enrollmentIds = $student->enrollments->pluck('id');

            $sessions = $enrollmentIds->isEmpty()
                ? collect()
                : Attendance::query()
                    ->whereIn('enrollment_id', $enrollmentIds)
                    ->whereDate('attended_on', '>=', $start)
                    ->whereDate('attended_on', '<=', $end)
                    ->groupBy('enrollment_id')
                    ->selectRaw('enrollment_id, COUNT(*) as sessions')
                    ->pluck('sessions', 'enrollment_id');

            $classes = $student->enrollments->map(function ($enrollment) use ($paid, $sessions): array {
                $unit = $enrollment->expectedFee();
                $sessionCount = (int) ($sessions[$enrollment->id] ?? 0);
                $expected = $enrollment->classBatch->fee_cadence === FeeCadence::PerSession
                    ? FeeMath::mul($unit, $sessionCount)
                    : $unit;
                $paidAmount = FeeMath::money($paid[$enrollment->id] ?? 0);
                $class = $enrollment->classBatch;

                return [
                    'name' => $class->name,
                    'subject' => $class->subject,
                    'grade' => $class->grade,
                    'schedule_days' => $class->schedule_days ?? [],
                    'start_time' => $class->start_time,
                    'end_time' => $class->end_time,
                    'location' => $class->location,
                    'fee_cadence' => $class->fee_cadence?->value,
                    'expected' => $expected,
                    'paid' => $paidAmount,
                    'balance' => FeeMath::clampZero(FeeMath::sub($expected, $paidAmount)),
                    'sessions_this_month' => $sessionCount,
                ];
            })->values();

            $attendance = Attendance::query()
                ->where('student_id', $student->id)
                ->with('classBatch')
                ->whereDate('attended_on', '>=', now()->subDays(30)->toDateString())
                ->latest('attended_on')
                ->limit(20)
                ->get()
                ->map(fn (Attendance $record): array => [
                    'date' => $record->attended_on->toDateString(),
                    'class' => $record->classBatch?->name,
                ])
                ->values();

            return [
                'student' => [
                    'full_name' => $student->full_name,
                    'admission_number' => $student->admission_number,
                    'grade' => $student->grade,
                    'school' => $student->school,
                ],
                'institute' => [
                    'name' => $student->tenant->name,
                    'phone' => $student->tenant->phone,
                    'city' => $student->tenant->city,
                    'brand_color' => $student->tenant->brand_color,
                ],
                'month' => now()->format('F Y'),
                'classes' => $classes,
                'attendance' => $attendance,
            ];
        });

        return response()->json($payload);
    }
}
