<?php

namespace Tests;

use App\Enums\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;

abstract class TestCase extends BaseTestCase
{
    /** @var list<Tenant> */
    private array $createdTenants = [];

    protected function tearDown(): void
    {
        tenancy()->end();
        // Each tenant has its own database file; remove them so tests stay independent.
        foreach ($this->createdTenants as $tenant) {
            $tenant->delete();
        }
        $this->createdTenants = [];

        parent::tearDown();
    }

    protected function createCenter(string $slug, string $name = 'سنتر تجريبي'): Tenant
    {
        return $this->createdTenants[] = Tenant::create(['id' => $slug, 'name' => $name]);
    }

    /** Creates a staff member inside the center and returns an API token for them. */
    protected function staffToken(Tenant $tenant, Role $role, string $phone): string
    {
        return $tenant->run(fn () => User::create([
            'name' => "Staff {$phone}",
            'phone' => $phone,
            'password' => 'secret123',
            'role' => $role,
        ])->createToken('test')->plainTextToken);
    }

    /**
     * Calls the tenant API as a fresh request would: no tenant and no user left over
     * from an earlier request in the same test.
     */
    protected function tenantApi(string $method, string $uri, string $tenant, ?string $token = null, array $data = []): TestResponse
    {
        tenancy()->end();
        $this->app['auth']->forgetGuards();

        $headers = ['X-Tenant' => $tenant, 'Accept' => 'application/json'];
        if ($token) {
            $headers['Authorization'] = "Bearer {$token}";
        }

        return $this->json($method, $uri, $data, $headers);
    }

    protected function registerTenantForCleanup(string $slug): void
    {
        if ($tenant = Tenant::find($slug)) {
            $this->createdTenants[] = $tenant;
        }
    }
}
