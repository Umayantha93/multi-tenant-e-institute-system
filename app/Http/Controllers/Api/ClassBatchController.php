<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClassBatchRequest;
use App\Http\Resources\ClassBatchResource;
use App\Models\ClassBatch;
use App\Support\FeeMath;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ClassBatchController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $classes = ClassBatch::query()
            ->visibleTo($request->user())
            ->with('teacher')
            ->withCount(['enrollments' => fn ($query) => $query->where('status', 'active')])
            ->when($request->string('status')->toString() !== 'all', fn ($query) => $query->where('status', 'active'))
            ->orderBy('name')
            ->get();

        return ClassBatchResource::collection($classes);
    }

    public function store(StoreClassBatchRequest $request): ClassBatchResource
    {
        $classBatch = ClassBatch::query()->create([
            ...$request->validated(),
            'fee_amount' => FeeMath::money($request->validated('fee_amount')),
            'teacher_percent' => FeeMath::money($request->validated('teacher_percent')),
            'institute_percent' => FeeMath::money($request->validated('institute_percent')),
            'status' => 'active',
        ]);

        return new ClassBatchResource($classBatch->load('teacher')->loadCount('enrollments'));
    }

    public function show(Request $request, ClassBatch $classBatch): ClassBatchResource
    {
        $this->ensureVisible($request, $classBatch);

        $classBatch->load([
            'teacher',
            'enrollments' => fn ($query) => $query->with(['student', 'classBatch'])->orderBy('status'),
        ])->loadCount(['enrollments' => fn ($query) => $query->where('status', 'active')]);

        return new ClassBatchResource($classBatch);
    }

    public function update(StoreClassBatchRequest $request, ClassBatch $classBatch): ClassBatchResource
    {
        $this->ensureVisible($request, $classBatch);

        $classBatch->update([
            ...$request->validated(),
            'fee_amount' => FeeMath::money($request->validated('fee_amount')),
            'teacher_percent' => FeeMath::money($request->validated('teacher_percent')),
            'institute_percent' => FeeMath::money($request->validated('institute_percent')),
        ]);

        return new ClassBatchResource($classBatch->fresh()->load('teacher')->loadCount('enrollments'));
    }

    public function destroy(Request $request, ClassBatch $classBatch): ClassBatchResource
    {
        abort_unless($request->user()?->managesInstitute(), 403, 'Only the institute owner or an admin can do that.');
        $this->ensureVisible($request, $classBatch);

        $classBatch->update(['status' => 'archived']);

        return new ClassBatchResource($classBatch->load('teacher'));
    }

    private function ensureVisible(Request $request, ClassBatch $classBatch): void
    {
        abort_unless(
            ClassBatch::query()->visibleTo($request->user())->whereKey($classBatch->id)->exists(),
            404,
        );
    }
}
