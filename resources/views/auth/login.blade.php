<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sessão — Cassino</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="auth-shell">
    <section class="auth-card">
        <p class="eyebrow">Jogo de cartas para toda a família</p>
        <h1>Cassino</h1>
        <h2>Iniciar sessão na tua conta</h2>

        <form method="POST" action="{{ route('login.submit') }}">
            @csrf
            <label for="email">Endereço de e-mail</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>

            <label for="password">Palavra-passe</label>
            <input id="password" type="password" name="password" required>

            <label class="remember"><input type="checkbox" name="remember" value="1"> Manter sessão iniciada</label>

            @if($errors->any())
                <div class="auth-errors">
                    @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif

            <button class="auth-submit" type="submit">Iniciar sessão</button>
        </form>

        <p class="auth-switch">Ainda não tens conta? <a href="{{ route('register') }}">Criar conta</a></p>
    </section>
</div>
</body>
</html>
