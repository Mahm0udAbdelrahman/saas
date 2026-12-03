<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Models\Student;
use Illuminate\Http\JsonResponse;

/** Enrol a student in a group, or take them out of it. */
class GroupStudentController extends Controller
{
    public function store(Group $group, Student $student): JsonResponse
    {
        $group->students()->syncWithoutDetaching([$student->id => ['joined_at' => now()->toDateString()]]);

        return response()->json(['message' => 'تمت إضافة الطالب للمجموعة.'], 201);
    }

    public function destroy(Group $group, Student $student): JsonResponse
    {
        $group->students()->detach($student->id);

        return response()->json(null, 204);
    }
}
