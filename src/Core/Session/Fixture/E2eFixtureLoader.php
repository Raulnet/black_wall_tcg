<?php

declare(strict_types=1);

namespace App\Core\Session\Fixture;

/**
 * <a id="charger"></a>
 * CHARGE les parties de fixture dans la base de l'e2e (task 242, livrable 3, ADR 0494, 0505) : chaque point nommé de
 * chaque fixture est recopié `copies` fois par la porte de copie de son jeu, une copie par worker Playwright — deux
 * workers ne touchent jamais la même session, et à l'intérieur d'un worker les scénarios d'un même point se suivent,
 * chacun y revenant par `POST /api/sessions/{id}/rollback` avant d'agir. Un point ouvre sa session
 * (`E2eFixtureCopy#un-point-une-session`).
 *
 * Rend l'entrée du manifeste `{points: {nom: {sessions: [id par worker], sequence: 0, rank}}}` que `_fixture.js` lit.
 * Une fixture dont l'empreinte ne tient plus est refusée avant toute écriture.
 */
final readonly class E2eFixtureLoader
{
    public function __construct(private E2eFixtureGames $games)
    {
    }

    /**
     * @return array{points: array<string, array{sessions: list<int>, sequence: int, rank: int}>}
     *
     * @throws E2eFixtureRefused
     */
    public function load(E2eFixtureFile $file, int $copies): array
    {
        $record = $file->record();
        [$game, $provider, $seats] = $this->games->resolve($file);
        $points = [];
        foreach ((array) $record['points'] as $point) {
            $copy = new E2eFixtureCopy($point, (array) $file->data['declaration']);
            $sessions = [];
            for ($worker = 0; $worker < $copies; ++$worker) {
                $sessions[] = (int) $provider->copy($game, $seats, $copy)->getId();
            }
            $points[(string) $point['name']] = [
                'sessions' => $sessions,
                'sequence' => 0,
                'rank' => (int) $point['rank'],
            ];
        }

        return ['points' => $points];
    }
}
