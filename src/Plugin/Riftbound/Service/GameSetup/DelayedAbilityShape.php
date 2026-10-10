<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Delayed\DelayedQuantifier;
use App\Plugin\Riftbound\Game\Delayed\DelayedWindow;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\DelayedInstruction;
use App\Plugin\Riftbound\Game\Layers\GrantedPermission;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Replacement\ReplacementObject;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;

/**
 * **Ce qu'un nœud `delayed` du CardAst dit, et ce qu'il ne dit pas** (391) — le lecteur unique, et
 * le seul endroit qui NOMME ce que cette famille refuse.
 *
 * <a id="un-seul-namer"></a>
 * La forme de {@see CostModifierShape} : une classe statique qui rend un objet du `Game/` ou lève
 * un refus **préfixé**, de sorte que `riftbound:effects:coverage` groupe les chantiers de la 391
 * sous un seul mot et les distingue par leur détail.
 *
 * <a id="trois-sortes"></a>
 * ## La 391 en nomme TROIS, cette tranche en écrit UNE
 *
 * | Sorte | Règle | État |
 * |---|---|---|
 * | passive retardée | 391.4 | **écrite** — l'état d'entrée (359.2.c/d remplacée) et la remise (356.4) |
 * | déclencheur retardé | 391.2 | **écrit** (task-90) — un Chain Item dont la source a quitté le plateau (393) |
 * | Replacement retardé | 391.3 | refusé **par son nom**, `delayed:replacement`, voir `#le-instead` |
 *
 * <a id="le-instead"></a>
 * ## Un Replacement retardé se DISTINGUE depuis le schéma 2.158
 *
 * `Highlander` écrit « *The next time it dies this turn, recall it exhausted **instead*** » et
 * `Deadly Flourish` « *When it dies this turn, play a Gold gear token* » : la grammaire produisait
 * le **même** nœud `delayed` au byte près — `quantifier`, `eventId: permanent_killed`, `boundTo` —
 * et n'enregistrait nulle part le « *instead* » qui fait de l'un un Replacement (370, 391.3). Un
 * lecteur qui aurait fait partir Highlander **après** la mort aurait rappelé une unité déjà au
 * Trash : un texte faux exécuté sans erreur.
 *
 * `DelayedEffectNode.replacesEvent` (schéma 2.158, task-90) le dit, et ce lecteur le refuse **avant
 * tout le reste** : la 391.3 demande un point d'interception AVANT l'événement (370.1.c), que rien
 * ici ne fournit. **Trois nœuds sur 19** sont dans ce cas, mesurés — `Highlander` (ogs-020-024),
 * `Tactical Retreat` (unl-175-219) et `Unlicensed Armory` (ogn-023-298), le troisième trouvé par la
 * mesure et non par la lecture.
 *
 * <a id="passive-ou-declencheur"></a>
 * ## Ce qui sépare une PASSIVE d'un DÉCLENCHEUR — la charge utile, et jamais l'événement
 *
 * La 391.4 fait d'une passive retardée quelque chose qui **s'applique** pendant une fenêtre, et ses
 * deux lecteurs ne l'exécutent pas : l'un répond à « comment cet objet entre-t-il ? » (359.2.c/d
 * remplacée), l'autre à « combien coûte cette carte ? » (356.4). La 391.2 décrit au contraire
 * quelque chose qui **se produit**, donc une capacité qui PART et un Chain Item qui résout.
 *
 * Le discriminant est donc « *cette charge utile se LIT-elle, ou doit-elle s'EXÉCUTER ?* » — un
 * « *enters ready* » visant l'objet de l'événement et un modificateur de coût se lisent ; tout le
 * reste s'exécute. Il n'est **pas** l'événement : `Sun Disc` (« *The next unit you play this turn
 * enters ready* ») et `Rally the Troops` (« *When a friendly unit is played this turn, buff it* »)
 * écoutent le **même** `card_played` et ne sont pas de la même sorte.
 *
 * <a id="une-forme"></a>
 * ## `delayed` et `delayed_ability` sont UNE forme — tranché par la règle
 *
 * La 391.2 nomme deux **écritures** de la même chose : « *describing a specific time of the turn* »
 * (`Targon's Peak`, « *ready 2 runes at the end of this turn* » — la grammaire niche une capacité
 * `triggered` entière et rend un nœud `delayed_ability`) et « *structuring a Triggered Ability with
 * a specific frame of time as a restriction* » (`Deadly Flourish`, « *When it dies this turn, …* » —
 * un nœud `delayed`). La règle ne les distingue pas, donc ce lecteur non plus : les deux entrent par
 * {@see self::read()} et rendent le même {@see DelayedInstruction}.
 *
 * **Ce qu'une écriture nichée n'a pas**, et qui se DÉRIVE plutôt que de s'inventer : ni `scope`, ni
 * `quantifier`, ni `boundTo`. La fenêtre vient de l'événement surveillé — une capacité qui attend
 * l'Ending Step de ce tour meurt avec lui (317.2.c) —, le quantificateur est `first` parce qu'un
 * moment nommé n'arrive qu'une fois dans sa fenêtre, et rien n'est lié : ces capacités surveillent
 * une **phase**, qui ne nomme aucun objet.
 */
