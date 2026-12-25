<x-app-layout>
    <x-page :title="__('Profil')" :subtitle="__('label.role.'.auth()->user()->role)">
        <div class="max-w-3xl space-y-4">
            <livewire:profile.update-profile-information-form />
            <livewire:profile.update-password-form />
            <livewire:profile.delete-user-form />
        </div>
    </x-page>
</x-app-layout>
