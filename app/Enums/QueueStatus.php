<?php

namespace App\Enums;

enum QueueStatus: string
{
    case Waiting = 'waiting';
    case Called = 'called';
    case Completed = 'completed';
    case Forfeited = 'forfeited';

    public function label(): string
    {
        return match ($this) {
            self::Waiting => 'Menunggu',
            self::Called => 'Dipanggil',
            self::Completed => 'Selesai',
            self::Forfeited => 'Hangus',
        };
    }

    public function cardLabel(): string
    {
        return match ($this) {
            self::Waiting => 'WAITING',
            self::Called => 'CALLED',
            self::Completed => 'COMPLETED',
            self::Forfeited => 'FORFEITED',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Waiting => 'bg-amber-50 text-amber-800 border-amber-200',
            self::Called => 'bg-blue-50 text-blue-800 border-blue-200',
            self::Completed => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            self::Forfeited => 'bg-rose-50 text-rose-800 border-rose-200',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::Waiting, self::Called], true);
    }

    /**
     * @return list<string>
     */
    public static function activeValues(): array
    {
        return [self::Waiting->value, self::Called->value];
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }
}
