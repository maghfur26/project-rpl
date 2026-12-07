<x-guest-layout>
    <div class="mb-6">
        <h1 class="font-display text-3xl tracking-wide text-slate-900">{{ __('Masuk') }}</h1>
        <p class="mt-1 text-sm text-slate-600">{{ __('Masuk untuk booking lapangan dan melihat riwayatmu.') }}</p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="mt-1 block w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="mt-4 block">
            <label for="remember_me" class="inline-flex items-center gap-2">
                <input id="remember_me" type="checkbox" class="rounded border-slate-300 text-brand-600 shadow-sm focus:ring-brand-500" name="remember">
                <span class="text-sm text-slate-600">{{ __('Ingat saya') }}</span>
            </label>
        </div>

        <div class="mt-6 flex flex-col gap-3">
            <x-primary-button class="w-full">{{ __('Masuk') }}</x-primary-button>

            @if (Route::has('password.request'))
                <a class="link self-center text-sm" href="{{ route('password.request') }}">
                    {{ __('Lupa password?') }}
                </a>
            @endif
        </div>

        @if (Route::has('register'))
            <p class="mt-6 text-center text-sm text-slate-600">
                {{ __('Belum punya akun?') }}
                <a class="link" href="{{ route('register') }}">{{ __('Daftar') }}</a>
            </p>
        @endif
    </form>
</x-guest-layout>
