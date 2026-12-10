<?php

namespace App\Http\Controllers;

use App\Models\Game;
use Illuminate\Http\Request;

class GameController extends Controller
{
    public function index(Request $request)
    {
        $game = $this->loadGame();
        return view('game', compact('game'));
    }

    public function start(Request $request)
    {
        $mode = $request->input('mode', 'computer');
        $game = $this->newGame($mode);
        $this->saveGame($game);
        return redirect()->route('game.index');
    }

    public function play(Request $request)
    {
        $game = $this->loadGame();
        if ($game['ended']) {
            return redirect()->route('game.index');
        }
        if ($game['mode'] === 'computer' && $game['turn'] !== 0) {
            return redirect()->route('game.index')->with('message', 'Aguarda pela tua vez.');
        }

        $handIndex = (int) $request->input('hand_card');
        $tableIds = array_map('intval', $request->input('table_cards', []));

        if ($request->input('action') === 'build') {
            $played = $this->makeBuild($game, 0, $handIndex, $tableIds);
        } else {
            $played = $this->makePlay($game, 0, $handIndex, $tableIds);
        }

        if ($played && $game['mode'] === 'computer' && !$game['ended']) {
            $this->computerPlay($game);
        }

        if ($played) {
            $this->afterPlay($game);
        }
        $this->saveGame($game);
        return $this->playResponse($request, $game);
    }

    public function localPlay(Request $request)
    {
        $game = $this->loadGame();
        if ($game['mode'] !== 'local' || $game['ended']) {
            return redirect()->route('game.index');
        }

        $handIndex = (int) $request->input('hand_card');
        $tableIds = array_map('intval', $request->input('table_cards', []));
        $played = $request->input('action') === 'build'
            ? $this->makeBuild($game, $game['turn'], $handIndex, $tableIds)
            : $this->makePlay($game, $game['turn'], $handIndex, $tableIds);

        if ($played) {
            $game['turn'] = $game['turn'] === 0 ? 1 : 0;
            $this->afterPlay($game);
        }
        $this->saveGame($game);
        return $this->playResponse($request, $game);
    }

