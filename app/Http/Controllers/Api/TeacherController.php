<?php

namespace App\Http\Controllers\Api;

use App\Enums\PayoutBasis;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\SriLankanPhone;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class TeacherController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()->managesInstitute() || $request->user()->isTeacher(), 403, 'You cannot view teachers.');

        $teachers = User::query()
            ->where('tenant_id', $request->user()->tenant_id)
            ->where('role', UserRole::Teacher)
            ->when($request->user()->isTeacher(), fn ($query) => $query->whereKey($request->user()->id))
            ->withCount('classes')
            ->orderBy('name')
            ->get();

        return UserResource::collection($teachers);
    }

    public function store(Request $request): UserResource
    {
        abort_unless($request->user()?->managesInstitute(), 403, 'Only the institute owner or an admin can do that.');

        $data = $this->validated($request);

        $teacher = User::query()->create([
            'tenant_id' => $request->user()->tenant_id,
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => SriLankanPhone::normalize($data['phone'] ?? null),
            'password' => $data['password'],
            'role' => UserRole::Teacher,
            'status' => 'active',
            'payout_basis' => $data['payout_basis'],
            'payout_rate' => $data['payout_rate'],
        ]);

        return new UserResource($teacher);
    }

    public function update(Request $request, User $teacher): UserResource
    {
        abort_unless($request->user()?->managesInstitute(), 403, 'Only the institute owner or an admin can do that.');
        abort_unless($teacher->tenant_id === $request->user()->tenant_id && $teacher->role === UserRole::Teacher, 404);

        $data = $this->validated($request, $teacher);

        $teacher->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => SriLankanPhone::normalize($data['phone'] ?? null),
            'payout_basis' => $data['payout_basis'],
            'payout_rate' => $data['payout_rate'],
            'status' => $data['status'],
        ]);

        if (! empty($data['password'])) {
            $teacher->update(['password' => $data['password']]);
        }

        return new UserResource($teacher->fresh());
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?User $teacher = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', Rule::unique('users', 'email')->ignore($teacher?->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => [$teacher ? 'nullable' : 'required', 'string', 'min:8'],
            'payout_basis' => ['required', Rule::enum(PayoutBasis::class)],
            'payout_rate' => ['required', 'numeric', 'min:0'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ]);
    }
}
