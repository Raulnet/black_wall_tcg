<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Play\AdditionalCost;
use App\Plugin\Riftbound\Game\Play\AlternatePlayCost;
use App\Plugin\Riftbound\Game\Play\CardAdditionalCost;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\FormProvenance;
use App\Plugin\Riftbound\Game\Play\PaymentOption;
use App\Plugin\Riftbound\Game\Play\PlayLocation;

/**
 * Une carte de la main que ce siège peut jouer **maintenant** — la carte, son Total Cost, et les
 * façons de le payer.
 *
 * Elle existe parce que trois lecteurs veulent exactement ce triplet et qu'aucun ne doit le
 * recalculer autrement : l'énumération des actions légales (« jouer X figure-t-il ? »), le chemin
 * humain (`POST /action`, qui doit repayer le même coût), et le journal (qui doit nommer ce qui a
 * été dépensé). Deux résolutions séparées auraient divergé sur la question qu'un joueur remarque —
 * une carte cliquable et refusée.
 *
 * **`options` n'est jamais vide** : une carte impayable n'est pas une carte jouable, donc elle
 * n'arrive pas jusqu'ici (`PaymentSolver` `#payable`).
 */
final readonly class RiftboundPlayableCard
{
    /**
     * @param array<string, mixed>          $card    la carte décrite, telle que `RiftboundHandView` la rend
     * @param list<PaymentOption> $options 445/357 — les façons distinctes de payer ce coût (vide
     *                                     seulement pour une carte payable DÉCLARÉE seule,
     *                                     `RiftboundPlayableCards` `#la-forme-declaree-seule`)
     * @param CompiledEffect|null           $effect  ce que la carte exécutera en résolvant (340.1),
     *                                               ou `null` quand elle n'a rien à exécuter — une
     *                                               unité sans capacité, dont la « résolution » est
     *                                               d'entrer sur le plateau (359.2.c)
     * @param bool $isReaction 813.1.c.1 — la carte porte `[Reaction]`, donc un état Closed
     *                         l'autorise (`RiftboundEffectCompiler::isReaction()` `#reaction`)
     * @param bool $isAction   308.1.a — la carte porte `[Action]` **ou** `[Reaction]`, donc un
     *                         Showdown State l'autorise (`RiftboundEffectCompiler::isAction()`
     *                         `#action`). Les deux drapeaux et pas un seul « niveau de
     *                         permission » : la 813.1 les emboîte, mais chacun répond à un état
     *                         différent, et un entier ordonné aurait obligé chaque lecteur à
     *                         connaître l'emboîtement
     * @param list<PlayLocation> $locations 355.2 — les Locations valides pour CETTE carte sur CE
     *                                      plateau, dans l'ordre stable de `#locations`
     * @param list<PlayLocation> $reactionLocations 822.1.b — le SOUS-ENSEMBLE de `locations` où
     *                                      cette carte aurait `[Reaction]`, et `[]` partout ailleurs
     *                                      (`#ambush`)
     * @param bool $carriesAmbush 822.1.a — la carte imprime `[Ambush]`. Porté ici plutôt que
     *                                      redemandé au corpus par chaque lecteur, exactement comme
     *                                      `isReaction` : c'est ce que `PlayCard` reçoit pour
     *                                      appliquer la 355.2.b sans lire d'artefact, et pour relire
     *                                      la 822.3 à la finalisation
     * @param bool $isNonUnitGear 359.2.d — la carte est un « *Non-Unit Gear* », donc elle entre
     *                                      **prête** et à la Base (149.1, 149.2) là où une unité
     *                                      entre **épuisée** à la Location choisie (359.2.c). Voir
     *                                      `#non-unit-gear`
     * @param list<AdditionalCost> $additionalCosts 356.2.b / 805.2 — les coûts additionnels
     *                                      **optionnels** que ce siège peut déclarer ET payer
     *                                      maintenant (`#accelerate`), dans l'ordre où l'offre les
     *                                      énumérera
     * @param array<string, non-empty-list<PaymentOption>> $additionalOptions les façons de payer le
     *                                      TOTAL sous chaque coût déclarable, clefées par son
     *                                      identifiant — voir `#au-plus-un`
     * @param AdditionalCost|null $declared 356.2.b.1 — ce que l'item **Pending** a déclaré, ou ce
     *                                      que l'action en cours déclare (`withDeclared()`) ;
     *                                      `null` pour la forme nue
     * @param array<string, CardCost> $additionalWritten 820.1.c — le montant que la CARTE écrit,
     *                                      clefé par l'identifiant du coût
     * @param array<string, CardCost> $additionalTotals 356.2 — le TOTAL sous chaque coût
     *                                      déclarable, chiffré par le site unique du Total Cost
     */
    public function __construct(
        public string $instanceId,
        public string $cardId,
        public array $card,
        public CardCost $cost,
        public ChainItemKind $kind,
        public array $options,
        public ?CompiledEffect $effect = null,
        public bool $isReaction = false,
        public bool $isAction = false,
        public array $locations = [],
        public array $reactionLocations = [],
        public bool $carriesAmbush = false,
        public bool $isNonUnitGear = false,
        public array $additionalCosts = [],
        public array $additionalOptions = [],
        public ?AdditionalCost $declared = null,
        // 820.1.c — le montant que la CARTE écrit pour un coût additionnel qui en écrit un
        // ({@see AdditionalCost} `#qui-ecrit-le-montant`), clefé par l'identifiant du coût et
        // **absent** pour ceux dont la règle écrit le montant. Porté ici pour la raison qui y met
        // déjà `cost` et `isReaction` : `Game/` ne lit aucun corpus (§7.3).
        public array $additionalWritten = [],
        // 356.2 — le TOTAL sous chaque coût déclarable, chiffré par le site unique
        // ({@see \App\Plugin\Riftbound\Game\Play\CostResolver} `#le-cout-additionnel-dune-carte`)
        // et clefé par l'identifiant du coût. Il est porté plutôt que recalculé parce qu'un coût de
        // CARTE a trois parts qui ne s'additionnent pas au même étage de la chaîne : l'addition
        // d'`appliedTo()` ne saurait en dire que la deuxième.
        public array $additionalTotals = [],
        // 356.2 — ce que la CARTE écrit comme coût additionnel, compilé une fois par l'offre
        // ({@see \App\Plugin\Riftbound\Game\Play\CardAdditionalCost}). `null` quand elle n'en
        // porte pas, ou quand ce moteur ne sait pas le lire.
        public ?CardAdditionalCost $cardAdditional = null,
        // 829.1.c.1 — le coût ALTERNATIF pour lequel cette carte est offerte, `null` quand c'est le
        // sien. Porté ici comme `isReaction` et `carriesAmbush` le sont, et pour la même raison :
        // `PlayCard` est une fonction pure d'un plateau et ne lit aucun corpus, donc ce que la
        // CARTE est lui arrive en argument ({@see \App\Plugin\Riftbound\Game\Play\AlternatePlayCost}).
        public ?AlternatePlayCost $alternateCost = null,
        // 811.1.b — cette carte est jouée depuis sa FACE CACHÉE. Portée ici comme `isReaction` et
        // `carriesAmbush` le sont, et pour la même raison : `Game/` est une fonction pure d'un
        // plateau et ne lit aucun corpus — ce que l'offre a établi (la carte est dans une Facedown
        // Zone d'un lieu contrôlé, cachée à un tour antérieur) lui arrive en argument.
        //
        // **Ce n'est PAS un `AlternatePlayCost`** : celui-là dit POUR QUOI une carte est jouée
        // (829.1.c.1) et décide de sa SORTIE de Chain (829.1.b.1) ; celui-ci dit D'OÙ, ce que
        // `ChainItem::$origin` portera (420.1.a, schéma 1.51). Le coût, lui, se dérive de
        // l'origine au site unique du Total Cost ({@see \App\Plugin\Riftbound\Game\Play\CostResolver}
        // `#le-cout-dune-cachee`), donc rien n'est recopié.
        public bool $fromFacedown = false,
        // 420.1.a / 317 (task-210) — cette carte est jouée depuis le BANNISSEMENT, sous la permission qu'un effet
        // y a posée jusqu'à la prochaine Ending Phase de ce siège ({@see \App\Plugin\Riftbound\Game\CardInstance}
        // `#jouable-depuis-le-bannissement`). Portée ici comme `fromFacedown`, et pour la même raison : D'OÙ, ce
        // que `PlayCard::begin()` ouvre (`#la-quatrieme`) ; le coût reste l'imprimé (« *You still pay its costs* »).
        public bool $fromBanishment = false,
        // <a id="lentree-du-calcul"></a>
        // 356 — l'ENTRÉE du Total Cost : l'imprimé, ou le coût alternatif qui le REMPLACE
        // (829.1.c.1), avant la 356.2, la 356.3, la 356.4 et la 356.6. `cost` porte la SORTIE, et
        // c'est elle que l'offre publie ; `PlayCard::complete()` recalcule le total depuis
        // celle-ci, au site unique, sur le plateau COURANT (358.2). Lui passer `cost` appliquait
        // deux fois chaque remise et chaque surcoût — le défaut que la task-140 a mesuré en
        // payant `Production Surge` (2 Energy offertes, 0 payée). `null` pour une carte que rien
        // n'a chiffrée (un double de test) : l'appelant retombe alors sur `cost`.
        public ?CardCost $baseCost = null,
        /**
         * 420.3.b (task-161) — les termes qu'une résolution PARQUÉE impose au prix de ce sort
         * (`RiftboundPlayableCards` `#les-termes-dune-frame`), `null` pour une carte jouée par son
         * contrôleur. Redérivés à chaque lecture, portés ici pour `complete()`.
         */
        public ?\App\Plugin\Riftbound\Game\Play\LimitedPlayCost $limitedCost = null,
        /**
         * <a id="la-provenance"></a>
         * 356.1.a / 366.2.a (task-206) — d'OÙ vient CETTE forme de la carte, quand ce n'est pas d'elle-même :
         * une même instance peut être offerte deux fois, sous son coût imprimé et sous un coût qu'un fait du
         * tour ouvre (`Jhin, Meticulous Killer`). `null` pour la forme imprimée ({@see FormProvenance}
         * `#trois-provenances`).
         */
        public ?FormProvenance $provenance = null,
        /**
         * 356.2.b.1 (task-206) — la provenance de chaque coût déclarable qu'un AUTRE objet offre, clefée par
         * l'identifiant de sa forme (`Dragon Roost`, `Syndra, Transcendent`). Absente pour un coût que la carte
         * imprime.
         *
         * @var array<string, list<FormProvenance>>
         */
        public array $declaredProvenances = [],
        /**
         * 356.2.b.1 / 355.2.b (task-206) — les Locations où un LIEU offre son coût à cette carte, et la provenance
         * de chacune (`RiftboundPlayableCards` `#le-cout-dun-lieu`) : la forme `offered` n'existe qu'à elles.
         *
         * @var array<string, FormProvenance>
         */
        public array $offeredAt = [],
        /**
         * 820.1.c.2 (task-206) — la clef de la forme déclarée quand elle n'est pas la valeur de `$declared` : une
         * COMBINAISON d'instances de `[Repeat]` (`repeat.0.2`, `AdditionalCost` `#les-combinaisons`). `null` sinon.
         */
        public ?string $declaredForm = null,
    ) {
    }

    /** 356.2.b.1 — la clef de la forme déclarée (`$declaredForm`, ou la valeur du coût), `null` pour la nue. */
    public function declaredKey(): ?string
    {
        return $this->declaredForm ?? $this->declared?->value;
    }

    /**
     * 820.1.c.2 (task-206) — les clefs des formes déclarables à toute Location, dans l'ordre de l'offre : la valeur
     * d'un coût, ou une combinaison de `[Repeat]` (`#au-plus-un`).
     *
     * @return list<string>
     */
    public function declarableForms(): array
    {
        return array_values(array_filter(
            array_map(strval(...), array_keys($this->additionalOptions)),
            static fn (string $form): bool => $form !== AdditionalCost::Offered->value,
        ));
    }

    /**
     * 355.2.b (task-206) — les Locations qu'un coût OFFERT impose, dans l'ordre du plateau (`#le-cout-dun-lieu`).
     *
     * @return list<PlayLocation>
     */
    public function offeredLocations(): array
    {
        return array_map(PlayLocation::fromId(...), array_keys($this->offeredAt));
    }

    /**
     * 356.2.b — les coûts déclarables À CETTE Location : ceux de toutes, plus celui qu'un lieu y offre.
     *
     * @return list<AdditionalCost>
     */
    public function declarableCostsAt(?PlayLocation $location): array
    {
        return $location !== null && isset($this->offeredAt[$location->id()])
            ? [...$this->additionalCosts, AdditionalCost::Offered]
            : $this->additionalCosts;
    }

    /**
     * 356.1.a (task-206) — cette offre est-elle celle que l'identifiant nomme ? Sa provenance PROPRE
     * (`#la-provenance`) doit y être écrite, et une offre sans provenance propre répond à tout identifiant
     * qui n'en nomme pas une autre : `play:{id}@turn` désigne la forme ouverte, `play:{id}` l'imprimée.
     *
     * @param list<string> $provenanceIds ce que l'identifiant écrit après ses `@`
     */
    public function isTheForm(array $provenanceIds): bool
    {
        if ($this->provenance !== null) {
            return in_array($this->provenance->id(), $provenanceIds, true);
        }

        return !in_array(FormProvenance::TURN, $provenanceIds, true);
    }

    /**
     * <a id="les-provenances-dune-forme"></a>
     * **356.2.b.1 — les provenances de la forme que l'identifiant `play:` nomme** : celle de la carte offerte
     * (`#la-provenance`), puis celles du coût déclaré. Vide pour toute forme imprimée — le cas de toutes les
     * formes d'avant la task-206 —, et c'est ce que `PlayCard::begin()` vérifie à l'étape 2
     * ({@see FormProvenance} `#verifiee-a-letape-2`).
     *
     * @return list<FormProvenance>
     */
    public function provenancesFor(?string $declaredKey, ?string $locationId = null): array
    {
        // 355.2.b — le coût qu'un LIEU offre a la provenance du lieu de CETTE Location (`$offeredAt`).
        $declared = $declaredKey === AdditionalCost::Offered->value
            ? (isset($this->offeredAt[(string) $locationId]) ? [$this->offeredAt[(string) $locationId]] : [])
            : ($declaredKey === null ? [] : ($this->declaredProvenances[$declaredKey] ?? []));

        return [...($this->provenance === null ? [] : [$this->provenance]), ...$declared];
    }

    /**
     * `#lentree-du-calcul` — ce que `PlayCard::complete()` reçoit : l'entrée du calcul, jamais sa
     * sortie.
     */
    public function costToRecompute(): CardCost
    {
        return $this->baseCost ?? $this->cost;
    }

    /**
     * `#lentree-du-calcul` — le coût additionnel de CARTE que le recalcul doit appliquer : le
     * DÉCLARÉ (356.2.b.1) ou l'OBLIGATOIRE (356.2.a.1), que l'entrée du calcul ne porte pas.
     */
    public function additionalCostToRecompute(): ?CardAdditionalCost
    {
        if ($this->baseCost === null) {
            return $this->declaredAdditionalCost();
        }

        return $this->declaredAdditionalCost()
            ?? ($this->cardAdditional?->optional === false ? $this->cardAdditional : null);
    }

    /**
     * **356.2.b — les coûts additionnels que ce siège peut DÉCLARER sur cette carte, maintenant.**
     *
     * <a id="au-plus-un"></a>
     * ## Un seul déclaré par pose aujourd'hui, et la borne est mesurée
     *
     * `additionalOptions` est clefé par **un** identifiant de coût et non par une combinaison, et
     * c'est exact sur tout le corpus, mesuré plutôt que supposé : **aucune carte ne porte à la fois
     * `[Accelerate]` (805) et `[Repeat]` (820)** — la 805.1.a réserve le premier aux unités et les 20
     * nœuds `[Repeat]` sont ailleurs —, la 805.4 rend deux `[Accelerate]` redondants, et la seule
     * carte à plusieurs `[Repeat]` (`Curtain Call`, unl-182-219) est refusée par son nom
     * (`additional_cost:repeat:instances`). L'offre énumère donc, par Location, la forme nue puis
     * une forme par coût déclarable.
     *
     * **Le jour où une carte en portera DEUX déclarables ensemble** — la 820.3 est la voie la plus
     * courte —, ce sera une liste de **combinaisons** et non deux clefs, parce qu'un joueur pourra
     * les déclarer ensemble et que le total les additionne. La borne est ici plutôt que dans un
     * commentaire de l'offre, à côté de la structure qu'elle décrit.
     *
     * @return list<AdditionalCost>
     */
    public function declarableCosts(): array
    {
        return $this->additionalCosts;
    }

    /**
     * La même carte, avec le coût additionnel que l'action DÉCLARE (356.2.b.1).
     *
     * Une copie plutôt qu'un champ mutable, la stance de `forReactionWindow()` : cet objet est le
     * verdict d'une lecture du plateau, et le muter ferait qu'un lecteur plus tardif lise autre
     * chose que ce que l'offre a construit.
     */
    public function withDeclared(?AdditionalCost $declared, ?string $form = null): self
    {
        return new self(
            $this->instanceId,
            $this->cardId,
            $this->card,
            $this->cost,
            $this->kind,
            $this->options,
            $this->effect,
            isReaction: $this->isReaction,
            isAction: $this->isAction,
            locations: $this->locations,
            reactionLocations: $this->reactionLocations,
            carriesAmbush: $this->carriesAmbush,
            isNonUnitGear: $this->isNonUnitGear,
            additionalCosts: $this->additionalCosts,
            additionalOptions: $this->additionalOptions,
            declared: $declared,
            additionalWritten: $this->additionalWritten,
            additionalTotals: $this->additionalTotals,
            cardAdditional: $this->cardAdditional,
            alternateCost: $this->alternateCost,
            fromFacedown: $this->fromFacedown,
            fromBanishment: $this->fromBanishment,
            baseCost: $this->baseCost,
            limitedCost: $this->limitedCost,
            provenance: $this->provenance,
            declaredProvenances: $this->declaredProvenances,
            offeredAt: $this->offeredAt,
            declaredForm: $form,
        );
    }

    /**
     * **356 — le Total Cost de la forme DÉCLARÉE**, imprimé compris.
     *
     * Elle passe par la **même** addition que `PlayCard::complete()` et que l'attente `pay`
     * ({@see AdditionalCost} `#un-seul-calcul`) : trois lecteurs, une fonction, donc aucun écart
     * possible sur le chiffre qu'on demande à un joueur de payer.
     */
    public function totalCost(): CardCost
    {
        if ($this->declared === null) {
            return $this->cost;
        }

        // 356.2 — le total que l'offre a chiffré au site unique quand elle l'a publié, et l'addition
        // de la 356.2 sinon. Les deux rendent le même nombre pour `[Accelerate]` et `[Repeat]` ;
        // pour un coût de CARTE, seul le premier sait lire sa remise et son écrasement de base.
        return $this->additionalTotals[(string) $this->declaredKey()]
            ?? $this->declared->appliedTo($this->cost, $this->writtenCostFor($this->declaredKey()));
    }

    /**
     * **445 / 357 — les façons de payer une forme donnée**, ou `[]` quand cette forme-là n'est pas
     * payable **maintenant**.
     *
     * <a id="vide-est-atteignable"></a>
     * ## Le vide n'est pas une erreur ici, à la différence de `options`
     *
     * `options` (la forme nue) n'est vide que dans un cas : la carte n'est payable que DÉCLARÉE
     * (`RiftboundPlayableCards` `#la-forme-declaree-seule`, `Wallop`), et sa forme nue n'est alors
     * pas énumérée du tout. La forme **déclarée**, elle, peut cesser
     * d'être payable pendant que le joueur paie : la 445.2.c le laisse taper ses runes dans
     * n'importe quel ordre, et recycler pour un domaine qui ne sert pas peut rendre le surcoût hors
     * d'atteinte.
     *
     * Ce n'est donc **pas** un état illégal mais l'état que la 445 décrit déjà — le pool ne couvre
     * pas, l'item reste Pending, l'attente continue de servir le reste dû, et la 445.2.a laisse
     * reprendre (`RiftboundPaymentAction` `#deux-choses-a-achever`). Lever ici ferait planter un pas
     * parfaitement légal.
     *
     * @return list<PaymentOption>
     */
    public function optionsFor(AdditionalCost|string|null $declared): array
    {
        return $declared === null
            ? $this->options
            : ($this->additionalOptions[is_string($declared) ? $declared : $declared->value] ?? []);
    }

    /**
     * **820.1.c — le montant que la CARTE écrit pour le coût DÉCLARÉ**, ou `null`.
     *
     * Le `null` couvre trois absences que l'appelant traite pareil, et c'est ce qui rend le
     * prédicat d'`AdditionalCost` `#qui-ecrit-le-montant` suffisant chez lui : rien n'est déclaré,
     * le coût déclaré écrit son montant dans la RÈGLE (`[Accelerate]`), ou la carte ne porte pas
     * ce coût du tout — auquel cas `assertDeclaredCosts()` l'a déjà refusé.
     */
    /**
     * <a id="le-cout-additionnel-a-payer"></a>
     * **356.2 — le coût additionnel que `complete()` doit ENCORE appliquer**, ou `null`.
     *
     * Il rend le coût compilé pour la seule forme **déclarée** (356.2.b.1) : un coût OBLIGATOIRE
     * (356.2.a.1) est déjà dans `cost`, que l'offre a chiffré avec lui — le repasser ferait payer
     * deux fois ce que la carte demande une fois.
     */
    public function declaredAdditionalCost(): ?CardAdditionalCost
    {
        return $this->declared === AdditionalCost::Card ? $this->cardAdditional : null;
    }

    /**
     * **730.2 / 357.2 — l'XP que ce Play dépense**, `0` quand il n'en dépense pas.
     *
     * Il est lu séparément du reste parce que l'XP ne passe PAS par le Rune Pool (163) : il ne
     * s'additionne à aucun `CardCost`, donc ni `cost` ni `totalCost()` ne le portent — et un coût
     * OBLIGATOIRE en XP le doit **aussi**, là où ses ressources sont déjà dans `cost`.
     */
    public function additionalXpCost(): int
    {
        if ($this->cardAdditional === null) {
            return 0;
        }

        $applies = !$this->cardAdditional->optional || $this->declared === AdditionalCost::Card;

        return $applies ? $this->cardAdditional->costs->xp : 0;
    }

    public function writtenCostFor(AdditionalCost|string|null $declared): ?CardCost
    {
        return $declared === null ? null : ($this->additionalWritten[is_string($declared) ? $declared : $declared->value] ?? null);
    }

    /**
     * **338.1 / 822.1.b — la même carte telle que la FENÊTRE de Reactions l'offre**, ou `null` si
     * elle n'y a pas sa place.
     *
     * <a id="ambush"></a>
     * ## Deux façons d'entrer dans la fenêtre, et une seule des deux restreint les Locations
     *
     * | La carte | Ce qu'elle rend | Pourquoi |
     * |---|---|---|
     * | imprime `[Reaction]` (813.1.c.1) | **elle-même**, Locations intactes | la permission ne connaît aucune condition — une Reaction se joue à sa Base comme ailleurs |
     * | porte `[Ambush]` (822.1.b) | une copie **restreinte** à `reactionLocations` | « *I have [Reaction] **as long as** I'm being played to a battlefield where you control Units* » — la poser ailleurs, c'est ne pas avoir la permission |
     * | ni l'un ni l'autre | `null` | 338.1.a.2 |
     *
     * **La restriction est ce que la seconde ligne coûte, et l'oublier serait le défaut.** Sans elle,
     * la fenêtre offrirait `play:{instance}:base` à une unité Ambush — un geste que le Process of
     * Play refuserait aussitôt (338.1.a.2), c'est-à-dire exactement la « carte cliquable et refusée »
     * que `RiftboundSeatOffer` `#filtre` existe pour empêcher.
     *
     * **Une copie plutôt qu'un champ lu par l'énumérateur** : `RiftboundTurnActions::playActions()`
     * lit `locations()` et rien d'autre, donc les trois fenêtres (Main Phase, Reactions, Showdown)
     * partagent un seul énumérateur. Lui apprendre à choisir entre deux listes selon le moment aurait
     * remis la règle du timing dans le passage qui n'en connaît aucune.
     */
    public function forReactionWindow(): ?self
    {
        if ($this->isReaction) {
            return $this;
        }

        if ($this->reactionLocations === []) {
            return null;
        }

        return new self(
            $this->instanceId,
            $this->cardId,
            $this->card,
            $this->cost,
            $this->kind,
            $this->options,
            $this->effect,
            isReaction: true,
            isAction: $this->isAction,
            locations: $this->reactionLocations,
            reactionLocations: $this->reactionLocations,
            carriesAmbush: $this->carriesAmbush,
            isNonUnitGear: $this->isNonUnitGear,
            additionalCosts: $this->additionalCosts,
            additionalOptions: $this->additionalOptions,
            declared: $this->declared,
            additionalWritten: $this->additionalWritten,
            additionalTotals: $this->additionalTotals,
            cardAdditional: $this->cardAdditional,
            alternateCost: $this->alternateCost,
            fromFacedown: $this->fromFacedown,
            fromBanishment: $this->fromBanishment,
            baseCost: $this->baseCost,
            limitedCost: $this->limitedCost,
            provenance: $this->provenance,
            declaredProvenances: $this->declaredProvenances,
            offeredAt: $this->offeredAt,
            declaredForm: $this->declaredForm,
        );
    }

    /**
     * <a id="non-unit-gear"></a>
     * **359.2.d — ce que le moteur doit savoir de la CARTE pour la faire entrer, et rien de plus.**
     *
     * ```
     * 149.1.   Gear enter play Ready.
     * 149.2.   Gear can only be played to a player's Base unless an effect specifies otherwise.
     * 359.2.c. If it is a Unit, it enters the Board exhausted at the Location that was chosen.
     * 359.2.d. If it is a Non-Unit Gear, it enters the Board Ready at the player's Base.
     * ```
     *
     * `ChainItemKind::Permanent` ne le dit pas et n'a pas à le dire — son propre docblock l'écrit
     * depuis la task-03 : « *Ce cas ne dit toujours pas quelle sorte de permanent … ce qui les
     * distingue (359.2.c contre 359.2.d) est une propriété de la carte, **résolue par le corpus au
     * moment de jouer***. » C'est ce champ, et il voyage comme `cost` et `carriesAmbush` : un
     * **argument** de `PlayCard::complete()`, jamais une lecture d'artefact depuis `Game/`.
     *
     * **Aucune montée de schéma, et c'est structurel** : la 337.2 fait résoudre un permanent *dès
     * sa finalisation*, donc `complete()` et l'entrée sur le plateau se produisent dans le **même
     * pas**. Le fait n'a jamais à survivre à un snapshot — un item Pending qui attend son paiement
     * (445) le verra recalculé par l'offre au pas suivant, depuis le même corpus.
     */
    public function isNonUnitGear(): bool
    {
        return $this->isNonUnitGear;
    }

    /**
     * 355.2 — les Locations où cette carte peut entrer, dans l'ordre où elles seront énumérées.
     *
     * <a id="locations"></a>
     * **Portées et jamais recalculées**, pour la raison qui met déjà `cost` et `options` ici : la
     * liste dépend du **plateau** (quels Battlefields ce siège contrôle) et trois lecteurs la
     * veulent — l'énumération des actions, le Process of Play qui vérifie la Location retenue, et le
     * journal qui doit nommer où la carte est entrée. Deux calculs auraient divergé sur la question
     * qu'un joueur remarque : une case où l'on peut lâcher la carte et qui refuse.
     *
     * **La Base est toujours première** (355.2.a la nomme en premier, et elle est la seule
     * inconditionnelle), ce qui donne son sens à « la première offerte » du côté des politiques CPU
     * — `FirstPlayThenFirstMovePolicy` `#aveu` joue donc à la Base, et l'avoue par cet ordre plutôt
     * que par un `if`.
     *
     * Vide pour une carte qui n'entre nulle part — un sort (359.3.d l'envoie au Trash) : ce n'est
     * pas un manque, c'est la 355.2 lue à la lettre, « *For Units* ».
     *
     * @return list<PlayLocation>
     */
    public function locations(): array
    {
        return $this->locations;
    }

    /**
     * La Location par défaut de cette carte — celle qu'un appelant sans destination doit prendre.
     *
     * `PlayLocation::base()` pour un sort, qui n'entre nulle part : le Process of Play réclame une
     * Location pour toute carte (354), et la Base est la valeur qui ne veut rien dire pour lui
     * plutôt qu'une seconde branche dans `PlayCard`.
     */
    public function defaultLocation(): PlayLocation
    {
        return $this->locations[0] ?? PlayLocation::base();
    }

    /**
     * **445.1 — le Rune Pool couvre-t-il déjà ce coût**, de sorte qu'il n'y ait plus rien à taper ?
     *
     * <a id="pool-couvre"></a>
     * ## Le critère a remplacé « il n'y a qu'une façon de payer » (sous-tranche 5.1.3)
     *
     * `needsAPaymentDecision()` répondait « plus d'une option », donc une carte à 1 Energy devant
     * une seule rune prête était jouée **en épuisant cette rune** sans que le joueur l'ait cliquée.
     * C'était un rang de paiement sous un autre nom — un choix pré-fait par le serveur —, et le ⚖️
     * de 5.1 le refuse mot pour mot : « *rien n'est énuméré, rien n'est choisi pour lui* ». C'est
     * **le joueur** qui tape ses runes (445.2.c), ou la politique CPU (`RiftboundDiscretionaryAction`
     * `#tape-puis-pose`) ; le Process of Play ne fait que retirer du pool ce que la 445.1 y trouve.
     *
     * **Une option vide EST « le pool couvre »**, et la réciproque tient aussi : `PaymentSolver`
     * `#pool-dabord` déduit le pool avant d'énumérer, donc un coût couvert laisse toujours le plan
     * VIDE parmi les options.
     *
     * <a id="pas-la-premiere"></a>
     * **Mais ce n'est pas forcément la PREMIÈRE, et lire `options[0]` était faux** (task-104) : un
     * coût à Power **sans domaine** (809.1.c.1, 135.2.e.5) fait énumérer une répartition par
     * domaine (`PaymentSolver` `#any-power`), donc un pool qui couvre côtoie des options qui
     * tapent une rune de trop — et l'ordre des répartitions est celui de `ksort`, c'est-à-dire
     * arbitraire. Faire dépendre une question de RÈGLE de cet ordre-là répondait « le pool ne
     * couvre pas » sur un pool qui couvrait. La question porte donc sur l'ENSEMBLE des options.
     *
     * **Une liste VIDE répond `false`**, et c'est un cas réel depuis la 356.2.b : la forme déclarée
     * peut cesser d'être payable pendant qu'on paie (`#vide-est-atteignable`). « Le pool ne couvre
     * pas » est la réponse exacte — l'item reste Pending, l'attente continue de servir le reste dû,
     * et la 445.2.a laisse reprendre.
     */
    public function coveredByPool(): bool
    {
        // 356 — la forme DÉCLARÉE et pas l'imprimée : un joueur qui annonce un `[Accelerate]` doit
        // payer 1 Energy et 1 Power de plus, donc un pool qui couvrait l'imprimé peut ne plus
        // couvrir le total (`AdditionalCost` `#la-356-existe-enfin`).
        foreach ($this->optionsFor($this->declaredKey()) as $option) {
            if ($option->isEmpty()) {
                return true;
            }
        }

        return false;
    }
}
