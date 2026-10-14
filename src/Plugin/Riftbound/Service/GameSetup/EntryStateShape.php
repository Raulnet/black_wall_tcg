<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Effect\Condition\Not;
use App\Plugin\Riftbound\Game\Layers\EntryState;
use App\Plugin\Riftbound\Game\Layers\FriendlyEntryState;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\RestrictedPermission;

/**
 * **La forme d'un ÉTAT D'ENTRÉE dans l'artefact** (359.2.c/d), lue une seule fois pour les deux
 * qui la consultent.
 *
 * ```
 * 359.2.c.  If it is a Unit, it enters the Board exhausted at the Location that was chosen.
 * 359.2.d.  If it is a Non-Unit Gear, it enters the Board Ready at the player's Base.
 * 370.1.c.  Replacement Effects are applied before any qualifying event has actually occurred.
 * ```
 *
 * <a id="pas-un-replacement"></a>
 * ## La grammaire l'écrit `replacement`, et ce n'en est PAS un au sens de la 370
 *
 * `ReplacementAbilityParser` range « *I enter ready* » sous `kind: replacement` avec
 * `watchedEvent.events: ["entered_board"]`, parce que la phrase remplace bien un défaut — celui que
 * la 359.2.c pose. Mais un Replacement de la 370 intercepte un événement **avant qu'il ait lieu**
 * (370.1.c) et le remplace par autre chose : « *would score a point → draw 1 instead* ». Ici il n'y
 * a rien à intercepter, et surtout **rien à décider en cours de partie** : l'état d'entrée est une
 * caractéristique que la carte imprime, lue au seul instant où une carte entre sur le Board.
 *
 * La distinction n'est pas de vocabulaire — elle décide **où le code vit**. Un Replacement demande
 * un point d'interception dans le moteur d'événements ; celui-ci demande **une lecture de plus** à
 * `PlayCard`, au site qui décide déjà de l'état d'entrée (`PlayCard` `#etat-dentree`).
 *
 * **Relevé sur le corpus** : sur les 21 cartes distinctes que le compilateur refusait sous
 * `unsupported_ability: replacement`, **17** sont des états d'entrée et **4** sont de vrais
 * Replacements (Otterpus, Void Hatchling, Zilean, plus les cinq `static:would_instead`) — qui
 * gardent leur refus et le portent désormais **sous le nom de l'événement qu'ils regardent**
 * (`#le-nom`).
 *
 * <a id="un-seul-lecteur"></a>
 * ## Deux consommateurs, une lecture — le motif de `PassiveAbility` mot pour mot
 *
 * | Qui | Ce qu'il en fait |
 * |---|---|
 * | `RiftboundEffectCompiler::assertOneAbility()` | accepte la carte, ou refuse **par le nom** de ce que la forme demande |
 * | `RiftboundPrintedCharacteristics::entryStateOf()` | rend l'état à `PlayCard` au moment où la carte entre |
 *
 * Le second ne peut pas appeler le premier (`PassiveAbility` `#un-seul-lecteur` décrit le cycle du
 * conteneur), donc la lecture vit ici, sans aucune dépendance, et les deux l'appellent — sans quoi
 * une carte serait offerte en promettant un « *enter ready* » que personne n'appliquerait.
 *
 * <a id="le-nom"></a>
 * ## Ce qui n'est pas un état d'entrée est refusé SOUS LE NOM DE SON ÉVÉNEMENT
 *
 * `replacement` seul comptait 32 cartes sous un mot. Un vrai Replacement se lit maintenant
 * `replacement:conquered`, `replacement:reveal`, `replacement:card_played` — c'est le mouvement de
 * la task-29 (`activated`), de la task-35 (`conditional`) et de la task-43 (`static`) pour la
 * énième fois : un motif opaque devient autant de chantiers cadrables, et chaque nom dit le travail
 * qui l'ouvrirait.
 *
 * @see EntryState ce qu'elle rend
 */
