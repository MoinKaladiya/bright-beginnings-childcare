<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Child extends Model
{
    protected $fillable = [
        'name', 'dateOfBirth', 'guardianName', 'guardianPhone', 'guardianEmail',
        'enrolmentDate', 'group_id', 'emergencyContactName', 'emergencyContactPhone',
        'emergencyRelationship', 'address', 'status', 'lastAttendanceDate',
    ];

    protected $casts = [
        'dateOfBirth' => 'date',
        'enrolmentDate' => 'date',
        'lastAttendanceDate' => 'date',
    ];

    public function group()
    {
        return $this->belongsTo(Group::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function scopeEligibleOn($query, $date)
    {
        return $query->whereDate('enrolmentDate', '<=', $date)
            ->where(function ($query) use ($date) {
                $query->whereNull('lastAttendanceDate')
                    ->orWhereDate('lastAttendanceDate', '>=', $date);
            });
    }
}
