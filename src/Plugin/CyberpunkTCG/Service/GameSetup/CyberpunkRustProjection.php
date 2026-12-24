<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\CyberpunkTCG\CyberpunkGame;

/**
 * `project()` of a Cyberpunk session, masked by seat — cyberpunk E8/4.2, E12/4.2, built from what the service returns.
 *
 * <a id="forme"></a>
 * **For a seat** (`masked: true`), `state` is what that seat may read (no seed, no draw counter, the cards it does not see
 * named by their place), `awaiting` the request open **whichever seat it asks** — its kind, label, rule and the seat
 * asked, public (ADR 0681) —, `legalActions` the offer **only to the seat asked**, empty for the other, `step`
 * [what wrote this rank](CyberpunkRustStep.php#rederive), masked the same way, and what the screen would otherwise
 * compute: `board`, `effects`, `costs`, `acts`, `legendCall`, `result`
 * ([each key of the view](../../document/engine/http.md#view)), `cards` ([« Info »](CyberpunkCardInfo.php#lectures)),
 * `journalSteps` ([the imposed steps](CyberpunkRustJournalSteps.php#les-pas-imposes)), and the names the screen writes in
 * place of an identifier ([the names](CyberpunkDesignationNames.php#les-noms)). Nothing of it is stored.
 *
 * **Without a seat** (`forSeat: null` — an internal caller, a test, and the Core's routes for an account that holds no
 * seat or a game without a human), the state whole (`masked: false`), the request open whoever it asks, no offer, the
 * step whole.
 *
 * <a id="qui-ecrit-quoi"></a>
 * **The service reads the state** (`view`, `step`, `journal`): the mask, the offer, the board, the effects. **PHP adds what
 * the contract leaves to it** ([the texts](../../document/engine/http.md#textes)): the slug and the rank, which are the
 * session's; `names`, `name` and `awaiting.options` ([the names](CyberpunkDesignationNames.php#deux-lectures)); `cards`, read
 * in the state the seat is served.
 */
final readonly class CyberpunkRustProjection
{
    public function __construct(
        private CyberpunkRustReader $reader,
        private CyberpunkRustStep $steps,
        private CyberpunkRustJournalSteps $journalSteps,
        private CyberpunkPrintedCards $cards,
    ) {
    }

    /** @return array<string, mixed> */
    public function project(GameSession $session, GameSnapshot $snapshot, ?int $forSeat): array
    {
        $state = CyberpunkStatePayload::of($snapshot);
        $view = $this->reader->view($state, $forSeat);
        $names = CyberpunkDesignationNames::of($view, $state, CyberpunkSeatNames::of($session), $this->cards);

        return [
            'game' => CyberpunkGame::SLUG,
            'masked' => $view['masked'],
            'viewer' => $view['viewer'],
            'sequence' => $snapshot->getSequence(),
            'turn' => $view['turn'],
            'phase' => $view['phase'],
            'firstPlayer' => $view['firstPlayer'],
            'activeSeat' => $view['activeSeat'],
            'awaiting' => self::awaiting(CyberpunkOptionTexts::of($view['awaiting'], $state, $this->cards), $names),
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
    private static function awaiting(?array $awaiting, CyberpunkDesignationNames $names): ?array
    {
        if (null !== $awaiting && \is_string($awaiting['effect']['source'] ?? null)) {
            $awaiting['effect']['name'] = $names->card($awaiting['effect']['source']);
        }

        return $awaiting;
    }

    /**
     * @param array<string, mixed> $effects
     *
     * @return array<string, mixed>
     */
    private static function effects(array $effects, CyberpunkDesignationNames $names): array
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
