@php($tutorial = \App\Support\Tutorials::forCurrentPage())

@if ($tutorial)
    <div x-data="{ open: false }" style="display: inline-block;">
        <x-filament::button color="gray" size="sm" icon="heroicon-m-play-circle" x-on:click="open = true">
            شرح الصفحة
        </x-filament::button>

        <template x-teleport="body">
            <div x-show="open" x-cloak x-transition.opacity
                x-on:keydown.escape.window="open = false"
                style="position: fixed; inset: 0; z-index: 60; display: flex; align-items: center; justify-content: center; padding: 16px; background: rgba(15, 23, 42, .6);"
                x-on:click.self="open = false">
                <div style="direction: rtl; width: 100%; max-width: 860px; background: #fff; border-radius: 14px; overflow: hidden; box-shadow: 0 20px 40px rgba(15, 23, 42, .3);">
                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; background: #e7e6f3; color: #0f172a;">
                        <strong>{{ $tutorial['title'] }}</strong>
                        <button type="button" x-on:click="open = false" aria-label="إغلاق"
                            style="font-size: 22px; line-height: 1; color: #0f172a; background: transparent; border: 0; cursor: pointer;">&times;</button>
                    </div>
                    <div style="position: relative; width: 100%; aspect-ratio: 16 / 9; background: #0f172a;">
                        <template x-if="open">
                            <iframe src="{{ $tutorial['embed'] }}" title="{{ $tutorial['title'] }}"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; picture-in-picture; fullscreen"
                                allowfullscreen referrerpolicy="strict-origin-when-cross-origin"
                                style="position: absolute; inset: 0; width: 100%; height: 100%; border: 0;"></iframe>
                        </template>
                    </div>
                </div>
            </div>
        </template>
    </div>
@endif
