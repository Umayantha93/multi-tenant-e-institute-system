<?php

namespace App\Http\Controllers\Api;

use App\Enums\TenantStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()->where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        if ($user->status !== 'active') {
            abort(403, 'This account is inactive.');
        }

        $user->load('tenant');

        if ($user->tenant && $user->tenant->status === TenantStatus::Suspended) {
            abort(403, 'This institute is suspended. Contact eInstitute.');
        }

        return response()->json([
            'token' => $user->createToken('desk')->plainTextToken,
            'user' => new UserResource($user),
        ]);
    }

    public function show(Request $request): UserResource
    {
        return new UserResource($request->user()->load('tenant'));
    }

    public function destroy(Request $request): Response
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->noContent();
    }
}
