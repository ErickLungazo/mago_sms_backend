<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Intervention extends Model
{
    use SoftDeletes;
    
    protected $guarded = [];
    protected $fillable = ['student_id', 'type', 'action_notes', 'logged_by_staff_id', 'status', 'created_by', 'updated_by'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function loggedBy(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'logged_by_staff_id');
    }
}
