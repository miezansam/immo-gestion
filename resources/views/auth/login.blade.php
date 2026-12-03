<x-guest-layout title="Connexion">
    <div class="mb-8">
        <h1 class="font-display text-[34px] leading-tight text-ink">Bon retour.</h1>
        <p class="mt-2 text-[15px] text-gray-500">Connectez-vous pour retrouver vos biens, vos baux et vos encaissements.</p>
    </div>

    <x-auth-session-status class="mb-6" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5" novalidate>
        @csrf

        <div>
            <x-input-label for="email" value="Adresse e-mail" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="vous@exemple.ci"
                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" @class(['border-red-400' => $errors->has('email')]) />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div>
            <div class="mb-1.5 flex items-center justify-between">
                <label for="password" class="text-sm font-medium text-gray-700">Mot de passe</label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="link-underline text-sm text-brand-700 hover:text-brand-800">Mot de passe oublié ?</a>
                @endif
            </div>
            <x-form.password required />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <label for="remember_me" class="flex cursor-pointer select-none items-center gap-2.5">
            <input id="remember_me" type="checkbox" name="remember" class="h-4 w-4 rounded">
            <span class="text-sm text-gray-600">Rester connecté sur cet appareil</span>
        </label>

        <button type="submit" class="btn-primary w-full py-3">
            Se connecter
            <i class="fa-solid fa-arrow-right text-xs"></i>
        </button>
    </form>

    <p class="mt-8 text-sm text-gray-500">
        Pas encore de compte ?
        <a href="{{ route('register') }}" class="link-underline font-medium text-gray-900">Créer un espace gestionnaire</a>
    </p>
</x-guest-layout>
