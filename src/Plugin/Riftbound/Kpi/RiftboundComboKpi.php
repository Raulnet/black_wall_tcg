<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Kpi;

use App\Core\Game\Entity\Classification;
use App\Core\Math\Hypergeometric;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundRecursionProfiler;

/**
 * KPI 6 — the probability of holding at least one card of **each** group of a combo at the
 * same time, for any number of groups.
 *
 * It gets a class of its own despite being a single KPI because it is the only one that
 * reasons on *sets of cards* rather than on one card at a time: resolving the groups,
 * making them disjoint and combining them by inclusion-exclusion is a different kind of
 * work from "probability of drawing this card", and folding it into the draw family would
 * put a third of that class's code behind a single payload.
 */
final class RiftboundComboKpi
{
    /** Groupes fournis par l'appelant via le paramètre `combos`. */
    public const SOURCE_DECLARED = 'declared';

    /** La paire champion × gear de 103.3.a, faute de mieux — voir `kpi-combo.md#paire-par-defaut`. */
    public const SOURCE_DEFAULT = 'default';

    /** Une carte contre celles qui la ramènent du trash — le croisement avec `maxUses`. */
    public const SOURCE_RECURSION = 'recursion';

    /** Un payoff contre le sous-ensemble du deck qu'il réclame par tag ou mot-clé. */
    public const SOURCE_TRIBAL = 'tribal';

    public function __construct(
        private readonly Hypergeometric $hypergeometric,
        private readonly RiftboundRecursionProfiler $profiler,
    ) {
    }

    /**
     * Probability of holding at least one card of **every** group of a combo at once, for any
     * number of groups.
     *
     * General inclusion-exclusion over the complements, summed on the subsets of groups:
     *
     *     P(all present) = Σ over S ⊆ groups of (−1)^|S| × P(none of the cards in S)
     *
     * The two-group form this KPI started with —
     * `P(A∩B) = 1 − P(¬A) − P(¬B) + P(¬A∩¬B)` — is exactly the `|groups| = 2` case, so nothing
     * was replaced: a pair is a combo with two groups. `docs/PROJECT_GUIDELINES.md` §5.5 talks
     * about chains of 2 to 3 cards, which the pair form could not express at all.
     *
     * **The groups must be disjoint, and this method makes them so.** Inclusion-exclusion
     * folds a subset by summing its copies, so a card appearing in two groups would be counted
     * twice in that sum and the result would be wrong — silently, since the number stays in
     * `[0, 1]`. Each group therefore keeps only the cards no earlier group already claimed.
     * Declaration order decides who keeps a shared card, which is why it is stated here rather
     * than left to chance.
     *
     * A group holding the Chosen Champion is `guaranteed`: that copy sits in the Champion Zone
     * from the start and can be played straight from there (rules 108.3.d, 420.1.a), so it is
     * never drawn for. Guaranteed groups drop out of the inclusion-exclusion entirely — they
     * are always satisfied — leaving the probability of the remaining ones. Getting that wrong
     * is what made the first measurement of this KPI too low by a factor of 3 to 10
     * (`src/Plugin/Riftbound/document/deck-analyse/verification.md#bugs-trouves`).
     *
     * With no `combos` parameter, one pair is derived from the deck: its champion units against
     * its gear, the association rule 103.3.a describes.
     *
     * `$maxUses` is the usage-bound payload, and passing it in adds one combo per card whose
     * bound another card lifts — see `recursionCombos()`. It is optional so the KPI stays a
     * pure function of the deck when nothing is handed to it.
     *
     * **`source` is what keeps the three origins from being read as one.** A `default` pair
     * describes rule 103.3.a and not the deck; a `recursion` combo answers *when* a loop
     * assembles and says nothing about how often it runs. Averaging them would produce a
     * number about nothing.
     *
     * @param array<string, array{
     *     name: string,
     *     enablers: list<array{card: string, name: string, copies: int, returns: int, kind: string, guaranteed: bool}>,
     *     ...
     * }> $maxUses
     *
     * @return list<array{
     *     name: string,
     *     source: string,
     *     target: string|null,
     *     groups: list<array{cards: list<string>, copies: int, guaranteed: bool}>,
     *     byTurn: array<int, float>
     * }>
     */
    public function comboProbabilities(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
        array $maxUses = [],
    ): array {
        $tribal = $this->tribalCombos($composition);

        $declared = [
            ...$this->resolveCombos($composition, $window),
            ...$this->recursionCombos($maxUses),
            ...$tribal['combos'],
        ];

        // Les payoffs sans bénéficiaire n'ont pas de probabilité — il n'y a rien à réunir —
        // mais les **taire serait le contraire de ce que l'étape demande** : une synergie
        // orpheline est un fait sur le deck, et le seul moyen de le rapporter est de le
        // publier. `byTurn` vide dit « pas de probabilité », `orphan` dit pourquoi.
        $combos = $tribal['orphans'];

        foreach ($declared as $combo) {
            $groups = $this->disjointGroups($composition, $window, $combo['groups']);
            if ($groups === []) {
                continue;
            }

            $byTurn = [];
            foreach ($window->turns as $turn) {
                $byTurn[$turn] = $window->round($this->comboProbability(
                    $window->mainDeckSize,
                    $groups,
                    $window->cardsSeen($turn),
                ));
            }

            $combos[] = [
                'name' => $combo['name'],
                'source' => $combo['source'],
                'target' => $combo['target'] ?? null,
                'orphan' => false,
                'selfSupplied' => false,
                'demands' => $combo['demands'] ?? ['tags' => [], 'keywordIds' => []],
                'groups' => $groups,
                'byTurn' => $byTurn,
            ];
        }

        return $combos;
    }

