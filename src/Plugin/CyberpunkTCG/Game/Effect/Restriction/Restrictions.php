<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Restriction;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Effect\Paths;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\PersistentForms;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Persistents;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectDuration;
use App\Plugin\CyberpunkTCG\Game\State\Effect\LastingEffect;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="le-lecteur"></a>
 * **The one reader of what an effect forbids, restricts, permits or obliges** — cyberpunk E8/2.23.2, 2.6, 9.3.2.3,
 * 10.22, 10.23: the instructions of modality `cannot`, `only`, `can` or `must` in force now, a persistent line
 * ([`Persistents`](../Persistent/Persistents.php#le-lecteur), while its source is active) and an effect with a duration
 * (`effects.lasting`, written by [`RestrictionHandler`](../Handler/RestrictionHandler.php#interdire), ended by
 * `Effect\Lasting`) answering together. Its consumers ask it, never the CardAst nor `effects.lasting`:
 *
 * - **the attack** — `Effect\Persistent\AttackPermits`, read by `Request\Turn\AttackRules` (a prohibition first, «
 *   can't » taking precedence — 2.6, FAQ A62, A181 —, then a restriction, then a permission) and by
 *   `Request\Turn\PassRules` (« must attack next turn if it can », FAQ A92, A93);
 * - **the ready** — the step `ready` of the Start Phase (8.6.3, `Turn\StartPhaseSteps`) and a `ready` by an effect
 *   (`Effect\Handler\OrientHandler`): « can't ready until your next turn »;
 * - **the defeat in a fight** — `Turn\Fight` (11.4.2.3.3, 11.4.2.3.4: the Unit still loses, FAQ A185 to A187), and
 *   the Unit that « doesn't defeat the opposing friendly Unit » at its next fight (ADR 0702, E8/2.23.3);
 * - **the steal** — the choice of a Gig (11.5.1.3, `Request\Turn\StealRules`), how many the attack steals
 *   (`Turn\AttackReading::toSteal()`) and a steal by an effect (`Effect\Handler\StealHandler`): « can't steal friendly
 *   Gigs with value higher than their power » (FAQ A57 to A61).
 *
 * **Whom it covers** ([`covers()`](#qui)): the pieces an effect with a duration names, else the class its role prints
 * (« rival Units », « rival Legends »: the side read from its controller, a Legend of the field both a Unit and a
 * Legend — 4.2.1); a persistent line its « this », else the Rival's pieces. **When it starts**: at once, but
 * `next_turn` the turn after the one it began in.
 */
final readonly class Restrictions
{
    public function __construct(
        private Abilities $abilities,
        private CharacteristicsReader $cards,
        private ?Persistents $persistents = null,
    ) {
    }

    /** The reader of a game whose characteristics carry the CardAst, `null` for the palier B (no effect at all). */
    public static function of(CharacteristicsReader $cards): ?self
    {
        return $cards instanceof AbilityCharacteristics
            ? new self($cards->abilities(), $cards, new Persistents($cards->abilities(), $cards))
            : null;
    }

    /** @return list<InForce> the instructions of this verb and modality in force now, persistent ones first */
    public function inForce(GameState $state, string $verb, string $modality): array
    {
        $inForce = [];
        foreach ($this->persistents?->active($state) ?? [] as $active) {
            if ($verb === $active->effect->verb && $modality === $active->effect->modality) {
                $card = $active->source->card;
                $inForce[] = new InForce($active->effect, $active->controller, $card, $active->self(), null);
            }
        }
        foreach ($state->effects->lasting as $lasting) {
            $node = $this->node($lasting);
            $read = null !== $node && $verb === $node->verb && $modality === $node->modality;
            if ($read && self::started($state, $lasting)) {
                $inForce[] = new InForce($node, $lasting->controller, $lasting->source->card, null, $lasting->cards);
            }
        }

        return $inForce;
    }

    /**
     * <a id="qui"></a>
     * Whether the instruction in force covers the piece `$id` of `$seat`.
     */
    public function covers(GameState $state, InForce $inForce, string $id, int $seat): bool
    {
        if (!$inForce->lasting()) {
            return PersistentForms::self($inForce->node->fields['actor'] ?? null)
                ? $id === $inForce->self
                : $seat !== $inForce->controller;
        }
        if ([] !== $inForce->cards) {
            return \in_array($id, (array) $inForce->cards, true);
        }
        $passive = true === ($inForce->node->fields['passive'] ?? null);
        $role = $inForce->node->fields[$passive ? 'target' : 'actor'] ?? null;

        return \is_array($role) && $this->ofClass($state, $role, $inForce->controller, $id, $seat);
    }

    /**
     * The first prohibition of `$verb` covering the piece, `null` when none does (« can't » wins, 2.6) — with
     * `$passive`, only those that forbid it to undergo the verb (`true`, « can't be defeated ») or to do it (`false`,
     * « it doesn't defeat », E8/2.23.3).
     */
    public function forbids(GameState $state, string $verb, string $id, int $seat, ?bool $passive = null): ?InForce
    {
        foreach ($this->inForce($state, $verb, 'cannot') as $inForce) {
            $undergoes = true === ($inForce->node->fields['passive'] ?? null);
            if ((null === $passive || $passive === $undergoes) && $this->covers($state, $inForce, $id, $seat)) {
                return $inForce;
            }
        }

        return null;
    }

    /**
     * 11.5.1.3: the prohibition that keeps the actor `$id` of `$seat`, of power `$power`, from stealing `$die` — «
     * rival Units can't steal friendly Gigs with value higher than their power » —, `null` when none does.
     */
    public function barsSteal(GameState $state, string $id, int $seat, int $power, GigDie $die): ?InForce
    {
        foreach ($this->inForce($state, 'steal', 'cannot') as $inForce) {
            if ($this->covers($state, $inForce, $id, $seat) && StealFilter::matches($inForce->node, $die, $power)) {
                return $inForce;
            }
        }

        return null;
    }

    /** @return list<string> the pieces of `$seat` that must attack now if they can (FAQ A92, A93) */
    public function obliged(GameState $state, int $seat): array
    {
        $obliged = [];
        foreach ($this->inForce($state, 'attack', 'must') as $inForce) {
            foreach ($state->seat($seat)->cards(ZoneKind::Field) as $card) {
                if ($this->covers($state, $inForce, $card->id, $seat)) {
                    $obliged[] = $card->id;
                }
            }
        }

        return array_values(array_unique($obliged));
    }

    /** The instruction of the lasting effect, `null` for a keyword of a line or a node that is no instruction. */
    private function node(LastingEffect $lasting): ?Effect
    {
        if (null !== $lasting->amount || str_starts_with($lasting->at, 'keywords.')) {
            return null;
        }
        foreach ($this->abilities->abilities($lasting->source->card)->lines as $line) {
            if ($line->index === $lasting->line && null !== $line->ability) {
                return Paths::node($line->ability, $lasting->at);
            }
        }

        return null;
    }

    /** `next_turn` starts the turn after the one it began in; every other duration at once. */
    private static function started(GameState $state, LastingEffect $lasting): bool
    {
        return EffectDuration::NextTurn !== $lasting->duration || $state->turn > $lasting->turn;
    }

    /** @param array<mixed> $role « rival Units », « rival Legends », « friendly Units » */
    private function ofClass(GameState $state, array $role, int $controller, string $id, int $seat): bool
    {
        $side = match ($role['allegiance'] ?? null) {
            'rival' => $seat !== $controller,
            'friendly' => $seat === $controller,
            default => true,
        };
        $zone = $state->seat($seat)->zoneOf($id);
        if (!$side || null === $zone) {
            return false;
        }
        foreach ($state->seat($seat)->cards($zone) as $card) {
            if ($card->id !== $id) {
                continue;
            }
            $type = $this->cards->characteristics($card->card)->type;
            $types = [strtolower($type->value)];
            if (CardType::Legend === $type && ZoneKind::Field === $zone) {
                $types[] = 'unit'; // 4.2.1: a Legend of the field is both a Unit and a Legend
            }

            return [] !== array_intersect($types, (array) ($role['types'] ?? []));
        }

        return false;
    }
}
