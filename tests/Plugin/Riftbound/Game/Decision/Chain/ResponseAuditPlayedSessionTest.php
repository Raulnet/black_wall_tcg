<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Chain;

use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationSection;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Chain\ResponseAudit;
use App\Plugin\Riftbound\Game\Decision\Chain\ResponseClass;
use App\Plugin\Riftbound\Game\Decision\Context\PlayGameContext;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Information\InformationLevel;
use App\Plugin\Riftbound\Game\Phase;
use App\Tests\Plugin\Riftbound\Service\GameSetup\PlayedSessionFixture;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **`ResponseAudit` sur une partie réelle** (E3/2.13) — `PlayedSessionFixture` (Lux contre Garen, graine 38, 80 pas) :
 * à chaque rang où le siège 0 tient sa Main Phase (ceux de la 2.12 : 7 → 11, 36 → 50), l'audit du siège 1 lu par le
 * siège 0, au niveau 1 (case `opponent_decklist` non cochée) puis au niveau 2 (cochée), le contexte de la fabrique
 * augmenté de la classification de l'index général (ce que la 3.2 portera), sans effet déclenché. La table est
 * publiée dans la fiche (`2.13-responseaudit.md#partie-reelle-2-13`) ; `RESPONSE_AUDIT_DUMP=1` l'imprime.
 */
final class ResponseAuditPlayedSessionTest extends KernelTestCase
{
    use PlayedSessionFixture;

    private const STEPS = 80;

    private const SEAT = 0;

    private const OPPONENT = 1;

    public function testTheOpponentIsAuditedAtEveryMainPhaseOfSeatZero(): void
    {
        $session = $this->playedSession(self::STEPS);
        $classification = $this->classification();
        $classes = [];
        foreach ($session->getSnapshots() as $snapshot) {
            $board = Boardgame::fromArray($snapshot->getState());
            if (Phase::Main !== $board->currentPhase() || self::SEAT !== $board->turnPlayerIndex()) {
                continue;
            }
            $row = [];
            foreach ([InformationLevel::One, InformationLevel::Two] as $level) {
                $context = $this->withClassification(
                    $this->contextFactory()->contextFor(
                        $session,
                        $snapshot,
                        self::SEAT,
                        InformationBoxes::fromLevel($level, true),
                    ),
                    $classification,
                );
                $facts = $context->knowledge->publicFacts();
                $result = (new ResponseAudit())->audit($facts, self::OPPONENT, $context, []);
                self::assertFalse($result->blocks());
                if (!$context->has(InformationBox::OpponentDecklist)
                    && $facts->seat(self::OPPONENT)->handSize > 0) {
                    self::assertNotSame(ResponseClass::None, $result->class);
                    self::assertNotSame(ResponseClass::Limited, $result->class);
                }
                $row[$level->value] = $result;
            }
            $classes[$snapshot->getSequence()] = [$row[1]->class->value, $row[2]->class->value];
            $this->dump($snapshot->getSequence(), $row);
        }

        self::assertCount(20, $classes);
        self::assertSame(self::EXPECTED, $classes);
    }

    /**
     * Rang → (classe sans la case, classe avec). Le siège 1 (Garen) n'a aucune rune au tour 1, toutes épuisées au
     * tour 3, aucune activation publique, et sa liste ne porte aucune carte de vitesse réaction.
     */
    private const EXPECTED = [
        7 => ['uncertain', 'none'],
        8 => ['uncertain', 'none'],
        9 => ['uncertain', 'none'],
        10 => ['uncertain', 'none'],
        11 => ['uncertain', 'none'],
        36 => ['uncertain', 'none'],
        37 => ['uncertain', 'none'],
        38 => ['uncertain', 'none'],
        39 => ['uncertain', 'none'],
        40 => ['uncertain', 'none'],
        41 => ['uncertain', 'none'],
        42 => ['uncertain', 'none'],
        43 => ['uncertain', 'none'],
        44 => ['uncertain', 'none'],
        45 => ['uncertain', 'none'],
        46 => ['uncertain', 'none'],
        47 => ['uncertain', 'none'],
        48 => ['uncertain', 'none'],
        49 => ['uncertain', 'none'],
        50 => ['uncertain', 'none'],
    ];

    /** @param array<int, \App\Plugin\Riftbound\Game\Decision\Chain\ResponseAuditResult> $row */
    private function dump(int $rank, array $row): void
    {
        if (false === getenv('RESPONSE_AUDIT_DUMP')) {
            return;
        }
        fwrite(\STDERR, sprintf(
            "| %d | `%s` | %s | `%s` | %s |\n",
            $rank,
            $row[1]->class->value,
            implode(', ', array_map(static fn (string $r): string => '`' . $r . '`', $row[1]->reasons)),
            $row[2]->class->value,
            implode(', ', array_map(static fn (string $r): string => '`' . $r . '`', $row[2]->reasons)),
        ));
    }

    private function withClassification(
        PlayGameContext $context,
        ClassificationSection $classification,
    ): PlayGameContext {
        return new PlayGameContext(
            $context->seatIndex,
            $context->boxes,
            $context->ownDecklist,
            $context->knowledge,
            $context->projection,
            $context->has(InformationBox::OpponentDecklist) ? $context->opponentDecklist() : null,
            $context->hasDeckIndex() ? $context->deckIndex() : null,
            $context->hasPlaybook() ? $context->playbook() : null,
            $classification,
        );
    }

    private function classification(): ClassificationSection
    {
        $projectDir = static::getContainer()->getParameter('kernel.project_dir');
        \assert(\is_string($projectDir));
        $path = $projectDir . '/src/Plugin/Riftbound/Resources/Knowledge/InteractionIndex.json';
        self::assertFileExists($path);
        $payload = json_decode((string) file_get_contents($path), true, flags: \JSON_THROW_ON_ERROR);
        \assert(\is_array($payload));

        return ClassificationSection::ofIndex($payload);
    }
}
