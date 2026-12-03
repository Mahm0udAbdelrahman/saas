<?php

namespace Tests\Feature;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CenterRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function signup(array $overrides = [])
    {
        return $this->postJson('/api/centers', $overrides + [
            'center_name' => 'سنتر النور',
            'slug' => 'elnour',
            'owner_name' => 'أ. محمد',
            'phone' => '01012345678',
            'password' => 'secret123',
        ]);
    }

    public function test_signup_creates_center_with_its_own_database_and_owner(): void
    {
        $response = $this->signup();
        $this->registerTenantForCleanup('elnour');

        $response->assertCreated()
            ->assertJsonPath('center.id', 'elnour')
            ->assertJsonPath('user.role', 'owner');

        $this->assertFileExists(database_path('tenant_elnour'));

        // The token returned at signup works straight away.
        $this->tenantApi('GET', '/api/auth/me', 'elnour', $response->json('token'))
            ->assertOk()
            ->assertJsonPath('center.name', 'سنتر النور');
    }

    public function test_owner_can_log_in_with_phone_and_password(): void
    {
        $this->signup();
        $this->registerTenantForCleanup('elnour');

        $this->tenantApi('POST', '/api/auth/login', 'elnour', data: ['phone' => '01012345678', 'password' => 'wrong-pass'])
            ->assertUnprocessable();

        $this->tenantApi('POST', '/api/auth/login', 'elnour', data: ['phone' => '01012345678', 'password' => 'secret123'])
            ->assertOk()
            ->assertJsonStructure(['token', 'user', 'center']);
    }

    public function test_slug_must_be_unique_safe_and_not_reserved(): void
    {
        $this->signup();
        $this->registerTenantForCleanup('elnour');

        $this->signup()->assertJsonValidationErrors('slug');
        $this->signup(['slug' => 'admin'])->assertJsonValidationErrors('slug');
        $this->signup(['slug' => 'x; DROP DATABASE'])->assertJsonValidationErrors('slug');
        $this->signup(['slug' => 'Elnour2'])->assertJsonValidationErrors('slug');

        $this->assertSame(1, Tenant::count());
    }

    public function test_phone_must_be_an_egyptian_mobile_number(): void
    {
        $this->signup(['slug' => 'center1', 'phone' => '12345'])->assertJsonValidationErrors('phone');
        $this->signup(['slug' => 'center1', 'phone' => '01312345678'])->assertJsonValidationErrors('phone');
    }
}
