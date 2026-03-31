@extends('layouts.app')

@section('title', 'Faculty')
@section('page-title', 'Faculty Management')

@section('content')
<div class="flex justify-between items-center gap-4 mb-5 flex-wrap animate-slide-up">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Faculty</h1>
        <p class="text-sm text-gray-500 mt-1">Manage faculty members and their department assignments.</p>
    </div>
</div>

{{-- Summary Stats + Add Button --}}
<div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden transition hover:shadow-md mb-6">
    <div class="p-5">
        <div class="flex gap-4 items-center mb-4">
            @can('manage-faculty')
            <button type="button" class="inline-flex items-center gap-2 bg-blue-600 text-white px-4 py-2.5 rounded-xl font-semibold hover:bg-blue-700 transition-all hover:-translate-y-0.5 shadow-sm" onclick="document.getElementById('addFacultyModal').style.display='flex'">+ Add Faculty</button>
            @endcan
            <span class="text-gray-500 text-sm">{{ $faculty->total() }} total</span>
        </div>
        <div class="flex gap-3 flex-wrap">
            <div class="flex justify-between items-center py-3 px-5 bg-gray-50 rounded-xl min-w-[200px] gap-6">
                <span class="text-sm text-slate-700">Total Faculty</span>
                <strong class="text-slate-900">{{ $faculty->total() }}</strong>
            </div>
            <div class="flex justify-between items-center py-3 px-5 bg-gray-50 rounded-xl min-w-[200px] gap-6">
                <span class="text-sm text-slate-700">Departments</span>
                <strong class="text-slate-900">{{ $departments->count() }}</strong>
            </div>
        </div>
        <p class="mt-3 text-sm text-gray-500">
            New faculty accounts require a password change on first login.
        </p>
    </div>
</div>

{{-- Faculty list --}}
<div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden transition hover:shadow-md">
    <div class="px-5 py-3.5 border-b border-gray-200 flex justify-between items-center">
        <span class="font-bold text-slate-900">All Faculty</span>
        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-700">{{ $faculty->total() }} total</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full border-collapse min-w-[700px]">
            <thead>
                <tr>
                    <th class="bg-gray-50 text-slate-700 font-bold text-sm px-4 py-3.5 border-b border-gray-200 text-left">#</th>
                    <th class="bg-gray-50 text-slate-700 font-bold text-sm px-4 py-3.5 border-b border-gray-200 text-left">Name</th>
                    <th class="bg-gray-50 text-slate-700 font-bold text-sm px-4 py-3.5 border-b border-gray-200 text-left">Email</th>
                    <th class="bg-gray-50 text-slate-700 font-bold text-sm px-4 py-3.5 border-b border-gray-200 text-left">Department</th>
                    <th class="bg-gray-50 text-slate-700 font-bold text-sm px-4 py-3.5 border-b border-gray-200 text-left">Status</th>
                    @can('manage-faculty')<th class="bg-gray-50 text-slate-700 font-bold text-sm px-4 py-3.5 border-b border-gray-200 text-left">Actions</th>@endcan
                </tr>
            </thead>
            <tbody>
                @forelse($faculty as $member)
                <tr class="hover:bg-blue-50/50 transition-colors">
                    <td class="px-4 py-3.5 border-b border-gray-200 align-middle">{{ ($faculty->currentPage() - 1) * $faculty->perPage() + $loop->iteration }}</td>
                    <td class="px-4 py-3.5 border-b border-gray-200 align-middle"><strong>{{ $member->name }}</strong></td>
                    <td class="px-4 py-3.5 border-b border-gray-200 align-middle">{{ $member->email }}</td>
                    <td class="px-4 py-3.5 border-b border-gray-200 align-middle">{{ $member->department?->name ?? '—' }}</td>
                    <td class="px-4 py-3.5 border-b border-gray-200 align-middle">
                        @if($member->is_active)
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-green-100 text-green-700">Active</span>
                        @else
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-red-100 text-red-700">Inactive</span>
                        @endif
                    </td>
                    @can('manage-faculty')
                    <td class="px-4 py-3.5 border-b border-gray-200 align-middle">
                        <div class="flex gap-1.5">
                            <button type="button" class="inline-flex items-center gap-2 bg-gray-200 text-slate-900 px-3 py-1.5 rounded-xl text-sm font-semibold hover:bg-gray-300 transition"
                                onclick="openEditFaculty({{ $member->id }}, '{{ addslashes($member->name) }}', '{{ addslashes($member->email) }}', {{ $member->department_id ?? 'null' }})">
                                Edit
                            </button>
                            @if($member->is_active)
                                <form method="POST" action="{{ route('faculty.destroy', $member->id) }}"
                                      onsubmit="return confirm('Deactivate this faculty member?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="inline-flex items-center gap-2 bg-red-600 text-white px-3 py-1.5 rounded-xl text-sm font-semibold hover:bg-red-700 transition">Deactivate</button>
                                </form>
                            @endif
                        </div>
                    </td>
                    @endcan
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center text-gray-500 py-8 px-4">
                        No faculty members found. Add one using the button above.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($faculty->hasPages())
    <div class="p-4 flex justify-center">
        {{ $faculty->links() }}
    </div>
    @endif
</div>

