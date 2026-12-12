<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Card;

use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * What a turn reads of a card — cyberpunk E8/1.5 and E8/2.5, served by a {@see CharacteristicsReader}; the last four
 * are read from the card's CardAst since E8/1.6 ({@see AbilityCharacteristics}).
 *
 * - `$type` — its printed type (4.1); a Legend on the field is also a Unit (4.2.1), which {@see isUnitIn()} says;
 * - `$cost` — its cost value (3.11.1), **`null` for the null cost ( – ) of a Legend** (3.11.2): a null cost is not 0,
 *   it cannot be paid (3.11.2.1) and a Legend that carries one cannot be played to the field (4.5.3);
 * - `$sellTag` — whether it prints a Sell Tag (3.12): a card of the hand sells only with one (3.12.1, 8.11), and a
 *   face-up Legend pays 1 €$ only with one (3.12.2, 5.7.2.2);
 * - `$power` — its printed, « base » power (3.17.4), `null` for a card that prints none (a Program, a Legend of null
 *   cost); never the current power, which {@see CurrentPower} derives from the state at each reading (3.17.2);
 * - `$effectText` — whether it prints a line of ability (E8/2.13: a reminder alone is none): at palier B every such
 *   text is an effect skipped and counted (ADR 0692), never resolved;
 * - `$call` — whether it prints a {CALL} keyword effect (11.22.1), the one a « Call a Legend » activates (11.14.1.4):
 *   at palier B it is skipped and counted (`Turn\SkippedEffect`, E8/2.7);
 * - `$play` — whether it prints a {PLAY} trigger (11.24.1, « When you play this card »), the one playing it would
 *   resolve: at palier B it is skipped and counted (E8/2.8);
 * - `$triggers` — the triggers of an attack it prints ({@see Trigger}, E8/2.9), each skipped and counted at the step
 *   of the attack that reaches it; {@see prints()} asks one;
 * - `$tags` — its printed Tags (3.13), as the corpus writes them (`classifications`), read by a target that names one
 *   (« 1 BRAINDANCE Program », E8/2.14) without regard to case: the card prints them in capitals;
 * - `$name` — its printed name (3.9), what « this Unit is named "V" » compares (E8/2.23.3), `null` when not read;
 * - `$color` — its printed colour, lower-cased (« a Blue Unit or Blue Gear », E8/2.23.3), `null` for none.
 */
final readonly class Characteristics
{
    /**
     * @param list<Trigger> $triggers
     * @param list<string>  $tags
     */
    public function __construct(
        public CardType $type,
        public ?int $cost,
        public bool $sellTag,
        public ?int $power = null,
        public bool $effectText = false,
        public bool $call = false,
        public bool $play = false,
        public array $triggers = [],
        public array $tags = [],
        public ?string $name = null,
        public ?string $color = null,
    ) {
        if (null !== $cost && $cost < 0) {
            throw new \InvalidArgumentException(sprintf('A cost value is not negative, not %d.', $cost));
        }
        if (null !== $power && $power < 0) {
            throw new \InvalidArgumentException(sprintf('A printed power is not negative, not %d.', $power));
        }
    }

    public function prints(Trigger $trigger): bool
    {
        return in_array($trigger, $this->triggers, true);
    }

    /** 4.2.1: « Legends on the field are both Units and Legends » — a Unit anywhere, a Legend on the field only. */
    public function isUnitIn(ZoneKind $zone): bool
    {
        return CardType::Unit === $this->type || (CardType::Legend === $this->type && ZoneKind::Field === $zone);
    }
}
