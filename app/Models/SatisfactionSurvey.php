<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SatisfactionSurvey extends Model
{
    use SoftDeletes;
    
    protected $guarded = [];
    protected $fillable = [
        'student_id', 
        'satisfaction_rating', 
        'influencer', 
        'retention_intent', 
        'alternative_course_id', 
        'primary_challenge', 
        'preferred_course',
        'reason_text', 
        'is_flagged', 
        'created_by',
        'practical_theory_ratio',
        'workshop_equipment_status',
        'learning_materials_access',
        'curriculum_pace',
        'attachment_confidence',
        'primary_academic_roadblock'
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
