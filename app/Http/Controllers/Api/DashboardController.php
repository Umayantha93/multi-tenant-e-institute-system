<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ClassBatchResource;
use App\Http\Resources\FeePaymentResource;
use App\Http\Resources\TenantResource;
use App\Models\Attendance;
use App\Models\ClassBatch;
use App\Models\Commission;
use App\Models\FeePayment;
use App\Models\FeeShare;
use App\Models\Student;
use App\Support\ClassSchedule;
use App\Support\FeeMath;
use App\Support\FeePosition;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, FeePosition $position): JsonResponse
    {
        $user = $request->user();
        $month = $position->forMonth(now(), $user);
        $today = now()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();

        $payments = FeePayment::query()->when(
            $user->isTeacher(),
            fn ($query) => $query->whereHas('classBatch', fn ($class) => $class->where('teacher_id', $user->id)),
        );

        $todayClasses = ClassBatch::query()
            ->visibleTo($user)
            ->where('status', 'active')
            ->with('teacher')
            ->orderBy('start_time')
            ->get()
            ->filter(fn (ClassBatch $class): bool => ClassSchedule::meetsOn($class->schedule_days ?? [], now()))
            ->values();

        $recentPayments = $user->handlesDesk()
            ? FeePayment::query()->with(['student', 'classBatch'])->latest('paid_on')->latest('id')->limit(6)->get()
            : collect();

        return response()->json([
            'role' => $user->role->value,
            'institute' => (new TenantResource($user->tenant))->resolve(),
            'students' => Student::query()->visibleTo($user)->where('status', 'active')->count(),
            'classes' => ClassBatch::query()->visibleTo($user)->where('status', 'active')->count(),
            'today_attendance' => Attendance::query()
                ->whereDate('attended_on', $today)
                ->when($user->isTeacher(), fn ($query) => $query->whereHas('classBatch', fn ($class) => $class->where('teacher_id', $user->id)))
                ->count(),
            'income_today' => FeeMath::money((clone $payments)->whereDate('paid_on', $today)->sum('amount')),
            'income_month' => $user->isTeacher()
                ? $month['collected_class_fees']
                : FeeMath::money((clone $payments)->whereDate('paid_on', '>=', $monthStart)->sum('amount')),
            'arrears' => $month['arrears'],
            'attendance_rate' => $month['attendance_rate'],
            'teacher_share_month' => FeeMath::money(
                FeeShare::query()
                    ->paidBetween($monthStart, $today)
                    ->when($user->isTeacher(), fn ($query) => $query->where('teacher_id', $user->id))
                    ->sum('teacher_amount'),
            ),
            'institute_net_month' => $user->managesInstitute()
                ? FeeMath::money(FeeShare::query()->paidBetween($monthStart, $today)->sum('institute_net'))
                : null,
            'commission_month' => $user->managesInstitute()
                ? FeeMath::money(Commission::query()->whereDate('created_at', '>=', $monthStart)->sum('commission_amount'))
                : null,
            'today_classes' => ClassBatchResource::collection($todayClasses)->resolve(),
            'recent_payments' => FeePaymentResource::collection($recentPayments)->resolve(),
        ]);
    }
}
