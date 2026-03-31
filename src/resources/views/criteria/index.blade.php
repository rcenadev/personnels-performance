@extends('layouts.app')

@section('title', 'Criteria')
@section('page-title', 'Evaluation Criteria')

@section('content')
<div class="flex justify-between items-center gap-4 mb-5 flex-wrap animate-slide-up">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Evaluation Criteria</h1>
        <p class="text-sm text-gray-500 mt-1">Manage criteria and questions used in evaluations.</p>
    </div>
</div>

{{-- Add Button + Count --}}
<div class="flex gap-4 items-center mb-6">
    @can('manage-criteria')
    <button type="button" class="inline-flex items-center gap-2 bg-blue-600 text-white px-4 py-2.5 rounded-xl font-semibold hover:bg-blue-700 transition-all hover:-translate-y-0.5 shadow-sm" onclick="document.getElementById('addCriterionModal').style.display='flex'">+ Add Criterion</button>
    @endcan
    <span class="text-gray-500 text-sm">{{ collect($criteriaByGroup)->flatten()->count() }} total</span>
</div>

{{-- Tabs for groups --}}
<div class="mb-5">
    <div class="flex gap-2 flex-wrap border-b-2 border-gray-200 pb-0">
        @foreach(['student' => 'Student', 'dean' => 'Dean / Head', 'self' => 'Self', 'peer' => 'Peer'] as $groupKey => $groupLabel)
            <button type="button"
                class="tab-btn px-4 py-2.5 rounded-t-xl font-semibold text-sm transition {{ request('group', 'student') === $groupKey ? 'bg-blue-600 text-white' : 'bg-gray-200 text-slate-900 hover:bg-gray-300' }}"
                onclick="showTab('{{ $groupKey }}')">
                {{ $groupLabel }}
                @if(isset($criteriaByGroup[$groupKey]))
                    <span class="inline-flex items-center px-1.5 py-0.5 rounded-full text-xs font-bold bg-white/30 ml-1">{{ $criteriaByGroup[$groupKey]->count() }}</span>
                @endif
            </button>
        @endforeach
    </div>
</div>

@foreach(['student' => 'Student', 'dean' => 'Dean / Head', 'self' => 'Self', 'peer' => 'Peer'] as $groupKey => $groupLabel)
<div class="tab-content" id="tab-{{ $groupKey }}" {!! request('group', 'student') === $groupKey ? '' : 'style="display:none;"' !!}>
    <h3 class="mb-3.5 text-gray-500 text-sm uppercase tracking-wider font-semibold">
        {{ $groupLabel }} Criteria
    </h3>

    @if(isset($criteriaByGroup[$groupKey]) && $criteriaByGroup[$groupKey]->count() > 0)
        @foreach($criteriaByGroup[$groupKey] as $criterion)
        <div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden transition hover:shadow-md mb-4">
            <div class="px-5 py-3.5 border-b border-gray-200 flex justify-between items-center">
                <div>
                    <span class="font-bold text-slate-900">{{ $criterion->name }}</span>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-700 ml-2">{{ ucfirst($criterion->personnel_type) }}</span>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700 ml-1">{{ $criterion->questions->count() }} questions</span>
                </div>
                @can('manage-criteria')
                <div class="flex gap-1.5">
                    <button type="button" class="inline-flex items-center gap-2 bg-gray-200 text-slate-900 px-3 py-1.5 rounded-xl text-sm font-semibold hover:bg-gray-300 transition"
                        onclick="openEditCriterion({{ $criterion->id }}, '{{ addslashes($criterion->name) }}', '{{ $criterion->personnel_type }}', '{{ $criterion->evaluator_group }}')">
                        Edit
                    </button>
                    <form method="POST" action="{{ route('criteria.destroy', $criterion->id) }}"
                          onsubmit="return confirm('Delete this criterion and all its questions?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="inline-flex items-center gap-2 bg-red-600 text-white px-3 py-1.5 rounded-xl text-sm font-semibold hover:bg-red-700 transition">Delete</button>
                    </form>
                </div>
                @endcan
            </div>
            @if($criterion->questions->count() > 0)
            <div class="p-5 pt-3">
                <ol class="pl-5 m-0 list-decimal">
                    @foreach($criterion->questions as $question)
                        <li class="py-1.5 text-sm border-b border-gray-100 text-slate-700">
                            {{ $question->question_text }}
                        </li>
                    @endforeach
                </ol>
            </div>
            @endif
        </div>
        @endforeach
    @else
        <div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden transition hover:shadow-md">
            <div class="p-5 text-center text-gray-500 py-8">
                No criteria defined for the {{ $groupLabel }} evaluator group.
            </div>
        </div>
    @endif
</div>
@endforeach

