<div>
    <form wire:submit="save" class="fi-sc-form">
        {{ $this->form }}

        <div class="fi-ac fi-align-start">
            <x-filament::button type="submit" wire:target="save">
                {{ trans('core::core.buttons.save') }}
            </x-filament::button>

            <x-filament::button color="gray" wire:click="saveAndContinue" wire:target="saveAndContinue">
                {{ trans('core::core.buttons.savencontinue') }}
            </x-filament::button>

            @if ($cancelUrl)
                <x-filament::button tag="a" color="gray" :href="$cancelUrl">
                    {{ trans('core::core.buttons.cancel') }}
                </x-filament::button>
            @endif

            {{ $this->deleteAction }}
        </div>
    </form>

    <x-filament-actions::modals />
</div>
