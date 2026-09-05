<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service;

use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Service\GameSetup\EffectCompilationRefusal;
use App\Plugin\Riftbound\Service\RiftboundEffectsCoverageMeasure;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **L'énumération partagée** (task-77, tranche 1) — ce que `riftbound:effects:coverage` publiait
 * depuis une méthode privée, et que `app:mechanics:backlog` lit désormais par le même service.
 *
 * Deux choses sont tenues ici, et la première est la seule qui rendait l'extraction sûre :
 *
 * - **la mesure au grain CARTE n'a pas bougé** — mêmes totaux, mêmes familles, même « inert ».
 *   Le test ne recopie aucun chiffre du jour : il vérifie les **invariants de somme**, parce
 *   qu'un nombre gelé ici rougirait à chaque task de moteur sans rien apprendre à personne, ce
 *   que `.agent/roadmap.md` refuse partout ailleurs ;
 * - **le grain CAPACITÉ ne se confond pas avec `compileAbility()`** — c'est le piège que la
 *   tranche a mesuré : 1 074 des capacités du corpus ne sont ni déclenchées ni activées, donc
 *   les faire passer par la méthode de résolution les aurait toutes comptées refusées.
 *
 * Il balaie les 1 180 artefacts, donc il **skippe** quand ils ne sont pas générés — la stance de
 * `CardAstSchemaContractTest` : un vert sur un dépôt fraîchement cloné ne veut pas dire que ce
 * garde a tourné.
 */
final class RiftboundEffectsCoverageMeasureTest extends KernelTestCase
{
    private RiftboundEffectsCoverageMeasure $measure;

    protected function setUp(): void
    {
        self::bootKernel();

        /** @var RiftboundEffectsCoverageMeasure $measure */
        $measure = self::getContainer()->get(RiftboundEffectsCoverageMeasure::class);
        $this->measure = $measure;
    }

    public function test_the_card_grain_still_partitions_the_whole_corpus(): void
    {
        $cards = $this->corpusOrSkip();
        $measure = $this->measure->measure($cards);
        $totals = $measure['totals'];

        self::assertSame(count($cards), $totals['corpus']);
        self::assertSame(
            $totals['corpus'],
            $totals['playable'] + $totals['effectFree'] + $totals['refused'],
            'Les trois colonnes de la couverture partitionnent le corpus : une carte est jouable, '
            . 'exécutable sans effet, ou refusée — jamais deux à la fois, jamais aucune.',
        );

        $refused = 0;
        foreach ($measure['refusals'] as $details) {
            $refused += array_sum($details);
        }
        self::assertSame($totals['refused'], $refused, 'Chaque carte refusée est comptée sous un motif, et un seul.');
    }

    public function test_every_refusal_family_is_a_closed_vocabulary_value(): void
    {
        $measure = $this->measure->measure($this->corpusOrSkip());

        foreach (array_keys($measure['refusals']) as $family) {
            self::assertNotNull(
                EffectCompilationRefusal::tryFrom($family),
                sprintf('« %s » n’est pas un motif de refus du vocabulaire fermé.', $family),
            );
        }
    }

    /**
     * **Le grain capacité voit ce que le grain carte cache**, et c'est la raison d'être de la
     * tranche : `compile()` s'arrête au premier refus, donc une carte à trois capacités refusées
     * ne rend qu'un motif là où `abilityVerdicts()` en rend trois.
     */
    public function test_the_ability_grain_reports_at_least_as_many_verdicts_as_the_card_grain(): void
    {
        $cards = $this->corpusOrSkip();
        $verdicts = $this->measure->abilityVerdicts($cards);
        $measure = $this->measure->measure($cards);

        $refusedAbilities = 0;
        foreach ($verdicts as $rows) {
            foreach ($rows as $row) {
                if ($row['refusal'] !== null) {
                    ++$refusedAbilities;
                }
            }
        }

        self::assertGreaterThan(
            0,
            $refusedAbilities,
            'Un corpus où aucune capacité ne serait refusée rendrait le backlog vide sans le dire.',
        );
        self::assertGreaterThanOrEqual(
            $measure['totals']['refused'],
            $refusedAbilities,
            'Une carte refusée a au moins une capacité refusée : le grain capacité ne peut pas en voir moins.',
        );
    }

    /**
     * **Le piège que la tranche a mesuré.** `compileAbility()` ne connaît que `triggered` et
     * `activated` ; un `keyword`, un `static` ou un `alternate_play_cost` passent dans `compile()`
     * sans rien refuser. `inspectAbility()` passe par l'aiguillage de la carte, donc le backlog ne
     * range pas sous `unsupported_ability` des capacités que le moteur accepte.
     */
    public function test_a_playable_card_has_no_refused_ability(): void
    {
        $cards = $this->corpusOrSkip();
        $measure = $this->measure->measure($cards);
        $verdicts = $this->measure->abilityVerdicts($cards);

        foreach ($measure['playable'] as $row) {
            foreach ($verdicts[$row['cardId']] ?? [] as $verdict) {
                self::assertNull(
                    $verdict['refusal'],
                    sprintf(
                        'La carte %s est jouable et sa capacité %s#%d est comptée refusée sur « %s ».',
                        $row['cardId'],
                        $verdict['section'],
                        $verdict['index'],
                        (string) $verdict['refusal'],
                    ),
                );
            }
        }
    }

    public function test_both_ability_sections_are_walked(): void
    {
        $sections = [];
        foreach ($this->measure->abilityVerdicts($this->corpusOrSkip()) as $rows) {
            foreach ($rows as $row) {
                $sections[$row['section']] = true;
            }
        }

        self::assertArrayHasKey(AbilitySection::RulesText->value, $sections);
        self::assertArrayHasKey(
            AbilitySection::EffectText->value,
            $sections,
            'Un lecteur qui ne nomme que `abilities` ne voit que la moitié de la carte (136).',
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function corpusOrSkip(): array
    {
        $cards = $this->measure->corpus();

        if ($cards === []) {
            self::markTestSkipped('Corpus normalisé absent.');
        }

        $sample = $this->measure->measure(array_slice($cards, 0, 50));
        if ($sample['playable'] === [] && $sample['effectFree'] === []) {
            self::markTestSkipped('Artefacts CardAst absents — `riftbound:ast:generate` d’abord.');
        }

        return $cards;
    }
}
