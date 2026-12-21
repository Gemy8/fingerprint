<?php

namespace App\Providers;

use Filament\Forms\Components\Select;
use Illuminate\Support\ServiceProvider;
use App\Models\Attendance;
use App\Observers\AttendanceObserver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Attendance::observe(AttendanceObserver::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        app()->setLocale('ar');
        
        // Register view paths for namespaces
        $this->loadViewsFrom(resource_path('views'), 'layouts');

        // Filament draws a searchable select's list inside the field itself, positioned
        // absolutely, so any ancestor with overflow:hidden cuts the open list off. Our
        // report and form cards use overflow:hidden to keep their rounded corners, and
        // that is what was boxing the list inside the card. Marking the field as a fixed
        // positioning context makes Filament position the list against the window instead
        // of the card, so it floats over the page and nothing clips it.
        Select::configureUsing(
            fn (Select $select): Select => $select->extraFieldWrapperAttributes(
                ['class' => 'fi-fixed-positioning-context'],
                merge: true,
            ),
        );
    }
}