final class EntryStateShape
{
    /** Le préfixe de refus de cette famille (`#le-nom`). */
    private const PREFIX = 'replacement:';

    /** 359.2.b — l'événement que la 359.2.c/d qualifie : l'objet arrive sur le Board. */
    private const ENTERED = 'entered_board';

    /** « *I enter ready* » — la 359.2.c remplacée. */
    private const READY = 'ready';

    /** « *This enters exhausted* » — la 359.2.d remplacée (un Gear). */
    private const EXHAUST = 'exhaust';

    /** 740.1.a — « *a "friendly" object is an object controlled by the same player* ». */
    private const FRIENDLY = 'friendly';

    /** 141.1 — « *units* », le seul type que le corpus écrive sur cette famille. */
    private const UNIT = 'unit';

    /** 179 — « *your tokens* », le seul `namedCondition` de cette famille. */
    private const IS_TOKEN = 'is_token';

    /** 190.2.b / 740.1.a — « *to battlefields you control* » (CardAst 2.165, task-230 `#une-condition-sur-lentrant`). */
    private const CONTROLLED_BATTLEFIELD = 'controlled_battlefield';

    /** 420 — « *units you PLAY* » (CardAst 2.192, task-230 `#une-condition-sur-lentrant`). */
    private const PLAYED = ['kind' => 'entry_origin', 'origin' => 'played'];

    /**
     * Les champs de l'`action` de remplacement qui doivent être **vides** : un état d'entrée ne
     * porte ni montant, ni zone, ni ressource. Un champ non vide décrirait un autre effet, et
     * l'ignorer ferait entrer une carte en taisant ce qu'elle fait d'autre.
     */
    private const EMPTY_ACTION_FIELDS = [
        'amount', 'source', 'fromZone', 'toZone', 'resource', 'domain',
        'attribute', 'attributeB', 'enterExhausted', 'ignoresCost', 'costReduction',
    ];

    /**
     * **Cette capacité regarde-t-elle une ENTRÉE ?** — la seule question qui décide entre cette
     * famille et un vrai Replacement (`#pas-un-replacement`).
     *
     * Elle ne dit pas que la forme est lisible : `read()` seule le dit, et refuse par son nom.
     *
     * @param array<string, mixed> $ability
     */
    public static function reads(array $ability): bool
    {
        if (($ability['kind'] ?? null) !== 'replacement') {
            return false;
        }

        $watched = is_array($ability['watchedEvent'] ?? null) ? $ability['watchedEvent'] : [];

        return ($watched['events'] ?? null) === [self::ENTERED];
    }

    /**
     * **Cette capacité parle-t-elle des AUTRES ?** — le seul aiguillage entre les deux lecteurs
     * (`#deux-lecteurs`).
     *
     * Il se lit sur le SUJET de l'événement regardé et non sur le filtre : « *I enter ready* »
     * regarde l'entrée de sa propre source (`object: self`, 383.4.a), « *Other friendly units
     * enter ready* » regarde l'entrée de n'importe quel objet et le filtre ensuite.
     *
     * @param array<string, mixed> $ability
     */
    public static function targetsOthers(array $ability): bool
    {
        $watched = is_array($ability['watchedEvent'] ?? null) ? $ability['watchedEvent'] : [];
        $subject = is_array($watched['subject'] ?? null) ? $watched['subject'] : [];

        return ($subject['object'] ?? null) !== 'self';
    }