final class DelayedAbilityShape
{
    private const PREFIX = 'delayed';

    /** L'événement d'une passive retardée — voir `#passive-ou-declencheur`. */
    private const PASSIVE_EVENT = 'card_played';

    /** 420 — les cartes qui se JOUENT (« *your next card* », `#sans-borne`). */
    private const PLAYED_CARD_TYPES = ['unit', 'gear', 'spell'];

    /** 179 — la condition nommée « est un token », la seule négation lue (`#sans-les-tokens`). */
    private const IS_TOKEN = 'is_token';

    /**
     * 391.2 / 317.2.c — la fenêtre qu'une écriture NICHÉE dérive de l'événement qu'elle surveille
     * (`#une-forme`). Un événement absent de cette table est refusé par son nom : inventer une
     * fenêtre ferait durer une capacité aussi longtemps que la partie.
     */
    private const NESTED_WINDOWS = [
        'ending_step_started' => DelayedWindow::ThisTurn,
        // 391.2 — « *at the start of your **next** Main Phase* » (`Iascylla`) : la seule fenêtre du
        // corpus qui traverse un tour, donc la seule que la 317.2.c ne referme pas.
        'main_phase_started' => DelayedWindow::UntilNextMainPhase,
    ];

    /** Les champs d'un filtre que ce lecteur sait honorer ; tout autre non vide refuse par son nom. */
    private const READ_FILTERS = ['cardTypeIds', 'controller'];

    /** 713 — l'attribut d'un `modifier` que cette famille sait LIRE au lieu de l'exécuter. */
    private const BONUS_DAMAGE = 'bonus_damage';

    /** 429.1.a — le seul événement dont ce moteur possède le point d'interception (370.1.c). */
    private const REPLACED_EVENT = 'permanent_killed';

