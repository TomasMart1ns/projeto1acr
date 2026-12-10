<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_open_game_and_create_saved_game(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/')
            ->assertOk();

        $this->assertDatabaseHas('games', ['user_id' => $user->id]);
    }

    public function test_user_can_start_computer_game(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/partida/iniciar', ['mode' => 'computer'])
            ->assertRedirect('/');

        $game = Game::where('user_id', $user->id)->latest('id')->first();

        $this->assertNotNull($game);
        $this->assertSame('computer', $game->mode);
        $this->assertCount(52, array_merge(
            $game->state['deck'],
            $game->state['table'],
            $game->state['hands'][0],
            $game->state['hands'][1],
            $game->state['captured'][0],
            $game->state['captured'][1]
        ));
    }

    public function test_computer_plays_only_one_card_per_user_turn(): void
    {
        $user = User::factory()->create();
        $game = Game::create([
            'user_id' => $user->id,
            'mode' => 'computer',
            'state' => [
                'mode' => 'computer',
                'deck' => [],
                'table' => [],
                'hands' => [
                    [
                        ['id' => 1, 'rank' => 5, 'suit' => 'copas'],
                        ['id' => 2, 'rank' => 3, 'suit' => 'ouro'],
                    ],
                    [
                        ['id' => 3, 'rank' => 9, 'suit' => 'espadas'],
                        ['id' => 4, 'rank' => 4, 'suit' => 'paus'],
                    ],
                ],
                'captured' => [[], []],
                'sweeps' => [0, 0],
                'scores' => [0, 0],
                'turn' => 0,
                'round' => 1,
                'history' => [],
                'ended' => false,
                'message' => '',
            ],
        ]);

        $this->actingAs($user)
            ->withSession(['game_id' => $game->id])
            ->post('/partida/jogar', ['hand_card' => 0, 'table_cards' => []])
            ->assertRedirect('/');

        $state = $game->fresh()->state;
        $this->assertCount(1, $state['hands'][0]);
        $this->assertCount(1, $state['hands'][1]);
    }

    public function test_game_action_returns_updated_board_as_json_for_ajax(): void
    {
        $user = User::factory()->create();
        $game = Game::create([
            'user_id' => $user->id,
            'mode' => 'local',
            'state' => [
                'mode' => 'local',
                'deck' => [],
                'table' => [],
                'hands' => [[['id' => 1, 'rank' => 5, 'suit' => 'copas']], []],
                'captured' => [[], []],
                'sweeps' => [0, 0],
                'scores' => [0, 0],
                'game_number' => 1,
                'round' => 1,
                'turn' => 0,
                'history' => [],
                'ended' => false,
                'match_ended' => false,
                'message' => '',
            ],
        ]);

        $response = $this->actingAs($user)
            ->withSession(['game_id' => $game->id])
            ->postJson('/partida/local', ['hand_card' => 0, 'table_cards' => []]);

        $response->assertOk()
            ->assertJsonPath('scores', [0, 0])
            ->assertJsonPath('gameNumber', 1)
            ->assertJsonPath('round', 1);
        $this->assertStringContainsString('casino-layout', $response->json('board'));
        $this->assertDatabaseHas('games', ['id' => $game->id]);
    }

    public function test_base_final_score_reaches_eleven_points_without_sweeps(): void
    {
        $user = User::factory()->create();
        $game = Game::create([
            'user_id' => $user->id,
            'mode' => 'local',
            'state' => [
                'mode' => 'local',
                'deck' => [],
                'table' => [],
                'hands' => [[['id' => 1, 'rank' => 7, 'suit' => 'copas']], []],
                'captured' => [
                    [
                        ['id' => 2, 'rank' => 1, 'suit' => 'ouro'],
                        ['id' => 3, 'rank' => 1, 'suit' => 'copas'],
                        ['id' => 4, 'rank' => 1, 'suit' => 'espadas'],
                        ['id' => 5, 'rank' => 1, 'suit' => 'paus'],
                        ['id' => 6, 'rank' => 2, 'suit' => 'espadas'],
                        ['id' => 7, 'rank' => 10, 'suit' => 'ouro'],
                    ],
                    [
                        ['id' => 8, 'rank' => 3, 'suit' => 'copas'],
                        ['id' => 9, 'rank' => 4, 'suit' => 'espadas'],
                    ],
                ],
                'scores' => [0, 0],
                'turn' => 0,
                'round' => 1,
                'history' => [],
                'ended' => false,
                'message' => '',
            ],
        ]);

        $this->actingAs($user)
            ->withSession(['game_id' => $game->id])
            ->post('/partida/local', ['hand_card' => 0, 'table_cards' => []])
            ->assertRedirect('/');

        $this->assertSame([11, 0], $game->fresh()->state['scores']);
        $this->assertFalse($game->fresh()->state['match_ended']);
    }

    public function test_match_ends_when_player_reaches_twenty_one_accumulated_points(): void
    {
        $user = User::factory()->create();
        $game = Game::create([
            'user_id' => $user->id,
            'mode' => 'local',
            'state' => [
                'mode' => 'local',
                'deck' => [],
                'table' => [],
                'hands' => [[['id' => 1, 'rank' => 7, 'suit' => 'copas']], []],
                'captured' => [[['id' => 2, 'rank' => 1, 'suit' => 'copas']], []],
                'sweeps' => [0, 0],
                'scores' => [20, 10],
                'last_scores' => [0, 0],
                'game_number' => 3,
                'tie_break' => false,
                'match_ended' => false,
                'turn' => 0,
                'round' => 1,
                'history' => [],
                'ended' => false,
                'message' => '',
            ],
        ]);

        $this->actingAs($user)
            ->withSession(['game_id' => $game->id])
            ->post('/partida/local', ['hand_card' => 0, 'table_cards' => []])
            ->assertRedirect('/');

        $state = $game->fresh()->state;
        $this->assertSame([24, 10], $state['scores']);
        $this->assertTrue($state['match_ended']);
        $this->assertStringContainsString('pelo menos, 21 pontos', $state['message']);
    }

    public function test_tie_at_twenty_one_requires_extra_game_decided_by_game_points(): void
    {
        $user = User::factory()->create();
        $game = Game::create([
            'user_id' => $user->id,
            'mode' => 'local',
            'state' => [
                'mode' => 'local',
                'deck' => [],
                'table' => [],
                'hands' => [[['id' => 1, 'rank' => 7, 'suit' => 'copas']], []],
                'captured' => [[], []],
                'sweeps' => [0, 0],
                'scores' => [21, 21],
                'last_scores' => [0, 0],
                'game_number' => 2,
                'tie_break' => false,
                'match_ended' => false,
                'turn' => 0,
                'round' => 1,
                'history' => [],
                'ended' => false,
                'message' => '',
            ],
        ]);

        $this->actingAs($user)
            ->withSession(['game_id' => $game->id])
            ->post('/partida/local', ['hand_card' => 0, 'table_cards' => []])
            ->assertRedirect('/');

        $state = $game->fresh()->state;
        $this->assertSame([21, 21], $state['scores']);
        $this->assertTrue($state['tie_break']);
        $this->assertFalse($state['match_ended']);

        $this->post('/partida/proximo-jogo')->assertRedirect('/');
        $state = $game->fresh()->state;
        $this->assertSame([21, 21], $state['scores']);
        $this->assertSame(3, $state['game_number']);
        $this->assertTrue($state['tie_break']);

        $state['deck'] = [];
        $state['table'] = [];
        $state['hands'] = [[['id' => 53, 'rank' => 7, 'suit' => 'copas']], []];
        $state['captured'] = [[['id' => 54, 'rank' => 1, 'suit' => 'espadas']], []];
        $state['sweeps'] = [0, 0];
        $state['turn'] = 0;
        $state['round'] = 1;
        $state['ended'] = false;
        $state['match_ended'] = false;
        $game->update(['state' => $state]);

        $this->post('/partida/local', ['hand_card' => 0, 'table_cards' => []])
            ->assertRedirect('/');

        $state = $game->fresh()->state;
        $this->assertSame([26, 21], $state['scores']);
        $this->assertTrue($state['match_ended']);
        $this->assertStringContainsString('venceu o desempate', $state['message']);
    }

    public function test_clearing_the_table_adds_one_sweep_point(): void
    {
        $user = User::factory()->create();
        $game = Game::create([
            'user_id' => $user->id,
            'mode' => 'local',
            'state' => [
                'mode' => 'local',
                'deck' => [],
                'table' => [['id' => 2, 'rank' => 7, 'suit' => 'copas']],
                'hands' => [[['id' => 1, 'rank' => 7, 'suit' => 'copas']], []],
                'captured' => [[], []],
                'sweeps' => [0, 0],
                'scores' => [0, 0],
                'turn' => 0,
                'round' => 1,
                'history' => [],
                'ended' => false,
                'message' => '',
            ],
        ]);

        $this->actingAs($user)
            ->withSession(['game_id' => $game->id])
            ->post('/partida/local', ['hand_card' => 0, 'table_cards' => [2]])
            ->assertRedirect('/');

        $state = $game->fresh()->state;
        $this->assertSame([1, 0], $state['sweeps']);
        $this->assertSame([4, 0], $state['scores']);
        $this->assertStringContainsString('fez vassoura', $state['history'][0]['text']);
    }

    public function test_user_cannot_view_another_users_game(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $game = Game::create([
            'user_id' => $owner->id,
            'mode' => 'computer',
            'state' => ['mode' => 'computer'],
        ]);

        $this->actingAs($other)
            ->get('/partidas/' . $game->id)
            ->assertForbidden();

        $this->actingAs($other)
            ->get('/partidas/' . $game->id . '/edit')
            ->assertForbidden();

        $this->actingAs($other)
            ->delete('/partidas/' . $game->id)
            ->assertForbidden();

        $this->assertDatabaseHas('games', ['id' => $game->id]);
    }

    public function test_user_can_create_edit_and_delete_own_game(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/partidas', ['mode' => 'local'])
            ->assertRedirect('/');

        $game = Game::where('user_id', $user->id)->first();
        $this->assertNotNull($game);
        $this->assertSame('local', $game->mode);

        $this->actingAs($user)
            ->put('/partidas/' . $game->id, ['mode' => 'computer'])
            ->assertRedirect('/partidas');

        $this->assertSame('computer', $game->fresh()->mode);

        $this->actingAs($user)
            ->delete('/partidas/' . $game->id)
            ->assertRedirect('/partidas');

        $this->assertDatabaseMissing('games', ['id' => $game->id]);
    }

    public function test_deleting_active_game_clears_session_even_when_id_is_a_string(): void
    {
        $user = User::factory()->create();
        $game = Game::create([
            'user_id' => $user->id,
            'mode' => 'computer',
            'state' => ['mode' => 'computer'],
        ]);

        $this->actingAs($user)
            ->withSession(['game_id' => (string) $game->id])
            ->delete('/partidas/' . $game->id)
            ->assertRedirect('/partidas')
            ->assertSessionMissing('game_id');

        $this->assertDatabaseMissing('games', ['id' => $game->id]);
    }

    public function test_history_lists_only_authenticated_users_games(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        Game::create([
            'user_id' => $user->id,
            'mode' => 'computer',
            'state' => ['mode' => 'computer'],
        ]);
        Game::create([
            'user_id' => $other->id,
            'mode' => 'local',
            'state' => ['mode' => 'local'],
        ]);

        $response = $this->actingAs($user)->get('/partidas');

        $response->assertOk();
        $response->assertSee('Computador');
        $response->assertDontSee('Modo local');
    }

    public function test_admin_can_list_open_and_manage_other_users_games(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $client = User::factory()->create(['name' => 'Cliente da Partida']);

        $this->actingAs($client)
            ->post('/partida/iniciar', ['mode' => 'computer'])
            ->assertRedirect('/');

        $game = Game::where('user_id', $client->id)->firstOrFail();

        $this->actingAs($admin)
            ->get('/partidas')
            ->assertOk()
            ->assertSee('Cliente da Partida');

        $this->actingAs($admin)
            ->get('/partidas/' . $game->id . '/edit')
            ->assertOk();

        $this->actingAs($admin)
            ->put('/partidas/' . $game->id, ['mode' => 'local'])
            ->assertRedirect('/partidas');

        $this->assertSame('local', $game->fresh()->mode);

        $this->actingAs($admin)
            ->withSession(['game_id' => $game->id])
            ->get('/')
            ->assertOk();

        $this->actingAs($admin)
            ->withSession(['game_id' => $game->id])
            ->post('/partida/reiniciar')
            ->assertRedirect('/');

        $this->assertSame(1, Game::where('user_id', $client->id)->count());
        $this->assertSame($client->id, $game->fresh()->user_id);

        $this->actingAs($admin)
            ->delete('/partidas/' . $game->id)
            ->assertRedirect('/partidas');

        $this->assertDatabaseMissing('games', ['id' => $game->id]);
    }

    public function test_computer_plays_only_one_card_per_turn(): void
    {
        $user = User::factory()->create();
        $game = Game::create([
            'user_id' => $user->id,
            'mode' => 'computer',
            'state' => [
                'mode' => 'computer',
                'deck' => [],
                'table' => [['id' => 5, 'rank' => 3, 'suit' => 'copas']],
                'hands' => [
                    [['id' => 1, 'rank' => 9, 'suit' => 'copas']],
                    [
                        ['id' => 2, 'rank' => 3, 'suit' => 'ouro'],
                        ['id' => 3, 'rank' => 4, 'suit' => 'espadas'],
                        ['id' => 4, 'rank' => 5, 'suit' => 'paus'],
                    ],
                ],
                'captured' => [[], []],
                'builds' => [[], []],
                'sweeps' => [0, 0],
                'scores' => [0, 0],
                'turn' => 0,
                'round' => 1,
                'history' => [],
                'ended' => false,
                'message' => 'É a tua vez!',
            ],
        ]);

        $this->actingAs($user)
            ->withSession(['game_id' => $game->id])
            ->post('/partida/jogar', ['hand_card' => 0, 'table_cards' => []])
            ->assertRedirect('/');

        $state = $game->fresh()->state;
        $this->assertCount(2, $state['hands'][1]);
        $this->assertCount(2, $state['captured'][1]);
        $this->assertCount(0, $state['captured'][0]);
    }

    public function test_build_requires_matching_card_in_hand(): void
    {
        $user = User::factory()->create();
        $game = Game::create([
            'user_id' => $user->id,
            'mode' => 'local',
            'state' => [
                'mode' => 'local',
                'deck' => [],
                'table' => [['id' => 2, 'rank' => 4, 'suit' => 'copas']],
                'hands' => [
                    [
                        ['id' => 1, 'rank' => 5, 'suit' => 'ouro'],
                        ['id' => 3, 'rank' => 8, 'suit' => 'espadas'],
                    ],
                    [],
                ],
                'captured' => [[], []],
                'builds' => [[], []],
                'sweeps' => [0, 0],
                'scores' => [0, 0],
                'turn' => 0,
                'round' => 1,
                'history' => [],
                'ended' => false,
                'message' => '',
            ],
        ]);

        $this->actingAs($user)
            ->withSession(['game_id' => $game->id])
            ->post('/partida/local', [
                'action' => 'build',
                'hand_card' => 0,
                'table_cards' => [2],
            ])
            ->assertRedirect('/');

        $state = $game->fresh()->state;
        $this->assertSame('Não podes construir 9: tens de ter na mão uma carta com esse valor.', $state['message']);
        $this->assertCount(2, $state['hands'][0]);
        $this->assertCount(1, $state['table']);
    }

    public function test_cannot_capture_three_or_more_figure_cards(): void
    {
        $user = User::factory()->create();
        $game = Game::create([
            'user_id' => $user->id,
            'mode' => 'local',
            'state' => [
                'mode' => 'local',
                'deck' => [],
                'table' => [
                    ['id' => 2, 'rank' => 11, 'suit' => 'copas'],
                    ['id' => 3, 'rank' => 12, 'suit' => 'ouro'],
                    ['id' => 4, 'rank' => 13, 'suit' => 'espadas'],
                ],
                'hands' => [[['id' => 1, 'rank' => 10, 'suit' => 'paus']], []],
                'captured' => [[], []],
                'builds' => [[], []],
                'sweeps' => [0, 0],
                'scores' => [0, 0],
                'turn' => 0,
                'round' => 1,
                'history' => [],
                'ended' => false,
                'message' => '',
            ],
        ]);

        $this->actingAs($user)
            ->withSession(['game_id' => $game->id])
            ->post('/partida/local', [
                'hand_card' => 0,
                'table_cards' => [2, 3, 4],
            ])
            ->assertRedirect('/');

        $state = $game->fresh()->state;
        $this->assertSame('Não podes capturar três ou mais figuras de uma só vez.', $state['message']);
        $this->assertCount(1, $state['hands'][0]);
        $this->assertCount(3, $state['table']);
    }

    public function test_remaining_table_cards_are_assigned_at_end(): void
    {
        $user = User::factory()->create();
        $game = Game::create([
            'user_id' => $user->id,
            'mode' => 'local',
            'state' => [
                'mode' => 'local',
                'deck' => [],
                'table' => [
                    ['id' => 11, 'rank' => 11, 'suit' => 'copas'],
                    ['id' => 12, 'rank' => 12, 'suit' => 'ouro'],
                ],
                'hands' => [[['id' => 13, 'rank' => 13, 'suit' => 'espadas']], []],
                'captured' => [[], []],
                'builds' => [[], []],
                'sweeps' => [0, 0],
                'scores' => [0, 0],
                'turn' => 0,
                'round' => 6,
                'last_capture' => null,
                'history' => [],
                'ended' => false,
                'message' => '',
            ],
        ]);

        $this->actingAs($user)
            ->withSession(['game_id' => $game->id])
            ->post('/partida/local', ['hand_card' => 0, 'table_cards' => []])
            ->assertRedirect('/');

        $state = $game->fresh()->state;
        $this->assertTrue($state['ended']);
        $this->assertSame([], $state['table']);
        $this->assertCount(3, $state['captured'][0]);
    }
}
