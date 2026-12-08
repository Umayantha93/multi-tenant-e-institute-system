<?php

namespace App\Http\Controllers\Api;

use App\Enums\DiscountType;
use App\Http\Controllers\Controller;
use App\Http\Resources\EnrollmentResource;
use App\Models\ClassBatch;
use App\Models\Enrollment;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EnrollmentController extends Controller
{
    public function store(Request $request, ClassBatch $classBatch): EnrollmentResource
    {
        abort_unless($request->user()?->managesInstitute(), 403, 'Only the institute owner or an admin can do that.');

        $data = $request->validate([
            'student_id' => [
                'required',
                'integer',
                Rule::exists('students', 'id')->where('tenant_id', $request->user()->tenant_id),
            ],
            'discount_type' => ['required', Rule::enum(DiscountType::class)],
            'discount_value' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ]);

        $enrollment = Enrollment::query()->firstOrNew([
            'student_id' => $data['student_id'],
            'class_batch_id' => $classBatch->id,
        ]);

        if (! $enrollment->exists) {
            $enrollment->qr_token = Str::lower(Str::random(32));
            $enrollment->enrolled_on = now()->toDateString();
        }

        $enrollment->status = 'active';
        $enrollment->discount_type = $data['discount_type'];
        $enrollment->discount_value = $data['discount_value'] ?? 0;
        $enrollment->save();

        return new EnrollmentResource($enrollment->load(['student', 'classBatch']));
    }

    public function destroy(Request $request, Enrollment $enrollment): EnrollmentResource
    {
        abort_unless($request->user()?->managesInstitute(), 403, 'Only the institute owner or an admin can do that.');

        $enrollment->update(['status' => 'left']);

        return new EnrollmentResource($enrollment->load(['student', 'classBatch']));
    }
}
