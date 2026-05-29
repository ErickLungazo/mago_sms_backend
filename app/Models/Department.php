<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Department extends Model
{
    use SoftDeletes;
    
    protected $fillable = ['name', 'code', 'hod_id', 'color', 'created_by', 'updated_by'];

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    public function staff(): HasMany
    {
        return $this->hasMany(Staff::class);
    }

    public function hod(): HasOne
    {
        return $this->hasOne(Staff::class, 'id', 'hod_id');
    }

    public function students(): HasManyThrough
    {
        return $this->hasManyThrough(Student::class, Course::class);
    }
}