{{-- Add Criterion Modal --}}
<div id="addCriterionModal" class="hidden fixed inset-0 bg-slate-900/50 z-[2000] items-center justify-center">
    <div class="bg-white rounded-2xl p-7 w-full max-w-[520px] max-h-[90vh] overflow-y-auto shadow-2xl">
        <h3 class="mb-5 text-lg font-bold text-slate-900">Add Criterion</h3>
        <form method="POST" action="{{ route('criteria.store') }}">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="mb-4">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5" for="cr_name">Criterion Name</label>
                    <input type="text" name="name" id="cr_name" class="w-full border border-gray-200 bg-white rounded-xl px-3.5 py-3 outline-none transition focus:border-blue-600 focus:ring-4 focus:ring-blue-600/10"
                           placeholder="e.g. Teaching Effectiveness" value="{{ old('name') }}" required>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5" for="cr_personnel">Personnel Type</label>
                    <select name="personnel_type" id="cr_personnel" class="w-full border border-gray-200 bg-white rounded-xl px-3.5 py-3 outline-none transition focus:border-blue-600 focus:ring-4 focus:ring-blue-600/10" required>
                        <option value="">-- Select Type --</option>
                        <option value="teaching" {{ old('personnel_type') === 'teaching' ? 'selected' : '' }}>Teaching</option>
                        <option value="non-teaching" {{ old('personnel_type') === 'non-teaching' ? 'selected' : '' }}>Non-Teaching</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5" for="cr_group">Evaluator Group</label>
                    <select name="evaluator_group" id="cr_group" class="w-full border border-gray-200 bg-white rounded-xl px-3.5 py-3 outline-none transition focus:border-blue-600 focus:ring-4 focus:ring-blue-600/10" required>
                        <option value="">-- Select Group --</option>
                        <option value="student" {{ old('evaluator_group') === 'student' ? 'selected' : '' }}>Student</option>
                        <option value="dean" {{ old('evaluator_group') === 'dean' ? 'selected' : '' }}>Dean / Head</option>
                        <option value="self" {{ old('evaluator_group') === 'self' ? 'selected' : '' }}>Self</option>
                        <option value="peer" {{ old('evaluator_group') === 'peer' ? 'selected' : '' }}>Peer</option>
                    </select>
                </div>
            </div>

            <div class="mb-4">
                <label class="block text-sm font-semibold text-slate-700 mb-2">Questions</label>
                <div id="questionsContainer">
                    <div class="question-input-row flex gap-2 mb-2">
                        <input type="text" name="questions[]" class="w-full border border-gray-200 bg-white rounded-xl px-3.5 py-3 outline-none transition focus:border-blue-600 focus:ring-4 focus:ring-blue-600/10"
                               placeholder="Question 1" value="{{ old('questions.0') }}" required>
                        <button type="button" class="inline-flex items-center gap-2 bg-red-600 text-white px-3 py-1.5 rounded-xl text-sm font-semibold hover:bg-red-700 transition shrink-0" onclick="removeQuestion(this)">Remove</button>
                    </div>
                </div>
                <button type="button" class="inline-flex items-center gap-2 bg-gray-200 text-slate-900 px-3 py-1.5 rounded-xl text-sm font-semibold hover:bg-gray-300 transition" onclick="addQuestion()">+ Add Question</button>
            </div>

            <div class="flex gap-2.5 mt-1.5">
                <button type="submit" class="inline-flex items-center gap-2 bg-blue-600 text-white px-4 py-2.5 rounded-xl font-semibold hover:bg-blue-700 transition-all hover:-translate-y-0.5 shadow-sm">Save Criterion</button>
                <button type="button" class="inline-flex items-center gap-2 bg-gray-200 text-slate-900 px-4 py-2.5 rounded-xl font-semibold hover:bg-gray-300 transition" onclick="document.getElementById('addCriterionModal').style.display='none'">Cancel</button>
            </div>
        </form>
    </div>
</div>

