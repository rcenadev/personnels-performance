<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Criterion extends Model
{
    protected $table = 'criteria';

    public $timestamps = false;

    protected $fillable = [
        'name',
        'personnel_type',
        'evaluator_group',
    ];

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'criteria_id');
    }
}
