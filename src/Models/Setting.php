<?php

namespace App\Models;

use App\Models\Model;

final class Setting extends Model
{
    protected array $hidden = [
        'id',
        'created_by',
        'updated_by',
        'deleted_by',
        'created_at',
        'updated_at',
        'deleted_at',
        'active'
    ];

      protected array $fillable = [

    ];


    protected array $casts = [];

    protected array $globalScopes = [];

    public array $relations = [];

    protected string $table = 'settings';

    public function getValue(string $key, mixed $default = null): mixed
    {
        $setting = $this->get(
            ['meta_key' => $key],
            ['meta_value', 'meta_type']
        );

        if (!$setting) {
            return $default;
        }

        return $this->castValue(
            $setting->meta_value,
            $setting->meta_type
        );
    }

    public function setValue(string $key, mixed $value, string $type = 'string'): bool
    {
        $metaValue = match ($type) {
            'json' => json_encode(
                $value,
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            ),
            'bool' => $value ? '1' : '0',
            default => (string) $value,
        };

        if ($metaValue === false) {
            throw new \RuntimeException('Unable to encode setting value.');
        }

        $data = [
            'meta_value' => $metaValue,
            'meta_type'  => $type,
        ];

        if ($this->has(['meta_key' => $key])) {
            return $this->update(['meta_key' => $key], $data);
        }

        return (bool) $this->insert([
            'meta_key' => $key,
            ...$data,
        ]);
    }
}
