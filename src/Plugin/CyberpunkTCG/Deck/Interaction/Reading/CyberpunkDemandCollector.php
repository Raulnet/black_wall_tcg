<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction\Reading;

use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkInteractionDemand;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkInteractionSide;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkInteractionUnread;

/**
 * Turns a node's side into a demand or an unread entry — cyberpunk E5/2.9, the one place the side rule lives:
 *
 * - `rival` → a demand of the « against the rival » family, its key prefixed `rival:` (ADR 0601);
 * - `self` → a demand on the card itself (ADR 0600); `own` and `any` → a demand of the deck;
 * - `reference` → unread: a pronoun (« that Unit », « it ») the compiler found no `antecedent` for;
 * - `any` on the target of an attack or a fight → unread: the rule makes it a rival card (9.3.2.1, 11.4), and the
 *   CardAst did not carry its `allegianceByRule` (ADR 0603).
 *
 * One collector per card: it accumulates, the index reads {@see self::demands()} and
 * {@see self::unreadEntries()} once.
 */
final class CyberpunkDemandCollector
{
    private const array FIGHT_VERBS = ['attack', 'fight', 'win_fight', 'lose_fight'];

    /** @var array<string, CyberpunkInteractionDemand> */
    private array $demands = [];

    /** @var array<string, CyberpunkInteractionUnread> */
    private array $unread = [];

    /**
     * @param list<string> $accepts the card types the demand names
     * @param string|null  $rivalKey the key of the demand when the side is the rival's, `rival:`.$key by default
     */
    public function add(
        string $key,
        string $side,
        string $form,
        CyberpunkAstSpot $spot,
        array $accepts = [],
        ?string $rivalKey = null,
    ): void {
        $printed = $spot->printed();
        $opposing = CyberpunkNodeSide::ANY === $side && 'target' === $spot->field
            && \in_array($spot->verb, self::FIGHT_VERBS, true);
        match (true) {
            CyberpunkNodeSide::REFERENCE === $side => $this->unread(
                CyberpunkInteractionUnread::REFERENCE,
                $key,
                $printed,
            ),
            $opposing => $this->unread(CyberpunkInteractionUnread::OPPOSING, $key, $printed),
            CyberpunkNodeSide::RIVAL === $side => $this->demand(
                $rivalKey ?? 'rival:'.$key,
                CyberpunkInteractionSide::Rival,
                $form,
                $printed,
                $accepts,
            ),
            CyberpunkNodeSide::SELF === $side => $this->demand(
                $key,
                CyberpunkInteractionSide::Self,
                $form,
                $printed,
                $accepts,
            ),
            default => $this->demand($key, CyberpunkInteractionSide::Own, $form, $printed, $accepts),
        };
    }

    /** @param list<string> $accepts */
    public function demand(
        string $key,
        CyberpunkInteractionSide $side,
        string $form,
        string $printed,
        array $accepts = [],
    ): void {
        sort($accepts);
        $identity = implode('|', [$key, $side->value, $form, $printed, implode(',', $accepts)]);
        $this->demands[$identity] = new CyberpunkInteractionDemand($key, $side, $form, $printed, $accepts);
    }

    public function unread(string $reason, string $key, string $printed): void
    {
        $this->unread[$reason.'|'.$key.'|'.$printed] = new CyberpunkInteractionUnread($reason, $key, $printed);
    }

    /** @return list<CyberpunkInteractionDemand> */
    public function demands(): array
    {
        return array_values($this->demands);
    }

    /** @return list<CyberpunkInteractionUnread> */
    public function unreadEntries(): array
    {
        return array_values($this->unread);
    }
}
