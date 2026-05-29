<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Staff extends Model
{
    use SoftDeletes;

    protected $fillable = ['department_id', 'name', 'role_title', 'phone', 'email', 'specialisation', 'is_approved', 'created_by', 'updated_by'];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function interventions(): HasMany
    {
        return $this->hasMany(Intervention::class, 'logged_by_staff_id');
    }

    public function counsellingSessions(): HasMany
    {
        return $this->hasMany(CounsellingSession::class, 'counsellor_staff_id');
    }

    public function clubs(): HasMany
    {
        return $this->hasMany(Club::class, 'patron_staff_id');
    }
}
