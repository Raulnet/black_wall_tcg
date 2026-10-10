<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **« Cet objet a-t-il ce mot-clef ? »** — la question de la 810.3 et de la 822.4, posée une fois
 * pour les deux moitiés qu'elle a toujours eues : ce que la carte **imprime**, et ce qu'un effet lui
 * **accorde** (479.3).
 *
 * ```
 * 479.3.   Ability-Altering Effects … grant, remove, or replace the abilities of Game Objects.
 * 810.2.   Multiple instances of Ganking are redundant.
 * 810.3.   Ganking, and whether or not a unit has Ganking, is a characteristic of the Unit.
 * ```
 *
 * <a id="pourquoi-pas-le-layersresolver"></a>
 * ## Pourquoi ce n'est pas une méthode du `LayersResolver`
 *
 * Parce que ce dernier répond à « **combien** de Might », et que la 479.4 est ce qui rend cette
 * question chère : trois sous-couches, un point fixe (478), un ordre (482.3). Un mot-clef de
 * permission n'a rien de tout ça — la 810.2 le dit en un mot, « *redundant* » —, donc lui faire
 * traverser cet appareil aurait fait payer un calcul de caractéristique à une lecture qui n'en est
 * pas une.
 *
 * Les deux classes lisent **les mêmes deux sources** (`PrintedCharacteristics` et
 * `Boardgame::activeEffectsOn()`) et ce n'est pas une duplication : `LayersResolver::abilityLayer()`
 * **somme** (807.2), celle-ci **constate** (810.2). Ce sont deux règles opposées sur la même donnée,
 * et les écrire ensemble aurait demandé le prédicat que le ⚖️ n°1 a refusé
 * (`GrantableKeyword` `#pas-de-predicat`).
 *
 * <a id="frontiere"></a>
 * ## Elle vit dans `Game/` et ne lit pourtant aucun corpus
 *
 * L'imprimé arrive par `PrintedCharacteristics`, l'interface que la task-23 a posée exactement pour
 * ça — le corpus en partie réelle (`RiftboundPrintedCharacteristics`), une map déclarée dans un
 * scénario (`DeclaredCharacteristics`). C'est ce qui permet à `StandardMove` de gagner la 144.4.c.1
 * **sans** cesser d'être la fonction pure d'un plateau que `#pas-le-type` décrit : la dépendance
 * pointe vers l'intérieur, comme celle de `Cleanup` vers `UnitMight`.
 *
 * <a id="un-seul-lecteur"></a>
 * ## Un seul lecteur, parce que l'offre et le refus doivent dire la même chose
 *
 * `StandardMove::destinations()` construit l'offre et `StandardMove::perform()` la revérifie
 * (`offers()`), donc les deux passent **ici**. C'est la discipline que `RiftboundMoveView`
 * `#retenue` énonce pour la retenue de Move — « *deux réponses tirées de deux lectures finiraient
 * par diverger* » — appliquée à la permission plutôt qu'au refus.
 *
 * <a id="une-troisieme-famille"></a>
 * ## Une TROISIÈME famille depuis la task-57 — et elle n'est pas une permission
 *
 * `TriggeredKeyword` (816, Temporary) rejoint l'union sans qu'une ligne de corps ne bouge, et
 * c'est ce que `#un-seul-lecteur` promettait. La 816.3 écrit exactement la phrase que la 810.3
 * écrit pour Ganking — « *is a characteristic of the permanent and may be checked or referenced by
 * other Game Effects* » —, donc la question posée est la **même** : imprimé, accordé à durée,
 * accordé en continu, un booléen (816.2 : « *redundant* »).
 *
 * Ce qui change est **qui demande** : les deux permissions sont lues par un geste qui va être
 * offert (`StandardMove`, `AmbushPermission`), celle-ci par le **détecteur de déclenchements**, qui
 * s'en sert pour fabriquer une capacité que nul artefact ne porte (`RiftboundTriggerDetector`
 * `#temporary-synthetise`). La lecture est la même ; ce qu'on en fait ne l'est pas.
 *
 * @see MoveKeyword       810 — la première famille qui passe par ici
 * @see PlayKeyword       822 — la seconde, arrivée à la tranche 2
 * @see TriggeredKeyword  816 — la troisième, et la première qui n'accorde aucune permission
 * @see GrantableKeywords le registre des familles
 */
