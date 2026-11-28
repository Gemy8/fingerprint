<?php

namespace App\Filament\AvatarProviders;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Illuminate\Database\Eloquent\Model;

class IllustratedAvatarProvider implements AvatarProvider
{
    public function get(Model $record): string
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" width="100" height="100">'
            . '<circle cx="50" cy="50" r="50" fill="#d6d3ee"/>'
            . '<path d="M20 80 C22 66 34 60 50 60 C66 60 78 66 80 80 A50 50 0 0 1 20 80 Z" fill="#ee7d2b"/>'
            . '<path d="M43 52 h14 v11 q-7 6 -14 0 z" fill="#d99468"/>'
            . '<path d="M40 60.5 L50 75 L60 60.5 Q50 66 40 60.5 Z" fill="#ffffff"/>'
            . '<ellipse cx="32" cy="42" rx="3" ry="4.5" fill="#e8aa7c"/>'
            . '<ellipse cx="68" cy="42" rx="3" ry="4.5" fill="#e8aa7c"/>'
            . '<circle cx="50" cy="40" r="18" fill="#f3bc92"/>'
            . '<path d="M31.5 41 C28 22 42 15 53 16.5 C67 17 72 29 68.5 41 C66 33 62 29.5 54 29.5 C46 30 36 32 31.5 41 Z" fill="#2b2536"/>'
            . '<circle cx="43.5" cy="41" r="2.4" fill="#2b2536"/>'
            . '<circle cx="56.5" cy="41" r="2.4" fill="#2b2536"/>'
            . '<path d="M44.5 48 q5.5 4.5 11 0" stroke="#b9663a" stroke-width="2.2" fill="none" stroke-linecap="round"/>'
            . '</svg>';

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
