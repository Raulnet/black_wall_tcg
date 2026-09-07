<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Delayed\DelayedQuantifier;
use App\Plugin\Riftbound\Game\Delayed\DelayedWindow;
use App\Plugin\Riftbound\Game\Effect\DelayedInstruction;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;

/**
 * **Ce qu'un nœud `delayed` du CardAst dit, et ce qu'il ne dit pas** (390) — le lecteur unique, et
 * le seul endroit qui NOMME ce que cette famille refuse.
 *
 * <a id="un-seul-namer"></a>
 * La forme de {@see CostModifierShape} : une classe statique qui rend un objet du `Game/` ou lève
 * un refus **préfixé**, de sorte que `riftbound:effects:coverage` groupe les chantiers de la 390
 * sous un seul mot et les distingue par leur détail.
 *
 * <a id="trois-sortes"></a>
 * ## La 390 en nomme TROIS, cette tranche en écrit UNE
 *
 * | Sorte | Règle | État |
 * |---|---|---|
 * | passive retardée | 390.4 | **écrite** — l'état d'entrée (359.2.c/d remplacée) et la remise (356.4) |
 * | déclencheur retardé | 390.2 | refusé `delayed:trigger:{event}` |
 * | Replacement retardé | 390.3 | refusé **par son nom**, `delayed:replacement`, voir `#le-instead` |
 *
 * <a id="le-instead"></a>
 * ## Un Replacement retardé se DISTINGUE depuis le schéma 2.158
 *
 * `Highlander` écrit « *The next time it dies this turn, recall it exhausted **instead*** » et
 * `Deadly Flourish` « *When it dies this turn, play a Gold gear token* » : la grammaire produisait
 * le **même** nœud `delayed` au byte près — `quantifier`, `eventId: permanent_killed`, `boundTo` —
 * et n'enregistrait nulle part le « *instead* » qui fait de l'un un Replacement (370, 390.3). Un
 * lecteur qui aurait fait partir Highlander **après** la mort aurait rappelé une unité déjà au
 * Trash : un texte faux exécuté sans erreur.
 *
 * `DelayedEffectNode.replacesEvent` (schéma 2.158, task-90) le dit, et ce lecteur le refuse **avant
 * tout le reste** : la 390.3 demande un point d'interception AVANT l'événement (370.1.c), que rien
 * ici ne fournit. **Trois nœuds sur 19** sont dans ce cas, mesurés — `Highlander` (ogs-020-024),
 * `Tactical Retreat` (unl-175-219) et `Unlicensed Armory` (ogn-023-298), le troisième trouvé par la
 * mesure et non par la lecture.
 *
 * <a id="pourquoi-card-played"></a>
 * ## Pourquoi seul `card_played` entre
 *
 * Parce qu'une passive retardée s'applique à ce qu'on **joue** — la 390.4 la fait « *recognized in
 * the effect that initiates it* », et ses deux lecteurs (l'entrée d'un objet, le prix d'une carte)
 * se posent tous deux au moment où une carte est jouée. Un autre événement décrit un fait qui
 * **arrive**, donc une capacité qui **part** : c'est la 390.2, et elle demande un Chain Item dont la
 * source n'est nulle part.
 */
final class DelayedAbilityShape
{
    private const PREFIX = 'delayed';

    /** L'événement d'une passive retardée — voir `#pourquoi-card-played`. */
    private const PASSIVE_EVENT = 'card_played';

    /** Les champs d'un filtre que ce lecteur sait honorer ; tout autre non vide refuse par son nom. */
    private const READ_FILTERS = ['cardTypeIds', 'controller'];

