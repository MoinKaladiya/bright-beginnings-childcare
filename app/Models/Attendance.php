<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected $fillable = ['child_id', 'attendanceDate', 'status', 'remarks', 'updatedBy'];
    protected $casts = ['attendanceDate' => 'date'];

    public function setAttendanceDateAttribute($value)
    {
        $this->attributes['attendanceDate'] = \Carbon\Carbon::parse($value)->toDateString();
    }

    public function updatedByUser()
    {
        return $this->belongsTo(User::class, 'updatedBy');
    }

    public function child()
    {
        return $this->belongsTo(Child::class);
    }
}
