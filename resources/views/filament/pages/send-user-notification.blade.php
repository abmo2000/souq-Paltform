<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="description">
            Send an in-app message to selected users or all public users.
        </x-slot>

        <form wire:submit="send" class="space-y-6">
            {{ $this->form }}

            <x-filament::button type="submit" icon="heroicon-o-paper-airplane">
                Send notification
            </x-filament::button>
        </form>
    </x-filament::section>
</x-filament-panels::page>
