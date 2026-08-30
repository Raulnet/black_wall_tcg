<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;

/**
 * **« Cet objet a-t-il ce mot-clef ? »** — la question de la 810.3 et de la 822.4, posée une fois
 * pour les deux moitiés qu'elle a toujours eues : ce que la carte **imprime**, et ce qu'un effet lui
 * **accorde** (477.2).
 *
 * ```
 * 477.2.   Ability-Altering Effects … grant, remove, or replace the abilities of Game Objects.
 * 810.2.   Multiple instances of Ganking are redundant.
 * 810.3.   Ganking, and whether or not a unit has Ganking, is a characteristic of the Unit.
 * ```
 *
 * <a id="pourquoi-pas-le-layersresolver"></a>
 * ## Pourquoi ce n'est pas une méthode du `LayersResolver`
 *
 * Parce que ce dernier répond à « **combien** de Might », et que la 477.3 est ce qui rend cette
 * question chère : trois sous-couches, un point fixe (476), un ordre (480.3). Un mot-clef de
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
 * @see MoveKeyword       810 — la première famille qui passe par ici
 * @see PlayKeyword       822 — la seconde, arrivée à la tranche 2
 * @see GrantableKeywords le registre des familles
 */
final readonly class KeywordsResolver
{
    public function __construct(
        private PrintedCharacteristics $printed,
    ) {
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
    public function has(Boardgame $game, CardInstance $card, MoveKeyword|PlayKeyword $keyword): bool
    {
        if ($this->printed->hasKeyword($card, $keyword)) {
            return true;
        }

        foreach ($game->activeEffectsOn($card->instanceId) as $effect) {
            if ($effect->layer === EffectLayer::Ability && $effect->keyword === $keyword) {
                return true;
            }
        }

        return $this->grantedByAContinuousAbility($card, $keyword);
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
     * ## ⚠️ ELLE NE LIT PAS `friendlyGrants()`, et c'est un aveu MESURÉ plutôt qu'un oubli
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
     */
    private function grantedByAContinuousAbility(CardInstance $card, MoveKeyword|PlayKeyword $keyword): bool
    {
        // 441.1.a — un état binaire de l'objet, relu à chaque question (`LayersResolver`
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
}
