<x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <div class="mb-5">
        <h1 class="font-serif text-lg font-semibold text-ink dark:text-parchment-50">Sign in to your account</h1>
        <p class="text-sm text-walnut-400 dark:text-walnut-200">Sign in to the reading room.</p>
    </div>

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" autocorrect="off" autocapitalize="none" spellcheck="false" enterkeyhint="next" @if($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @else aria-invalid="false" @endif />
            <x-input-error id="email-error" :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error id="password-error" :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-[#a8844f] text-[#71392b] shadow-sm focus:ring-[#b07a2e]" name="remember">
                <span class="ms-2 text-sm font-medium text-[#5f4630]">{{ __('Remember me') }}</span>
            </label>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
            @if (Route::has('password.request'))
                <a class="font-script text-2xl font-semibold leading-none text-[#71552f] underline decoration-[#a8844f]/60 underline-offset-4 transition hover:text-[#4a3013]" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif

            <x-primary-button class="ms-auto whitespace-nowrap">
                {{ __('Log in') }}
            </x-primary-button>
        </div>
    </form>

    <div class="mt-6 flex items-center justify-between gap-3 border-t border-[#c9a86a]/70 pt-4">
        <p class="text-sm text-[#71552f]">New student?</p>
        <a href="{{ route('register') }}" class="btn btn-secondary shrink-0">Register</a>
    </div>
</x-guest-layout>
