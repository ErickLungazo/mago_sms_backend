<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CourseUnit extends Model
{
    use SoftDeletes;
    
    protected $fillable = ['course_id', 'name', 'created_by', 'updated_by'];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
