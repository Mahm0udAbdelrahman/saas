<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GroupController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $groups = Group::visibleTo($request->user())
            ->with('teacher:id,name')
            ->withCount('students')
            ->orderBy('name')
            ->get();

        return response()->json($groups);
    }

    public function show(Request $request, int $group): JsonResponse
    {
        $group = Group::visibleTo($request->user())
            ->with(['teacher:id,name', 'students' => fn ($q) => $q->orderBy('name')])
            ->findOrFail($group);

        return response()->json($group);
    }

    public function store(Request $request): JsonResponse
    {
        $group = Group::create($this->validated($request));

        return response()->json($group->load('teacher:id,name'), 201);
    }

    public function update(Request $request, Group $group): JsonResponse
    {
        $group->update($this->validated($request, partial: true));

        return response()->json($group->load('teacher:id,name'));
    }

    public function destroy(Group $group): JsonResponse
    {
        $group->delete();

        return response()->json(null, 204);
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'name' => [$required, 'string', 'max:100'],
            'grade' => ['nullable', 'string', 'max:50'],
            'teacher_id' => ['nullable', Rule::exists('users', 'id')->whereIn('role', [Role::Owner->value, Role::Teacher->value])],
            'monthly_fee' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'schedule' => ['nullable', 'array', 'max:14'],
            'schedule.*.day' => ['required', Rule::in(['sat', 'sun', 'mon', 'tue', 'wed', 'thu', 'fri'])],
            'schedule.*.time' => ['required', 'date_format:H:i'],
            'active' => ['sometimes', 'boolean'],
        ]);
    }
}