    private function playResponse(Request $request, array $game)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'board' => view('partials.game-board', compact('game'))->render(),
                'scores' => $game['scores'],
                'gameNumber' => $game['game_number'] ?? 1,
                'round' => $game['round'],
                'message' => $game['message'],
            ]);
        }

        return redirect()->route('game.index')->with('message', $game['message']);
    }

    public function reset()
    {
        $game = $this->newGame('computer');
        $this->saveGame($game);
        return redirect()->route('game.index');
    }

    public function nextGame()
    {
        $game = $this->loadGame();
        if (!$game['ended'] || $game['match_ended']) {
            return redirect()->route('game.index');
        }

        $nextGame = $this->newGame(
            $game['mode'],
            $game['scores'],
            $game['game_number'] + 1,
            $game['tie_break']
        );
        $this->saveGame($nextGame);

        return redirect()->route('game.index');
    }

    private function loadGame(): array
    {
        $id = session('game_id');
        $query = Game::query();
        if (!auth()->user()->is_admin) {
            $query->where('user_id', auth()->id());
        }
        $row = $id ? $query->whereKey($id)->first() : null;
        if ($row) {
            $game = $row->state;
            $changed = false;
            if (!isset($game['builds']) || !is_array($game['builds'])) {
                $game['builds'] = [[], []];
                $changed = true;
            }
            if (!isset($game['sweeps']) || !is_array($game['sweeps'])) {
                $game['sweeps'] = [0, 0];
                $changed = true;
            }
            if (!array_key_exists('last_capture', $game)) {
                $game['last_capture'] = null;
                $changed = true;
            }
            foreach ([
                'game_number' => 1,
                'tie_break' => false,
                'match_ended' => (bool) ($game['ended'] ?? false),
                'last_scores' => $game['scores'] ?? [0, 0],
            ] as $key => $default) {
                if (!array_key_exists($key, $game)) {
                    $game[$key] = $default;
                    $changed = true;
                }
            }
            if ($changed) {
                $row->state = $game;
                $row->save();
            }
            return $game;
        }

        $game = $this->newGame('computer');
        $this->saveGame($game);
        return $game;
    }

    private function saveGame(array $game): void
    {
        $id = session('game_id');
        $query = Game::query();
        if (!auth()->user()->is_admin) {
            $query->where('user_id', auth()->id());
        }
        $row = $id ? $query->whereKey($id)->first() : null;
        if (!$row) {
            $row = new Game();
            $row->user_id = auth()->id();
        }
        $row->mode = $game['mode'];
        $row->state = $game;
        $row->save();
        session(['game_id' => $row->id]);
    }

    private function newGame(string $mode, array $scores = [0, 0], int $gameNumber = 1, bool $tieBreak = false): array
    {
        $deck = [];
        $suits = ['ouro', 'copas', 'espadas', 'paus'];
        foreach ($suits as $suit) {
            for ($rank = 1; $rank <= 13; $rank++) {
                $deck[] = ['id' => count($deck) + 1, 'rank' => $rank, 'suit' => $suit];
            }
        }
        shuffle($deck);

        $table = array_splice($deck, 0, 4);
        $hands = [array_splice($deck, 0, 4), array_splice($deck, 0, 4)];

        return [
            'mode' => $mode, 'deck' => $deck, 'table' => $table,
            'hands' => $hands, 'captured' => [[], []],
            'builds' => [[], []],
            'sweeps' => [0, 0],
            'scores' => $scores, 'last_scores' => [0, 0],
            'game_number' => $gameNumber, 'tie_break' => $tieBreak, 'match_ended' => false,
            'turn' => 0, 'round' => 1,
            'last_capture' => null,
            'history' => [['text' => 'Partida iniciada', 'kind' => 'info']],
            'ended' => false, 'message' => 'É a tua vez!',
        ];
    }

    private function makePlay(array &$game, int $player, int $handIndex, array $tableIds): bool
    {
        if (!isset($game['hands'][$player][$handIndex])) {
            $game['message'] = 'Escolhe uma carta da tua mão.';
            return false;
        }

        $card = $game['hands'][$player][$handIndex];
        $value = $this->cardValue($card);
        $selected = [];
        foreach ($game['table'] as $tableCard) {
            if (in_array((int) $tableCard['id'], $tableIds, true)) $selected[] = $tableCard;
        }

        $total = array_sum(array_map(fn($item) => $this->cardValue($item), $selected));
        $captured = false;
        $swept = false;
        if (count($selected) > 0 && $this->canCaptureSelection($selected, $value)) {
            foreach ($selected as $item) {
                if (isset($item['build']) && is_array($item['build'])) {
                    foreach ($item['build'] as $buildCard) {
                        $game['captured'][$player][] = $buildCard;
                    }
                } else {
                    $game['captured'][$player][] = $item;
                }
            }
            $game['captured'][$player][] = $card;
            $game['last_capture'] = $player;
            $game['table'] = array_values(array_filter($game['table'], fn($item) => !in_array((int) $item['id'], $tableIds, true)));
            $captured = true;
            if (count($game['table']) === 0) {
                $game['sweeps'][$player] = ($game['sweeps'][$player] ?? 0) + 1;
                $swept = true;
            }
        } elseif (count($selected) === 0) {
            $game['table'][] = $card;
        } else {
            $game['message'] = 'As cartas selecionadas não correspondem ao valor da carta jogada.';
            return false;
        }

        array_splice($game['hands'][$player], $handIndex, 1);
        $game['history'][] = [
            'text' => 'O jogador ' . ($player + 1) . ' jogou ' . $this->cardName($card) . ($swept ? ' e fez vassoura.' : ($captured ? ' e capturou cartas.' : ' para a mesa.')),
            'kind' => $captured ? 'capture' : 'play',
        ];
        $game['message'] = $swept ? 'Vassoura!' : ($captured ? 'Captura realizada!' : 'Carta colocada na mesa.');
        return true;
    }

    private function makeBuild(array &$game, int $player, int $handIndex, array $tableIds): bool
    {
        if (!isset($game['hands'][$player][$handIndex])) {
            $game['message'] = 'Escolhe uma carta da tua mão.';
            return false;
        }

        $card = $game['hands'][$player][$handIndex];
        $selected = [];
        foreach ($game['table'] as $tableCard) {
            if (in_array((int) $tableCard['id'], $tableIds, true)) $selected[] = $tableCard;
        }

        if (count($selected) === 0) {
            $game['message'] = 'Seleciona as cartas da mesa cuja soma corresponda à carta que tens na mão.';
            return false;
        }

        $buildValue = $this->cardValue($card) + array_sum(array_map(fn($item) => $this->cardValue($item), $selected));
        $buildCaptureValue = min($buildValue, 10);
        $canCaptureBuild = false;
        foreach ($game['hands'][$player] as $index => $handCard) {
            if ($index !== $handIndex && $this->cardValue($handCard) === $buildCaptureValue) {
                $canCaptureBuild = true;
                break;
            }
        }
        if (!$canCaptureBuild) {
            $game['message'] = 'Não podes construir ' . $buildValue . ': tens de ter na mão uma carta com esse valor.';
            return false;
        }

        $nextId = -1 - count($game['table']);
        foreach ($game['builds'][$player] as $build) {
            if (isset($build['id'])) $nextId = min($nextId, (int) $build['id'] - 1);
        }
        $buildCard = [
            'id' => $nextId,
            'rank' => $buildValue,
            'suit' => $selected[0]['suit'],
            'build' => array_merge($selected, [$card]),
        ];
        $game['builds'][$player][] = $buildCard;
        $game['table'] = array_values(array_filter($game['table'], fn($item) => !in_array((int) $item['id'], $tableIds, true)));
        $game['table'][] = $buildCard;
        array_splice($game['hands'][$player], $handIndex, 1);
        $game['history'][] = ['text' => 'O jogador ' . ($player + 1) . ' construiu ' . $buildValue . '.', 'kind' => 'capture'];
        $game['message'] = 'Construção criada: ' . $buildValue . '.';
        return true;
    }

    private function computerPlay(array &$game): void
    {
        if (count($game['hands'][1]) === 0) {
            return;
        }

        $hand = $game['hands'][1];
        foreach ($hand as $handIndex => $card) {
            $target = $this->cardValue($card);
            $combination = $this->findCombination($game['table'], $target);
            $this->makePlay($game, 1, $handIndex, array_map(fn($item) => $item['id'], $combination));
            return;
        }
    }

    private function findCombination(array $table, int $target): array
    {
        $count = count($table);
        for ($mask = 1; $mask < (1 << $count); $mask++) {
            $group = [];
            $sum = 0;
            for ($i = 0; $i < $count; $i++) {
                if ($mask & (1 << $i)) {
                    $group[] = $table[$i];
                    $sum += $this->cardValue($table[$i]);
                }
            }
            if ($sum === $target) return $group;
        }
        return [];
    }

    private function afterPlay(array &$game): void
    {
        if (count($game['hands'][0]) === 0 && count($game['hands'][1]) === 0) {
            if (count($game['deck']) >= 8) {
                $game['hands'] = [array_splice($game['deck'], 0, 4), array_splice($game['deck'], 0, 4)];
                $game['round']++;
                $game['history'][] = ['text' => 'Novas cartas distribuídas.', 'kind' => 'info'];
            } elseif (!$game['ended']) {
                $this->finishGame($game);
            }
        }
    }

    private function finishGame(array &$game): void
    {
        $lastCapture = $game['last_capture'] ?? 0;
        foreach ($game['table'] as $tableCard) {
            if (isset($tableCard['build']) && is_array($tableCard['build'])) {
                foreach ($tableCard['build'] as $buildCard) {
                    $game['captured'][$lastCapture][] = $buildCard;
                }
            } else {
                $game['captured'][$lastCapture][] = $tableCard;
            }
        }
        $game['table'] = [];

        $game['ended'] = true;
        $roundScores = [0, 0];
        foreach ([0, 1] as $player) {
            $cards = $game['captured'][$player];
            $points = 0;
            $points += count(array_filter($cards, fn($card) => $card['rank'] === 1));
            $points += count(array_filter($cards, fn($card) => $card['suit'] === 'espadas' && $card['rank'] === 2));
            $points += 2 * count(array_filter($cards, fn($card) => $card['suit'] === 'ouro' && $card['rank'] === 10));
            $points += $game['sweeps'][$player] ?? 0;
            $roundScores[$player] = $points;
        }

        $counts = [count($game['captured'][0]), count($game['captured'][1])];
        $winner = $counts[0] === $counts[1] ? null : ($counts[0] > $counts[1] ? 0 : 1);
        if ($winner !== null) $roundScores[$winner] += 3;

        $blackCounts = array_map(
            fn($cards) => count(array_filter($cards, fn($card) => in_array($card['suit'], ['espadas', 'paus'], true))),
            $game['captured']
        );
        if ($blackCounts[0] !== $blackCounts[1]) {
            $blackWinner = $blackCounts[0] > $blackCounts[1] ? 0 : 1;
            $roundScores[$blackWinner]++;
        }

        $game['last_scores'] = $roundScores;
        foreach ([0, 1] as $player) {
            $game['scores'][$player] += $roundScores[$player];
        }

        $game['match_ended'] = false;
        if ($game['tie_break']) {
            if ($roundScores[0] !== $roundScores[1]) {
                $matchWinner = $roundScores[0] > $roundScores[1] ? 0 : 1;
                $game['match_ended'] = true;
                $game['message'] = 'O jogador ' . ($matchWinner + 1) . ' venceu o desempate com mais pontos neste jogo.';
            } else {
                $game['message'] = 'O desempate terminou empatado. Joga mais uma vez para decidir o vencedor.';
            }
        } elseif (max($game['scores']) >= 21) {
            if ($game['scores'][0] === $game['scores'][1]) {
                $game['tie_break'] = true;
                $game['message'] = 'Empate com ' . $game['scores'][0] . ' pontos. Joga mais uma vez para desempatar.';
            } else {
                $matchWinner = $game['scores'][0] > $game['scores'][1] ? 0 : 1;
                $game['match_ended'] = true;
                $game['message'] = 'O jogador ' . ($matchWinner + 1) . ' venceu ao atingir, pelo menos, 21 pontos.';
            }
        } else {
            $game['message'] = 'Jogo ' . $game['game_number'] . ' concluído. A partida continua até alguém atingir 21 pontos.';
        }

        $game['history'][] = ['text' => 'Fim da partida.', 'kind' => 'info'];
    }

    private function cardValue(array $card): int
    {
        return min((int) $card['rank'], 10);
    }

    private function cardName(array $card): string
    {
        $names = [1 => 'Ás', 11 => 'Valete', 12 => 'Dama', 13 => 'Rei'];
        $rank = $names[$card['rank']] ?? (string) $card['rank'];
        $suits = ['ouro' => 'Ouros', 'copas' => 'Copas', 'espadas' => 'Espadas', 'paus' => 'Paus'];
        return $rank . ' de ' . $suits[$card['suit']];
    }

    private function canCaptureSelection(array $selected, int $target): bool
    {
        $remaining = array_map(fn($card) => $this->cardValue($card), $selected);

        $cover = function (array $values, int $index) use (&$cover, $target) {
            if ($index === count($values)) {
                return true;
            }

            $value = $values[$index];
            if ($value === $target) {
                unset($values[$index]);
                $values = array_values($values);
                return $cover($values, 0);
            }

            $count = count($values);
            for ($mask = 1; $mask < (1 << $count); $mask++) {
                $group = [];
                $rest = [];
                $sum = 0;
                for ($i = 0; $i < $count; $i++) {
                    if ($mask & (1 << $i)) {
                        $group[] = $i;
                        $sum += $values[$i];
                    } else {
                        $rest[] = $values[$i];
                    }
                }
                if ($sum === $target && $cover($rest, 0)) {
                    return true;
                }
            }
            return false;
        };

        return $cover($remaining, 0);
    }
}