    /**
     * **Le nœud `delayed` ou `delayed_ability`, lu ou refusé par son nom** (`#une-forme`).
     *
     * @param array<string, mixed>                        $node
     * @param (\Closure(mixed): CompiledEffect)|null       $compileApplied 391.2 — de quoi compiler
     *        l'effet que le Chain Item résoudra. Absent, un déclencheur retardé est refusé par son
     *        nom : cette classe ne compile rien elle-même, elle NOMME
     *
     * @throws EffectNotCompilable
     */
    public static function read(array $node, ?\Closure $compileApplied = null): DelayedInstruction
    {
        if (($node['kind'] ?? null) === 'delayed_ability') {
            return self::nested($node, $compileApplied);
        }

        $window = self::unboundedCostWindow($node) ?? self::window($node['scope'] ?? null);
        $quantifier = self::quantifier($node['quantifier'] ?? null);
        $event = $node['eventId'] ?? null;
        $applied = $node['appliedEffect'] ?? null;
        $kind = is_array($applied) ? ($applied['kind'] ?? null) : null;

        // 391.3 / 370 — un Replacement retardé arrive À LA PLACE de l'événement, donc il demande un
        // point d'interception AVANT lui (370.1.c) — celui de la task-120 (`#le-instead`). Lu ici
        // et non plus refusé en bloc : ce n'est pas une charge utile de plus, c'est une autre
        // **règle**, et c'est pourquoi elle sort de l'aiguillage passive/déclencheur.
        if (($node['replacesEvent'] ?? null) === true) {
            return self::replacement($node, $window, $quantifier, $event, $applied);
        }

        // <a id="laiguillage"></a>
        // 391.4 contre 391.2 — la charge utile décide, jamais l'événement (`#passive-ou-declencheur`).
        // Ce qui se LIT est une passive ; tout ce qui doit s'EXÉCUTER part sur la Chain.
        if ($event === self::PASSIVE_EVENT && self::isPassivePayload($applied, $kind)) {
            // `DelayedInstruction` `#n-fois` — une passive retardée ne compte pas ses lectures. Zéro occupant.
            if (($node['times'] ?? null) !== null) {
                throw self::refuse('times:passive');
            }

            // 359.3.e.14 — « *when **it** dies* » lie l'entrée à un objet désigné. Une passive
            // retardée décrit une population (355.9.b) et n'en lie aucun ; le lire ici ferait porter
            // la remise ou l'état d'entrée sur une carte qui n'est pas celle qu'on joue.
            if (($node['boundTo'] ?? null) !== null) {
                throw self::refuse('bound');
            }

            // 185.2.a / 179 — « *your **non-token** units* » (`Vaults of Helia`, task-140) : la
            // seule négation qu'une fenêtre de COÛT sache lire, portée à côté de la population
            // ({@see DelayedInstruction} `#sans-les-tokens`). Ailleurs le champ reste refusé par
            // `applies()`, sous son nom.
            $filter = $node['filter'] ?? null;
            $excludesTokens = $kind === 'cost_modifier' && is_array($filter)
                && ($filter['lacksNamedConditions'] ?? null) === [self::IS_TOKEN];

            if ($excludesTokens) {
                $filter['lacksNamedConditions'] = [];
            }

            // 420 (task-195) — « *your next CARD* » (`Astral Heron`) : aucun type écrit, et ce qui se
            // JOUE est une unité, un gear ou un sort. Lu pour une remise de coût seulement, la seule
            // charge utile qu'une carte quelconque puisse recevoir (`#sans-borne`).
            if ($kind === 'cost_modifier' && is_array($filter) && ($filter['cardTypeIds'] ?? []) === []) {
                $filter['cardTypeIds'] = self::PLAYED_CARD_TYPES;
            }

            $applies = self::applies($filter);

            if ($kind === 'action') {
                return new DelayedInstruction($window, $quantifier, $applies, entersReady: self::entersReady($applied));
            }

            // 713 — la TROISIÈME charge utile qui se lit : un Bonus Damage accordé à la carte que
            // la fenêtre nomme ({@see DelayedInstruction} `#le-bonus-dune-fenetre`).
            // 820.1.c / 206 (task-166) — « *[Repeat] equal to its cost* » ({@see DelayedInstruction}
            // `#un-repeat-a-son-cout`).
            if ($kind === 'modifier' && self::grantsRepeat($applied)) {
                return new DelayedInstruction($window, $quantifier, $applies, grantsRepeatAtItsCost: true);
            }

            // 805 (task-215) — `DelayedInstruction` `#un-accelerate-a-la-prochaine`, sur une UNITÉ seulement (805.1.a).
            if ($kind === 'modifier' && self::grantsAccelerate($applied)) {
                if (($filter['cardTypeIds'] ?? null) !== ['unit']) {
                    throw self::refuse('grant_keyword:accelerate:not_a_unit');
                }

                return new DelayedInstruction($window, $quantifier, $applies, grantsAccelerate: true);
            }

            // 355.2.b / 391.4 (task-218) — `DelayedInstruction` `#une-permission-a-la-prochaine`, sur une UNITÉ
            // seulement (355.2 : seule une unité choisit une Location).
            $permission = $kind === 'modifier' ? self::grantedPlayPermission($applied) : null;

            if ($permission !== null) {
                if (($filter['cardTypeIds'] ?? null) !== ['unit']) {
                    throw self::refuse('grant_permission:not_a_unit');
                }

                return new DelayedInstruction(
                    $window,
                    $quantifier,
                    $applies,
                    grantsPermission: $permission,
                    evenFromFacedown: ($applied['evenFromFacedown'] ?? false) === true,
                );
            }

            if ($kind === 'modifier') {
                return new DelayedInstruction(
                    $window,
                    $quantifier,
                    $applies,
                    bonusDamage: self::bonusDamage($applied),
                );
            }

            return new DelayedInstruction(
                $window,
                $quantifier,
                $applies,
                costModifier: CostModifierShape::delayedModifierOf($applied),
                excludesTokens: $excludesTokens,
            );
        }

        return self::trigger($node, $window, $quantifier, $event, $applied, $compileApplied);
    }

