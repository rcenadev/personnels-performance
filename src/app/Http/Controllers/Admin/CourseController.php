<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-courses');

        $courses     = Course::with('department')->orderBy('course_name')->paginate(25);
        $departments = Department::where('is_active', true)->orderBy('name')->get();

        return view('courses.index', compact('courses', 'departments'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-courses');

        $validated = $request->validate([
            'course_code'   => ['required', 'string', 'max:20', 'unique:courses,course_code'],
            'course_name'   => ['required', 'string', 'max:255'],
            'department_id' => ['required', 'exists:departments,id'],
            'year_levels'   => ['required', 'integer', 'min:1', 'max:6'],
            'semester'      => ['required', 'string', 'max:20'],
            'school_year'   => ['required', 'string', 'max:20'],
        ]);

        $validated['is_active'] = true;

        Course::create($validated);

        return redirect()->route('courses.index')
            ->with('success', 'Course created successfully.');
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        Gate::authorize('manage-courses');

        $validated = $request->validate([
            'course_code'   => ['required', 'string', 'max:20', 'unique:courses,course_code,' . $course->id],
            'course_name'   => ['required', 'string', 'max:255'],
            'department_id' => ['required', 'exists:departments,id'],
            'year_levels'   => ['required', 'integer', 'min:1', 'max:6'],
            'semester'      => ['required', 'string', 'max:20'],
            'school_year'   => ['required', 'string', 'max:20'],
            'is_active'     => ['sometimes', 'boolean'],
        ]);

        $course->update($validated);

        return redirect()->route('courses.index')
            ->with('success', 'Course updated successfully.');
    }

    public function destroy(Course $course): RedirectResponse
    {
        Gate::authorize('manage-courses');

        $course->delete();

        return redirect()->route('courses.index')
            ->with('success', 'Course deleted.');
    }
}