{{-- Edit Criterion Modal --}}
<div id="editCriterionModal" class="hidden fixed inset-0 bg-slate-900/50 z-[2000] items-center justify-center">
    <div class="bg-white rounded-2xl p-7 w-full max-w-[520px] max-h-[90vh] overflow-y-auto shadow-2xl">
        <h3 class="mb-5 text-lg font-bold text-slate-900">Edit Criterion</h3>
        <form method="POST" id="editCriterionForm">
            @csrf @method('PUT')
            <div class="mb-4">
                <label class="block text-sm font-semibold text-slate-700 mb-1.5">Criterion Name</label>
                <input type="text" name="name" id="ecr_name" class="w-full border border-gray-200 bg-white rounded-xl px-3.5 py-3 outline-none transition focus:border-blue-600 focus:ring-4 focus:ring-blue-600/10" required>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-semibold text-slate-700 mb-1.5">Personnel Type</label>
                <select name="personnel_type" id="ecr_personnel" class="w-full border border-gray-200 bg-white rounded-xl px-3.5 py-3 outline-none transition focus:border-blue-600 focus:ring-4 focus:ring-blue-600/10" required>
                    <option value="teaching">Teaching</option>
                    <option value="non-teaching">Non-Teaching</option>
                </select>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-semibold text-slate-700 mb-1.5">Evaluator Group</label>
                <select name="evaluator_group" id="ecr_group" class="w-full border border-gray-200 bg-white rounded-xl px-3.5 py-3 outline-none transition focus:border-blue-600 focus:ring-4 focus:ring-blue-600/10" required>
                    <option value="student">Student</option>
                    <option value="dean">Dean / Head</option>
                    <option value="self">Self</option>
                    <option value="peer">Peer</option>
                </select>
            </div>
            <p class="text-sm text-gray-500 mb-3">
                Leave questions empty to keep existing ones, or add new ones to replace all.
            </p>
            <div id="editQuestionsContainer"></div>
            <button type="button" class="inline-flex items-center gap-2 bg-gray-200 text-slate-900 px-3 py-1.5 rounded-xl text-sm font-semibold hover:bg-gray-300 transition mb-4" onclick="addEditQuestion()">+ Add Question</button>
            <div class="flex gap-2.5">
                <button type="submit" class="inline-flex items-center gap-2 bg-blue-600 text-white px-4 py-2.5 rounded-xl font-semibold hover:bg-blue-700 transition-all hover:-translate-y-0.5 shadow-sm">Save Changes</button>
                <button type="button" class="inline-flex items-center gap-2 bg-gray-200 text-slate-900 px-4 py-2.5 rounded-xl font-semibold hover:bg-gray-300 transition" onclick="document.getElementById('editCriterionModal').style.display='none'">Cancel</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
@if($errors->any() && !old('_method'))
    document.getElementById('addCriterionModal').style.display = 'flex';
@endif

document.getElementById('addCriterionModal')?.addEventListener('click', function(e) {
    if (e.target === this) this.style.display = 'none';
});
document.getElementById('editCriterionModal')?.addEventListener('click', function(e) {
    if (e.target === this) this.style.display = 'none';
});

let questionCount = 1;

function addQuestion() {
    questionCount++;
    const container = document.getElementById('questionsContainer');
    const row = document.createElement('div');
    row.className = 'question-input-row flex gap-2 mb-2';
    row.innerHTML = `
        <input type="text" name="questions[]" class="w-full border border-gray-200 bg-white rounded-xl px-3.5 py-3 outline-none transition focus:border-blue-600 focus:ring-4 focus:ring-blue-600/10" placeholder="Question ${questionCount}" required>
        <button type="button" class="inline-flex items-center gap-2 bg-red-600 text-white px-3 py-1.5 rounded-xl text-sm font-semibold hover:bg-red-700 transition shrink-0" onclick="removeQuestion(this)">Remove</button>
    `;
    container.appendChild(row);
}

function removeQuestion(btn) {
    const rows = document.querySelectorAll('#questionsContainer .question-input-row');
    if (rows.length > 1) {
        btn.parentElement.remove();
    }
}

function addEditQuestion() {
    const container = document.getElementById('editQuestionsContainer');
    const count = container.querySelectorAll('input').length + 1;
    const row = document.createElement('div');
    row.className = 'flex gap-2 mb-2';
    row.innerHTML = `
        <input type="text" name="questions[]" class="w-full border border-gray-200 bg-white rounded-xl px-3.5 py-3 outline-none transition focus:border-blue-600 focus:ring-4 focus:ring-blue-600/10" placeholder="Question ${count}">
        <button type="button" class="inline-flex items-center gap-2 bg-red-600 text-white px-3 py-1.5 rounded-xl text-sm font-semibold hover:bg-red-700 transition shrink-0" onclick="this.parentElement.remove()">Remove</button>
    `;
    container.appendChild(row);
}

function openEditCriterion(id, name, personnel, group) {
    document.getElementById('editCriterionForm').action = '/admin/criteria/' + id;
    document.getElementById('ecr_name').value = name;
    document.getElementById('ecr_personnel').value = personnel;
    document.getElementById('ecr_group').value = group;
    document.getElementById('editQuestionsContainer').innerHTML = '';
    document.getElementById('editCriterionModal').style.display = 'flex';
}

function showTab(key) {
    document.querySelectorAll('.tab-content').forEach(el => el.style.display = 'none');
    document.getElementById('tab-' + key).style.display = 'block';
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('bg-blue-600', 'text-white');
        btn.classList.add('bg-gray-200', 'text-slate-900', 'hover:bg-gray-300');
    });
    event.currentTarget.classList.remove('bg-gray-200', 'text-slate-900', 'hover:bg-gray-300');
    event.currentTarget.classList.add('bg-blue-600', 'text-white');
}
</script>
@endpush
