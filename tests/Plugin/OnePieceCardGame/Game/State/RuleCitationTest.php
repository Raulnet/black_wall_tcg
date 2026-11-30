<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Battle\AttackStep;
use App\Plugin\OnePieceCardGame\Game\Battle\BattleEffects;
use App\Plugin\OnePieceCardGame\Game\Battle\BlockStep;
use App\Plugin\OnePieceCardGame\Game\Battle\CounterStep;
use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\Battle\DamageStep;
use App\Plugin\OnePieceCardGame\Game\Battle\EndOfBattle;
use App\Plugin\OnePieceCardGame\Game\Battle\LeaderDamage;
use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Effect\EffectKeyword;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Game\End\RuleProcessing;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Fact\PaymentMode;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\TriggerAftermath;
use App\Plugin\OnePieceCardGame\Game\Setup\LifeAndFirstTurn;
use App\Plugin\OnePieceCardGame\Game\Setup\OpeningHands;
use App\Plugin\OnePieceCardGame\Game\Setup\ShuffleAndDesignate;
use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
use App\Plugin\OnePieceCardGame\Game\State\CitesRule;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\EndCause;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Game\Turn\DonPhase;
use App\Plugin\OnePieceCardGame\Game\Turn\DrawPhase;
use App\Plugin\OnePieceCardGame\Game\Turn\EndPhase;
use App\Plugin\OnePieceCardGame\Game\Turn\MainRequest;
use App\Plugin\OnePieceCardGame\Game\Turn\RefreshPhase;
use App\Plugin\OnePieceCardGame\Game\Turn\TurnEffects;
use App\Plugin\OnePieceCardGame\Service\RuleImport\OnePieceRulebookParser;
use App\Tests\Plugin\OnePieceCardGame\Game\Battle\BattleGames;
use PHPUnit\Framework\TestCase;

/**
 * Every rule number the closed vocabularies cite exists in the Règles complètes, read through the plugin's own parser
 * — never through a pattern written here.
 */
final class RuleCitationTest extends TestCase
{
    private const string DOCUMENT = '/src/Plugin/OnePieceCardGame/document/OnePiece_Regles_completes_fr_FR.md';

    /** @var list<class-string<CitesRule>> */
    private const array VOCABULARIES = [
        ZoneKind::class,
        Phase::class,
        BattleStep::class,
        DonState::class,
        Orientation::class,
        EndCause::class,
        FactKind::class,
        PaymentMode::class,
        RequestKind::class,
        ActionKind::class,
        EffectDuration::class,
        ModifiedValue::class,
        EffectKeyword::class,
    ];

    public function test_every_case_cites_an_existing_rule(): void
    {
        $rules = $this->rules();
        foreach (self::VOCABULARIES as $enum) {
            self::assertTrue(enum_exists($enum));
            foreach ($enum::cases() as $case) {
                if (str_starts_with($case->rule(), 'ADR ')) {
                    continue; // a rule of the platform: its decision is checked below
                }
                self::assertArrayHasKey($case->rule(), $rules, $enum . '::' . $case->name);
            }
        }
    }

    /** The one cause no rule founds names the decision that does (ADR 0462), and that decision exists. */
    public function test_the_platform_cause_names_an_existing_decision(): void
    {
        $platform = array_values(array_filter(EndCause::cases(), static fn (EndCause $cause): bool => !$cause->fromRulebook()));
        self::assertSame([EndCause::IdleTurns], $platform);
        self::assertSame('ADR 0462', EndCause::IdleTurns->rule());
        self::assertCount(1, (array) glob(dirname(__DIR__, 5) . '/docs/adr/0462-*.md'));
    }

    /**
     * The only cases that cite a decision rather than a rule are the platform's: the draw (ADR 0462) and the reset of
     * its count (ADR 0469, `End/IdleTurns`) — and each decision exists.
     */
    public function test_every_decision_cited_in_place_of_a_rule_exists(): void
    {
        $platform = [];
        foreach (self::VOCABULARIES as $enum) {
            foreach ($enum::cases() as $case) {
                if (str_starts_with($case->rule(), 'ADR ')) {
                    $platform[] = $case->name . ': ' . $case->rule();
                    $number = substr($case->rule(), 4);
                    self::assertCount(1, (array) glob(dirname(__DIR__, 5) . '/docs/adr/' . $number . '-*.md'));
                }
            }
        }

        self::assertSame(['IdleTurns: ADR 0462', 'ResetIdleTurns: ADR 0469', 'ResetIdleTurns: ADR 0469'], $platform);
    }

