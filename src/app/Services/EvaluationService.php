<?php

namespace App\Services;

use App\Models\EvaluationPeriod;
use Illuminate\Support\Facades\Cache;

class EvaluationService
{
    public static function getPerformanceLevel(float $avg): string
    {
        if ($avg >= 4.5) return 'Excellent';
        if ($avg >= 3.5) return 'Very Satisfactory';
        if ($avg >= 2.5) return 'Satisfactory';
        if ($avg >= 1.5) return 'Fair';
        return 'Poor';
    }

    public static function performanceBadgeClass(string $level): string
    {
        return match ($level) {
            'Excellent'          => 'bg-green-100 text-green-700',
            'Very Satisfactory'  => 'bg-blue-100 text-blue-700',
            'Satisfactory'       => 'bg-amber-100 text-amber-700',
            'Fair'               => 'bg-orange-100 text-orange-700',
            'Poor'               => 'bg-red-100 text-red-700',
            default              => 'bg-gray-100 text-gray-700',
        };
    }

    public static function computeWeightedResult(
        ?float $studentAvg,
        ?float $deanAvg,
        ?float $selfAvg,
        ?float $peerAvg
    ): array {
        $weights = ['student' => 0.40, 'dean' => 0.40, 'self' => 0.10, 'peer' => 0.10];
        $scores  = ['student' => $studentAvg, 'dean' => $deanAvg, 'self' => $selfAvg, 'peer' => $peerAvg];

        $totalWeight = 0;
        $weightedSum = 0;

        foreach ($scores as $key => $score) {
            if ($score !== null && $score > 0) {
                $weightedSum += $score * $weights[$key];
                $totalWeight += $weights[$key];
            }
        }

        $weightedAvg = $totalWeight > 0 ? round($weightedSum / $totalWeight, 2) : 0;

        return [
            'weighted_average' => $weightedAvg,
            'performance_level' => self::getPerformanceLevel($weightedAvg),
            'components'        => $scores,
        ];
    }

    public static function getOpenEvaluationPeriod(): ?EvaluationPeriod
    {
        $id = Cache::remember('open_evaluation_period_id', 60, function () {
            return EvaluationPeriod::where('is_open', true)
                ->where('start_date', '<=', now())
                ->where('end_date', '>=', now())
                ->value('id');
        });

        return $id ? EvaluationPeriod::find($id) : null;
    }

    public static function clearCache(): void
    {
        Cache::forget('open_evaluation_period_id');
    }

    public static function isEvaluationOpen(): bool
    {
        return self::getOpenEvaluationPeriod() !== null;
    }
}
