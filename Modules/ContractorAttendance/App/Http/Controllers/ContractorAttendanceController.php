<?php
namespace Modules\ContractorAttendance\App\Http\Controllers;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Modules\ContractorAttendance\App\Exports\ContractorAttendanceExport;
class ContractorAttendanceController extends Controller
{
    private function allowed(Request $request, string $action): void { abort_unless($request->user()?->can("contractor_attendance.$action"), 403); }
    public function contractors(Request $request) {
        $this->allowed($request, 'view');
        return response()->json(['data'=>\Modules\ContractorAttendance\App\Models\Contractor::with('personnel')->orderBy('name')->get()]);
    }
    public function storeContractor(Request $request) {
        $this->allowed($request, 'manage');
        $d=$request->validate(['name'=>'required|string|max:255','type'=>'required|in:company,individual','phone'=>'nullable|string|max:30','personnel'=>'required|array|min:1','personnel.*.first_name'=>'required|string|max:100','personnel.*.last_name'=>'required|string|max:100','personnel.*.personnel_code'=>'required|string|max:50|distinct','personnel.*.mobile'=>'required|string|max:30']);
        if ($d['type'] === 'individual' && count($d['personnel']) !== 1) {
            throw ValidationException::withMessages(['personnel' => 'برای پیمانکار حقیقی فقط یک نیرو ثبت کنید.']);
        }
        $c=DB::transaction(function() use($d){$c=\Modules\ContractorAttendance\App\Models\Contractor::create(['name'=>$d['name'],'type'=>$d['type'],'phone'=>$d['phone']??null]);$c->personnel()->createMany($d['personnel']);return $c->load('personnel');});
        return response()->json(['data'=>$c],201);
    }
    public function updateContractor(Request $request, int $id) {
        $this->allowed($request, 'manage'); $c=\Modules\ContractorAttendance\App\Models\Contractor::findOrFail($id);
        $d=$request->validate(['name'=>'required|string|max:255','type'=>'required|in:company,individual','phone'=>'nullable|string|max:30','personnel'=>'required|array|min:1','personnel.*.id'=>'nullable|integer','personnel.*.first_name'=>'required|string|max:100','personnel.*.last_name'=>'required|string|max:100','personnel.*.personnel_code'=>'required|string|max:50|distinct','personnel.*.mobile'=>'required|string|max:30']);
        if ($d['type'] === 'individual' && count($d['personnel']) !== 1) {
            throw ValidationException::withMessages(['personnel' => 'برای پیمانکار حقیقی فقط یک نیرو ثبت کنید.']);
        }
        DB::transaction(function()use($c,$d){$c->update(['name'=>$d['name'],'type'=>$d['type'],'phone'=>$d['phone']??null]);$keep=[];foreach($d['personnel'] as $p){$id=$p['id']??null;unset($p['id']);if($id){$row=$c->personnel()->findOrFail($id);$row->update($p);$keep[]=$row->id;}else{$keep[]=$c->personnel()->create($p)->id;}}$c->personnel()->whereNotIn('id',$keep)->delete();});
        return response()->json(['data'=>$c->load('personnel')]);
    }
    public function destroyContractor(Request $request, int $id) {
        $this->allowed($request, 'delete');
        $contractor = \Modules\ContractorAttendance\App\Models\Contractor::findOrFail($id);
        DB::transaction(fn () => $contractor->delete());
        return response()->json(['message' => 'پیمانکار و نیروهای وابسته حذف شدند.']);
    }
    public function attendance(Request $request) {
        $this->allowed($request, 'view'); $d=$request->validate(['personnel_code'=>'nullable|string|max:50','from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d']);
        $codes=\Modules\ContractorAttendance\App\Models\ContractorPersonnel::query()->when($d['personnel_code']??null,fn($q,$v)=>$q->where('personnel_code',$v))->pluck('personnel_code');
        if($codes->isEmpty()) return response()->json(['data'=>[]]);
        $q=DB::connection('kasraunis')->table('UNIS.dbo.tEnter')->whereIn('L_UID',$codes);
        if(!empty($d['from']))$q->where('C_Date','>=',str_replace('-','',$d['from'])); if(!empty($d['to']))$q->where('C_Date','<=',str_replace('-','',$d['to']));
        return response()->json(['data'=>$q->orderByDesc('C_Date')->orderByDesc('C_Time')->limit(5000)->get(['C_Date','C_Time','L_TID','L_UID','C_Name','C_Unique','C_Card','L_Mode','L_Result'])]);
    }
    public function export(Request $request) { $this->allowed($request,'export'); $data=$this->attendance($request)->getData(true)['data']; return Excel::download(new ContractorAttendanceExport($data),'contractor-attendance.xlsx'); }
}
