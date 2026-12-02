<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#174d3a">
    <title>Cassino — Cartas de Família</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="casino-page">
<div class="casino-shell">
    <header class="casino-header">
        <div class="casino-brand">
            <div class="avatar"><span>{{ mb_substr(auth()->user()->name, 0, 1) }}</span></div>
            <div>
                <strong>{{ auth()->user()->name }}</strong>
                <small>{{ $game['scores'][0] ?? 0 }} pontos</small>
            </div>
        </div>

        <div class="casino-title">
            <h1>CASSINO</h1>
            <strong>Ronda {{ $game['round'] }}</strong>
            <div class="score-line">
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
                <button type="submit">Sair</button>
            </form>
        </nav>
    </header>

    @if(session('message'))
        <div class="casino-notice">{{ session('message') }}</div>
    @endif

    <main class="casino-layout">
        <aside class="rules-panel">
            <h2>Como jogar</h2>
            <section>
                <h3>Jogar carta</h3>
                <p>Selecione uma carta da<br>sua mão para jogar.</p>
            </section>
            <section>
                <h3>Pegar cartas</h3>
                <p>Capture cartas da mesa cuja soma combine com a carta jogada.</p>
            </section>
            <section>
                <h3>Construir</h3>
                <p>Crie sequências na tua área de capturas.</p>
            </section>
        </aside>

        <section class="casino-table {{ $game['turn'] === 1 && $game['mode'] === 'computer' ? 'opponent-turn' : '' }}">
            <form id="play-form" method="POST" action="{{ $game['mode'] === 'local' ? route('game.localPlay') : route('game.play') }}">
                @csrf
                <div class="table-cards" aria-label="Cartas da mesa">
                    @forelse($game['table'] as $card)
                        <label class="casino-card-wrap">
                            <input type="checkbox" name="table_cards[]" value="{{ $card['id'] }}">
                            @include('partials.card', ['card' => $card])
                        </label>
                    @empty
                        <p class="casino-empty">A mesa está vazia.</p>
                    @endforelse
                </div>

                <div class="casino-hand">
                    <h2>A tua mão</h2>
                    <div class="hand-cards">
                        @foreach($game['hands'][$game['turn']] as $index => $card)
                            <label class="casino-card-wrap hand-card">
                                <input type="radio" name="hand_card" value="{{ $index }}" required>
                                @include('partials.card', ['card' => $card])
                            </label>
                        @endforeach
                    </div>
                    @if(!$game['ended'])
                        <button class="selected-label" type="button">Selecionada</button>
                    @endif
                </div>
            </form>

            @if($game['ended'])
                <div class="casino-winner">{{ $game['message'] }}</div>
            @endif
        </section>

        <aside class="casino-side">
            <div class="turn-panel">
                <div class="turn-banner {{ $game['ended'] ? 'finished' : '' }}">
                    {{ $game['ended'] ? 'Fim da partida' : ($game['turn'] === 0 ? '▶ É a tua vez' : '▶ Vez do adversário') }}
                </div>

                @if(!$game['ended'])
                    <button class="game-button peg" type="submit" form="play-form" name="action" value="capture">⚙ PEGAR</button>
                    <button class="game-button play" type="submit" form="play-form" name="action" value="build">＋ CONSTRUIR</button>
                    <button class="game-button play" type="submit" form="play-form" name="action" value="play">▶ JOGAR</button>
                @else
                    <form method="POST" action="{{ route('game.reset') }}">
                        @csrf
                        <button class="game-button play" type="submit">↻ NOVA PARTIDA</button>
                    </form>
                @endif

                <div class="last-play">
                    <span>Última jogada:</span>
                    <p>{{ $game['history'][count($game['history']) - 1]['text'] ?? 'Sem jogadas' }}</p>
                </div>
            </div>

            <div class="captures-panel">
                <h3>As tuas capturas</h3>
                <div class="captures-row">
                    <div class="captured-icons">
                        @foreach(array_slice($game['captured'][$game['turn'] === 1 ? 1 : 0], -8) as $card)
                            @php $symbol = ['ouro'=>'♦','copas'=>'♥','espadas'=>'♠','paus'=>'♣'][$card['suit']]; @endphp
                            <span class="{{ in_array($card['suit'], ['ouro','copas']) ? 'red' : 'black' }}">{{ $symbol }}</span>
                        @endforeach
                    </div>
                    <strong>{{ count($game['captured'][0]) }}<small>capturas</small></strong>
                </div>
            </div>
        </aside>
    </main>
</div>
</body>
</html>
