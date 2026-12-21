<?php
namespace Modules\ContractorAttendance\App\Providers;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
class ContractorAttendanceServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(module_path('ContractorAttendance', 'Database/Migrations'));
        Route::middleware('api')->prefix('api')->group(module_path('ContractorAttendance', 'routes/api.php'));
    }
}
