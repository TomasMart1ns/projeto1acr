<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Partidas — Cassino</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="crud-shell">
    <header class="crud-header">
        <div>
            <p class="eyebrow">Gerenciamento</p>
            <h1>Partidas</h1>
        </div>
        <div class="crud-actions">
            <a class="crud-btn secondary" href="{{ route('game.index') }}">Voltar ao jogo</a>
            <a class="crud-btn primary" href="{{ route('games.create') }}">Nova partida</a>
        </div>
    </header>

    @if(session('message'))
        <div class="crud-notice">{{ session('message') }}</div>
    @endif

    <section class="crud-card">
        <div class="crud-table-wrap">
            <table class="crud-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        @if(auth()->user()->is_admin)<th>Proprietário</th>@endif
                        <th>Modo</th>
                        <th>Rodada</th>
                        <th>Estado</th>
                        <th>Criada em</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($games as $game)
                        <tr>
                            <td>#{{ $game->id }}</td>
                            @if(auth()->user()->is_admin)<td>{{ $game->user?->name ?? 'Conta removida' }}</td>@endif
                            <td><span class="mode-badge">{{ $game->mode === 'computer' ? 'Computador' : 'Modo local' }}</span></td>
                            <td>{{ $game->state['round'] ?? 1 }}</td>
                            <td>{{ ($game->state['ended'] ?? false) ? 'Encerrada' : 'Em andamento' }}</td>
                            <td>{{ $game->created_at->format('d/m/Y H:i') }}</td>
                            <td>
                                <div class="row-actions">
                                    <a class="row-btn open" href="{{ route('games.show', $game) }}">Abrir</a>
                                    <a class="row-btn" href="{{ route('games.edit', $game) }}">Editar</a>
                                    <form method="POST" action="{{ route('games.destroy', $game) }}" onsubmit="return confirm('Excluir esta partida?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="row-btn delete" type="submit">Excluir</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ auth()->user()->is_admin ? 7 : 6 }}" class="empty-row">Nenhuma partida cadastrada.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $games->links() }}</div>
    </section>
</div>
</body>
</html>
