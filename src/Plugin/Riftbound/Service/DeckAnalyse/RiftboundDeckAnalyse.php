<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckAnalyse;

use App\Core\Card\Legality\BannedCards;
use App\Core\Contract\DeckAnalyseInterface;
use App\Core\Deck\Analysis\DeckAnalyseResult;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Legality\LegalityCheck;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Kpi\RiftboundAnalysisWindow;
use App\Plugin\Riftbound\Kpi\RiftboundBoardKpi;
use App\Plugin\Riftbound\Kpi\RiftboundComboKpi;
use App\Plugin\Riftbound\Kpi\RiftboundDrawKpi;
use App\Plugin\Riftbound\Kpi\RiftboundPermissionKpi;
use App\Plugin\Riftbound\Kpi\RiftboundResourceKpi;
use App\Plugin\Riftbound\Kpi\RiftboundSupplyKpi;
use App\Plugin\Riftbound\Kpi\RiftboundUsageBound;
use App\Plugin\Riftbound\Service\RiftboundDeckLegality;

/**
 * The Riftbound implementation of the deck analysis: it resolves the assumptions, walks the
 * deck once, and hands both to the KPI families. It computes nothing itself.
 *
 * The KPI live in `App\Plugin\Riftbound\Kpi\*`, split by **the population they sample**
 * rather than by what they mean:
 *
 * | Classe                   | KPI                    | Population                     |
 * |--------------------------|------------------------|--------------------------------|
 * | `RiftboundDrawKpi`       | 1,2,3,5,7,9,12,14      | main deck seul                 |
 * | `RiftboundResourceKpi`   | 4,8,10,11,15,16,17     | main deck × rune deck          |
 * | `RiftboundSupplyKpi`     | 13,27                  | ce que le deck se fournit      |
 * | `RiftboundComboKpi`      | 6                      | main deck, par groupes         |
 * | `RiftboundBoardKpi`      | 18,19,21,23,24,26      | unités et battlefields         |
 * | `RiftboundPermissionKpi` | 20,22,25               | des permissions, aucune pile   |
 * | `RiftboundUsageBound`    | maxUses                | ni l'un ni l'autre — pas une probabilité |
 *
 * That axis is not cosmetic: mixing the draw family and the resource family in one class is
 * how a colour-blind screw risk survived for as long as it did — KPI 4 measured the colours
 * on one side, KPI 8 ignored them on the other, and nothing made the seam visible
 * (`src/Plugin/Riftbound/document/deck-analyse/kpi-resources.md#couleur-et-reductions`).
 *
 * Every default below is grounded in `document/RiftboundCoreRules_en_EN.md` rather than
 * chosen: opening hand of 4 (rule 116), mulligan of up to 2 (117.1), main deck of at least
 * 40 (103.3) with at most 3 copies of a name (103.3.b), rune deck of exactly 12 (103.4.a),
 * 1 draw per turn (414.2.a), 2 runes channelled per turn (315.3.b), and in Duel the player
 * going second channels one extra rune on their first turn while both players still draw
 * normally (487.7). Only Duel is modelled — the FFA modes skip the first player's first draw
 * (489.7), which would change every `cardsSeen`.
 *
 * Two model assumptions are made where the rules do not decide for us, and both are visible
 * in the stored parameters:
 * - the resources of turn T are the runes channelled by then, with no cost reduction ever
 *   applied (`RiftboundResourceKpi`);
 * - a mulligan is assumed to set aside cards that are *not* the wanted one, which is what
 *   makes it a dig at all (`RiftboundDrawKpi`).
 */
final class RiftboundDeckAnalyse implements DeckAnalyseInterface
{
    /** Plugin key of `.agent/plugin.md`, matched against `Game::getSlug()`. */
    public const GAME_SLUG = 'riftbound';

