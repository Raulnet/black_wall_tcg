<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Playbook;

use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Game\Decision\Evaluation\EvaluationTerm;
use App\Plugin\Riftbound\Game\Decision\Evaluation\ImportanceClass;
use App\Plugin\Riftbound\Game\Decision\Evaluation\ImportanceClasses;
use App\Plugin\Riftbound\Game\Decision\Evaluation\Theta;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckValues;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayStatus;
use App\Plugin\Riftbound\Service\Playbook\PlayReader;
use App\Plugin\Riftbound\Service\Playbook\PlayStore;
use PHPUnit\Framework\TestCase;

/**
 * **Les deux index de Charm, compilés en mémoire** (task E3/5.2) — la moitié « deck » de la fiche : les fixtures de
 * {@see CharmFixtureDecks} se compilent, et *Charm* y sert **une étape différente** sous chacun des deux Playbooks. La
 * moitié « décision » (les options, `card_status`, `hand_quality`, `D(S)`, la dominance) est
 * `Game/Decision/Chain/CharmUnderTwoDecksTest`.
 */
final class CharmFixtureIndexTest extends TestCase
{
    use CharmFixtureDecks;

    private const CHARM = 'ogn-043-298';

    private const PIT_ROOKIE = 'ogn-136-298';

    private const WILDCLAW = 'ogn-147-298';

    private const DISCIPLINE = 'ogn-058-298';

    private const REAL_PLAYS = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Plays';

    /** La classification réelle de Charm décide des deux étapes : un déplacement d'une unité ennemie, une fois. */
    public function testCharmIsClassifiedAsAOneShotMovementOfAnEnemyUnit(): void
    {
        $charm = (new InteractionIndex(self::interactionIndexPath()))->classificationOf(self::CHARM);

        self::assertNotNull($charm);
        self::assertCount(1, $charm->effects);
        self::assertSame(
            ['movement', 'one_shot', 'opponent', 'neutral_open'],
            [
                $charm->effects[0]->family->value,
                $charm->effects[0]->cadence->value,
                $charm->effects[0]->side->value,
                $charm->effects[0]->speed->value,
            ],
        );
    }

    public function testUnderTheAttackDeckCharmServesTheTempoStep(): void
    {
        $index = $this->charmIndex('charm_attack');

        $usages = $index->usagesOf(self::CHARM);
        self::assertCount(1, $usages);
        self::assertSame(['charm-tempo-attack', 'clear-the-way'], [$usages[0]->play->id, $usages[0]->step]);
        self::assertSame([self::CHARM], $index->servesStep('charm-tempo-attack', 'clear-the-way'));
        self::assertSame([self::PIT_ROOKIE, self::WILDCLAW], $index->servesStep('charm-tempo-attack', 'develop'));
        self::assertSame([], $index->usagesOf(self::DISCIPLINE));
        self::assertSame([], $index->unservable);
        self::assertSame([], $index->refused);
    }

    public function testUnderTheControlDeckCharmServesTheProtectionStep(): void
    {
        $index = $this->charmIndex('charm_control');

        $usages = $index->usagesOf(self::CHARM);
        self::assertCount(1, $usages);
        self::assertSame(['charm-protect-control', 'peel-the-attacker'], [$usages[0]->play->id, $usages[0]->step]);
        self::assertSame([self::CHARM], $index->servesStep('charm-protect-control', 'peel-the-attacker'));
        self::assertSame([self::DISCIPLINE], $index->servesStep('charm-protect-control', 'hold'));
        self::assertSame([], $index->usagesOf(self::PIT_ROOKIE));
        self::assertSame([], $index->unservable);
        self::assertSame([], $index->refused);
    }

    /** L'index est l'empreinte du Playbook de fixture × la classification réelle ; deux compilations sont égales. */
    public function testTheVersionIsTheFixtureFingerprintTimesTheRealClassification(): void
    {
        $classification = (new InteractionIndex(self::interactionIndexPath()))->classificationVersion();
        self::assertNotNull($classification);

        foreach (['charm_attack' => '52', 'charm_control' => '53'] as $slug => $byte) {
            $index = $this->charmIndex($slug);
            self::assertSame('sha256:' . str_repeat($byte, 32), $index->version->playbook);
            self::assertTrue($index->version->classification->equals($classification));
            self::assertEquals($index, $this->charmIndex($slug));
        }
    }

    /** « Pas de fichier suivi » : la compilation n'écrit rien, ni dans la fixture ni à côté. */
    public function testNothingIsWritten(): void
    {
        $listing = static fn (): array => [
            ...(glob(self::charmFixtures() . '/*') ?: []),
            ...(glob(self::charmFixtures() . '/plays/*') ?: []),
        ];
        $before = $listing();

        $this->charmIndex('charm_attack');
        $this->charmIndex('charm_control');

        self::assertSame($before, $listing());
        self::assertFileDoesNotExist(self::charmFixtures() . '/charm_attack.index.json');
    }

    /** Les deux Plays de fixture sont `validated` ; aucun Play réel ne l'est (RFT-IA-009). */
    public function testOnlyTheFixturePlaysAreValidated(): void
    {
        foreach (self::charmStore()->all() as $play) {
            self::assertSame(PlayStatus::Validated, $play->status, $play->id);
        }
        self::assertCount(2, self::charmStore()->all());
        foreach (['charm_attack', 'charm_control'] as $slug) {
            self::assertCount(1, self::charmServable($slug));
        }

        $real = new PlayStore(self::REAL_PLAYS, new PlayReader());
        self::assertNotSame([], $real->all());
        foreach ($real->all() as $play) {
            self::assertNotContains($play->status, [PlayStatus::Validated, PlayStatus::Integrated], $play->id);
        }
    }

    /**
     * ⚖️ E3-2 : le Playbook de fixture garde `θ` et les classes en aveu ; les valeurs déclarées de test n'entrent que
     * par le test, sur l'échelle de la 1.9 bornée comme la 2.11 le demande.
     */
    public function testThetaAndTheClassesAreDeclaredForTheTestOnly(): void
    {
        foreach (['charm_attack' => 5, 'charm_control' => 3] as $slug => $theta) {
            $file = self::charmPlaybook($slug)->values;
            self::assertSame(DeckValues::NOT_DERIVED, $file->theta->reason);
            self::assertSame(DeckValues::NOT_DERIVED, $file->importanceClasses->reason);

            $declared = self::charmDeckValues($slug);
            self::assertSame(TermStatus::Measured, $declared->theta->status);
            self::assertSame($theta, Theta::fromTerm($declared->theta, self::charmScale($slug))->level());
            $classes = ImportanceClasses::fromTerm($declared->importanceClasses);
            self::assertSame(ImportanceClass::High, $classes->classOf(EvaluationTerm::BattlefieldMight));
            foreach (['costPriority', 'rigidity', 'epsilon', 'riskAttitude', 'planPrior'] as $key) {
                self::assertSame(DeckValues::NOT_DERIVED, $declared->terms()[$key]->reason, $key);
            }
        }
    }
}