{{-- Add Faculty Modal --}}
<div id="addFacultyModal" class="hidden fixed inset-0 bg-slate-900/50 z-[2000] items-center justify-center">
    <div class="bg-white rounded-2xl p-7 w-full max-w-[520px] max-h-[90vh] overflow-y-auto shadow-2xl">
        <h3 class="mb-5 text-lg font-bold text-slate-900">Add Faculty Member</h3>
        <form method="POST" action="{{ route('faculty.store') }}">
            @csrf
            <div class="mb-4">
                <label class="block text-sm font-semibold text-slate-700 mb-1.5" for="name">Full Name</label>
                <input type="text" name="name" id="name" class="w-full border border-gray-200 bg-white rounded-xl px-3.5 py-3 outline-none transition focus:border-blue-600 focus:ring-4 focus:ring-blue-600/10"
                       placeholder="e.g. Juan Dela Cruz" value="{{ old('name') }}" required>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-semibold text-slate-700 mb-1.5" for="email">Email Address</label>
                <input type="email" name="email" id="email" class="w-full border border-gray-200 bg-white rounded-xl px-3.5 py-3 outline-none transition focus:border-blue-600 focus:ring-4 focus:ring-blue-600/10"
                       placeholder="faculty@smcc.edu.ph" value="{{ old('email') }}" required>
                <small class="text-gray-500 text-xs mt-1">Default password will be set to the email address.</small>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-semibold text-slate-700 mb-1.5" for="department_id">Department</label>
                <select name="department_id" id="department_id" class="w-full border border-gray-200 bg-white rounded-xl px-3.5 py-3 outline-none transition focus:border-blue-600 focus:ring-4 focus:ring-blue-600/10" required>
                    <option value="">-- Select Department --</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ old('department_id') == $dept->id ? 'selected' : '' }}>
                            {{ $dept->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2.5 mt-1.5">
                <button type="submit" class="inline-flex items-center gap-2 bg-blue-600 text-white px-4 py-2.5 rounded-xl font-semibold hover:bg-blue-700 transition-all hover:-translate-y-0.5 shadow-sm">Add Faculty</button>
                <button type="button" class="inline-flex items-center gap-2 bg-gray-200 text-slate-900 px-4 py-2.5 rounded-xl font-semibold hover:bg-gray-300 transition" onclick="document.getElementById('addFacultyModal').style.display='none'">Cancel</button>
            </div>
        </form>
    </div>
</div>

{{-- Edit Modal --}}
<div id="editFacultyModal" class="hidden fixed inset-0 bg-slate-900/50 z-[2000] items-center justify-center">
    <div class="bg-white rounded-2xl p-7 w-full max-w-[480px] shadow-2xl">
        <h3 class="mb-5 text-lg font-bold text-slate-900">Edit Faculty Member</h3>
        <form method="POST" id="editFacultyForm">
            @csrf @method('PUT')
            <div class="mb-4">
                <label class="block text-sm font-semibold text-slate-700 mb-1.5" for="edit_name">Full Name</label>
                <input type="text" name="name" id="edit_fname" class="w-full border border-gray-200 bg-white rounded-xl px-3.5 py-3 outline-none transition focus:border-blue-600 focus:ring-4 focus:ring-blue-600/10" required>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-semibold text-slate-700 mb-1.5" for="edit_email">Email</label>
                <input type="email" name="email" id="edit_femail" class="w-full border border-gray-200 bg-white rounded-xl px-3.5 py-3 outline-none transition focus:border-blue-600 focus:ring-4 focus:ring-blue-600/10" required>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-semibold text-slate-700 mb-1.5" for="edit_fdept">Department</label>
                <select name="department_id" id="edit_fdept" class="w-full border border-gray-200 bg-white rounded-xl px-3.5 py-3 outline-none transition focus:border-blue-600 focus:ring-4 focus:ring-blue-600/10" required>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2.5 mt-1.5">
                <button type="submit" class="inline-flex items-center gap-2 bg-blue-600 text-white px-4 py-2.5 rounded-xl font-semibold hover:bg-blue-700 transition-all hover:-translate-y-0.5 shadow-sm">Save Changes</button>
                <button type="button" class="inline-flex items-center gap-2 bg-gray-200 text-slate-900 px-4 py-2.5 rounded-xl font-semibold hover:bg-gray-300 transition" onclick="closeEditFaculty()">Cancel</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
@if($errors->any() && !old('_method'))
    document.getElementById('addFacultyModal').style.display = 'flex';
@endif

document.getElementById('addFacultyModal')?.addEventListener('click', function(e) {
    if (e.target === this) this.style.display = 'none';
});
document.getElementById('editFacultyModal')?.addEventListener('click', function(e) {
    if (e.target === this) this.style.display = 'none';
});

function openEditFaculty(id, name, email, deptId) {
    document.getElementById('editFacultyForm').action = '/admin/faculty/' + id;
    document.getElementById('edit_fname').value = name;
    document.getElementById('edit_femail').value = email;
    if (deptId) document.getElementById('edit_fdept').value = deptId;
    document.getElementById('editFacultyModal').style.display = 'flex';
}
function closeEditFaculty() {
    document.getElementById('editFacultyModal').style.display = 'none';
}
</script>
@endpush
