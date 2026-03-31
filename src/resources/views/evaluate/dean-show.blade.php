@extends('layouts.app')

@section('title', 'Evaluate ' . $facultyUser->name)
@section('page-title', 'Faculty Evaluation Form')

@section('content')
<div class="flex justify-between items-center gap-4 mb-5 flex-wrap animate-slide-up">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Evaluating: {{ $facultyUser->name }}</h1>
        <p class="text-sm text-gray-500 mt-1">
            Period: {{ $period->school_year }} &mdash; {{ $period->semester }}
        </p>
    </div>
    <a href="{{ route('evaluate.index') }}" class="bg-gray-200 text-slate-900 px-4 py-2.5 rounded-xl font-semibold hover:bg-gray-300 transition">Back to List</a>
</div>

{{-- Faculty Info Card --}}
<div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden mb-5">
    <div class="p-5 flex items-center gap-4">
        <div class="w-13 h-13 rounded-full bg-blue-600 text-white grid place-items-center text-xl font-bold shrink-0" style="width:52px;height:52px;">
            {{ strtoupper(substr($facultyUser->name, 0, 1)) }}
        </div>
        <div>
            <div class="text-lg font-bold text-gray-900">{{ $facultyUser->name }}</div>
            <div class="text-gray-400 text-sm">{{ $facultyUser->email }}</div>
        </div>
    </div>
</div>

{{-- Evaluation Form --}}
<form method="POST" action="{{ route('evaluate.store') }}" id="evaluationForm">
    @csrf
    <input type="hidden" name="type" value="dean">
    <input type="hidden" name="faculty_id" value="{{ $profile->id }}">

    @forelse($criteria as $criterion)
    <div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden mb-4">
        <div class="px-5 py-3.5 border-b border-gray-200 flex justify-between items-center gap-3">
            <div>
                <div class="text-base font-bold text-blue-600">{{ $criterion->name }}</div>
                <div class="text-sm text-gray-400 mt-0.5">{{ $criterion->questions->count() }} questions</div>
            </div>
        </div>
        <div class="p-5">
            {{-- Rating Scale Header --}}
            <div class="flex gap-1 mb-3 py-2 border-b border-gray-200">
                <div class="flex-1 text-xs font-semibold text-gray-400">Question</div>
                @foreach([1 => 'Poor', 2 => 'Fair', 3 => 'Satisfactory', 4 => 'Very Good', 5 => 'Excellent'] as $val => $label)
                    <div class="w-16 text-center text-xs font-semibold text-gray-400">
                        {{ $val }}<br><span class="font-normal">{{ $label }}</span>
                    </div>
                @endforeach
            </div>

            @foreach($criterion->questions as $question)
            <div class="flex gap-1 items-center py-2.5 border-b border-gray-50">
                <div class="flex-1 text-sm leading-relaxed">{{ $question->question_text }}</div>
                @for($r = 1; $r <= 5; $r++)
                    <div class="w-16 flex justify-center">
                        <label class="cursor-pointer flex flex-col items-center gap-1">
                            <input type="radio" name="ratings[{{ $question->id }}]"
                                   value="{{ $r }}"
                                   required
                                   class="w-4.5 h-4.5 cursor-pointer accent-blue-600" style="width:18px;height:18px;">
                            <span class="text-xs text-gray-400">{{ $r }}</span>
                        </label>
                    </div>
                @endfor
            </div>
            @endforeach
        </div>
    </div>
    @empty
    <div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="p-10 text-center text-gray-400">
            No criteria have been set up for dean evaluations. Please contact the administrator.
        </div>
    </div>
    @endforelse

    @if($criteria->count() > 0)
    {{-- Comment --}}
    <div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden mb-4">
        <div class="px-5 py-3.5 border-b border-gray-200 flex justify-between items-center gap-3">
            <span class="font-semibold text-gray-900">Additional Comments</span>
        </div>
        <div class="p-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1.5" for="comment">Comment (optional)</label>
                <textarea name="comment" id="comment"
                          class="w-full rounded-xl border border-gray-300 px-4 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition"
                          placeholder="Provide any additional feedback or observations..."
                          maxlength="2000">{{ old('comment') }}</textarea>
            </div>
        </div>
    </div>

    {{-- Submit --}}
    <div class="flex gap-3 items-center">
        <button type="submit" class="bg-blue-600 text-white px-4 py-2.5 rounded-xl font-semibold hover:bg-blue-700 transition shadow-sm"
                onclick="return confirm('Submit this evaluation? This action cannot be undone.')">
            Submit Evaluation
        </button>
        <a href="{{ route('evaluate.index') }}" class="bg-gray-200 text-slate-900 px-4 py-2.5 rounded-xl font-semibold hover:bg-gray-300 transition">Cancel</a>
        <span class="text-gray-400 text-sm">All questions must be answered before submitting.</span>
    </div>
    @endif
</form>
@endsection
