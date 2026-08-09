<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Mulligan;

/**
 * La politique **du plan** — celle qui garde pour ce que le deck cherche à faire, et la ligne qui
 * manquait à la table croisée de l'étape 10.
 *
 * Les deux politiques existantes servent le même plan implicite : `keep` ne creuse jamais,
 * `unplayable_first_turn` creuse vers « une carte jouable au tour 1 ». Tant qu'il n'existait rien
 * d'autre, la table croisée n'avait qu'une colonne de politiques — donc pas de croisement.
 *
 * <a id="partage"></a>
 * **Elle pose la question du critère, elle ne la réécrit pas.** La politique demande
 * `MulliganCriterion::isSatisfied()` sur sa propre prévision d'approvisionnement, exactement comme
 * la mesure la pose sur l'approvisionnement réalisé. C'est ce qui rend les deux nombres
 * comparables : si la politique avait son propre prédicat, l'écart mesuré porterait sur **deux
 * définitions** au lieu de porter sur la différence entre une prévision et un résultat — et
 * l'étape 12 a payé deux fois pour apprendre que deux lectures d'un même fait divergent en
 * silence.
 *
 * **Ce qu'elle met de côté est déclaré, pas déduit.** Le critère dit *si* le plan tient, jamais
 * *quelles cartes* le servent — un prédicat n'expose pas ses raisons. La liste des cartes du plan
 * arrive donc à côté, depuis la même dérivation que le critère (`ChainCriteriaFactory`), pour que
 * les deux ne puissent pas décrire deux plans différents.
 *
 * **Le nom dit quel plan elle sert**, et il le dit en citant le critère : `keeps_for:{critère}`.
 * La diagonale de la table croisée devient alors lisible à l'œil — une politique `keeps_for:X`
 * mesurée sous le critère `X` a raison par construction, et c'est la case que le cadrage déclare
 * sans intérêt. Une politique anonyme aurait rendu cette tautologie invisible.
 *
 * **Elle ne regarde jamais le deck.** Comme toute politique, elle lit une `MulliganView` et rien
 * d'autre : la liste de cartes qu'elle porte est un fait de liste, connu du joueur avant la
 * partie, pas un coup d'œil à l'ordre du paquet. C'est ce qui la distingue de l'oracle, contre
 * lequel elle sera mesurée et jamais avec.
 */
final class KeepsForPlanPolicy implements MulliganPolicy
{
    public const PREFIX = 'keeps_for';

    /** @var array<string, true> */
    private readonly array $wanted;

    /**
     * @param MulliganCriterion $criterion the plan itself — asked, never restated
     * @param list<string>      $planCards the card ids this plan is built on, from the same
     *                                     derivation that produced the criterion
     */
    public function __construct(
        private readonly MulliganCriterion $criterion,
        array $planCards,
    ) {
        $wanted = [];
        foreach ($planCards as $cardId) {
            $wanted[$cardId] = true;
        }

        $this->wanted = $wanted;
    }

    public function name(): string
    {
        return self::PREFIX . ':' . $this->criterion->name();
    }

    /**
     * Garder si le plan tient déjà, creuser sinon — et **creuser en jetant ce qui ne le sert
     * pas**, jamais en jetant ce qui est cher.
     *
     * La différence avec `unplayable_first_turn` est là et elle est le sujet de la table croisée :
     * l'autre met de côté ce qu'elle ne pourra pas payer au tour 1, celle-ci met de côté ce qui
     * n'appartient pas au plan — y compris une carte parfaitement jouable. Les deux ont raison
     * sous leur propre question, et l'intérêt est de mesurer chacune sous celle de l'autre.
     */
    public function decide(MulliganView $view): MulliganDecision
    {
        if ($this->criterion->isSatisfied($view->hand, $view->runesAtTurnOne, $view->runeSupply)) {
            return new MulliganDecision($this->name(), []);
        }

        $spare = [];
        foreach ($view->hand as $index => $card) {
            if (!isset($this->wanted[$card->cardId])) {
                $spare[$index] = $card->convertedCost;
            }
        }

        // Le départage est **déclaré** : la plus chère d'abord, à égalité la position en main.
        // Arbitraire et déterministe, exactement comme celui de `unplayable_first_turn`, et
        // c'est une propriété de CETTE politique — pouvoir le dire est la raison d'être du nom.
        arsort($spare);

        return new MulliganDecision(
            $this->name(),
            array_slice(array_keys($spare), 0, MulliganDecision::MAX_SET_ASIDE),
        );
    }
}