    /**
     * **391.4 — cette charge utile se LIT-elle sans rien exécuter ?** (`#passive-ou-declencheur`)
     *
     * Les deux seules formes qu'un lecteur de passive sache traduire : l'état d'entrée que la
     * 359.2.c/d remplacée écrit, et la remise de la 356.4. Le premier est reconnu sur son
     * `effectId` **et** sur la cible qu'il vise — un « *buff it* » est aussi une `action`, et le
     * ranger ici en ferait une passive qui n'applique rien.
     */
    private static function isPassivePayload(mixed $applied, mixed $kind): bool
    {
        if ($kind === 'cost_modifier') {
            return true;
        }

        // 713 — « *The next spell you play this turn deals 1 Bonus Damage* » (`Ravenborn Tome`) :
        // un `modifier` d'attribut qui se LIT au moment d'un Deal et n'exécute rien
        // ({@see \App\Plugin\Riftbound\Game\Damage\BonusDamage} `#trois-sources-une-somme`).
        // L'attribut décide, et lui seul : un `modifier` de Might (`Rally the Troops`) s'EXÉCUTE
        // et reste un déclencheur retardé.
        if ($kind === 'modifier' && is_array($applied)) {
            return ($applied['attribute'] ?? null) === self::BONUS_DAMAGE || self::grantsRepeat($applied)
                || self::grantsAccelerate($applied) || self::grantedPlayPermission($applied) !== null;
        }

        if ($kind !== 'action' || !is_array($applied)) {
            return false;
        }

        return ($applied['effectId'] ?? null) === 'ready';
    }

