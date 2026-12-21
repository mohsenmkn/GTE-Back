<?php
namespace Modules\ContractorAttendance\App\Models;
use Illuminate\Database\Eloquent\Model;
class ContractorPersonnel extends Model { protected $table='contractor_personnel'; protected $fillable=['first_name','last_name','personnel_code','mobile']; public function contractor(){return $this->belongsTo(Contractor::class);} }
