<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Play;

use App\Plugin\Riftbound\Exception\InvalidPlay;

/**
 * **Un Play, et seulement un Play qui tient** (task E2/1.9, `docs/tasks/phase-3/E2-chaine-offline/1.9-play-l-objet-
 * valeur.md`) — le miroir typé de `Resources/Schema/Play.schema.json` (task 1.8), propriété pour propriété : son
 * identifiant et sa version, sa portée et son deck, son statut, son horizon, ses étapes, sa ligne normale, le triplet
 * de réponses, ses liens, ce qui le fait abandonner, son contexte de découverte et l'historique de ses révisions. La
 * jumelle de `Scenario` (E1 1.11) pour les Plays ; il NOMME un plan, l'évaluer est E3.
 *
 * <a id="invariants"></a>
 * ## Ce que le schéma ne sait pas dire, l'objet le refuse
 *
 * Le `$comment` du schéma délègue ici les invariants qu'un JSON Schema ne tient pas : des `id` d'étape **uniques**,
 * aucun lien **vers soi**, un opérateur et une valeur **compatibles avec le type** de la variable ({@see
 * Precondition}), des tours clés qui **tiennent dans l'horizon**, des révisions **numérotées de un en un**. Les
 * autres (un horizon ≥ 1, une étape au moins, les deux conditions `scope`/`deck` et `status`/`discardReason`, un
 * filtre de cartes non vide) sont ceux du schéma, tenus aussi par l'objet parce qu'aucun validateur JSON Schema ne
 * tourne (`NoopJsonSchemaValidator`). Chacun est un {@see InvalidPlay} nommé, avec le chemin du champ fautif.
 *
 * <a id="horizon"></a>
 * **Les tours clés se comptent depuis le début de la partie (302), l'horizon est une DURÉE** : un Play qui commence
 * au tour 3 a des tours clés au-delà de son horizon sans se contredire. Ce qui se refuse est une ligne normale qui
 * COUVRE plus de tours que l'horizon ({@see NormalLine::span()}), du premier tour clé au dernier.
 *
 * <a id="aucune-lecture"></a>
 * ## Aucune lecture de fichier
 *
 * Les constructeurs prennent des valeurs typées ; lire un fichier, refuser une `formatVersion` inconnue, une clef
 * inconnue ou un nom absent d'un enum est le lecteur (task 2.4). Qu'un lien nomme un Play qui existe est le magasin
 * (task 3.2, `PlayLink#cible-inconnue`). L'objet est de la version {@see self::FORMAT_VERSION} par construction ; un
 * fichier de version 1 se lit en l'objet même qu'avant la v2 (ADR 0171) : la version ne change que le vocabulaire
 * des variables admis, que le lecteur tient ({@see PreconditionVariable::forFormat()}).
 */
final readonly class Play
{
    /** Le `formatVersion` de `Play.schema.json` que cet objet reflète : la dernière (ADR 0171). */
    public const FORMAT_VERSION = 2;

    /** Les `formatVersion` que le lecteur lit, la plus ancienne d'abord. */
    public const FORMAT_VERSIONS = [1, 2];

    /**
     * @param list<PlayStep>     $steps       une au moins, aux `id` uniques
     * @param list<PlayLink>     $links       vide : aucun lien
     * @param list<Precondition> $abandonWhen vide : rien ne le fait abandonner avant son horizon
     * @param list<PlayRevision> $revisions   une au moins, numérotées 1, 2, 3…
     */
    public function __construct(
        public string $id,
        public int $version,
        public PlayScope $scope,
        public ?string $deck,
        public PlayStatus $status,
        public int $horizon,
        public array $steps,
        public NormalLine $normalLine,
        public Responses $responses,
        public array $links,
        public array $abandonWhen,
        public ?DiscoveryContext $discovery,
        public array $revisions,
    ) {
        PlayGuard::slug($id, 'id');
        PlayGuard::atLeast($version, 1, 'version');
        if ($horizon < 1) {
            throw InvalidPlay::nullHorizon($horizon);
        }
        if ($normalLine->span() > $horizon) {
            throw InvalidPlay::keyTurnsBeyondHorizon($normalLine->keyTurns, $horizon);
        }
        self::checkScope($scope, $deck);
        self::checkSteps($steps);
        self::checkLinks($id, $links);
        PlayGuard::list($abandonWhen, 'abandonWhen');
        self::checkDiscardReason($status, $discovery);
        self::checkRevisions($revisions);
    }

    /** @return list<string> les `id` des étapes, dans l'ordre du Play */
    public function stepIds(): array
    {
        return array_map(static fn (PlayStep $step): string => $step->id, $this->steps);
    }

    private static function checkScope(PlayScope $scope, ?string $deck): void
    {
        if ($deck !== null) {
            PlayGuard::text($deck, 'deck');
        }
        if ($scope === PlayScope::Dedicated && $deck === null) {
            throw InvalidPlay::dedicatedWithoutDeck();
        }
        if ($scope === PlayScope::Common && $deck !== null) {
            throw InvalidPlay::commonWithDeck($deck);
        }
    }

    /**
     * @param list<PlayStep> $steps
     */
    private static function checkSteps(array $steps): void
    {
        PlayGuard::list($steps, 'steps');
        if ($steps === []) {
            throw InvalidPlay::noStep();
        }
        $ids = [];
        foreach ($steps as $index => $step) {
            if (in_array($step->id, $ids, true)) {
                throw InvalidPlay::duplicateStep($index, $step->id);
            }
            $ids[] = $step->id;
        }
    }

    /**
     * @param list<PlayLink> $links
     */
    private static function checkLinks(string $id, array $links): void
    {
        PlayGuard::list($links, 'links');
        foreach ($links as $index => $link) {
            if ($link->to === $id) {
                throw InvalidPlay::selfLink($index, $id);
            }
        }
    }

    private static function checkDiscardReason(PlayStatus $status, ?DiscoveryContext $discovery): void
    {
        $reason = $discovery?->discardReason;
        if ($status === PlayStatus::Discarded && $reason === null) {
            throw InvalidPlay::discardedWithoutReason();
        }
        if ($status !== PlayStatus::Discarded && $reason !== null) {
            throw InvalidPlay::reasonOutsideDiscarded($status);
        }
    }

    /**
     * @param list<PlayRevision> $revisions
     */
    private static function checkRevisions(array $revisions): void
    {
        PlayGuard::list($revisions, 'revisions');
        if ($revisions === []) {
            throw InvalidPlay::noRevision();
        }
        foreach ($revisions as $index => $revision) {
            if ($revision->number !== $index + 1) {
                throw InvalidPlay::revisionOrder($index, $revision->number);
            }
        }
    }
}
