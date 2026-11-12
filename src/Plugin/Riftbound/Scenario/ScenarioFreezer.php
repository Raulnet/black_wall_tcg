<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PertinenceBand;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use DateTimeImmutable;

/**
 * **Le gabarit d'une position gelée** (task E3/4.2, ⚖️ E3-9, ADR 0172) : d'un snapshot d'une session au payload
 * `Scenario.schema.json` 2 `from_state` que `riftbound:scenario:freeze` écrit. Pur : il ne lit ni la base, ni
 * l'heure, ni le disque — la commande lui passe la session, le snapshot et l'instant du gel.
 *
 * <a id="le-gabarit"></a>
 * ## Un `draft`, jamais un scénario joué
 *
 * La position est TOUJOURS écrite `draft: true` : ses champs requis que seul un humain sait écrire
 * (`expected_profile`, `decisive_hypothesis`, `reversal_condition`, les deux lignes, le verdict) sont posés
 * {@see self::TO_WRITE}, et un gabarit se lit — donc se valide — sans se jouer (`Scenario::isPlayable()`). Le
 * passage à `false` est un geste humain, dans le fichier, avec sa révision.
 *
 * <a id="lhorloge-recopiee"></a>
 * ## L'horloge est celle de l'état, jamais redéclarée
 *
 * L'état est recopié tel quel, son `clock` (contrat 1.108) compris : une partie où le temps a été déclaré porte déjà
 * le tour et le siège de la déclaration, écrits par le moteur (`RiftboundApplySessionAction::declareTime()`, le Turn
 * Player réel, 408.2). Le gabarit n'écrit donc **jamais** l'option `clock` du scénario : elle redéclarerait une
 * horloge déjà déclarée, que le montage refuse (`ScenarioPositionMounter` `#lhorloge`), et elle recopierait un siège
 * que personne ne vérifie (le relevé de la task 3.3).
 */
final readonly class ScenarioFreezer
{
    /** Ce qu'un humain écrit : le texte d'un champ requis du gabarit. */
    public const TO_WRITE = 'à écrire';

    /** Les cases d'un siège sous test par défaut : ce que le siège voit de lui-même et du jeu public. */
    private const BOXES = ['own_decklist', 'own_hand', 'public_information'];

    public function __construct(private RiftboundDeckListParser $decks)
    {
    }

    /**
     * @return array<string, mixed> le payload du fichier, dans l'ordre des clefs du schéma
     */
    public function freeze(
        GameSession $session,
        GameSnapshot $snapshot,
        int $seat,
        string $slug,
        DateTimeImmutable $frozenAt,
        ?PertinenceBand $band = null,
        ?string $reader = null,
    ): array {
        $state = $snapshot->getState();
        $payload = [
            'formatVersion' => Scenario::FORMAT_VERSION,
            'slug' => $slug,
            'title' => $this->title($session, $snapshot, $seat),
            'source' => $this->source($session, $snapshot, $state),
            'position' => ['from_state' => [
                'state' => $state,
                'seat' => $seat,
                'source' => $this->provenance($session, $snapshot, $frozenAt),
            ]],
            'seat_under_test' => [
                'index' => $seat,
                'behaviour' => $session->getSeat($seat)?->getBehaviour() ?? RiftboundSeatPolicyResolver::DEFAULT,
                'boxes' => self::BOXES,
            ],
            'opponent_answers' => new \stdClass(),
            'lines' => [self::line('a-ecrire-1'), self::line('a-ecrire-2')],
            'expected_profile' => self::TO_WRITE,
            'decisive_hypothesis' => self::TO_WRITE,
            'reversal_condition' => self::TO_WRITE,
            'verdict' => ['expected_line' => 'a-ecrire-1', 'confidence' => 'low'],
            'revisions' => [[
                'date' => $frozenAt->format('Y-m-d'),
                'cause' => 'création',
                'change' => sprintf(
                    'gelée par riftbound:scenario:freeze depuis la session %d au rang %d, siège %d',
                    (int) $session->getId(),
                    $snapshot->getSequence(),
                    $seat,
                ),
            ]],
        ];
        if ($band !== null) {
            $payload['reference_band'] = [
                'band' => $band->value,
                'reader' => $reader,
                'read_at' => $frozenAt->format('Y-m-d'),
            ];
        }
        $payload['draft'] = true;

        return $payload;
    }

    /**
     * Les deux decks par slug, le siège 0 puis le siège 1 (`FrozenStateSource` `#les-deux-decks`) ; `null` dès qu'un
     * siège n'a plus de liste (un deck supprimé depuis, `ON DELETE SET NULL`).
     *
     * @return list<string>|null
     */
    public function deckSlugs(GameSession $session): ?array
    {
        $slugs = [];
        foreach ([0, 1] as $position) {
            $name = $session->getSeat($position)?->getDeck()?->getName();
            if ($name === null) {
                return null;
            }
            $slugs[] = $this->decks->deckSlugFromName($name);
        }

        return $slugs;
    }

    /** @return array<string, mixed> */
    private function provenance(GameSession $session, GameSnapshot $snapshot, DateTimeImmutable $frozenAt): array
    {
        $source = [
            'session' => (int) $session->getId(),
            'rank' => $snapshot->getSequence(),
            'frozen_at' => $frozenAt->format('Y-m-d\TH:i:sP'),
        ];
        $decks = $this->deckSlugs($session);
        if ($decks !== null) {
            $source['decks'] = $decks;
        }

        return $source;
    }

    /**
     * @param array<string, mixed> $state
     *
     * @return array<string, string>
     */
    private function source(GameSession $session, GameSnapshot $snapshot, array $state): array
    {
        return [
            'kind' => 'sheet',
            'reference' => 'task E3/4.2, riftbound:scenario:freeze',
            'locator' => sprintf('session %d, rang %d', (int) $session->getId(), $snapshot->getSequence()),
            'summary' => sprintf(
                'position gelée au tour %d, points %s ; %s',
                $snapshot->getTurnNumber(),
                implode('-', self::points($state)),
                self::TO_WRITE,
            ),
        ];
    }

    private function title(GameSession $session, GameSnapshot $snapshot, int $seat): string
    {
        $names = array_map(
            static fn (int $position): string => $session->getSeat($position)?->getDeck()?->getName() ?? '?',
            [0, 1],
        );

        return sprintf(
            '%s contre %s, rang %d (tour %d), siège %d',
            $names[0],
            $names[1],
            $snapshot->getSequence(),
            $snapshot->getTurnNumber(),
            $seat,
        );
    }

    /**
     * @param array<string, mixed> $state
     *
     * @return list<int> les points de chaque siège, dans l'ordre des sièges
     */
    public static function points(array $state): array
    {
        $players = \is_array($state['players'] ?? null) ? $state['players'] : [];

        return array_values(array_map(
            static fn (mixed $player): int => \is_array($player) && \is_int($player['points'] ?? null)
                ? $player['points']
                : 0,
            $players,
        ));
    }

    /** @return array<string, mixed> */
    private static function line(string $name): array
    {
        $outcome = ['text' => self::TO_WRITE, 'condition' => self::TO_WRITE];

        return [
            'name' => $name,
            'actions' => [self::TO_WRITE],
            'clean' => $outcome,
            'hindered' => $outcome,
            'punitive' => $outcome,
        ];
    }
}
