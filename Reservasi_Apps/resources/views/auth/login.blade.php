<x-guest-layout>
    <x-auth-session-status class="mb-4" :status="session('status')" />
    <h1 class="font-display text-2xl text-gold">Admin Login</h1>
    <p class="text-muted text-sm mb-4">Restricted to restaurant staff. Max 5 attempts.</p>
    <form method="POST" action="{{ request()->is('admin/*') ? route('admin.login.store') : route('login') }}">
        @csrf
        <div>
            <label class="label-lux" for="email">Email</label>
            <input id="email" class="input-lux" type="email" name="email" :value="old('email')" value="{{ old('email') }}" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div class="mt-4">
            <label class="label-lux" for="password">Password</label>
            <input id="password" class="input-lux" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-gold/40 bg-coal text-gold focus:ring-gold" name="remember">
                <span class="ms-2 text-sm text-muted">Remember me</span>
            </label>
        </div>
        <div class="flex items-center justify-end mt-4">
            <button type="submit" class="btn-gold w-full">Log in</button>
        </div>
    </form>
</x-guest-layout>
