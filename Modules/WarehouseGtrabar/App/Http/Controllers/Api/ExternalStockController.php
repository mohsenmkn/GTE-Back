<?php

namespace Modules\WarehouseGtrabar\App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\WarehouseGtrabar\App\Http\Resources\StockResource;
use Modules\WarehouseGtrabar\App\Services\StockService;

class ExternalStockController extends Controller
{
    public function __construct(private StockService $stockService)
    {
    }

    public function search(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        return response()->json([
            'success' => true,
            'data' => StockResource::collection(
                $this->stockService->searchStockAcrossStores($filters['search'])
            ),
        ]);
    }
}
