<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Persistent;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCapabilities;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCoverage;
use App\Plugin\CyberpunkTCG\Game\Effect\Handlers;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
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

    /** Whether the card has this keyword — printed on it, or inherited from a Gear equipped to it (4.11.3). */
    public function hasKeyword(GameState $state, string $cardId, string $keyword): bool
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
