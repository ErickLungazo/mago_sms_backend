<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use SoftDeletes;
    
    public $incrementing = false;
    protected $keyType = 'string';

    protected $guarded = [];
    protected $fillable = ['id', 'course_id', 'name', 'national_id_or_birth_cert', 'phone', 'county', 'gender', 'intake_year', 'age', 'dob', 'home_address', 'residence', 'funding', 'satisfaction', 'status', 'special_needs_notes', 'created_by', 'updated_by'];

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'student_id', 'id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function careerProfile(): HasOne
    {
        return $this->hasOne(CareerProfile::class);
    }

    public function satisfactionSurveys(): HasMany
    {
        return $this->hasMany(SatisfactionSurvey::class);
    }

    public function counsellingSessions(): HasMany
    {
        return $this->hasMany(CounsellingSession::class);
    }

    public function interventions(): HasMany
    {
        return $this->hasMany(Intervention::class);
    }

    public function jobPlacements(): HasMany
    {
        return $this->hasMany(JobPlacement::class);
    }
}
