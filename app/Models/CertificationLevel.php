<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CertificationLevel extends Model
{
    use SoftDeletes;

    protected $fillable = ['certification_id', 'name', 'duration_months', 'duration_type', 'period_count', 'default_modules_count', 'created_by', 'updated_by'];

    public function certification(): BelongsTo
    {
        return $this->belongsTo(Certification::class);
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }
}
