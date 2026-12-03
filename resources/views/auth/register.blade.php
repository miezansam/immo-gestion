<x-guest-layout title="Créer un compte" width="max-w-[460px]">
    <div class="mb-8">
        <h1 class="font-display text-[34px] leading-tight text-ink">Ouvrez votre espace.</h1>
        <p class="mt-2 text-[15px] text-gray-500">Quelques informations suffisent. Vous pourrez ajouter votre premier bien juste après.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-5" novalidate>
        @csrf

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <x-input-label for="nom" value="Nom" />
                <x-text-input id="nom" name="nom" type="text" :value="old('nom')" required autofocus autocomplete="family-name" @class(['border-red-400' => $errors->has('nom')]) />
                <x-input-error :messages="$errors->get('nom')" />
            </div>
            <div>
                <x-input-label for="prenoms" value="Prénoms" />
                <x-text-input id="prenoms" name="prenoms" type="text" :value="old('prenoms')" required autocomplete="given-name" @class(['border-red-400' => $errors->has('prenoms')]) />
                <x-input-error :messages="$errors->get('prenoms')" />
            </div>
        </div>

        <div>
            <x-input-label for="email" value="Adresse e-mail" />
            <x-text-input id="email" name="email" type="email" :value="old('email')" required autocomplete="email" placeholder="vous@exemple.ci" @class(['border-red-400' => $errors->has('email')]) />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div>
            <x-input-label for="telephone" value="Téléphone" />
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center border-r border-gray-200 pl-3.5 pr-3 text-sm text-gray-500">+225</span>
                <x-text-input id="telephone" name="telephone" type="tel" inputmode="tel" :value="old('telephone')" required autocomplete="tel-national" placeholder="07 08 09 10 11" :class="'pl-[4.6rem]' . ($errors->has('telephone') ? ' border-red-400' : '')" />
            </div>
            <x-input-error :messages="$errors->get('telephone')" />
        </div>

        <div>
            <x-input-label for="password" value="Mot de passe" />
            <x-form.password autocomplete="new-password" :meter="true" required />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Confirmer le mot de passe" />
            <x-form.password name="password_confirmation" autocomplete="new-password" required />
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>

        <button type="submit" class="btn-primary w-full py-3">
            Créer mon espace
            <i class="fa-solid fa-arrow-right text-xs"></i>
        </button>

        <p class="text-xs leading-relaxed text-gray-500">
            Vos données restent privées : chaque gestionnaire n'accède qu'à son propre portefeuille.
        </p>
    </form>

    <p class="mt-8 text-sm text-gray-500">
        Vous avez déjà un compte ?
        <a href="{{ route('login') }}" class="link-underline font-medium text-gray-900">Se connecter</a>
    </p>
</x-guest-layout>
