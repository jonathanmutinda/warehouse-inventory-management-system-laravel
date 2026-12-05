<?php

declare(strict_types=1);

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stock\StoreStockAdjustmentRequest;
use App\Services\Stock\StockAdjustmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StockAdjustmentController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly StockAdjustmentService $stockAdjustmentService,
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Stock Adjustment Form
    |--------------------------------------------------------------------------
    */

    /**
     * Display the stock adjustment form.
     */
    public function create(): View
    {
        $warehouses = $this->stockAdjustmentService->activeWarehouses();

        $products = $this->stockAdjustmentService->activeProducts();

        return view('stock.adjustments.create', [
            'warehouses' => $warehouses,
            'products' => $products,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Store Stock Adjustment
    |--------------------------------------------------------------------------
    */

    /**
     * Process and save a stock adjustment.
     */
    public function store(
        StoreStockAdjustmentRequest $request
    ): RedirectResponse {
        $validatedData = $request->validated();

        $userId = (int) $request->user()->id;

        $this->stockAdjustmentService->create(
            $validatedData,
            $userId,
        );

        return redirect()
            ->route('stock.index')
            ->with('success', 'Stock adjustment saved successfully.');
    }
}
