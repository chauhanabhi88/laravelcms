<div>
    {{-- The browser cannot point at a field in a closed tab, so it leaves the checks to the server. --}}
    <form wire:submit="save" class="fi-sc-form" novalidate>
        {{ $this->form }}

        @if ($canSave)
            <div class="fi-ac fi-align-start">
                <x-filament::button type="submit" wire:target="save">
                    {{ trans('core::core.buttons.save') }}
                </x-filament::button>
            </div>
        @endif
    </form>

    <x-filament-actions::modals />
</div>
