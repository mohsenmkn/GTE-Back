<?php

namespace Modules\HR\App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeArchiveProfile extends Model
{
    protected $fillable = [
        'user_id', 'birth_certificate_serial', 'national_card_serial', 'birth_place', 'birth_issue_place',
        'phone', 'address', 'marriage_date', 'divorce_date',
    ];

    protected $casts = ['marriage_date' => 'date:Y-m-d', 'divorce_date' => 'date:Y-m-d'];
}
