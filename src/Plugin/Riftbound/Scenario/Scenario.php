<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario;

use App\Plugin\Riftbound\Exception\InvalidScenario;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredAnswers;
use InvalidArgumentException;

/**
 * **Un scénario scripté lu, et seulement un scénario qui tient** (task 1.11, `docs/tasks/phase-3/E1-etage-
 * information/1.11-scenario-l-objet-valeur.md`) — le miroir typé de `Resources/Schema/Scenario.schema.json`
 * (task 1.10), propriété pour propriété : une position figée, le siège sous test, les réponses déclarées de
 * l'adversaire, deux lignes au moins avec leur triplet, le profil attendu, l'hypothèse décisive, la condition
 * de renversement, le verdict et l'historique des révisions (guideline §9.2).
 *
 * <a id="invariants"></a>
 * ## Ce que le schéma ne sait pas dire, l'objet le refuse
 *
 * Le `$comment` du schéma délègue ici deux invariants qu'un JSON Schema ne sait pas tenir : des noms de ligne
 * **uniques**, et un `verdict.expected_line` qui nomme une ligne **existante**. Les autres — deux lignes au
 * moins, une révision au moins, les dates ISO, les motifs, deux decks, un siège 0 ou 1, les clefs d'opération —
 * sont ceux du schéma, tenus aussi par l'objet parce qu'aucun validateur JSON Schema ne tourne
 * (`NoopJsonSchemaValidator`). Chacun est un {@see InvalidScenario} nommé, avec le chemin du champ fautif.
 *
 * <a id="aucune-lecture"></a>
 * ## Aucune lecture de fichier
 *
 * Les constructeurs prennent des valeurs typées ; lire un fichier, refuser une `formatVersion` inconnue et
 * confronter le `behaviour` à la liste offerte est le lecteur (task 2.12). L'objet est de la version
 * {@see self::FORMAT_VERSION} par construction, d'où l'absence de champ.
 *
 * <a id="reponses-adverses"></a>
 * ## Les réponses adverses restent un tableau
 *
 * `opponentAnswers` garde le tableau que {@see DeclaredAnswers} accepte, et ne garde pas un `DeclaredAnswers` :
 * cette file a des curseurs (`#file-consommee` de la 1.9), et un objet valeur qui en porterait un changerait
 * d'état au premier `next()`. Le tableau est VALIDÉ ici en construisant une file qu'on jette ; le coureur
 * (3.10) construit la sienne, neuve à chaque partie.
 */
final readonly class Scenario
{
    /** Le `formatVersion` de `Scenario.schema.json` que cet objet reflète. */
    public const FORMAT_VERSION = 1;

    /**
     * @param array<string, list<string>> $opponentAnswers genre d'attente => identifiants d'action, dans l'ordre
     *                                                     où ce genre est demandé (`#reponses-adverses`)
     * @param list<ScenarioLine>          $lines           deux au moins, aux noms uniques
     * @param list<ScenarioRevision>      $revisions       une au moins, la première étant la création
     */
    public function __construct(
        public string $slug,
        public string $title,
        public ScenarioSource $source,
        public ScenarioPosition $position,
        public SeatUnderTest $seatUnderTest,
        public array $opponentAnswers,
        public array $lines,
        public string $expectedProfile,
        public string $decisiveHypothesis,
        public string $reversalCondition,
        public ScenarioVerdict $verdict,
        public array $revisions,
    ) {
        ScenarioGuard::matches($slug, ScenarioGuard::NAME_PATTERN, 'slug');
        ScenarioGuard::text($title, 'title');
        ScenarioGuard::text($expectedProfile, 'expected_profile');
        ScenarioGuard::text($decisiveHypothesis, 'decisive_hypothesis');
        ScenarioGuard::text($reversalCondition, 'reversal_condition');
        self::checkAnswers($opponentAnswers);
        self::checkLines($lines, $verdict);
        ScenarioGuard::list($revisions, 'revisions');
        if ($revisions === []) {
            throw InvalidScenario::noRevision();
        }
    }

    /** La ligne que le verdict désigne — elle existe, `#invariants` le garantit. */
    public function expectedLine(): ScenarioLine
    {
        foreach ($this->lines as $line) {
            if ($line->name === $this->verdict->expectedLine) {
                return $line;
            }
        }

        throw new \LogicException('The verdict names an existing line by construction.');
    }

    /** @return list<string> les noms des lignes, dans l'ordre du scénario */
    public function lineNames(): array
    {
        return array_map(static fn (ScenarioLine $line): string => $line->name, $this->lines);
    }

    /**
     * @param array<string, list<string>> $answers
     */
    private static function checkAnswers(array $answers): void
    {
        try {
            new DeclaredAnswers($answers);
        } catch (InvalidArgumentException $refusal) {
            throw InvalidScenario::invalidAnswers($refusal);
        }
    }

    /**
     * @param list<ScenarioLine> $lines
     */
    private static function checkLines(array $lines, ScenarioVerdict $verdict): void
    {
        ScenarioGuard::list($lines, 'lines');
        if (count($lines) < 2) {
            throw InvalidScenario::tooFewLines(count($lines));
        }
        $names = [];
        foreach ($lines as $index => $line) {
            if (in_array($line->name, $names, true)) {
                throw InvalidScenario::duplicateLine($index, $line->name);
            }
            $names[] = $line->name;
        }
        if (!in_array($verdict->expectedLine, $names, true)) {
            throw InvalidScenario::unknownExpectedLine($verdict->expectedLine, $names);
        }
    }
}
