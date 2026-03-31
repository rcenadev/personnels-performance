<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\StudentProfile;
use App\Models\StudentSubjectAssignment;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-students');

        $students = User::with(['studentProfile.department'])
            ->where('role', 'student')
            ->orderBy('name')
            ->paginate(25);

        $departments = Department::where('is_active', true)->orderBy('name')->get();

        return view('students.index', compact('students', 'departments'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-students');

        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'email'         => ['required', 'email', 'unique:users,email'],
            'department_id' => ['required', 'exists:departments,id'],
            'course'        => ['required', 'string', 'max:100'],
            'year_level'    => ['required', 'integer', 'min:1', 'max:6'],
            'section'       => ['required', 'string', 'max:50'],
            'semester'      => ['required', 'string', 'max:20'],
            'school_year'   => ['required', 'string', 'max:20'],
        ]);

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'name'                => $validated['name'],
                'email'               => $validated['email'],
                'password'            => Hash::make($validated['email']),
                'role'                => 'student',
                'department_id'       => $validated['department_id'],
                'is_active'           => true,
                'must_change_password' => true,
            ]);

            StudentProfile::create([
                'user_id'       => $user->id,
                'department_id' => $validated['department_id'],
                'course'        => $validated['course'],
                'year_level'    => $validated['year_level'],
                'section'       => $validated['section'],
                'semester'      => $validated['semester'],
                'school_year'   => $validated['school_year'],
                'student_status' => 'regular',
                'created_at'    => now(),
            ]);
        });

        return redirect()->route('students.index')
            ->with('success', 'Student created. Default password is the email address.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        Gate::authorize('manage-students');

        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'email'         => ['required', 'email', 'unique:users,email,' . $user->id],
            'department_id' => ['required', 'exists:departments,id'],
            'course'        => ['required', 'string', 'max:100'],
            'year_level'    => ['required', 'integer', 'min:1', 'max:6'],
            'section'       => ['required', 'string', 'max:50'],
            'semester'      => ['required', 'string', 'max:20'],
            'school_year'   => ['required', 'string', 'max:20'],
            'is_active'     => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($user, $validated) {
            $user->update([
                'name'          => $validated['name'],
                'email'         => $validated['email'],
                'department_id' => $validated['department_id'],
                'is_active'     => $validated['is_active'] ?? $user->is_active,
            ]);

            if ($user->studentProfile) {
                $user->studentProfile->update([
                    'department_id' => $validated['department_id'],
                    'course'        => $validated['course'],
                    'year_level'    => $validated['year_level'],
                    'section'       => $validated['section'],
                    'semester'      => $validated['semester'],
                    'school_year'   => $validated['school_year'],
                ]);
            }
        });

        return redirect()->route('students.index')
            ->with('success', 'Student updated successfully.');
    }

    public function destroy(int $id): RedirectResponse
    {
        Gate::authorize('manage-students');

        $user = User::findOrFail($id);
        $user->update(['is_active' => false]);

        return redirect()->route('students.index')
            ->with('success', 'Student deactivated.');
    }

    public function assignSubjects(Request $request, int $id): RedirectResponse
    {
        Gate::authorize('manage-students');

        $student = User::with('studentProfile')->findOrFail($id);

        $validated = $request->validate([
            'subject_ids'   => ['required', 'array', 'min:1'],
            'subject_ids.*' => ['required', 'integer', 'exists:subjects,id'],
        ]);

        $profile = $student->studentProfile;

        if (!$profile) {
            return back()->withErrors(['student' => 'Student profile not found.']);
        }

        DB::transaction(function () use ($profile, $validated) {
            foreach ($validated['subject_ids'] as $subjectId) {
                StudentSubjectAssignment::firstOrCreate([
                    'student_profile_id' => $profile->id,
                    'subject_id'         => $subjectId,
                ], [
                    'assigned_at' => now(),
                ]);
            }
        });

        return redirect()->route('students.index')
            ->with('success', 'Subjects assigned successfully.');
    }
}
