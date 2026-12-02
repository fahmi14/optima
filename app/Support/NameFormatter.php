<?php

namespace App\Support;

class NameFormatter
{
    /**
     * Format nama menjadi Proper Case (seperti rumus PROPER di Excel),
     * sambil menjaga format gelar akademik setelah tanda koma.
     */
    public static function proper(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim(preg_replace('/\s+/', ' ', $value) ?? $value);
        if ($trimmed === '') {
            return $trimmed;
        }

        if (! str_contains($trimmed, ',')) {
            return mb_convert_case(mb_strtolower($trimmed, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
        }

        $parts = explode(',', $trimmed);
        $baseName = mb_convert_case(mb_strtolower(trim($parts[0]), 'UTF-8'), MB_CASE_TITLE, 'UTF-8');

        $suffixParts = [];
        for ($i = 1; $i < count($parts); $i++) {
            $gelar = trim($parts[$i]);
            if ($gelar !== '') {
                $suffixParts[] = $gelar;
            }
        }

        return empty($suffixParts) ? $baseName : $baseName . ', ' . implode(', ', $suffixParts);
    }
}