    /**
     * <a id="le-replacement-retarde"></a>
     * **391.3 / 370 — le Replacement RETARDÉ**, la troisième sorte de la 391.
     *
     * ```
     * 391.3.     Delayed Replacements are Replacement Effects that can be recognized by specifying
     *            the effect they are replacing at a specific time, or "the [Nth] time" …
     * 370.1.c.   Replacement Effects are applied before any qualifying event has actually occurred.
     * 359.3.e.14 … linked instructions …
     * ```
     *
     * **Il NOMME son objet et n'en décrit aucun** : « *Choose a friendly unit. The next time it
     * dies this turn, …* » désigne à l'étape 2 (355.5) et la liaison voyage jusqu'ici, donc
     * `boundTo` est OBLIGATOIRE — une population ferait remplacer la mort de n'importe quelle unité
     * amie, c'est-à-dire PLUS que la carte.
     *
     * **Un seul événement est intercepté**, `permanent_killed` : chaque événement a son propre site
     * d'interception ({@see DeathReplacementShape} `#lévénement-decide`), et la 429.1.a est le seul
     * que ce moteur possède. Tout autre garde son refus **sous le nom de l'événement**.
     *
     * <a id="loptionnel-descend"></a>
     * **371.2 — `Unlicensed Armory`, un Replacement retardé OPTIONNEL** (task-160) : « *you may pay
     * [Fury] to recall it exhausted instead* » porte son coût (`DelayedInstruction::$replacementCost`),
     * et son contrôleur décide au point d'interception ({@see DeathReplacementShape}
     * `#la-pile-ne-suffit-pas`). L'ancre garde son nom d'avant, où la carte descendait d'une couche.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private static function replacement(
        array $node,
        DelayedWindow $window,
        DelayedQuantifier $quantifier,
        mixed $event,
        mixed $applied,
    ): DelayedInstruction {
        if ($event !== self::REPLACED_EVENT) {
            throw self::refuse('replacement:'.(is_string($event) ? $event : 'none'));
        }

        $boundTo = $node['boundTo'] ?? null;
        $binding = is_array($boundTo) && ($boundTo['role'] ?? null) === 'target_binding'
            ? ($boundTo['targetBindingId'] ?? null)
            : null;

        if (!is_string($binding)) {
            throw self::refuse('replacement:unbound');
        }

        if (($node['filter'] ?? null) !== null) {
            // 359.3.e.14 — un objet NOMMÉ et une population DÉCRITE sont deux sujets, et la 391.3
            // n'en a qu'un. **Zéro occupant.**
            throw self::refuse('replacement:filter');
        }

        try {
            // 371.2 (task-160) — `Unlicensed Armory` : « *you may pay [Fury] to … instead* » est une
            // question posée au point d'interception (`#loptionnel-descend`).
            [$body, $cost] = ReplacementBodyShape::readOptional($applied, [], $binding);
        } catch (UnreadableReplacementBody $refusal) {
            throw self::refuse('replacement:'.$refusal->detail);
        }

        if ($cost?->exhaustsSource === true) {
            // 393 — une capacité retardée n'a aucune source à épuiser. **Zéro occupant.**
            throw self::refuse('replacement:optional:exhaust:self');
        }

        foreach ($body as $instruction) {
            if ($instruction->on === ReplacementObject::Source) {
                // 393 — « *regardless of whether the source … is still on the board* » : une
                // capacité retardée n'a AUCUNE source à viser, donc « *kill this instead* » n'a pas
                // de référent. **Zéro occupant.**
                throw self::refuse('replacement:'.$instruction->verb->value.':target:self');
            }
        }

        return new DelayedInstruction(
            $window,
            $quantifier,
            null,
            bound: true,
            replacement: $body,
            replacementCost: $cost,
        );
    }

    /**
     * <a id="le-declencheur"></a>
     * **391.2 / 393 — le déclencheur retardé**, dont la source n'est nulle part.
     *
     * ```
     * 393. Delayed Abilities are not associated with Units or Gear; they are created by other
     *      Abilities or Spells. As such they are executed when their condition and/or specified
     *      time occurs regardless of whether the source of the Delayed Ability is still on the
     *      board or not.
     * ```
     *
     * **Le sujet a TROIS réponses et non deux** : un objet NOMMÉ (`boundTo`, 359.3.e.14), une
     * population DÉCRITE (`filter`, 355.9.b), ou **aucun objet du tout** — l'événement est une
     * phase, et `Targon's Peak` en est le cas. Une quatrième — les deux à la fois — serait une
     * contradiction de la carte, et {@see DelayedInstruction} lève dessus.
     *
     * @param array<string, mixed>                  $node
     * @param (\Closure(mixed): CompiledEffect)|null $compileApplied
     *
     * @throws EffectNotCompilable
     */
    private static function trigger(
        array $node,
        DelayedWindow $window,
        DelayedQuantifier $quantifier,
        mixed $event,
        mixed $applied,
        ?\Closure $compileApplied,
    ): DelayedInstruction {
        // 383 — un fait qu'aucun émetteur ne crie laisse la carte refusée SOUS SON NOM, la stance de
        // `UnemittedEvent` : la capacité ne partirait jamais, et l'inscrire serait une attente muette.
        $emitted = is_string($event) ? GameEvent::tryFrom($event) : null;

        if ($emitted === null) {
            throw self::refuse('trigger:'.(is_string($event) ? $event : 'none'));
        }

        $bound = ($node['boundTo'] ?? null) !== null;
        $filter = $node['filter'] ?? null;
        $applies = $bound || ($filter ?? []) === [] || $filter === null ? null : self::applies($filter);

        if ($compileApplied === null) {
            throw self::refuse('trigger:'.$emitted->value.':uncompiled');
        }

        return new DelayedInstruction(
            $window,
            $quantifier,
            $applies,
            event: $emitted,
            triggered: $compileApplied($applied),
            bound: $bound,
            // 391.5 / 383.4.d.2.b (task-185) — `DelayedInstruction` `#par-un-adversaire`.
            byAnOpponent: ($node['byOpponent'] ?? null) === true,
            // 391.2 (task-211) — `DelayedInstruction` `#n-fois` : « *the next three times* » (`Fanfare`).
            times: self::times($node, $quantifier),
        );
    }

