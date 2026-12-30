<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ExportFormat;
use App\Http\Controllers\Controller;
use App\Http\Requests\TableRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditTrailService;
use App\Services\ListExportService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The audit trail: who changed what, and when. Read-only.
 */
class AuditTrailController extends Controller
{
    public function index(TableRequest $request, AuditTrailService $trail, #[CurrentUser] User $user): Response
    {
        $table = $trail->table($request, $user);
        $record = $request->filterValues()['record'] ?? null;

        return Inertia::render('admin/audit-trail/Index', [
            // Deferred: the page opens at once with a skeleton, then the list loads.
            'rows' => Inertia::defer(fn () => $table->paginate()->through(fn (AuditLog $log): array => $trail->row($log, $user))),
            'facets' => Inertia::defer(fn () => $table->facets()),
            'record' => $record === null ? null : $trail->recordFor($record, $user),
            'userOptions' => $trail->userOptions(),
            'moduleOptions' => $trail->moduleOptions(),
            'eventOptions' => $trail->eventOptions(),
        ]);
    }

    /** The list as a file. What is private to the viewer on screen stays private in it. */
    public function export(TableRequest $request, ExportFormat $format, AuditTrailService $trail, ListExportService $files, #[CurrentUser] User $user): HttpResponse
    {
        return $files->download($trail->export($request, $user), $format, $user);
    }

    public function show(AuditLog $log, AuditTrailService $trail, #[CurrentUser] User $user): Response
    {
        return Inertia::render('admin/audit-trail/Show', ['entry' => $trail->entry($log, $user)]);
    }
}
