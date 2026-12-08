<?php

namespace App\Http\Controllers\Api;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Resources\FeePaymentResource;
use App\Models\Attendance;
use App\Models\Commission;
use App\Models\FeePayment;
use App\Models\FeeShare;
use App\Models\Student;
use App\Support\FeeMath;
use App\Support\FeePosition;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request, FeePosition $position): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->managesInstitute() || $user->isTeacher(), 403, 'You cannot view these reports.');

        $month = $position->forMonth(now(), $user);
        $start = now()->startOfMonth();

        $payments = FeePayment::query()
            ->whereDate('paid_on', '>=', $start->toDateString())
            ->when($user->isTeacher(), fn ($query) => $query->whereHas(
                'classBatch',
                fn ($class) => $class->where('teacher_id', $user->id),
            ));

        $byMethod = (clone $payments)
            ->selectRaw('method, SUM(amount) as total')
            ->groupBy('method')
            ->get()
            ->map(fn ($row): array => [
                'method' => $row->method->value,
                'amount' => FeeMath::money($row->total),
            ])
            ->values();

        return response()->json([
            'month' => now()->format('Y-m'),
            'label' => now()->format('F Y'),
            'attendance_rate' => $month['attendance_rate'],
            'income' => FeeMath::money((clone $payments)->sum('amount')),
            'expected' => $month['expected'],
            'collected_class_fees' => $month['collected_class_fees'],
            'arrears' => $month['arrears'],
            'students' => Student::query()->visibleTo($user)->where('status', 'active')->count(),
            'new_students' => Student::query()->visibleTo($user)->where('created_at', '>=', $start)->count(),
            'teacher_share' => FeeMath::money(
                FeeShare::query()
                    ->paidBetween($start->toDateString(), now()->toDateString())
                    ->when($user->isTeacher(), fn ($query) => $query->where('teacher_id', $user->id))
                    ->sum('teacher_amount'),
            ),
            'institute_net' => $user->managesInstitute()
                ? FeeMath::money(FeeShare::query()->paidBetween($start->toDateString(), now()->toDateString())->sum('institute_net'))
                : null,
            'commission' => $user->managesInstitute()
                ? FeeMath::money(Commission::query()->whereDate('created_at', '>=', $start->toDateString())->sum('commission_amount'))
                : null,
            'income_by_method' => $byMethod,
            'arrears_list' => $month['rows'],
            'classes' => $month['classes'],
        ]);
    }

    public function dayEnd(Request $request): JsonResponse
    {
        abort_unless($request->user()?->handlesDesk(), 403, 'You cannot view the day-end report.');

        $date = $request->date('date')?->toDateString() ?? now()->toDateString();
        $payments = FeePayment::query()
            ->with(['student', 'classBatch', 'share'])
            ->whereDate('paid_on', $date)
            ->orderBy('id')
            ->get();

        $byMethod = collect(PaymentMethod::cases())->map(function (PaymentMethod $method) use ($payments): array {
            $cents = $payments
                ->filter(fn (FeePayment $payment): bool => $payment->method === $method)
                ->sum(fn (FeePayment $payment): int => FeeMath::cents($payment->amount));

            return [
                'method' => $method->value,
                'amount' => FeeMath::fromCents($cents),
            ];
        })->values();

        return response()->json([
            'date' => $date,
            'attendance' => Attendance::query()->whereDate('attended_on', $date)->count(),
            'total' => FeeMath::fromCents($payments->sum(fn (FeePayment $payment): int => FeeMath::cents($payment->amount))),
            'by_method' => $byMethod,
            'payments' => FeePaymentResource::collection($payments)->resolve(),
        ]);
    }
}
