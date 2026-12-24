<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\CyberpunkTCG\CyberpunkGame;

/**
 * `project()` of a session the Rust engine plays — cyberpunk E12/4.2: [the projection](CyberpunkProjection.php#forme) to
 * the byte, built from what the service returns.
 *
 * <a id="qui-ecrit-quoi"></a>
 * **The service reads the state** (`view`, `step`, `journal`): the mask, the offer, the board, the effects. **PHP adds what
 * the contract leaves to it** ([the texts](../../document/engine/http.md#textes)): the slug and the rank, which are the
 * session's; `names`, `name` and `awaiting.options` ([the names](CyberpunkServedNames.php#deux-lectures)); `cards`, read
 * in the state the seat is served.
 */
final readonly class CyberpunkRustProjection
{
    private const string CHOOSE_OPTION = 'choose_option';

    public function __construct(
        private CyberpunkRustReader $reader,
        private CyberpunkRustStep $steps,
        private CyberpunkRustJournalSteps $journalSteps,
        private CyberpunkCards $cards,
    ) {
    }

    /** @return array<string, mixed> */
    public function project(GameSession $session, GameSnapshot $snapshot, ?int $forSeat): array
    {
        $state = CyberpunkStatePayload::of($snapshot);
        $view = $this->reader->view($state, $forSeat);
        $names = CyberpunkServedNames::of($view, $state, CyberpunkSeatNames::of($session), $this->cards);

        return [
            'game' => CyberpunkGame::SLUG,
            'masked' => $view['masked'],
            'viewer' => $view['viewer'],
            'sequence' => $snapshot->getSequence(),
            'turn' => $view['turn'],
            'phase' => $view['phase'],
            'firstPlayer' => $view['firstPlayer'],
            'activeSeat' => $view['activeSeat'],
            'awaiting' => self::awaiting($view['awaiting'], $names),
            'legalActions' => array_map(
                static fn (array $action): array => [...$action, 'names' => $names->all($action['designates'])],
                $view['legalActions'],
            ),
            'acts' => $view['acts'],
            'legendCall' => $view['legendCall'],
            'step' => $this->steps->of($session, $snapshot, $forSeat),
            'journalSteps' => $this->journalSteps->of($session, $snapshot),
            'board' => $view['board'],
            'effects' => self::effects($view['effects'], $names),
            'costs' => $view['costs'],
            'cards' => CyberpunkCardInfo::of($view['state'], $this->cards),
            'result' => $view['result'],
            'state' => $view['state'],
        ];
    }

    /**
     * @param array<string, mixed>|null $awaiting
     *
     * @return array<string, mixed>|null
     */
    private static function awaiting(?array $awaiting, CyberpunkServedNames $names): ?array
    {
        if (null === $awaiting) {
            return null;
        }
        if (self::CHOOSE_OPTION === $awaiting['kind']) {
            $awaiting['options'] = $names->options();
        }
        if (\is_string($awaiting['effect']['source'] ?? null)) {
            $awaiting['effect']['name'] = $names->card($awaiting['effect']['source']);
        }

        return $awaiting;
    }

    /**
     * @param array<string, mixed> $effects
     *
     * @return array<string, mixed>
     */
    private static function effects(array $effects, CyberpunkServedNames $names): array
    {
        $named = static fn (array $effect): array => ['name' => $names->source($effect), ...$effect];
        $effects['queue'] = array_map($named, $effects['queue']);
        foreach (['resolving', 'suspended'] as $key) {
            $effects[$key] = null === $effects[$key] ? null : $named($effects[$key]);
        }
        $effects['replaced'] = array_map(
            static fn (array $mark): array => ['card' => $mark['card'], 'name' => $names->card($mark['card']), ...$mark],
            $effects['replaced'],
        );

        return $effects;
    }
}
