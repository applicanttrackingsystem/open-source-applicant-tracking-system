<x-filament-panels::page>
    <div class="space-y-6">
        <form wire:submit="save" class="space-y-6">
            {{ $this->form }}

            <x-filament::section>
                <x-slot name="heading">Two-factor authentication</x-slot>
                <x-slot name="description">Add another layer of security when signing in to your account.</x-slot>

                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="text-sm font-medium text-gray-950 dark:text-white">
                            {{ $twoFactorEnabled ? 'Enabled for this session' : 'Not enabled' }}
                        </p>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            This is a UI preview. Your choice is not saved and does not change sign-in security yet.
                        </p>
                    </div>
                    <label class="inline-flex cursor-pointer items-center gap-3">
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-200">Enable</span>
                        <input
                            type="checkbox"
                            wire:model.live="twoFactorEnabled"
                            aria-label="Enable two-factor authentication"
                            class="size-5 rounded border-gray-300 text-primary-600 shadow-sm focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800"
                        >
                    </label>
                </div>
            </x-filament::section>

            <div class="flex justify-end">
                <x-filament::button type="submit">Save account details</x-filament::button>
            </div>
        </form>

        <div class="border-t border-gray-200 pt-5 dark:border-white/10">
            <a href="{{ \App\Filament\Pages\Administration\ManageAccount::getUrl() }}"
                class="inline-flex items-center gap-2 text-sm font-semibold text-primary-600 hover:text-primary-500 dark:text-primary-400">
                Back to account overview <span aria-hidden="true">&rarr;</span>
            </a>
        </div>
    </div>
</x-filament-panels::page>