    /**
     * Version of the Riftbound KPI algorithm, stored on every `DeckAnalyse` produced here.
     *
     * **Bump it whenever a stored number could change for an unchanged deck.** Adding a KPI,
     * correcting a formula, moving a rules-grounded default all qualify. `major.minor`, where
     * minor adds and major changes an existing answer — the distinction matters because two
     * analyses of the same major are comparable KPI by KPI, and two of different majors are
     * not.
     *
     * History, all of it visible in the git log of `Kpi/`:
     * - `1.0` — the 22 KPI and the usage bound as of the addition of KPI 20-22.
     * - `1.1` — KPI 23 (removal), 24 (tokens) and 25 (legality). Minor: no existing answer
     *   moved, three payloads appeared, so a 1.0 and a 1.1 analysis stay comparable on the
     *   22 KPI they share.
     * - `2.0` — KPI 26 (points scored off a Battlefield), **and a corrected KPI 13**. The
     *   major is for the correction, not for the addition: `drawPotential` used to skip any
     *   draw whose clause the grammar had left half-parsed, a guard that went inert the day
     *   the corpus reached zero unparsed context. The clauses came back, "draw 1 for each
     *   battlefield you or allies control" was counted as a flat 1, and `Right of Conquest`
     *   doubled its stated draw. Scaled draws are now read as what they are — a number only
     *   the board knows — and reported as `scaledCards` rather than guessed at, so a 1.x and
     *   a 2.x `drawPotential` are **not** comparable.
     *   The same major also carries the Battlefields the **main deck** makes: `Baron Nashor`
     *   adds one to the board and `Green Father` swaps the scored one, so `tokenPressure`
     *   stopped counting a Battlefield token as a body and `battlefieldSelection` stopped
     *   answering with the setup count alone (`maxInPlay`, `certain`).
     * - `2.1` — KPI 27 (the resources the deck adds to its own Rune Pool) and the
     *   `extraRunesByTurn` input it exists beside. Minor: at the default empty input no stored
     *   number moves, because `runesChannelled()` adds zero. It is the rune twin of the
     *   draw pair that has existed since 1.0, and its absence made a deck holding nine `Seal
     *   of Focus` read exactly like a deck holding none.
     * - `3.0` — `domainBalance.colourlessCopies` stopped counting cards that merely demand no
     *   **Power**. It read `$domains === [] || $power <= 0`, so 33 of Lee Sin's 39 cards were
     *   reported colourless for costing Energy only — and the deck view drew them as a
     *   "colorless" segment of a colour bar. Major: the number moves on every deck of the
     *   corpus, to the 0 it should always have been. The other reading already existed under
     *   its own name in `powerBalance.zeroPowerCopies`.
     * - `3.1` — le KPI 6 cesse d'attendre qu'on lui déclare ses groupes. Il en dérive deux
     *   familles de plus, chacune marquée par son `source` : `recursion`, une carte contre
     *   celles qui la ramènent du trash (le croisement que `usage-bound.md#ce-qui-reste`
     *   demandait), et `tribal`, un payoff contre le sous-ensemble du deck qu'il réclame par
     *   tag ou mot-clé. Mineur, et le mot est mérité : **aucune valeur existante ne bouge** —
     *   la paire par défaut de 103.3.a rend les mêmes probabilités qu'avant, les entrées
     *   nouvelles s'ajoutent à côté. Sur le corpus, 47 combos de récursion et 10 tribales
     *   font passer les decks muets de 8 à 5 sur 22.
     *   Deux champs apparaissent sur chaque entrée : `source` (sans lui un lecteur
     *   moyennerait une paire générique avec un vrai assemblage de boucle) et `orphan`, qui
     *   marque un payoff dont le deck ne porte aucun bénéficiaire — une synergie orpheline
     *   n'a pas de `byTurn`, parce qu'il n'y a rien à réunir.
     * - `3.2` — les KPI 23 et 24 lisent enfin les **piles qu'on ne pioche pas**
     *   ([étape 7](../../document/deck-analyse/roadmap.md#etape-7)). `tokenPressure` ignorait
     *   les moteurs à jetons du Champion Legend et du Chosen Champion — 5 cas du corpus, dont
     *   `Deceiver` qui est le plan entier de `Leblanc Tempo Primer` — et `removalDensity`
     *   ignorait le removal du Chosen Champion (Teemo, Vex). **Majeur au sens du contrat** :
     *   `tokenCopies`, `tokenMight`, `mightUplift`, `removalCopies` et `removalShare` bougent
     *   sur 4 decks, donc une lecture 3.1 et une lecture 3.2 ne sont pas comparables sur ces
     *   champs. Deux champs s'ajoutent à côté, jamais sommés : `scaledTokens` (un jeton qui
     *   **copie** n'a pas de Might connu, jumeau de `scaledCards`) et
     *   `alwaysAvailableTokenCards` (un moteur qu'aucune main n'a à trouver).
     * - `3.3` — les KPI 21 et 22 lisent les mots-clés **octroyés**, et pas seulement imprimés
     *   ([`limits.md#mots-cles-octroyes`](../../document/deck-analyse/limits.md#mots-cles-octroyes)).
     *   Mineur, et le mot est mérité : **aucune valeur existante ne bouge** — rien d'octroyé
     *   n'entre dans `attackMight`, `defenceMight` ni `byKeyword`, parce que le Might qui
     *   résulte d'un octroi dépend d'un plateau et d'un choix. Ce sont deux champs à côté :
     *   `combatModifiers.grantingCopies` (les copies du main deck qui accordent un des cinq
     *   mots-clés de combat, avec `toOthers` pour séparer l'auto-buff du service rendu au
     *   deck) et `legendProfile.abilities[].grantedKeywordIds`, le seul octroi sans variance
     *   de pioche puisqu'un Legend est en jeu dès le tour 1 (174.2.b).
     *   Chiffré avant d'être construit, ce qui est la raison de le construire : **89 cartes du
     *   corpus sur 1 180 accordent un mot-clé**, et pour l'Assault c'est 25 contre les 29 qui
     *   l'impriment. La lecture imprimée en voyait un peu plus de la moitié — le `Kennen Draft`
     *   sortait à `assaultCopies: 0` avec un plan de combat entièrement fondé sur l'octroi.
     * - `3.4` — l'[étape 8](../../document/deck-analyse/roadmap.md#etape-8) : le KPI 21 lit le
     *   Might **déplacé** et non plus seulement imprimé, le KPI 22 en porte le drapeau pour le
     *   Legend. Mineur au même sens que 3.3 : **aucune valeur existante ne bouge**, rien de
     *   modifié n'entre dans `attackMight`, `defenceMight` ni `byKeyword`.
     *   Chiffré avant d'être construit, comme le lot précédent : **198 cartes du corpus sur
     *   1 180** modifient le Might par l'opération `increase`/`decrease` de l'AST, et **32
     *   decks sur 33** en portent — seul `Annie Proving Grounds` n'en a aucun.
     *   `Vex Spiderlings` sortait à `meanMight` 1,0 pour un deck de 23 `Spiderling` qui se
     *   grandissent mutuellement.
     *   `modifierCopies` compte des **copies**, jamais un montant, et cette contrainte n'est
     *   pas cosmétique, même si l'étape 9 a corrigé le chiffre qui la motivait : trois cartes
     *   du corpus portent un modificateur dont l'artefact affirme plus que la carte ne donne
     *   (`Crimson Pigeons`, `Rage Amplifier`, `Friendship`). Un décompte survit à ce défaut,
     *   une somme en hériterait — c'est ce qui rend cette étape indépendante de la
     *   [9](../../document/deck-analyse/roadmap.md#etape-9).
     *   `championCards` et `battlefieldCards` restent hors de `copies` : interdit de l'étape 7,
     *   une carte garantie ne se somme pas avec des copies piochées.
     */
    public const ALGORITHM_VERSION = '3.4';

