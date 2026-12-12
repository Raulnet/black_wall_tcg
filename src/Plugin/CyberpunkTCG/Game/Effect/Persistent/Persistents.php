<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Persistent;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCapabilities;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCoverage;
use App\Plugin\CyberpunkTCG\Game\Effect\Handlers;
use App\Plugin\CyberpunkTCG\Game\Effect\Paths;
use App\Plugin\CyberpunkTCG\Game\Effect\Restriction\Restrictions;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\LastingEffect;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="le-lecteur"></a>
 * **The one reader of the persistent effects** — cyberpunk E8/2.20, 10.22: what applies now, read from the state at
 * each reading and never stored. Its consumers ask it, never the CardAst: the Power
 * ([`PersistentPower`](PersistentPower.php), through `Card\CurrentPower`) and the attack
 * ([`AttackPermits`](AttackPermits.php), through `Request\Turn\AttackRules`).
 *
 * <a id="ou-il-est-actif"></a>
 * **Where a persistent effect is active (10.22.3)** — the rulebook does not list the areas; read:
 *
 * - **a Unit's line**: on the field (5.6.2.2, « in play »); never in the hand, the deck or the trash (FAQ A171: MaxTac
 *   Suppression Team defeated no longer forbids);
 * - **a Legend's line**: on the field, or face up in the Legends area (FAQ A233: Royce in the Legends area has its +2);
 *   **a face-down Legend has none** (3.4.1: its card information is ignored);
 * - **a Gear's inherited line** (`bearer: equipped_card`, 3.18.3, 4.11.3): while the Gear is equipped to a card of
 *   the field or of the Legends area, read as printed on that card — it follows the holder and leaves it with the
 *   Gear; a line of the Gear itself (`bearer: gear`, 4.11.2) is a cost change, read from the hand
 *   (`Effect\ProgramCost`);
 * - **a Program's line**: none — a cost change of the Program itself, read when it is paid.
 *
 * An instruction applies while its condition holds (10.4.3), the line's and its own, checked now by the handlers of a
 * resolution ([`Standing`](Standing.php)). **Only a line the register says executed applies** (ADR 0692): a line no
 * reader consults is skipped whole, and nothing of it changes the game.
 */
final class Persistents
{
    /** @var \WeakMap<Abilities, array<string, list<AbilityLine>>>|null the executed persistent lines, by card */
    private static ?\WeakMap $lines = null;

    private static ?Handlers $handlers = null;

    public function __construct(private readonly Abilities $abilities, private readonly CharacteristicsReader $cards)
    {
    }

    /** The reader of a game whose characteristics carry the CardAst, `null` for the palier B (no effect at all). */
    public static function of(CharacteristicsReader $cards): ?self
    {
        return $cards instanceof AbilityCharacteristics ? new self($cards->abilities(), $cards) : null;
    }

    /**
     * E8/2.23.2: the reader of what an effect forbids, permits or obliges, persistent lines and effects with a
     * duration together ([`Restrictions`](../Restriction/Restrictions.php#le-lecteur)).
     */
    public function restrictions(): Restrictions
    {
        return new Restrictions($this->abilities, $this->cards, $this);
    }

    /** @return list<ActivePersistent> what applies now, seat by seat, area by area, in the order of the areas */
    public function active(GameState $state): array
    {
        $active = [];
        foreach ($state->seats as $seat) {
            foreach ([ZoneKind::Field, ZoneKind::Legends] as $zone) {
                $area = $seat->cards($zone);
                foreach ($area as $card) {
                    $holder = $this->holder($card, $area);
                    if (false === $holder) {
                        continue;
                    }
                    foreach ($this->lines($card) as $line) {
                        $active = [...$active, ...$this->applying($state, $seat->seat, $zone, $card, $holder, $line)];
                    }
                }
            }
        }

        return $active;
    }

    /**
     * <a id="les-mots-clefs"></a>
     * Whether the card has this keyword now (E8/2.22, 11.26) — printed on it, inherited from a Gear equipped to it
     * (4.11.3), given for a while (« Give … {Blocker} this turn », an entry of `effects.lasting` whose node names the
     * keyword), or had by an executed persistent line that applies (« … this Unit has {Adrenaline} »).
     */
    public function hasKeyword(GameState $state, string $cardId, string $keyword): bool
    {
        return $this->printsKeyword($state, $cardId, $keyword)
            || \in_array($keyword, $this->given($state, $cardId), true)
            || $this->had($state, $cardId, $keyword);
    }

