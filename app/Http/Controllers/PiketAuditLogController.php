<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PiketAuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $kategori = $request->string('kategori')->toString();

        $logs = AuditLog::query()
            ->with(['guru:id,nama'])
            ->when($kategori !== '', fn ($q) => $q->where('kategori', $kategori))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('piket.audit-log', [
            'logs' => $logs,
            'kategori' => $kategori,
        ]);
    }
}