    /**
     * **L'état d'entrée que cette carte écrit sur ELLE-MÊME**, ou un refus qui nomme ce que la
     * forme demanderait de plus.
     *
     * Trois lectures, chacune imposée par la règle et non par la forme de l'artefact :
     *
     * - **le sujet est `self`** — « *I enter ready* » parle de la carte qui entre. Un sujet `any`
     *   est une passive qui vise les AUTRES, et c'est `readFriendly()` qui la lit ;
     * - **`filters` est le « *if …* »** de la carte (Monch, Dunebreaker), lu par les trois lecteurs
     *   de condition de la task-84 et **relu à l'entrée** (`EntryState` `#la-condition`) ;
     * - **l'effet est `ready` ou `exhaust`, sur soi et sans rien d'autre**. Tout autre `effectId`
     *   sous `entered_board` remplacerait l'entrée par un effet, ce qui n'est plus un état.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    public static function read(array $ability, PrintedCharacteristics $printed): EntryState
    {
        $watched = is_array($ability['watchedEvent'] ?? null) ? $ability['watchedEvent'] : [];
        $subject = is_array($watched['subject'] ?? null) ? $watched['subject'] : [];

        // 359.2.c — « *I* » : la carte qui entre est la source de sa propre capacité. Un `object`
        // autre décrit une population et non la source (`#deux-lecteurs`).
        if (($subject['object'] ?? null) !== 'self') {
            throw self::refuse('subject:'.(is_string($subject['object'] ?? null) ? $subject['object'] : 'none'));
        }

        // Le sujet est `self`, donc rien d'autre du `subject` n'a de sens à porter : un lieu, un
        // sens ou une restriction diraient « quand j'entre ICI », que la 359.2.c ne qualifie pas.
        self::assertSubjectIsBare($subject);

        // `useRestriction` (378) borne QUAND une capacité peut être employée ; une entrée n'a pas
        // de fenêtre à borner, donc une restriction ici décrirait autre chose.
        if (($ability['useRestriction'] ?? null) !== null) {
            throw self::refuse('use_restriction');
        }

        $replacement = $ability['replacement'] ?? null;

        // <a id="optionnel"></a>
        // 371.2 (task-210) — « *You may have me enter ready. If you do, I can't move this turn.* » (`Entrenched
        // Boar`) : le Replacement d'entrée enveloppé d'un `optional`, dont le corps est l'état, puis — au plus — la
        // perte du droit de bouger pour le tour, sur soi (« *If you do* » : ce pas n'a lieu qu'avec l'état).
        if (is_array($replacement) && ($replacement['kind'] ?? null) === 'optional') {
            [$state, $restriction] = self::optionalBodyIn($replacement['effect'] ?? null);

            return new EntryState(
                self::entersReadyIn($state, 'self'),
                self::conditionIn($watched, $printed),
                optional: true,
                thenRestrictsThisTurn: $restriction,
            );
        }

        return new EntryState(
            self::entersReadyIn($replacement, 'self'),
            self::conditionIn($watched, $printed),
        );
    }

    /**
     * <a id="deux-lecteurs"></a>
     * **363 — ce que cette passive dit de l'état d'entrée des AUTRES**, ou un refus nommé.
     *
     * « *Other friendly units enter ready* » et « *Your tokens enter ready* » regardent l'entrée
     * de **n'importe quel** objet (`subject.object: any`) et la filtrent par un `matches_filter`
     * sur l'objet de l'événement — la forme que la grammaire écrit pour « qui est concerné ».
     *
     * Quatre clauses entrent ({@see FriendlyEntryState} `#trois-predicats`) et tout le reste refuse
     * par son nom.
     *
     * <a id="une-condition-sur-lentrant"></a>
     * **Ce qu'une passive d'entrée peut demander, et relativement à QUI** (récrit à la task-230). Deux questions ont
     * un occupant et une réponse écrite par la règle, et rien d'autre n'entre :
     *
     * - **une condition sur la SOURCE** — le seuil d'un `[Level N]` (`#sous-un-niveau`, 824.1.c), relu sur le
     *   contrôleur de la source ;
     * - **la DESTINATION de l'entrant** — « *Units you play to battlefields you control* » (`The Exile`) : la case
     *   où l'objet entre est un Battlefield que le contrôleur de la SOURCE contrôle (190.4.a, 740.1.a — « *you* » est
     *   celui de la passive), relue à l'instant de l'entrée (370.1.c, `EntryStateResolver` `#la-destination`). La
     *   grammaire l'écrit `subject.location: controlled_battlefield`, avec l'ORIGINE « *you play* »
     *   (`restrictions: [{entry_origin: played}]`, 420). **⚖️ n°1 de la task-230 tranché B** : « *units you play* »
     *   couvre ce qui entre sous mon contrôle à cette case, la carte jouée ET le token UNIT créé là — les deux sites
     *   d'entrée qui interrogent cette passive ; un token gear en reste dehors par le TYPE (« *units* »), jamais par
     *   le verbe.
     *
     * Toute autre condition — un lieu, un sens, une circonstance du sujet, un `namedCondition` qui n'est pas
     * `is_token` — garde un refus par son nom : aucune carte ne l'écrit, et la lire demanderait de dire si elle
     * s'évalue sur la source ou sur l'entrant.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    public static function readFriendly(array $ability): FriendlyEntryState
    {
        $watched = is_array($ability['watchedEvent'] ?? null) ? $ability['watchedEvent'] : [];
        $subject = is_array($watched['subject'] ?? null) ? $watched['subject'] : [];

        if (($subject['object'] ?? null) !== 'any') {
            throw self::refuse('subject:'.(is_string($subject['object'] ?? null) ? $subject['object'] : 'none'));
        }

        // `#une-condition-sur-lentrant` — « *units you play to battlefields you control* » : la destination et
        // l'origine sont lues ensemble, et tout autre sujet qualifié garde le refus de `assertSubjectIsBare()`.
        $toControlledBattlefield = self::readsAPlayToAControlledBattlefield($subject);

        if (!$toControlledBattlefield) {
            self::assertSubjectIsBare($subject);
        }

        if (($ability['useRestriction'] ?? null) !== null) {
            throw self::refuse('use_restriction');
        }

        $entersReady = self::entersReadyIn($ability['replacement'] ?? null, 'event_param');
        $filters = is_array($watched['filters'] ?? null) ? array_values($watched['filters']) : [];

        // <a id="sous-un-niveau"></a>
        // 824.1.b.1 (task-186) — « *[Level 11][>] Your units enter ready* » (`Wuju Master`) : le
        // désucrage pose le seuil d'XP en SECOND filtre de l'événement regardé. Il devient la
        // condition de la passive (`FriendlyEntryState` `#sous-un-niveau`), relue sur le contrôleur
        // de la source ; le premier filtre reste la population.
        $level = null;
        if (count($filters) === 2 && XpConditionShape::isXpCondition($filters[1])) {
            $level = XpConditionShape::predicateFor($filters[1], self::PREFIX.'level:');
            $filters = [$filters[0]];
        }

        if (count($filters) !== 1) {
            // 740.1.a — sans filtre, la passive viserait les deux sièges ; avec deux, il faudrait
            // dire comment ils se composent. Ni l'un ni l'autre n'a d'occupant.
            throw self::refuse('filters:'.count($filters));
        }

        $grant = self::grantIn(is_array($filters[0]) ? $filters[0] : [], $entersReady);

        return $level === null && !$toControlledBattlefield ? $grant : new FriendlyEntryState(
            $grant->entersReady,
            $grant->unitsOnly,
            $grant->tokensOnly,
            $grant->excludesSource,
            $level,
            $grant->anyController,
            $toControlledBattlefield,
        );
    }

    /**
     * `#une-condition-sur-lentrant` — le sujet dit-il « *units you play to battlefields you control* » ?
     *
     * Les DEUX clauses ensemble, et elles seules : la destination sans l'origine, ou l'origine sans la destination,
     * n'ont aucun occupant et gardent le refus du sujet qualifié.
     *
     * @param array<string, mixed> $subject
     */
    private static function readsAPlayToAControlledBattlefield(array $subject): bool
    {
        return ($subject['location'] ?? null) === self::CONTROLLED_BATTLEFIELD
            && ($subject['filter'] ?? null) === null
            && ($subject['direction'] ?? null) === null
            && ($subject['restrictions'] ?? null) === [self::PLAYED];
    }

