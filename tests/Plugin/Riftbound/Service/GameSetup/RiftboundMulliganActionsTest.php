<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Service\GameSetup\RiftboundMulliganActions;
use PHPUnit\Framework\TestCase;

/**
 * **117.1 — ce que l'énumérateur ouvre sur une main donnée**, mesuré sur l'énumérateur lui-même.
 *
 * <a id="descendu"></a>
 * ## Pourquoi ce fichier naît avec la sous-tranche 5.5
 *
 * « Une main de quatre ouvre onze décisions » était asserté par `GameSessionActionControllerTest`
 * sur `projection.legalActions`. La sous-tranche 5.5 (2026-08-20) a retiré ce champ de la
 * réponse ; l'assertion n'a pas disparu pour autant, elle a **changé d'étage** — l'objet qu'elle
 * décrit est l'OFFRE, qui reste un objet de première classe du moteur, et c'est sa sérialisation
 * qui est partie. La lire ici la rend d'ailleurs plus forte : elle porte sur toutes les tailles de
 * main plutôt que sur celle qu'un montage HTTP se trouvait tenir.
 *
 * L'énumération continue d'être **servie** ailleurs, et c'est ce qui rend ce compte observable en
 * partie : `session_decisions.alternatives` la publie décision par décision (`.agent/database.md`),
 * ce que `GameSessionActionControllerTest` vérifie toujours sur les onze.
 *
 * <a id="onze"></a>
 * ## Onze est un calcul et pas une constante
 *
 * 117.1 dit « *up to two cards in their hand* » : sur `n` cartes, c'est un keep, `n` singletons et
 * `n(n-1)/2` paires. Rien ne peut réduire une main d'ouverture aujourd'hui, ce qui est précisément
 * pourquoi le calcul est écrit plutôt que constant — un jour où quelque chose le fera, personne ne
 * pensera à revenir ici (`RiftboundMulliganActions`).
 */
final class RiftboundMulliganActionsTest extends TestCase
{
    /**
     * **La formule, sur quatre tailles de main dont celle des montages** — et les onze de la main
     * de quatre, le nombre que `riftbound:mulligan:oracle` rejoue pour mesurer un plafond.
     */
    public function test_the_offer_holds_one_keep_each_single_and_each_pair(): void
    {
        $actions = new RiftboundMulliganActions();

        foreach ([0 => 1, 1 => 2, 4 => 11, 7 => 29] as $handSize => $expected) {
            self::assertCount(
                $expected,
                $actions->forHandSize($handSize),
                sprintf('rule 117.1 : %d cartes ouvrent %d décisions', $handSize, $expected),
            );
        }
    }

    /**
     * **L'ordre est stable, et il l'est pour une raison sans rapport avec les règles** : deux
     * exécutions d'une même graine doivent produire le même document, sans quoi un diff de snapshot
     * montrerait ce qu'un générateur a ordonné plutôt que ce que la partie a fait.
     *
     * C'est aussi ce que le front suppose depuis la tranche 2 : il **compose** `declared:0,2` en
     * triant les positions par ordre croissant, et `declared:2,0` ne désignerait rien
     * (`tests/js/unit/session-mulligan.test.js`).
     */
    public function test_the_identifiers_are_the_canonical_ones_the_front_composes(): void
    {
        $ids = array_column((new RiftboundMulliganActions())->forHandSize(3), 'id');

        self::assertSame(
            ['declared:none', 'declared:0', 'declared:1', 'declared:2', 'declared:0,1', 'declared:0,2', 'declared:1,2'],
            $ids,
            'garder d’abord, puis les cartes seules, puis les paires — positions croissantes',
        );
    }
}
