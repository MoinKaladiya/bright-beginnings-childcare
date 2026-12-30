<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    protected $fillable = ['name', 'holidayDate'];
    protected $casts = ['holidayDate' => 'date'];

    public function setHolidayDateAttribute($value)
    {
        $this->attributes['holidayDate'] = \Carbon\Carbon::parse($value)->toDateString();
    }
}
