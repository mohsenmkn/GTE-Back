<?php
namespace Modules\ContractorAttendance\App\Exports;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
class ContractorAttendanceExport implements FromArray, WithHeadings, WithColumnFormatting {
 private array $rows; public function __construct(array $rows){$this->rows=$rows;}
 public function array():array{return array_map(fn($r)=>array_values((array)$r),$this->rows);}
 public function headings():array{return ['تاریخ','ساعت','شناسه دستگاه','کد پرسنلی','نام','کد یکتا','کارت','حالت','نتیجه'];}
 public function columnFormats():array{return ['A'=>NumberFormat::FORMAT_TEXT,'B'=>NumberFormat::FORMAT_TEXT,'D'=>NumberFormat::FORMAT_TEXT];}
}
