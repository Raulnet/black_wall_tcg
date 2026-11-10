<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationSection;
use App\Plugin\Riftbound\Game\Clock\ModeClock;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFacts;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFactsReader;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicHistory;
use App\Plugin\Riftbound\Game\Decision\Chain\ResponseClass;
use App\Plugin\Riftbound\Game\Decision\Context\PlayGameContext;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\ModeParameters;

/**
 * **L'évaluateur** (task E3/2.10, ⚖️ n°7 de l'ADR 0169) — la composition des neuf lecteurs (2.1 → 2.9) en un
 * `array<string, Term>` clefé par le nom du terme, suffixes compris (`EvaluationTerm#suffixes`). Il ne lit que ce
 * qu'un siège a le droit de lire : son contexte de jeu, son historique public (la suite de ses projections masquées),
 * le mode et l'horloge — des **données** que l'arbitre lui passe —, et {@see EvaluationInputs}. Aucun service :
 * chaque lecteur est pur et construit ici, si bien qu'il s'appelle sans conteneur.
 *
 * <a id="ordre"></a>
 * ## L'ordre des dépendances
 *
 * Stocks (2.1, sur les faits publics du dernier pas) → flux sur un tour pour **les deux sièges**, le second suffixé
 * `:opponent`, puis la fenêtre des tours clés si l'arbitre la donne (2.2) → revenu attendu (2.3) → tempo (2.4) →
 * Plays servis (2.8, {@see ServedPlaysState}) → phase (2.5) → retard de reconstruction (2.6) → inévitabilité (2.7) →
 * main (2.8) → plage (2.9) → les termes de l'espace de décision → les différés. Chaque lecteur reçoit les termes déjà
 * rendus ; aucun ne lit un terme rendu après lui. Les Plays servis ne voient donc ni la phase, ni le retard, ni
 * l'inévitabilité : une précondition qui les cite y est **inconnue** (`precondition_unknown`), jamais devinée.
 *
 * <a id="entrees"></a>
 * ## Chaque cas a une clef — un terme qu'une entrée manque est `unavailable`, jamais omis
 *
 * | Absence | Termes | Raison |
 * |---|---|---|
 * | aucun Battlefield en jeu | les quatre stocks par lieu, clef nue | `no_battlefield` |
 * | pas de classification au contexte | les six `expected_income*` | `no_classification` |
 * | case `own_hand` non cochée | `hand_quality`, `card_status` | `hand_not_visible` (2.8) |
 * | une projection sans la main du siège | `hand_quality`, `card_status` | `hand_not_in_context` |
 * | pas d'index du deck, un Play servi | `hand_quality`, `card_status:*` | `no_deck_index` |
 * | pas de `D(S)` donné | `flexibility` | `requires:decision_space` |
 * | toujours en E3 | `alignment` | `requires:decision_space` — l'étage 2 de la comparaison le lit (2.16) |
 * | pas d'audit donné | `pressure` | `requires:response_audit` |
 * | un audit `uncertain` | `pressure` | `response_audit_uncertain` |
 * | {@see EvaluationTerm::deferredTo()} | `plan_damage`, `realisation_class`, `convertibility` | `deferred_to:E5`, `deferred_to:E4` |
 *
 * Sans classification, le retard de reconstruction lit une section absente : le lecteur dit lui-même ce qu'il ne sait
 * pas (`0` si rien n'est retiré, `cost_unknown` sinon). Un lecteur garde toujours sa propre raison.
 *
 * <a id="la-main"></a>
 * ## La main du siège est dans sa projection masquée
 *
 * `PlayGameContext` ne porte pas la main (seul `handSize` est un fait public), mais l'historique public d'un siège
 * est la suite de **ses** projections masquées (`PublicHistory#definition`), et la projection masquée sert au siège
 * sa propre main (`seats[i].hand`, `cardId` par exemplaire) — la lecture d'`OwnOutOfDeck`. L'évaluateur la lit là,
 * au dernier pas, et seulement si la case `own_hand` est cochée.
 *
 * <a id="pression"></a>
 * ## La pression, depuis l'audit de réponse
 *
 * `07-5-2` : la pression est le rétrécissement de `D(S)` **adverse**. L'audit de la porte 4 dit combien l'adversaire
 * peut répondre sur ses ressources publiques ; moins il le peut, plus son espace est étroit. Un audit `none` (aucune
 * réponse possible) est une pression **forte** (`strong`), `limited` une pression **moyenne** (`medium`), `open` une
 * pression **faible** (`weak`). `uncertain` n'est pas un degré mais un aveu : la pression n'est pas lue. La plage
 * (2.9), que le cadrage nomme aussi, n'est jamais mesurée en E3 et n'entre pas dans la correspondance.
 */
final class StateEvaluator
{
    public const OPPONENT = 'opponent';
    public const NO_CLASSIFICATION = 'no_classification';
    public const HAND_NOT_IN_CONTEXT = 'hand_not_in_context';
    public const NO_DECK_INDEX = 'no_deck_index';
    public const NO_BATTLEFIELD = 'no_battlefield';
    public const REQUIRES = 'requires';
    public const DEFERRED_TO = 'deferred_to';
    public const AUDIT_UNCERTAIN = 'response_audit_uncertain';

