<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Play\CardCost;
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
     * @param non-empty-list<PaymentOption> $options 444/357 — les façons distinctes de payer ce coût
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
    ) {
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
     * (444) le verra recalculé par l'offre au pas suivant, depuis le même corpus.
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
     * **444.1 — le Rune Pool couvre-t-il déjà ce coût**, de sorte qu'il n'y ait plus rien à taper ?
     *
     * <a id="pool-couvre"></a>
     * ## Le critère a remplacé « il n'y a qu'une façon de payer » (sous-tranche 5.1.3)
     *
     * `needsAPaymentDecision()` répondait « plus d'une option », donc une carte à 1 Energy devant
     * une seule rune prête était jouée **en épuisant cette rune** sans que le joueur l'ait cliquée.
     * C'était un rang de paiement sous un autre nom — un choix pré-fait par le serveur —, et le ⚖️
     * de 5.1 le refuse mot pour mot : « *rien n'est énuméré, rien n'est choisi pour lui* ». C'est
     * **le joueur** qui tape ses runes (444.2.c), ou la politique CPU (`RiftboundDiscretionaryAction`
     * `#tape-puis-pose`) ; le Process of Play ne fait que retirer du pool ce que la 444.1 y trouve.
     *
     * **Une option vide EST « le pool couvre »**, et la réciproque tient aussi : `PaymentSolver`
     * `#pool-dabord` déduit le pool avant d'énumérer, donc un coût couvert ne laisse qu'un plan —
     * le plan vide — et une seule option, sans source. Lire `options[0]` suffit donc, et il n'y a
     * pas de cas où une option vide en côtoierait une autre.
     */
    public function coveredByPool(): bool
    {
        return $this->options[0]->isEmpty();
    }
}
