<?php

namespace App\Http\Controllers\Central;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Self-service signup: creates the center, its own database, and the owner account.
 */
class CenterRegistrationController extends Controller
{
    /** Slugs that could clash with subdomains or routes we will want later. */
    private const RESERVED_SLUGS = ['www', 'api', 'app', 'admin', 'mail', 'help', 'support', 'central', 'static'];

    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'center_name' => ['required', 'string', 'max:100'],
            // Becomes the tenant id and part of the database name, so keep it strict.
            'slug' => ['required', 'string', 'regex:/^[a-z][a-z0-9]{2,29}$/', Rule::notIn(self::RESERVED_SLUGS), 'unique:tenants,id'],
            'owner_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', Phone::RULE],
            'password' => ['required', 'string', 'min:8'],
        ]);

        // Creating the tenant also creates and migrates its database (see TenancyServiceProvider).
        $tenant = Tenant::create(['id' => $data['slug'], 'name' => $data['center_name']]);

        try {
            [$user, $token] = $tenant->run(function () use ($data) {
                $user = User::create([
                    'name' => $data['owner_name'],
                    'phone' => $data['phone'],
                    'password' => $data['password'],
                    'role' => Role::Owner,
                ]);

                // Serialise while still connected to the center's database.
                return [$user->toArray(), $user->createToken('signup')->plainTextToken];
            });
        } catch (Throwable $e) {
            // Don't leave a center without an owner behind.
            $tenant->delete();
            throw $e;
        }

        return response()->json([
            'center' => ['id' => $tenant->id, 'name' => $tenant->name],
            'user' => $user,
            'token' => $token,
        ], 201);
    }
}
