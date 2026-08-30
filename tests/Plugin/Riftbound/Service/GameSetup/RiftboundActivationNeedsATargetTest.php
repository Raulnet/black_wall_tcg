<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetChoice;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **402.3 — une capacité sans cible légale n'est pas activable** (task-44, tranche 1).
 *
 * ```
 * 402.3.   If legal options are not available for an Activated Ability, it is not legal to
 *          activate it.
 * 818.1.b.1. [Equip] attaches the gear to a UNIT you control.
 * ```
 *
 * <a id="pourquoi-ce-fichier-existe"></a>
 * ## Il est né d'un PLANTAGE, pas d'une lecture
 *
 * La task-29 tranche 1 avait nommé cette règle « *sans sujet* », et elle avait raison **de son
 * corpus** : aucune activation compilable ne ciblait alors. Sa tranche 2 a fait entrer les quarante
 * `[Equip]` — qui ciblent tous (818.1.b.1) — et le trou est resté **inatteignable** pour une seule
 * raison, `FirstPlayThenFirstMovePolicy` `#never-activates` : aucun siège CPU n'activait.
 *
 * La task-44 fait NOTER les activations, donc un siège en prend enfin une — et le trou s'est
 * manifesté comme un **plantage** et non comme un silence. Mesuré sur `Fiora Champion Deck` /
 * `Garen Proving Grounds`, graine 1 : un `[Equip]` offert alors qu'aucune unité amie n'est sur le
 * Board pose son item, la 402.2 ouvre un rang de cible à **zéro candidate**, et plus rien ne peut
 * avancer.
 *
 * **Ce que le plantage a montré et qu'une lecture n'aurait pas montré** : deux lecteurs du même
 * fait ne répondaient pas la même chose — `RiftboundActivateAction` rendait la main sur
 * `outstanding() !== null` pendant que `RiftboundPlayCardAction::pendingTargets()` lisait
 * `['actions'] === []` et laissait le moteur tomber sur le paiement. Ni l'un ni l'autre n'avait
 * tort : c'est l'**offre** qui n'aurait pas dû énumérer cette activation.
 *
 * <a id="les-deux-sens"></a>
 * ## Il tient les DEUX sens, et c'est ce qui le rend utile
 *
 * Un test qui n'affirmerait que le refus resterait vert si l'offre cessait d'énumérer TOUTE
 * activation qui cible — c'est-à-dire si la 402.3 était appliquée trop large, ce qui retirerait au
 * moteur les `[Equip]` que la task-38 a mis quatre tranches à ouvrir. La moitié « une unité amie
 * arrive, la capacité redevient activable » est donc l'assertion qui borne le correctif.
 */
final class RiftboundActivationNeedsATargetTest extends KernelTestCase
{
    /**
     * `Doran's Blade` (sfd-095-221) — la carte que la mesure d'entrée a trouvée en plantant. Son
     * unique capacité est un `[Equip]`, dont l'`attachTo` filtre `cardTypeIds: ['unit']` et
     * `controller: friendly`.
     */
    private const GEAR = 'sfd-095-221';

    /** Une Unit du corpus, la cible que la 818.1.b.1 demande. */
    private const UNIT = 'ogn-052-298';

    public function test_an_equip_with_no_friendly_unit_is_not_activatable(): void
    {
        $board = $this->boardWithGear();

        self::assertFalse(
            $this->targets()->satisfiableAbility($board, 0, self::GEAR, 0, 'p0:gear:0'),
            'rule 402.3 : aucune unité amie sur le Board, donc l’[Equip] n’a aucune option légale',
        );
    }

    /** L'autre moitié (`#les-deux-sens`) : une unité amie arrive, et la capacité redevient activable. */
    public function test_the_same_equip_becomes_activatable_once_a_friendly_unit_is_there(): void
    {
        $board = $this->boardWithGear();
        $board->player(0)->base->add(new CardInstance('p0:unit:0', self::UNIT, 0, 0, ZoneId::Base));

        self::assertTrue(
            $this->targets()->satisfiableAbility($board, 0, self::GEAR, 0, 'p0:gear:0'),
            'rule 818.1.b.1 : l’unité amie est une option légale, donc la 402.3 est satisfaite',
        );
    }

    /**
     * **Le refus cite la 402.3 et rend le code fermé de la 355.8**, et les deux moitiés comptent :
     * le `rule` dit QUI refuse — la règle des capacités, pas celle des cartes — et le `code` dit CE
     * QUI n'allait pas, qui est le même fait dans les deux cas (`RefusalCodeTest`, « *deux règles
     * derrière un même code* »).
     */
    public function test_activating_it_anyway_is_refused_under_402_3(): void
    {
        $board = $this->boardWithGear();

        try {
            $this->targets()->assertSatisfiableAbility($board, 0, self::GEAR, 0, 'p0:gear:0');
            self::fail('rule 402.3 : ce geste devait être refusé');
        } catch (TurnRuleViolationException $refusal) {
            self::assertSame('402.3', $refusal->rule);
            self::assertSame(RefusalCode::NoLegalTarget->value, $refusal->refusalCode);
        }
    }

    private function targets(): RiftboundTargetChoice
    {
        self::bootKernel();

        /** @var RiftboundTargetChoice $targets */
        $targets = self::getContainer()->get(RiftboundTargetChoice::class);

        return $targets;
    }

    /** Un plateau où le Gear est posé à sa Base (149.2) et où rien d'autre n'est en jeu. */
    private function boardWithGear(): Boardgame
    {
        $board = Boardgame::newDuel('m-402-3', 'Alice', 'Bo', rngSeed: 44, firstPlayerIndex: 0);
        $board->player(0)->base->add(new CardInstance('p0:gear:0', self::GEAR, 0, 0, ZoneId::Base));

        return $board;
    }
}
