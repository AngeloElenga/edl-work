<?php

namespace App\Models;

use App\Enums\NotificationCategory;
use Illuminate\Database\Eloquent\Model;

class NotificationPreference extends Model
{
    public const CHANNELS = ['mail', 'sms'];

    protected $fillable = ['user_id', 'category', 'channel', 'enabled'];

    protected function casts(): array
    {
        return ['category' => NotificationCategory::class, 'enabled' => 'boolean'];
    }

    public static function wants(User $user, NotificationCategory $category, string $channel): bool
    {
        if ($category->isLocked()) {
            return true;
        }

        $stored = self::query()
            ->where('user_id', $user->id)
            ->where('category', $category->value)
            ->where('channel', $channel)
            ->value('enabled');

        return $stored === null ? $category->defaultFor($channel) : (bool) $stored;
    }
}
