<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Staff management (teachers and assistants). Owner only.
 */
class UserController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(User::orderBy('name')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', Phone::RULE, 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::enum(Role::class)],
        ]);

        return response()->json(User::create($data), 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:100'],
            'phone' => ['sometimes', Phone::RULE, Rule::unique('users', 'phone')->ignore($user->id)],
            'password' => ['sometimes', 'string', 'min:8'],
            'role' => ['sometimes', Rule::enum(Role::class)],
            'active' => ['sometimes', 'boolean'],
        ]);

        // An owner must not lock themselves out.
        if ($user->is($request->user())) {
            abort_if(isset($data['role']) && $data['role'] !== Role::Owner->value, 422, 'لا يمكنك تغيير صلاحيتك.');
            abort_if(array_key_exists('active', $data) && ! $data['active'], 422, 'لا يمكنك إيقاف حسابك.');
        }

        $user->update($data);

        // Deactivated staff are logged out everywhere.
        if (! $user->active) {
            $user->tokens()->delete();
        }

        return response()->json($user);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        abort_if($user->is($request->user()), 422, 'لا يمكنك حذف حسابك.');

        $user->tokens()->delete();
        $user->delete();

        return response()->json(null, 204);
    }
}
