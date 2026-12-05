<?php

declare(strict_types=1);

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stock\StockInIndexRequest;
use App\Http\Requests\Stock\StoreStockInRequest;
use App\Models\StockIn;
use App\Services\Stock\StockInService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StockInController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly StockInService $stockInService,
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Stock In Listing
    |--------------------------------------------------------------------------
    */

    /**
     * Display a paginated list of stock-in documents.
     */
    public function index(StockInIndexRequest $request): View
    {
        $filters = $request->validated();

        $stockIns = $this->stockInService->paginate($filters);

        $warehouses = $this->stockInService->activeWarehouses();

        $products = $this->stockInService->activeProducts();

        return view('stock.ins.index', [
            'stockIns' => $stockIns,
            'warehouses' => $warehouses,
            'products' => $products,
            'filters' => $filters,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Stock In Creation
    |--------------------------------------------------------------------------
    */

    /**
     * Display the stock-in creation form.
     */
    public function create(): View
    {
        $warehouses = $this->stockInService->activeWarehouses();

        $products = $this->stockInService->activeProducts();

        return view('stock.ins.create', [
            'warehouses' => $warehouses,
            'products' => $products,
        ]);
    }

    /**
     * Store a new stock-in document.
     */
    public function store(
        StoreStockInRequest $request
    ): RedirectResponse {
        $stockIn = $this->stockInService->create(
            $request->validated(),
            $request->user()
        );

        return redirect()
            ->route('stock-ins.show', $stockIn)
            ->with('success', 'Stock in document created successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | Stock In Details
    |--------------------------------------------------------------------------
    */

    /**
     * Display a stock-in document and its movements.
     */
    public function show(StockIn $stockIn): View
    {
        $stockIn = $this->stockInService->loadForShow($stockIn);

        $movements = $this->stockInService->movements($stockIn);

        return view('stock.ins.show', [
            'stockIn' => $stockIn,
            'movements' => $movements,
        ]);
    }
}