    /**
     * 740.1.a / 141.1 / 179 — les trois clauses lisibles d'un `matches_filter` sur l'objet entrant.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private static function grantIn(array $node, bool $entersReady): FriendlyEntryState
    {
        if (($node['kind'] ?? null) !== 'matches_filter') {
            throw self::refuse('filter:'.(is_string($node['kind'] ?? null) ? $node['kind'] : 'none'));
        }

        // 383.4.a — le filtre doit porter sur l'objet de l'ÉVÉNEMENT, c'est-à-dire sur la carte qui
        // entre. Un autre rôle décrirait une population que ce site ne connaît pas.
        $of = is_array($node['of'] ?? null) ? $node['of'] : [];

        if (($of['role'] ?? null) !== 'event_param') {
            throw self::refuse('filter:of:'.(is_string($of['role'] ?? null) ? $of['role'] : 'none'));
        }

        $filter = is_array($node['filter'] ?? null) ? $node['filter'] : [];

        // 740.1.a — « *friendly* » : le Board du contrôleur de la carte qui entre ({@see FriendlyEntryState}
        // `#option-a`). 369.3 / 363 (task-210) — « *Other units enter ready* » (`Firebrand Raider`) : AUCUN
        // contrôleur écrit, donc toute unité, amie ou ennemie (`FriendlyEntryState` `#tout-controleur`). « *enemy* »
        // garde son refus : aucune carte ne l'écrit.
        $controller = $filter['controller'] ?? null;

        if ($controller !== self::FRIENDLY && $controller !== null) {
            throw self::refuse('filter:controller:'.(is_string($controller) ? $controller : 'malformed'));
        }

        return new FriendlyEntryState(
            $entersReady,
            self::unitsOnlyIn($filter),
            self::tokensOnlyIn($filter),
            self::excludesSourceIn($filter),
            anyController: $controller === null,
        );
    }

    /**
     * 141.1 — « *units* », ou rien : un type de plus vise autre chose que ce que la couche 0 sait
     * reconnaître.
     *
     * @param array<string, mixed> $filter
     *
     * @throws EffectNotCompilable
     */
    private static function unitsOnlyIn(array $filter): bool
    {
        $types = is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : [];

        if ($types === []) {
            return false;
        }

        if ($types === [self::UNIT]) {
            return true;
        }

        throw self::refuse('filter:cardTypeIds:'.implode('+', array_map(strval(...), $types)));
    }

