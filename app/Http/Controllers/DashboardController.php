<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Dashboard\DashboardService;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    /**
     * Display the application dashboard.
     */
    public function __invoke(DashboardService $dashboardService): View
    {
        $dashboardData = $dashboardService->getDashboardData();

        return view('dashboard.index', [
            'dashboardData' => $dashboardData,
        ]);
    }
}
