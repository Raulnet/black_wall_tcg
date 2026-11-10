<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Plugin\Riftbound\Game\Decision\Scoring\StateReading;

/**
 * **Le vocabulaire fermé des termes de l'évaluateur** — guideline §6.1 et §6.2 : « *La liste nommée est celle du
 * catalogue des variables ; un terme nouveau passe par une fiche* ». Un cas par terme, chacun avec sa nature
 * ({@see TermNature}), son échelle native, la fiche d'étude qui le définit, ce qu'il lit ({@see TermInput}), sa règle
 * s'il est un stock, et l'étape qui le remplira s'il n'est pas lisible en E3.
 *
 * <a id="la-liste"></a>
 * ## La liste, fermée
 *
 * | Terme | Nature | Guideline |
 * |---|---|---|
 * | `points` | stock | §6.1 — points |
 * | `hand` | stock | §6.1 — cartes en main |
 * | `might` | stock | §6.1 — Might |
 * | `base_units` | stock | §6.1 — présence en base |
 * | `battlefield_units` | stock | §6.1 — par champ de bataille : unités |
 * | `battlefield_might` | stock | §6.1 — par champ de bataille : Might engagée |
 * | `battlefield_hidden` | stock | §6.1 — par champ de bataille : carte cachée (811) |
 * | `battlefield_deployed_gear` | stock | §6.1 — par champ de bataille : équipement déployé (830) |
 * | `rune_income` | flow | §6.1 — revenu de runes |
 * | `cards_drawn` | flow | §6.1 — cartes piochées |
 * | `points_flow` | flow | §6.1 — points (par tour) |
 * | `might_placed` | flow | §6.1 — Might posée par tour |
 * | `expected_income` | flow | §6.1 — revenu attendu au prochain tour (2 + ramp visible) |
 * | `turns_to_victory` | system | §6.2 — tempo de points `N(s)`, la distance à la victoire |
 * | `point_tempo` | system | §6.1, §6.2 — tempo de points, `PT` (`07-5-3`) |
 * | `position_phase` | system | §6.1, §6.3 — phase |
 * | `rebuild_delay` | system | §6.2 — retard de reconstruction adverse |
 * | `inevitability` | system | §6.2 — inévitabilité |
 * | `hand_quality` | system | §6.2 — qualité de main |
 * | `card_status` | system | §6.2 — carte active / latente / morte |
 * | `range_width` | system | §6.2 — largeur de plage |
 * | `flexibility` | system | §6.2 — souplesse `\|D(S)\|` |
 * | `pressure` | system | §6.2 — pression |
 * | `alignment` | system | §6.2 — alignement |
 * | `plan_damage` | system | §6.2 — dégât au plan |
 * | `realisation_class` | system | §6.2 — classe de réalisation |
 * | `convertibility` | system | §6.2 — convertibilité |
 *
 * « *Classe de réalisation **et** convertibilité : deux colonnes, jamais une somme* » (§6.2, `05-3-4`) : deux cas.
 * « *Tempo de points `N(s)`* » en porte deux aussi, comme ses lecteurs (task 2.4) : `turns_to_victory` est `N(s)`, le
 * nombre de tours jusqu'à la victoire, `point_tempo` est `PT`, l'écart de ces distances entre les deux sièges.
 *
 * <a id="suffixes"></a>
 * ## Le lieu, le siège et la fenêtre sont des SUFFIXES du nom rendu, jamais des cas
 *
 * Un cas nomme une **nature** de terme ; le `Term` que rend un lecteur porte ce nom, suivi au besoin de
 * {@see self::SUFFIX_SEPARATOR} et d'un qualificatif : l'index d'un champ de bataille (`battlefield_might:0`, pour les
 * quatre stocks dont {@see self::perPlace()} est vrai — ⚖️ E3-3, une clef par nature, jamais une clef par lieu), la
 * fenêtre d'un flux (`rune_income:one_turn`), l'autre siège (`turns_to_victory:opponent`), un terme compagnon
 * (`rebuild_delay:max`) ou une carte (`card_status:{cardId}`). Le suffixe n'est pas un vocabulaire de ce type : le
 * nombre qu'un lieu porte est l'index de {@see \App\Plugin\Riftbound\Game\Decision\Scoring\BattlefieldReadings::at()}.
 *
 * <a id="frontiere"></a>
 * ## La frontière RFT-IA-004, par construction
 *
 * « *Une feature est une lecture, un poids est une opinion ; aucun terme dérivé n'entre dans les lectures* » (§6.1).
 * Un stock n'a qu'une entrée, `readings`, et sa règle est celle de la {@see StateReading} de même nom — il ne cite
 * aucun autre terme. Un flux lit l'historique public. Aucun terme ne peut lire un poids : {@see TermInput} n'a pas de
 * cas pour `heuristic_weights` (`TermInput#aucun-poids`).
 *
 * <a id="differes"></a>
 * ## Nommés, jamais omis : les termes que E3 ne lit pas
 *
 * `plan_damage`, `realisation_class` et `convertibility` lisent la ligne normale adverse et l'horloge d'un avantage ;
 * ils sont dans la liste, et {@see self::deferredTo()} dit l'étape qui les remplira — l'évaluateur (task 2.10) les
 * rend `unavailable` avec cette raison.
 */