    /**
     * 179 — « *your tokens* », le seul `namedCondition` que cette famille porte.
     *
     * @param array<string, mixed> $filter
     *
     * @throws EffectNotCompilable
     */
    private static function tokensOnlyIn(array $filter): bool
    {
        $named = is_array($filter['namedConditions'] ?? null) ? $filter['namedConditions'] : [];

        if ($named === []) {
            return false;
        }

        if ($named === [self::IS_TOKEN]) {
            return true;
        }

        throw self::refuse('filter:namedConditions:'.implode('+', array_map(strval(...), $named)));
    }

    /**
     * « *Other* » — la 355.9 l'écrit `excludes.role: self`.
     *
     * @param array<string, mixed> $filter
     *
     * @throws EffectNotCompilable
     */
    private static function excludesSourceIn(array $filter): bool
    {
        $excludes = $filter['excludes'] ?? null;

        if ($excludes === null) {
            return false;
        }

        $role = is_array($excludes) ? ($excludes['role'] ?? null) : null;

        if ($role !== 'self') {
            throw self::refuse('filter:excludes:'.(is_string($role) ? $role : 'shape'));
        }

        return true;
    }

    /**
     * Le sujet ne porte que sa sorte : un lieu, un sens ou une restriction diraient « quand j'entre
     * ICI » ou « sous telle circonstance », que la 359.2.c ne qualifie pas.
     *
     * @param array<string, mixed> $subject
     *
     * @throws EffectNotCompilable
     */
    private static function assertSubjectIsBare(array $subject): void
    {
        if (($subject['filter'] ?? null) !== null || ($subject['direction'] ?? null) !== null) {
            throw self::refuse('subject:qualified');
        }

        if (($subject['location'] ?? null) !== 'any' || ($subject['restrictions'] ?? null) !== []) {
            throw self::refuse('subject:restricted');
        }
    }