    /** The section ids of the stored composition snapshot, in deck-list order. */
    private const SNAPSHOT_SECTIONS = ['legend', 'champion', 'main', 'rune', 'battlefield', 'sideboard'];

    /**
     * Rules-grounded defaults; a caller override always wins. `targetCards`, `combos` and
     * `roles` left empty mean "derive them from the deck" rather than "compute nothing";
     * `extraDrawsByTurn`, `extraRunesByTurn`, `burnByTurn` and `sideboard` left empty mean
     * "none", never "a sensible amount". The two draw/rune inputs are **not** written the same
     * way: cards seen accumulate, the Rune Pool empties every turn (rule 167), so
     * `extraRunesByTurn` is a rate per turn where `extraDrawsByTurn` is a running total.
     *
     * `consistencyThreshold` is the one number here that no rule dictates. It sits at 0.5 —
     * the point where a card is more likely held than not — because the 0.85 it started at
     * came from formats dealing seven cards and is out of reach of a Riftbound *game*, not
     * merely of the analysis window: 3 copies (the legal maximum) in 39 need 18 cards seen,
     * i.e. turn 14, while the Victory Score of 8 points (rule 194.3) ends a game long before.
     * A default no real game can meet asserts a notion of consistency this game does not
     * supply. Pass `['consistencyThreshold' => 0.85]` for the strict reading — it still
     * answers `null`, which is the honest answer. See `src/Plugin/Riftbound/document/deck-analyse/limits.md#seuil-de-consistance`.
     */
    public const DEFAULT_PARAMETERS = [
        'openingHandSize' => 4,
        'mulliganSize' => 2,
        'turns' => [1, 2, 3, 4, 5, 6],
        'onThePlay' => true,
        'drawsPerTurn' => 1,
        'extraDrawsByTurn' => [],
        'burnByTurn' => [],
        'extraRunesByTurn' => [],
        'runesPerTurn' => 2,
        'extraRuneOnTheDraw' => 1,
        'battlefieldsInPlay' => 2,
        'victoryScore' => 8,
        'maxCopies' => 3,
        'consistencyThreshold' => 0.5,
        'floodThreshold' => 2,
        'floodThresholds' => [],
        'targetCards' => [],
        'combos' => [],
        'roles' => [],
        'sideboard' => [],
        // 103.3.e — la légalité se définit **par format**. `null` demande la seule réponse
        // qu'un projet mono-format peut donner, celle du drapeau `Card::$banned` ; nommer un
        // format que `card_legality` ne connaît pas retombe sur ce même drapeau plutôt que
        // sur une banlist vide, parce qu'un format non saisi est un inconnu, pas un « rien
        // d'interdit ».
        'format' => null,
    ];