enum EvaluationTerm: string
{
    /** Ce qui sépare le nom d'un terme de son qualificatif : lieu, siège, fenêtre, compagnon (`#suffixes`). */
    public const SUFFIX_SEPARATOR = ':';

    case Points = 'points';
    case Hand = 'hand';
    case Might = 'might';
    case BaseUnits = 'base_units';
    case BattlefieldUnits = 'battlefield_units';
    case BattlefieldMight = 'battlefield_might';
    case BattlefieldHidden = 'battlefield_hidden';
    case BattlefieldDeployedGear = 'battlefield_deployed_gear';

    case RuneIncome = 'rune_income';
    case CardsDrawn = 'cards_drawn';
    case PointsFlow = 'points_flow';
    case MightPlaced = 'might_placed';
    case ExpectedIncome = 'expected_income';

    case TurnsToVictory = 'turns_to_victory';
    case PointTempo = 'point_tempo';
    case PositionPhase = 'position_phase';
    case RebuildDelay = 'rebuild_delay';
    case Inevitability = 'inevitability';
    case HandQuality = 'hand_quality';
    case CardStatus = 'card_status';
    case RangeWidth = 'range_width';
    case Flexibility = 'flexibility';
    case Pressure = 'pressure';
    case Alignment = 'alignment';
    case PlanDamage = 'plan_damage';
    case RealisationClass = 'realisation_class';
    case Convertibility = 'convertibility';

    public function nature(): TermNature
    {
        if (null !== $this->reading()) {
            return TermNature::Stock;
        }

        return match ($this) {
            self::RuneIncome, self::CardsDrawn, self::PointsFlow, self::MightPlaced,
            self::ExpectedIncome => TermNature::Flow,
            default => TermNature::System,
        };
    }

    /** La lecture d'état dont ce stock est le terme — `null` pour un flux ou un terme de système. */
    public function reading(): ?StateReading
    {
        return StateReading::tryFrom($this->value);
    }

    /** La règle de la lecture d'état, pour un stock ; `null` sinon (un dérivé n'a pas de règle propre). */
    public function rule(): ?string
    {
        return $this->reading()?->rule();
    }

    /** Vrai pour les quatre stocks qui se lisent par champ de bataille, suffixés de l'index du lieu (`#suffixes`). */
    public function perPlace(): bool
    {
        return in_array($this, [
            self::BattlefieldUnits, self::BattlefieldMight, self::BattlefieldHidden, self::BattlefieldDeployedGear,
        ], true);
    }

    /**
     * L'échelle native, le `scale` du `Term` mesuré : `difference` (moi moins lui, exacte) pour un stock,
     * `flow_class` pour un flux lu en classes, une valeur pour le revenu attendu (`runes`, task 2.3), des tours pour
     * `N(s)`, et les classes nommées de chaque terme de système (`docs/etude/variables.md`, colonne « échelle »).
     */
    public function scale(): string
    {
        if (TermNature::Stock === $this->nature()) {
            return 'difference';
        }

        return match ($this) {
            self::ExpectedIncome => 'runes',
            self::TurnsToVictory => 'turns',
            self::PointTempo => 'turns_difference',
            self::PositionPhase => 'phase',
            self::RebuildDelay => 'rebuild_class',
            self::Inevitability => 'inevitability_class',
            self::HandQuality => 'hand_quality_class',
            self::CardStatus => 'card_status_class',
            self::RangeWidth => 'range_class',
            self::Flexibility => 'options',
            self::Pressure => 'pressure_class',
            self::Alignment => 'alignment_class',
            self::PlanDamage => 'plan_damage_class',
            self::RealisationClass => 'realisation_class',
            self::Convertibility => 'convertibility_class',
            default => 'flow_class',
        };
    }

