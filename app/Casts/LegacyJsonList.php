<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

class LegacyJsonList implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        $decoded = json_decode($value, true);
        if (is_string($decoded)) {
            // Older writes encoded JSON both in the controller and in the model.
            $decoded = json_decode($decoded, true) ?? $decoded;
        } elseif (json_last_error() !== JSON_ERROR_NONE) {
            $decoded = $value;
        }

        return $decoded === null ? null : (array) $decoded;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : json_encode($value, JSON_THROW_ON_ERROR);
    }
}