    public function __construct(
        private readonly RiftboundDeckCompositionBuilder $compositionBuilder,
        private readonly RiftboundDrawKpi $drawKpi,
        private readonly RiftboundResourceKpi $resourceKpi,
        private readonly RiftboundComboKpi $comboKpi,
        private readonly RiftboundUsageBound $usageBound,
        private readonly RiftboundBoardKpi $boardKpi,
        private readonly RiftboundPermissionKpi $permissionKpi,
        private readonly RiftboundSupplyKpi $supplyKpi,
        private readonly RiftboundSideboardSubstitution $sideboard,
        private readonly RiftboundDeckLegality $deckLegality,
    ) {
    }

    public function supports(Game $game): bool
    {
        return $game->getSlug() === self::GAME_SLUG;
    }

    public function algorithmVersion(): string
    {
        return self::ALGORITHM_VERSION;
    }

    public function analyse(Deck $deck, array $parameters = []): DeckAnalyseResult
    {
        // The substitution runs before anything reads the deck: sideboarding changes the
        // deck, not one measurement of it, so every KPI below and every derived parameter
        // (deck size, rune split) must see the post-sideboard composition.
        $composition = $this->sideboard->apply(
            $this->compositionBuilder->build($deck),
            is_array($parameters['sideboard'] ?? null) ? $parameters['sideboard'] : [],
        );
        $parameters = $this->resolveParameters($composition, $parameters);
        $window = RiftboundAnalysisWindow::fromParameters($parameters);

        $format = \is_string($parameters['format'] ?? null) ? $parameters['format'] : null;
        $banned = $this->deckLegality->bannedCards($deck->getGame(), $format);

        // La borne d'usage est calculée avant le KPI 6 et lui est passée, parce que
        // l'appariement carte ↔ cartes qui la ramènent du trash vit là. Ce que le KPI 6 en
        // tire est une **probabilité d'assemblage**, jamais une correction de la borne :
        // `usage-bound.md#ce-qui-reste` prévient qu'un seul nombre rendrait la borne
        // probabiliste par accident. Deux payloads, deux natures, deux colonnes.
        $maxUses = $this->usageBound->maxUses($composition, $window);

        return new DeckAnalyseResult(
            openingHandProbabilities: $this->drawKpi->openingHand($composition, $window),
            cumulativeDrawProbabilityByTurn: $this->drawKpi->cumulativeDraw($composition, $window),
            mulliganGain: $this->drawKpi->mulliganGain($composition, $window),
            runeConsistencyByTurn: $this->resourceKpi->runeConsistency($composition, $window),
            redundancyThresholds: $this->drawKpi->redundancyThresholds($composition, $window),
            comboProbabilities: $this->comboKpi->comboProbabilities($composition, $window, $maxUses),
            floodRisk: $this->drawKpi->floodRisk($composition, $window),
            screwRisk: $this->resourceKpi->screwRisk($composition, $window),
            roleDensity: $this->drawKpi->roleDensity($composition, $window),
            playability: $this->resourceKpi->playability($composition, $window),
            openingHandKeep: $this->resourceKpi->openingHandKeep($composition, $window),
            deckExhaustion: $this->drawKpi->deckExhaustion($window),
            drawPotential: $this->supplyKpi->drawPotential($composition, $window),
            costCurve: $this->drawKpi->costCurve($composition, $window),
            domainBalance: $this->resourceKpi->domainBalance($composition, $window),
            runeEconomy: $this->resourceKpi->runeEconomy($composition, $window),
            powerBalance: $this->resourceKpi->powerBalance($composition, $window),
            boardPressure: $this->boardKpi->boardPressure($composition, $window),
            battlefieldSelection: $this->boardKpi->battlefieldSelection($composition, $window),
            interactionSpeed: $this->permissionKpi->interactionSpeed($composition, $window),
            combatModifiers: $this->boardKpi->combatModifiers($composition, $window),
            legendProfile: $this->permissionKpi->legendProfile($composition, $window),
            removalDensity: $this->boardKpi->removalDensity($composition, $window),
            tokenPressure: $this->boardKpi->tokenPressure($composition, $window),
            legality: $this->legality($deck, $composition, $window, $banned, $format),
            pointScoring: $this->boardKpi->pointScoring($composition, $window),
            runePotential: $this->supplyKpi->runePotential($composition, $window),
            maxUses: $maxUses,
            cards: $this->snapshot($composition),
            parameters: $parameters,
        );
    }

