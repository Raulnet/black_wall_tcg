<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Kpi;

use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardProfile;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundRecursionProfiler;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundTrashRecursion;

/**
 * The usage bound — **not a probability**, and deliberately kept in its own class for the
 * same reason it has its own database column: it answers a different question from every
 * other KPI, and the two must never be averaged or compared by mistake.
 *
 * The hypergeometric KPI all ask "will I *see* this card". This one asks "how many times can
 * it be *executed*". A spell goes to the trash once resolved (rule 108.2.b); anything that
 * brings it back makes it playable again, and the cycle can repeat:
 *
 *     maxUses = copies                        one play per drawn copy
 *             + Σ (enabler copies × returns)  every trash → hand return that matches
 *             + Σ (enabler copies × plays)    every "play from your trash" that matches
 *             + copies if the card has Flow   the terminal trash play (rule 829.1.b)
 *
 *     maxUses = null                          when nothing bounds it at all
 *
 * Adding "virtual copies" to the deck instead would be wrong and would contaminate
 * everything else: `mainDeckSize` is shared by the ten KPI, and a second use of the same
 * physical copy is not a second copy in the deck.
 *
 * The bound is **optimistic**: it assumes every enabler is drawn, paid, resolved and aimed
 * at this card. What is actually reached depends on play decisions — a simulation question,
 * not a closed formula.
 *
 * `null` means unbounded, never "not computed". A card that brings itself back from the trash
 * has nothing to banish it, so the cycle repeats as often as its trigger fires and its
 * resources last; the contrast with Flow is written in the rules, since 829.1.b banishes the
 * copy played for its Flow cost. See `src/Plugin/Riftbound/document/deck-analyse/usage-bound.md#play-depuis-le-trash`.
 */
final class RiftboundUsageBound
{
    public function __construct(
        private readonly RiftboundRecursionProfiler $recursionProfiler,
    ) {
    }

    /**
     * @return array<string, array{
     *     name: string,
     *     copies: int,
     *     selfReplayable: bool,
     *     selfLooping: bool,
     *     astAvailable: bool,
     *     recursionUses: int,
     *     trashPlayUses: int,
     *     maxUses: int|null,
     *     enablers: list<array{
     *         card: string,
     *         name: string,
     *         copies: int,
     *         returns: int,
     *         kind: string,
     *         guaranteed: bool
     *     }>
     * }>
     */
    public function maxUses(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $profiles = [];
        foreach ($composition->mainCards as $originId => $entry) {
            $profiles[$originId] = $this->recursionProfiler->profile($entry['card']);
        }

        $enablers = $this->recursionEnablers($composition, $window, $profiles);

        // One blanket permission anywhere in the deck lifts the ceiling off every card, so it
        // is resolved once for the whole deck rather than per target.
        $blanketAccess = false;
        foreach ($profiles as $profile) {
            $blanketAccess = $blanketAccess || $profile->grantsBlanketTrashAccess();
        }

        // Une permission générale portée par le **Chosen Champion** compte comme les autres :
        // il est en Champion Zone dès la mise en place (103.3.a.1) et jouable de là (108.3.d),
        // donc sa permission s'ouvre sans qu'aucune main ait à le trouver. Les enablers ciblés
        // du champion étaient déjà lus par `recursionEnablers()`, mais ce balayage-ci ne
        // regardait que le main deck — l'écart entre les deux est resté invisible jusqu'à ce
        // que `RiftboundNeverDrawnPilesTest` mesure l'effet au lieu de relire le code.
        $champion = $composition->chosenChampion;
        if ($champion !== null) {
            $blanketAccess = $blanketAccess
                || $this->recursionProfiler->profile($champion)->grantsBlanketTrashAccess();
        }

        $bounds = [];
        foreach ($window->targetCards($composition) as $originId => $entry) {
            $bounds[$originId] = $this->usageBound(
                $entry,
                $profiles[$originId],
                $enablers,
                (string) $originId,
                $window,
                $blanketAccess,
            );
        }

        return $bounds;
    }

