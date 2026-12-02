<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Entrar — Cassino</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="auth-shell">
    <section class="auth-card">
        <p class="eyebrow">Jogo de cartas da família</p>
        <h1>Cassino</h1>
        <h2>Entrar na sua conta</h2>

        <form method="POST" action="{{ route('login.submit') }}">
            @csrf
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>

            <label for="password">Palavra-passe</label>
            <input id="password" type="password" name="password" required>

            <label class="remember"><input type="checkbox" name="remember" value="1"> Lembrar-me</label>

            @if($errors->any())
                <div class="auth-errors">
                    @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif

            <button class="auth-submit" type="submit">Entrar</button>
        </form>

        <p class="auth-switch">Ainda não tem conta? <a href="{{ route('register') }}">Criar conta</a></p>
    </section>
</div>
</body>
</html>
