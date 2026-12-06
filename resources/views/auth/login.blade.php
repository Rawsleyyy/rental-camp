<x-guest-layout>
    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold text-ink">Masuk ke Akun Pack &amp; Pitch</h1>
        <p class="text-xs text-ink-muted mt-1">Masuk untuk mulai menyewa alat camping pilihan Anda di Pack &amp; Pitch.</p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1.5 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div>
            <x-input-label for="password" :value="__('Password')" />

            <x-password-input id="password"
                              name="password"
                              required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block pt-1">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-canvas-border text-meadow-500 shadow-sm focus:ring-meadow-500" name="remember">
                <span class="ms-2 text-sm text-ink-muted">{{ __('Remember me') }}</span>
            </label>
        </div>

        <div class="flex items-center justify-between pt-3 border-t border-canvas-border/70">
            @if (Route::has('password.request'))
                <a class="text-xs font-medium text-ink-muted hover:text-meadow-700 underline transition rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-meadow-500" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif

            <x-primary-button class="ms-3">
                {{ __('Log in') }}
            </x-primary-button>
        </div>

        @if (Route::has('register'))
            <p class="text-center text-xs text-ink-muted pt-2">
                Belum punya akun?
                <a href="{{ route('register') }}" class="font-semibold text-meadow-700 hover:text-meadow-600 underline transition">Daftar sekarang</a>
            </p>
        @endif
    </form>
</x-guest-layout>
