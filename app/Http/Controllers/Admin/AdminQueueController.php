<?php

namespace App\Http\Controllers\Admin;

use App\Enums\QueueStatus;
use App\Http\Controllers\Controller;
use App\Models\Queue;
use App\Models\SchoolClass;
use App\Services\QueueService;
use Database\Seeders\SchoolClassSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminQueueController extends Controller
{
    public function __construct(
        protected QueueService $queueService,
    ) {}

    public function index(Request $request): View
    {
        $classId = $request->integer('class_id') ?: null;
        $statusFilter = trim((string) $request->query('status', ''));
        if (! in_array($statusFilter, QueueStatus::values(), true)) {
            $statusFilter = '';
        }
        $search = trim((string) $request->query('q', ''));

        $classes = SchoolClass::withCount([
            'queues',
            'queues as waiting_count' => fn ($q) => $q->where('status', QueueStatus::Waiting->value),
            'queues as called_count' => fn ($q) => $q->where('status', QueueStatus::Called->value),
        ])
            ->orderBy('class_name')
            ->get();

        $baseScope = Queue::query()->when($classId, fn ($q) => $q->where('class_id', $classId));

        $statusCounts = [
            'all' => (clone $baseScope)->count(),
            'waiting' => (clone $baseScope)->where('status', QueueStatus::Waiting->value)->count(),
            'called' => (clone $baseScope)->where('status', QueueStatus::Called->value)->count(),
            'completed' => (clone $baseScope)->where('status', QueueStatus::Completed->value)->count(),
            'forfeited' => (clone $baseScope)->where('status', QueueStatus::Forfeited->value)->count(),
        ];

        $queuesQuery = Queue::with('schoolClass')
            ->when($classId, fn ($q) => $q->where('class_id', $classId))
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('formatted_number', 'like', "%{$search}%")
                        ->orWhere('device_token', 'like', "%{$search}%")
                        ->orWhereHas('schoolClass', fn ($cls) => $cls->where('class_name', 'like', "%{$search}%"));
                });
            });

        if ($classId) {
            $queuesQuery->orderBy('queue_number');
        } else {
            $queuesQuery->latest('scanned_at')->latest('id');
        }

        $queues = $queuesQuery->paginate(25)->withQueryString();
        $selectedClass = $classId ? $classes->firstWhere('id', $classId) : null;

        return view('admin.queues.index', [
            'queues' => $queues,
            'classes' => $classes,
            'classId' => $classId,
            'selectedClass' => $selectedClass,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'statusCounts' => $statusCounts,
            'statuses' => QueueStatus::cases(),
        ]);
    }

    public function updateStatus(Request $request, Queue $queue): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(QueueStatus::class)],
        ]);

        $newStatus = QueueStatus::from($validated['status']);
        $updated = $this->queueService->updateStatus($queue, $newStatus);

        $message = "Status antrean #{$updated->formatted_number} (Kelas {$updated->schoolClass->class_name}) diubah menjadi {$newStatus->label()}.";

        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : back()->with('status', $message);
    }

    public function destroy(Request $request, Queue $queue): RedirectResponse|JsonResponse
    {
        $queue->loadMissing('schoolClass');
        $label = "#{$queue->formatted_number} (Kelas {$queue->schoolClass->class_name})";

        $this->queueService->deleteQueue($queue);

        $message = "Antrean {$label} beserta file PNG berhasil dihapus.";

        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : back()->with('status', $message);
    }

    public function reset(Request $request): RedirectResponse|JsonResponse
    {
        $classId = $request->integer('class_id') ?: null;
        $deleted = $this->queueService->resetQueues($classId);

        if ($classId) {
            $className = SchoolClass::whereKey($classId)->value('class_name') ?? (string) $classId;

            $message = "Reset sesi berhasil: {$deleted} antrean pada Kelas {$className} dihapus. Nomor antrean berikutnya akan mulai kembali dari 01.";

            return $request->expectsJson()
                ? response()->json(['message' => $message])
                : back()->with('status', $message);
        }

        $message = "Reset sesi harian berhasil: {$deleted} antrean pada seluruh kelas dihapus. Semua kelas siap mulai kembali dari 01.";

        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : back()->with('status', $message);
    }

    public function resetSystem(Request $request): RedirectResponse|JsonResponse
    {
        DB::transaction(function (): void {
            $this->queueService->resetQueues();
            DB::table('classes')->delete();
            DB::table('app_settings')->delete();
            app()->make(SchoolClassSeeder::class)->run();
        });

        $message = 'Reset sistem selesai: semua antrean dan sesi scan dihapus, pengaturan layanan dikembalikan ke default, kelas dan kode QR dipulihkan ke data awal, dan akun admin tetap tersimpan.';

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'redirect' => route('admin.dashboard')])
            : redirect()->route('admin.dashboard')->with('status', $message);
    }

    public function image(Queue $queue): BinaryFileResponse
    {
        $path = $this->queueService->ensureTicketImage($queue);

        return response()->file(Storage::disk('public')->path($path), [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    public function download(Queue $queue): BinaryFileResponse
    {
        $path = $this->queueService->ensureTicketImage($queue);
        $classSlug = (string) preg_replace('/[^A-Za-z0-9]/', '', (string) $queue->schoolClass->class_name);
        $downloadName = sprintf('Queue-Card-%s-%s.png', strtoupper($classSlug), $queue->formatted_number);

        return response()->download(Storage::disk('public')->path($path), $downloadName, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }
}
