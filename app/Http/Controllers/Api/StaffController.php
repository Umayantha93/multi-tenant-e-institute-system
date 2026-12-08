<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\SriLankanPhone;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()?->managesInstitute(), 403, 'Only the institute owner or an admin can do that.');

        $staff = User::query()
            ->where('tenant_id', $request->user()->tenant_id)
            ->whereIn('role', [UserRole::Owner, UserRole::Admin, UserRole::Cashier, UserRole::Teacher])
            ->orderBy('name')
            ->get();

        return UserResource::collection($staff);
    }

    public function store(Request $request): UserResource
    {
        $actor = $request->user();
        abort_unless($actor?->managesInstitute(), 403, 'Only the institute owner or an admin can do that.');

        $allowed = $actor->role === UserRole::Owner
            ? [UserRole::Admin->value, UserRole::Cashier->value, UserRole::Teacher->value]
            : [UserRole::Cashier->value, UserRole::Teacher->value];

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in($allowed)],
        ]);

        $user = User::query()->create([
            'tenant_id' => $actor->tenant_id,
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => SriLankanPhone::normalize($data['phone'] ?? null),
            'password' => $data['password'],
            'role' => $data['role'],
            'status' => 'active',
        ]);

        return new UserResource($user);
    }
}
