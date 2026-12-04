<x-filament-panels::page>
    <style>
        .bulk-shift-page .fi-section {
            background: #fff;
            border: 0;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, .08);
            overflow: hidden;
            position: relative;
        }
        .bulk-shift-page .fi-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: #4f46e5;
        }
        .bulk-shift-page .fi-section-header-heading {
            color: #312e81;
        }
        .bulk-shift-page .fi-section-header-description {
            color: #64748b;
        }
        .bulk-shift-page__actions {
            margin-top: 1.25rem;
            text-align: right;
        }
        .bulk-shift-page .rb-primary,
        .bulk-shift-page .rb-primary:focus,
        .bulk-shift-page .rb-primary:focus-visible {
            background-color: #4f46e5 !important;
            color: #fff !important;
            border: 0 !important;
            outline: none !important;
            box-shadow: none !important;
            margin: 2px 3px;
        }
        .bulk-shift-page .rb-primary:hover {
            background-color: #4338ca !important;
        }
    </style>

    <div class="bulk-shift-page">
        <form wire:submit="assign">
            {{ $this->form }}

            <div class="bulk-shift-page__actions">
                <x-filament::button type="submit" size="lg" icon="heroicon-o-calendar-days" class="rb-primary">
                    تعيين الوردية للموظفين المحددين
                </x-filament::button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
