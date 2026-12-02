<?php

declare(strict_types=1);

namespace App\Core\Session\Fixture;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\Exception\UnsupportedGameSessionException;
use App\Core\Session\Service\GameSessionPlayService;
use App\Repository\GameSnapshotRepository;
use App\Repository\SessionDecisionRepository;

/**
 * <a id="enregistrer"></a>
 * ENREGISTRE une partie de fixture (task 242, livrable 2) : la partie DÉCLARÉE est montée par le jeu, jouée par les
 * services des routes — `GameSessionPlayService::advance()` tant qu'un pas revient, `apply()` pour le geste suivant
 * d'un siège humain (`acts`) —, puis chaque point nommé est AFFIRMÉ sur la projection de son rang et du suivant
 * (`expect`, `then`, des chemins pointés comme les points de contrôle d'`app:e2e:stage`). Un point qui ne tient plus
 * arrête l'enregistrement : la commande ne remplace pas une position par une autre.
 *
 * La partie se joue jusqu'au bout de sa déclaration : après le dernier geste humain, le premier pas que le jeu refuse
 * (sa déclaration épuisée) termine l'enregistrement et est noté dans la provenance ; un refus AVANT le dernier geste
 * est un défaut de la définition.
 *
 * Ce qui est gardé : les points nommés seuls, chacun ouvrant sa session au chargement (`E2eFixtureCopy`) ; la taille
 * de la forme « tous les rangs » est mesurée et notée, jamais écrite.
 */
final readonly class E2eFixtureRecorder
{
    private const int BOUND = 6000;

    public function __construct(
        private E2eFixtureGames $games,
        private GameSessionPlayService $play,
        private GameSnapshotRepository $snapshots,
        private SessionDecisionRepository $decisions,
    ) {
    }

    /** @throws E2eFixtureRefused */
    public function record(E2eFixtureFile $file, string $revision): E2eFixtureFile
    {
        [$game, $provider, $seats] = $this->games->resolve($file);
        $declaration = (array) $file->data['declaration'];
        $session = $provider->start($game, $seats, $declaration, 'e2e:fixture:' . $file->slug)->session;
        $end = $this->play($file, $session);
        $all = $this->snapshots->findBy(['session' => $session], ['sequence' => 'ASC']);
        $points = $this->points($file, $session, $all);

        return $file->recorded([
            'provenance' => [
                'revision' => $revision,
                'date' => (new \DateTimeImmutable())->format('Y-m-d'),
                'schemaVersions' => array_values(array_unique(array_column($points, 'schemaVersion'))),
                'lastRank' => end($all) instanceof GameSnapshot ? end($all)->getSequence() : null,
                'end' => $end,
            ],
            'sizes' => ['points' => \strlen(self::json($points)), 'allRanks' => $this->allRanks($session, $all)],
            'points' => $points,
        ]);
    }

    /** @throws E2eFixtureRefused */
    private function play(E2eFixtureFile $file, GameSession $session): string
    {
        $acts = array_values((array) $file->data['acts']);
        $next = 0;
        for ($steps = 0; $steps < self::BOUND; ++$steps) {
            try {
                if (null !== $this->play->advance($session)) {
                    continue;
                }
                if (!isset($acts[$next])) {
                    return 'the last gesture played, nothing pending for a CPU';
                }
                [$seat, $action] = $acts[$next];
                $this->play->apply($session, (string) $action, (int) $seat);
                ++$next;
            } catch (SessionActionRefusedException|UnsupportedGameSessionException $e) {
                if ($next < \count($acts)) {
                    throw E2eFixtureRefused::of($file->slug, sprintf(
                        'refus avant le geste %d sur %d — %s',
                        $next,
                        \count($acts),
                        $e->getMessage(),
                    ));
                }

                return $e->getMessage();
            }
        }

        throw E2eFixtureRefused::of($file->slug, sprintf('la borne de %d pas est atteinte', self::BOUND));
    }

    /**
     * @param list<GameSnapshot> $all
     *
     * @return list<array<string, mixed>>
     *
     * @throws E2eFixtureRefused
     */
    private function points(E2eFixtureFile $file, GameSession $session, array $all): array
    {
        $byRank = [];
        foreach ($all as $snapshot) {
            $byRank[$snapshot->getSequence()] = $snapshot;
        }
        $points = (array) $file->data['points'];
        usort($points, static fn (array $a, array $b): int => $a['rank'] <=> $b['rank']);
        $recorded = [];
        foreach ($points as $point) {
            $name = (string) $point['name'];
            $rank = (int) $point['rank'];
            $snapshot = $byRank[$rank] ?? throw E2eFixtureRefused::of($file->slug, sprintf(
                'le point « %s » nomme le rang %d, que la partie rejouée n’atteint pas',
                $name,
                $rank,
            ));
            $this->affirm(
                $file,
                $name,
                $this->play->project($session, $snapshot, (int) ($point['seat'] ?? 0)),
                (array) ($point['expect'] ?? []),
            );
            if (isset($point['then'])) {
                $following = $byRank[$rank + 1]
                    ?? throw E2eFixtureRefused::of($file->slug, sprintf('le point « %s » n’a pas de suivant', $name));
                $this->affirm($file, $name . ' (then)', $this->play->project(
                    $session,
                    $following,
                    (int) ($point['seat'] ?? 0),
                ), (array) $point['then']);
            }
            $recorded[] = [
                'name' => $name,
                'rank' => $rank,
                'schemaVersion' => $snapshot->getSchemaVersion(),
                'turnNumber' => $snapshot->getTurnNumber(),
                'phase' => $snapshot->getPhase(),
                'state' => $snapshot->getState(),
            ];
        }

        return $recorded;
    }

    /**
     * @param array<string, mixed> $projection
     * @param array<string, mixed> $expect
     *
     * @throws E2eFixtureRefused
     */
    private function affirm(E2eFixtureFile $file, string $name, array $projection, array $expect): void
    {
        foreach ($expect as $path => $expected) {
            $actual = $projection;
            foreach (explode('.', (string) $path) as $key) {
                $actual = \is_array($actual) && \array_key_exists($key, $actual) ? $actual[$key] : null;
            }
            if (\is_array($expected) || \is_array($actual) ? $expected != $actual : $expected !== $actual) {
                throw E2eFixtureRefused::of($file->slug, sprintf(
                    'le point « %s » n’est plus la position nommée : %s vaut %s, attendu %s',
                    $name,
                    $path,
                    json_encode($actual, \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES),
                    json_encode($expected, \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES),
                ));
            }
        }
    }

    /**
     * The size the other form would take: every rank and its decision row.
     *
     * @param list<GameSnapshot> $all
     */
    private function allRanks(GameSession $session, array $all): int
    {
        $ranks = array_map(static fn (GameSnapshot $one): array => [
            'sequence' => $one->getSequence(),
            'schemaVersion' => $one->getSchemaVersion(),
            'turnNumber' => $one->getTurnNumber(),
            'phase' => $one->getPhase(),
            'state' => $one->getState(),
        ], $all);
        $rows = [];
        foreach ($this->decisions->findBy(['session' => $session], ['sequence' => 'ASC']) as $row) {
            $rows[] = [$row->getSequence(), $row->getSeatIndex(), $row->getController()->value, $row->getKind(),
                $row->getRule(), $row->getActionId(), $row->getDecidedBy(), $row->getAlternatives(), $row->getDetail()];
        }

        return \strlen(self::json(['ranks' => $ranks, 'decisions' => $rows]));
    }

    private static function json(mixed $value): string
    {
        return json_encode($value, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES
            | \JSON_THROW_ON_ERROR);
    }
}
