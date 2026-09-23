<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Split;

/**
 * <a id="aveu"></a>
 * **L'aveu de la répartition** (⚖️ n°4 de la task-145) : UN dégât à chaque cible et le reste à la
 * PREMIÈRE désignée — ce que `first_legal_target` ferait d'une question de montants.
 *
 * Il le fait en une réponse et sans calcul : la plus grosse part que la première cible puisse
 * recevoir est « le reste moins un par autre cible » (355.14.g), donc les suivantes n'ont plus que
 * 1 à recevoir et la dernière prend ce qui reste (355.10.d.2). **Ce n'est pas une stratégie** — la
 * décision viendra du plan de jeu et des simulations
 * ([ADR 0065](../../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)).
 * Il porte le NOM de `first_legal_target`, parce que c'est ce même aveu posé sur les cibles.
 */
final readonly class FirstLegalTargetSplitPolicy implements SplitPolicy
{
    public const NAME = 'first_legal_target';

    public function name(): string
    {
        return self::NAME;
    }

    public function choose(SplitView $view): string
    {
        return $view->largestToTheFirst();
    }
}
