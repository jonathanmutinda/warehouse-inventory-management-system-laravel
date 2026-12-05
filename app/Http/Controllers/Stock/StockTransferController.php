<?php

declare(strict_types=1);

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stock\StockTransferIndexRequest;
use App\Http\Requests\Stock\StoreStockTransferRequest;
use App\Models\StockTransfer;
use App\Services\Stock\StockTransferService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StockTransferController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly StockTransferService $stockTransferService,
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Stock Transfer Documents
    |--------------------------------------------------------------------------
    */

    /**
     * Display a paginated list of stock transfers.
     */
    public function index(StockTransferIndexRequest $request): View
    {
        $filters = $request->validated();

        $stockTransfers = $this->stockTransferService->paginate($filters);

        $warehouses = $this->stockTransferService->activeWarehouses();

        $products = $this->stockTransferService->activeProducts();

        return view('stock.transfers.index', [
            'stockTransfers' => $stockTransfers,
            'warehouses' => $warehouses,
            'products' => $products,
            'filters' => $filters,
        ]);
    }

    /**
     * Display the stock transfer creation form.
     */
    public function create(): View
    {
        $warehouses = $this->stockTransferService->activeWarehouses();

        $products = $this->stockTransferService->activeProducts();

        return view('stock.transfers.create', [
            'warehouses' => $warehouses,
            'products' => $products,
        ]);
    }

    /**
     * Store a new stock transfer document.
     */
    public function store(StoreStockTransferRequest $request): RedirectResponse
    {
        $stockTransfer = $this->stockTransferService->create(
            $request->validated(),
            $request->user(),
        );

        return redirect()
            ->route('stock-transfers.show', $stockTransfer)
            ->with('success', 'Stock transfer document created successfully.');
    }

    /**
     * Display a stock transfer and its related movements.
     */
    public function show(StockTransfer $stockTransfer): View
    {
        $stockTransfer = $this->stockTransferService->loadForShow($stockTransfer);

        $movements = $this->stockTransferService->movements($stockTransfer);

        return view('stock.transfers.show', [
            'stockTransfer' => $stockTransfer,
            'movements' => $movements,
        ]);
    }
}
