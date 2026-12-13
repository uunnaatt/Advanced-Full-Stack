<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        // Admin sees every course; a regular user sees only their own.
        $courses = $request->user()->role === 'admin'
            ? Course::with('user')->latest()->get()
            : $request->user()->courses()->latest()->get();

        return view('course.list', ['courses' => $courses]);
    }

    public function search(Request $request)
    {
        // Extract the search parameter.
        $search = trim((string) $request->query('search', ''));

        // Build the course query: admin searches every course,
        // a regular user only searches their own.
        $user = $request->user();
        $query = $user->isAdmin()
            ? Course::with('user:id,name')
            : $user->courses();

        // Courses whose name contains the search term (the search runs on the server).
        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }

        // Return the matching courses as JSON.
        $courses = $query->latest()->get()->map(fn (Course $course) => [
            'id'         => $course->id,
            'name'       => $course->name,
            'owner'      => $course->user?->name,
            'duration'   => $course->duration,
            'fee'        => $course->fee,
            'difficulty' => $course->difficulty,
            'is_active'  => (bool) $course->is_active,
        ]);

        return response()->json(['courses' => $courses]);
    }

    public function create()
    {
        return view('course.create');
    }

    public function store(Request $request)
    {
        // Owner comes from the authenticated user, never from the request.
        $course = $request->user()->courses()->create($request->validate($this->rules()));

        return redirect()
            ->route('courses.index')
            ->with('success', "Course {$course->name} created successfully!");
    }

    public function show(Course $course)
    {
        Gate::authorize('manage-course', $course);

        return view('course.detail', ['course' => $course]);
    }

    public function edit(Course $course)
    {
        Gate::authorize('manage-course', $course);

        return view('course.edit', ['course' => $course]);
    }

    public function update(Request $request, Course $course)
    {
        Gate::authorize('manage-course', $course);

        $course->update($request->validate($this->rules()));

        return redirect()
            ->route('courses.show', $course)
            ->with('success', 'Course updated successfully!');
    }

    public function destroy(Course $course)
    {
        Gate::authorize('manage-course', $course);

        $course->delete();

        return redirect()
            ->route('courses.index')
            ->with('success', 'Course deleted successfully!');
    }

    private function rules(): array
    {
        return [
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'duration'    => 'required|integer|min:1',
            'fee'         => 'required|numeric|min:0',
            'difficulty'  => ['required', Rule::in(['Easy', 'Medium', 'Hard'])],
            'is_active'   => 'boolean',
        ];
    }
}
