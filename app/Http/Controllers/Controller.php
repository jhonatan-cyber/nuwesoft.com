<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Resolve a safe page size from the request, clamped to a sane range so a
     * forged `?per_page=` cannot force the whole table through the serializer.
     */
    protected function perPage(Request $request, int $default = 10, int $max = 50): int
    {
        $value = filter_var($request->input('per_page', $default), FILTER_VALIDATE_INT);

        if ($value === false) {
            return $default;
        }

        return max(1, min($value, $max));
    }
}
