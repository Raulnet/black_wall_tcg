<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game;

use App\Plugin\OnePieceCardGame\Game\Draft;
use PHPUnit\Framework\TestCase;

/**
 * The two halves of the Draft guard (ADR 0250, E5-2): every class of `Game/` carries `#[Draft]`, and nothing outside
 * `Game/` — not `Ast/`, not `Command/`, not the Core, not another plugin — names a class that carries it.
 *
 * <a id="la-porte"></a>
 * **One door, named** (one-piece E5/4.3, ADR 0364): the engine leaves the Draft through the seat contracts of the Core,
 * and `Service/GameSetup/OnePieceSessionSetup` is the one file outside `Game/` allowed to name the Draft engine. It
 * does not carry `#[Draft]` itself, and the door is a list of FILES, never a directory: a second class that would
 * cross it is a line added here, in a diff.
 *
 * The scan reads `src/` as PHP TOKENS, so a `use` statement, a grouped `use`, a fully qualified name in code or a
 * `::class` all count; a mention in a comment does not.
 */
final class DraftGuardTest extends TestCase
{
    private const string GAME_NAMESPACE = 'App\\Plugin\\OnePieceCardGame\\Game';

    private const string DOOR_DIRECTORY = 'src/Plugin/OnePieceCardGame/Service/GameSetup/';

    /**
     * The files outside `Game/` that may name the Draft engine — the seat contracts of the Core (ADR 0364) and the
     * classes they delegate to (one-piece E5/4.4, E5/4.5, E5/4.6, E5/4.7, E5/4.8, E5/4.11, E5/4.13.1, E5/4.29, E5/4.35, E5/4.23), each with the contract file that reaches it
     * (null: it is one).
     */
    private const array DOORS = [
        self::DOOR_DIRECTORY . 'OnePieceSessionSetup.php' => null,
        self::DOOR_DIRECTORY . 'OnePieceSessionLifecycle.php' => null,
        self::DOOR_DIRECTORY . 'OnePieceSessionConcede.php' => null,
        self::DOOR_DIRECTORY . 'OnePieceEngine.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'OnePieceSessionState.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'OnePieceProjection.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'OnePieceLegalActions.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'OnePieceSessionAnswer.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'OnePieceSessionAdvance.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'OnePieceCpuAnswer.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'OnePieceCpuDecision.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'OnePieceDecisionRow.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'OnePieceRefused.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'OnePieceSeatMask.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'OnePieceHiddenCards.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'OnePieceDerivedValues.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'OnePiecePayments.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'OnePiecePaymentView.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'OnePieceDonsAhead.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/OnePieceStep.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/StepMoves.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/StepMove.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/SetupSteps.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/StepNames.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/StepPlaces.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/TurnSteps.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/StepTally.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/TurnEndSteps.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/MainSteps.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/AttackSteps.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/BlockSteps.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/CounterSteps.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/DamageSteps.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/LifeSteps.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/TriggerSteps.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/EndSteps.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Journal/OnePieceJournal.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Journal/RankLines.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/EffectSteps.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Journal/EffectLines.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'OnePieceEffectRequest.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'OnePieceAskingInstruction.php' => 'OnePieceSessionPlay.php', // one-piece E5/4.23.1
        self::DOOR_DIRECTORY . 'OnePieceNextRequest.php' => 'OnePieceSessionPlay.php', // one-piece E5/4.23.2
        self::DOOR_DIRECTORY . 'Step/AnswerSteps.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Journal/AnswerLines.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/EffectCards.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/EffectCardRest.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/EffectCardReason.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/EffectVerbs.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/ZoneOrder.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Journal/EffectCardLines.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/EffectValues.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/OncePerTurnMarks.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Journal/EffectValueLines.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/EffectDons.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/CostSteps.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Journal/EffectDonLines.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Journal/JournalText.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/ReplacementSteps.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/ProtectionSteps.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Journal/ReplacementLines.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/RequestSteps.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/BattleStepSteps.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/BattleEffectSteps.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'Step/EventPlaced.php' => 'OnePieceSessionPlay.php',
        self::DOOR_DIRECTORY . 'OnePieceDeclaredGames.php' => 'OnePieceSessionPlay.php', // one-piece E5/5.4
        self::DOOR_DIRECTORY . 'OnePieceDeclaredGame.php' => 'OnePieceSessionPlay.php',
    ];

    public function test_every_class_of_game_carries_draft_with_its_reason(): void
    {
        $classes = $this->gameClasses();
        self::assertNotEmpty($classes);

        foreach ($classes as $class) {
            $attributes = (new \ReflectionClass($class))->getAttributes(Draft::class);
            self::assertCount(1, $attributes, $class . ' must carry #[Draft].');
            self::assertStringContainsString('ADR 0250', $attributes[0]->newInstance()->reason, $class);
        }
        self::assertFileExists(dirname(__DIR__, 4) . '/' . Draft::ADR);
    }

    public function test_nothing_outside_game_names_a_draft_class(): void
    {
        $offenders = [];
        foreach ($this->sourceFiles() as $file) {
            if (str_starts_with($file, $this->gameDirectory() . '/') || $this->isDoor($file)) {
                continue;
            }
            $names = $this->draftNamesIn((string) file_get_contents($file));
            if ([] !== $names) {
                $offenders[] = $file . ': ' . implode(', ', $names);
            }
        }

        self::assertSame([], $offenders, 'Draft code is imported only from inside Game/ (ADR 0250).');
    }

