<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobPlacement extends Model
{
    use SoftDeletes;
    
    protected $guarded = [];
    protected $fillable = ['student_id', 'employer_name', 'position_role', 'start_date', 'salary', 'placement_type', 'created_by', 'updated_by'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