    /**
     * Every card able to give *another* card a second execution, with how many activations
     * the deck can offer. The Champion Zone copy is listed separately from the main deck
     * copies of the same card — it is one extra, guaranteed activation the hand does not have
     * to find (rules 108.3.d, 420.1.a).
     *
     * @param array<string, RiftboundCardProfile> $profiles
     *
     * @return list<array{originId: string, name: string, copies: int, guaranteed: bool, profile: RiftboundCardProfile}>
     */
    private function recursionEnablers(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
        array $profiles,
    ): array {
        $enablers = [];
        foreach ($composition->mainCards as $originId => $entry) {
            if ($this->enablesTrashAccess($profiles[$originId])) {
                $enablers[] = [
                    'originId' => (string) $originId,
                    'name' => $window->cardName($entry['card'], (string) $originId),
                    'copies' => $entry['quantity'],
                    'guaranteed' => false,
                    'profile' => $profiles[$originId],
                ];
            }
        }

        $champion = $composition->chosenChampion;
        $championOriginId = $champion?->getOriginId();
        if ($champion !== null && $championOriginId !== null) {
            $profile = $this->recursionProfiler->profile($champion);
            if ($this->enablesTrashAccess($profile)) {
                $enablers[] = [
                    'originId' => $championOriginId,
                    'name' => $window->cardName($champion, $championOriginId),
                    'copies' => 1,
                    'guaranteed' => true,
                    'profile' => $profile,
                ];
            }
        }

        return $enablers;
    }

    /**
     * @param array{card: CardRiftbound, quantity: int}                                                                 $entry
     * @param list<array{originId: string, name: string, copies: int, guaranteed: bool, profile: RiftboundCardProfile}> $enablers
     *
     * @return array{
     *     name: string,
     *     copies: int,
     *     selfReplayable: bool,
     *     selfLooping: bool,
     *     astAvailable: bool,
     *     recursionUses: int,
     *     trashPlayUses: int,
     *     maxUses: int|null,
     *     enablers: list<array{card: string, name: string, copies: int, returns: int, kind: string, guaranteed: bool}>
     * }
     */
    private function usageBound(
        array $entry,
        RiftboundCardProfile $target,
        array $enablers,
        string $originId,
        RiftboundAnalysisWindow $window,
        bool $blanketAccess,
    ): array {
        $copies = $entry['quantity'];
        $recursionUses = 0;
        $trashPlayUses = 0;
        $matched = [];

        foreach ($enablers as $enabler) {
            $returns = $this->matchedReturns($enabler, $target, RiftboundTrashRecursion::KIND_RETURN);
            $plays = $this->matchedReturns($enabler, $target, RiftboundTrashRecursion::KIND_PLAY);

            if ($returns + $plays === 0) {
                continue;
            }

            $recursionUses += $enabler['copies'] * $returns;
            $trashPlayUses += $enabler['copies'] * $plays;
            $matched[] = [
                'card' => $enabler['originId'],
                'name' => $enabler['name'],
                'copies' => $enabler['copies'],
                'returns' => $returns + $plays,
                'kind' => $returns > 0
                    ? RiftboundTrashRecursion::KIND_RETURN
                    : RiftboundTrashRecursion::KIND_PLAY,
                'guaranteed' => $enabler['guaranteed'],
            ];
        }

        $selfLoop = $target->replaysItselfFromTrash();
        $flowUses = $target->hasFlow() ? $copies : 0;
        $unbounded = $selfLoop || $blanketAccess;

        return [
            'name' => $window->cardName($entry['card'], $originId),
            'copies' => $copies,
            'selfReplayable' => $target->hasFlow(),
            'selfLooping' => $selfLoop,
            'astAvailable' => $target->astAvailable,
            'recursionUses' => $recursionUses,
            'trashPlayUses' => $trashPlayUses,
            'maxUses' => $unbounded ? null : $copies + $recursionUses + $trashPlayUses + $flowUses,
            'enablers' => $matched,
        ];
    }

    /**
     * A card is an enabler when it can hand *another* card a second execution. A card that
     * only brings itself back is not one: it is its own unbounded loop, handled on the target
     * side.
     */
    private function enablesTrashAccess(RiftboundCardProfile $profile): bool
    {
        foreach ([...$profile->trashRecursions, ...$profile->trashPlays] as $effect) {
            if (!$effect->self && !$effect->blanket) {
                return true;
            }
        }

        return false;
    }

    /**
     * Uses one enabler grants this target through effects of that kind. A `self` effect never
     * reaches the enabler list, so anything matching here is a genuine second card doing the
     * work.
     *
     * @param array{originId: string, profile: RiftboundCardProfile, ...} $enabler
     */
    private function matchedReturns(array $enabler, RiftboundCardProfile $target, string $kind): int
    {
        $effects = $kind === RiftboundTrashRecursion::KIND_RETURN
            ? $enabler['profile']->trashRecursions
            : $enabler['profile']->trashPlays;

        $returns = 0;
        foreach ($effects as $effect) {
            if ($effect->blanket || $effect->self) {
                continue;
            }

            if ($this->recursionProfiler->matches($effect, $target, $enabler['originId'])) {
                $returns += $effect->returnsPerPlay;
            }
        }

        return $returns;
    }
}
