<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Masuk Pengelola · PawCare</title>

    <style>
        :root {
            --g: #285f4d;
            --g-dark: #1f3a30;
            --muted: #53655c;
            --line: #aebfb5;
            --red: #b3402a;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            font-family: system-ui, 'Segoe UI', sans-serif;
            color: var(--g-dark);
            background: #f7f8f5;
        }

        .box { width: 100%; max-width: 440px; }

        .brand {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-bottom: 22px;
            text-decoration: none;
            color: inherit;
        }

        .brand img { width: 44px; height: 44px; }
        .brand strong { display: block; font-size: 22px; line-height: 1.1; }
        .brand span { font-size: 12px; color: var(--muted); }

        .card {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: clamp(20px, 5vw, 32px);
            box-shadow: none;
        }

        .tag {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 14px;
            border-radius: 999px;
            background: #e4ebe7;
            color: var(--g);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
        }

        h1 { font-size: 26px; margin: 16px 0 6px; }
        .sub { color: var(--muted); margin: 0 0 24px; line-height: 1.5; }
        .field { margin-bottom: 18px; }

        label {
            display: block;
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 12px; min-height: 46px;
            border: 1px solid var(--line);
            border-radius: 8px;
            font: inherit;
            font-size: 16px;
            color: var(--g-dark);

        }

        input:focus {
            border-color: var(--g);
            box-shadow: 0 0 0 4px rgba(43, 115, 85, .14);
        }

        .check {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 4px 0 22px;
            font-size: 15px;
        }

        .check input { width: 18px; height: 18px; accent-color: var(--g); }

        button {
            width: 100%;
            padding: 12px; min-height: 44px;
            border: 0;
            border-radius: 8px;
            background: var(--g-dark);
            color: #fff;
            font: inherit;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
        }

        button:hover { background: var(--g); }

        .error {
            padding: 13px 16px;
            margin-bottom: 20px;
            border-radius: 14px;
            background: #f9e3de;
            color: var(--red);
            font-size: 14px;
            font-weight: 600;
        }

        .foot {
            margin-top: 20px;
            text-align: center;
            font-size: 14px;
            color: var(--muted);
        }

        .foot a { color: var(--g); font-weight: 700; text-decoration: none; }
        .foot a:hover { text-decoration: underline; }
        :focus-visible { outline: 3px solid #23694d; outline-offset: 3px; }
        @media(max-width:480px){body{padding:16px}.brand{margin-bottom:16px}.tag{letter-spacing:0;text-transform:none}}
    </style>
<link rel="stylesheet" href="{{ asset('css/v14.css') }}">    <link rel="stylesheet" href="{{ asset('css/v19-workflow-ui.css') }}">
</head>
<body class="v14-admin-login">
    <main class="box">
        <a class="brand" href="{{ route('home') }}">
            <svg width="44" height="44" viewBox="0 0 44 44" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <rect width="44" height="44" rx="14" fill="#2b7355"/>
    <g fill="white">
        <ellipse cx="14.5" cy="15.5" rx="3.1" ry="4.3" transform="rotate(-25 14.5 15.5)"/>
        <ellipse cx="21.5" cy="12.5" rx="3.1" ry="4.3"/>
        <ellipse cx="28.5" cy="15.5" rx="3.1" ry="4.3" transform="rotate(25 28.5 15.5)"/>
        <ellipse cx="33" cy="22" rx="2.8" ry="3.8" transform="rotate(45 33 22)"/>
        <path d="M22 20c-5.2 0-10 6.1-10 10.2 0 2.5 2 3.8 4.6 3.1 1.8-.5 3.3-1.3 5.4-1.3s3.6.8 5.4 1.3c2.6.7 4.6-.6 4.6-3.1C32 26.1 27.2 20 22 20Z"/>
    </g>
</svg>
            <div>
                <strong>PawCare</strong>
                <span>Pet Hotel &amp; Grooming</span>
            </div>
        </a>

        <section class="card">
            <span class="tag">Area pengelola</span>
            <h1>Masuk admin</h1>
            <p class="sub">
                Halaman ini khusus pengelola PawCare. Pelanggan masuk melalui halaman pelanggan.
            </p>

            @if ($errors->any())
                <div class="error" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('admin.masuk.proses') }}">
                @csrf

                <div class="field">
                    <label for="email">Email admin</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="username"
                    >
                </div>

                <div class="field">
                    <label for="password">Kata sandi</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        required
                        autocomplete="current-password"
                    >
                </div>

                <label class="check">
                    <input type="checkbox" name="remember" value="1">
                    Ingat saya di perangkat ini
                </label>

                <button type="submit">Masuk ke dashboard</button>
            </form>
        </section>

        <p class="foot">
            <a href="{{ route('login') }}">← Masuk sebagai pelanggan</a>
        </p>
    </main>
<script src="{{ asset('js/v14.js') }}" defer></script></body>
</html>
