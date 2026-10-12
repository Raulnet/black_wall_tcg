<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\AdditionalCostKeyword;
use App\Plugin\Riftbound\Game\Layers\AlternateCostKeyword;
use App\Plugin\Riftbound\Game\Layers\AssignmentKeyword;
use App\Plugin\Riftbound\Game\Layers\MightKeyword;
use App\Plugin\Riftbound\Game\Layers\MoveKeyword;
use App\Plugin\Riftbound\Game\Layers\PlayKeyword;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\PrintedOnlyKeyword;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;

/**
 * **Une source d'imprimés qui COMPTE ses passages** — le seul moyen d'observer le point fixe de la
 * 478 sans ouvrir le résolveur.
 *
 * Elle ne décide de rien et ne masque rien : elle délègue les deux questions de la couche 0 et
 * compte celle que `applyLayers()` pose **une fois par passage et par mot-clef**. Le nombre de
 * passages en est le quotient exact, et il monterait au premier effet dont la couche Ability
 * dépendrait de l'Arithmetic (478.4, l'exemple de Fiora).
 *
 * Un espion plutôt qu'une assertion sur la valeur, parce qu'une valeur juste est vraie d'un
 * passage comme de trois : ce qu'on veut prouver est qu'**il n'y en a pas eu un troisième**.
 */
final class RecordingCharacteristics implements PrintedCharacteristics
{
    private int $keywordCalls = 0;

    public function __construct(private readonly PrintedCharacteristics $inner)
    {
    }

    public function printedCostOf(CardInstance $card): \App\Plugin\Riftbound\Game\Play\CardCost
    {
        return $this->inner->printedCostOf($card);
    }

    public function mightOf(CardInstance $card): ?int
    {
        return $this->inner->mightOf($card);
    }

    /** 713 — déléguée comme le reste de la couche 0 : cet espion ne compte que les mots-clefs. */
    public function resourceBonuses(string $cardId): array
    {
        return $this->inner->resourceBonuses($cardId);
    }

    public function bonusDamageModifiers(string $cardId, bool $effectText = false): array
    {
        return $this->inner->bonusDamageModifiers($cardId, $effectText);
    }

    public function keywordValue(CardInstance $card, MightKeyword|AdditionalCostKeyword|TriggeredKeyword $keyword): ?int
    {
        ++$this->keywordCalls;

        return $this->inner->keywordValue($card, $keyword);
    }

    /**
     * **Elle délègue et ne compte PAS** — le point fixe de la 478 est celui de la Might, et un
     * mot-clef de permission (810, et depuis la task-54 815) n'y entre pas : `LayersResolver` ne
     * l'interroge jamais par `abilityLayer()`, donc un appel compté ici fausserait `passes()` sans
     * rien mesurer de plus.
     *
     * C'est la propriété que le ⚖️ n°1 de la task-28 achète et que ce compteur vérifie par
     * l'absurde : si le résolveur se mettait à lire une seconde famille, `passes()` deviendrait
     * faux et le test du point fixe rougirait.
     */
    public function hasKeyword(CardInstance $card, MoveKeyword|PlayKeyword|AssignmentKeyword|TriggeredKeyword|PrintedOnlyKeyword|AlternateCostKeyword $keyword): bool
    {
        return $this->inner->hasKeyword($card, $keyword);
    }

    /**
     * **Elle délègue et ne compte PAS non plus**, et la raison est arithmétique : `applyLayers()`
     * lit le Might Bonus **deux fois par passage** — une fois par sous-couche de la 479.4.e
     * (`LayersResolver` `#bonus-signe`) — et une fois par carte attachée. Le quotient de
     * `passes()` cesserait donc d'être un entier dès qu'un plateau porte une attache.
     *
     * C'est la même propriété que `hasKeyword()` achète par l'autre bout : ce compteur mesure le
     * nombre de tours de la 478, donc il ne doit compter qu'une question posée **exactement une
     * fois par tour**. `keywordValue()` est la seule.
     */
    public function mightBonusOf(CardInstance $card): ?int
    {
        return $this->inner->mightBonusOf($card);
    }

