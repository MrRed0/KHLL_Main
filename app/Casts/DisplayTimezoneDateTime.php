<?php

namespace App\Casts;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Database\Eloquent\SerializesCastableAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Slaat datums op in UTC en geeft ze terug in de display-tijdzone
 * (config: app.display_timezone, standaard Europe/Amsterdam).
 *
 * - Invoer zonder offset (bijv. "2026-12-10T19:00" uit een datetime-local veld)
 *   wordt geïnterpreteerd als lokale tijd in de display-tijdzone.
 * - Invoer met offset (bijv. "...Z" of "...+01:00") behoudt die offset.
 * - In JSON wordt de datum ISO 8601 met offset geserialiseerd,
 *   bijv. "2026-12-10T19:00:00+01:00".
 */
class DisplayTimezoneDateTime implements CastsAttributes, SerializesCastableAttributes
{
    public const STORAGE_FORMAT = 'Y-m-d H:i:s';

    public static function timezone(): string
    {
        return config('app.display_timezone', 'Europe/Amsterdam');
    }

    public function get(Model $model, string $key, mixed $value, array $attributes): ?CarbonInterface
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse($value, 'UTC')->setTimezone(self::timezone());
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $date = $value instanceof DateTimeInterface
            ? Carbon::instance($value)
            : Carbon::parse($value, self::timezone());

        return $date->copy()->utc()->format(self::STORAGE_FORMAT);
    }

    public function serialize(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        // Laravel serialiseert DateTime-waarden van class casts al via serializeDate()
        // (UTC, "...Z") voordat deze methode wordt aangeroepen; zet terug naar display-tz.
        $date = $value instanceof DateTimeInterface ? Carbon::instance($value) : Carbon::parse($value);

        return $date->setTimezone(self::timezone())->toIso8601String();
    }
}