    public const STRONG = 'strong';
    public const MEDIUM = 'medium';
    public const WEAK = 'weak';

    /** @return array<string, Term> chaque cas d'{@see EvaluationTerm} au moins une fois (`#entrees`) */
    public function evaluate(
        PlayGameContext $context,
        PublicHistory $history,
        ModeParameters $mode,
        ModeClock $clock,
        EvaluationInputs $inputs = new EvaluationInputs(),
    ): array {
        $seat = $context->seatIndex;
        $facts = (new PublicFactsReader())->read($history->last()->projection);
        $opponent = self::opponentOf($facts, $seat);

        $terms = self::places((new StockReader())->read($facts, $seat));
        $terms = [...$terms, ...self::flows($history, $seat, $opponent, $inputs->keyTurnsWindow)];
        $terms = [...$terms, ...self::income($context, $facts, $seat, $mode)];
        $terms = [...$terms, ...(new PointTempoReader())->read($facts, $seat, $mode, $clock)];
        $plans = ServedPlaysState::fromContext($context, $inputs->servablePlays, $facts, $terms);
        $terms = [...$terms, ...(new PositionPhaseReader())->read($terms, $clock, $mode, $plans)];
        $classification = $context->hasClassification()
            ? $context->classification()
            : ClassificationSection::absent();
        $terms = [
            ...$terms,
            ...(new RebuildDelayReader())->read($inputs->removedCardIds, $facts, $opponent, $classification, $terms),
        ];
        $terms = [...$terms, ...(new InevitabilityReader())->read($terms, $plans)];
        $terms = [...$terms, ...self::hand($context, $history, $plans)];
        $terms = [...$terms, ...(new RangeWidthReader())->read($context->knowledge)];

        return [...$terms, ...self::decisionTerms($inputs), ...self::deferred()];
    }

    /** La version de l'évaluateur, que la décision enregistre (task 1.17). */
    public function version(): string
    {
        return EvaluatorVersion::CURRENT;
    }

    /**
     * Sans Battlefield en jeu, un stock par lieu n'a aucun suffixe à porter : sa clef nue dit pourquoi (`#entrees`).
     *
     * @param array<string, Term> $stocks
     *
     * @return array<string, Term>
     */
    private static function places(array $stocks): array
    {
        foreach (EvaluationTerm::cases() as $case) {
            $prefix = $case->value . EvaluationTerm::SUFFIX_SEPARATOR;
            $named = array_filter(array_keys($stocks), static fn (string $n): bool => str_starts_with($n, $prefix));
            if ($case->perPlace() && [] === $named) {
                $stocks[$case->value] = Term::unavailable($case->value, self::NO_BATTLEFIELD);
            }
        }

        return $stocks;
    }

    /** @return array<string, Term> les flux d'un tour des deux sièges, puis ceux des tours clés s'ils sont donnés */
    private static function flows(PublicHistory $history, int $seat, int $opponent, ?FlowWindow $keyTurns): array
    {
        $reader = new FlowReader();
        $terms = $reader->readOneTurn($history, $seat);
        foreach ($reader->readOneTurn($history, $opponent) as $name => $term) {
            $renamed = $name . EvaluationTerm::SUFFIX_SEPARATOR . self::OPPONENT;
            $terms[$renamed] = self::renamed($term, $renamed);
        }

        return null === $keyTurns ? $terms : [...$terms, ...$reader->read($history, $seat, $keyTurns)];
    }

    /** @return array<string, Term> les six termes du revenu attendu, ou leur aveu sans classification (`#entrees`) */
    private static function income(PlayGameContext $context, PublicFacts $facts, int $seat, ModeParameters $mode): array
    {
        if ($context->hasClassification()) {
            return (new ExpectedIncomeReader())->read($facts, $seat, $context->classification(), $mode);
        }
        $separator = EvaluationTerm::SUFFIX_SEPARATOR;
        $income = EvaluationTerm::ExpectedIncome->value;
        $terms = [];
        foreach (['', $separator . self::OPPONENT] as $suffix) {
            foreach (['', $separator . ExpectedIncomeReader::UNVERIFIABLE, $separator . ExpectedIncomeReader::UNCLASSIFIED] as $companion) {
                $name = $income . $companion . $suffix;
                $terms[$name] = Term::unavailable($name, self::NO_CLASSIFICATION);
            }
        }

        return $terms;
    }

