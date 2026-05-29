<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CounsellingSession extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Mass-assignable attributes.
     * Removed 'protected $guarded = [];' redundancy to adhere strictly to strict whitelist validation.
     */
    protected $fillable = [
        'student_id',
        'session_date',
        'session_type',
        'confidential_notes',
        'follow_up_date',
        'status',
        'counsellor_staff_id',
        'created_by',
        'updated_by'
    ];

    /**
     * The attributes that should be cast to native types or Carbon instances.
     * This guarantees that dates are returned as object instances instead of raw strings,
     * preventing format crashes during backend comparison checks.
     */
    protected $casts = [
        'session_date' => 'date',
        'follow_up_date' => 'date',
    ];

    /**
     * Relationship with the Student model.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id', 'id');
    }

    /**
     * Relationship with the Staff model (acting as the assigned Counsellor).
     */
    public function counsellor(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'counsellor_staff_id', 'id');
    }

    /**
     * Audit Trail: Identify the system user who opened/logged this session.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Audit Trail: Identify the system user who last modified this session.
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
