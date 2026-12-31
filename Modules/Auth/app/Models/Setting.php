<?php

namespace Modules\Auth\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'group'];

    /**
     * Get a setting value by key, with optional default.
     */
    public static function getValue(string $key, mixed $default = null): mixed
    {
        $setting = static::where('key', $key)->first();

        return $setting ? $setting->value : $default;
    }

    /**
     * The store name shown across the storefront, admin panel and login page.
     */
    public static function storeName(): string
    {
        $name = static::getValue('app_name', config('app.name'));

        return $name && $name !== 'Laravel' ? $name : 'Khidmah Foods';
    }

    /**
     * Set (upsert) a setting value by key.
     */
    public static function setValue(string $key, mixed $value, string $group = 'general'): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => $group]
        );
    }

    /**
     * Get all settings grouped by their group key.
     *
     * @return array<string, Collection>
     */
    public static function allGrouped(): array
    {
        return static::orderBy('group')->orderBy('key')
            ->get()
            ->groupBy('group')
            ->toArray();
    }
}
