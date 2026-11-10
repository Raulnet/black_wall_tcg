<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFacts;
use App\Plugin\Riftbound\Game\Decision\Context\PlayGameContext;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybook;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Play;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Precondition;

/**
 * **L'état des plans d'un siège en E3 : les Plays servis dont l'étape courante tient** (task E3/2.8, ⚖️ E3-5) — « *un
 * plan viable est un Play servi par l'index du deck du siège dont les préconditions de l'étape courante tiennent sur
 * les faits publics* » ; « *le Play actif* » est le premier d'entre eux dans l'ordre du Playbook. C'est
 * l'implémentation E3 de {@see PlanState} ; E4 la remplace par le portefeuille, par insertion
 * (`PlanState#extension-e4`).
 *
 * <a id="candidats"></a>
 * ## Chaque candidat, et pourquoi il est retenu ou non
 *
 * Les candidats sont les références du Playbook (dans leur ordre), puis les Plays servables qu'il ne référence pas.
 * {@see self::report()} rend, par `{id}@{version}`, une et une seule de ces réponses :
 *
 * | Réponse | Ce qu'elle dit |
 * |---|---|
 * | `viable` | référencé, servable, et chaque précondition de l'étape courante tient (`true`) |
 * | `not_referenced` | servable, mais le Playbook ne l'épingle pas (à cette version) |
 * | `not_servable` | épinglé, mais le magasin ne le sert pas (`candidate`, `discarded`, version absente — RFT-IA-009) |
 * | `precondition_false:{variable}` | la première précondition fausse de l'étape courante |
 * | `precondition_unknown:{variable}` | aucune n'est fausse, mais celle-ci n'est pas servie (`null`) |
 *
 * **Une fausse l'emporte sur une inconnue** : l'une suffit à dire « non », l'autre dit seulement « je ne sais pas ».
 * Un Play inconnu n'est **pas** viable, et le rapport le distingue d'un Play réfuté.
 *
 * <a id="etape-courante"></a>
 * ## L'étape courante est la première
 *
 * Sans portefeuille, rien ne dit qu'une étape est accomplie : l'étape courante est la première de `steps` (E4 suivra
 * les Plays en cours). Une étape sans précondition tient.
 *
 * <a id="servables"></a>
 * ## Ce que l'appelant passe : les Plays servables, pas le magasin
 *
 * L'évaluateur ne lit aucun fichier. Le magasin (`PlayStore::servableFor()`, un service de `Service\Playbook\`) est lu
 * par l'appelant, qui passe la liste `plays` de son résultat : des {@see Play}, objets de `Game\Decision\`. Importer
 * l'objet résultat lui-même ferait nommer `Service\` à ce dossier, ce que sa frontière refuse ; la liste suffit,
 * puisque tout Play qu'elle ne contient pas est non servable.
 *
 * <a id="tours-cles"></a>
 * ## Les tours clés
 *
 * {@see self::keyTurnsOf()} rend `normalLine.keyTurns` du Play viable, que les schémas v1 et v2 portent tous deux
 * (au moins un tour) ; `[]` pour un Play non viable ou inconnu.
 *
 * Sur les 34 decks réels, aucun Playbook ne référence de Play : l'état est vide et rend
 * {@see PlanState::NO_PLAY_SERVED}.
 */
final readonly class ServedPlaysState implements PlanState
{
    public const VIABLE = 'viable';
    public const NOT_REFERENCED = 'not_referenced';
    public const NOT_SERVABLE = 'not_servable';
    public const PRECONDITION_FALSE = 'precondition_false';
    public const PRECONDITION_UNKNOWN = 'precondition_unknown';

    private const SEPARATOR = ':';

    /** @var array<string, Play> les Plays viables, par identifiant, dans l'ordre du Playbook */
    private array $viable;

    /** @var array<string, string> par `{id}@{version}`, la réponse (`#candidats`) */
    private array $report;

    /**
     * @param list<Play>          $servable les Plays que le magasin sert (`ServablePlays::$plays`, `#servables`)
     * @param array<string, Term> $terms    les termes du siège, pour les dérivées
     */
    public function __construct(
        ?DeckPlaybook $playbook,
        array $servable,
        PublicFacts $facts,
        int $seat,
        array $terms,
        PreconditionEvaluator $evaluator = new PreconditionEvaluator(),
    ) {
        $viable = [];
        $report = [];
        $references = null === $playbook ? [] : $playbook->plays;
        foreach ($references as $reference) {
            $play = self::find($servable, $reference->id, $reference->version);
            $pin = $reference->id . '@' . $reference->version;
            $report[$pin] = null === $play
                ? self::NOT_SERVABLE
                : self::verdict($play, $facts, $seat, $terms, $evaluator);
            if (null !== $play && self::VIABLE === $report[$pin]) {
                $viable[$play->id] = $play;
            }
        }
        foreach ($servable as $play) {
            $report[$play->id . '@' . $play->version] ??= self::NOT_REFERENCED;
        }
        $this->viable = $viable;
        $this->report = $report;
    }

    /**
     * Depuis le contexte de jeu du siège : son Playbook (absent : aucun Play) et son index de siège.
     *
     * @param list<Play>          $servable
     * @param array<string, Term> $terms
     */
    public static function fromContext(
        PlayGameContext $context,
        array $servable,
        PublicFacts $facts,
        array $terms,
    ): self {
        $playbook = $context->hasPlaybook() ? $context->playbook() : null;

        return new self($playbook, $servable, $facts, $context->seatIndex, $terms);
    }

    public function servedPlays(): array
    {
        return array_map('strval', array_keys($this->viable));
    }

    public function activePlay(): ?string
    {
        $first = array_key_first($this->viable);

        return null === $first ? null : (string) $first;
    }

    public function keyTurnsOf(string $playId): array
    {
        $play = $this->viable[$playId] ?? null;

        return null === $play ? [] : $play->normalLine->keyTurns;
    }

    public function isEmpty(): bool
    {
        return [] === $this->viable;
    }

    public function reason(): ?string
    {
        return $this->isEmpty() ? self::NO_PLAY_SERVED : null;
    }

    /**
     * Chaque candidat et sa réponse (`#candidats`).
     *
     * @return array<string, string>
     */
    public function report(): array
    {
        return $this->report;
    }

    /** @param list<Play> $servable */
    private static function find(array $servable, string $id, int $version): ?Play
    {
        foreach ($servable as $play) {
            if ($play->id === $id && $play->version === $version) {
                return $play;
            }
        }

        return null;
    }

    /**
     * `viable`, ou la première précondition fausse, ou la première inconnue (`#candidats`).
     *
     * @param array<string, Term> $terms
     */
    private static function verdict(
        Play $play,
        PublicFacts $facts,
        int $seat,
        array $terms,
        PreconditionEvaluator $evaluator,
    ): string {
        $unknown = null;
        foreach (self::currentStepPreconditions($play) as $precondition) {
            $holds = $evaluator->holds($precondition, $facts, $seat, $terms);
            if (false === $holds) {
                return self::PRECONDITION_FALSE . self::SEPARATOR . $precondition->variable->value;
            }
            if (null === $holds) {
                $unknown ??= self::PRECONDITION_UNKNOWN . self::SEPARATOR . $precondition->variable->value;
            }
        }

        return $unknown ?? self::VIABLE;
    }

    /** @return list<Precondition> les préconditions de l'étape courante, la première (`#etape-courante`) */
    private static function currentStepPreconditions(Play $play): array
    {
        $first = $play->steps[array_key_first($play->steps)] ?? null;

        return null === $first ? [] : $first->preconditions;
    }
}
