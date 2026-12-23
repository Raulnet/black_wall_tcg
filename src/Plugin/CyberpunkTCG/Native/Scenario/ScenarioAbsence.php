<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Scenario;

/**
 * <a id="les-causes"></a>
 * Why a test of the engine has no case (cyberpunk E12/2.9): it makes no gesture on a game. The vocabulary is closed,
 * and says what the test holds instead — so what no case replaces when the PHP engine goes (E12/5.3).
 *
 * `effects_engine` is SEEN: the test called the engine of the effects itself. The others are the directory of the test,
 * each directory being about one part of the engine; a directory not declared here stops the export.
 */
enum ScenarioAbsence: string
{
    case EffectsEngine = 'effects_engine';
    case InternalClass = 'internal_class';
    case StateReading = 'state_reading';
    case CardReading = 'card_reading';
    case CardAstReading = 'card_ast_reading';
    case FactReading = 'fact_reading';
    case PolicyChoice = 'policy_choice';
    case DrawAlone = 'draw_alone';
    case DeckReading = 'deck_reading';
    case LineVerdict = 'line_verdict';
    case DeclarationReading = 'declaration_reading';
    case GameOrigin = 'game_origin';
    case MeasurePlan = 'measure_plan';
    case SourceGuard = 'source_guard';

    /** @param string $test the test class, its path under the tests of the engine */
    public static function of(string $test, bool $effects): self
    {
        return $effects ? self::EffectsEngine : match (str_contains($test, '/') ? strstr($test, '/', true) : $test) {
            'Effect', 'Request', 'Turn', 'Engine' => self::InternalClass,
            'State' => self::StateReading,
            'Card' => self::CardReading,
            'Ability' => self::CardAstReading,
            'Fact' => self::FactReading,
            'Policy' => self::PolicyChoice,
            'Chance' => self::DrawAlone,
            'Deck' => self::DeckReading,
            'Coverage' => self::LineVerdict,
            'Declared' => self::DeclarationReading,
            'Setup' => self::GameOrigin,
            'Measure' => self::MeasurePlan,
            'GameLayerGuardTest' => self::SourceGuard,
            default => throw new \InvalidArgumentException(sprintf(
                'No cause is declared for %s, which makes no gesture: declare it in %s.',
                $test,
                self::class,
            )),
        };
    }

    public function says(): string
    {
        return match ($this) {
            self::EffectsEngine => 'appelle le moteur des effets directement : la file, ce qui est entendu',
            self::InternalClass => 'interroge une classe interne : un coût, un droit, une condition, une offre '
                . 'd\'effet, un paiement, un vocabulaire',
            self::StateReading => 'relit un état ou une de ses versions, ou juge ses invariants',
            self::CardReading => 'lit une carte ou sa Power courante',
            self::CardAstReading => 'relit un CardAst',
            self::FactReading => 'relit un fait ou un journal',
            self::PolicyChoice => 'lit le choix d\'un comportement sur une offre',
            self::DrawAlone => 'tire un hasard pris seul',
            self::DeckReading => 'lit une liste de deck ou ses refus',
            self::LineVerdict => 'juge le verdict d\'une ligne',
            self::DeclarationReading => 'relit une déclaration ou ses refus',
            self::GameOrigin => 'bâtit l\'origine d\'une partie',
            self::MeasurePlan => 'énumère les plans de la mise en place',
            self::SourceGuard => 'lit les imports du moteur',
        };
    }
}
