<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassBatch;
use App\Support\SriLankanPhone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()?->managesInstitute(), 403, 'Only the institute owner or an admin can do that.');

        $data = $request->validate([
            'class_batch_id' => ['required', 'integer'],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['integer'],
            'message' => ['required', 'string', 'max:1000'],
        ]);

        $classBatch = ClassBatch::query()->findOrFail($data['class_batch_id']);
        $institute = $request->user()->tenant->name;

        $enrollments = $classBatch->enrollments()
            ->with('student')
            ->where('status', 'active')
            ->when(! empty($data['student_ids']), fn ($query) => $query->whereIn('student_id', $data['student_ids']))
            ->get();

        $links = $enrollments->map(function ($enrollment) use ($data, $classBatch, $institute): array {
            $student = $enrollment->student;
            $message = strtr($data['message'], [
                '{name}' => $student->full_name,
                '{parent}' => $student->parent_name,
                '{class}' => $classBatch->name,
                '{institute}' => $institute,
            ]);

            return [
                'student_id' => $student->id,
                'name' => $student->full_name,
                'parent_name' => $student->parent_name,
                'phone' => $student->parent_phone,
                'url' => SriLankanPhone::whatsappUrl($student->parent_phone, $message),
            ];
        })->values();

        return response()->json(['links' => $links]);
    }
}
