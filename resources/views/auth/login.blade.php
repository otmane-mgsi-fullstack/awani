<!DOCTYPE html>
<html lang="fr" data-bs-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex, nofollow">

<title>Connexion &mdash; {{ $settings->displayName() }}</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

<link href="{{ asset('admin-assets/css/bootstrap.min.css') }}" rel="stylesheet">
<link href="{{ asset('admin-assets/css/style.css') }}" rel="stylesheet">

<style>
    .auth-remember {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        font-weight: 500;
        margin: 0;
        cursor: pointer;
    }

    .auth-remember input {
        width: 16px;
        height: 16px;
        margin: 0;
        flex-shrink: 0;
    }
</style>
</head>
<body>

<div class="auth-wrap">
    <div class="auth-art">
        <a class="brand-link" href="{{ route('home') }}">
            <span class="logo"><i data-lucide="shopping-bag"></i></span>
            <span class="brand">{{ $settings->displayName() }}</span>
        </a>

        <div>
            <h2>Gérez votre boutique en toute sérénité.</h2>
            <p>Catalogue, commandes, stock et comptabilité : tout votre espace d'administration au même endroit.</p>
        </div>

        <div class="auth-stats">
            <div><b>100%</b><small>Ventes suivies</small></div>
            <div><b>24/7</b><small>Espace accessible</small></div>
            <div><b>1</b><small>Interface unique</small></div>
        </div>
    </div>

    <div class="auth-form-wrap">
        <div class="auth-card">
            <a class="brand-link" href="{{ route('home') }}">
                <span class="logo"><i data-lucide="shopping-bag"></i></span>
                <span class="brand">{{ $settings->displayName() }}</span>
            </a>

            <h1>Connexion</h1>
            <p>Accédez à votre espace d'administration.</p>

            @if ($errors->any())
                <div class="auth-alert err" role="alert">
                    <i data-lucide="alert-circle"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login.store') }}">
                @csrf

                <label for="email">Adresse e-mail</label>
                <input id="email"
                       type="email"
                       name="email"
                       value="{{ old('email') }}"
                       class="form-control @error('email') is-invalid @enderror"
                       autocomplete="username"
                       autofocus
                       required>

                <label for="password">Mot de passe</label>
                <input id="password"
                       type="password"
                       name="password"
                       class="form-control @error('password') is-invalid @enderror"
                       autocomplete="current-password"
                       required>

                <div class="auth-row">
                    <label class="auth-remember" for="remember">
                        <input id="remember" type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                        Se souvenir de moi
                    </label>
                </div>

                <button type="submit" class="auth-submit">Se connecter</button>
            </form>

            <div class="auth-foot">
                <a href="{{ route('home') }}">&larr; Retour à la boutique</a>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('admin-assets/js/lucide.min.js') }}"></script>
<script>lucide.createIcons();</script>
</body>
</html>
