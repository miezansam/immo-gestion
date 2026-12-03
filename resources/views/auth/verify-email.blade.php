<x-guest-layout title="Vérification de l'e-mail">
    <div class="mb-8">
        <h1 class="font-display text-[34px] leading-tight text-ink">Vérifiez votre e-mail.</h1>
        <p class="mt-2 text-[15px] text-gray-500">Un lien de confirmation vient de vous être envoyé. Cliquez dessus pour activer votre espace.</p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <x-auth-session-status class="mb-6" status="Un nouveau lien a été envoyé à votre adresse e-mail." />
    @endif

    <div class="flex items-center justify-between gap-4">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="btn-primary">Renvoyer le lien</button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn-ghost">Se déconnecter</button>
        </form>
    </div>
</x-guest-layout>
