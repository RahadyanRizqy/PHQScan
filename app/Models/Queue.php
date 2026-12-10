<?php

namespace App\Models;

use App\Enums\QueueStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Queue extends Model
{
    protected $table = 'queues';

    protected $fillable = [
        'class_id',
        'device_token',
        'queue_number',
        'formatted_number',
        'status',
        'ticket_image_path',
        'scanned_at',
        'called_at',
        'completed_at',
        'forfeited_at',
    ];

    protected function casts(): array
    {
        return [
            'class_id' => 'integer',
            'queue_number' => 'integer',
            'status' => QueueStatus::class,
            'scanned_at' => 'datetime',
            'called_at' => 'datetime',
            'completed_at' => 'datetime',
            'forfeited_at' => 'datetime',
        ];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', QueueStatus::activeValues());
    }

    public function shortDeviceToken(): string
    {
        $token = (string) $this->device_token;

        if (strlen($token) <= 13) {
            return $token;
        }

        return substr($token, 0, 8).'…'.substr($token, -4);
    }

    public static function formatNumber(int $number): string
    {
        return str_pad((string) $number, 2, '0', STR_PAD_LEFT);
    }
}
