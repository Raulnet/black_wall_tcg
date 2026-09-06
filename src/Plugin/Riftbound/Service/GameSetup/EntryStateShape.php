<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Layers\EntryState;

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
     * **L'état d'entrée que cette carte écrit sur ELLE-MÊME**, ou un refus qui nomme ce que la
     * forme demanderait de plus.
     *
     * Trois lectures, chacune imposée par la règle et non par la forme de l'artefact :
     *
     * - **le sujet est `self`** — « *I enter ready* » parle de la carte qui entre. Un sujet `any`
     *   est une passive qui vise les AUTRES (« *Other friendly units enter ready* », Magma Wurm) :
     *   elle a son propre lecteur, sa propre collecte et sa propre condition, donc elle refuse ici
     *   sous `subject:any` plutôt que d'être appliquée à la source ;
     * - **aucun `filters`** — un `filters` non vide est le « *if …* » de la carte (Direwing,
     *   Dunebreaker, Vayne), qui demande un prédicat relu **à l'entrée** ;
     * - **l'effet est `ready` ou `exhaust`, sur soi et sans rien d'autre**. Tout autre `effectId`
     *   sous `entered_board` remplacerait l'entrée par un effet, ce qui n'est plus un état.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    public static function read(array $ability): EntryState
    {
        $watched = is_array($ability['watchedEvent'] ?? null) ? $ability['watchedEvent'] : [];
        $subject = is_array($watched['subject'] ?? null) ? $watched['subject'] : [];

        // 359.2.c — « *I* » : la carte qui entre est la source de sa propre capacité. Un `object`
        // autre décrit une population et non la source (`#le-nom`).
        if (($subject['object'] ?? null) !== 'self') {
            throw self::refuse('subject:'.(is_string($subject['object'] ?? null) ? $subject['object'] : 'none'));
        }

        // Le sujet est `self`, donc rien d'autre du `subject` n'a de sens à porter : un lieu, un
        // sens ou une restriction diraient « quand j'entre ICI », que la 359.2.c ne qualifie pas.
        if (($subject['filter'] ?? null) !== null || ($subject['direction'] ?? null) !== null) {
            throw self::refuse('subject:qualified');
        }

        if (($subject['location'] ?? null) !== 'any' || ($subject['restrictions'] ?? null) !== []) {
            throw self::refuse('subject:restricted');
        }

        // Le « *if …* » de la carte — refusé par SON nom, parce que ce qu'il demande n'est pas une
        // lecture de plus mais un prédicat relu à l'entrée.
        if (($watched['filters'] ?? null) !== []) {
            throw self::refuse('condition');
        }

        // `useRestriction` (378) borne QUAND une capacité peut être employée ; une entrée n'a pas
        // de fenêtre à borner, donc une restriction ici décrirait autre chose.
        if (($ability['useRestriction'] ?? null) !== null) {
            throw self::refuse('use_restriction');
        }

        return new EntryState(self::entersReadyIn($ability['replacement'] ?? null));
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
     * 359.2.c / 359.2.d — l'état que la carte écrit, `ready` ou `exhaust`, et rien d'autre.
     *
     * @param mixed $replacement
     *
     * @throws EffectNotCompilable
     */
    private static function entersReadyIn(mixed $replacement): bool
    {
        $node = is_array($replacement) ? $replacement : [];

        if (($node['kind'] ?? null) !== 'action') {
            throw self::refuse('effect:'.(is_string($node['kind'] ?? null) ? $node['kind'] : 'none'));
        }

        $effectId = $node['effectId'] ?? null;

        if ($effectId !== self::READY && $effectId !== self::EXHAUST) {
            throw self::refuse('effect:'.(is_string($effectId) ? $effectId : 'none'));
        }

        self::assertTargetsItself(is_array($node['target'] ?? null) ? $node['target'] : []);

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
     * @param array<string, mixed> $target
     *
     * @throws EffectNotCompilable
     */
    private static function assertTargetsItself(array $target): void
    {
        if (($target['determiner'] ?? null) !== 'self') {
            throw self::refuse('target:'.(is_string($target['determiner'] ?? null) ? $target['determiner'] : 'none'));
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
