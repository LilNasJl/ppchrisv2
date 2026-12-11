<x-filament-panels::page>
    @include('filament.pages.partials.system-gradient-page-header-styles')
    @include('filament.resources.users.partials.user-account-form-styles', ['eyebrow' => 'WORKFORCE ONBOARDING'])

    <div class="user-account-form-shell">
        {{ $this->content }}
    </div>
</x-filament-panels::page>
