<?php

declare(strict_types=1);

namespace App\Http\Controllers\Report;

use App\Http\Controllers\Controller;
use App\Http\Requests\Report\InventoryReportFilterRequest;
use App\Http\Requests\Report\LowStockReportFilterRequest;
use App\Http\Requests\Report\PurchaseOrderReportFilterRequest;
use App\Http\Requests\Report\StockMovementReportFilterRequest;
use App\Services\Report\InventoryReportService;
use App\Services\Report\LowStockReportService;
use App\Services\Report\PurchaseOrderReportService;
use App\Services\Report\ReportCsvExportService;
use App\Services\Report\StockMovementReportService;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Report Dashboard
    |--------------------------------------------------------------------------
    */

    /**
     * Display the reports dashboard.
     */
    public function index(): View
    {
        return view('reports.index');
    }

    /*
    |--------------------------------------------------------------------------
    | Inventory Report
    |--------------------------------------------------------------------------
    */

    /**
     * Display the inventory report.
     */
    public function inventory(
        InventoryReportFilterRequest $request,
        InventoryReportService $inventoryReportService,
    ): View {
        $filters = $request->validated();

        $reportData = $inventoryReportService->generate($filters);

        return view('reports.inventory', $reportData);
    }

    /**
     * Export the inventory report as CSV.
     */
    public function exportInventory(
        InventoryReportFilterRequest $request,
        InventoryReportService $inventoryReportService,
        ReportCsvExportService $csvExportService,
    ): StreamedResponse {
        $filters = $request->validated();

        $rows = $inventoryReportService->exportRows($filters);

        return $csvExportService->download(
            filenamePrefix: 'inventory-report',
            headers: [
                'Warehouse',
                'Product SKU',
                'Product Name',
                'Category',
                'Quantity',
                'Reserved Quantity',
                'Available Quantity',
                'Reorder Level',
            ],
            rows: $rows,
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Stock Movement Report
    |--------------------------------------------------------------------------
    */

    /**
     * Display the stock movement report.
     */
    public function stockMovements(
        StockMovementReportFilterRequest $request,
        StockMovementReportService $stockMovementReportService,
    ): View {
        $filters = $request->validated();

        $reportData = $stockMovementReportService->generate($filters);

        return view('reports.stock-movements', $reportData);
    }

    /**
     * Export the stock movement report as CSV.
     */
    public function exportStockMovements(
        StockMovementReportFilterRequest $request,
        StockMovementReportService $stockMovementReportService,
        ReportCsvExportService $csvExportService,
    ): StreamedResponse {
        $filters = $request->validated();

        $rows = $stockMovementReportService->exportRows($filters);

        return $csvExportService->download(
            filenamePrefix: 'stock-movements-report',
            headers: [
                'Date',
                'Warehouse',
                'Product SKU',
                'Product Name',
                'Movement Type',
                'Quantity',
                'Balance After',
                'Reference Type',
                'Reference ID',
            ],
            rows: $rows,
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Low Stock Report
    |--------------------------------------------------------------------------
    */

    /**
     * Display the low stock report.
     */
    public function lowStock(
        LowStockReportFilterRequest $request,
        LowStockReportService $lowStockReportService,
    ): View {
        $filters = $request->validated();

        $reportData = $lowStockReportService->generate($filters);

        return view('reports.low-stock', $reportData);
    }

    /**
     * Export the low stock report as CSV.
     */
    public function exportLowStock(
        LowStockReportFilterRequest $request,
        LowStockReportService $lowStockReportService,
        ReportCsvExportService $csvExportService,
    ): StreamedResponse {
        $filters = $request->validated();

        $rows = $lowStockReportService->exportRows($filters);

        return $csvExportService->download(
            filenamePrefix: 'low-stock-report',
            headers: [
                'Warehouse',
                'Product SKU',
                'Product Name',
                'Category',
                'Quantity',
                'Reserved Quantity',
                'Available Quantity',
                'Reorder Level',
                'Shortage Quantity',
            ],
            rows: $rows,
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Purchase Order Report
    |--------------------------------------------------------------------------
    */

    /**
     * Display the purchase order report.
     */
    public function purchaseOrders(
        PurchaseOrderReportFilterRequest $request,
        PurchaseOrderReportService $purchaseOrderReportService,
    ): View {
        $filters = $request->validated();

        $reportData = $purchaseOrderReportService->generate($filters);

        return view('reports.purchase-orders', $reportData);
    }

    /**
     * Export the purchase order report as CSV.
     */
    public function exportPurchaseOrders(
        PurchaseOrderReportFilterRequest $request,
        PurchaseOrderReportService $purchaseOrderReportService,
        ReportCsvExportService $csvExportService,
    ): StreamedResponse {
        $filters = $request->validated();

        $rows = $purchaseOrderReportService->exportRows($filters);

        return $csvExportService->download(
            filenamePrefix: 'purchase-orders-report',
            headers: [
                'PO Number',
                'Supplier',
                'Warehouse',
                'Status',
                'Order Date',
                'Expected Date',
                'Items Count',
                'Ordered Quantity',
                'Received Quantity',
                'Pending Quantity',
                'Total Amount',
            ],
            rows: $rows,
        );
    }
}