    /**
     * Each door exists and names the Draft engine — else it is no door —, and it is a seat contract of the Core or a
     * class of `Service/GameSetup/` that a seat contract reaches: the contract named beside it implements one, and the
     * door's class is named in it or in a door it delegates to.
     */
    public function test_each_door_is_a_seat_contract_or_serves_one_and_names_the_draft(): void
    {
        $root = dirname(__DIR__, 4) . '/';
        $sources = array_map(
            static fn (string $door): string => (string) file_get_contents($root . $door),
            array_combine(array_keys(self::DOORS), array_keys(self::DOORS)),
        );
        foreach (self::DOORS as $door => $contract) {
            self::assertFileExists($root . $door);
            self::assertNotSame([], $this->draftNamesIn($sources[$door]), $door);
            $served = null === $contract
                ? $sources[$door]
                : (string) file_get_contents($root . self::DOOR_DIRECTORY . $contract);
            self::assertMatchesRegularExpression('/implements GameSession\w+Interface/', $served, $door);
            if (null === $contract) {
                continue;
            }
            $others = array_diff_key($sources, [$door => true]);
            $named = array_filter(
                [$served, ...array_values($others)],
                static fn (string $source): bool => 1 === preg_match('/\b' . basename($door, '.php') . '\b/', $source),
            );
            self::assertNotSame([], $named, $door . ' is reached by no seat contract.');
        }
    }

    public function test_no_class_outside_game_carries_draft(): void
    {
        $offenders = [];
        foreach ($this->sourceFiles() as $file) {
            $source = (string) file_get_contents($file);
            if (!str_starts_with($file, $this->gameDirectory() . '/') && str_contains($source, '#[Draft')) {
                $offenders[] = $file;
            }
        }

        self::assertSame([], $offenders);
    }

    /** The guard turns red on a fabricated import, whatever its form. */
    public function test_the_scan_catches_a_fabricated_import(): void
    {
        $fabricated = [
            '<?php use App\Plugin\OnePieceCardGame\Game\State\GameState;',
            '<?php use App\Plugin\OnePieceCardGame\Game\{LiveGame, PaymentBuffer};',
            '<?php $x = new \App\Plugin\OnePieceCardGame\Game\LiveGame($s);',
            '<?php namespace App\Plugin\OnePieceCardGame\Command; use App\Plugin\OnePieceCardGame\Game;',
            '<?php namespace App\Plugin\OnePieceCardGame; $x = Game\State\ZoneKind::Deck;',
            '<?php $c = \App\Plugin\OnePieceCardGame\Game\Draft::class;',
        ];
        foreach ($fabricated as $source) {
            self::assertNotSame([], $this->draftNamesIn($source), $source);
        }

        $clean = [
            '<?php use App\Plugin\OnePieceCardGame\GameplayHelper;',
            '<?php use App\Plugin\OnePieceCardGame\Ast\Foo; // App\Plugin\OnePieceCardGame\Game\LiveGame',
            '<?php namespace App\Plugin\OnePieceCardGame\Game; class Inside {}',
        ];
        foreach ($clean as $source) {
            self::assertSame([], $this->draftNamesIn($source), $source);
        }
    }

    /**
     * The qualified names of the source that point into the Draft namespace — as written, or resolved against the
     * file's own namespace (`new Game\LiveGame()` inside `App\Plugin\OnePieceCardGame`).
     *
     * @return list<string>
     */
    private function draftNamesIn(string $source): array
    {
        $names = [];
        $namespace = '';
        $declaring = false;
        foreach (\PhpToken::tokenize($source) as $token) {
            if ($token->isIgnorable()) {
                continue;
            }
            if ($token->is(T_NAMESPACE)) {
                $declaring = true;
                continue;
            }
            if ($declaring && $token->is([T_NAME_QUALIFIED, T_STRING])) {
                $namespace = $token->text;
            } elseif ($token->is([T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED])) {
                $name = ltrim($token->text, '\\');
                $resolved = $token->is(T_NAME_QUALIFIED) && '' !== $namespace ? $namespace . '\\' . $name : $name;
                if ($this->isDraft($name) || $this->isDraft($resolved)) {
                    $names[] = $name;
                }
            }
            $declaring = false;
        }

        return $names;
    }

    private function isDoor(string $file): bool
    {
        return array_key_exists(substr($file, strlen(dirname(__DIR__, 4)) + 1), self::DOORS);
    }

    private function isDraft(string $name): bool
    {
        return $name === self::GAME_NAMESPACE || str_starts_with($name, self::GAME_NAMESPACE . '\\');
    }

    /** @return list<class-string> */
    private function gameClasses(): array
    {
        $classes = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->gameDirectory()));
        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo || 'php' !== $file->getExtension()) {
                continue;
            }
            $relative = substr($file->getPathname(), strlen($this->gameDirectory()) + 1, -4);
            $class = self::GAME_NAMESPACE . '\\' . str_replace('/', '\\', $relative);
            self::assertTrue(
                class_exists($class) || interface_exists($class) || enum_exists($class) || trait_exists($class),
                $class,
            );
            $classes[] = $class;
        }
        sort($classes);

        /** @var list<class-string> $classes */
        return $classes;
    }

    /** @return list<string> */
    private function sourceFiles(): array
    {
        $files = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(dirname(__DIR__, 4) . '/src'));
        foreach ($iterator as $file) {
            if ($file instanceof \SplFileInfo && 'php' === $file->getExtension()) {
                $files[] = $file->getPathname();
            }
        }

        return $files;
    }

    private function gameDirectory(): string
    {
        return dirname(__DIR__, 4) . '/src/Plugin/OnePieceCardGame/Game';
    }
}