    /**
     * KPI 25 and the construction checklist, in one payload, because they answer one question.
     *
     * The KPI counts the banned copies and where they sit; the checklist walks the
     * construction rules — deck sizes (103.3, 103.4.a), copies per name (103.3.b, and
     * 103.3.b.1 which puts the Chosen Champion inside that limit), Signature totals (103.3.d),
     * Domain Identity (103.2.b), `Unique` (825), Battlefield names (103.5.c) and the banlist
     * itself (103.3.e). They used to live in two places that could disagree about the same
     * deck; now the banlist is resolved once and handed to both.
     *
     * **`legal` is derived and blocks nothing.** It is `true` when no line failed, and the
     * twenty-seven KPI above have already been computed by the time it is known — deliberately,
     * in that order. Refusing to measure an illegal deck would answer a different question from
     * the one asked, and a deck played privately is a legitimate thing to want numbers about
     * (`PROJECT_GUIDELINES.md`: rapporter, jamais appliquer).
     *
     * `open` lines — today only the sideboard — count as neither pass nor fail: a constraint no
     * rule establishes cannot make a deck illegal, and treating it as a failure would amount to
     * inventing the rule number the project refuses to write.
     *
     * @param BannedCards $banned the resolved banlist, so both halves cite the same one
     *
     * @return array<string, mixed>
     */
    private function legality(
        Deck $deck,
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
        BannedCards $banned,
        ?string $format,
    ): array {
        $checks = $this->deckLegality->checksForComposition($deck->getGame(), $composition, $format);

        $failed = [];
        $open = [];
        foreach ($checks as $check) {
            if ($check->status === LegalityCheck::FAIL) {
                $failed[] = $check->subject;
            }

            if ($check->status === LegalityCheck::OPEN) {
                $open[] = $check->subject;
            }
        }

        return $this->permissionKpi->legality($composition, $window, $banned) + [
            'deckLegal' => $failed === [],
            'failedConstraints' => $failed,
            'openConstraints' => $open,
            'checks' => array_map(static fn (LegalityCheck $check): array => [
                'subject' => $check->subject,
                'status' => $check->status,
                'rule' => $check->rule,
                'actual' => $check->actual,
                'expected' => $check->expected,
                'label' => $check->label,
                'cardIds' => $check->cardIds,
            ], $checks),
        ];
    }

