<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * استخراج الإحداثيات من روابط الخرائط.
 *
 * parse()  : تحليل بحت من غير شبكة (روابط جوجل وآبل الكاملة، وgeo:، و"lat, lng").
 * resolve(): نفس التحليل، ولو الرابط مختصر (maps.app.goo.gl مثلاً) بيفتحه
 *            ويتابع التحويل لحد ما يوصل لرابط فيه إحداثيات.
 */
class MapsLink
{
    /** نطاقات روابط مختصرة محتاجة فتح الرابط عشان نعرف الإحداثيات. */
    protected const SHORT_HOSTS = [
        'maps.app.goo.gl',
        'goo.gl',
        'g.co',
        'app.goo.gl',
        'maps.apple.com',
        'apple.co',
        'waze.com',
        'ul.waze.com',
    ];

    /** باراميترات الاستعلام اللي ممكن تشيل الإحداثيات. */
    protected const QUERY_KEYS = [
        'll',
        'coordinate',
        'coordinates',
        'q',
        'query',
        'center',
        'sll',
        'daddr',
        'destination',
        'address',
        'viewpoint',
        'latlng',
    ];

    /**
     * @return array{latitude: float, longitude: float}|null
     */
    public static function parse(?string $value): ?array
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        // geo:31.20012,29.91874
        if (preg_match('/^geo:\s*(-?\d{1,3}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)/i', $value, $matches) === 1) {
            return self::make($matches[1], $matches[2]);
        }

        // "31.20012, 29.91874" أو "31.20012 29.91874" أو "31.20012;29.91874"
        if (preg_match('/^(-?\d{1,3}(?:\.\d+)?)\s*[,;\s]\s*(-?\d{1,3}(?:\.\d+)?)$/', $value, $matches) === 1) {
            return self::make($matches[1], $matches[2]);
        }

        // ?ll= / ?coordinate= / ?q= / ?destination= ...
        foreach (self::queryPairs($value) as $key => $rawValue) {
            if (! in_array(strtolower($key), self::QUERY_KEYS, true)) {
                continue;
            }

            if (($coords = self::pairFromString($rawValue)) !== null) {
                return $coords;
            }
        }

        // https://www.google.com/maps/@31.20012,29.91874,15z
        if (preg_match('~@(-?\d{1,3}(?:\.\d+)?),(-?\d{1,3}(?:\.\d+)?)~', $value, $matches) === 1) {
            return self::make($matches[1], $matches[2]);
        }

        // ...!3d31.20012!4d29.91874
        if (preg_match('~!3d(-?\d{1,3}(?:\.\d+)?)!4d(-?\d{1,3}(?:\.\d+)?)~', $value, $matches) === 1) {
            return self::make($matches[1], $matches[2]);
        }

        // آخر محاولة: أي زوج إحداثيات ظاهر في نص الصفحة أو الرابط.
        if (preg_match('~(-?\d{1,2}\.\d{3,})\s*,\s*(-?\d{1,3}\.\d{3,})~', $value, $matches) === 1) {
            return self::make($matches[1], $matches[2]);
        }

        return null;
    }

    /**
     * تحليل مع متابعة الروابط المختصرة (محتاج شبكة).
     *
     * @return array{latitude: float, longitude: float}|null
     */
    public static function resolve(?string $value): ?array
    {
        if (($coords = self::parse($value)) !== null) {
            return $coords;
        }

        if (! self::isShortLink($value)) {
            return null;
        }

        $url = trim((string) $value);

        try {
            $response = Http::withOptions([
                'allow_redirects' => [
                    'max' => 5,
                    'strict' => false,
                    'referer' => false,
                    'protocols' => ['http', 'https'],
                    'track_redirects' => true,
                ],
            ])->timeout(10)->get($url);

            $finalUrl = (string) ($response->effectiveUri() ?? '');

            if ($finalUrl !== '' && ($coords = self::parse($finalUrl)) !== null) {
                return $coords;
            }

            $history = $response->handlerStats()['redirect_url'] ?? [];

            foreach ((array) $history as $hop) {
                if (is_string($hop) && ($coords = self::parse($hop)) !== null) {
                    return $coords;
                }
            }

            if ($response->successful()) {
                return self::parse($response->body());
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }

    public static function isShortLink(?string $value): bool
    {
        $host = parse_url(trim((string) $value), PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return false;
        }

        $host = strtolower($host);

        foreach (self::SHORT_HOSTS as $shortHost) {
            if ($host === $shortHost || str_ends_with($host, '.' . $shortHost)) {
                return true;
            }
        }

        return false;
    }

    public static function failureMessage(?string $value): string
    {
        if (self::isShortLink($value)) {
            return 'الرابط المختصر مش راضي يفتح. افتح الرابط في المتصفح وانسخ الإحداثيات، أو الصق خط العرض وخط الطول مباشرة (مثال: 31.20012, 29.91874).';
        }

        return 'مش عارف أستخرج الإحداثيات من الرابط ده. الصق خط العرض وخط الطول مباشرة (مثال: 31.20012, 29.91874) أو اكتبهما في الخانتين تحت.';
    }

    public static function successMessage(float $latitude, float $longitude): string
    {
        return 'تم استخراج الإحداثيات: ' . number_format($latitude, 5, '.', '') . ' , ' . number_format($longitude, 5, '.', '');
    }

    /**
     * @return array{latitude: float, longitude: float}|null
     */
    protected static function pairFromString(mixed $rawValue): ?array
    {
        if (is_array($rawValue)) {
            $rawValue = reset($rawValue);
        }

        $rawValue = trim((string) $rawValue);

        if ($rawValue === '') {
            return null;
        }

        // "loc:31.2,29.9" أو "place:31.2,29.9"
        $rawValue = preg_replace('/^[a-z_]+:\s*/i', '', $rawValue) ?? $rawValue;

        if (preg_match('/(-?\d{1,3}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)/', $rawValue, $matches) === 1) {
            return self::make($matches[1], $matches[2]);
        }

        return null;
    }

    /**
     * @return array<int, array{0: string, 1: string}>|array<string, mixed>
     */
    protected static function queryPairs(string $value): array
    {
        $query = [];

        $parts = parse_url($value);

        if (is_array($parts) && isset($parts['query'])) {
            parse_str($parts['query'], $query);
        }

        if ($query === [] && str_contains($value, '=')) {
            parse_str(ltrim($value, '?'), $query);
        }

        return $query;
    }

    /**
     * @return array{latitude: float, longitude: float}|null
     */
    protected static function make(mixed $latitude, mixed $longitude): ?array
    {
        $latitude = (float) $latitude;
        $longitude = (float) $longitude;

        if (abs($latitude) > 90 || abs($longitude) > 180) {
            return null;
        }

        return [
            'latitude' => round($latitude, 7),
            'longitude' => round($longitude, 7),
        ];
    }
}
