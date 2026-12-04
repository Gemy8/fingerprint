<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <div class="h-6"></div>
        <div class="pt-6 border-t border-gray-200 dark:border-gray-700" style="margin-top: 24px !important;">
            <x-filament::button type="submit" icon="heroicon-m-check" class="rb-primary">
                حفظ الإعدادات
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>

