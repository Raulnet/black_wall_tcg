<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\LastingEffect;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="go-solo"></a>
 * **A Legend out of its Legends area, and {Go Solo}** — what the board paints of a Legend played to the field (cyberpunk
 * E9/5.38, kit B13), derived at each reading, never stored, the same for both seats (the field and the removed pile are
 * public, 5.6, 5.13.1):
 *
 * - `board.seats[].bodies[].goSolo` — `{text, rule}`, the kit's badge « GO SOLO · PEUT ATTAQUER », on the body an effect
 *   of its own `{Go Solo}` line still names (« It can attack this turn », 11.29.1: the lasting effect `PlayACard`
 *   writes at that keyword, `keywords.N`, ended at the end of the turn, 8.16.2) and that nothing forbids to attack
 *   (`cannotAttack` `null`: a badge never says it can when a rule says it cannot); `null` otherwise. Without the CardAst
 *   (`$abilities` `null`) no keyword is read: `null`.
 * - `board.seats[].legendsAway` — each Legend this seat owns that is face up out of its Legends area, the field first,
 *   then the removed pile, in area order: `{card, zone, text}`, what its place in the Legends area says of where it is
 *   (the kit's `cp-pile__empty` « sur le field · Go Solo »): « sur le field · Go Solo » while its {Go Solo} effect lasts,
 *   « sur le field » once it has ended or for a Legend played without it (4.5), « hors du jeu » in the removed pile
 *   (4.4.1, 11.29.1: a Legend that leaves the field is removed from the game). The state does not keep the place a
 *   Legend left (7.7.4 orders only the cards still there): the screen paints these after the Legends still there.
 */
final readonly class CyberpunkLegendsAway
{
    public const string SOLO = 'GO SOLO · PEUT ATTAQUER';

    public const string FIELD = 'sur le field';

    public const string FIELD_SOLO = 'sur le field · Go Solo';

    public const string REMOVED = 'hors du jeu';

    private const string KEYWORD = 'go_solo';

    public function __construct(private CharacteristicsReader $cards, private ?Abilities $abilities = null)
    {
    }

    /** @return array{text: string, rule: string}|null the badge of a body of the field ([above](#go-solo)) */
    public function solo(GameState $state, CardInstance $card): ?array
    {
        return $this->soloed($state, $card->id) ? ['text' => self::SOLO, 'rule' => '11.29.1'] : null;
    }

    /** @return list<array{card: string, zone: string, text: string}> [the Legends away](#go-solo) of `$seat` */
    public function away(GameState $state, int $seat): array
    {
        $away = [];
        foreach ([ZoneKind::Field, ZoneKind::Removed] as $zone) {
            foreach ($state->seats as $holder) {
                foreach ($holder->cards($zone) as $card) {
                    if ($seat !== $card->owner || !$card->faceUp || null !== $card->equippedTo
                        || CardType::Legend !== $this->cards->characteristics($card->card)->type) {
                        continue;
                    }
                    $away[] = ['card' => $card->id, 'zone' => $zone->value, 'text' => $this->text($state, $zone, $card)];
                }
            }
        }

        return $away;
    }

    private function text(GameState $state, ZoneKind $zone, CardInstance $card): string
    {
        if (ZoneKind::Removed === $zone) {
            return self::REMOVED;
        }

        return $this->soloed($state, $card->id) ? self::FIELD_SOLO : self::FIELD;
    }

    /** An effect of `$id`'s own {Go Solo} line still lasts, naming it (11.29.1). */
    private function soloed(GameState $state, string $id): bool
    {
        foreach ($state->effects->lasting as $lasting) {
            if ($id === $lasting->source->id && \in_array($id, $lasting->cards, true) && $this->atGoSolo($lasting)) {
                return true;
            }
        }

        return false;
    }

    private function atGoSolo(LastingEffect $lasting): bool
    {
        if (null === $this->abilities || !str_starts_with($lasting->at, 'keywords.')) {
            return false;
        }
        $at = (int) substr($lasting->at, \strlen('keywords.'));
        foreach ($this->abilities->abilities($lasting->source->card)->lines as $line) {
            if ($lasting->line === $line->index) {
                return self::KEYWORD === ($line->keywords[$at] ?? null);
            }
        }

        return false;
    }
}
