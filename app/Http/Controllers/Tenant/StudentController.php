<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'group_id' => ['nullable', 'integer'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $students = Student::visibleTo($request->user())
            ->when($request->filled('q'), function (Builder $query) use ($request) {
                $term = '%'.$request->string('q').'%';
                $query->where(fn (Builder $q) => $q
                    ->where('name', 'like', $term)
                    ->orWhere('code', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('parent_phone', 'like', $term));
            })
            ->when($request->filled('group_id'), fn (Builder $q) => $q->whereHas('groups', fn (Builder $g) => $g->whereKey($request->integer('group_id'))))
            ->with('groups:id,name')
            ->orderBy('name')
            ->paginate($request->integer('per_page', 50));

        return response()->json($students);
    }

    public function show(Request $request, int $student): JsonResponse
    {
        return response()->json(
            Student::visibleTo($request->user())->with('groups:id,name')->findOrFail($student)
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules() + [
            'group_ids' => ['nullable', 'array'],
            'group_ids.*' => ['integer', 'exists:groups,id'],
        ]);

        $student = DB::transaction(function () use ($data) {
            $student = Student::create($data);
            $student->groups()->attach(
                collect($data['group_ids'] ?? [])->mapWithKeys(fn ($id) => [$id => ['joined_at' => now()->toDateString()]])
            );

            return $student;
        });

        return response()->json($student->load('groups:id,name'), 201);
    }

    public function update(Request $request, Student $student): JsonResponse
    {
        $student->update($request->validate($this->rules(partial: true)));

        return response()->json($student->load('groups:id,name'));
    }

    public function destroy(Student $student): JsonResponse
    {
        $student->delete();

        return response()->json(null, 204);
    }

    private function rules(bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return [
            'name' => [$required, 'string', 'max:100'],
            'phone' => ['nullable', Phone::RULE],
            // Required: WhatsApp messages to parents are the core of the product.
            'parent_phone' => [$required, Phone::RULE],
            'grade' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