    /**
     * **Elle délègue et ne compte PAS**, et c'est la propriété que la task-41 (tranche 3) achète :
     * un accord continu est lu **une fois par calcul** et non par passage
     * (`LayersResolver` `#cinq-sources`), parce que ce que la 478 relance est l'application des
     * couches et jamais la lecture du corpus. Le compter ferait de `passes()` un quotient faux dès
     * qu'un objet est Empowered.
     *
     * @return list<\App\Plugin\Riftbound\Game\Layers\ContinuousGrant>
     */
    public function empoweredGrants(CardInstance $card): array
    {
        return $this->inner->empoweredGrants($card);
    }

    /**
     * **Elle délègue et ne compte PAS**, pour la raison de sa voisine et une de plus : la task-43
     * (tranche 2) fait lire cette question **une fois par objet ami du Board** et par calcul
     * (`LayersResolver` `#chaque-ami`), donc son compte dépend de la taille du plateau et non du
     * nombre de tours de la 478. Le compter rendrait `passes()` faux dès qu'un second objet est
     * posé.
     *
     * @return list<\App\Plugin\Riftbound\Game\Layers\FriendlyGrant>
     */
    public function friendlyGrants(CardInstance $card): array
    {
        return $this->inner->friendlyGrants($card);
    }

    /** 363 / 054.1 — les restrictions, DÉLÉGUÉES et non comptées : elles ne relancent aucun point fixe. */
    public function permissionRestrictions(string $cardId): array
    {
        return $this->inner->permissionRestrictions($cardId);
    }

    /** 370.1.b — les instructions remplacées, DÉLÉGUÉES et non comptées. */
    public function chosenReplacements(string $cardId): array
    {
        return $this->inner->chosenReplacements($cardId);
    }

    /** 370.1.b (task-207) — les -[M] amplifiés, DÉLÉGUÉS et non comptés. */
    public function mightReductionAmplifiers(string $cardId): array
    {
        return $this->inner->mightReductionAmplifiers($cardId);
    }

    /** 369.1 (task-202) — les arrivées au Trash remplacées, DÉLÉGUÉES et non comptées. */
    public function trashReplacements(string $cardId): array
    {
        return $this->inner->trashReplacements($cardId);
    }

    /** 370.1.b (task-209) — les créations de jeton remplacées, DÉLÉGUÉES et non comptées. */
    public function tokenCopyReplacements(string $cardId): array
    {
        return $this->inner->tokenCopyReplacements($cardId);
    }

    /** 369.1 — les procédures remplacées, DÉLÉGUÉES et non comptées. */
    public function procedureReplacements(string $cardId): array
    {
        return $this->inner->procedureReplacements($cardId);
    }

    /** 363 / 355.2.b — les accords de permission, DÉLÉGUÉS et non comptés, pour la même raison. */
    public function permissionGrants(string $cardId): array
    {
        return $this->inner->permissionGrants($cardId);
    }

    /**
     * 370 — les Replacements de mort, DÉLÉGUÉS et non comptés, pour la raison qui vaut pour les
     * deux familles de permissions : ils ne pèsent sur aucune couche de la 479 et ne relancent donc
     * aucun passage du point fixe de la 478.
     */
    public function deathReplacements(string $cardId): array
    {
        return $this->inner->deathReplacements($cardId);
    }

    /** 204.4 — délégué et non compté (task-229). */
    public function appliedMoveCosts(string $cardId): array
    {
        return $this->inner->appliedMoveCosts($cardId);
    }

    /** 194.3.a — délégué et non compté (task-159). */
    public function victoryScoreIncrease(string $cardId): int
    {
        return $this->inner->victoryScoreIncrease($cardId);
    }

    /** 137.3 — délégué et non compté (task-166). */
    public function attachedMightBonusFactor(string $cardId): int
    {
        return $this->inner->attachedMightBonusFactor($cardId);
    }

    /** 740.3.a — délégué et non compté, pour la même raison (task-157). */
    public function recallsAllUnitsOnATie(string $cardId): bool
    {
        return $this->inner->recallsAllUnitsOnATie($cardId);
    }

