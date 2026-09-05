<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service;

use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Trigger\UnemittedEvent;
use App\Plugin\Riftbound\Service\GameSetup\EffectCompilationRefusal;
use App\Plugin\Riftbound\Service\RiftboundEffectsCoverageMeasure;
use App\Plugin\Riftbound\Service\RiftboundMechanicsBacklog;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Le backlog Riftbound sur le corpus réel** (task-77, tranche 2) — ce que les trois sources
 * rangent, et les invariants qu'un chantier ne doit jamais casser.
 *
 * <a id="le-sens-de-linegalite"></a>
 * ## `soleObstacle` ≤ `first`, et l'inégalité va DANS CE SENS
 *
 * Le cadrage de la task annonçait « le plafond ≥ le premier refus » ; la mesure dit l'inverse, et
 * la démonstration tient en une phrase : `compile()` lève à la **première** capacité refusée, donc
 * le refus au grain carte EST celui de cette capacité. Une carte dont **toutes** les capacités
 * refusées portent un couple donné a donc ce couple pour premier refus — les cartes « seul
 * obstacle » sont un **sous-ensemble** de celles comptées en « première ». `first` est ce que la
 * couverture publie ; `soleObstacle` en retire celles qui buttent aussi ailleurs.
 *
 * Aucun chiffre du jour n'est gelé ici : ce sont des invariants, parce qu'un nombre recopié
 * rougirait à chaque task de moteur sans rien apprendre à personne.
 */
final class RiftboundMechanicsBacklogTest extends KernelTestCase
{
    private RiftboundMechanicsBacklog $backlog;

    protected function setUp(): void
    {
        self::bootKernel();

        /** @var RiftboundMechanicsBacklog $backlog */
        $backlog = self::getContainer()->get(RiftboundMechanicsBacklog::class);
        $this->backlog = $backlog;
    }

    public function test_it_supports_only_its_own_game(): void
    {
        self::assertTrue($this->backlog->supports($this->game('riftbound')));
        self::assertFalse($this->backlog->supports($this->game('magic')));
    }

    public function test_the_ceiling_never_exceeds_the_first_refusal(): void
    {
        foreach ($this->rowsOrSkip() as $row) {
            self::assertLessThanOrEqual(
                $row['cards']['first'],
                $row['cards']['soleObstacle'],
                sprintf(
                    'Sur « %s », le plafond dépasse le premier refus — voir `#le-sens-de-linegalite`.',
                    $row['mechanic'],
                ),
            );
        }
    }

    public function test_every_count_is_a_natural_number_and_nothing_grades_a_line(): void
    {
        foreach ($this->rowsOrSkip() as $row) {
            foreach ($row['cards'] as $count) {
                self::assertGreaterThanOrEqual(0, $count);
            }

            self::assertSame(
                ['mechanic', 'family', 'detail', 'rule', 'cards', 'soleObstacleCards', 'sharedCards'],
                array_keys($row),
                'Aucune clef ne classe ni ne pondère : pas de `priority`, pas de `severity`, pas de score.',
            );
            self::assertCount($row['cards']['soleObstacle'], $row['soleObstacleCards']);
            self::assertCount($row['cards']['shared'], $row['sharedCards']);
        }
    }

    public function test_the_rows_are_ordered_by_ceiling_then_first(): void
    {
        $previous = null;

        foreach ($this->rowsOrSkip() as $row) {
            $key = [$row['cards']['soleObstacle'], $row['cards']['first']];

            if ($previous !== null) {
                self::assertGreaterThanOrEqual($key, $previous, 'Le tri est une mesure, jamais une priorité.');
            }

            $previous = $key;
        }
    }

    /**
     * Les trois sources sont **présentes ensemble**, et la troisième est exhaustive : la table
     * fermée des événements sans émetteur a une ligne par entrée, y compris celles à zéro carte —
     * « personne ne l'écoute encore » est une réponse, et la taire ferait disparaître un chantier
     * du rapport le jour où un Set le peuplerait.
     */
    public function test_the_three_sources_are_all_present(): void
    {
        $rows = $this->rowsOrSkip();
        $families = array_unique(array_column($rows, 'family'));

        self::assertContains('effect_without_handler', $families);
        self::assertContains('unemitted_event_producer', $families);
        self::assertNotEmpty(array_filter(
            $rows,
            static fn (array $row): bool => EffectCompilationRefusal::tryFrom($row['family']) !== null,
        ));

        $events = array_values(array_filter(
            $rows,
            static fn (array $row): bool => $row['family'] === 'unemitted_event_producer',
        ));
        self::assertCount(count(UnemittedEvent::cases()), $events);

        $effects = array_filter($rows, static fn (array $row): bool => $row['family'] === 'effect_without_handler');
        foreach ($effects as $row) {
            $effectId = substr($row['mechanic'], strlen('effect:'));
            self::assertNull(
                ExecutableEffect::handlerFor($effectId),
                sprintf('« %s » a un handler et n’a rien à faire dans cette source.', $effectId),
            );
        }
    }

    /**
     * Une ligne d'événement cite la règle que la table fermée lui donne — c'est la seule source
     * dont `rule` ne soit pas `null`, une famille de refus étant le nom de ce que le compilateur
     * ne sait pas lire et non une clause du règlement.
     */
    public function test_only_the_event_source_cites_a_rule(): void
    {
        foreach ($this->rowsOrSkip() as $row) {
            if ($row['family'] === 'unemitted_event_producer') {
                continue;
            }

            self::assertNull($row['rule'], sprintf('« %s » cite une règle sans en avoir une.', $row['mechanic']));
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rowsOrSkip(): array
    {
        /** @var RiftboundEffectsCoverageMeasure $measure */
        $measure = self::getContainer()->get(RiftboundEffectsCoverageMeasure::class);

        if ($measure->corpus() === []) {
            self::markTestSkipped('Corpus normalisé absent.');
        }

        $rows = $this->backlog->backlog($this->game('riftbound'));

        if ($rows === []) {
            self::markTestSkipped('Artefacts CardAst absents — `riftbound:ast:generate` d’abord.');
        }

        return $rows;
    }

    private function game(string $slug): Game
    {
        $game = new Game();
        $game->setName($slug);
        $game->setSlug($slug);

        return $game;
    }
}
