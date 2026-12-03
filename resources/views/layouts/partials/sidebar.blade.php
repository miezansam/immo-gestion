@php
    $user = Auth::user();
    $incidentsOuverts = $user->incidents()->whereNotIn('statut', ['resolu', 'annule'])->count();
@endphp
<div class="flex h-full flex-col bg-ink text-gray-300">
    <div class="flex h-16 items-center px-5">
        <a href="{{ route('dashboard') }}" aria-label="Tableau de bord">
            <x-brand.logo tone="light" />
        </a>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 pb-6" aria-label="Navigation principale">
        @include('layouts.partials.nav-link', ['href' => route('dashboard'), 'pattern' => 'dashboard', 'icon' => 'fa-chart-simple', 'label' => 'Tableau de bord'])

        <p class="nav-section">Patrimoine</p>
        @include('layouts.partials.nav-link', ['href' => route('biens.index'), 'pattern' => 'biens.*', 'icon' => 'fa-building', 'label' => 'Biens'])
        @include('layouts.partials.nav-link', ['href' => route('locataires.index'), 'pattern' => 'locataires.*', 'icon' => 'fa-user-group', 'label' => 'Locataires'])
        @include('layouts.partials.nav-link', ['href' => route('contrats.index'), 'pattern' => 'contrats.*', 'icon' => 'fa-file-signature', 'label' => 'Baux'])

        <p class="nav-section">Gestion</p>
        @include('layouts.partials.nav-link', ['href' => route('paiements.index'), 'pattern' => 'paiements.*', 'icon' => 'fa-receipt', 'label' => 'Loyers & quittances'])
        @include('layouts.partials.nav-link', ['href' => route('incidents.index'), 'pattern' => 'incidents.*', 'icon' => 'fa-screwdriver-wrench', 'label' => 'Maintenance', 'badge' => $incidentsOuverts ?: null])

        @if ($user->isAdmin())
            <p class="nav-section">Administration</p>
            @include('layouts.partials.nav-link', ['href' => route('admin.dashboard'), 'pattern' => 'admin.dashboard', 'icon' => 'fa-gauge', 'label' => 'Vue plateforme'])
            @include('layouts.partials.nav-link', ['href' => route('admin.utilisateurs'), 'pattern' => 'admin.utilisateurs*', 'icon' => 'fa-users-gear', 'label' => 'Comptes'])
            @include('layouts.partials.nav-link', ['href' => route('admin.stats'), 'pattern' => 'admin.stats', 'icon' => 'fa-ranking-star', 'label' => 'Activité par gestionnaire'])
        @endif
    </nav>

    <div class="border-t border-white/10 p-3">
        @include('layouts.partials.nav-link', ['href' => route('settings.index'), 'pattern' => 'settings.*', 'icon' => 'fa-gear', 'label' => 'Paramètres'])
        <form method="POST" action="{{ route('logout') }}" data-confirm="Votre session sera fermée sur cet appareil." data-confirm-title="Se déconnecter ?" data-confirm-button="Se déconnecter">
            @csrf
            <button type="submit" class="nav-item w-full">
                <i class="fa-solid fa-arrow-right-from-bracket w-4 text-center text-[13px] text-gray-500"></i>
                <span>Déconnexion</span>
            </button>
        </form>
    </div>
</div>