    /** 370.1.b — délégué et non compté, pour la même raison (task-189). */
    public function looksBeforeRevealing(string $cardId): bool
    {
        return $this->inner->looksBeforeRevealing($cardId);
    }

    /** 142.4.c — délégué et non compté (task-193) : le létal ne pèse sur aucune lecture de la 478. */
    public function killsEnemiesWithAnyDamage(string $cardId): bool
    {
        return $this->inner->killsEnemiesWithAnyDamage($cardId);
    }

    /** 815.1.c — délégué et non compté (task-194) : l'ordre d'assignation ne pèse sur aucune lecture de la 478. */
    public function ignoredAssignmentKeywords(string $cardId): array
    {
        return $this->inner->ignoredAssignmentKeywords($cardId);
    }

    /** 438.1.b — délégué et non compté (task-194). */
    public function spellDamagePreventions(string $cardId): array
    {
        return $this->inner->spellDamagePreventions($cardId);
    }

    /** 479.1 — délégué et non compté (task-190) : la copie ne pèse sur aucune lecture de la 478. */
    public function copiesTheTopMostText(string $cardId): bool
    {
        return $this->inner->copiesTheTopMostText($cardId);
    }

    /**
     * 383.1 — les amplificateurs de déclenchement, DÉLÉGUÉS et non comptés, pour la raison qui vaut
     * pour les deux familles de permissions : ils ne pèsent sur aucune couche de la 479 et ne
     * relancent donc aucun passage du point fixe de la 478.
     *
     * @return list<\App\Plugin\Riftbound\Game\Trigger\TriggerAmplifier>
     */
    public function triggerAmplifiers(string $cardId): array
    {
        return $this->inner->triggerAmplifiers($cardId);
    }

    /**
     * 824.1.b.1 — les accords de niveau, DÉLÉGUÉS et non comptés, pour la raison qui vaut pour les
     * deux autres familles d'accords continus : ce que cet espion mesure est le nombre de passages
     * du point fixe de la 478, et un accord continu n'en relance aucun.
     *
     * @return list<\App\Plugin\Riftbound\Game\Layers\LevelGrant>
     */
    public function levelGrants(CardInstance $card): array
    {
        return $this->inner->levelGrants($card);
    }

    /** 478 — un passage interroge chaque `MightKeyword` exactement une fois. */
    public function passes(): int
    {
        return intdiv($this->keywordCalls, count(MightKeyword::cases()));
    }

    /** Elle délègue et ne compte PAS : un coût ne participe à aucun tour de la 478. */
    public function costModifiers(CardInstance $card): array
    {
        return $this->inner->costModifiers($card);
    }

    /** Elle délègue et ne compte PAS, pour la raison de `costModifiers()`. */
    public function cardTypesOf(CardInstance $card): array
    {
        return $this->inner->cardTypesOf($card);
    }

    public function domainsOf(CardInstance $card): array
    {
        return $this->inner->domainsOf($card);
    }

    public function nameOf(CardInstance $card): ?string
    {
        return $this->inner->nameOf($card);
    }

    public function tagsOf(CardInstance $card): array
    {
        return $this->inner->tagsOf($card);
    }

    /**
     * Elle délègue et ne compte PAS : un état d'entrée (359.2.c/d) est lu une fois, à l'entrée, et
     * ne participe à aucun tour du point fixe de la 478.
     */
    public function entryStateOf(CardInstance $card): ?\App\Plugin\Riftbound\Game\Layers\EntryState
    {
        return $this->inner->entryStateOf($card);
    }

    /** Elle délègue et ne compte PAS, pour la raison d'`entryStateOf()`. */
    public function entryLocationTokenOf(CardInstance $card): ?string
    {
        return $this->inner->entryLocationTokenOf($card);
    }

    /**
     * Elle délègue et ne compte PAS, pour la raison d'`entryStateOf()`.
     *
     * @return list<\App\Plugin\Riftbound\Game\Layers\FriendlyEntryState>
     */
    public function entryStateGrants(CardInstance $card): array
    {
        return $this->inner->entryStateGrants($card);
    }
}
