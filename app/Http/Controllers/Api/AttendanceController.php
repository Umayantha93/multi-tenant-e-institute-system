<?php

namespace App\Http\Controllers\Api;

use App\Actions\MarkAttendance;
use App\Enums\AttendanceMethod;
use App\Http\Controllers\Controller;
use App\Http\Resources\AttendanceResource;
use App\Models\Attendance;
use App\Models\Enrollment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AttendanceController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $date = $request->date('date')?->toDateString() ?? now()->toDateString();

        $records = Attendance::query()
            ->with(['student', 'classBatch'])
            ->whereDate('attended_on', $date)
            ->when($request->filled('class_batch_id'), fn ($query) => $query->where('class_batch_id', $request->integer('class_batch_id')))
            ->when($request->user()->isTeacher(), fn ($query) => $query->whereHas('classBatch', fn ($class) => $class->where('teacher_id', $request->user()->id)))
            ->latest('marked_at')
            ->get();

        return AttendanceResource::collection($records);
    }

    public function store(Request $request, MarkAttendance $markAttendance): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->handlesDesk() || $user->isTeacher(), 403, 'You cannot mark attendance.');

        $data = $request->validate([
            'token' => ['required_without:enrollment_id', 'nullable', 'string'],
            'enrollment_id' => ['required_without:token', 'nullable', 'integer'],
            'attended_on' => ['nullable', 'date'],
        ]);

        $enrollment = isset($data['token']) && $data['token']
            ? Enrollment::query()->where('qr_token', $data['token'])->where('status', 'active')->firstOrFail()
            : Enrollment::query()->where('status', 'active')->findOrFail($data['enrollment_id']);

        $enrollment->load('classBatch');

        if ($user->isTeacher() && $enrollment->classBatch?->teacher_id !== $user->id) {
            abort(403, 'You can only mark attendance for your own classes.');
        }

        $method = isset($data['token']) && $data['token'] ? AttendanceMethod::Qr : AttendanceMethod::Manual;
        $result = $markAttendance->handle($enrollment, $user, $method, $data['attended_on'] ?? null);

        return (new AttendanceResource($result['attendance']))
            ->additional(['already_recorded' => $result['already_recorded']])
            ->response();
    }
}
