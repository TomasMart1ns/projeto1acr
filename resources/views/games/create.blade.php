<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nova partida — Cassino</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="crud-shell">
    <header class="crud-header">
        <div><p class="eyebrow">Gestão</p><h1>Nova partida</h1></div>
        <a class="crud-btn secondary" href="{{ route('games.index') }}">Cancelar</a>
    </header>

    <section class="crud-card form-card">
        <form method="POST" action="{{ route('games.store') }}">
            @csrf
            <label for="mode">Modo da partida</label>
            <select id="mode" name="mode" required>
                <option value="computer">Contra computador</option>
                <option value="local">Dois jogadores no mesmo dispositivo</option>
            </select>
            @error('mode')<p class="field-error">{{ $message }}</p>@enderror
            <button class="crud-btn primary form-submit" type="submit">Criar partida</button>
        </form>
    </section>
</div>
</body>
</html>
