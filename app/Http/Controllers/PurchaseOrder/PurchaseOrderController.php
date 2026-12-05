<?php

declare(strict_types=1);

namespace App\Http\Controllers\PurchaseOrder;

use App\Http\Controllers\Controller;
use App\Http\Requests\PurchaseOrder\ApprovePurchaseOrderRequest;
use App\Http\Requests\PurchaseOrder\CancelPurchaseOrderRequest;
use App\Http\Requests\PurchaseOrder\PurchaseOrderIndexRequest;
use App\Http\Requests\PurchaseOrder\ReceivePurchaseOrderRequest;
use App\Http\Requests\PurchaseOrder\StorePurchaseOrderRequest;
use App\Http\Requests\PurchaseOrder\UpdatePurchaseOrderRequest;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\PurchaseOrder\PurchaseOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly PurchaseOrderService $purchaseOrderService,
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Purchase Order Listing
    |--------------------------------------------------------------------------
    */

    /**
     * Display a paginated list of purchase orders.
     */
    public function index(PurchaseOrderIndexRequest $request): View
    {
        $filters = $request->validated();

        $purchaseOrders = $this->purchaseOrderService->paginate($filters);

        $suppliers = Supplier::active()
            ->orderBy('name')
            ->get();

        $warehouses = Warehouse::active()
            ->orderBy('name')
            ->orderBy('code')
            ->get();

        return view('purchase-orders.index', [
            'purchaseOrders' => $purchaseOrders,
            'suppliers' => $suppliers,
            'warehouses' => $warehouses,
            'filters' => $filters,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Purchase Order Creation
    |--------------------------------------------------------------------------
    */

    /**
     * Show the purchase order creation form.
     */
    public function create(): View
    {
        $suppliers = Supplier::active()
            ->orderBy('name')
            ->get();

        $warehouses = Warehouse::active()
            ->orderBy('name')
            ->orderBy('code')
            ->get();

        $products = Product::active()
            ->with(['category', 'unit'])
            ->orderBy('name')
            ->get();

        return view('purchase-orders.create', [
            'suppliers' => $suppliers,
            'warehouses' => $warehouses,
            'products' => $products,
        ]);
    }

    /**
     * Store a new purchase order.
     */
    public function store(
        StorePurchaseOrderRequest $request
    ): RedirectResponse {
        $purchaseOrder = $this->purchaseOrderService->create(
            $request->validated(),
            $request->user()
        );

        return redirect()
            ->route('purchase-orders.show', $purchaseOrder)
            ->with('success', 'Purchase order created successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | Purchase Order Details
    |--------------------------------------------------------------------------
    */

    /**
     * Display a purchase order and its related records.
     */
    public function show(PurchaseOrder $purchaseOrder): View
    {
        $purchaseOrder->load([
            'supplier',
            'warehouse',
            'items.product',
            'createdBy',
            'approvedBy',
            'receivedBy',
            'cancelledBy',
        ]);

        return view('purchase-orders.show', [
            'purchaseOrder' => $purchaseOrder,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Purchase Order Editing
    |--------------------------------------------------------------------------
    */

    /**
     * Show the purchase order editing form.
     */
    public function edit(PurchaseOrder $purchaseOrder): View
    {
        $purchaseOrder->load([
            'supplier',
            'warehouse',
            'items.product',
        ]);

        $suppliers = Supplier::active()
            ->orderBy('name')
            ->get();

        $warehouses = Warehouse::active()
            ->orderBy('name')
            ->orderBy('code')
            ->get();

        $products = Product::active()
            ->with(['category', 'unit'])
            ->orderBy('name')
            ->get();

        return view('purchase-orders.edit', [
            'purchaseOrder' => $purchaseOrder,
            'suppliers' => $suppliers,
            'warehouses' => $warehouses,
            'products' => $products,
        ]);
    }

    /**
     * Update an existing purchase order.
     */
    public function update(
        UpdatePurchaseOrderRequest $request,
        PurchaseOrder $purchaseOrder
    ): RedirectResponse {
        $purchaseOrder = $this->purchaseOrderService->update(
            $purchaseOrder,
            $request->validated()
        );

        return redirect()
            ->route('purchase-orders.show', $purchaseOrder)
            ->with('success', 'Purchase order updated successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | Purchase Order Approval
    |--------------------------------------------------------------------------
    */

    /**
     * Approve a purchase order.
     */
    public function approve(
        ApprovePurchaseOrderRequest $request,
        PurchaseOrder $purchaseOrder
    ): RedirectResponse {
        $purchaseOrder = $this->purchaseOrderService->approve(
            $purchaseOrder,
            $request->user()
        );

        return redirect()
            ->route('purchase-orders.show', $purchaseOrder)
            ->with('success', 'Purchase order approved successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | Purchase Order Cancellation
    |--------------------------------------------------------------------------
    */

    /**
     * Cancel a purchase order.
     */
    public function cancel(
        CancelPurchaseOrderRequest $request,
        PurchaseOrder $purchaseOrder
    ): RedirectResponse {
        $purchaseOrder = $this->purchaseOrderService->cancel(
            $purchaseOrder,
            $request->user(),
            $request->validated('notes')
        );

        return redirect()
            ->route('purchase-orders.show', $purchaseOrder)
            ->with('success', 'Purchase order cancelled successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | Purchase Order Receiving
    |--------------------------------------------------------------------------
    */

    /**
     * Receive products against a purchase order.
     */
    public function receive(
        ReceivePurchaseOrderRequest $request,
        PurchaseOrder $purchaseOrder
    ): RedirectResponse {
        $purchaseOrder = $this->purchaseOrderService->receive(
            $purchaseOrder,
            $request->validated(),
            $request->user()
        );

        return redirect()
            ->route('purchase-orders.show', $purchaseOrder)
            ->with('success', 'Purchase order received successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | Purchase Order Deletion
    |--------------------------------------------------------------------------
    */

    /**
     * Delete a purchase order.
     */
    public function destroy(
        PurchaseOrder $purchaseOrder
    ): RedirectResponse {
        $this->purchaseOrderService->delete($purchaseOrder);

        return redirect()
            ->route('purchase-orders.index')
            ->with('success', 'Purchase order deleted successfully.');
    }
}
