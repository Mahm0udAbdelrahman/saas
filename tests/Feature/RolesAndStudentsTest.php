<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Group;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolesAndStudentsTest extends TestCase
{
    use RefreshDatabase;

    private string $owner;
    private string $assistant;

    protected function setUp(): void
    {
        parent::setUp();
        $center = $this->createCenter('elnour');
        $this->owner = $this->staffToken($center, Role::Owner, '01011111111');
        $this->assistant = $this->staffToken($center, Role::Assistant, '01022222222');
    }

    private function api(string $method, string $uri, string $token, array $data = [])
    {
        return $this->tenantApi($method, $uri, 'elnour', $token, $data);
    }

    public function test_assistant_registers_students_but_cannot_manage_staff_or_groups(): void
    {
        $this->api('POST', '/api/students', $this->assistant, ['name' => 'أحمد', 'parent_phone' => '01099999999'])
            ->assertCreated()
            ->assertJsonPath('code', fn ($code) => strlen($code) === 6);

        $this->api('POST', '/api/users', $this->assistant, [
            'name' => 'x', 'phone' => '01033333333', 'password' => 'secret123', 'role' => 'owner',
        ])->assertForbidden();

        $this->api('POST', '/api/groups', $this->assistant, ['name' => 'مجموعة'])->assertForbidden();
        $this->api('DELETE', '/api/students/1', $this->assistant)->assertForbidden();
    }

    public function test_owner_creates_group_and_enrols_students(): void
    {
        $group = $this->api('POST', '/api/groups', $this->owner, [
            'name' => 'تالتة ثانوي - السبت',
            'grade' => '3 ثانوي',
            'monthly_fee' => 400,
            'schedule' => [['day' => 'sat', 'time' => '16:00'], ['day' => 'tue', 'time' => '16:00']],
        ])->assertCreated()->json();

        $this->api('POST', '/api/students', $this->owner, [
            'name' => 'سارة', 'parent_phone' => '01099999999', 'group_ids' => [$group['id']],
        ])->assertCreated()->assertJsonPath('groups.0.id', $group['id']);

        $other = $this->api('POST', '/api/students', $this->owner, ['name' => 'عمر', 'parent_phone' => '01088888888'])->json();
        $this->api('POST', "/api/groups/{$group['id']}/students/{$other['id']}", $this->assistant)->assertCreated();

        $this->api('GET', "/api/groups/{$group['id']}", $this->owner)->assertJsonCount(2, 'students');
        $this->api('GET', '/api/groups', $this->owner)->assertJsonPath('0.students_count', 2);
        $this->api('GET', "/api/students?group_id={$group['id']}&q=سارة", $this->owner)->assertJsonCount(1, 'data');
    }

    public function test_teacher_sees_only_their_own_groups_and_students(): void
    {
        $center = tenancy()->find('elnour');
        $teacher = $this->staffToken($center, Role::Teacher, '01044444444');

        $center->run(function () {
            $teacherId = \App\Models\User::where('phone', '01044444444')->value('id');
            $mine = Group::create(['name' => 'مجموعتي', 'teacher_id' => $teacherId]);
            Group::create(['name' => 'مجموعة غيري']);
            $mine->students()->attach(Student::create(['name' => 'طالبي', 'parent_phone' => '01099999999']));
            Student::create(['name' => 'طالب غيري', 'parent_phone' => '01088888888']);
        });

        $this->api('GET', '/api/groups', $teacher)->assertJsonCount(1)->assertJsonPath('0.name', 'مجموعتي');
        $this->api('GET', '/api/students', $teacher)->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'طالبي');
        $this->api('GET', '/api/groups/2', $teacher)->assertNotFound();
        $this->api('POST', '/api/students', $teacher, ['name' => 'x', 'parent_phone' => '01099999999'])->assertForbidden();
    }

    public function test_deactivated_staff_lose_access_and_owner_cannot_lock_themselves_out(): void
    {
        $this->api('PATCH', '/api/users/2', $this->owner, ['active' => false])->assertOk();
        $this->api('GET', '/api/students', $this->assistant)->assertUnauthorized();

        $this->api('PATCH', '/api/users/1', $this->owner, ['active' => false])->assertUnprocessable();
        $this->api('PATCH', '/api/users/1', $this->owner, ['role' => 'assistant'])->assertUnprocessable();
        $this->api('DELETE', '/api/users/1', $this->owner)->assertUnprocessable();
    }

    public function test_student_needs_a_valid_parent_phone(): void
    {
        $this->api('POST', '/api/students', $this->owner, ['name' => 'x'])->assertJsonValidationErrors('parent_phone');
        $this->api('POST', '/api/students', $this->owner, ['name' => 'x', 'parent_phone' => '0100'])->assertJsonValidationErrors('parent_phone');
    }
}
