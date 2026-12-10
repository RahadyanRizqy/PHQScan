<?php

namespace App\Services;

use App\Enums\QueueStatus;
use App\Models\Queue;
use App\Models\SchoolClass;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class QueueService
{
    public const INVALID_CLASS_MESSAGE = 'Kode QR kelas tidak valid — silakan scan QR Code resmi yang tertempel di ruang kelas.';

    public function __construct(
        protected QueueCardGenerator $cardGenerator,
    ) {}

    /**
     * Reuse an active queue for this device and class; otherwise issue the next class-specific slot.
     * Queues for other classes remain active and independent.
     *
     * @return array{queue: Queue, forfeited_queues: Collection<int, Queue>, reused_existing: bool}
     */
    public function scanAndIssue(string $deviceToken, string $rawClassCode): array
    {
        $normalizedToken = strtolower(trim($deviceToken));
        $classCode = trim($rawClassCode);

        $schoolClass = SchoolClass::where('class_code', $classCode)->first();

        if (! $schoolClass) {
            throw ValidationException::withMessages([
                'class_code' => self::INVALID_CLASS_MESSAGE,
            ]);
        }

        return DB::transaction(function () use ($normalizedToken, $schoolClass): array {
            // Kunci semua antrean aktif milik device_token ini terlebih dahulu
            $activeQueues = Queue::with('schoolClass')
                ->where('device_token', $normalizedToken)
                ->active()
                ->lockForUpdate()
                ->get();

            // Kunci baris kelas target untuk mencegah race condition saat banyak perangkat scan bersamaan
            SchoolClass::whereKey($schoolClass->id)->lockForUpdate()->firstOrFail();

            $existingQueue = $activeQueues->first(
                fn (Queue $queue): bool => $queue->class_id === $schoolClass->id,
            );

            if ($existingQueue) {
                return [
                    'queue' => $existingQueue,
                    'forfeited_queues' => collect(),
                    'reused_existing' => true,
                ];
            }

            $forfeitedQueues = collect();
            $now = now();

            // Each class has an independent queue, so scanning another class does not alter existing tickets.
            // Slot lama tidak pernah mundur: ambil max(queue_number) termasuk yang hangus/selesai
            $maxNumber = Queue::where('class_id', $schoolClass->id)
                ->lockForUpdate()
                ->max('queue_number');

            $nextNumber = ($maxNumber ? (int) $maxNumber : 0) + 1;
            $formatted = Queue::formatNumber($nextNumber);

            $queue = Queue::create([
                'class_id' => $schoolClass->id,
                'device_token' => $normalizedToken,
                'queue_number' => $nextNumber,
                'formatted_number' => $formatted,
                'status' => QueueStatus::Waiting,
                'scanned_at' => $now,
            ]);

            $queue->load('schoolClass');
            $queue->ticket_image_path = $this->cardGenerator->generate($queue);
            $queue->save();

            return [
                'queue' => $queue,
                'forfeited_queues' => $forfeitedQueues,
                'reused_existing' => false,
            ];
        });
    }

    public function findActiveForDevice(string $deviceToken): ?Queue
    {
        return Queue::with('schoolClass')
            ->where('device_token', strtolower(trim($deviceToken)))
            ->active()
            ->latest('id')
            ->first();
    }

    public function findLatestForDevice(string $deviceToken): ?Queue
    {
        return Queue::with('schoolClass')
            ->where('device_token', strtolower(trim($deviceToken)))
            ->latest('id')
            ->first();
    }

    public function findDeviceQueueById(string $deviceToken, int $queueId): ?Queue
    {
        return Queue::with('schoolClass')
            ->where('device_token', strtolower(trim($deviceToken)))
            ->whereKey($queueId)
            ->first();
    }

    public function updateStatus(Queue $queue, QueueStatus $newStatus): Queue
    {
        return DB::transaction(function () use ($queue, $newStatus): Queue {
            $lockedQueue = Queue::with('schoolClass')
                ->whereKey($queue->id)
                ->lockForUpdate()
                ->firstOrFail();

            $now = now();
            $lockedQueue->status = $newStatus;

            if ($newStatus === QueueStatus::Called) {
                $lockedQueue->called_at = $now;
            } elseif ($newStatus === QueueStatus::Completed) {
                $lockedQueue->completed_at = $now;
            } elseif ($newStatus === QueueStatus::Forfeited) {
                $lockedQueue->forfeited_at = $now;
            } elseif ($newStatus === QueueStatus::Waiting) {
                $lockedQueue->called_at = null;
                $lockedQueue->completed_at = null;
                $lockedQueue->forfeited_at = null;
            }

            $oldPath = $lockedQueue->ticket_image_path;
            $lockedQueue->ticket_image_path = $this->cardGenerator->generate($lockedQueue, $oldPath);
            $lockedQueue->save();

            return $lockedQueue;
        });
    }

    public function ensureTicketImage(Queue $queue): string
    {
        $queue->loadMissing('schoolClass');

        if (! $queue->ticket_image_path || ! Storage::disk('public')->exists($queue->ticket_image_path)) {
            $queue->ticket_image_path = $this->cardGenerator->generate($queue);
            $queue->save();
        }

        return $queue->ticket_image_path;
    }

    public function deleteQueue(Queue $queue): void
    {
        $this->cardGenerator->delete($queue->ticket_image_path);
        $queue->delete();
    }

    public function resetQueues(?int $classId = null): int
    {
        $queues = Queue::query()
            ->when($classId, fn ($q) => $q->where('class_id', $classId))
            ->get();

        foreach ($queues as $queue) {
            $this->cardGenerator->delete($queue->ticket_image_path);
        }

        return (int) Queue::query()
            ->when($classId, fn ($q) => $q->where('class_id', $classId))
            ->delete();
    }
}
