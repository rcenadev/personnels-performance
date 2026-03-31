<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FacultyProfile extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'department_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function subjectAssignments(): HasMany
    {
        return $this->hasMany(SubjectAssignment::class, 'faculty_id');
    }

    public function evaluationAnswers(): HasMany
    {
        return $this->hasMany(EvaluationAnswer::class, 'faculty_id');
    }

    public function evaluationFeedback(): HasMany
    {
        return $this->hasMany(EvaluationFeedback::class, 'faculty_id');
    }

    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class, 'faculty_id');
    }

    public function deanEvaluationAnswers(): HasMany
    {
        return $this->hasMany(DeanEvaluationAnswer::class, 'faculty_id');
    }

    public function deanEvaluationFeedback(): HasMany
    {
        return $this->hasMany(DeanEvaluationFeedback::class, 'faculty_id');
    }

    public function peerEvaluationAnswersAsEvaluator(): HasMany
    {
        return $this->hasMany(FacultyPeerEvaluationAnswer::class, 'evaluator_faculty_id');
    }

    public function peerEvaluationAnswersAsEvaluatee(): HasMany
    {
        return $this->hasMany(FacultyPeerEvaluationAnswer::class, 'evaluatee_faculty_id');
    }

    public function peerEvaluationFeedbackAsEvaluator(): HasMany
    {
        return $this->hasMany(FacultyPeerEvaluationFeedback::class, 'evaluator_faculty_id');
    }

    public function peerEvaluationFeedbackAsEvaluatee(): HasMany
    {
        return $this->hasMany(FacultyPeerEvaluationFeedback::class, 'evaluatee_faculty_id');
    }
}
