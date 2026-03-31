<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Criterion;
use App\Models\Question;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CriteriaController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-criteria');

        // Load all criteria with their questions, grouped by evaluator_group
        $criteriaByGroup = Criterion::with('questions')
            ->orderBy('evaluator_group')
            ->orderBy('name')
            ->get()
            ->groupBy('evaluator_group');

        return view('criteria.index', compact('criteriaByGroup'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-criteria');

        $validated = $request->validate([
            'name'              => ['required', 'string', 'max:255'],
            'personnel_type'    => ['required', 'string', 'in:teaching,non-teaching'],
            'evaluator_group'   => ['required', 'string', 'in:student,dean,self,peer'],
            'questions'         => ['required', 'array', 'min:1'],
            'questions.*'       => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($validated) {
            $criterion = Criterion::create([
                'name'            => $validated['name'],
                'personnel_type'  => $validated['personnel_type'],
                'evaluator_group' => $validated['evaluator_group'],
            ]);

            foreach ($validated['questions'] as $questionText) {
                if (trim($questionText) === '') {
                    continue;
                }
                Question::create([
                    'criteria_id'   => $criterion->id,
                    'question_text' => $questionText,
                ]);
            }
        });

        return redirect()->route('criteria.index')
            ->with('success', 'Criterion and questions created successfully.');
    }

    public function update(Request $request, Criterion $criterion): RedirectResponse
    {
        Gate::authorize('manage-criteria');

        $validated = $request->validate([
            'name'            => ['required', 'string', 'max:255'],
            'personnel_type'  => ['required', 'string', 'in:teaching,non-teaching'],
            'evaluator_group' => ['required', 'string', 'in:student,dean,self,peer'],
            'questions'       => ['sometimes', 'array'],
            'questions.*'     => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($criterion, $validated) {
            $criterion->update([
                'name'            => $validated['name'],
                'personnel_type'  => $validated['personnel_type'],
                'evaluator_group' => $validated['evaluator_group'],
            ]);

            // Replace all questions if provided
            if (isset($validated['questions'])) {
                $criterion->questions()->delete();

                foreach ($validated['questions'] as $questionText) {
                    if (trim($questionText) === '') {
                        continue;
                    }
                    Question::create([
                        'criteria_id'   => $criterion->id,
                        'question_text' => $questionText,
                    ]);
                }
            }
        });

        return redirect()->route('criteria.index')
            ->with('success', 'Criterion updated successfully.');
    }

    public function destroy(Criterion $criterion): RedirectResponse
    {
        Gate::authorize('manage-criteria');

        DB::transaction(function () use ($criterion) {
            $criterion->questions()->delete();
            $criterion->delete();
        });

        return redirect()->route('criteria.index')
            ->with('success', 'Criterion and its questions deleted.');
    }
}
