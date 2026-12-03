<?php

namespace Tests\Feature;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The most important guarantee of the product: one center can never see
 * or touch another center's data.
 */
class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_students_of_one_center_are_invisible_to_another(): void
    {
        $alpha = $this->createCenter('alpha');
        $beta = $this->createCenter('beta');
        $alphaOwner = $this->staffToken($alpha, Role::Owner, '01011111111');
        $betaOwner = $this->staffToken($beta, Role::Owner, '01022222222');

        $this->tenantApi('POST', '/api/students', 'alpha', $alphaOwner, [
            'name' => 'طالب ألفا', 'parent_phone' => '01099999999',
        ])->assertCreated();

        $this->tenantApi('GET', '/api/students', 'alpha', $alphaOwner)->assertJsonCount(1, 'data');
        $this->tenantApi('GET', '/api/students', 'beta', $betaOwner)->assertJsonCount(0, 'data');
    }

    public function test_a_token_from_one_center_is_rejected_by_another(): void
    {
        $alpha = $this->createCenter('alpha');
        $beta = $this->createCenter('beta');
        $alphaOwner = $this->staffToken($alpha, Role::Owner, '01011111111');
        // Same user id (1) exists in both databases: the token must still not cross over.
        $this->staffToken($beta, Role::Owner, '01022222222');

        $this->tenantApi('GET', '/api/students', 'beta', $alphaOwner)->assertUnauthorized();
    }

    public function test_unknown_or_missing_center_returns_404(): void
    {
        $this->tenantApi('POST', '/api/auth/login', 'nosuchcenter', data: ['phone' => '01011111111', 'password' => 'x'])
            ->assertNotFound();

        $this->postJson('/api/auth/login', ['phone' => '01011111111', 'password' => 'x'])
            ->assertNotFound();
    }

    public function test_the_center_cannot_be_chosen_by_query_string(): void
    {
        $this->createCenter('alpha');

        $this->postJson('/api/auth/login?tenant=alpha', ['phone' => '01011111111', 'password' => 'x'])
            ->assertNotFound();
    }
}
