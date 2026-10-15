<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index;

/**
 * **La facette de mécanique d'une carte — une entrée par NŒUD porteur d'un verbe**, dérivée de l'artefact au même
 * passage que l'index (task-234, [ADR 0157](../../../../../docs/adr/0157-le-filtre-par-mecanique-une-facette-de-l-index.md)).
 *
 * <a id="facette"></a>
 * L'index range une carte sous une clef (`fills:return:self`) et la clef écrase ce que le nœud porte : unité ou gear,
 * effet ou coût, depuis où, vers où. La facette le garde, en **six dimensions fermées** — une valeur par dimension et
 * par entrée, jamais une clef composée (⚖️ n°1 A) :
 *
 * | Dimension | Valeurs | Lue sur |
 * |---|---|---|
 * | `verb` | un effet du dictionnaire, `listen:{événement}`, `keyword:{mot-clef}`, une clef `replay:` | `NodeEffect`, `TriggerListening::events()`, `keywordId` / `grantedKeywordId`, `ReplayRoute::movesOf()` |
 * | `as` | `effect` · `cost` · `trigger` · `keyword` | la POSITION du nœud : sous `cost` / `costs` / `costChoices`, c'est un coût |
 * | `whose` | `self` · `friendly` · `enemy` · `any` | `ReplayRoute::movesItself()`, `filter.controller`, `subject.object`, le côté `actor` de la table |
 * | `what` | une liste : les types du filtre, `card` (une cible sans type), `any` (aucune cible) | `filter.cardTypeIds`, les types imprimés pour `self` |
 * | `from` / `to` | une zone ou `null` | `fromZone` / `target.zone` / `toZone`, la table des zones sinon |
 *
 * **`cost` couvre coût additionnel, coût d'activation et coût d'un « *pay X to do Y* »** (⚖️ n°3 A) : le sous-type
 * reste dans l'entrée (`costOf` — le `kind` du nœud qui porte la liste de coûts), jamais dans un index inversé.
 *
 * <a id="ce-qu-elle-ne-fait-pas"></a>
 * **Ce qu'elle ne fait pas** : aucun score, aucun rang — une carte a l'entrée ou ne l'a pas ; aucun synonyme — un
 * `kind` qui n'est pas un effet du dictionnaire (fermé, `EffectZoneMap` l'énumère en entier) n'a pas d'entrée, et
 * une mécanique non parsée reste un aveu de `ast-report`, jamais un verbe inventé ici.
 */
