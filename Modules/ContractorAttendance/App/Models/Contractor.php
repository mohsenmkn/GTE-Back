<?php
namespace Modules\ContractorAttendance\App\Models;
use Illuminate\Database\Eloquent\Model;
class Contractor extends Model { protected $fillable=['name','type','phone','is_active']; public function personnel(){return $this->hasMany(ContractorPersonnel::class);} }
