<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#174d3a">
    <title>Cassino — Cartas para toda a família</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="casino-page">
<div class="casino-shell">
    <header class="casino-header">
        <div class="casino-brand">
            <div class="avatar"><span>{{ mb_substr(auth()->user()->name, 0, 1) }}</span></div>
            <div>
                <strong>{{ auth()->user()->name }}</strong>
                <small id="player-score">{{ $game['scores'][0] ?? 0 }} pontos</small>
            </div>
        </div>

        <div class="casino-title">
            <h1>CASSINO</h1>
            <strong id="game-label">Jogo {{ $game['game_number'] ?? 1 }} · Ronda {{ $game['round'] }}</strong>
            <div class="score-line" id="score-line">
                <div><span>{{ $game['mode'] === 'local' ? 'Jogador 1' : 'Tu' }}</span><b>{{ $game['scores'][0] ?? 0 }}</b></div>
                <div><span>{{ $game['mode'] === 'computer' ? 'Rita' : 'Jogador 2' }}</span><b>{{ $game['scores'][1] ?? 0 }}</b></div>
            </div>
        </div>

        <nav class="casino-actions">
            <a href="{{ route('games.index') }}">Partidas</a>
            <form method="POST" action="{{ route('game.start') }}">
                @csrf
                <input type="hidden" name="mode" value="computer">
                <button type="submit">Computador</button>
            </form>
            <form method="POST" action="{{ route('game.start') }}">
                @csrf
                <input type="hidden" name="mode" value="local">
                <button type="submit">2 jogadores</button>
            </form>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">Terminar sessão</button>
            </form>
        </nav>
    </header>

    <div id="game-notice" class="casino-notice" @if(!session('message')) hidden @endif>{{ session('message') }}</div>

    @include('partials.game-board', ['game' => $game])
</div>
</body>
</html>
