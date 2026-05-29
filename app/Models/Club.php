<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Club extends Model
{
    use SoftDeletes;
    
    protected $fillable = ['name', 'department_scope', 'patron_staff_id', 'student_leader_id', 'created_by', 'updated_by'];

    public function patron(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'patron_staff_id');
    }

    public function studentLeader(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_leader_id');
    }
}