final readonly class KeywordsResolver
{
    /** 363 — la collecte des passives du Board, écrite une fois (`#une-passive-de-soi`). */
    private LayersResolver $layers;

    public function __construct(
        private PrintedCharacteristics $printed,
    ) {
        // Construit ici plutôt qu'injecté, la stance de `BoardPopulation` chez `LayersResolver` :
        // il ne lit que la couche 0 et le plateau, et ne connaît pas cette classe.
        $this->layers = new LayersResolver($printed);
    }

    /**
     * **810.2 / 822.2 — un booléen, jamais un compte.**
     *
     * « *Multiple instances … are redundant* » : imprimé, accordé, ou les deux, la réponse est la
     * même. C'est l'exact contraire de la 807.2 (« *the values are summed* »), et c'est pourquoi
     * cette méthode ne prend **pas** un `MightKeyword` — le type dit lequel des deux régimes
     * s'applique, et un lecteur qui veut sommer doit passer par `LayersResolver`.
     *
     * L'accordé est cherché **par cible** dans les effets actifs du plateau, exactement comme
     * `LayersResolver::abilityLayer()` cherche le sien : c'est la même liste, dans le même ordre,
     * et la 3d (317.2.c) les en retire au même moment.
     */
    public function has(
        Boardgame $game,
        CardInstance $card,
        MoveKeyword|PlayKeyword|TriggeredKeyword $keyword,
    ): bool {
        if ($this->printed->hasKeyword($card, $keyword)) {
            return true;
        }

        foreach ($game->activeEffectsOn($card->instanceId) as $effect) {
            if ($effect->layer === EffectLayer::Ability && $effect->keyword === $keyword) {
                return true;
            }
        }

        return $this->grantedByAContinuousAbility($game, $card, $keyword);
    }

    /**
     * **828.1.c — la TROISIÈME origine d'une permission**, depuis la task-41 (tranche 3).
     *
     * ```
     * 828.1.b.1. [Empowered] > [Text] is functionally short for "While I have the Empowered status,
     *            this card gains '[Text]'."
     * 810.2.     Multiple instances of Ganking are redundant.
     * ```
     *
     * <a id="continue"></a>
     * ## Une source de plus et pas un second lecteur — c'est tout l'objet de `#un-seul-lecteur`
     *
     * Sept nœuds du corpus disent « *[Empowered] > I have [Ganking]* ». La permission qu'ils
     * accordent doit atteindre `StandardMove` par **ce** chemin et pas un autre : l'offre
     * (`destinations()`) et le refus (`perform()`) passent tous deux ici, donc une lecture posée
     * ailleurs les ferait diverger — une destination offerte que l'exécution refuserait, ce que
     * `#un-seul-lecteur` existe pour empêcher.
     *
     * **La 810.2 rend l'ordre indifférent** : imprimé, accordé à durée, accordé en continu, la
     * réponse est la même. Le contrôle est posé en **dernier** pour la seule raison qui compte
     * ici — c'est le seul des trois qui lise un statut de l'objet en plus du corpus, donc le plus
     * cher, et le premier `true` court-circuite.
     *
     * <a id="pas-la-passive-amie"></a>
     * ## `friendlyGrants()` EST LU depuis la task-149 — et ce qui suit est l'aveu qu'elle a refermé
     *
     * La boucle manquante est écrite (`#une-passive-de-soi`, `#la-meme-collecte`) : une passive
     * du Board qui accorde une permission ou une capacité synthétisée à une POPULATION atteint
     * `has()` par la collecte du `LayersResolver`. Le récit de l'aveu est gardé tel quel parce
     * qu'il dit pourquoi la collecte n'est pas recopiée ici.
     *
     * La 363 (`PassiveAbility`) sait depuis la task-43 accorder un `MoveKeyword`/`PlayKeyword` tout
     * autant qu'un `MightKeyword` — `GrantableKeywords::tryFrom()` ne distingue pas la famille —,
     * mais cette méthode ne relit que `empoweredGrants()` (828). Une passive amie qui accorderait
     * `[Ganking]` ou `[Ambush]` échapperait donc à `has()`, exactement le défaut que
     * `#un-seul-lecteur` existe pour éviter s'il avait un occupant.
     *
     * **Il n'en a aucun aujourd'hui, mesuré sur les 1 180 artefacts** : les capacités `static` non
     * conditionnées qui accordent un mot-clef (52 nœuds) portent `assault`, `shield`, `deflect`,
     * `vision`, `accelerate`, `quick_draw`, `weaponmaster` ou `tank` — jamais `ganking` ni
     * `ambush`. C'est pourquoi `abilityLayer()` (`LayersResolver`) applique déjà `friendlyGrants()`
     * sans qu'il ait fallu toucher ce fichier : `MightKeyword::cases()` couvre tout ce que le
     * corpus accorde par cette voie. Le jour où une carte accordera une permission de Move par une
     * passive amie, c'est ICI qu'il faudra ajouter la boucle manquante — pas dans
     * `LayersResolver`, qui ne connaît que les mots-clefs de Might.
     *
     * **⚠️ ET LA TROISIÈME FAMILLE NE CHANGE RIEN À CET AVEU, re-mesuré le 2026-09-03** (task-57) :
     * sur les **huit** cartes du corpus qui accordent `[Temporary]`, **zéro** le fait par une
     * passive (363) ou par un `[Empowered] >` (828) — les huit l'accordent depuis un `spell_effect`
     * ou une capacité `triggered`, c'est-à-dire par un `modifier` exécuté à la résolution, qui
     * atterrit dans `Boardgame::activeEffectsOn()` et que la première boucle lit déjà. L'aveu reste
     * donc exact pour les trois familles, et il reste **daté** : c'est une vacuité du corpus, pas
     * une borne de règle (`EventProducer` `#vacuite`).
     *
     * <a id="le-niveau"></a>
     * ## ⚠️ LA QUATRIÈME FAMILLE, ELLE, A UN OCCUPANT — et c'est pourquoi elle est lue ici
     *
     * ```
     * 824.1.b.1. It is functionally short for "While you have [N] or more XP, this card gains '[Text]'."
     * 824.1.c.   As long as the controlling player has [N] XP, then the Dependent Ability will be Active.
     * ```
     *
     * Une Level Ability (824) accorde bel et bien une permission de Move dans le corpus :
     * `Gustwalker` (unl-075-219) écrit « *[Level 3] I have +1 [M] and [Ganking]* », et `[Ganking]`
     * est un `MoveKeyword` que `LayersResolver::abilityLayer()` ne voit **jamais** — il ne boucle
     * que sur `MightKeyword::cases()`. L'aveu de `#pas-la-passive-amie` cessait donc d'être sans
     * conséquence pour cette famille-là : la carte aurait été jouable en promettant une permission
     * que rien n'aurait accordée, le silence exact que `#un-seul-lecteur` existe pour empêcher.
     *
     * **C'est la seule des quatre qui demande le PLATEAU**, et `has()` le reçoit déjà : la condition
     * est un prédicat sur une ressource du **joueur** (`PlayerXpAtLeast`), pas un booléen de
     * l'objet.
     */
    private function grantedByAContinuousAbility(
        Boardgame $game,
        CardInstance $card,
        MoveKeyword|PlayKeyword|TriggeredKeyword $keyword,
    ): bool {
        // 824.1.c — la QUATRIÈME origine, et la seconde Dependent Ability (`#le-niveau`). Elle est
        // lue AVANT l'Empowered parce qu'elle ne demande aucun statut : les deux sont indépendantes
        // et la 810.2 rend l'ordre indifférent, mais lire d'abord celle qui n'a pas de garde évite
        // de faire dépendre une permission de niveau d'un statut sans rapport.
        foreach ($this->printed->levelGrants($card) as $level) {
            if ($level->grant->layer !== EffectLayer::Ability || $level->grant->keyword !== $keyword) {
                continue;
            }

            if ($level->condition->isSatisfiedBy($game, $card->controllerIndex(), $card->instanceId, EventFacts::none())) {
                return true;
            }
        }

        if ($this->grantedBySelf($game, $card, $keyword)) {
            return true;
        }

        // 442.1.a — un état binaire de l'objet, relu à chaque question (`LayersResolver`
        // `#cinq-sources`). Sans lui, une unité accorderait sa permission avant de l'avoir gagnée.
        if (!$card->isEmpowered()) {
            return false;
        }

        foreach ($this->printed->empoweredGrants($card) as $grant) {
            if ($grant->layer === EffectLayer::Ability && $grant->keyword === $keyword) {
                return true;
            }
        }

        return false;
    }

    /**
     * <a id="une-passive-de-soi"></a>
     * **363 — une passive du Board qui accorde ce mot-clef** : la CINQUIÈME origine d'une
     * permission. Elle a été écrite pour une passive de SOI (« *I have [Assault] and [Ganking]* »,
     * `Raging Soul`, task-144) et lit depuis la task-149 une **POPULATION** (« *Other friendly
     * units have [Vision]* », `Gemcraft Seer` — l'exemple de la 479.3), ce qui referme
     * `#pas-la-passive-amie`.
     *
     * <a id="la-meme-collecte"></a>
     * **La collecte est celle du `LayersResolver`** ({@see LayersResolver::grantsKeywordFromAPassive()}
     * `#un-mot-clef-accorde-a-une-population`) : sources des deux Boards, camp, exclusion de la
     * source, condition, tags, attache — une seule définition de « qui reçoit cette passive ».
     *
     * **Un objet hors du Board ne reçoit rien** (363) : une carte en MAIN n'est pas un Game Object
     * (108.7), donc une passive « *friendly units have …* » ne l'atteint pas — la stance que la
     * portée `self` tenait déjà.
     */
    private function grantedBySelf(
        Boardgame $game,
        CardInstance $card,
        MoveKeyword|PlayKeyword|TriggeredKeyword $keyword,
    ): bool {
        if ($game->locationOf($card->instanceId) === null) {
            return false;
        }

        return $this->layers->grantsKeywordFromAPassive($game, $card, $keyword);
    }

    /**
     * <a id="tous-ses-mots-clefs"></a>
     * **479.3.a — tous les mots-clefs accordables que cette carte A maintenant**, avec leur valeur
     * sommée (807.2, 809.2) ou `0` pour un mot-clef redondant (810.2, 815.2, 816.2) — « *give a
     * friendly unit MY keywords* » (`Kato the Arm`, task-167).
     *
     * Chaque famille est demandée à SON lecteur, le même que le moteur interroge partout : la somme
     * de `LayersResolver::keywordValueOf()` pour une famille qui porte un X, `hasTank()` /
     * `hasBackline()` pour l'assignation, `has()` pour les permissions et les déclenchés. Imprimé,
     * accordé à durée ou continu, la réponse est la même que celle d'une lecture isolée.
     *
     * **Ce qu'elle ne rend pas** : un mot-clef hors de {@see GrantableKeywords} (un `[Hidden]`, un
     * `[Accelerate]` — 805.3) ne s'accorde pas dans ce moteur, donc il n'est pas transmis. Le seul
     * occupant n'imprime que `[Deflect]`, accordable (809.2).
     *
     * @return list<array{0: GrantableKeyword, 1: int}>
     */
    public function grantableKeywordsOf(Boardgame $game, CardInstance $card): array
    {
        $held = [];

        foreach (GrantableKeywords::all() as $keyword) {
            // 831.2 (task-223) — `[Disarm]` est la troisième famille à valeur sommée : sa valeur est transmise, pas un 0.
            if ($keyword instanceof MightKeyword || $keyword instanceof AdditionalCostKeyword
                || ($keyword instanceof TriggeredKeyword && $keyword->sumsItsGrants())
            ) {
                $value = $this->layers->keywordValueOf($game, $card, $keyword);

                if ($value > 0) {
                    $held[] = [$keyword, $value];
                }

                continue;
            }

            $has = match (true) {
                $keyword === AssignmentKeyword::Tank => $this->layers->hasTank($game, $card),
                $keyword === AssignmentKeyword::Backline => $this->layers->hasBackline($game, $card),
                $keyword instanceof MoveKeyword, $keyword instanceof PlayKeyword,
                $keyword instanceof TriggeredKeyword => $this->has($game, $card, $keyword),
                default => false,
            };

            if ($has) {
                $held[] = [$keyword, 0];
            }
        }

        return $held;
    }
}
