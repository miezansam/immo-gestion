<x-guest-layout title="Nouveau mot de passe">
    <div class="mb-8">
        <h1 class="font-display text-[34px] leading-tight text-ink">Nouveau mot de passe.</h1>
        <p class="mt-2 text-[15px] text-gray-500">Choisissez un mot de passe d'au moins 8 caractères, avec des lettres et des chiffres.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <x-input-label for="email" value="Adresse e-mail" />
            <x-text-input id="email" type="email" name="email" :value="old('email', $request->email)" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div>
            <x-input-label for="password" value="Nouveau mot de passe" />
            <x-form.password autocomplete="new-password" :meter="true" required autofocus />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Confirmer le mot de passe" />
            <x-form.password name="password_confirmation" autocomplete="new-password" required />
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>

        <button type="submit" class="btn-primary w-full py-3">Enregistrer le mot de passe</button>
    </form>
</x-guest-layout>
