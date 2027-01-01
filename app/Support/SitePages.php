<?php

namespace App\Support;

/** Dile göre değişen sayfa adreslerinin tek kaynağı. */
class SitePages
{
    public const CITY_SUFFIXES = [
        'namaz' => ['tr' => '-namaz-vakitleri', 'en' => '-prayer-times'],
        'iftar' => ['tr' => '-iftar-vakti', 'en' => '-iftar-time'],
        'cuma' => ['tr' => '-cuma-saati', 'en' => '-friday-time'],
    ];

    public const HUBS = [
        'namaz' => ['tr' => 'namaz-vakitleri', 'en' => 'prayer-times'],
        'iftar' => ['tr' => 'iftar-vakitleri', 'en' => 'iftar-times'],
        'cuma' => ['tr' => 'cuma-saatleri', 'en' => 'friday-times'],
    ];

    public static function city(string $type, string $city, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return self::prefix($locale).'/'.$city.self::CITY_SUFFIXES[$type][$locale];
    }

    public static function hub(string $type, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return self::prefix($locale).'/'.self::HUBS[$type][$locale];
    }

    public static function home(?string $locale = null): string
    {
        return self::prefix($locale ?? app()->getLocale()) ?: '/';
    }

    /** @return array{tr: string, en: string} */
    public static function alternates(callable $path): array
    {
        return ['tr' => $path('tr'), 'en' => $path('en')];
    }

    public static function absolute(string $path): string
    {
        return rtrim(config('site.url'), '/').($path === '/' ? '' : $path);
    }

    /** "istanbul-iftar-vakti" => ["iftar", "istanbul"] */
    public static function parseCitySlug(string $slug): ?array
    {
        foreach (self::CITY_SUFFIXES as $type => $suffixes) {
            foreach ($suffixes as $suffix) {
                if (str_ends_with($slug, $suffix)) {
                    return [$type, substr($slug, 0, -strlen($suffix))];
                }
            }
        }

        return null;
    }

    public static function citySlugPattern(string $locale): string
    {
        $suffixes = array_column(self::CITY_SUFFIXES, $locale);

        if ($locale === 'en') {
            $suffixes[] = self::CITY_SUFFIXES['cuma']['tr']; // Eski /en/x-cuma-saati adresleri
        }

        return '[a-z0-9\-]+('.implode('|', $suffixes).')';
    }

    private static function prefix(string $locale): string
    {
        return $locale === 'en' ? '/en' : '';
    }
}
