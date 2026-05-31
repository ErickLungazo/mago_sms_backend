<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    use SoftDeletes;
    
    protected $fillable = ['department_id', 'certification_level_id', 'name', 'duration', 'certification_type', 'created_by', 'updated_by'];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function certificationLevel(): BelongsTo
    {
        return $this->belongsTo(CertificationLevel::class);
    }

    public function units(): HasMany
    {
        return $this->hasMany(CourseUnit::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }
}
