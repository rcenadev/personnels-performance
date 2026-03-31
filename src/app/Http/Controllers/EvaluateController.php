<?php

namespace App\Http\Controllers;

use App\Models\Criterion;
use App\Models\DeanEvaluationAnswer;
use App\Models\DeanEvaluationFeedback;
use App\Models\EvaluationAnswer;
use App\Models\EvaluationFeedback;
use App\Models\FacultyPeerEvaluationAnswer;
use App\Models\FacultyPeerEvaluationFeedback;
use App\Models\FacultyProfile;
use App\Models\SelfEvaluationResult;
use App\Models\Subject;
use App\Models\SubjectAssignment;
use App\Models\User;
use App\Policies\EvaluationPolicy;
use App\Services\EvaluationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EvaluateController extends Controller
{
    /**
     * List evaluations available to the current user.
     */
    public function index(): View|RedirectResponse
    {
        $user = auth()->user();

        if ($user->can('submit-dean-evaluation')) {
            return $this->deanIndex();
        }

        if ($user->can('submit-self-evaluation') || $user->can('submit-peer-evaluation')) {
            return $this->facultyIndex();
        }

        if ($user->can('submit-student-evaluation')) {
            return $this->studentIndex();
        }

        abort(403, 'You do not have permission to access evaluations.');
    }

    /**
     * Show the evaluation form for a specific type.
     */
    public function show(Request $request, string $type, int $facultyId, ?int $subjectId = null): View
    {
        return match ($type) {
            'dean'    => $this->deanShow($facultyId),
            'student' => $this->studentShow($facultyId, $subjectId),
            'self', 'peer' => $this->facultyShow($facultyId, $type),
            default   => abort(404, 'Invalid evaluation type.'),
        };
    }

    /**
     * Store an evaluation submission.
     */
    public function store(Request $request): RedirectResponse
    {
        $type = $request->input('type');

        return match ($type) {
            'dean'    => $this->deanStore($request),
            'student' => $this->studentStore($request),
            'self', 'peer' => $this->facultyStore($request),
            default   => abort(404, 'Invalid evaluation type.'),
        };
    }

    // -------------------------------------------------------------------------
    // Dean Evaluation
    // -------------------------------------------------------------------------

    private function deanIndex(): View
    {
        Gate::authorize('submit-dean-evaluation');

        $dean   = auth()->user();
        $period = EvaluationService::getOpenEvaluationPeriod();

        $facultyUsers = User::with('facultyProfile')
            ->where('role', 'faculty')
            ->where('department_id', $dean->department_id)
            ->where('is_active', true)
            ->get();

        $evaluatedProfileIds = collect();
        if ($period && $facultyUsers->isNotEmpty()) {
            $profileIds = $facultyUsers->pluck('facultyProfile.id')->filter();

            $evaluatedProfileIds = DeanEvaluationFeedback::whereIn('faculty_id', $profileIds)
                ->where('dean_user_id', $dean->id)
                ->where('semester', $period->semester)
                ->where('school_year', $period->school_year)
                ->pluck('faculty_id')
                ->flip();
        }

        $faculty = $facultyUsers->map(function (User $user) use ($evaluatedProfileIds) {
            $profile = $user->facultyProfile;

            return [
                'user'          => $user,
                'profile'       => $profile,
                'has_evaluated' => $profile && $evaluatedProfileIds->has($profile->id),
            ];
        });

        return view('evaluate.dean-index', compact('faculty', 'period', 'dean'));
    }

    private function deanShow(int $facultyId): View
    {
        $dean        = auth()->user();
        $period      = EvaluationService::getOpenEvaluationPeriod();
        $facultyUser = User::with('facultyProfile')->findOrFail($facultyId);
        $profile     = $facultyUser->facultyProfile;

        abort_if(!$profile, 404, 'Faculty profile not found.');

        $policy = app(EvaluationPolicy::class);
        abort_unless(
            $policy->submitDeanEvaluation($dean, $profile),
            403,
            'Cannot evaluate: either already evaluated, period closed, or faculty not in your department.'
        );

        if ($period) {
            $alreadyDone = DeanEvaluationFeedback::where('faculty_id', $profile->id)
                ->where('dean_user_id', $dean->id)
                ->where('semester', $period->semester)
                ->where('school_year', $period->school_year)
                ->exists();

            if ($alreadyDone) {
                return redirect()->route('evaluate.index')
                    ->with('info', 'You have already evaluated this faculty member for the current period.');
            }
        }

        $criteria = Criterion::with('questions')
            ->where('evaluator_group', 'dean')
            ->orderBy('name')
            ->get();

        return view('evaluate.dean-show', compact('facultyUser', 'profile', 'criteria', 'period', 'dean'));
    }

    private function deanStore(Request $request): RedirectResponse
    {
        $dean   = auth()->user();
        $period = EvaluationService::getOpenEvaluationPeriod();

        abort_if(!$period, 403, 'No evaluation period is currently open.');

        $validated = $request->validate([
            'faculty_id'   => ['required', 'integer', 'exists:faculty_profiles,id'],
            'ratings'      => ['required', 'array'],
            'ratings.*'    => ['required', 'integer', 'min:1', 'max:5'],
            'comment'      => ['nullable', 'string', 'max:2000'],
        ]);

        $facultyId = $validated['faculty_id'];

        $facultyProfile = FacultyProfile::findOrFail($facultyId);
        $policy = app(EvaluationPolicy::class);
        abort_unless(
            $policy->submitDeanEvaluation($dean, $facultyProfile),
            403,
            'Cannot evaluate: either already evaluated, period closed, or faculty not in your department.'
        );

        $alreadyDone = DeanEvaluationFeedback::where('faculty_id', $facultyId)
            ->where('dean_user_id', $dean->id)
            ->where('semester', $period->semester)
            ->where('school_year', $period->school_year)
            ->exists();

        if ($alreadyDone) {
            return redirect()->route('evaluate.index')
                ->with('info', 'You have already submitted this evaluation.');
        }

        DB::transaction(function () use ($validated, $dean, $period, $facultyId) {
            $ratings = $validated['ratings'];

            foreach ($ratings as $questionId => $rating) {
                $question = \App\Models\Question::find($questionId);
                if (!$question) continue;

                DeanEvaluationAnswer::create([
                    'dean_user_id' => $dean->id,
                    'faculty_id'   => $facultyId,
                    'criteria_id'  => $question->criteria_id,
                    'question_id'  => $questionId,
                    'rating'       => $rating,
                    'semester'     => $period->semester,
                    'school_year'  => $period->school_year,
                    'created_at'   => now(),
                ]);
            }

            $avg   = count($ratings) > 0 ? round(array_sum($ratings) / count($ratings), 2) : 0;
            $level = EvaluationService::getPerformanceLevel($avg);

            DeanEvaluationFeedback::create([
                'dean_user_id'        => $dean->id,
                'faculty_id'          => $facultyId,
                'semester'            => $period->semester,
                'school_year'         => $period->school_year,
                'comment'             => $validated['comment'] ?? null,
                'total_average'       => $avg,
                'performance_level'   => $level,
                'weighted_percentage' => round($avg * 0.40, 2),
                'created_at'          => now(),
            ]);
        });

        return redirect()->route('evaluate.index')
            ->with('success', 'Evaluation submitted successfully.');
    }

    // -------------------------------------------------------------------------
    // Faculty (Self & Peer) Evaluation
    // -------------------------------------------------------------------------

    private function facultyIndex(): View
    {
        $faculty = auth()->user();
        $period  = EvaluationService::getOpenEvaluationPeriod();
        $profile = $faculty->facultyProfile;

        abort_if(!$profile, 404, 'Faculty profile not found.');

        $hasSelfEvaluated = $period
            ? SelfEvaluationResult::where('faculty_id', $profile->id)
                ->where('semester', $period->semester)
                ->where('school_year', $period->school_year)
                ->exists()
            : false;

        $peerUsers = User::with('facultyProfile')
            ->where('role', 'faculty')
            ->where('department_id', $faculty->department_id)
            ->where('id', '!=', $faculty->id)
            ->where('is_active', true)
            ->get();

        $evaluatedPeerProfileIds = collect();
        if ($period && $peerUsers->isNotEmpty()) {
            $peerProfileIds = $peerUsers->pluck('facultyProfile.id')->filter();

            $evaluatedPeerProfileIds = FacultyPeerEvaluationFeedback::whereIn('evaluatee_faculty_id', $peerProfileIds)
                ->where('evaluator_faculty_id', $profile->id)
                ->where('evaluation_type', 'peer')
                ->where('semester', $period->semester)
                ->where('school_year', $period->school_year)
                ->pluck('evaluatee_faculty_id')
                ->flip();
        }

        $peers = $peerUsers->map(function (User $peer) use ($evaluatedPeerProfileIds) {
            $peerProfile = $peer->facultyProfile;

            return [
                'user'               => $peer,
                'profile'            => $peerProfile,
                'has_peer_evaluated' => $peerProfile && $evaluatedPeerProfileIds->has($peerProfile->id),
            ];
        });

        return view('evaluate.faculty-index', compact(
            'faculty',
            'profile',
            'period',
            'hasSelfEvaluated',
            'peers'
        ));
    }

    private function facultyShow(int $facultyId, string $type): View
    {
        $evaluator = auth()->user();
        $period    = EvaluationService::getOpenEvaluationPeriod();

        abort_if(!$period, 403, 'Evaluation is not currently open.');

        $evaluatorProfile = $evaluator->facultyProfile;
        abort_if(!$evaluatorProfile, 404, 'Your faculty profile was not found.');

        $targetUser    = User::findOrFail($facultyId);
        $targetProfile = FacultyProfile::where('user_id', $facultyId)->firstOrFail();

        $policy = app(EvaluationPolicy::class);

        if ($type === 'self') {
            abort_if($evaluator->id !== $facultyId, 403, 'You may only perform your own self-evaluation.');

            abort_unless(
                $policy->submitSelfEvaluation($evaluator),
                403,
                'Cannot self-evaluate: already done or period closed.'
            );

            $alreadyDone = SelfEvaluationResult::where('faculty_id', $evaluatorProfile->id)
                ->where('semester', $period->semester)
                ->where('school_year', $period->school_year)
                ->exists();

            if ($alreadyDone) {
                return redirect()->route('evaluate.index')
                    ->with('info', 'You have already completed your self-evaluation for this period.');
            }
        }

        if ($type === 'peer') {
            abort_unless(
                $policy->submitPeerEvaluation($evaluator, $targetProfile),
                403,
                'Cannot peer-evaluate: same person, different department, already done, or period closed.'
            );

            $alreadyDone = FacultyPeerEvaluationFeedback::where('evaluator_faculty_id', $evaluatorProfile->id)
                ->where('evaluatee_faculty_id', $targetProfile->id)
                ->where('evaluation_type', 'peer')
                ->where('semester', $period->semester)
                ->where('school_year', $period->school_year)
                ->exists();

            if ($alreadyDone) {
                return redirect()->route('evaluate.index')
                    ->with('info', 'You have already evaluated this peer for the current period.');
            }
        }

        $evaluatorGroup = $type === 'self' ? 'self' : 'peer';

        $criteria = Criterion::with('questions')
            ->where('evaluator_group', $evaluatorGroup)
            ->orderBy('name')
            ->get();

        return view('evaluate.faculty-show', compact(
            'targetUser',
            'targetProfile',
            'evaluatorProfile',
            'criteria',
            'period',
            'type'
        ));
    }

    private function facultyStore(Request $request): RedirectResponse
    {
        $evaluator = auth()->user();
        $period    = EvaluationService::getOpenEvaluationPeriod();

        abort_if(!$period, 403, 'Evaluation is not currently open.');

        $validated = $request->validate([
            'evaluatee_faculty_id' => ['required', 'integer', 'exists:faculty_profiles,id'],
            'type'                 => ['required', 'string', 'in:self,peer'],
            'ratings'              => ['required', 'array'],
            'ratings.*'            => ['required', 'integer', 'min:1', 'max:5'],
            'comment'              => ['nullable', 'string', 'max:2000'],
        ]);

        $evaluatorProfile = $evaluator->facultyProfile;
        abort_if(!$evaluatorProfile, 404, 'Your faculty profile was not found.');

        $evaluateeId    = $validated['evaluatee_faculty_id'];
        $type           = $validated['type'];
        $evaluateeProfile = FacultyProfile::findOrFail($evaluateeId);

        $policy = app(EvaluationPolicy::class);
        if ($type === 'self') {
            abort_unless(
                $policy->submitSelfEvaluation($evaluator),
                403,
                'Cannot self-evaluate: already done or period closed.'
            );
        } else {
            abort_unless(
                $policy->submitPeerEvaluation($evaluator, $evaluateeProfile),
                403,
                'Cannot peer-evaluate: same person, different department, already done, or period closed.'
            );
        }

        DB::transaction(function () use ($validated, $evaluator, $evaluatorProfile, $period, $evaluateeId, $type) {
            $ratings = $validated['ratings'];

            foreach ($ratings as $questionId => $rating) {
                $question = \App\Models\Question::find($questionId);
                if (!$question) continue;

                FacultyPeerEvaluationAnswer::create([
                    'evaluator_faculty_id' => $evaluatorProfile->id,
                    'evaluatee_faculty_id' => $evaluateeId,
                    'evaluation_type'      => $type,
                    'criteria_id'          => $question->criteria_id,
                    'question_id'          => $questionId,
                    'rating'               => $rating,
                    'semester'             => $period->semester,
                    'school_year'          => $period->school_year,
                    'created_at'           => now(),
                ]);
            }

            $avg   = count($ratings) > 0 ? round(array_sum($ratings) / count($ratings), 2) : 0;
            $level = EvaluationService::getPerformanceLevel($avg);

            if ($type === 'self') {
                SelfEvaluationResult::create([
                    'faculty_id'        => $evaluatorProfile->id,
                    'department_id'     => $evaluator->department_id,
                    'semester'          => $period->semester,
                    'school_year'       => $period->school_year,
                    'total_average'     => $avg,
                    'performance_level' => $level,
                    'created_at'        => now(),
                ]);
            } else {
                FacultyPeerEvaluationFeedback::create([
                    'evaluator_faculty_id' => $evaluatorProfile->id,
                    'evaluatee_faculty_id' => $evaluateeId,
                    'evaluation_type'      => 'peer',
                    'semester'             => $period->semester,
                    'school_year'          => $period->school_year,
                    'comment'             => $validated['comment'] ?? null,
                    'total_average'        => $avg,
                    'performance_level'    => $level,
                    'weighted_percentage'  => round($avg * 0.10, 2),
                    'created_at'           => now(),
                ]);
            }
        });

        return redirect()->route('evaluate.index')
            ->with('success', 'Evaluation submitted successfully.');
    }

    // -------------------------------------------------------------------------
    // Student Evaluation
    // -------------------------------------------------------------------------

    private function studentIndex(): View
    {
        Gate::authorize('submit-student-evaluation');

        $student = auth()->user();
        $period  = EvaluationService::getOpenEvaluationPeriod();
        $profile = $student->studentProfile;

        if (!$profile) {
            return view('evaluate.student-index', [
                'subjectItems' => collect(),
                'period'       => $period,
                'student'      => $student,
            ]);
        }

        $assignments = $profile->subjectAssignments()->with(['subject.department'])->get();

        if ($assignments->isEmpty()) {
            return view('evaluate.student-index', [
                'subjectItems' => collect(),
                'period'       => $period,
                'student'      => $student,
            ]);
        }

        $subjectIds = $assignments->pluck('subject_id')->unique()->values();

        $facultyAssignmentsBySubject = SubjectAssignment::with('faculty.user')
            ->whereIn('subject_id', $subjectIds)
            ->get()
            ->groupBy('subject_id');

        $evaluatedKeys = collect();
        if ($period) {
            $evaluatedKeys = EvaluationFeedback::where('student_id', $student->id)
                ->where('semester', $period->semester)
                ->where('school_year', $period->school_year)
                ->whereIn('subject_id', $subjectIds)
                ->selectRaw('CONCAT(faculty_id, ":", subject_id) as lookup_key')
                ->pluck('lookup_key')
                ->flip();
        }

        $subjectItems = $assignments->map(function ($assignment) use ($facultyAssignmentsBySubject, $evaluatedKeys) {
            $subject    = $assignment->subject;
            $subjectFAs = $facultyAssignmentsBySubject->get($subject->id, collect());

            $facultyList = $subjectFAs
                ->filter(fn($fa) => $fa->faculty !== null)
                ->map(function ($fa) use ($subject, $evaluatedKeys) {
                    $facultyProfile = $fa->faculty;
                    $lookupKey      = $facultyProfile->id . ':' . $subject->id;

                    return [
                        'faculty_profile' => $facultyProfile,
                        'faculty_user'    => $facultyProfile->user,
                        'has_evaluated'   => $evaluatedKeys->has($lookupKey),
                    ];
                })
                ->values();

            return [
                'subject'      => $subject,
                'faculty_list' => $facultyList,
            ];
        });

        return view('evaluate.student-index', compact('subjectItems', 'period', 'student'));
    }

    private function studentShow(int $facultyId, ?int $subjectId): View
    {
        abort_if(!$subjectId, 404, 'Subject ID is required.');

        $student = auth()->user();
        $period  = EvaluationService::getOpenEvaluationPeriod();

        $facultyUser    = User::findOrFail($facultyId);
        $facultyProfile = FacultyProfile::where('user_id', $facultyId)->firstOrFail();
        $subject        = Subject::findOrFail($subjectId);

        $policy = app(EvaluationPolicy::class);
        abort_unless(
            $policy->submitStudentEvaluation($student, $facultyProfile, $subject),
            403,
            'Cannot evaluate: not enrolled, already submitted, or evaluation period closed.'
        );

        if ($period) {
            $alreadyDone = EvaluationFeedback::where('student_id', $student->id)
                ->where('faculty_id', $facultyProfile->id)
                ->where('subject_id', $subjectId)
                ->where('semester', $period->semester)
                ->where('school_year', $period->school_year)
                ->exists();

            if ($alreadyDone) {
                return redirect()->route('dashboard')
                    ->with('info', 'You have already evaluated this faculty for this subject.');
            }
        }

        $criteria = Criterion::with('questions')
            ->where('evaluator_group', 'student')
            ->orderBy('name')
            ->get();

        return view('evaluate.student-show', compact(
            'facultyUser',
            'facultyProfile',
            'subject',
            'criteria',
            'period',
            'student'
        ));
    }

    private function studentStore(Request $request): RedirectResponse
    {
        $student = auth()->user();
        $period  = EvaluationService::getOpenEvaluationPeriod();

        abort_if(!$period, 403, 'Evaluation is not currently open.');

        $validated = $request->validate([
            'faculty_id'   => ['required', 'integer', 'exists:faculty_profiles,id'],
            'subject_id'   => ['required', 'integer', 'exists:subjects,id'],
            'ratings'      => ['required', 'array'],
            'ratings.*'    => ['required', 'integer', 'min:1', 'max:5'],
            'comment'      => ['nullable', 'string', 'max:2000'],
        ]);

        $facultyId = $validated['faculty_id'];
        $subjectId = $validated['subject_id'];

        $facultyProfile = FacultyProfile::findOrFail($facultyId);
        $subject        = Subject::findOrFail($subjectId);
        $policy         = app(EvaluationPolicy::class);
        abort_unless(
            $policy->submitStudentEvaluation($student, $facultyProfile, $subject),
            403,
            'Cannot evaluate: not enrolled, already submitted, or evaluation period closed.'
        );

        $alreadyDone = EvaluationFeedback::where('student_id', $student->id)
            ->where('faculty_id', $facultyId)
            ->where('subject_id', $subjectId)
            ->where('semester', $period->semester)
            ->where('school_year', $period->school_year)
            ->exists();

        if ($alreadyDone) {
            return redirect()->route('dashboard')
                ->with('info', 'Evaluation already submitted.');
        }

        DB::transaction(function () use ($validated, $student, $period, $facultyId, $subjectId) {
            $ratings = $validated['ratings'];

            foreach ($ratings as $questionId => $rating) {
                EvaluationAnswer::create([
                    'student_id'  => $student->id,
                    'faculty_id'  => $facultyId,
                    'subject_id'  => $subjectId,
                    'question_id' => $questionId,
                    'rating'      => $rating,
                    'created_at'  => now(),
                ]);
            }

            $avg   = count($ratings) > 0 ? round(array_sum($ratings) / count($ratings), 2) : 0;
            $level = EvaluationService::getPerformanceLevel($avg);

            EvaluationFeedback::create([
                'student_id'        => $student->id,
                'faculty_id'        => $facultyId,
                'subject_id'        => $subjectId,
                'evaluator_type'    => 'student',
                'school_year'       => $period->school_year,
                'semester'          => $period->semester,
                'comment'           => $validated['comment'] ?? null,
                'total_average'     => $avg,
                'performance_level' => $level,
                'created_at'        => now(),
            ]);
        });

        return redirect()->route('evaluate.index')
            ->with('success', 'Evaluation submitted successfully. Thank you!');
    }
}