final readonly class MechanicFacet
{
    public const DIMENSIONS = ['verb', 'as', 'whose', 'what', 'from', 'to'];

    public const AS_EFFECT = 'effect';

    public const AS_COST = 'cost';

    public const AS_TRIGGER = 'trigger';

    public const AS_KEYWORD = 'keyword';

    /** Les clefs sous lesquelles un nœud est PAYÉ et non joué — la lecture de position de `as`. */
    private const COST_KEYS = ['cost', 'costs', 'costChoices'];

    /** Les nœuds qui IMPLÉMENTENT un mot-clef — `[Accelerate]` est un coût additionnel, `[Flow]` un coût alternatif. */
    private const KEYWORD_KINDS = ['keyword', 'additional_cost', 'alternate_play_cost'];

    public function __construct(
        private EffectZoneMap $zones,
        private NodeEffect $nodeEffect,
        private ReplayRoute $replay,
    ) {
    }

    /**
     * Les entrées de la carte, dédoublonnées et triées — deux nœuds qui disent la même chose sont UNE entrée.
     *
     * @param array<string, mixed> $artifact
     * @param list<string>         $types    les types imprimés de la carte ({@see CardTypes}), pour `whose: self`
     *
     * @return list<array<string, mixed>>
     */
    public function entriesOf(array $artifact, array $types): array
    {
        $entries = [];
        $positions = [];

        foreach ($this->walk($artifact, null) as [$node, $costOf]) {
            $positions[$this->signature($node)] = $costOf;
            foreach ($this->nodeEntries($node, $costOf, $types) as $entry) {
                $entries[] = $entry;
            }
        }

        // La famille `replay:` est un VERBE de la facette (le geste du déplaceur), lu par la seule réponse à « qui
        // déplace quoi ? » — jamais une seconde dérivation (`ReplayRoute#trajectoire`).
        foreach ($this->replay->movesOf($artifact) as $move) {
            $costOf = $positions[$this->signature($move['node'])] ?? null;
            $entries[] = $this->effectEntry($move['key'], $move['node'], $costOf, $types);
        }

        return $this->unique($entries);
    }

    /**
     * @param array<string, mixed> $node
     * @param list<string>         $types
     *
     * @return list<array<string, mixed>>
     */
    private function nodeEntries(array $node, ?string $costOf, array $types): array
    {
        $entries = $this->listenEntries($node, $types);

        $kind = $node['kind'] ?? null;
        if (\in_array($kind, self::KEYWORD_KINDS, true) && \is_string($node['keywordId'] ?? null)) {
            $entries[] = $this->entry('keyword:' . $node['keywordId'], self::AS_KEYWORD, null, 'self', $types, [
                $this->zoneId($node['fromZone'] ?? null),
                null,
            ]);
        }

        // Un mot-clef ACCORDÉ est l'effet d'une carte sur une cible — sa position et sa cible, pas les siennes.
        if (\is_string($node['grantedKeywordId'] ?? null)) {
            $entries[] = $this->effectEntry('keyword:' . $node['grantedKeywordId'], $node, $costOf, $types, false);
        }

        $verb = $this->verbOf($node);
        if ($verb !== null) {
            $entries[] = $this->effectEntry($verb, $node, $costOf, $types);
        }

        return $entries;
    }

    /**
     * Ce qu'un déclencheur écoute — ses `alternatives` comprises, lues par `TriggerListening` et nulle part ailleurs —,
     * une entrée par événement et par sujet qui l'écoute.
     *
     * @param array<string, mixed> $node
     * @param list<string>         $types
     *
     * @return list<array<string, mixed>>
     */
    private function listenEntries(array $node, array $types): array
    {
        $trigger = $node['trigger'] ?? null;
        $entries = [];

        foreach (TriggerListening::events($trigger) as $eventId) {
            $subjects = TriggerListening::subjectsFor($trigger, $eventId);
            foreach ($subjects === [] ? [null] : $subjects as $subject) {
                [$whose, $what] = $this->subjectReading($subject, $types);
                $entries[] = $this->entry('listen:' . $eventId, self::AS_TRIGGER, null, $whose, $what, [null, null]);
            }
        }

        return $entries;
    }

    /**
     * @param array<string, mixed>|null $subject
     * @param list<string>              $types
     *
     * @return array{0: string, 1: list<string>}
     */
    private function subjectReading(?array $subject, array $types): array
    {
        $object = $subject['object'] ?? null;
        if ($object === 'self') {
            return ['self', $types];
        }

        $filter = \is_array($subject['filter'] ?? null) ? $subject['filter'] : [];
        $inner = \is_array($filter['filter'] ?? null) ? $filter['filter'] : $filter;

        return [$this->controllerOf($inner) ?? 'any', $object === 'filtered' ? $this->typesOf($inner) : ['any']];
    }

    /**
     * L'entrée d'un nœud qui AGIT — un effet joué, un coût payé, un geste de rejeu, un mot-clef accordé.
     *
     * @param array<string, mixed> $node
     * @param list<string>         $types
     *
     * @return array<string, mixed>
     */
    private function effectEntry(string $verb, array $node, ?string $costOf, array $types, bool $zones = true): array
    {
        $effect = $this->nodeEffect->of($node);
        $target = \is_array($node['target'] ?? null) ? $node['target'] : null;
        $filter = \is_array($target['filter'] ?? null) ? $target['filter'] : [];

        if (ReplayRoute::movesItself($node) || $this->namesItself($target)) {
            $whose = 'self';
            $what = $types;
        } else {
            $actor = $effect !== null && $this->zones->side($effect) === 'actor' ? 'friendly' : 'any';
            $whose = $this->controllerOf($filter) ?? $actor;
            $what = $target === null ? ['any'] : $this->typesOf($filter);
        }

        $fromTo = $zones && $effect !== null ? $this->fromTo($node, $effect) : [null, null];

        return $this->entry($verb, $costOf === null ? self::AS_EFFECT : self::AS_COST, $costOf, $whose, $what, $fromTo);
    }

    /**
     * D'où et vers où : la zone ÉCRITE sur le nœud d'abord (`InteractionIndexBuilder#fromzone`), la table ensuite.
     *
     * @param array<string, mixed> $node
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function fromTo(array $node, string $effect): array
    {
        $target = \is_array($node['target'] ?? null) ? $node['target'] : [];
        $from = $this->zoneId($node['fromZone'] ?? null) ?? $this->zoneId($target['zone'] ?? null);
        $to = $this->zoneId($node['toZone'] ?? null);

        return [
            $from ?? ($this->zones->knows($effect) ? $this->zones->empties($effect) : null),
            $to ?? ($this->zones->knows($effect) ? $this->zones->fills($effect) : null),
        ];
    }

    /**
     * Le verbe d'un nœud : un `effectId` écrit, ou un `kind` qui EST un effet du dictionnaire (un coût porte son
     * verbe dans `kind`, `NodeEffect#alias` traduit `create_token`). Un `kind` de structure n'en a pas.
     *
     * @param array<string, mixed> $node
     */
    private function verbOf(array $node): ?string
    {
        $effect = $this->nodeEffect->of($node);
        if ($effect === null) {
            return null;
        }

        return \is_string($node['effectId'] ?? null) || $this->zones->knows($effect) ? $effect : null;
    }

    /**
     * @param list<string>                     $what
     * @param array{0: ?string, 1: ?string}    $fromTo
     *
     * @return array<string, mixed>
     */
    private function entry(string $verb, string $as, ?string $costOf, string $whose, array $what, array $fromTo): array
    {
        $what = $what === [] ? ['any'] : array_values(array_unique($what));
        sort($what);

        $entry = [
            'verb' => $verb,
            'as' => $as,
            'whose' => $whose,
            'what' => $what,
            'from' => $fromTo[0],
            'to' => $fromTo[1],
        ];
        if ($costOf !== null) {
            $entry['costOf'] = $costOf;
        }

        return $entry;
    }

    /**
     * « *Exhaust me* » : un déterminant `self` SANS référence désigne la carte qui porte le nœud — le coût
     * `:rb_exhaust:` s'écrit ainsi. Avec une référence à un binding (« *recycle them* », les cartes révélées de
     * Teemo), le même déterminant désigne autre chose, et seul `ReplayRoute::movesItself()` tranche alors.
     *
     * @param array<string, mixed>|null $target
     */
    private function namesItself(?array $target): bool
    {
        return $target !== null && ($target['determiner'] ?? null) === 'self' && ($target['reference'] ?? null) === null;
    }

    /** @param array<string, mixed> $filter */
    private function controllerOf(array $filter): ?string
    {
        $controller = $filter['controller'] ?? null;

        return \in_array($controller, ['friendly', 'enemy'], true) ? $controller : null;
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return list<string>
     */
    private function typesOf(array $filter): array
    {
        $declared = \is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : [];
        $ids = array_values(array_filter($declared, is_string(...)));

        return $ids === [] ? ['card'] : $ids;
    }

    private function zoneId(mixed $zone): ?string
    {
        return \is_array($zone) && \is_string($zone['zoneId'] ?? null) ? $zone['zoneId'] : null;
    }

    /**
     * Tous les nœuds, en profondeur depuis la RACINE (`InteractionIndexBuilder#effect-text` : un parcours par nœud ne
     * rate aucune section), chacun avec le `kind` du nœud dont il est un coût — `null` hors d'une liste de coûts.
     *
     * @param array<mixed> $node
     *
     * @return \Generator<array{0: array<string, mixed>, 1: ?string}>
     */
    private function walk(array $node, ?string $costOf): \Generator
    {
        $isNode = !array_is_list($node);
        if ($isNode) {
            /** @var array<string, mixed> $node */
            yield [$node, $costOf];
        }

        foreach ($node as $key => $value) {
            if (!\is_array($value)) {
                continue;
            }

            $owner = $isNode && \is_string($node['kind'] ?? null) ? $node['kind'] : 'cost';
            $inner = $costOf ?? ($isNode && \in_array($key, self::COST_KEYS, true) ? $owner : null);

            yield from $this->walk($value, $inner);
        }
    }

    /** @param array<string, mixed> $node */
    private function signature(array $node): string
    {
        return (string) json_encode($node);
    }

    /**
     * @param list<array<string, mixed>> $entries
     *
     * @return list<array<string, mixed>>
     */
    private function unique(array $entries): array
    {
        $unique = [];
        foreach ($entries as $entry) {
            $unique[(string) json_encode($entry)] = $entry;
        }

        ksort($unique);

        return array_values($unique);
    }
}
