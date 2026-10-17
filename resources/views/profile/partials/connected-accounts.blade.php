<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Connected Accounts') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __('Link your Google account so you can sign in either with your password or with Google.') }}
        </p>
    </header>

    <div class="mt-6 flex items-center justify-between max-w-xl">
        <div>
            <p class="font-medium text-gray-900">{{ __('Google') }}</p>
            <p class="text-sm text-gray-600">
                {{ $user->hasGoogleAccount() ? __('Your account is linked.') : __('Not linked.') }}
            </p>
        </div>

        @if ($user->hasGoogleAccount())
            <form method="post" action="{{ route('google.unlink') }}">
                @csrf
                @method('delete')
                <x-secondary-button type="submit">{{ __('Unlink') }}</x-secondary-button>
            </form>
        @else
            <a href="{{ route('google.redirect') }}">
                <x-secondary-button type="button">{{ __('Connect Google') }}</x-secondary-button>
            </a>
        @endif
    </div>

    @if (session('error'))
        <p class="mt-2 text-sm text-red-600">{{ session('error') }}</p>
    @endif

    <x-input-error :messages="$errors->get('google')" class="mt-2" />
</section>