    /**
     * **Le « *if …* » de la carte**, lu par les TROIS lecteurs de condition de la task-84 — plus
     * celui de la 471.1 ({@see NearVictoryShape}, task-148) — les
     * mêmes qu'une passive et qu'un modificateur de coût interrogent
     * ({@see ExistenceConditionShape} `#trois-appelants`), donc « ce que le Board sait trancher »
     * n'a pas deux définitions.
     *
     * **Aucun résolveur de Might n'est passé**, et c'est une borne de structure plutôt qu'un
     * manque : ce lecteur est appelé depuis la couche 0
     * ({@see RiftboundPrintedCharacteristics} `#un-refus-nacorde-rien`), qui ne peut pas dépendre
     * du `LayersResolver` sans refermer un cycle sur le conteneur. Une comparaison de Might refuse
     * donc par son nom — **zéro occupant** : les quinze conditions d'entrée du corpus lisent une
     * existence, un compte, une taille de main, un XP ou un fait de tour.
     *
     * @param array<string, mixed> $watched
     *
     * @throws EffectNotCompilable
     */
    private static function conditionIn(array $watched, PrintedCharacteristics $printed): ?BoardPredicate
    {
        $filters = is_array($watched['filters'] ?? null) ? $watched['filters'] : [];

        if ($filters === []) {
            return null;
        }

        if (count($filters) !== 1) {
            // Deux conditions demanderaient de dire comment elles se composent (ET, OU), ce
            // qu'aucune carte du corpus n'écrit sur une entrée.
            throw self::refuse('condition:filters:'.count($filters));
        }

        /** @var array<string, mixed>|null $node */
        $node = is_array($filters[0]) ? $filters[0] : null;

        return self::predicateOf($node, $printed);
    }

