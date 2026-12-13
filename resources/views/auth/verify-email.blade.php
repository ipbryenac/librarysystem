<x-guest-layout>
    <div class="mb-5">
        <h1>{{ __('Verify your email') }}</h1>
        <p class="sheet-intro mt-1">
            {{ __('Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn\'t receive the email, we will gladly send you another.') }}
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 font-medium text-sm text-green-600 dark:text-green-400">
            {{ __('A new verification link has been sent to the email address you provided during registration.') }}
        </div>
    @endif

    <div class="mt-4 flex items-center justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <div>
                <x-primary-button>
                    {{ __('Resend Verification Email') }}
                </x-primary-button>
            </div>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="underline text-sm text-walnut-500 dark:text-walnut-200 hover:text-ink dark:hover:text-parchment-50 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brass-500 dark:focus:ring-offset-walnut-950">
                {{ __('Log Out') }}
            </button>
        </form>
    </div>
</x-guest-layout>