    /**
     * **Le nœud `delayed`, lu ou refusé par son nom.**
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    public static function read(array $node): DelayedInstruction
    {
        // 390.3 / 370 — un Replacement retardé arrive À LA PLACE de l'événement, donc il demande un
        // point d'interception avant lui (370.1.c). Refusé AVANT la fenêtre et le quantificateur :
        // ce n'est pas une charge utile qu'on ne sait pas lire, c'est une autre règle
        // (`#le-instead`).
        if (($node['replacesEvent'] ?? null) === true) {
            throw self::refuse('replacement');
        }

        $window = self::window($node['scope'] ?? null);
        $quantifier = self::quantifier($node['quantifier'] ?? null);
        $event = $node['eventId'] ?? null;

        // 390.2 — ce qui n'est pas « *quand je joue une carte* » décrit un fait qui ARRIVE, donc une
        // capacité qui part et un Chain Item dont la source a quitté le plateau (`#trois-sortes`).
        if ($event !== self::PASSIVE_EVENT) {
            throw self::refuse('trigger:'.(is_string($event) ? $event : 'none'));
        }

        // 359.3.e.14 — « *when **it** dies* » lie l'entrée à un objet désigné. Une passive retardée
        // décrit une population (355.9.b) et n'en lie aucun ; le lire ici ferait porter la remise ou
        // l'état d'entrée sur une carte qui n'est pas celle qu'on joue.
        if (($node['boundTo'] ?? null) !== null) {
            throw self::refuse('bound');
        }

        $applies = self::applies($node['filter'] ?? null);
        $applied = $node['appliedEffect'] ?? null;
        $kind = is_array($applied) ? ($applied['kind'] ?? null) : null;

        if ($kind === 'action') {
            return new DelayedInstruction(
                $window,
                $quantifier,
                $applies,
                entersReady: self::entersReady($applied),
            );
        }

        if ($kind === 'cost_modifier') {
            return new DelayedInstruction(
                $window,
                $quantifier,
                $applies,
                costModifier: CostModifierShape::delayedModifierOf($applied),
            );
        }

        throw self::refuse('applied:'.(is_string($kind) ? $kind : 'shape'));
    }

    /**
     * 390 / 317.2.c — la fenêtre, ou son nom en refus.
     *
     * **`scope: null` est une fenêtre NON DITE et non une fenêtre par défaut** : deux nœuds du
     * corpus l'écrivent (`Fizz, Trickster`, `Astral Heron`), et leur donner le tour ferait durer une
     * remise que la carte ne borne nulle part.
     *
     * @throws EffectNotCompilable
     */
    private static function window(mixed $scope): DelayedWindow
    {
        if (!is_string($scope)) {
            throw self::refuse('scope:none');
        }

        return DelayedWindow::tryFrom($scope) ?? throw self::refuse('scope:'.$scope);
    }

    /** @throws EffectNotCompilable */
    private static function quantifier(mixed $quantifier): DelayedQuantifier
    {
        if (!is_string($quantifier)) {
            throw self::refuse('quantifier:none');
        }

        return DelayedQuantifier::tryFrom($quantifier) ?? throw self::refuse('quantifier:'.$quantifier);
    }

    /**
     * **355.9.b — ce que la carte jouée doit être**, lu comme le filtre d'un modificateur de coût
     * (`CostModifierShape::appliesTo()`) et pour la même raison : c'est la même phrase du même
     * corpus, et deux lectures divergeraient au premier champ ajouté.
     *
     * @throws EffectNotCompilable
     */
    private static function applies(mixed $filter): TargetRequirement
    {
        if (!is_array($filter)) {
            throw self::refuse('filter:none');
        }

        foreach ($filter as $field => $value) {
            if (!in_array($field, self::READ_FILTERS, true) && ($value ?? []) !== [] && $value !== null) {
                throw self::refuse('filter:'.(is_string($field) ? $field : 'shape'));
            }
        }

        $types = array_values(array_map(
            strval(...),
            is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : [],
        ));

        if ($types === []) {
            throw self::refuse('filter:no_type');
        }

        $controller = $filter['controller'] ?? null;

        if ($controller !== null && TargetController::tryFrom(is_string($controller) ? $controller : '') === null) {
            throw self::refuse('filter:controller:'.(is_string($controller) ? $controller : 'shape'));
        }

        return new TargetRequirement($types, is_string($controller) ? TargetController::from($controller) : null);
    }

    /**
     * **359.2.c/d remplacée — « *enters ready* »**, et rien d'autre.
     *
     * L'instruction doit viser l'objet de l'événement (`reference.role: event_param`) : c'est la
     * carte qu'on vient de jouer, la seule que cette fenêtre puisse atteindre. Une instruction qui
     * viserait autre chose ferait de la 390.4 un déclencheur, ce que `#pourquoi-card-played` refuse.
     *
     * @param array<string, mixed> $applied
     *
     * @throws EffectNotCompilable
     */
    private static function entersReady(array $applied): bool
    {
        $effectId = $applied['effectId'] ?? null;

        // `ready` (415) est le seul effet dont la 359.2.c fasse un état d'ENTRÉE ; un `exhaust`
        // écrirait le défaut de la règle et n'a aucun occupant au corpus.
        if ($effectId !== 'ready') {
            throw self::refuse('applied:action:'.(is_string($effectId) ? $effectId : 'none'));
        }

        $target = $applied['target'] ?? null;
        $role = is_array($target) && is_array($target['reference'] ?? null)
            ? ($target['reference']['role'] ?? null)
            : null;

        if ($role !== 'event_param') {
            throw self::refuse('applied:ready:'.(is_string($role) ? $role : 'none'));
        }

        return true;
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, self::PREFIX.':'.$detail);
    }
}