    /**
     * Un groupe par **payoff** du deck : la carte qui réclame un tag ou un mot-clé, contre les
     * cartes du main deck qui le portent.
     *
     * C'est l'entrée que `roadmap.md#etape-3` réclamait — les groupes cessent d'être déclarés
     * à la main. L'appariement est celui qui type déjà la récursion dans `maxUses` : un filtre
     * d'un côté, des classifications de l'autre. Rien n'est deviné du texte de règles.
     *
     * **Un compte, jamais un score.** `beneficiaries` dit combien d'exemplaires répondent à
     * l'appel, et c'est tout : pondérer l'arête « Mech Buddy → Mech » demanderait un poids
     * qu'aucune règle ne fournit, et l'étape l'interdit explicitement.
     *
     * **Une orpheline est rapportée, pas jetée.** Un payoff dont le deck ne porte aucun
     * bénéficiaire est le défaut de construction le plus utile qu'on puisse signaler — le
     * corpus en tient un, `Zed Champion Deck` et son payoff `Shadow Clone` sans une seule
     * carte à ce tag. `disjointGroups()` laisserait tomber la combo en silence ; elle sort
     * donc par l'autre porte, avec `orphan: true` et **aucun** `byTurn`, parce qu'il n'y a
     * aucune probabilité à publier quand un groupe est vide.
     *
     * L'ordre est celui du main deck, et il est déterministe : `RiftboundDeckComposition`
     * conserve l'ordre d'insertion des lignes du deck. Le payoff vient toujours en premier
     * dans ses groupes, pour que `disjointGroups()` le lui laisse s'il porte lui-même le tag
     * qu'il réclame — un `Mech` qui buffe les `Mech` doit rester dans son propre groupe.
     *
     * @return array{
     *     combos: list<array{name: string, source: string, target: string, groups: list<list<string>>}>,
     *     orphans: list<array<string, mixed>>
     * }
     */
    private function tribalCombos(RiftboundDeckComposition $composition): array
    {
        $combos = [];
        $orphans = [];

        foreach ($this->payoffCandidates($composition) as $originId => $card) {
            $profile = $this->profiler->profile($card);
            $demand = $profile->friendlyDemand();
            if ($demand['tags'] === [] && $demand['keywordIds'] === []) {
                continue;
            }

            $beneficiaries = $this->beneficiaries($composition, (string) $originId, $demand);
            $name = sprintf('tribal:%s', $originId);

            if ($beneficiaries === []) {
                // **Se fournir n'est pas manquer de bénéficiaires.** Une carte qui fabrique
                // elle-même des jetons portant le tag qu'elle réclame n'attend rien du deck :
                // les jetons ne sont pas des cartes (règle 180) et ne sont jamais tirés, donc
                // il n'y a ni groupe ni probabilité — mais il n'y a pas non plus de défaut.
                // `Zed, Without a Sound` est ce cas et sortait en orpheline, ce qui accusait
                // le deck d'un tort qui n'existait pas.
                $selfSupplied = $profile->suppliesOwnTokens($demand['tags']);

                $orphans[] = [
                    'name' => $name,
                    'source' => self::SOURCE_TRIBAL,
                    'target' => (string) $originId,
                    'orphan' => !$selfSupplied,
                    'selfSupplied' => $selfSupplied,
                    'demands' => $demand,
                    'groups' => [],
                    'byTurn' => [],
                ];

                continue;
            }

            $combos[] = [
                'name' => $name,
                'source' => self::SOURCE_TRIBAL,
                'target' => (string) $originId,
                // La demande voyage avec la combo, et pas seulement avec les orphelines : sans
                // elle, `tribal:ogn-263-298` ne dit pas *ce qu'il réclame*, et le lecteur
                // devrait redériver le filtre pour le savoir.
                'demands' => $demand,
                'groups' => [[(string) $originId], $beneficiaries],
            ];
        }

        return ['combos' => $combos, 'orphans' => $orphans];
    }

