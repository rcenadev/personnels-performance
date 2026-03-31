<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subject extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'code',
        'title',
        'department_id',
        'course',
        'year_level',
        'section',
        'semester',
        'school_year',
        'catalog_id',
    ];

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