    /**
     * <a id="go-solo"></a>
     * E8/2.22, 11.29.1: whether the card was played by {Go Solo} this turn — « It can attack this turn »: an entry of
     * `effects.lasting` naming it, its node the keyword `go_solo` of its own keyword line (`keywords.N`).
     */
    public function soloed(GameState $state, string $cardId): bool
    {
        return \in_array('go_solo', $this->given($state, $cardId), true);
    }

    /**
     * E8/2.22, 11.29, 11.1.2.1: what `$seat` pays to use `$keyword`, printed `$cost` — « Rivals must pay +2 €$ to use
     * {Go Solo} », each applying line of its Rival's; then, for the card `$cardId`, « A friendly Legend may use {Go
     * Solo} for -2 €$ this turn, to a minimum of 1 €$ » (E8/2.23.3, `Effect\Handler\UseHandler`), never under its
     * minimum nor 0.
     */
    public function useCost(GameState $state, int $seat, string $keyword, int $cost, ?string $cardId = null): int
    {
        $paid = $cost + $this->useMore($state, $seat, $keyword);
        foreach (null === $cardId ? [] : $state->effects->lasting as $lasting) {
            $node = \in_array($cardId, $lasting->cards, true) ? $this->lastingNode($lasting) : null;
            if (null !== $node && 'use' === $node->verb && $keyword === ($node->fields['keyword'] ?? null)) {
                $minimum = $node->fields['minimum'] ?? 0;
                $changed = $paid + (int) ($node->fields['costChange']['value'] ?? 0);
                $paid = max(min($paid, \is_int($minimum) ? $minimum : 0), $changed);
            }
        }

        return max(0, $paid);
    }

    /** What `$seat` pays more to use `$keyword`: each applying line of its Rival's. */
    private function useMore(GameState $state, int $seat, string $keyword): int
    {
        $more = 0;
        foreach ($this->active($state) as $active) {
            $fields = $active->effect->fields;
            if ('use' === $active->effect->verb && $keyword === ($fields['keyword'] ?? null)
                && $seat !== $active->controller) {
                $more += (int) ($fields['costChange']['value'] ?? 0);
            }
        }

        return $more;
    }

    /**
     * The keywords the lasting effects naming the card give it: the node at `at` — an instruction `give` with a
     * `keyword`, or `keywords.N` of a keyword line ({Go Solo}).
     *
     * @return list<string>
     */
    private function given(GameState $state, string $cardId): array
    {
        $given = [];
        foreach ($state->effects->lasting as $lasting) {
            if (null !== $lasting->amount || !\in_array($cardId, $lasting->cards, true)) {
                continue;
            }
            foreach ($this->abilities->abilities($lasting->source->card)->lines as $line) {
                if ($line->index !== $lasting->line) {
                    continue;
                }
                $node = null === $line->ability || str_starts_with($lasting->at, 'keywords.')
                    ? null : Paths::node($line->ability, $lasting->at);
                if (str_starts_with($lasting->at, 'keywords.')) {
                    $given[] = (string) ($line->keywords[(int) substr($lasting->at, 9)] ?? '');
                } elseif (null !== $node && 'use' !== $node->verb) { // E8/2.23.3: a keyword used cheaper, not given
                    $given[] = (string) ($node->fields['keyword'] ?? '');
                }
            }
        }

        return $given;
    }

    /** The instruction an effect with a duration writes, `null` for a keyword of a line. */
    private function lastingNode(LastingEffect $lasting): ?Effect
    {
        foreach ($this->abilities->abilities($lasting->source->card)->lines as $line) {
            $keyword = str_starts_with($lasting->at, 'keywords.');
            if ($line->index === $lasting->line && null !== $line->ability && !$keyword) {
                return Paths::node($line->ability, $lasting->at);
            }
        }

        return null;
    }

