<main class="casino-layout">
    <aside class="rules-panel">
        <h2>Como jogar</h2>
        <section>
            <h3>Jogar uma carta</h3>
            <p>Seleciona uma carta da<br>tua mão para jogar.</p>
        </section>
        <section>
            <h3>Capturar cartas</h3>
            <p>Captura as cartas da mesa cuja soma corresponda à carta jogada.</p>
        </section>
        <section>
            <h3>Construir</h3>
            <p>Cria sequências na tua zona de capturas.</p>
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
                    <button class="selected-label" type="button">Carta selecionada</button>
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
                {{ $game['ended'] ? (($game['match_ended'] ?? false) ? 'Partida terminada' : 'Jogo concluído') : ($game['turn'] === 0 ? '▶ É a tua vez' : '▶ Vez do adversário') }}
            </div>

            @if(!$game['ended'])
                <button class="game-button peg" type="submit" form="play-form" name="action" value="capture">⚙ CAPTURAR</button>
                <button class="game-button play" type="submit" form="play-form" name="action" value="build">＋ CONSTRUIR</button>
                <button class="game-button play" type="submit" form="play-form" name="action" value="play">▶ JOGAR</button>
            @elseif($game['match_ended'] ?? false)
                <form method="POST" action="{{ route('game.reset') }}">
                    @csrf
                    <button class="game-button play" type="submit">↻ NOVO JOGO</button>
                </form>
            @else
                <form method="POST" action="{{ route('game.nextGame') }}">
                    @csrf
                    <button class="game-button play" type="submit">▶ JOGO SEGUINTE</button>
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