    /**
     * La condition d'UN filtre d'entrée, ou un refus qui la nomme.
     *
     * <a id="une-condition-niee"></a>
     * **369.3 / 194.3 / 485.3 (task-197) — « *If your score is NOT within 3 points of the Victory Score, I enter ready* »**
     * (`Corrupted Dragon`) : la grammaire écrit la négation en `logical: not` autour d'UN membre, et la
     * négation est une composition ({@see Not}) — le membre se lit par le lecteur de sa nature, puis sa
     * réponse est inversée à l'instant de l'entrée. Une négation à plusieurs membres garde son refus.
     *
     * @param array<string, mixed>|null $node
     *
     * @throws EffectNotCompilable
     */
    private static function predicateOf(?array $node, PrintedCharacteristics $printed): BoardPredicate
    {
        if (($node['kind'] ?? null) === 'logical' && ($node['op'] ?? null) === 'not') {
            $members = is_array($node['conditions'] ?? null) ? array_values($node['conditions']) : [];

            if (count($members) !== 1 || !is_array($members[0])) {
                throw self::refuse('condition:logical:not:'.count($members));
            }

            /** @var array<string, mixed> $member */
            $member = $members[0];

            return new Not(self::predicateOf($member, $printed));
        }

        try {
            if (ExistenceConditionShape::reads($node)) {
                return ExistenceConditionShape::read($node ?? [], $printed);
            }

            if (ComparisonConditionShape::reads($node)) {
                return ComparisonConditionShape::read($node ?? [], $printed, null);
            }

            if (SourceConditionShape::reads($node)) {
                return SourceConditionShape::read($node ?? []);
            }

            // <a id="un-fait-de-la-finalisation"></a> 832.1.d.1 / 369.3 — « *I enter ready if you showed off* »
            // (`Incorrigible Construct`, task-230) : un fait que la FINALISATION a noté, lu par le lecteur unique de
            // la condition ({@see ShowedOffShape} `#absente-repond-non`) et relu à l'entrée sur les faits de l'item
            // (`EntryStateResolver` `#les-faits-de-litem`). Toute autre condition NOMMÉE garde son refus par le nom.
            if (ShowedOffShape::reads($node)) {
                return ShowedOffShape::read($node ?? []);
            }

            // 471.1 — « *If an opponent's score is within 3 points of the Victory Score, I enter
            // ready* » (`Leona, Zealot`, task-148). Le TROISIÈME appelant du même lecteur
            // ({@see NearVictoryShape} `#deux-appelants`) : une question du plateau, relue à
            // l'instant de l'entrée comme les trois autres.
            if (($node['kind'] ?? null) === NearVictoryShape::KIND) {
                return NearVictoryShape::read($node, $printed);
            }

            // <a id="un-fait-du-tour"></a> 369.3 / 370.3 — « *If a unit died this turn, I enter
            // ready* » (`Towering Pairofant`, task-179) : un FAIT DU TOUR, relu au registre à
            // l'instant de l'entrée par le lecteur de la task-151 ({@see EventOccurredConditionShape}),
            // le même qu'un `conditional` et qu'un modificateur de coût interrogent. Ce qu'il ne
            // sait pas lire (une phase, un état) garde son refus par son nom.
            if ($node !== null && EventOccurredConditionShape::reads($node)) {
                return EventOccurredConditionShape::read($node, $printed);
            }

            // <a id="un-seuil-dxp"></a> 824.1.b.1 / 370.3 — « *[Level 3][>] I have +1 [M] and
            // enter ready* » (`Scorchclaw`, task-179) : la Dependent Ability porte DEUX effets, et le
            // second est un Replacement d'entrée dont la condition est l'XP du CONTRÔLEUR, lue au
            // moment où la carte entre (370.3) — par le lecteur unique des `[Level N]`
            // ({@see XpConditionShape}).
            if (XpConditionShape::isXpCondition($node)) {
                return XpConditionShape::predicateFor($node, self::PREFIX.self::ENTERED.':condition:xp:');
            }
        } catch (UnreadableExistence $refusal) {
            throw self::refuse('condition:'.$refusal->detail);
        }

        throw self::refuse('condition:'.(is_string($node['kind'] ?? null) ? $node['kind'] : 'shape'));
    }

    /**
     * **Comment le rapport NOMME une capacité `replacement` que cette famille ne lit pas** — par
     * l'événement qu'elle regarde (`#le-nom`).
     *
     * Le premier événement et pas tous : `Otterpus` en regarde deux (`conquered`, `held`) sous le
     * même « *would* », et les concaténer ferait un nom qui dépend de l'ordre du tableau. Ce que le
     * backlog ordonne est un chantier, et le chantier est le même pour les deux.
     *
     * @param array<string, mixed> $ability
     */
    public static function nameOf(array $ability): string
    {
        $watched = is_array($ability['watchedEvent'] ?? null) ? $ability['watchedEvent'] : [];
        $events = is_array($watched['events'] ?? null) ? $watched['events'] : [];
        $first = $events[0] ?? null;

        return is_string($first) ? $first : 'none';
    }

