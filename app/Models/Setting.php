<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    public const DEFAULT_ORGANIZATION_NAME = 'UKM MALAKA (Mahasiswa Melawan Narkotika)';

    public const DEFAULT_ORGANIZATION_SUBTITLE = 'Universitas Buana Perjuangan Karawang';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    public static function getValue(string $key, ?string $default = null): ?string
    {
        $cached = Cache::remember("setting:{$key}", 3600, function () use ($key): array {
            $value = static::query()->where('key', $key)->value('value');

            return ['value' => $value];
        });

        return $cached['value'] ?? $default;
    }

    public static function setValue(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value],
        );

        Cache::forget("setting:{$key}");
    }

    public static function organizationName(): string
    {
        return static::getValue('organization_name', self::DEFAULT_ORGANIZATION_NAME)
            ?: self::DEFAULT_ORGANIZATION_NAME;
    }

    public static function organizationSubtitle(): string
    {
        return static::getValue('organization_subtitle', self::DEFAULT_ORGANIZATION_SUBTITLE)
            ?: self::DEFAULT_ORGANIZATION_SUBTITLE;
    }
}