    /**
     * The composition the KPI above were computed on, section by section, card by card.
     *
     * It duplicates `DeckCard` on purpose, and that is the whole point: a `Deck` is mutable
     * and a stored analysis is not, so without this an old version silently becomes a set of
     * numbers about a deck that no longer exists. It is also the only place a
     * **post-substitution** deck is written down — `RiftboundSideboardSubstitution` moves
     * copies between `main` and `sideboard` before any KPI runs, and nothing in the database
     * records that the analysed deck was the game 2 configuration.
     *
     * The sections are always all six, empty ones included: a reader comparing two versions
     * must be able to tell "no battlefield in this deck" from "this version predates the
     * battlefield section", and only a present-but-empty key says the first.
     *
     * @return array<string, array<string, int>> section id => origin id => copies
     */
    private function snapshot(RiftboundDeckComposition $composition): array
    {
        $piles = [
            'legend' => $this->single($composition->championLegend),
            'champion' => $this->single($composition->chosenChampion),
            'main' => $composition->mainCards,
            'rune' => $composition->runeCards,
            'battlefield' => $composition->battlefields,
            'sideboard' => $composition->sideboardCards,
        ];

        $snapshot = [];
        foreach (self::SNAPSHOT_SECTIONS as $section) {
            $cards = [];
            foreach ($piles[$section] as $originId => $entry) {
                $cards[(string) $originId] = $entry['quantity'];
            }

            ksort($cards);
            $snapshot[$section] = $cards;
        }

        return $snapshot;
    }

    /**
     * The Legend and the Chosen Champion are carried as single cards rather than piles —
     * there is exactly one of each — so they are wrapped into the same shape here instead of
     * giving the snapshot two code paths.
     *
     * @return array<string, array{quantity: int}>
     */
    private function single(?CardRiftbound $card): array
    {
        $originId = $card?->getOriginId();

        return $originId === null || $originId === '' ? [] : [$originId => ['quantity' => 1]];
    }

    /**
     * Caller overrides win over the rules defaults, which in turn win over nothing; the deck
     * sizes and the rune split come from the deck itself unless overridden, so an analysis
     * can be replayed on a hypothetical 45-card build without touching the deck.
     *
     * The turns are sorted here and nowhere else, which is what lets every "first turn
     * reaching X" answer be the earliest one rather than the first one listed.
     *
     * @param array<string, mixed> $parameters
     *
     * @return array<string, mixed>
     */
    private function resolveParameters(RiftboundDeckComposition $composition, array $parameters): array
    {
        $resolved = array_replace(self::DEFAULT_PARAMETERS, [
            'mainDeckSize' => $composition->mainDeckSize,
            'runeDeckSize' => $composition->runeDeckSize,
            'runeSplit' => $composition->runeSplit,
        ], $parameters);

        $resolved['turns'] = array_values(array_map('intval', $resolved['turns']));
        sort($resolved['turns']);

        return $resolved;
    }
}
