<x-guest-layout title="Confirmation">
    <div class="mb-8">
        <h1 class="font-display text-[34px] leading-tight text-ink">Confirmez votre identité.</h1>
        <p class="mt-2 text-[15px] text-gray-500">Cette section est protégée. Saisissez votre mot de passe pour continuer.</p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
        @csrf
        <div>
            <x-input-label for="password" value="Mot de passe" />
            <x-form.password required autofocus />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <button type="submit" class="btn-primary w-full py-3">Confirmer</button>
    </form>
</x-guest-layout>
