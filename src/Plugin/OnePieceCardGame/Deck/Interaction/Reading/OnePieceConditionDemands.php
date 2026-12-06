<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Interaction\Reading;

use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionSide;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionUnread;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionVocabulary;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceLeaderConditions;

/**
 * The demands of one CONDITION LEAF, or of the event of a `When …` window — one-piece E8/2.1.
 *
 * - a Leader leaf (« If your Leader has the {Kid Pirates} type ») is a `leader_condition`, by the seven forms the KPI
 *   `leader_conditions` reads ({@see OnePieceLeaderConditions::read()}, ADR 0613); any other form is named
 *   `leader_condition_unread`, and the read leaves of the same condition keep their key (ADR 0621, OP09-017);
 * - a player subject (« If you have », « your opponent has ») asks for Life (`life_low`, `life_high`,
 *   `opponent_life_low`), DON!! (`don_field`, `opponent_don_field`), cards in a trash (`trash`, `opponent_trash`), or
 *   cards on the field — a description; a count of 0 is a condition of ABSENCE, named;
 * - a card subject (« If there is a Character … », « If this Character is rested », « When a Character is K.O.'d »)
 *   is a description, its single-filter object joined to it; `ko` asks for a K.O.; a DON!! returned to the DON!! deck
 *   asks for `don_returned`.
 */
final class OnePieceConditionDemands
{
    private OnePieceLeaderConditions $neutral;

    /** @var list<string> */
    private array $leaderForms;

    public function __construct(
        OnePieceInteractionVocabulary $vocabulary,
        private readonly OnePieceDescriptionDemands $descriptions,
    ) {
        $this->neutral = new OnePieceLeaderConditions('', null, [], [], [], false);
        $this->leaderForms = $vocabulary->leaderForms();
    }

    public function read(OnePieceAstSpot $spot, OnePieceDemandCollector $demands): void
    {
        $leaf = $spot->node;
        if (OnePieceLeaderConditions::isLeaderLeaf($leaf)) {
            $this->leader($spot, $demands);

            return;
        }
        $side = OnePieceNodeSide::player($leaf['subject'] ?? null);
        $object = \is_array($leaf['object'] ?? null) ? $leaf['object'] : [];
        if (null !== $side) {
            $this->player($object, $side, $spot, $demands);

            return;
        }
        $subject = \is_array($leaf['subject'] ?? null) ? $leaf['subject'] : [];
        if ([] === $subject) {
            return;
        }
        $this->card($subject, $object, $spot, $demands);
    }

    private function leader(OnePieceAstSpot $spot, OnePieceDemandCollector $demands): void
    {
        $read = $this->neutral->read($spot->node);
        $value = $read['form'] . (null === $read['value'] ? '' : ':' . $read['value']);
        if (\in_array($read['form'], $this->leaderForms, true)) {
            $demands->demand($spot, 'leader_condition', OnePieceInteractionSide::Own, $value, $spot->node);

            return;
        }
        $demands->unread($spot, OnePieceInteractionUnread::LEADER_FORM, 'leader_condition', $value);
    }

    /** @param array<string, mixed> $object */
    private function player(
        array $object,
        OnePieceInteractionSide $side,
        OnePieceAstSpot $spot,
        OnePieceDemandCollector $demands,
    ): void {
        $categories = (array) ($object['categories'] ?? []);
        $quantity = \is_array($object['quantity'] ?? null) ? $object['quantity'] : [];
        $bound = OnePieceDescriptionDemands::bound($quantity);
        $opponent = OnePieceInteractionSide::Opponent === $side;
        if (\in_array('life_card', $categories, true)) {
            self::life($quantity, $side, $spot, $demands);
        } elseif (\in_array('don_card', $categories, true)) {
            $demands->demand($spot, $opponent ? 'opponent_don_field' : 'don_field', $side, $opponent ? $bound : null);
        } elseif ('trash_zone' === ($object['zone']['zone'] ?? null)) {
            $zone = OnePieceNodeSide::zone($object['zone']) ?? $side;
            $demands->demand($spot, OnePieceInteractionSide::Opponent === $zone ? 'opponent_trash' : 'trash', $zone);
        } elseif ([] !== $object && 0 === ($quantity['value'] ?? null) && null === ($quantity['comparator'] ?? null)) {
            $demands->unread($spot, OnePieceInteractionUnread::ABSENCE, 'description', $spot->printed());
        } elseif ([] !== $object) {
            $zone = OnePieceNodeSide::zone($object['zone'] ?? null);
            $this->descriptions->read($object, $zone ?? $side, $spot, $demands);
        }
    }

    /** @param array<string, mixed> $quantity */
    private static function life(
        array $quantity,
        OnePieceInteractionSide $side,
        OnePieceAstSpot $spot,
        OnePieceDemandCollector $demands,
    ): void {
        $low = 'or_less' === ($quantity['comparator'] ?? null);
        $value = \is_int($quantity['value'] ?? null) ? (string) $quantity['value'] : null;
        if (OnePieceInteractionSide::Opponent !== $side) {
            $demands->demand($spot, $low ? 'life_low' : 'life_high', $side, $value);
        } elseif ($low) {
            $demands->demand($spot, 'opponent_life_low', $side, $value);
        } else {
            $demands->unread($spot, OnePieceInteractionUnread::OUTSIDE, 'opponent_life_high', (string) $value);
        }
    }

    /**
     * @param array<string, mixed> $subject
     * @param array<string, mixed> $object
     */
    private function card(
        array $subject,
        array $object,
        OnePieceAstSpot $spot,
        OnePieceDemandCollector $demands,
    ): void {
        $side = OnePieceNodeSide::of($subject, null, $spot);
        $leaf = $spot->node;
        if ('ko' === ($leaf['verb'] ?? null)) {
            $demands->demand($spot, OnePieceInteractionSide::Opponent === $side ? 'opponent_ko' : 'ko', $side);
        }
        if ('return' === ($leaf['verb'] ?? null) && \in_array('don_card', (array) ($subject['categories'] ?? []), true)
            && 'don_deck_zone' === ($leaf['to']['zone'] ?? null)) {
            $demands->demand($spot, 'don_returned', OnePieceNodeSide::zone($subject['zone'] ?? null) ?? $side);
        }
        if (isset($object['filter'])) {
            $subject['filters'] = [...array_values((array) ($subject['filters'] ?? [])), $object];
        } elseif ([] !== $object) {
            $this->descriptions->read($object, OnePieceNodeSide::of($object, null, $spot), $spot, $demands);
        }
        $this->descriptions->read($subject, $side, $spot, $demands);
    }
}
