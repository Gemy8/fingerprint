<x-filament-panels::page>
    <form wire:submit="assign">
        {{ $this->form }}

        <div style="margin-top: 1.25rem; text-align: right;">
            <x-filament::button type="submit" size="lg" icon="heroicon-o-calendar-days">
                تعيين الوردية للموظفين المحددين
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
