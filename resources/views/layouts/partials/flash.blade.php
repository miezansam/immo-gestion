@php
    $__flash = [
        'success' => session('success'),
        'error' => session('error'),
        'warning' => session('warning'),
        // Les erreurs d'une modale s'affichent dans le formulaire lui-même.
        'errors' => $errors->any() && ! old('_modal') ? $errors->all() : [],
    ];
@endphp
<script>window.__flash = @json($__flash);</script>