    /** « this Unit has {Adrenaline} » (`have` with a `keyword`), applying now to the card. */
    private function had(GameState $state, string $cardId, string $keyword): bool
    {
        foreach ($this->active($state) as $active) {
            $fields = $active->effect->fields;
            if ('have' === $active->effect->verb && $keyword === ($fields['keyword'] ?? null)
                && PersistentForms::self($fields['actor'] ?? null) && $cardId === $active->self()) {
                return true;
            }
        }

        return false;
    }

    /** Printed on the card, or inherited from a Gear equipped to it (4.11.3). */
    private function printsKeyword(GameState $state, string $cardId, string $keyword): bool
    {
        foreach ($state->seats as $seat) {
            foreach ($seat->allCards() as $card) {
                $own = $card->id === $cardId;
                if (!$own && $card->equippedTo !== $cardId) {
                    continue;
                }
                foreach ($this->abilities->abilities($card->card)->lines as $line) {
                    $inherited = $own || 'equipped_card' === $line->bearer?->by;
                    if ($inherited && \in_array($keyword, $line->keywords, true)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /** Whether a Gear's bottom text holds a persistent line the register does not say executed (11.9.4). */
    public function inheritsUnexecuted(string $card): bool
    {
        $coverage = new EngineCoverage(new EngineCapabilities(self::handlers()->capabilities(), self::handlers()));
        foreach ($this->abilities->abilities($card)->lines as $line) {
            if (LineGenre::Persistent === $line->genre && 'equipped_card' === $line->bearer?->by
                && 'executed' !== $coverage->verdict($line)->state) {
                return true;
            }
        }

        return false;
    }

    /**
     * Where the card's lines are active: `null` for its own, the holder's identity for a Gear's inherited ones,
     * `false` when none is (a face-down card, a Gear equipped to nothing).
     *
     * @param list<CardInstance> $area
     */
    private function holder(CardInstance $card, array $area): string|false|null
    {
        if (!$card->faceUp) {
            return false;
        }
        if (CardType::Gear !== $this->cards->characteristics($card->card)->type) {
            return null;
        }
        foreach ($area as $holder) {
            if ($holder->id === $card->equippedTo && $holder->faceUp) {
                return $holder->id;
            }
        }

        return false;
    }

    /** @return list<ActivePersistent> */
    private function applying(
        GameState $state,
        int $seat,
        ZoneKind $zone,
        CardInstance $card,
        ?string $holder,
        AbilityLine $line,
    ): array {
        $gear = null !== $holder;
        if ($gear !== ('equipped_card' === $line->bearer?->by)) {
            return [];
        }
        $ability = $line->ability ?? throw new \LogicException('A persistent line carries an ability.');
        $active = [];
        foreach ($ability->effects as $index => $effect) {
            $placed = new Placed($card, $seat, $zone, $line, 'effects.' . $index);
            $conditions = array_filter([$ability->condition, $effect->fields['condition'] ?? null]);
            foreach ($conditions as $condition) {
                if (!Standing::holds(self::handlers(), $this->cards, $state, $placed, (array) $condition)) {
                    continue 2;
                }
            }
            $active[] = new ActivePersistent($seat, $card, $holder, $line, $effect, $placed->at);
        }

        return $active;
    }

    /** @return list<AbilityLine> the persistent lines of the card the register says executed, with an effect */
    private function lines(CardInstance $card): array
    {
        self::$lines ??= new \WeakMap();
        $byCard = self::$lines[$this->abilities] ?? [];
        if (!isset($byCard[$card->card])) {
            $coverage = new EngineCoverage(new EngineCapabilities(self::handlers()->capabilities(), self::handlers()));
            $byCard[$card->card] = array_values(array_filter(
                $this->abilities->abilities($card->card)->lines,
                static fn (AbilityLine $line): bool => LineGenre::Persistent === $line->genre
                    && [] !== ($line->ability->effects ?? [])
                    && 'executed' === $coverage->verdict($line)->state,
            ));
            self::$lines[$this->abilities] = $byCard;
        }

        return $byCard[$card->card];
    }

    private static function handlers(): Handlers
    {
        return self::$handlers ??= Handlers::standard();
    }
}
