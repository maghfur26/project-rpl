<x-app-layout>
    <x-slot name="header">
        <h2 class="font-display text-3xl tracking-wide text-slate-900 sm:text-4xl">{{ __('Profil') }}</h2>
        <p class="mt-2 text-slate-600">Kelola informasi akun dan keamananmu.</p>
    </x-slot>

    <div class="mx-auto max-w-5xl space-y-6 px-4 py-12 sm:px-6 lg:px-8">
        <div class="card p-5 sm:p-8">
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="card p-5 sm:p-8">
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <div class="card border-rose-200 p-5 sm:p-8">
            <div class="max-w-xl">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-app-layout>
