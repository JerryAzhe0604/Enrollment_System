<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;

class AuditLogController extends Controller {

    public function index() {
        // Only Admin can view Audit Logs
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Unauthorized access.');
        }

        $auditLogs = AuditLog::orderBy('created_at', 'desc')->get();

        return view('audit_logs.index', compact('auditLogs'));
    }
}
