<?php

namespace App\Support;

use Filament\Facades\Filament;

class Tutorials
{
    /** @return array<int, array<string, mixed>> */
    public static function all(): array
    {
        return collect(config('tutorials', []))
            ->map(function (array $item): array {
                $item['embed'] = self::embedUrl((string) ($item['url'] ?? ''));

                return $item;
            })
            ->all();
    }

    /** الشرح الخاص بالصفحة الحالية (أو null لو مفيش رابط). */
    public static function forCurrentPage(): ?array
    {
        $panelPath = trim((string) (Filament::getCurrentPanel()?->getPath() ?? 'admin'), '/');
        $path = self::currentPath();

        foreach (self::all() as $item) {
            if ($item['embed'] && $path === trim($panelPath . '/' . $item['path'], '/')) {
                return $item;
            }
        }

        return null;
    }

    private static function currentPath(): string
    {
        // أثناء طلبات Livewire الصفحة الحقيقية موجودة في الـ referer.
        if (request()->hasHeader('X-Livewire') && request()->headers->get('referer')) {
            return trim((string) parse_url((string) request()->headers->get('referer'), PHP_URL_PATH), '/');
        }

        return trim(request()->path(), '/');
    }

    public static function embedUrl(string $url): ?string
    {
        $url = trim($url);

        if ($url === '' || ! preg_match('#^https://#i', $url)) {
            return null;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = (string) parse_url($url, PHP_URL_PATH);
        $id = null;

        if (in_array($host, ['youtu.be', 'www.youtu.be'], true)) {
            $id = trim($path, '/');
        } elseif (preg_match('/(^|\.)youtube(-nocookie)?\.com$/', $host)) {
            if (preg_match('#^/(embed|shorts|live|v)/([\w-]{6,})#', $path, $m)) {
                $id = $m[2];
            } else {
                parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
                $id = $query['v'] ?? null;
            }
        } else {
            // أي رابط تضمين آخر (Bunny Stream وغيره) يتستخدم زي ما هو.
            return $url;
        }

        if (! $id || ! preg_match('/^[\w-]{6,}$/', $id)) {
            return null;
        }

        return 'https://www.youtube-nocookie.com/embed/' . $id . '?rel=0';
    }
}