    /**
     * Les cartes qui peuvent porter un payoff : le main deck, **et les deux cartes qu'on ne
     * tire jamais** — le Champion Legend et le Chosen Champion.
     *
     * Les deux ont été oubliés, l'un après l'autre, et c'étaient les pires oublis possibles :
     * ce sont précisément les payoffs qui n'ont pas à être trouvés. Le Legend est en zone
     * Legend dès la mise en place et le Chosen Champion en Champion Zone (103.3.a.1), jouable
     * de là (108.3.d).
     *
     * Chacun a été trouvé par un vrai deck, et le second parce que le premier avait été
     * corrigé à moitié :
     *
     * - `Teemo Turbo Tempo` bâtit tout sur son Legend `Swift Scout`, qui réclame les cartes
     *   `[Hidden]` — le KPI ne voyait rien ;
     * - `Zed Look At The Moves` porte `Zed, Without a Sound` **en Chosen Champion seulement**,
     *   et son payoff `Shadow Clone` disparaissait pour la même raison. Il n'était visible
     *   dans `Zed Champion Deck` que parce que cette liste-là en tient aussi une copie au main
     *   deck — un accident de composition qui masquait le trou.
     *
     * `$window->group()` marque déjà `guaranteed` ce qui n'est pas tiré, donc la combo se
     * réduit d'elle-même à « tenir un bénéficiaire », qui est la question restante.
     *
     * @return array<string, CardRiftbound>
     */
    private function payoffCandidates(RiftboundDeckComposition $composition): array
    {
        $candidates = [];
        foreach ($composition->mainCards as $originId => $entry) {
            $candidates[(string) $originId] = $entry['card'];
        }

        foreach ([$composition->championLegend, $composition->chosenChampion] as $card) {
            $originId = $card?->getOriginId();
            if ($card !== null && $originId !== null && $originId !== '') {
                $candidates[$originId] = $card;
            }
        }

        return $candidates;
    }

