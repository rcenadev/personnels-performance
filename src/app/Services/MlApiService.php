<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class MlApiService
{
    private string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('services.ml_api.url', 'http://ml-api:8000');
    }

    /**
     * Request a performance prediction from the ML API.
     *
     * @param  float  $avgScore        Average evaluation score for the faculty member.
     * @param  int    $responseCount   Number of evaluation responses collected.
     * @param  float  $previousScore   Average score from the previous evaluation period.
     * @param  float  $improvementRate Rate of score change between periods (decimal).
     * @return array<string, mixed>    Decoded JSON response or an error array.
     */
    public function predict(
        float $avgScore,
        int   $responseCount,
        float $previousScore   = 0.0,
        float $improvementRate = 0.0,
    ): array {
        $response = Http::timeout(10)->post("{$this->baseUrl}/predict", [
            'avg_score'        => $avgScore,
            'response_count'   => $responseCount,
            'previous_score'   => $previousScore,
            'improvement_rate' => $improvementRate,
        ]);

        if ($response->failed()) {
            return ['error' => 'ML API unavailable'];
        }

        return $response->json();
    }

    /**
     * Trigger the ML API to train on data from the current evaluation term.
     *
     * @return array<string, mixed> Decoded JSON response or an error array.
     */
    public function trainCurrentTerm(): array
    {
        $response = Http::timeout(30)->get("{$this->baseUrl}/train-current-term");

        if ($response->failed()) {
            return ['error' => 'ML API unavailable'];
        }

        return $response->json();
    }
}