    /**
     * `DelayedInstruction` `#n-fois` — le nombre de départs d'un « *the next N times* », `null` sans compte. Un
     * compte sur un autre quantificateur que `first` n'a aucun occupant et garde un refus par son nom.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private static function times(array $node, DelayedQuantifier $quantifier): ?int
    {
        $times = $node['times'] ?? null;

        if ($times === null) {
            return null;
        }

        if (!is_int($times) || $times < 2 || $quantifier !== DelayedQuantifier::First) {
            throw self::refuse('times:'.$quantifier->value);
        }

        return $times;
    }

    /**
     * **391.2 — l'écriture NICHÉE**, une capacité `triggered` entière dans l'effet (`#une-forme`).
     *
     * @param array<string, mixed>                  $node
     * @param (\Closure(mixed): CompiledEffect)|null $compileApplied
     *
     * @throws EffectNotCompilable
     */
    private static function nested(array $node, ?\Closure $compileApplied): DelayedInstruction
    {
        $ability = $node['ability'] ?? null;

        if (!is_array($ability) || ($ability['kind'] ?? null) !== 'triggered') {
            throw self::refuse('nested:shape');
        }

        // 383.3 — une condition de tête se relit sur un plateau où la source n'est plus (393) :
        // rien ici ne sait de quoi elle parlerait. Refusée par son nom plutôt que ignorée.
        if (($ability['condition'] ?? null) !== null) {
            throw self::refuse('nested:condition');
        }

        $trigger = is_array($ability['trigger'] ?? null) ? $ability['trigger'] : [];
        $events = is_array($trigger['events'] ?? null) ? $trigger['events'] : [];

        if (count($events) !== 1 || !is_string($events[0])) {
            throw self::refuse('nested:events:'.count($events));
        }

        // 383.4.a — le sujet d'une capacité retardée ne peut nommer aucun objet du plateau : sa
        // source n'y est plus (393). Toute restriction, tout filtre et tout lieu sont donc refusés
        // par leur nom plutôt que lus contre une source absente.
        $subject = is_array($trigger['subject'] ?? null) ? $trigger['subject'] : [];

        if (($subject['object'] ?? null) !== 'any'
            || ($subject['filter'] ?? null) !== null
            || ($subject['location'] ?? null) !== 'any'
            || ($subject['restrictions'] ?? []) !== []
            || ($trigger['filters'] ?? []) !== []
            || ($trigger['logic'] ?? null) !== null
        ) {
            throw self::refuse('nested:subject');
        }

        $window = self::NESTED_WINDOWS[$events[0]] ?? throw self::refuse('nested:window:'.$events[0]);
        // La table des fenêtres ne contient que des événements que `GameEvent` porte, et un test
        // le tient : la lecture ne peut donc pas échouer ici.
        $emitted = GameEvent::from($events[0]);

        if ($compileApplied === null) {
            throw self::refuse('nested:trigger:'.$emitted->value.':uncompiled');
        }

        return new DelayedInstruction(
            $window,
            // 391.2 — un moment NOMMÉ n'arrive qu'une fois dans sa fenêtre, donc l'entrée sert une
            // fois. `each` demanderait une fenêtre qui contienne plusieurs fois le même moment.
            DelayedQuantifier::First,
            null,
            event: $emitted,
            triggered: $compileApplied($ability['effect'] ?? null),
        );
    }