    /**
     * Les cartes du main deck qui répondent à la demande, **le payoff exclu**.
     *
     * L'exclusion est ce qui fait la différence entre « je buffe les Mechs » et « je me buffe
     * moi-même » : un payoff qui porte son propre tag serait sinon son propre bénéficiaire, et
     * la combo répondrait « probabilité de tenir cette carte » sous un nom qui promet autre
     * chose. Elle n'empêche pas les **autres** copies de compter — le groupe est fait de noms,
     * et les 3 exemplaires d'un même nom entrent ensemble ou pas du tout.
     *
     * @param array{tags: list<string>, keywordIds: list<string>} $demand
     *
     * @return list<string>
     */
    private function beneficiaries(
        RiftboundDeckComposition $composition,
        string $payoffOriginId,
        array $demand,
    ): array {
        $matching = [];
        foreach ($composition->mainCards as $originId => $entry) {
            if ((string) $originId === $payoffOriginId) {
                continue;
            }

            $profile = $this->profiler->profile($entry['card']);
            if (array_intersect($demand['tags'], $profile->tagIds) !== []
                || array_intersect($demand['keywordIds'], $profile->keywordIds) !== []) {
                $matching[] = (string) $originId;
            }
        }

        return $matching;
    }

    /**
     * One combo per card whose usage bound another card lifts: **the card itself** against
     * **the cards that bring it back**.
     *
     * This is the crossing `usage-bound.md#ce-qui-reste` asked for, and the whole difficulty
     * is where the answer lands. `maxUses` is a **count** — "this card can be executed at most
     * 5 times" — computed on the assumption that every enabler is drawn, paid and aimed at it.
     * *When* the enabler actually arrives is a hypergeometric question, and this KPI already
     * answers it at two groups. The document names the trap in the same sentence: saying so
     * only implicitly would **make the bound probabilistic by accident**.
     *
     * So the probability does not join the bound in its payload. It stays here, among the
     * probabilities, carrying `target` so a reader can put the two side by side — and they
     * remain two numbers of two natures, never one. `maxUses` keeps its own class and its own
     * column for exactly this reason.
     *
     * Read it as: *"the bound says up to 5 executions; this says the pieces are both in hand
     * with probability 0,41 by turn 4"*. Neither multiplies into the other. A bound of 5 met
     * 41% of the time is not "2 executions" — that number would answer no question anyone
     * asked.
     *
     * **The target group comes first, deliberately.** `disjointGroups()` gives a shared card
     * to the earliest group, and a card that both is a target and enables its own return must
     * stay in the group it names, or the combo would describe something else. The order of the
     * combos themselves is the order of `$maxUses`, which is the deck order — deterministic,
     * and the reason this method sorts nothing.
     *
     * @param array<string, array{name: string, enablers: list<array{card: string, ...}>, ...}> $maxUses
     *
     * @return list<array{name: string, source: string, target: string, groups: list<list<string>>}>
     */
    private function recursionCombos(array $maxUses): array
    {
        $combos = [];
        foreach ($maxUses as $originId => $bound) {
            $enablers = array_values(array_unique(array_map(
                static fn (array $enabler): string => $enabler['card'],
                $bound['enablers'],
            )));

            // No enabler means no pairing to be probabilistic about. A card left unbounded by
            // a blanket permission (`Endless Riches`) lands here too: the permission is not a
            // card the hand has to find *for this target*, so there is no second group.
            if ($enablers === []) {
                continue;
            }

            $combos[] = [
                'name' => sprintf('recursion:%s', $originId),
                'source' => self::SOURCE_RECURSION,
                'target' => (string) $originId,
                'groups' => [[(string) $originId], $enablers],
            ];
        }

        return $combos;
    }

    /**
     * Resolves each declared group against the deck, dropping from every group the cards an
     * earlier one already claimed. A combo where any group ends up empty is dropped whole: it
     * cannot be assembled, and reporting a probability for it would answer about a different
     * combo.
     *
     * @param list<list<string>> $declared
     *
     * @return list<array{cards: list<string>, copies: int, guaranteed: bool}>
     */
    private function disjointGroups(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
        array $declared,
    ): array {
        $claimed = [];
        $groups = [];

        foreach ($declared as $originIds) {
            $group = $window->group($composition, array_values(array_diff($originIds, $claimed)));
            if ($this->isEmptyGroup($group)) {
                return [];
            }

            $claimed = array_merge($claimed, $originIds);
            $groups[] = $group;
        }

        return count($groups) >= 2 ? $groups : [];
    }

