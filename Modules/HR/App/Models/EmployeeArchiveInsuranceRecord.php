<?php

namespace Modules\HR\App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeArchiveInsuranceRecord extends Model
{
    protected $fillable = [
        'user_id', 'source', 'inquiry_date', 'start_date', 'end_date',
        'duration_days', 'notes', 'registered_by',
    ];

    protected $casts = [
        'inquiry_date' => 'date:Y-m-d',
        'start_date' => 'date:Y-m-d',
        'end_date' => 'date:Y-m-d',
    ];
}
