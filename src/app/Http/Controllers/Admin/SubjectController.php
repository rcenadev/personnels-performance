<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SubjectController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-subjects');

        $subjects = Subject::with('department')
            ->orderBy('school_year', 'desc')
            ->orderBy('semester')
            ->orderBy('code')
            ->paginate(25);

        $departments = Department::where('is_active', true)->orderBy('name')->get();

        return view('subjects.index', compact('subjects', 'departments'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-subjects');

        $validated = $request->validate([
            'code'          => ['required', 'string', 'max:50'],
            'title'         => ['required', 'string', 'max:255'],
            'department_id' => ['required', 'exists:departments,id'],
            'course'        => ['required', 'string', 'max:100'],
            'year_level'    => ['required', 'integer', 'min:1', 'max:6'],
            'section'       => ['required', 'string', 'max:50'],
            'semester'      => ['required', 'string', 'max:20'],
            'school_year'   => ['required', 'string', 'max:20'],
        ]);

        // Enforce uniqueness: same code + department + semester + school_year + section
        $exists = Subject::where('code', $validated['code'])
            ->where('department_id', $validated['department_id'])
            ->where('semester', $validated['semester'])
            ->where('school_year', $validated['school_year'])
            ->where('section', $validated['section'])
            ->exists();

        if ($exists) {
            return back()
                ->withInput()
                ->withErrors(['code' => 'This subject already exists for the given semester, school year, and section.']);
        }

        Subject::create($validated);

        return redirect()->route('subjects.index')
            ->with('success', 'Subject created successfully.');
    }

    public function update(Request $request, Subject $subject): RedirectResponse
    {
        Gate::authorize('manage-subjects');

        $validated = $request->validate([
            'code'          => ['required', 'string', 'max:50'],
            'title'         => ['required', 'string', 'max:255'],
            'department_id' => ['required', 'exists:departments,id'],
            'course'        => ['required', 'string', 'max:100'],
            'year_level'    => ['required', 'integer', 'min:1', 'max:6'],
            'section'       => ['required', 'string', 'max:50'],
            'semester'      => ['required', 'string', 'max:20'],
            'school_year'   => ['required', 'string', 'max:20'],
        ]);

        $duplicate = Subject::where('code', $validated['code'])
            ->where('department_id', $validated['department_id'])
            ->where('semester', $validated['semester'])
            ->where('school_year', $validated['school_year'])
            ->where('section', $validated['section'])
            ->where('id', '!=', $subject->id)
            ->exists();

        if ($duplicate) {
            return back()
                ->withInput()
                ->withErrors(['code' => 'A subject with these details already exists.']);
        }

        $subject->update($validated);

        return redirect()->route('subjects.index')
            ->with('success', 'Subject updated successfully.');
    }

    public function destroy(Subject $subject): RedirectResponse
    {
        Gate::authorize('manage-subjects');

        $subject->delete();

        return redirect()->route('subjects.index')
            ->with('success', 'Subject deleted.');
    }
}