    /**
     * The declared combos, or the champion/gear pair of rule 103.3.a when none is given.
     *
     * @return list<array{name: string, source: string, groups: list<list<string>>}>
     */
    private function resolveCombos(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        if ($window->parameters['combos'] !== []) {
            return array_map(
                static fn (array $combo): array => $combo + ['source' => self::SOURCE_DECLARED],
                $window->parameters['combos'],
            );
        }

        $champions = $this->cardsClassifiedAs($composition, Classification::CATEGORY_SUPER_TYPE, 'champion');

        // The Champion Zone copy belongs to the group even when the main deck holds no
        // second copy of it (rule 103.3.a.1).
        $championOriginId = $composition->chosenChampion?->getOriginId();
        if ($championOriginId !== null && !in_array($championOriginId, $champions, true)) {
            $champions[] = $championOriginId;
        }

        $gear = $this->cardsClassifiedAs($composition, Classification::CATEGORY_CARD_TYPE, 'gear');
        if ($champions === [] || $gear === []) {
            return [];
        }

        return [[
            'name' => 'champion_gear',
            'source' => self::SOURCE_DEFAULT,
            'groups' => [$champions, $gear],
        ]];
    }

    /**
     * @return list<string> origin ids of the main deck cards carrying that classification
     */
    private function cardsClassifiedAs(
        RiftboundDeckComposition $composition,
        string $category,
        string $originId,
    ): array {
        $matching = [];
        foreach ($composition->mainCards as $cardOriginId => $entry) {
            foreach ($entry['card']->getClassifications() as $classification) {
                if ($classification->getCategory() === $category
                    && $classification->getOriginId() === $originId) {
                    $matching[] = (string) $cardOriginId;
                    break;
                }
            }
        }

        return $matching;
    }

    /**
     * @param array{cards: list<string>, copies: int, guaranteed: bool} $group
     */
    private function isEmptyGroup(array $group): bool
    {
        return $group['copies'] === 0 && !$group['guaranteed'];
    }

    /**
     * `P(all groups present) = Σ over S ⊆ groups of (−1)^|S| × none(deck, Σ copies in S, seen)`.
     *
     * `none(N, k, d)` is the probability of drawing none of `k` marked cards, so the term for
     * a subset is "none of any group in S" — which only equals a sum of copies because the
     * groups are disjoint by then (`disjointGroups()`).
     *
     * Guaranteed groups are removed before the sum rather than given a probability of 1: the
     * Champion Zone copy is not drawn, so folding it in as a certain draw would inflate the
     * copy counts of every subset it appears in. With all groups guaranteed the answer is a
     * flat 1.0.
     *
     * The subsets are enumerated by counting bits, which is 2^n terms — n is the number of
     * groups a human declared for one combo, so this is a handful of terms, not a cost.
     *
     * @param list<array{cards: list<string>, copies: int, guaranteed: bool}> $groups
     */
    private function comboProbability(int $deckSize, array $groups, int $seen): float
    {
        $drawn = [];
        foreach ($groups as $group) {
            if (!$group['guaranteed']) {
                $drawn[] = $group['copies'];
            }
        }

        if ($drawn === []) {
            return 1.0;
        }

        $probability = 0.0;
        $subsets = 1 << count($drawn);

        for ($mask = 0; $mask < $subsets; ++$mask) {
            $copies = 0;
            $size = 0;
            foreach ($drawn as $index => $groupCopies) {
                if (($mask >> $index & 1) === 1) {
                    $copies += $groupCopies;
                    ++$size;
                }
            }

            $sign = $size % 2 === 0 ? 1 : -1;
            $probability += $sign * $this->hypergeometric->none($deckSize, $copies, $seen);
        }

        return max(0.0, min(1.0, $probability));
    }
}
