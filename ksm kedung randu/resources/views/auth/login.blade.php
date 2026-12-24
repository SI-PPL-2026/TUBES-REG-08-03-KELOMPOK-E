<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - KSM Kedung Randu</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="auth-page">
    <main class="auth-card">
        <div class="auth-brand">
            <strong>KSM Kedung Randu</strong>
            <p>Desa Kedungrandu, Kabupaten Banyumas</p>
        </div>
        <h1>Masuk ke sistem</h1>
        <p class="auth-subtitle">Gunakan akun administrator Anda.</p>

        @if ($errors->any())
            <div class="alert alert-error" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="auth-form">
            @csrf
            <div class="form-field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
            </div>
            <div class="form-field">
                <label for="password">Kata sandi</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
            </div>
            <label class="auth-check">
                <input name="remember" type="checkbox" value="1"> Ingat saya di perangkat ini
            </label>
            <button class="button button-primary auth-submit" type="submit">Masuk</button>
        </form>
    </main>
</body>
</html>
