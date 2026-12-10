<?php

namespace App\Http\Controllers;

use App\Enums\QueueStatus;
use App\Models\Queue;
use App\Services\QueueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Cookie as SymfonyCookie;

class PublicQueueController extends Controller
{
    public const DEVICE_COOKIE = 'phqscan_device_token';

    public function __construct(
        protected QueueService $queueService,
    ) {}

    public function index(Request $request): View
    {
        $cookieToken = (string) $request->cookie(self::DEVICE_COOKIE, '');
        $validToken = Str::isUuid($cookieToken) ? strtolower($cookieToken) : null;
        $queue = $validToken ? $this->queueService->findLatestForDevice($validToken) : null;

        return view('queue.portal', [
            'queue' => $queue,
            'initialDeviceToken' => $validToken,
        ]);
    }

    public function current(Request $request): JsonResponse
    {
        $token = (string) ($request->query('device_token') ?: $request->header('X-Device-Token', ''));

        if (! Str::isUuid($token)) {
            return response()->json([
                'ok' => false,
                'message' => 'Token perangkat (device_token) tidak valid.',
            ], 422);
        }

        $normalizedToken = strtolower($token);
        $queue = $this->queueService->findLatestForDevice($normalizedToken);

        return response()->json([
            'ok' => true,
            'device_token' => $normalizedToken,
            'queue' => $queue ? $this->serializeQueue($queue) : null,
        ])->withCookie($this->makeDeviceCookie($normalizedToken));
    }

    public function scan(Request $request): JsonResponse|RedirectResponse
    {
        $tokenInput = $request->input('device_token')
            ?: $request->header('X-Device-Token')
            ?: $request->cookie(self::DEVICE_COOKIE);

        $request->merge([
            'device_token' => is_string($tokenInput) ? trim($tokenInput) : $tokenInput,
        ]);

        $validated = $request->validate([
            'class_code' => ['required', 'string', 'max:100'],
            'device_token' => ['required', 'uuid'],
        ], [
            'class_code.required' => 'Kode QR kelas wajib diisi.',
            'device_token.required' => 'Token perangkat tidak ditemukan. Muat ulang halaman lalu coba kembali.',
            'device_token.uuid' => 'Format token perangkat tidak valid.',
        ]);

        $normalizedToken = strtolower($validated['device_token']);
        $result = $this->queueService->scanAndIssue($normalizedToken, $validated['class_code']);

        /** @var Queue $queue */
        $queue = $result['queue'];
        $forfeitedQueues = $result['forfeited_queues'];

        $forfeitedSummary = null;
        if ($forfeitedQueues->isNotEmpty()) {
            $forfeitedSummary = $forfeitedQueues
                ->map(fn (Queue $item): string => "#{$item->formatted_number} (Kelas {$item->schoolClass->class_name})")
                ->implode(', ');
        }

        $message = $result['reused_existing']
            ? "Nomor antrean #{$queue->formatted_number} untuk Kelas {$queue->schoolClass->class_name} dipertahankan dari sesi browser ini."
            : ($forfeitedSummary !== null
                ? "Nomor antrean baru #{$queue->formatted_number} (Kelas {$queue->schoolClass->class_name}) diterbitkan. Antrean sebelumnya ({$forfeitedSummary}) otomatis hangus."
                : "Nomor antrean #{$queue->formatted_number} untuk Kelas {$queue->schoolClass->class_name} berhasil diterbitkan.");

        $cookie = $this->makeDeviceCookie($normalizedToken);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'forfeited_previous' => $forfeitedSummary !== null,
                'forfeited_summary' => $forfeitedSummary,
                'reused_existing' => $result['reused_existing'],
                'queue' => $this->serializeQueue($queue),
                'redirect' => route('home'),
            ])->withCookie($cookie);
        }

        return redirect()
            ->route('home')
            ->with('scan_notice', $message)
            ->withCookie($cookie);
    }

    public function ticketImage(Request $request): BinaryFileResponse
    {
        $queue = $this->resolveDeviceQueue($request);
        $path = $this->queueService->ensureTicketImage($queue);

        return response()->file(Storage::disk('public')->path($path), [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    public function download(Request $request): BinaryFileResponse
    {
        $queue = $this->resolveDeviceQueue($request);
        $path = $this->queueService->ensureTicketImage($queue);

        $classSlug = (string) preg_replace('/[^A-Za-z0-9]/', '', (string) $queue->schoolClass->class_name);
        $downloadName = sprintf('Queue-Card-%s-%s.png', strtoupper($classSlug), $queue->formatted_number);

        return response()->download(Storage::disk('public')->path($path), $downloadName, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    protected function resolveDeviceQueue(Request $request): Queue
    {
        $token = (string) ($request->query('device_token')
            ?: $request->header('X-Device-Token')
            ?: $request->cookie(self::DEVICE_COOKIE, ''));

        if (! Str::isUuid($token)) {
            abort(404);
        }

        $queueId = $request->integer('queue_id') ?: null;
        $queue = $queueId
            ? $this->queueService->findDeviceQueueById($token, $queueId)
            : $this->queueService->findLatestForDevice($token);

        if (! $queue) {
            abort(404);
        }

        return $queue;
    }

    /**
     * @return array{
     *     id: int,
     *     formatted_number: string,
     *     queue_number: int,
     *     class_name: string,
     *     status: string,
     *     status_label: string,
     *     status_badge_classes: string,
     *     is_active: bool,
     *     scanned_at_wib: string,
     *     called_at_wib: ?string,
     *     completed_at_wib: ?string,
     *     forfeited_at_wib: ?string,
     *     short_device_token: string,
     *     ticket_image_url: string,
     *     download_url: string
     * }
     */
    protected function serializeQueue(Queue $queue): array
    {
        $queue->loadMissing('schoolClass');

        $status = $queue->status instanceof QueueStatus
            ? $queue->status
            : QueueStatus::from((string) $queue->status);

        return [
            'id' => $queue->id,
            'formatted_number' => $queue->formatted_number,
            'queue_number' => $queue->queue_number,
            'class_name' => $queue->schoolClass->class_name,
            'status' => $status->value,
            'status_label' => $status->label(),
            'status_badge_classes' => $status->badgeClasses(),
            'is_active' => $status->isActive(),
            'scanned_at_wib' => ($queue->scanned_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? '-').' WIB',
            'called_at_wib' => $queue->called_at
                ? $queue->called_at->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB'
                : null,
            'completed_at_wib' => $queue->completed_at
                ? $queue->completed_at->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB'
                : null,
            'forfeited_at_wib' => $queue->forfeited_at
                ? $queue->forfeited_at->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB'
                : null,
            'short_device_token' => $queue->shortDeviceToken(),
            'ticket_image_url' => route('queue.image', [
                'queue_id' => $queue->id,
                'device_token' => $queue->device_token,
                'v' => $queue->updated_at?->timestamp,
            ]),
            'download_url' => route('queue.download', [
                'queue_id' => $queue->id,
                'device_token' => $queue->device_token,
            ]),
        ];
    }

    protected function makeDeviceCookie(string $deviceToken): SymfonyCookie
    {
        return Cookie::make(
            name: self::DEVICE_COOKIE,
            value: $deviceToken,
            minutes: 60 * 24 * 365,
            path: '/',
            domain: null,
            secure: false,
            httpOnly: false,
            raw: false,
            sameSite: 'lax',
        );
    }
}
