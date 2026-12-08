<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Http\Resources\StudentResource;
use App\Models\Student;
use App\Support\SriLankanPhone;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;

class StudentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $search = substr($request->string('q')->trim()->toString(), 0, 80);

        $students = Student::query()
            ->visibleTo($request->user())
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('full_name', 'like', "%{$search}%")
                        ->orWhere('admission_number', 'like', "%{$search}%")
                        ->orWhere('parent_name', 'like', "%{$search}%")
                        ->orWhere('parent_phone', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(20);

        return StudentResource::collection($students);
    }

    public function store(StoreStudentRequest $request): StudentResource
    {
        $data = $request->safe()->only([
            'admission_number', 'full_name', 'phone', 'parent_name', 'parent_phone', 'grade', 'school', 'address', 'notes',
        ]);

        $student = Student::query()->create([
            ...$data,
            'admission_number' => ($data['admission_number'] ?? null) ?: $this->nextAdmissionNumber($request),
            'phone' => SriLankanPhone::normalize($data['phone'] ?? null),
            'parent_phone' => SriLankanPhone::normalize($data['parent_phone']),
            'status' => 'active',
            'portal_token' => Str::random(48),
        ]);

        return new StudentResource($student);
    }

    public function show(Request $request, Student $student): StudentResource
    {
        abort_unless(
            Student::query()->visibleTo($request->user())->whereKey($student->id)->exists(),
            404,
        );

        $student->load(['enrollments' => fn ($query) => $query->where('status', 'active')->with('classBatch')]);

        return new StudentResource($student);
    }

    public function update(UpdateStudentRequest $request, Student $student): StudentResource
    {
        $data = $request->safe()->only([
            'admission_number', 'full_name', 'phone', 'parent_name', 'parent_phone', 'grade', 'school', 'address', 'notes', 'status',
        ]);

        $student->update([
            ...$data,
            'phone' => SriLankanPhone::normalize($data['phone'] ?? null),
            'parent_phone' => SriLankanPhone::normalize($data['parent_phone']),
        ]);

        return new StudentResource($student->fresh());
    }

    public function destroy(Request $request, Student $student): StudentResource
    {
        abort_unless($request->user()?->managesInstitute(), 403, 'Only the institute owner or an admin can do that.');

        $student->update(['status' => 'inactive']);

        return new StudentResource($student);
    }

    private function nextAdmissionNumber(Request $request): string
    {
        $prefix = strtoupper(substr((string) $request->user()->tenant->slug, 0, 3));
        $sequence = Student::query()->count() + 1;

        do {
            $number = sprintf('%s-%04d', $prefix, $sequence);
            $sequence++;
        } while (Student::query()->where('admission_number', $number)->exists());

        return $number;
    }
}
