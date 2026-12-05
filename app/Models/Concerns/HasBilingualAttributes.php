<?php

namespace App\Models\Concerns;

trait HasBilingualAttributes
{
    /**
     * Ambil nilai atribut sesuai bahasa aktif dengan fallback ke Bahasa Indonesia.
     */
    public function translated(string $field, ?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();

        if ($locale === 'en') {
            $englishValue = $this->getAttribute("{$field}_en");

            if (is_string($englishValue) && trim($englishValue) !== '') {
                return $englishValue;
            }
        }

        return (string) ($this->getAttribute("{$field}_id") ?? '');
    }
}
