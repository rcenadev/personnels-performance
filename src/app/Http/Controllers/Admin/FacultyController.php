<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\FacultyProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class FacultyController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-faculty');

        $faculty = User::with(['facultyProfile.department', 'department'])
            ->where('role', 'faculty')
            ->orderBy('name')
            ->paginate(25);

        $departments = Department::where('is_active', true)
            ->where('department_type', 'teaching')
            ->orderBy('name')
            ->get();

        return view('faculty.index', compact('faculty', 'departments'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-faculty');

        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'email'         => ['required', 'email', 'unique:users,email'],
            'department_id' => ['required', 'exists:departments,id'],
        ]);

        DB::transaction(function () use ($validated) {
            // Default password is the email address; user must change on first login
            $user = User::create([
                'name'                => $validated['name'],
                'email'               => $validated['email'],
                'password'            => Hash::make($validated['email']),
                'role'                => 'faculty',
                'department_id'       => $validated['department_id'],
                'is_active'           => true,
                'must_change_password' => true,
            ]);

            FacultyProfile::create([
                'user_id'       => $user->id,
                'department_id' => $validated['department_id'],
                'created_at'    => now(),
            ]);
        });

        return redirect()->route('faculty.index')
            ->with('success', 'Faculty member created. Default password is the email address.');
    }

    public function update(Request $request, User $faculty): RedirectResponse
    {
        Gate::authorize('manage-faculty');

        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'email'         => ['required', 'email', 'unique:users,email,' . $faculty->id],
            'department_id' => ['required', 'exists:departments,id'],
            'is_active'     => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($faculty, $validated) {
            $faculty->update([
                'name'          => $validated['name'],
                'email'         => $validated['email'],
                'department_id' => $validated['department_id'],
                'is_active'     => $validated['is_active'] ?? $faculty->is_active,
            ]);

            if ($faculty->facultyProfile) {
                $faculty->facultyProfile->update(['department_id' => $validated['department_id']]);
            }
        });

        return redirect()->route('faculty.index')
            ->with('success', 'Faculty member updated successfully.');
    }

    public function destroy(User $faculty): RedirectResponse
    {
        Gate::authorize('manage-faculty');

        $faculty->update(['is_active' => false]);

        return redirect()->route('faculty.index')
            ->with('success', 'Faculty member deactivated.');
    }
}
