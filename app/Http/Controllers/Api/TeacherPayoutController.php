<?php

namespace App\Http\Controllers\Api;

use App\Actions\CalculateTeacherPayout;
use App\Enums\PayoutStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\TeacherPayoutResource;
use App\Models\TeacherPayout;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TeacherPayoutController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        abort_unless($user->managesInstitute() || $user->isTeacher(), 403, 'You cannot view payouts.');

        $payouts = TeacherPayout::query()
            ->with('teacher')
            ->when($user->isTeacher(), fn ($query) => $query->where('teacher_id', $user->id))
            ->latest('period_end')
            ->get();

        return TeacherPayoutResource::collection($payouts);
    }

    public function preview(Request $request, CalculateTeacherPayout $calculateTeacherPayout): JsonResponse
    {
        $teacher = $this->teacherFrom($request);

        return response()->json(
            $calculateTeacherPayout->handle($teacher, $request->date('period_start')->toDateString(), $request->date('period_end')->toDateString()),
        );
    }

    public function store(Request $request, CalculateTeacherPayout $calculateTeacherPayout): TeacherPayoutResource
    {
        abort_unless($request->user()?->managesInstitute(), 403, 'Only the institute owner or an admin can do that.');

        $teacher = $this->teacherFrom($request);
        $calculation = $calculateTeacherPayout->handle(
            $teacher,
            $request->date('period_start')->toDateString(),
            $request->date('period_end')->toDateString(),
        );

        $payout = TeacherPayout::query()->create([
            'teacher_id' => $teacher->id,
            'period_start' => $request->date('period_start')->toDateString(),
            'period_end' => $request->date('period_end')->toDateString(),
            'collected_amount' => $calculation['collected_amount'],
            'payout_amount' => $calculation['payout_amount'],
            'status' => PayoutStatus::Pending,
            'notes' => $request->string('notes')->toString() ?: null,
        ]);

        return new TeacherPayoutResource($payout->load('teacher'));
    }

    public function pay(Request $request, TeacherPayout $payout): TeacherPayoutResource
    {
        abort_unless($request->user()?->managesInstitute(), 403, 'Only the institute owner or an admin can do that.');

        $payout->update([
            'status' => PayoutStatus::Paid,
            'paid_on' => $request->date('paid_on')?->toDateString() ?? now()->toDateString(),
        ]);

        return new TeacherPayoutResource($payout->load('teacher'));
    }

    private function teacherFrom(Request $request): User
    {
        $data = $request->validate([
            'teacher_id' => ['required', 'integer'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $teacher = User::query()
            ->where('tenant_id', $request->user()->tenant_id)
            ->where('role', UserRole::Teacher)
            ->findOrFail($data['teacher_id']);

        if ($request->user()->isTeacher()) {
            abort_unless($teacher->id === $request->user()->id, 403);
        }

        return $teacher;
    }
}
