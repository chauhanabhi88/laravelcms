{{--
    Wrap Filament forms and tables in this on any page outside the panel.

    Livewire puts the assets in <head> only when this component is on the page, so
    no layout has to change and other pages load nothing extra. "fi-scope" keeps
    Filament's styles away from the rest of the page.
--}}
@assets
    @filamentStyles
    <link rel="stylesheet" href="{{ asset('modules/cmspanel/css/filament-scoped.css') }}?v={{ filemtime(public_path('modules/cmspanel/css/filament-scoped.css')) }}">
    @filamentScripts
@endassets

<div {{ $attributes->class(['fi-scope']) }}>
    {{ $slot }}
</div>

@once
    <div class="fi-scope">
        @livewire(\Filament\Notifications\Livewire\Notifications::class)
    </div>
@endonce