    public function test_the_zone_sub_rules_exist_and_are_those_the_zones_are_numbered_by(): void
    {
        $rules = $this->rules();
        foreach (ZoneKind::cases() as $zone) {
            self::assertArrayHasKey($zone->visibilityRule(), $rules, $zone->name);
            self::assertStringStartsWith($zone->rule() . '.', $zone->visibilityRule());
            $capacity = $zone->capacityRule();
            if (null !== $capacity) {
                self::assertArrayHasKey($capacity, $rules, $zone->name);
            }
        }
    }

    /** The rules a request answers to, beyond the one that gives it its choice, exist too. */
    public function test_the_related_rules_of_every_request_exist(): void
    {
        $rules = $this->rules();
        foreach (RequestKind::cases() as $kind) {
            foreach ($kind->relatedRules() as $rule) {
                self::assertArrayHasKey($rule, $rules, $kind->name . ' → ' . $rule);
            }
        }
    }

    /** The nine zones of 3.1.1, numbered 3.2 → 3.10 in that order: no zone missing, none added. */
    public function test_the_nine_zones_are_those_of_chapter_three(): void
    {
        self::assertSame(
            ['3.2', '3.3', '3.4', '3.5', '3.6', '3.7', '3.8', '3.9', '3.10'],
            array_map(static fn (ZoneKind $zone): string => $zone->rule(), ZoneKind::cases()),
        );
        self::assertSame(
            ['deck', 'hand', 'trash', 'leader', 'character', 'stage', 'life'],
            array_map(static fn (ZoneKind $zone): string => $zone->value, ZoneKind::cardZones()),
        );
    }

    /** The rule classes cite the rule they write (`Procedure` extends `CitesRule`). */
    public function test_every_procedure_cites_an_existing_rule(): void
    {
        $rules = $this->rules();
        $effects = new TurnEffects();
        $steps = [
            new ShuffleAndDesignate(), new OpeningHands(), new LifeAndFirstTurn(new TrackedCorpus()),
            new RefreshPhase($effects), new DrawPhase(), new DonPhase($effects), new MainRequest(),
            new EndPhase($effects), new AttackStep(new BattleEffects(new ArtefactFiles())),
            new BlockStep(BattleGames::choices()),
            new CounterStep(BattleGames::choices()), new EndOfBattle(new BattleEffects(new ArtefactFiles())),
            new DamageStep(
                new CurrentPower(new TrackedCorpus()),
                new LeaderDamage(BattleGames::choices()),
                BattleGames::keywords(),
                Readers::of(new TrackedCorpus(), new ArtefactFiles())->knockOut,
            ),
            new RuleProcessing(), new TriggerAftermath(),
        ];
        foreach ($steps as $step) {
            self::assertArrayHasKey($step->rule(), $rules, $step::class);
        }
    }

    /**
     * Every rule number written as a string literal under `Game/` — a reason, a refusal, a rule a class returns —
     * exists in the Règles complètes.
     */
    public function test_every_rule_number_written_under_game_exists(): void
    {
        $rules = $this->rules();
        $directory = dirname(__DIR__, 5) . '/src/Plugin/OnePieceCardGame/Game';
        $seen = 0;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory)) as $file) {
            if (!$file instanceof \SplFileInfo || 'php' !== $file->getExtension()) {
                continue;
            }
            foreach (\PhpToken::tokenize((string) file_get_contents($file->getPathname())) as $token) {
                $literal = $token->is(T_CONSTANT_ENCAPSED_STRING) ? substr($token->text, 1, -1) : '';
                if (1 === preg_match('/^\d+(\.\d+)+$/', $literal)) {
                    self::assertArrayHasKey($literal, $rules, $file->getFilename());
                    ++$seen;
                }
            }
        }
        self::assertGreaterThan(50, $seen);
    }

    /** @return array<string, true> */
    private function rules(): array
    {
        $contents = file_get_contents(dirname(__DIR__, 5) . self::DOCUMENT);
        self::assertIsString($contents);
        $rules = [];
        foreach ((new OnePieceRulebookParser())->parse($contents)->rules as $rule) {
            $rules[$rule->ruleIndex] = true;
        }

        return $rules;
    }
}
