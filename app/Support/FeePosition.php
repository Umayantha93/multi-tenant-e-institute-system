<?php

namespace App\Support;

use App\Enums\FeeCadence;
use App\Enums\FeeKind;
use App\Models\Attendance;
use App\Models\ClassBatch;
use App\Models\FeePayment;
use App\Models\FeeShare;
use App\Models\User;
use Illuminate\Support\Carbon;

class FeePosition
{
    /**
     * Month-to-date class-fee position for the current tenant.
     *
     * @return array{
     *     expected: string,
     *     collected_class_fees: string,
     *     arrears: string,
     *     attendance_rate: float,
     *     rows: list<array{student_id: int, student_name: string, admission_number: string, parent_phone: string, class_id: int, class_name: string, expected: string, paid: string, balance: string}>,
     *     classes: list<array{id: int, name: string, subject: string, grade: string, format: string|null, teacher: string|null, teacher_percent: string, institute_percent: string, students: int, attendance_rate: float, collected: string, teacher_amount: string, institute_net: string, platform_amount: string}>
     * }
     */
    public function forMonth(Carbon $month, ?User $viewer = null): array
    {
        $start = $month->copy()->startOfMonth();
        $end = $month->isSameMonth(now()) ? now() : $month->copy()->endOfMonth();

        $classes = ClassBatch::query()
            ->with(['teacher', 'enrollments' => function ($query): void {
                $query->where('status', 'active')->with('student');
            }])
            ->when($viewer?->isTeacher(), fn ($query) => $query->where('teacher_id', $viewer->id))
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $enrollmentIds = $classes->flatMap->enrollments->pluck('id');

        $paid = $enrollmentIds->isEmpty()
            ? collect()
            : FeePayment::query()
                ->where('fee_kind', FeeKind::ClassFee)
                ->whereIn('enrollment_id', $enrollmentIds)
                ->whereDate('paid_on', '>=', $start->toDateString())
                ->whereDate('paid_on', '<=', $end->toDateString())
                ->groupBy('enrollment_id')
                ->selectRaw('enrollment_id, SUM(amount) as paid')
                ->pluck('paid', 'enrollment_id');

        $sessions = $enrollmentIds->isEmpty()
            ? collect()
            : Attendance::query()
                ->whereIn('enrollment_id', $enrollmentIds)
                ->whereDate('attended_on', '>=', $start->toDateString())
                ->whereDate('attended_on', '<=', $end->toDateString())
                ->groupBy('enrollment_id')
                ->selectRaw('enrollment_id, COUNT(*) as sessions')
                ->pluck('sessions', 'enrollment_id');

        $shareTotals = $classes->isEmpty()
            ? collect()
            : FeeShare::query()
                ->paidBetween($start->toDateString(), $end->toDateString())
                ->whereIn('class_batch_id', $classes->pluck('id'))
                ->groupBy('class_batch_id')
                ->selectRaw('class_batch_id, SUM(teacher_amount) as teacher_amount, SUM(institute_net) as institute_net, SUM(platform_amount) as platform_amount')
                ->get()
                ->keyBy(fn (FeeShare $share): int => (int) $share->class_batch_id);

        $rows = [];
        $expectedTotal = '0.00';
        $collectedTotal = '0.00';
        $arrearsTotal = '0.00';
        $possible = 0;
        $attended = 0;
        $classSummaries = [];

        foreach ($classes as $class) {
            $scheduled = ClassSchedule::sessionsBetween(
                $class->schedule_days ?? [],
                $start->toDateString(),
                $end->toDateString(),
            );
            $classAttended = 0;
            $classPossible = $scheduled * $class->enrollments->count();
            $classCollected = '0.00';

            foreach ($class->enrollments as $enrollment) {
                $unit = $enrollment->expectedFee();
                $sessionCount = (int) ($sessions[$enrollment->id] ?? 0);
                $expected = $class->fee_cadence === FeeCadence::PerSession
                    ? FeeMath::mul($unit, $sessionCount)
                    : $unit;
                $paidAmount = FeeMath::money($paid[$enrollment->id] ?? '0');
                $balance = FeeMath::clampZero(FeeMath::sub($expected, $paidAmount));

                $expectedTotal = FeeMath::add($expectedTotal, $expected);
                $collectedTotal = FeeMath::add($collectedTotal, $paidAmount);
                $arrearsTotal = FeeMath::add($arrearsTotal, $balance);
                $classCollected = FeeMath::add($classCollected, $paidAmount);
                $classAttended += $sessionCount;

                if (FeeMath::cents($balance) > 0) {
                    $rows[] = [
                        'student_id' => $enrollment->student_id,
                        'student_name' => $enrollment->student->full_name,
                        'admission_number' => $enrollment->student->admission_number,
                        'parent_phone' => $enrollment->student->parent_phone,
                        'class_id' => $class->id,
                        'class_name' => $class->name,
                        'expected' => $expected,
                        'paid' => $paidAmount,
                        'balance' => $balance,
                    ];
                }
            }

            $attended += $classAttended;
            $possible += $classPossible;

            $share = $shareTotals->get($class->id);

            $classSummaries[] = [
                'id' => $class->id,
                'name' => $class->name,
                'subject' => $class->subject,
                'grade' => $class->grade,
                'format' => $class->format?->value,
                'teacher' => $class->teacher?->name,
                'teacher_percent' => (string) $class->teacher_percent,
                'institute_percent' => (string) $class->institute_percent,
                'students' => $class->enrollments->count(),
                'attendance_rate' => $classPossible > 0 ? round($classAttended / $classPossible * 100, 1) : 0,
                'collected' => $classCollected,
                'teacher_amount' => FeeMath::money($share->teacher_amount ?? 0),
                'institute_net' => FeeMath::money($share->institute_net ?? 0),
                'platform_amount' => FeeMath::money($share->platform_amount ?? 0),
            ];
        }

        usort($rows, fn (array $left, array $right): int => FeeMath::cents($right['balance']) <=> FeeMath::cents($left['balance']));

        return [
            'expected' => $expectedTotal,
            'collected_class_fees' => $collectedTotal,
            'arrears' => $arrearsTotal,
            'attendance_rate' => $possible > 0 ? round($attended / $possible * 100, 1) : 0.0,
            'rows' => $rows,
            'classes' => $classSummaries,
        ];
    }
}
