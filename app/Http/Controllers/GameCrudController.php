<?php

namespace App\Http\Controllers;

use App\Models\Game;
use Illuminate\Http\Request;

class GameCrudController extends Controller
{
    public function index()
    {
        $games = auth()->user()->is_admin
            ? Game::with('user')->latest()->paginate(12)
            : auth()->user()->games()->latest()->paginate(12);
        return view('games.index', compact('games'));
    }

    public function create()
    {
        return view('games.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'mode' => 'required|in:computer,local',
        ]);

        $state = $this->buildInitialState($data['mode']);
        $game = Game::create([
            'user_id' => auth()->id(),
            'mode' => $data['mode'],
            'state' => $state,
        ]);

        session(['game_id' => $game->id]);
        return redirect()->route('game.index')->with('message', 'Nova partida criada.');
    }

    public function show(Game $game)
    {
        $this->authorizeGameAccess($game);
        session(['game_id' => $game->id]);
        return redirect()->route('game.index');
    }

    public function edit(Game $game)
    {
        $this->authorizeGameAccess($game);
        return view('games.edit', compact('game'));
    }

    public function update(Request $request, Game $game)
    {
        $this->authorizeGameAccess($game);

        $data = $request->validate([
            'mode' => 'required|in:computer,local',
        ]);

        $state = $game->state;
        $state['mode'] = $data['mode'];

        $game->update([
            'mode' => $data['mode'],
            'state' => $state,
        ]);

        return redirect()->route('games.index')->with('message', 'Partida atualizada.');
    }

    public function destroy(Game $game)
    {
        $this->authorizeGameAccess($game);

        $game->delete();

        if ((string) session('game_id') === (string) $game->getKey()) {
            session()->forget('game_id');
        }

        return redirect()->route('games.index')->with('message', 'Partida eliminada.');
    }

    private function authorizeGameAccess(Game $game): void
    {
        abort_unless(auth()->user()->is_admin || $game->user_id === auth()->id(), 403);
    }

    private function buildInitialState(string $mode): array
    {
        $deck = [];
        foreach (['ouro', 'copas', 'espadas', 'paus'] as $suit) {
            for ($rank = 1; $rank <= 13; $rank++) {
                $deck[] = ['id' => count($deck) + 1, 'rank' => $rank, 'suit' => $suit];
            }
        }
        shuffle($deck);

        $table = array_splice($deck, 0, 4);
        $hands = [array_splice($deck, 0, 4), array_splice($deck, 0, 4)];

        return [
            'mode' => $mode,
            'deck' => $deck,
            'table' => $table,
            'hands' => $hands,
            'captured' => [[], []],
            'sweeps' => [0, 0],
            'scores' => [0, 0],
            'last_scores' => [0, 0],
            'game_number' => 1,
            'tie_break' => false,
            'match_ended' => false,
            'turn' => 0,
            'round' => 1,
            'history' => [['text' => 'Partida criada através da gestão de partidas', 'kind' => 'info']],
            'ended' => false,
            'message' => 'É a tua vez!',
        ];
    }
}
