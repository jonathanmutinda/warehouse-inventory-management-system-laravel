<?php

namespace App\Http\Controllers;

use App\Http\Requests\AuditLogFilterRequest;
use App\Models\AuditLog;
use App\Services\Audit\AuditLogQueryService;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    /**
     * Display a filtered and paginated list of audit logs.
     */
    public function index(
        AuditLogFilterRequest $request,
        AuditLogQueryService $queryService
    ): View {
        $filters = $queryService->normalizeFilters(
            $request->validated()
        );

        $auditLogs = $queryService->paginated($filters);

        return view('audit-logs.index', [
            'auditLogs' => $auditLogs,
            'users' => $queryService->users(),
            'modules' => $queryService->modules(),
            'events' => $queryService->events(),
            'filters' => $filters,
        ]);
    }

    /**
     * Display the details of a specific audit log.
     */
    public function show(AuditLog $auditLog): View
    {
        $auditLog->loadMissing('user');

        return view('audit-logs.show', [
            'auditLog' => $auditLog,
        ]);
    }
}