    /** La fiche de `docs/etude/fiches/` qui définit ce terme, sans extension. */
    public function sheet(): string
    {
        return match ($this) {
            self::Points, self::Hand, self::Might, self::RuneIncome, self::CardsDrawn, self::PointsFlow,
            self::MightPlaced => '05-3-3-efficacite-stocks-et-flux',
            self::BaseUnits, self::BattlefieldUnits, self::BattlefieldMight, self::BattlefieldHidden,
            self::BattlefieldDeployedGear => '03-1-1-plateau-et-partie',
            self::ExpectedIncome, self::RebuildDelay => '07-bilan',
            self::TurnsToVictory, self::PointTempo => '07-5-3-tempo-et-tempo-de-points',
            self::PositionPhase => '04-2-2-decisions-locales-plans-globaux',
            self::Inevitability => '08-6-1-postures-et-inevitabilite',
            self::HandQuality => '04-2-1-fonction-objectif-du-deck',
            self::CardStatus => '05-3-1-ressources-comme-potentiel',
            self::RangeWidth => '06-4-6-asymetrie-inference',
            self::Flexibility => '07-5-1-espace-de-decision',
            self::Pressure => '07-5-2-pression-et-initiative',
            self::Alignment => '08-6-2-efficacite-de-sequence',
            self::PlanDamage => '06-4-4-ligne-normale-et-degat',
            self::RealisationClass, self::Convertibility => '05-3-4-avantages-realises-et-non-realises',
        };
    }

    /**
     * Ce que le terme lit, dans l'ordre de {@see TermInput}. Un stock lit `readings` seul ; un flux l'historique
     * public ; un terme de système ses sources, jamais un poids (`#frontiere`).
     *
     * @return non-empty-list<TermInput>
     */
    public function inputs(): array
    {
        if (TermNature::Stock === $this->nature()) {
            return [TermInput::Readings];
        }

        return match ($this) {
            self::ExpectedIncome => [TermInput::PublicHistory, TermInput::Knowledge, TermInput::Mode],
            self::TurnsToVictory, self::PointTempo => [TermInput::Readings, TermInput::Mode],
            self::PositionPhase => [TermInput::Readings, TermInput::DeckIndex, TermInput::Playbook, TermInput::Mode],
            self::RebuildDelay => [
                TermInput::Readings, TermInput::Knowledge, TermInput::Mode, TermInput::DecisionSpace,
            ],
            self::Inevitability => [
                TermInput::Readings, TermInput::PublicHistory, TermInput::Knowledge, TermInput::DeckIndex,
                TermInput::Playbook, TermInput::Mode,
            ],
            self::HandQuality, self::CardStatus => [TermInput::Readings, TermInput::DeckIndex, TermInput::Playbook],
            self::RangeWidth => [TermInput::Knowledge],
            self::Flexibility => [TermInput::DecisionSpace],
            self::Pressure => [TermInput::Knowledge, TermInput::ResponseAudit],
            self::Alignment => [TermInput::DeckIndex, TermInput::Playbook, TermInput::DecisionSpace],
            self::PlanDamage => [TermInput::Knowledge, TermInput::DecisionSpace],
            self::RealisationClass => [
                TermInput::Readings, TermInput::Knowledge, TermInput::Mode, TermInput::DecisionSpace,
            ],
            self::Convertibility => [TermInput::Readings, TermInput::Knowledge, TermInput::Mode],
            default => [TermInput::PublicHistory],
        };
    }

    /**
     * L'étape qui remplira ce terme, `null` s'il se lit en E3 (`#differes`) : le dégât au plan compare une ligne à la
     * ligne normale du **modèle adverse** (`06-4-4` §4, E5) ; la classe de réalisation et la convertibilité lisent le
     * délai d'un avantage contre l'horizon des plans viables du **portefeuille** (`05-3-4`, E4).
     */
    public function deferredTo(): ?string
    {
        return match ($this) {
            self::PlanDamage => 'E5',
            self::RealisationClass, self::Convertibility => 'E4',
            default => null,
        };
    }
}
