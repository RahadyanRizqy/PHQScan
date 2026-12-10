<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class SchoolClass extends Model
{
    protected $table = 'classes';

    protected $fillable = [
        'class_name',
        'class_code',
    ];

    public function queues(): HasMany
    {
        return $this->hasMany(Queue::class, 'class_id');
    }

    public static function generateUniqueCode(string $className): string
    {
        $slug = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $className));

        do {
            $code = sprintf('PHQ-%s-%s', $slug, strtoupper(Str::random(6)));
        } while (self::where('class_code', $code)->exists());

        return $code;
    }
}