    /**
     * 391 / 317.2.c — la fenêtre, ou son nom en refus.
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

    /**
     * <a id="sans-borne"></a>
     * **391.4 — une remise retardée qui n'a d'autre borne que son usage** (task-195, `Astral Heron` : « *your
     * next card costs [2][A][A] less* »), ou `null`. La forme exacte : aucune fenêtre écrite, la PREMIÈRE
     * carte jouée (`first` sur `card_played`), une charge utile de coût, aucun remplacement. Toute autre
     * fenêtre non dite garde son refus (`delayed:scope:none`) — lui donner le tour la ferait durer moins que
     * la carte, la laisser ouverte ailleurs la ferait durer plus.
     *
     * @param array<string, mixed> $node
     */
    private static function unboundedCostWindow(array $node): ?DelayedWindow
    {
        $applied = $node['appliedEffect'] ?? null;

        return ($node['scope'] ?? null) === null
            && ($node['quantifier'] ?? null) === DelayedQuantifier::First->value
            && ($node['eventId'] ?? null) === self::PASSIVE_EVENT
            && ($node['replacesEvent'] ?? null) !== true
            && is_array($applied) && ($applied['kind'] ?? null) === 'cost_modifier'
                ? DelayedWindow::UntilConsumed
                : null;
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
     * viserait autre chose ferait de la 391.4 un déclencheur, ce que `#pourquoi-card-played` refuse.
     *
     * @param array<string, mixed> $applied
     *
     * @throws EffectNotCompilable
     */
    private static function entersReady(array $applied): bool
    {
        $effectId = $applied['effectId'] ?? null;

        // `ready` (416) est le seul effet dont la 359.2.c fasse un état d'ENTRÉE ; un `exhaust`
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

    /**
     * <a id="le-bonus-dune-fenetre"></a>
     * **713 — « *deals 1 Bonus Damage* »**, et rien d'autre.
     *
     * Comme `entersReady()`, l'instruction doit viser l'objet de l'événement (`reference.role:
     * event_param`) : c'est la carte qu'on vient de jouer, la seule que cette fenêtre puisse
     * atteindre. Chaque champ du `modifier` est lu ET refusé quand il dit autre chose — un montant
     * DÉRIVÉ se lirait à l'exécution (359.3.f.4) là où cette valeur est accordée au PLAY, un
     * mot-clef accordé n'est pas un nombre, et une durée autre que celle du nœud ferait durer le
     * Bonus au-delà de la fenêtre que `scope` porte déjà.
     *
     * @param array<string, mixed> $applied
     *
     * @throws EffectNotCompilable
     */
    private static function bonusDamage(array $applied): int
    {
        foreach (['layer' => 'arithmetic', 'operation' => 'increase'] as $field => $expected) {
            $value = $applied[$field] ?? null;

            if ($value !== $expected) {
                throw self::refuse(
                    'applied:bonus_damage:'.$field.':'.(is_string($value) ? $value : 'none'),
                );
            }
        }

        if (($applied['grantedKeywordId'] ?? null) !== null) {
            throw self::refuse('applied:bonus_damage:granted_keyword');
        }

        // 391 — la fenêtre du nœud dit déjà combien de temps l'accord vaut (`scope`), donc une
        // durée sur le modificateur en poserait une seconde à tenir d'accord avec elle.
        $duration = $applied['duration'] ?? null;
        $durationKind = is_array($duration) ? ($duration['kind'] ?? null) : null;

        if ($durationKind !== 'permanent' || ($duration['condition'] ?? null) !== null) {
            throw self::refuse(
                'applied:bonus_damage:duration:'.(is_string($durationKind) ? $durationKind : 'none'),
            );
        }

        $target = $applied['target'] ?? null;
        $role = is_array($target) && is_array($target['reference'] ?? null)
            ? ($target['reference']['role'] ?? null)
            : null;

        if ($role !== 'event_param') {
            throw self::refuse('applied:bonus_damage:target:'.(is_string($role) ? $role : 'none'));
        }

        $amount = $applied['amount'] ?? null;
        $amountKind = is_array($amount) ? ($amount['kind'] ?? null) : null;

        if ($amountKind !== 'constant' || !is_int($amount['amount'] ?? null) || $amount['amount'] < 1) {
            // 714.1 — « *can only be a positive value* », et une constante : un montant dérivé se
            // lirait à l'exécution alors que celui-ci est accordé au PLAY.
            throw self::refuse(
                'applied:bonus_damage:amount:'.(is_string($amountKind) ? $amountKind : 'none'),
            );
        }

        return $amount['amount'];
    }

    /**
     * 805 / 391.4 (task-215) — « *the next unit you play this turn HAS [Accelerate]* » (`Firelights' Hideout`) :
     * `[Accelerate]` accordé à la carte jouée, durée permanente — une charge utile qui se LIT à l'offre
     * ({@see DelayedInstruction} `#un-accelerate-a-la-prochaine`).
     *
     * @param array<string, mixed> $applied
     */
    private static function grantsAccelerate(array $applied): bool
    {
        $duration = is_array($applied['duration'] ?? null) ? $applied['duration'] : [];

        return ($applied['operation'] ?? null) === 'grant_keyword'
            && ($applied['grantedKeywordId'] ?? null) === 'accelerate'
            && ($applied['target']['reference']['role'] ?? null) === 'event_param'
            && ($duration['kind'] ?? null) === 'permanent' && ($duration['condition'] ?? null) === null;
    }

    /**
     * 355.2.b / 391.4 (task-218) — « *the next unit you play this turn (even from face down) can be played to any
     * battlefield* » (`Last Caress`) : un droit de Location accordé à la carte jouée, durée permanente — une charge
     * utile qui se LIT à l'offre ({@see DelayedInstruction} `#une-permission-a-la-prochaine`). Seuls les droits de
     * JEU (`GrantedPermission::playPermissions()`) se lisent ainsi ; tout autre reste un déclencheur, refusé par son nom.
     *
     * @param array<string, mixed> $applied
     */
    private static function grantedPlayPermission(array $applied): ?GrantedPermission
    {
        $duration = is_array($applied['duration'] ?? null) ? $applied['duration'] : [];
        $permission = is_string($applied['permissionId'] ?? null) ? GrantedPermission::tryFrom($applied['permissionId']) : null;

        return ($applied['operation'] ?? null) === 'grant_permission'
            && in_array($permission, GrantedPermission::playPermissions(), true)
            && ($applied['target']['reference']['role'] ?? null) === 'event_param'
            && ($duration['kind'] ?? null) === 'permanent' && ($duration['condition'] ?? null) === null
            ? $permission
            : null;
    }

    /**
     * **820.1.c / 206 — « *Give it [Repeat] equal to its cost* »**, exactement : un `[Repeat]` accordé
     * à la carte de l'événement, au coût de cette même carte, sans durée propre (la fenêtre du nœud
     * la porte). Toute autre forme reste un déclencheur, qui garde son refus.
     *
     * @param array<string, mixed> $applied
     */
    private static function grantsRepeat(array $applied): bool
    {
        $duration = is_array($applied['duration'] ?? null) ? $applied['duration'] : [];

        return ($applied['operation'] ?? null) === 'grant_keyword'
            && ($applied['grantedKeywordId'] ?? null) === 'repeat'
            && ($applied['grantedCost']['role'] ?? null) === 'event_param'
            && ($applied['target']['reference']['role'] ?? null) === 'event_param'
            && ($duration['kind'] ?? null) === 'permanent' && ($duration['condition'] ?? null) === null;
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, self::PREFIX.':'.$detail);
    }
}
