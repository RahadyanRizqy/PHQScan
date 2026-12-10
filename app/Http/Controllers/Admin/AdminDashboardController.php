<?php

namespace App\Http\Controllers\Admin;

use App\Enums\QueueStatus;
use App\Http\Controllers\Controller;
use App\Models\Queue;
use App\Models\SchoolClass;
use App\Services\ServiceStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __construct(
        protected ServiceStatusService $serviceStatus,
    ) {}

    public function index(): View
    {
        $totalClasses = SchoolClass::count();
        $totalQueues = Queue::count();
        $waitingCount = Queue::where('status', QueueStatus::Waiting->value)->count();
        $calledCount = Queue::where('status', QueueStatus::Called->value)->count();
        $completedCount = Queue::where('status', QueueStatus::Completed->value)->count();
        $forfeitedCount = Queue::where('status', QueueStatus::Forfeited->value)->count();

        $classes = SchoolClass::withCount([
            'queues',
            'queues as waiting_count' => fn ($q) => $q->where('status', QueueStatus::Waiting->value),
            'queues as called_count' => fn ($q) => $q->where('status', QueueStatus::Called->value),
            'queues as completed_count' => fn ($q) => $q->where('status', QueueStatus::Completed->value),
            'queues as forfeited_count' => fn ($q) => $q->where('status', QueueStatus::Forfeited->value),
        ])
            ->orderBy('class_name')
            ->get();

        $recentQueues = Queue::with('schoolClass')
            ->latest('scanned_at')
            ->latest('id')
            ->limit(15)
            ->get();

        $serviceEnabled = $this->serviceStatus->isEnabled();

        return view('admin.dashboard', compact(
            'totalClasses',
            'totalQueues',
            'waitingCount',
            'calledCount',
            'completedCount',
            'forfeitedCount',
            'classes',
            'recentQueues',
            'serviceEnabled',
        ));
    }

    public function toggleService(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        $enabled = (bool) $validated['enabled'];
        $this->serviceStatus->setEnabled($enabled);

        $message = $enabled
            ? 'Layanan PHQScan telah DIAKTIFKAN (ON). Wali murid dapat langsung memindai QR Code kelas.'
            : 'Layanan PHQScan telah DIMATIKAN (OFF). Portal publik diarahkan ke halaman layanan nonaktif.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'enabled' => $enabled,
                'message' => $message,
            ]);
        }

        return redirect()->route('admin.dashboard')->with('status', $message);
    }
}
