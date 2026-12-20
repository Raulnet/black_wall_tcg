<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Persistent;

use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\Board;
use App\Plugin\CyberpunkTCG\Game\State\Attack;
use App\Plugin\CyberpunkTCG\Game\State\AttackStep;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="la-power"></a>
 * What the persistent effects add to a card's Power now — cyberpunk E8/2.20, read by `Card\CurrentPower` beside the
 * lasting modifiers: « this Unit has +2 power while fighting a Legend », « Friendly ARASAKA Units have +1 power while
 * attacking », « During your turn, this Legend has +2 power for each of its equipped Gear » (`have`, 10.22, 10.23).
 *
 * - **while attacking** (10.23, its example): from the declaration until the attack ends — the attack the state
 *   holds, its Fight and Steal Steps included (FAQ A236, A246);
 * - **while fighting a Legend**: at the Fight Step, the card one of the two fighters and the other a Legend (4.2.1:
 *   a Legend on the field is a Unit and a Legend);
 * - **during your turn** (`during_your_turn`): while its controller is the turn player — a condition of the effect,
 *   never a duration with an end
 *   ([le doute](../../../../../../docs/tasks/cyberpunk/E8-moteur/2.20-les-effets-persistants.md#doutes));
 * - **for each of its equipped Gear**: the Gears equipped to it now.
 *
 * Its `duration` is `persistent`: no step ends it, its source leaving does.
 */
final readonly class PersistentPower
{
    public function __construct(private Persistents $persistents, private CharacteristicsReader $cards)
    {
    }

    /** @return list<array{source: string, card: string, amount: int, duration: string}> */
    public function modifiers(GameState $state, string $cardId): array
    {
        $modifiers = [];
        foreach ($this->persistents->active($state) as $active) {
            $fields = $active->effect->fields;
            if ('have' !== $active->effect->verb || !isset($fields['power']) || !$this->covers($state, $active, $cardId)
                || !$this->applies($state, $active, $cardId)) {
                continue;
            }
            $times = isset($fields['forEach']) ? $this->gears($state, $cardId) : 1;
            $modifiers[] = [
                'source' => $active->source->id,
                'card' => $active->source->card,
                'amount' => (int) $fields['power']['value'] * $times,
                'duration' => 'persistent',
            ];
        }

        return $modifiers;
    }

    /** Whether the actor of the instruction names the card: « this », or a class of friendly Units. */
    private function covers(GameState $state, ActivePersistent $active, string $cardId): bool
    {
        $actor = (array) $active->effect->fields['actor'];
        if (PersistentForms::self($actor)) {
            return $cardId === $active->self();
        }
        // 4.2.1: a Unit is on the field
        $unit = Board::card($state->seat($active->controller), ZoneKind::Field, $cardId);
        if (null === $unit || null !== $unit->equippedTo || (true === ($actor['other'] ?? false)
            && $cardId === $active->source->id)) {
            return false;
        }

        // Review E11/3.14, tranché par Raulnet : la comparaison des tags est INSENSIBLE À LA CASSE, comme
        // `EventMatch` le fait déjà pour les déclencheurs — la ligne de saburo-arasaka demande « ARASAKA » quand les
        // classifications impriment « Arasaka » ; le `array_diff` sensible à la casse ne couvrait personne (coquille).
        $wanted = array_map(static fn (mixed $tag): string => strtolower((string) $tag), (array) ($actor['tags'] ?? []));
        $printed = array_map(strtolower(...), $this->cards->characteristics($unit->card)->tags);

        return [] === array_diff($wanted, $printed);
    }

    private function applies(GameState $state, ActivePersistent $active, string $cardId): bool
    {
        $fields = $active->effect->fields;
        if ('during_your_turn' === ($fields['duration'] ?? null) && $state->activeSeat !== $active->controller) {
            return false;
        }
        $attack = Attack::fought($state, $cardId); // ADR 0880: a loser waiting keeps its fight

        return match ($fields['while'] ?? null) {
            null => true,
            'while_attacking' => $attack?->attacker === $cardId,
            default => null !== $attack && AttackStep::Fight === $attack->step
                && \in_array($cardId, [$attack->attacker, $attack->target], true)
                && $this->legend($state, $cardId === $attack->attacker ? $attack->target : $attack->attacker),
        };
    }

    private function legend(GameState $state, ?string $cardId): bool
    {
        foreach ($state->seats as $seat) {
            foreach ($seat->allCards() as $card) {
                if ($card->id === $cardId) {
                    return CardType::Legend === $this->cards->characteristics($card->card)->type;
                }
            }
        }

        return false;
    }

    private function gears(GameState $state, string $cardId): int
    {
        $gears = 0;
        foreach ($state->seats as $seat) {
            foreach ($seat->allCards() as $card) {
                $gears += $card->equippedTo === $cardId ? 1 : 0;
            }
        }

        return $gears;
    }
}
