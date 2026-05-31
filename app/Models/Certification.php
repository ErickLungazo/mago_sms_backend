<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Certification extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'acronym', 'description', 'created_by', 'updated_by'];

    public function levels(): HasMany
    {
        return $this->hasMany(CertificationLevel::class);
    }
}
