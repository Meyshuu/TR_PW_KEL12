<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreSetting extends Model
{
    protected $fillable = [
        'setting_key',
        'setting_value',
    ];

    public static function valueFor(string $key): ?string
    {
        $value = static::query()
            ->where('setting_key', $key)
            ->value('setting_value');

        return $value === null ? null : (string) $value;
    }

    public static function setValue(string $key, string $value): void
    {
        static::query()->updateOrCreate(
            ['setting_key' => $key],
            ['setting_value' => $value],
        );
    }
}
