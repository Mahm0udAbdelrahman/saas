<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string'],
            'password' => ['required', 'string'],
            'device' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('phone', $data['phone'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['phone' => 'رقم الموبايل أو كلمة السر غير صحيحة.']);
        }

        if (! $user->active) {
            throw ValidationException::withMessages(['phone' => 'هذا الحساب موقوف. تواصل مع صاحب السنتر.']);
        }

        return response()->json([
            'center' => ['id' => tenant('id'), 'name' => tenant('name')],
            'user' => $user,
            'token' => $user->createToken($data['device'] ?? 'web')->plainTextToken,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'center' => ['id' => tenant('id'), 'name' => tenant('name')],
            'user' => $request->user(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'تم تسجيل الخروج.']);
    }
}
