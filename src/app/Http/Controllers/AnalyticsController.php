<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Traits\LoadsFacultyPerformance;
use App\Models\Department;
use App\Services\EvaluationService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    use LoadsFacultyPerformance;

    public function index(Request $request): View
    {
        Gate::authorize('view-analytics');

        $user = auth()->user();

        // Dean/Head users see department-scoped analytics
        if ($user->hasRole(['dean', 'head'])) {
            return $this->departmentAnalytics($request);
        }

        return $this->systemAnalytics($request);
    }

    private function systemAnalytics(Request $request): View
    {
        $period = EvaluationService::getOpenEvaluationPeriod();

        $schoolYear = $request->input('school_year', $period?->school_year);
        $semester   = $request->input('semester', $period?->semester);

        $allFacultyRows = $this->loadFacultyWithPerformance(
            semester:   $semester,
            schoolYear: $schoolYear
        );

        $levelCounts = $allFacultyRows
            ->groupBy('performance_level')
            ->map(fn($rows) => $rows->count());

        $chartLabels = ['Excellent', 'Very Satisfactory', 'Satisfactory', 'Fair', 'Poor'];
        $chartData   = collect($chartLabels)->map(fn($l) => $levelCounts->get($l, 0))->toArray();

        $departmentSummaries = Department::with('facultyProfiles')
            ->where('is_active', true)
            ->get()
            ->map(function (Department $dept) use ($allFacultyRows) {
                $deptRows = $allFacultyRows->filter(
                    fn($row) => $row['user']->department?->id === $dept->id
                );

                $avg = $deptRows->avg('weighted_average');

                return [
                    'department'        => $dept,
                    'faculty_count'     => $deptRows->count(),
                    'average_score'     => $avg ? round($avg, 2) : null,
                    'performance_level' => $avg ? EvaluationService::getPerformanceLevel($avg) : 'N/A',
                ];
            });

        $page    = $request->input('page', 1);
        $perPage = 25;
        $facultyRows = new LengthAwarePaginator(
            $allFacultyRows->forPage($page, $perPage)->values(),
            $allFacultyRows->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('analytics.system', compact(
            'facultyRows',
            'allFacultyRows',
            'chartLabels',
            'chartData',
            'departmentSummaries',
            'schoolYear',
            'semester',
            'period'
        ));
    }

    private function departmentAnalytics(Request $request): View
    {
        $dean       = auth()->user();
        $period     = EvaluationService::getOpenEvaluationPeriod();
        $schoolYear = $request->input('school_year', $period?->school_year);
        $semester   = $request->input('semester', $period?->semester);

        $allFacultyRows = $this->loadFacultyWithPerformance(
            departmentId: $dean->department_id,
            semester:     $semester,
            schoolYear:   $schoolYear,
            deanUserId:   $dean->id
        );

        $levelCounts   = $allFacultyRows->groupBy('performance_level')->map(fn($r) => $r->count());
        $chartLabels   = ['Excellent', 'Very Satisfactory', 'Satisfactory', 'Fair', 'Poor'];
        $chartData     = collect($chartLabels)->map(fn($l) => $levelCounts->get($l, 0))->toArray();
        $departmentAvg = $allFacultyRows->avg('weighted_average');

        $page    = $request->input('page', 1);
        $perPage = 25;
        $facultyRows = new LengthAwarePaginator(
            $allFacultyRows->forPage($page, $perPage)->values(),
            $allFacultyRows->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('analytics.department', compact(
            'facultyRows',
            'allFacultyRows',
            'chartLabels',
            'chartData',
            'departmentAvg',
            'schoolYear',
            'semester',
            'period',
            'dean'
        ));
    }
}
