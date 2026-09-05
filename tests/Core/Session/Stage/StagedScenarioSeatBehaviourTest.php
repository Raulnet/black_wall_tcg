<?php

declare(strict_types=1);

namespace App\Tests\Core\Session\Stage;

use App\Core\Session\Stage\StagedScenario;
use PHPUnit\Framework\TestCase;

/**
 * **Un scénario pré-monté peut NOMMER la politique de son siège CPU** (task-69, point 6).
 *
 * Le format ne portait que le *contrôleur* — `human` ou `cpu` —, donc tout siège CPU d'un plateau
 * pré-monté jouait le défaut du plugin et **n'activait jamais** : les trois plateaux que
 * `.agent/plateau.md` attend étaient hors d'atteinte **par construction**, pas seulement
 * improbables. Ce test tient les deux moitiés de la clef ({@see StagedScenario} `#behaviour`) :
 * l'absence reste le défaut, la présence est lue telle quelle.
 */
final class StagedScenarioSeatBehaviourTest extends TestCase
{
    private string $dir = '';

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir().'/stage-'.bin2hex(random_bytes(6));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir.'/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->dir);
    }

    /** **L'absence est le défaut**, donc les huit scénarios suivis d'aujourd'hui ne bougent pas. */
    public function test_a_seat_without_a_behaviour_carries_null(): void
    {
        $scenario = $this->scenario([
            ['controller' => 'human', 'user' => 'player'],
            ['controller' => 'cpu'],
        ]);

        self::assertNull($scenario->seats[0]['behaviour']);
        self::assertNull($scenario->seats[1]['behaviour']);
    }

    /**
     * **La chaîne est lue telle quelle et jamais interprétée** : le Core ne possède pas la liste
     * fermée, c'est le plugin qui refuse un nom inconnu — la stance de
     * `game_session_seats.behaviour` (`.agent/database.md`).
     */
    public function test_a_cpu_seat_may_name_its_behaviour(): void
    {
        $scenario = $this->scenario([
            ['controller' => 'human', 'user' => 'player'],
            ['controller' => 'cpu', 'behaviour' => 'deck_plan:first_play_activate_move'],
        ]);

        self::assertSame('deck_plan:first_play_activate_move', $scenario->seats[1]['behaviour']);
    }

    /** Une chaîne vide n'est pas un nom : elle vaut l'absence, comme `user`. */
    public function test_a_blank_behaviour_is_an_absence(): void
    {
        $scenario = $this->scenario([
            ['controller' => 'cpu', 'behaviour' => '   '],
            ['controller' => 'cpu'],
        ]);

        self::assertNull($scenario->seats[0]['behaviour']);
    }

    /**
     * **La clef entre dans l'EMPREINTE**, donc changer la politique d'un siège force la
     * reconstruction plutôt que de laisser un état périmé passer pour courant
     * ({@see StagedScenario} `#empreinte`).
     */
    public function test_naming_a_behaviour_moves_the_fingerprint(): void
    {
        $without = $this->scenario([['controller' => 'cpu'], ['controller' => 'cpu']], 'a');
        $with = $this->scenario(
            [['controller' => 'cpu', 'behaviour' => 'deck_plan:first_play_activate_move'], ['controller' => 'cpu']],
            'b',
        );

        self::assertNotSame($without->fingerprint, $with->fingerprint);
    }

    /** @param list<array<string, mixed>> $seats */
    private function scenario(array $seats, string $slug = 'probe'): StagedScenario
    {
        $path = $this->dir.'/'.$slug.'.json';
        file_put_contents($path, json_encode([
            'seed' => 69001,
            'decks' => ['Fiora Champion Deck', 'Garen Proving Grounds'],
            'seats' => $seats,
            'script' => [['advance' => 40]],
        ], \JSON_THROW_ON_ERROR));

        return StagedScenario::fromFile($path);
    }
}
