<?php

declare(strict_types=1);

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stock\StockOutIndexRequest;
use App\Http\Requests\Stock\StoreStockOutRequest;
use App\Models\StockOut;
use App\Services\Stock\StockOutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StockOutController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly StockOutService $stockOutService,
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Stock Out Documents
    |--------------------------------------------------------------------------
    */

    /**
     * Display a paginated list of stock-out documents.
     */
    public function index(StockOutIndexRequest $request): View
    {
        $filters = $request->validated();

        $stockOuts = $this->stockOutService->paginate($filters);

        $warehouses = $this->stockOutService->activeWarehouses();

        $products = $this->stockOutService->activeProducts();

        return view('stock.outs.index', [
            'stockOuts' => $stockOuts,
            'warehouses' => $warehouses,
            'products' => $products,
            'filters' => $filters,
        ]);
    }

    /**
     * Display the stock-out creation form.
     */
    public function create(): View
    {
        $warehouses = $this->stockOutService->activeWarehouses();

        $products = $this->stockOutService->activeProducts();

        return view('stock.outs.create', [
            'warehouses' => $warehouses,
            'products' => $products,
        ]);
    }

    /**
     * Store a new stock-out document.
     */
    public function store(StoreStockOutRequest $request): RedirectResponse
    {
        $stockOut = $this->stockOutService->create(
            $request->validated(),
            $request->user(),
        );

        return redirect()
            ->route('stock-outs.show', $stockOut)
            ->with('success', 'Stock out document created successfully.');
    }

    /**
     * Display a stock-out document and its related movements.
     */
    public function show(StockOut $stockOut): View
    {
        $stockOut = $this->stockOutService->loadForShow($stockOut);

        $movements = $this->stockOutService->movements($stockOut);

        return view('stock.outs.show', [
            'stockOut' => $stockOut,
            'movements' => $movements,
        ]);
    }
}
