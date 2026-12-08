<x-layouts.portal title="Reset password" centered>
    <div class="card mx-auto w-full max-w-md p-7 sm:p-9 shadow-sm">
        <h1 class="text-2xl font-semibold tracking-tight text-stone-900">Reset your password</h1>
        <p class="mt-1.5 mb-7 text-sm text-stone-500">Enter your email and we will send a reset link.</p>
        <form method="POST" action="{{ route('portal.password.email') }}" class="space-y-5">
            @csrf
            <div>
                <label class="label" for="email">Email</label>
                <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
                @error('email') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <button class="btn-primary w-full py-2.5" type="submit">Email reset link</button>
        </form>
        <p class="mt-7 border-t border-stone-100 pt-5 text-center text-sm"><a class="link" href="{{ route('portal.login') }}">Back to sign in</a></p>
    </div>
</x-layouts.portal>
