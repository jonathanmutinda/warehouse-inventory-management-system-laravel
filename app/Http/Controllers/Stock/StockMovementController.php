<?php

declare(strict_types=1);

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stock\StockMovementIndexRequest;
use App\Services\Stock\StockMovementService;
use Illuminate\View\View;

class StockMovementController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly StockMovementService $stockMovementService,
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Stock Movement History
    |--------------------------------------------------------------------------
    */

    /**
     * Display a paginated list of stock movements.
     */
    public function index(StockMovementIndexRequest $request): View
    {
        $filters = $request->validated();

        $movements = $this->stockMovementService->paginate($filters);

        $warehouses = $this->stockMovementService->activeWarehouses();

        $products = $this->stockMovementService->activeProducts();

        $movementTypes = $this->stockMovementService->movementTypes();

        return view('stock.movements.index', [
            'movements' => $movements,
            'warehouses' => $warehouses,
            'products' => $products,
            'movementTypes' => $movementTypes,
            'filters' => $filters,
        ]);
    }
}
