@extends('layouts.app')

@section('title', 'Evaluate Faculty')
@section('page-title', 'Evaluate Faculty')

@section('content')
<div class="flex justify-between items-center gap-4 mb-5 flex-wrap animate-slide-up">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Faculty Evaluation</h1>
        <p class="text-sm text-gray-500 mt-1">
            @if($period)
                Period: {{ $period->school_year }} &mdash; {{ $period->semester }}
            @else
                No evaluation period is currently open.
            @endif
        </p>
    </div>
</div>

@if(!$period)
    <div class="rounded-xl border border-amber-300 bg-amber-50 text-amber-800 px-4 py-3 mb-4">
        Evaluations are currently closed. Please wait for the administrator to open an evaluation period.
    </div>
@endif

<div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">
    <div class="px-5 py-3.5 border-b border-gray-200 flex justify-between items-center gap-3">
        <span class="font-semibold text-gray-900">Faculty in Your Department</span>
        <span class="bg-blue-100 text-blue-700 px-2.5 py-1 rounded-full text-xs font-bold">{{ $faculty->count() }} members</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-gray-500 uppercase text-xs tracking-wider">
                <tr>
                    <th class="px-5 py-3 font-semibold">#</th>
                    <th class="px-5 py-3 font-semibold">Name</th>
                    <th class="px-5 py-3 font-semibold">Email</th>
                    <th class="px-5 py-3 font-semibold">Status</th>
                    <th class="px-5 py-3 font-semibold">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($faculty as $index => $item)
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-5 py-3">{{ $index + 1 }}</td>
                    <td class="px-5 py-3 font-bold text-gray-900">{{ $item['user']->name }}</td>
                    <td class="px-5 py-3 text-gray-600">{{ $item['user']->email }}</td>
                    <td class="px-5 py-3">
                        @if($item['has_evaluated'])
                            <span class="bg-green-100 text-green-700 px-2.5 py-1 rounded-full text-xs font-bold">Evaluated</span>
                        @else
                            <span class="bg-amber-100 text-amber-700 px-2.5 py-1 rounded-full text-xs font-bold">Pending</span>
                        @endif
                    </td>
                    <td class="px-5 py-3">
                        @can('submit-dean-evaluation')
                            @if($period && !$item['has_evaluated'])
                                <a href="{{ route('evaluate.show', ['type' => 'dean', 'facultyId' => $item['user']->id]) }}"
                                   class="inline-block bg-blue-600 text-white px-3 py-1.5 rounded-xl text-xs font-semibold hover:bg-blue-700 transition shadow-sm">
                                    Evaluate
                                </a>
                            @elseif($item['has_evaluated'])
                                <span class="text-gray-400 text-sm">Completed</span>
                            @else
                                <span class="text-gray-400 text-sm">Unavailable</span>
                            @endif
                        @endcan
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center text-gray-400 py-8 px-5">
                        No faculty members found in your department.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
