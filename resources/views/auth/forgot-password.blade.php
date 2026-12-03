<x-guest-layout title="Mot de passe oublié">
    <div class="mb-8">
        <h1 class="font-display text-[34px] leading-tight text-ink">Mot de passe oublié.</h1>
        <p class="mt-2 text-[15px] text-gray-500">Indiquez l'adresse e-mail de votre compte : nous vous enverrons un lien pour en choisir un nouveau.</p>
    </div>

    <x-auth-session-status class="mb-6" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <div>
            <x-input-label for="email" value="Adresse e-mail" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="email" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <button type="submit" class="btn-primary w-full py-3">Envoyer le lien</button>
    </form>

    <p class="mt-8 text-sm text-gray-500">
        <a href="{{ route('login') }}" class="link-underline font-medium text-gray-900">Revenir à la connexion</a>
    </p>
</x-guest-layout>
