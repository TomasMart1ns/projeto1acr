<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Criar conta — Cassino</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="auth-shell">
    <section class="auth-card">
        <p class="eyebrow">Jogo de cartas para toda a família</p>
        <h1>Cassino</h1>
        <h2>Criar conta</h2>

        <form method="POST" action="{{ route('register.submit') }}">
            @csrf
            <label for="name">Nome</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus>

            <label for="email">Endereço de e-mail</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required>

            <label for="password">Palavra-passe</label>
            <input id="password" type="password" name="password" minlength="6" required>

            <label for="password_confirmation">Confirmar palavra-passe</label>
            <input id="password_confirmation" type="password" name="password_confirmation" minlength="6" required>

            @if($errors->any())
                <div class="auth-errors">
                    @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif

            <button class="auth-submit" type="submit">Criar conta</button>
        </form>

        <p class="auth-switch">Já tens conta? <a href="{{ route('login') }}">Iniciar sessão</a></p>
    </section>
</div>
</body>
</html>
