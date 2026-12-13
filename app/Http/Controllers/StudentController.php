<?php


namespace App\Http\Controllers;


use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;


class StudentController extends Controller
{

    public function index()
    {
        return view('student.list');
    }



    public function data(Request $request)
    {
        $perPage = 5;


        $search = trim((string) $request->query('search', ''));
        $page = max(1, (int) $request->query('page', 1));


        $query = Student::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            });


        $total = $query->count();
        $lastPage = max(1, (int) ceil($total / $perPage));


        // A page past the end (e.g. after deleting the last row) shows the last page.
        $page = min($page, $lastPage);


        $students = $query
            ->orderBy('id')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get(['id', 'name', 'email', 'phone']);


        return response()->json([
            'students' => $students,
            'current_page' => $page,
            'last_page' => $lastPage,
            'total' => $total,
        ]);
    }


    public function create()
    {
        return view('student.create');
    }


    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());

        $validated['password'] = bcrypt('12345678');

        $student = Student::create($validated);

        return redirect()
            ->route('students.index')
            ->with('success', "Student {$student->name} created successfully!");
    }


    public function show(Student $student)
    {
        return view('student.detail', ['student' => $student]);
    }


    public function edit(Student $student)
    {
        return view('student.edit', ['student' => $student]);
    }


    public function update(Request $request, Student $student)
    {
        $student->update($request->validate($this->rules($student)));


        return redirect()
            ->route('students.show', $student)
            ->with('success', 'Student updated successfully!');
    }


    public function destroy(Student $student)
    {
        $student->delete();


        return redirect()
            ->route('students.index')
            ->with('success', 'Student deleted successfully!');
    }


    private function rules(?Student $student = null): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('students')->ignore($student?->id),
            ],
            'phone' => 'required|string|max:20',
            'address' => 'nullable|string|max:500',
            'date_of_birth' => 'nullable|date',
        ];
    }
}