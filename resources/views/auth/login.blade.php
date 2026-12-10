
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">

    <title>Connexion | GUESTHOUSE</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

       :root {
            --background: #171B18;
            --sage: #15803D;
            --sage-hover: #166534;
            --text: #F3F4F1;
            --muted: #A1A69F;
            --border: #41443F;
        }
        body {
            min-height: 100vh;
            background: var(--background);
            color: var(--text);
            font-family: 'DM Sans', sans-serif;
        }

        .login-layout {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 56.25% 43.75%;
        }

        /* LEFT IMAGE */

        .image-panel {
            min-height: 100vh;
            position: relative;
            background-image:
                linear-gradient(
                    90deg,
                    rgba(0,0,0,.08),
                    rgba(0,0,0,.04)
                ),
                url('/images/aura-spaces-interior.jpg');

            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }

        /* RIGHT LOGIN PANEL */

        .form-panel {
            background: var(--background);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 55px 10%;
            min-height: 100vh;
        }

        .form-container {
            width: 100%;
            max-width: 512px;
            animation: appear .7s ease both;
        }

        /* BRAND */

        .brand {
            text-align: center;
            margin-bottom: 20px;
        }

        .brand h1 {
            font-size: 32px;
            font-weight: 500;
            letter-spacing: -.8px;
            color: #f6f7f4;
        }

        .brand p {
            font-size: 14px;
            color: var(--sage);
            margin-top: 7px;
        }

        /* HEADING */

        .welcome {
            text-align: center;
            margin-bottom: 43px;
        }

        .welcome h2 {
            font-size: clamp(26px, 2.4vw, 37px);
            font-weight: 600;
            letter-spacing: -.9px;
            margin-bottom: 17px;
            color: #f4f4f1;
        }

        .welcome p {
            font-size: 14px;
            line-height: 1.9;
            color: #c1c3be;
        }

        /* FORM */

        .form-group {
            margin-bottom: 23px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 10px;
            color: #e5e7e2;
        }

        .input-wrapper {
            height: 55px;
            position: relative;
            display: flex;
            align-items: center;
            border: 1px solid var(--border);
            border-radius: 13px;
            transition: .25s ease;
            background: rgba(255,255,255,.015);
        }

        .input-wrapper:focus-within {
            border-color: var(--sage);
            box-shadow: 0 0 0 3px rgba(160,185,156,.08);
        }

        .input-icon {
            position: absolute;
            left: 19px;
            font-size: 20px;
            color: #e0e4de;
            pointer-events: none;
        }

        .input-wrapper input {
            width: 100%;
            height: 100%;
            border: none;
            outline: none;
            background: transparent;
            padding: 0 52px 0 57px;
            color: #fff;
            font-family: inherit;
            font-size: 14px;
        }

        .input-wrapper input::placeholder {
            color: #898e88;
        }

        .password-toggle {
            position: absolute;
            right: 17px;
            border: none;
            background: transparent;
            color: #c5c9c2;
            cursor: pointer;
            font-size: 19px;
            transition: .2s;
        }

        .password-toggle:hover {
            color: var(--sage);
        }

        /* OPTIONS */

        .form-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 27px 0 39px;
        }

        .remember {
            display: flex;
            align-items: center;
            gap: 11px;
            font-size: 14px;
            color: var(--sage);
            cursor: pointer;
        }

        .remember input {
            appearance: none;
            width: 20px;
            height: 20px;
            border-radius: 5px;
            border: 1px solid #778a73;
            background: transparent;
            cursor: pointer;
            display: grid;
            place-items: center;
        }

        .remember input:checked {
            background: var(--sage);
            border-color: var(--sage);
        }

        .remember input:checked::after {
            content: "✓";
            color: #182019;
            font-size: 14px;
            font-weight: 700;
        }

        /* BUTTON */

        .login-button {
            width: 100%;
            height: 65px;
            border: none;
            border-radius: 50px;
            background: var(--sage);
            color: #182019;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 9px 0 25px;
            font-family: inherit;
            font-size: 17px;
            font-weight: 600;
            cursor: pointer;
            transition: .3s ease;
        }

        .login-button:hover {
            background: var(--sage-hover);
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(160,185,156,.14);
        }

        .button-arrow {
            width: 47px;
            height: 47px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            background: #1a201b;
            color: white;
            font-size: 22px;
            transition: .3s;
        }

        .login-button:hover .button-arrow {
            transform: rotate(45deg);
        }

        /* FOOTER */

        .footer {
            text-align: center;
            margin-top: 35px;
        }

        .footer a {
            text-decoration: none;
            color: var(--sage);
            font-size: 13px;
            transition: .2s;
        }

        .footer a:hover {
            color: white;
        }

        .footer a i {
            margin-right: 7px;
        }

        .errors {
            color: #f0a29c;
            font-size: 13px;
            margin-bottom: 20px;
            line-height: 1.7;
        }

        @keyframes appear {
            from {
                opacity: 0;
                transform: translateY(15px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* TABLET */

        @media(max-width: 950px) {
            .login-layout {
                grid-template-columns: 45% 55%;
            }

            .form-panel {
                padding: 40px 8%;
            }

            .welcome h2 {
                font-size: 29px;
            }
        }

        /* MOBILE */

        @media(max-width: 650px) {
            .login-layout {
                display: block;
            }

            .image-panel {
                display: none;
            }

            .form-panel {
                min-height: 100vh;
                padding: 40px 25px;
            }

            .form-container {
                max-width: 450px;
            }

            .brand h1 {
                font-size: 29px;
            }

            .welcome {
                margin-bottom: 38px;
            }

            .welcome h2 {
                font-size: 28px;
            }

            .login-button {
                height: 60px;
            }
        }
    </style>
</head>

<body>

<div class="login-layout">

    <!-- PHOTOGRAPHIE À GAUCHE -->
    <section class="image-panel"></section>

    <!-- CONNEXION À DROITE -->
    <main class="form-panel">

        <div class="form-container">

            <header class="brand">
                <h1>La Madone et Fils</h1>
                
            </header>

           <div class="welcome">
                
                <p>
                    Saisissez vos identifiants pour accéder à votre compte.
                </p>
            </div>
            <form method="POST"
                  action="{{ route('login.attempt') }}"
                  autocomplete="on">

                @csrf

                @if ($errors->any())
                    <div class="errors">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <div class="form-group">

                    <label for="email">Email </label>

                    <div class="input-wrapper">
                        <i class="bi bi-envelope input-icon"></i>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="example@email.com"
                            value="{{ old('email') }}"
                            autocomplete="username"
                            autofocus
                            required
                        >
                    </div>

                </div>

                <div class="form-group">

                    <label for="password">Mot de passe</label>

                    <div class="input-wrapper">

                        <i class="bi bi-lock input-icon"></i>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Saisissez votre mot de passe"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            type="button"
                            class="password-toggle"
                            id="togglePassword"
                            aria-label="Afficher le mot de passe"
                            aria-pressed="false"
                        >
                            <i class="bi bi-eye-slash" id="eyeIcon"></i>
                        </button>

                    </div>

                </div>

                <div class="form-options">

                    <label class="remember">
                        <input
                            type="checkbox"
                            name="remember"
                            value="1"
                        >
                        Se souvenir de moi
                    </label>

                </div>

                <button type="submit" class="login-button">

                    <span>Se connecter</span>

                    <span class="button-arrow">
                        <i class="bi bi-arrow-up-right"></i>
                    </span>

                </button>

            </form>

            <div class="footer">
                <a href="{{ route('home') }}">
                    <i class="bi bi-arrow-left"></i>
                    Retour au site
                </a>
            </div>

        </div>

    </main>

</div>

<div id="flash"
     hidden
     data-success="{{ session('success') }}"
     data-error="{{ session('error') }}">
</div>

<script>
    const passwordInput = document.getElementById('password');
    const togglePassword = document.getElementById('togglePassword');
    const eyeIcon = document.getElementById('eyeIcon');

    togglePassword.addEventListener('click', function () {

        const visible = passwordInput.type === 'password';

        passwordInput.type = visible ? 'text' : 'password';

        eyeIcon.className = visible
            ? 'bi bi-eye'
            : 'bi bi-eye-slash';

        togglePassword.setAttribute(
            'aria-label',
            visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe'
        );

        togglePassword.setAttribute('aria-pressed', String(visible));

    });
</script>

</body>
</html>