    /**
     * `#optionnel` — le corps d'un Replacement d'entrée optionnel : l'état, puis au plus UNE restriction du tour
     * sur soi (`restrict_permission`, durée `this_turn`, un droit de {@see RestrictedPermission}).
     *
     * @return array{mixed, RestrictedPermission|null}
     *
     * @throws EffectNotCompilable
     */
    private static function optionalBodyIn(mixed $body): array
    {
        $node = is_array($body) ? $body : [];

        if (($node['kind'] ?? null) !== 'sequence') {
            return [$node, null];
        }

        $steps = is_array($node['steps'] ?? null) ? array_values($node['steps']) : [];
        $then = $steps[1] ?? null;

        if (count($steps) !== 2 || !is_array($then) || ($then['kind'] ?? null) !== 'modifier'
            || ($then['operation'] ?? null) !== 'restrict_permission'
            || ($then['duration']['kind'] ?? null) !== 'this_turn'
        ) {
            throw self::refuse('effect:optional:then');
        }

        self::assertTargetsItself(is_array($then['target'] ?? null) ? $then['target'] : [], 'self');
        $permission = RestrictedPermission::tryFrom(is_string($then['permissionId'] ?? null) ? $then['permissionId'] : '')
            ?? throw self::refuse('effect:optional:then:'.(is_string($then['permissionId'] ?? null) ? $then['permissionId'] : 'none'));

        return [$steps[0], $permission];
    }

    /**
     * 359.2.c / 359.2.d — l'état que la carte écrit, `ready` ou `exhaust`, et rien d'autre.
     *
     * @param mixed  $replacement
     * @param string $role        le référent que la cible doit porter — `self` quand la carte parle
     *                            d'elle-même, `event_param` quand une passive parle de l'objet qui
     *                            entre (383.4.a). Le lire plutôt que l'ignorer est ce qui empêche
     *                            une passive d'être appliquée à sa propre source
     *
     * @throws EffectNotCompilable
     */
    private static function entersReadyIn(mixed $replacement, string $role): bool
    {
        $node = is_array($replacement) ? $replacement : [];

        if (($node['kind'] ?? null) !== 'action') {
            throw self::refuse('effect:'.(is_string($node['kind'] ?? null) ? $node['kind'] : 'none'));
        }

        $effectId = $node['effectId'] ?? null;

        if ($effectId !== self::READY && $effectId !== self::EXHAUST) {
            throw self::refuse('effect:'.(is_string($effectId) ? $effectId : 'none'));
        }

        self::assertTargetsItself(is_array($node['target'] ?? null) ? $node['target'] : [], $role);

        foreach (self::EMPTY_ACTION_FIELDS as $field) {
            if (($node[$field] ?? null) !== null) {
                throw self::refuse('effect:'.$field);
            }
        }

        return $effectId === self::READY;
    }

    /**
     * « *I* » — l'état porte sur la carte qui entre, jamais sur un objet désigné (355.9 : un
     * `determiner` autre demanderait un choix, et une entrée n'en offre aucun).
     *
     * Le **référent** distingue les deux lecteurs : `self` pour la carte qui écrit son propre état,
     * `event_param` pour la passive qui parle de l'objet entrant (383.4.a). Une passive dont la
     * cible dirait `self` s'appliquerait à sa propre source, ce que « *Other* » exclut.
     *
     * @param array<string, mixed> $target
     *
     * @throws EffectNotCompilable
     */
    private static function assertTargetsItself(array $target, string $role): void
    {
        if (($target['determiner'] ?? null) !== 'self') {
            throw self::refuse('target:'.(is_string($target['determiner'] ?? null) ? $target['determiner'] : 'none'));
        }

        $reference = is_array($target['reference'] ?? null) ? $target['reference'] : [];

        if (($reference['role'] ?? null) !== $role) {
            throw self::refuse('target:role:'
                .(is_string($reference['role'] ?? null) ? $reference['role'] : 'none'));
        }

        foreach (['zone', 'quantity', 'bindingId'] as $field) {
            if (($target[$field] ?? null) !== null) {
                throw self::refuse('target:'.$field);
            }
        }

        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];

        foreach ($filter as $field => $value) {
            if ($value !== null && $value !== [] && $value !== false) {
                throw self::refuse('target:filter:'.(is_string($field) ? $field : 'shape'));
            }
        }
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(
            EffectCompilationRefusal::UnsupportedAbility,
            self::PREFIX.self::ENTERED.':'.$detail,
        );
    }
}
