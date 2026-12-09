@php
    $shop = setting('shop_name', 'Boutique');
    $initial = mb_strtoupper(mb_substr($shop, 0, 1));
    $logo = setting('logo');
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Connexion — {{ $shop }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Instrument+Serif:ital@0;1&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset_v('css/admin.css') }}">
</head>
<body class="auth">

{{-- Panneau de gauche : présentation --}}
<aside class="auth__art" aria-hidden="true">
    <div class="auth__glow auth__glow--1"></div>
    <div class="auth__glow auth__glow--2"></div>
    <div class="auth__grid"></div>

    <div class="auth__brand">
        <span class="auth__logo">@if($logo)<img src="{{ thumb($logo) }}" alt="">@else{{ $initial }}@endif</span>
        <div><strong>{{ $shop }}</strong><small>Espace administration</small></div>
    </div>

    <div class="auth__pitch">
        <span class="auth__eyebrow"><i></i> Tableau de bord</span>
        <h2>Pilotez votre boutique, <em>en toute sérénité.</em></h2>
        <p>Commandes, stock, livraison et contenu du site : tout se gère au même endroit, depuis l'ordinateur comme depuis le téléphone.</p>

        {{-- Aperçu illustratif du tableau de bord --}}
        <div class="auth__mock">
            <div class="mock__card mock__card--chart">
                <div class="mock__head">
                    <span class="mock__ico">{{ icon('trending-up', 16) }}</span>
                    <div><b>Ventes de la semaine</b><small>Suivi en temps réel</small></div>
                </div>
                <svg viewBox="0 0 300 92" preserveAspectRatio="none" class="mock__svg">
                    <defs>
                        <linearGradient id="authArea" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0" stop-color="#ff8a1f" stop-opacity=".45"/>
                            <stop offset="1" stop-color="#ff8a1f" stop-opacity="0"/>
                        </linearGradient>
                    </defs>
                    <path d="M0 74 C 30 70, 42 52, 70 56 S 112 74, 140 50 S 186 18, 214 34 S 262 30, 300 8 L 300 92 L 0 92 Z" fill="url(#authArea)"/>
                    <path d="M0 74 C 30 70, 42 52, 70 56 S 112 74, 140 50 S 186 18, 214 34 S 262 30, 300 8" fill="none" stroke="#ff9a3c" stroke-width="2.5" stroke-linecap="round"/>
                    <circle cx="300" cy="8" r="4" fill="#fff" stroke="#ff8a1f" stroke-width="2.5"/>
                </svg>
                <div class="mock__days"><span>L</span><span>M</span><span>M</span><span>J</span><span>V</span><span>S</span><span>D</span></div>
            </div>
            <div class="mock__card mock__card--toast">
                <span class="mock__ico mock__ico--ok">{{ icon('bell', 16) }}</span>
                <div><b>Nouvelle commande</b><small>Alerte sonore dès qu'elle arrive</small></div>
                <span class="mock__dot"></span>
            </div>
            <div class="mock__card mock__card--stock">
                <span class="mock__ico mock__ico--violet">{{ icon('package', 16) }}</span>
                <div><b>Stock à jour</b><small>Mis à jour à chaque vente</small></div>
            </div>
        </div>

        <ul class="auth__feats">
            <li><span>{{ icon('receipt', 16) }}</span> Commandes, NIN et export Excel</li>
            <li><span>{{ icon('truck', 16) }}</span> Domicile et bureaux dans les 58 wilayas</li>
            <li><span>{{ icon('globe', 16) }}</span> Site en français, anglais et arabe</li>
        </ul>
    </div>

    <a class="auth__sign" href="https://massaid-safia.netlify.app/" target="_blank" rel="noopener" tabindex="-1">
        <span class="auth__avatar">MS</span>
        <span class="auth__signtext">
            <small>Conçu et développé par</small>
            <strong>Massaid Safia</strong>
        </span>
        <span class="auth__signgo">Portfolio {{ icon('arrow-up-right', 14) }}</span>
    </a>
</aside>

{{-- Panneau de droite : formulaire --}}
<main class="auth__main">
    <div class="auth__top">
        <span class="auth__mobile-brand">
            <span class="auth__logo auth__logo--sm">@if($logo)<img src="{{ thumb($logo) }}" alt="">@else{{ $initial }}@endif</span>
            <strong>{{ $shop }}</strong>
        </span>
        <a href="{{ route('home') }}" class="auth__back">{{ icon('arrow-left', 15) }} Retour au site</a>
    </div>

    <form method="post" class="auth__form">
        @csrf
        <span class="auth__badge">{{ icon('shield-check', 15) }} Accès réservé</span>
        <h1>Bon retour parmi nous</h1>
        <p class="auth__lead">Connectez-vous pour gérer <strong>{{ $shop }}</strong>.</p>

        @if($errors->any())
            <div class="auth__error" role="alert">{{ icon('alert-triangle', 17) }} <span>{{ $errors->first() }}</span></div>
        @endif

        <label class="auth__field">
            <span>Adresse e-mail</span>
            <span class="auth__input">
                {{ icon('mail', 18) }}
                <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="vous@exemple.com" @error('email') aria-invalid="true" @enderror>
            </span>
        </label>

        <label class="auth__field">
            <span>Mot de passe</span>
            <span class="auth__input">
                {{ icon('lock', 18) }}
                <input type="password" name="password" required autocomplete="current-password" placeholder="••••••••" data-password>
                <button type="button" class="auth__eye" data-toggle-password aria-label="Afficher le mot de passe" aria-pressed="false">
                    <span data-eye>{{ icon('eye', 18) }}</span><span data-eye-off hidden>{{ icon('eye-off', 18) }}</span>
                </button>
            </span>
        </label>

        <label class="auth__remember">
            <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
            <i>{{ icon('check', 13) }}</i>
            Rester connecté sur cet appareil
        </label>

        <button class="auth__submit" type="submit">
            Se connecter {{ icon('arrow-right', 18) }}
        </button>

        <p class="auth__safe">{{ icon('lock', 14) }} Connexion sécurisée, protégée contre les tentatives répétées.</p>
    </form>

    <footer class="auth__foot">
        © {{ date('Y') }} {{ $shop }} · Créé par <a href="https://massaid-safia.netlify.app/" target="_blank" rel="noopener">Massaid Safia</a>
    </footer>
</main>

<script>
    // Afficher / masquer le mot de passe
    (function () {
        var btn = document.querySelector('[data-toggle-password]');
        var input = document.querySelector('[data-password]');
        if (!btn || !input) return;
        btn.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', show);
            btn.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
            btn.querySelector('[data-eye]').hidden = show;
            btn.querySelector('[data-eye-off]').hidden = !show;
            input.focus();
        });
        document.querySelector('.auth__form').addEventListener('submit', function () {
            var b = this.querySelector('.auth__submit');
            setTimeout(function () { b.disabled = true; b.classList.add('is-loading'); }, 0);
        });
    })();
</script>
</body>
</html>
