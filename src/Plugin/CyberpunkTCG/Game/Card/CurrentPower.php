<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Card;

use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\PersistentPower;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Persistents;
use App\Plugin\CyberpunkTCG\Game\State\AttackStep;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectWhile;
use App\Plugin\CyberpunkTCG\Game\State\Effect\LastingEffect;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * <a id="le-lecteur"></a>
 * The current power of a piece — cyberpunk E8/2.5, E8/2.15: **derived from the state at each reading, never stored**,
 * and the ONE reader of a power: the fight and the steal (`Turn\AttackReading`), the filters of a target
 * (`Request\Effect\PieceFilter`), the conditions (`Effect\Handler\CompareCondition`), the source an effect remembers
 * (`Effect\Triggered`), a power counted by an effect (`Effect\Handler\PowerAmount`), the board and the view of a step
 * (`Service\GameSetup\CyberpunkBoard`, `CyberpunkStepPowers`) all call it.
 *
 * - **a Unit or a Legend** (3.17.2): « *the power printed on the card plus the power of its equipped Gear and any
 *   current effect modifiers* » — the printed power (3.17.4; a card that prints none, a Legend of null cost, adds
 *   nothing of its own), the printed power of every Gear equipped to it (3.17.3.1, 3.17.3.2: a Gear sits in its
 *   holder's area, 11.9.1.3, so only that area of that seat is read), and every [modifier](#les-modificateurs);
 * - **a Gear** (3.17.3.2, 3.17.3.3): its printed power, plus the modifiers of an effect that named the Gear itself.
 *
 * <a id="les-modificateurs"></a>
 * **A modifier** is an effect with a duration still applying (`effects.lasting`, 10.23) that names this card and gives
 * an amount: `amount`, frozen and signed at its resolution (ADR 0574, FAQ A86, A130, A131), counts while its `while`
 * holds (10.23: `while_attacking` — the card attacks —, `while_fighting` — the card is a fighter of an attack at
 * its Fight Step). A lasting effect naming no card (a class read at each reading, 1.7) has no producer: it throws
 * rather than read as nothing. **The persistent effects** that apply now follow (E8/2.20,
 * [`PersistentPower`](../Effect/Persistent/PersistentPower.php#la-power)), their duration `persistent`: read only when
 * the characteristics carry the CardAst, as every effect.
 *
 * **A negative total reads 0** (2.10.1: « *treated as 0 for all references and comparisons* »): the sum is taken
 * first, then floored — a Unit of power 4 given -6 then +3 reads 1, never 3.
 *
 * Throws, naming the card, when no area of either seat holds it, or when it is a Program: a Program has no power.
 */
final readonly class CurrentPower
{
    private ?PersistentPower $persistent;

    public function __construct(private CharacteristicsReader $cards)
    {
        $persistents = Persistents::of($cards);
        $this->persistent = null === $persistents ? null : new PersistentPower($persistents, $cards);
    }

    public function of(GameState $state, string $cardId): int
    {
        foreach ($state->seats as $seat) {
            $zone = $seat->zoneOf($cardId);
            if (null === $zone) {
                continue;
            }
            $area = $seat->cards($zone);
            $card = array_values(array_filter($area, static fn (CardInstance $c): bool => $c->id === $cardId))[0];
            $gear = CardType::Gear === $this->type($card);

            return max(0, $this->printed($card) + ($gear ? 0 : $this->equipped($area, $cardId))
                + array_sum(array_column($this->modifiers($state, $cardId), 'amount')));
        }

        throw new \InvalidArgumentException(sprintf('No area of either seat holds the card %s.', $cardId));
    }

    /**
     * <a id="ce-qui-la-modifie"></a>
     * What modifies the card's power now, in the order the effects began: `{source, card, amount, duration}` — the
     * identity and the printed card of the effect's source, its signed amount, its duration (10.23).
     *
     * @return list<array{source: string, card: string, amount: int, duration: string}>
     */
    public function modifiers(GameState $state, string $cardId): array
    {
        $modifiers = [];
        foreach ($state->effects->lasting as $lasting) {
            if (null === $lasting->amount) {
                continue;
            }
            if ([] === $lasting->cards) {
                throw new \LogicException(sprintf(
                    'The lasting effect of %s, line %d, names no card: a class read at each reading has no reader.',
                    $lasting->source->card,
                    $lasting->line,
                ));
            }
            if (!\in_array($cardId, $lasting->cards, true)
                || !self::applies($state, $lasting, $cardId)) {
                continue;
            }
            $modifiers[] = [
                'source' => $lasting->source->id,
                'card' => $lasting->source->card,
                'amount' => $lasting->amount,
                'duration' => $lasting->duration->value,
            ];
        }

        return [...$modifiers, ...$this->persistent?->modifiers($state, $cardId) ?? []];
    }

    /** 10.23: the moment within its duration the effect applies at — always, while attacking, while fighting. */
    private static function applies(GameState $state, LastingEffect $lasting, string $cardId): bool
    {
        $attack = $state->attack;

        return match ($lasting->while) {
            null => true,
            EffectWhile::WhileAttacking => $attack?->attacker === $cardId,
            EffectWhile::WhileFighting => AttackStep::Fight === $attack?->step
                && \in_array($cardId, [$attack->attacker, $attack->target], true),
        };
    }

    private function type(CardInstance $card): CardType
    {
        $type = $this->cards->characteristics($card->card)->type;
        if (CardType::Program === $type) {
            throw new \InvalidArgumentException(sprintf(
                'The card %s is a Program: a Program has no power (3.17.2, 3.17.3).',
                $card->id,
            ));
        }

        return $type;
    }

    private function printed(CardInstance $card): int
    {
        return $this->cards->characteristics($card->card)->power ?? 0;
    }

    /** @param list<CardInstance> $area */
    private function equipped(array $area, string $holder): int
    {
        $power = 0;
        foreach ($area as $gear) {
            if ($holder === $gear->equippedTo) {
                $power += $this->cards->characteristics($gear->card)->power ?? 0;
            }
        }

        return $power;
    }
}
