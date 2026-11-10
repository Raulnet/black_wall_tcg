<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario;

use App\Plugin\Riftbound\Exception\InvalidScenario;
use App\Plugin\Riftbound\Game\Clock\ModeClock;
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
 * confronter le `behaviour` à la liste offerte est le lecteur (task 2.12).
 *
 * <a id="deux-versions"></a>
 * ## Deux versions de format, un seul objet
 *
 * `$formatVersion` dit sous laquelle des {@see self::FORMAT_VERSIONS} le scénario a été écrit (task E3/1.18,
 * ADR 0172). La v2 ajoute quatre choses, toutes absentes d'un v1 — que l'objet REFUSE sous `formatVersion` 1
 * (`not_in_format_version`), pour qu'un v1 se relise exactement comme avant la v2 :
 *
 * - une troisième position, `from_state` (`ScenarioPosition` `#etat-gele`) ;
 * - `$referenceBand`, la lecture humaine d'une position et sa relecture (⚖️ E3-9, Q17) ;
 * - `$clock`, le temps atteint déclaré par le scénario (⚖️ E3-4) : un `ModeClock` posé par
 *   `ModeClock::timeReachedAt()`, que le moteur appliquera à la position montée (task 3.3) — ici, il est PORTÉ ;
 * - `$draft`, un gabarit gelé (task 4.2) dont les champs requis sont encore « à écrire » : il se lit et se valide,
 *   il ne se joue pas.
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
    /** La `formatVersion` de `Scenario.schema.json` qu'un fichier écrit aujourd'hui (`#deux-versions`). */
    public const FORMAT_VERSION = 2;

    /** Les `formatVersion` que l'objet et le lecteur connaissent ; toute autre est refusée, jamais lue au mieux. */
    public const FORMAT_VERSIONS = [1, 2];

    /** La version d'avant la task E3/1.18, que ne porte aucun champ de `#deux-versions`. */
    public const FIRST_FORMAT_VERSION = 1;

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
        public int $formatVersion = self::FIRST_FORMAT_VERSION,
        public ?ReferenceBand $referenceBand = null,
        public ?ModeClock $clock = null,
        public bool $draft = false,
    ) {
        $this->checkVersion();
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

    /** Un gabarit (`#deux-versions`) : validé, jamais joué. */
    public function isPlayable(): bool
    {
        return !$this->draft;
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

    /** `#deux-versions` — une version connue, et aucun champ de la v2 sous la v1. */
    private function checkVersion(): void
    {
        if (!\in_array($this->formatVersion, self::FORMAT_VERSIONS, true)) {
            throw InvalidScenario::formatVersion((string) $this->formatVersion);
        }
        if ($this->formatVersion !== self::FIRST_FORMAT_VERSION) {
            return;
        }
        $v2 = [
            'position.' . ScenarioPositionKind::FromState->value
                => $this->position->kind === ScenarioPositionKind::FromState,
            'reference_band' => $this->referenceBand !== null,
            'clock' => $this->clock !== null,
            'draft' => $this->draft,
        ];
        foreach ($v2 as $path => $present) {
            if ($present) {
                throw InvalidScenario::notInFormatVersion($path, $this->formatVersion);
            }
        }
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
