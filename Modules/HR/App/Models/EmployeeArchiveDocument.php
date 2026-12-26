<?php

namespace Modules\HR\App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeArchiveDocument extends Model
{
    protected $fillable = [
        'user_id', 'relative_id', 'document_type', 'contract_year', 'original_name', 'disk_path',
        'mime_type', 'size', 'uploaded_by', 'document_date', 'description',
    ];

    protected $hidden = ['disk_path'];

    protected $casts = ['document_date' => 'date:Y-m-d'];
}