    /** @return array<string, Term> `hand_quality` et au moins une clef `card_status` (`#la-main`) */
    private static function hand(PlayGameContext $context, PublicHistory $history, PlanState $plans): array
    {
        $visible = $context->has(InformationBox::OwnHand);
        $hand = $visible ? self::ownHand($history->last()->projection, $context->seatIndex) : null;
        $reason = match (true) {
            !$visible => HandQualityReader::HAND_NOT_VISIBLE,
            null === $hand => self::HAND_NOT_IN_CONTEXT,
            $context->hasDeckIndex() => null,
            $plans->isEmpty() => $plans->reason() ?? PlanState::NO_PLAY_SERVED,
            default => self::NO_DECK_INDEX,
        };
        $terms = null === $reason
            ? (new HandQualityReader())->read($hand, $plans, $context->deckIndex(), $visible)
            : self::handAvowal($hand ?? [], $reason);

        $status = EvaluationTerm::CardStatus->value;
        foreach (array_keys($terms) as $name) {
            if (str_starts_with($name, $status . EvaluationTerm::SUFFIX_SEPARATOR)) {
                return $terms;
            }
        }
        $quality = $terms[EvaluationTerm::HandQuality->value];
        $terms[$status] = Term::unavailable($status, $quality->reason ?? HandQualityReader::EMPTY_HAND);

        return $terms;
    }

    /**
     * @param list<string> $hand
     *
     * @return array<string, Term>
     */
    private static function handAvowal(array $hand, string $reason): array
    {
        $quality = EvaluationTerm::HandQuality->value;
        $terms = [$quality => Term::unavailable($quality, $reason)];
        foreach (array_unique($hand) as $cardId) {
            $name = EvaluationTerm::CardStatus->value . EvaluationTerm::SUFFIX_SEPARATOR . $cardId;
            $terms[$name] = Term::unavailable($name, $reason);
        }

        return $terms;
    }

    /**
     * La main du siège dans sa projection masquée, un identifiant par exemplaire ; `null` quand la projection ne la
     * sert pas.
     *
     * @param array<string, mixed> $projection
     *
     * @return list<string>|null
     */
    private static function ownHand(array $projection, int $seat): ?array
    {
        foreach (\is_array($projection['seats'] ?? null) ? $projection['seats'] : [] as $entry) {
            if (!\is_array($entry) || ($entry['index'] ?? null) !== $seat || !\is_array($entry['hand'] ?? null)) {
                continue;
            }
            $hand = [];
            foreach ($entry['hand'] as $card) {
                $cardId = \is_array($card) ? ($card['cardId'] ?? null) : null;
                if (!\is_string($cardId) || '' === $cardId) {
                    return null;
                }
                $hand[] = $cardId;
            }

            return $hand;
        }

        return null;
    }

    /** @return array<string, Term> `flexibility`, `pressure`, `alignment` (`#entrees`, `#pression`) */
    private static function decisionTerms(EvaluationInputs $inputs): array
    {
        $flexibility = EvaluationTerm::Flexibility->value;
        $pressure = EvaluationTerm::Pressure->value;
        $alignment = EvaluationTerm::Alignment->value;
        $requiresSpace = self::REQUIRES . EvaluationTerm::SUFFIX_SEPARATOR . TermInput::DecisionSpace->value;
        $requiresAudit = self::REQUIRES . EvaluationTerm::SUFFIX_SEPARATOR . TermInput::ResponseAudit->value;

        $class = match ($inputs->audit?->class) {
            null, ResponseClass::Uncertain => null,
            ResponseClass::None => self::STRONG,
            ResponseClass::Limited => self::MEDIUM,
            ResponseClass::Open => self::WEAK,
        };

        return [
            $flexibility => null === $inputs->space
                ? Term::unavailable($flexibility, $requiresSpace)
                : Term::measured($flexibility, $inputs->space->flexibility(), EvaluationTerm::Flexibility->scale()),
            $pressure => match (true) {
                null === $inputs->audit => Term::unavailable($pressure, $requiresAudit),
                null === $class => Term::unavailable($pressure, self::AUDIT_UNCERTAIN),
                default => Term::measured($pressure, $class, EvaluationTerm::Pressure->scale()),
            },
            $alignment => Term::unavailable($alignment, $requiresSpace),
        ];
    }

    /** @return array<string, Term> les termes que E3 ne lit pas, avec l'étape qui les remplira */
    private static function deferred(): array
    {
        $terms = [];
        foreach (EvaluationTerm::cases() as $case) {
            $stage = $case->deferredTo();
            if (null !== $stage) {
                $terms[$case->value] = Term::unavailable(
                    $case->value,
                    self::DEFERRED_TO . EvaluationTerm::SUFFIX_SEPARATOR . $stage,
                );
            }
        }

        return $terms;
    }

    private static function renamed(Term $term, string $name): Term
    {
        return match ($term->status) {
            TermStatus::Measured => Term::measured($name, $term->value, (string) $term->scale),
            TermStatus::Unavailable => Term::unavailable($name, (string) $term->reason),
            TermStatus::Refused => Term::refused($name, (string) $term->reason),
        };
    }

    private static function opponentOf(PublicFacts $facts, int $seat): int
    {
        $others = array_values(array_diff($facts->seatIndexes(), [$seat]));
        if ([] === $others || array_key_first($others) !== array_key_last($others)) {
            throw new \InvalidArgumentException(sprintf('Seat %d needs exactly one opponent to be evaluated.', $seat));
        }

        return $others[array_key_first($others)];
    }
}
