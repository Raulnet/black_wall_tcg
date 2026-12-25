<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Exception\SessionSetupRefusedException;
use App\Core\Session\SeatRequest;

/**
 * A declaration judged, and followed to a point, by the Rust engine — cyberpunk E12/4.4: `origin` judges the declaration,
 * and a point is reached by `advance` and `answer`, one call per rank.
 *
 * <a id="reprise-au-point"></a>
 * **The game from a state it goes through** ({@see atPoint()}): the declaration is followed from the origin, every seat
 * answering what it declares, a human's included, and the answers given before the point are taken off. A point the
 * declaration does not pass through is refused.
 *
 * <a id="la-declaration-restante"></a>
 * **What is left of the declaration is counted here**: no route returns it, and it needs no rule — each seat's list loses
 * as many answers as were sent for it. The state says who is asked (`request.seat`), the declaration what that seat
 * answers next.
 */
final readonly class CyberpunkRustDeclaredGame
{
    /** More ranks than a whole game takes, as the engine's own bound: past it, the point is out of reach. */
    private const int BOUND = 5000;

    /** The keys a declaration may leave out, each a list per seat, in the order its stored form writes them. */
    private const array PER_SEAT = ['decks', 'legends', 'mulligans', 'answers', 'gigs'];

    public function __construct(private CyberpunkSessionSetup $setup, private CyberpunkRustEngine $engine)
    {
    }

    /**
     * @param array<int, SeatRequest> $seats
     * @param array<mixed>            $declaration
     *
     * @throws SessionSetupRefusedException malformed, or naming what the decks do not hold
     */
    public function atOrigin(array $seats, array $declaration): CyberpunkDeclaredStart
    {
        $declared = self::whole($declaration);
        $origin = $this->setup->origin($seats, null, $declared);

        return new CyberpunkDeclaredStart($origin, $origin, $declared);
    }

    /**
     * The point is compared as it is written: one recorded under an earlier version of the state contract is not
     * reached — a fixture is recorded again at each version.
     *
     * @param array<int, SeatRequest> $seats
     * @param array<mixed>            $declaration
     *
     * @throws SessionSetupRefusedException also when it does not pass through the point
     */
    public function atPoint(array $seats, array $declaration, CyberpunkStatePayload $point): CyberpunkDeclaredStart
    {
        $start = $this->atOrigin($seats, $declaration);
        $declared = $start->declaration;
        $state = $start->origin;
        $given = [0, 0];
        for ($ranks = 0; $ranks < self::BOUND; ++$ranks) {
            if ($state->payload === $point->payload) {
                foreach ($given as $seat => $count) {
                    $declared['answers'][$seat] = \array_slice($declared['answers'][$seat], $count);
                }

                return new CyberpunkDeclaredStart($start->origin, $state, $declared);
            }
            $next = $this->next($state, $declared, $given);
            if (null === $next) {
                break;
            }
            $asked = $state->asked();
            if (null !== $asked) {
                ++$given[$asked];
            }
            $state = $next;
        }

        throw new SessionSetupRefusedException(sprintf(
            'Declaration refused at "answers": the declaration does not pass through this point: it stops after %d '
            . 'fact(s), turn %d, draws %s.',
            array_sum($given),
            $state->turn(),
            json_encode($state->payload['randomDraws'], \JSON_THROW_ON_ERROR),
        ), 'ADR 0665');
    }

    /**
     * The state of the next rank: the seat asked gives its next declared answer, or the imposed step is taken.
     *
     * @param array<string, mixed> $declared
     * @param array<int, int>      $given    the answers each seat has given
     */
    private function next(CyberpunkStatePayload $state, array $declared, array $given): ?CyberpunkStatePayload
    {
        $seat = $state->asked();
        if (null === $seat) {
            return $this->engine->advance($state, $declared)[1] ?? null;
        }
        $action = $declared['answers'][$seat][$given[$seat]] ?? null;

        return null === $action ? null : $this->engine->answer($state, $seat, $action, $declared)->state;
    }

    /**
     * The form a declaration is stored in: every key, in one order, two seats each. What does
     * not have the shape of a declaration is left as it is, for the engine to refuse.
     *
     * @param array<mixed> $declaration
     *
     * @return array<string, mixed>
     */
    private static function whole(array $declaration): array
    {
        $whole = \array_key_exists('rolls', $declaration) ? ['rolls' => $declaration['rolls']] : [];
        foreach (self::PER_SEAT as $key) {
            $value = $declaration[$key] ?? [];
            $whole[$key] = \is_array($value) && [] === array_diff(array_keys($value), [0, 1])
                ? [$value[0] ?? [], $value[1] ?? []]
                : $value;
        }

        return [...$whole, ...array_diff_key($declaration, $whole)];
    }
}
