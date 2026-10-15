<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index;

/**
 * Combien de fois une carte peut faire survenir un événement en un tour — **un plafond, et le
 * mot est dans le nom de la classe** (étape 12).
 *
 * Le mécanisme est celui que le cadrage de l'étape a isolé, et il est tout entier dans
 * l'artefact : `Ride the Wind` bouge une unité (`binding_208`) puis **ready la carte qu'il vient
 * de bouger** (`targetBindingId: binding_208`). Le binding le dit, rien ne s'interprète.
 *
 * Trois termes, et chacun a sa règle :
 *
 * | Terme | D'où il vient | Règle |
 * |---|---|---|
 * | `direct` | les nœuds de la carte qui produisent l'événement | la table `EffectEventMap` |
 * | `inherent` | l'unité bougée avait déjà son **Standard Move** | 421.3 — coût : s'exhauster ; effet : bouger |
 * | `refunded` | un `ready` sur le binding bougé **rend** ce coût | 416.1, et 421.3.a pour ce qu'il rend |
 *
 * D'où 1 + 1 + 1 = **3 mouvements pour `Ride the Wind`**, le chiffre que le cadrage annonçait.
 *
 * **Pourquoi c'est un plafond et jamais une promesse.** Trois mouvements supposent qu'il y ait
 * où aller (449.2 interdit des destinations), que l'unité soit là, que le tour soit le bon, et
 * pour `Rogue Assassin` que la condition `[Empowered]` tienne. Rien de tout cela n'est
 * modélisé par la couche statique — c'est la même ligne que `payable` au KPI 20, `maxUses` et
 * le plancher de coût de l'étape 11. Un plafond publié sans être nommé comme tel se lirait
 * comme une promesse : c'est le mode d'échec de toute cette famille, et la seule protection
 * est de le nommer partout, y compris ici.
 */
final readonly class ChainCeiling
{
    /**
     * L'événement dont un `ready` peut rembourser une occurrence.
     *
     * Un seul, et ce n'est pas un raccourci : le Standard Move est la seule action que la
     * règle 421.3 fait payer par un `exhaust`, donc la seule qu'un `ready` rende. Redresser
     * une unité ne rend pas une pioche.
     */
    private const REFUNDABLE_EVENT = 'move_completed';

    /**
     * Les DEUX listes de capacités d'un artefact (schéma 2.151), parcourues ensemble.
     *
     * Un producteur d'Effect Text (136) est un producteur, et le refuser ici aurait cassé
     * l'invariant que `InteractionIndexTest` tient depuis l'étape 12 : « tout fournisseur d'un
     * événement a un plafond d'au moins un ». L'index, lui, parcourt l'artefact **en entier** et
     * a donc vu la section 136 sans qu'on lui demande — c'est cette asymétrie-là qui a rougi.
     *
     * La 136.2.b rend ces capacités inactives hors attachement, ce qui ne les empêche pas de
     * compter ici : un plafond compte une branche **conditionnelle** (roadmap étape 12,
     * `#etape-12-plafond` — « elle est atteignable, et c'est tout ce qu'un plafond affirme »), et
     * la condition d'attachement est fournie par l'`[Equip]` de la carte elle-même.
     *
     * @param array<string, mixed> $artifact
     *
     * @return list<mixed>
     */
    private function abilitiesOf(array $artifact): array
    {
        $abilities = \is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];
        $effectText = \is_array($artifact['effectTextAbilities'] ?? null) ? $artifact['effectTextAbilities'] : [];

        return [...array_values($abilities), ...array_values($effectText)];
    }

    public function __construct(
        private EffectEventMap $events,
        private NodeEffect $nodeEffect,
    ) {
    }

    /**
     * Les nœuds de cette carte qui **font survenir** l'événement — le repérage que le plafond
     * compte, rendu pour que la confrontation de 14.1 ne le refasse pas.
     *
     * `ChainLink` a besoin de savoir *ce que* le fournisseur produit (quel type d'objet, contrôlé
     * par qui) et non seulement *combien de fois*. Lui laisser retrouver ces nœuds tout seul aurait
     * fait une seconde dérivation d'un même repérage, c'est-à-dire précisément le défaut que
     * l'étape 12 a payé deux fois — et dont la trace est le `effectOf()` partagé ci-dessous, écrit
     * après que l'index et le plafond eurent affiché des appariements « ≤0 ».
     *
     * @param array<string, mixed> $artifact
     *
     * @return list<array<string, mixed>>
     */
    public function producingNodes(array $artifact, string $eventId): array
    {
        $nodes = [];
        foreach ($this->abilitiesOf($artifact) as $ability) {
            if (!\is_array($ability)) {
                continue;
            }

            foreach ($this->walk($ability) as $node) {
                if ($this->producesEvent($node, $eventId)) {
                    $nodes[] = $node;
                }
            }
        }

        return $nodes;
    }

    /**
     * @param array<string, mixed> $artifact l'artefact CardAst de la carte fournisseuse
     *
     * @return array{ceiling: int, direct: int, inherent: int, refunded: int}
     */
    public function forEvent(array $artifact, string $eventId): array
    {
        $direct = 0;
        $refunded = 0;
        $inherent = 0;

        foreach ($this->abilitiesOf($artifact) as $ability) {
            if (!\is_array($ability)) {
                continue;
            }

            $nodes = iterator_to_array($this->walk($ability), false);
            $direct += $this->produced($nodes, $eventId);

            if ($eventId !== self::REFUNDABLE_EVENT) {
                continue;
            }

            $moved = $this->movedBindings($nodes);
            if ($moved === []) {
                continue;
            }

            $refunds = $this->refunds($nodes, $moved);
            if ($refunds === 0) {
                continue;
            }

            // **`inherent` ne compte QUE s'il y a remboursement**, et la nuance est le cœur de
            // ce terme. Le Standard Move d'une unité (421.3, 144) existe qu'une carte
            // intervienne ou non : l'attribuer à toute carte qui bouge gonflerait le plafond de
            // chaque déplacement du corpus. C'est le `ready` qui le rattache à la chaîne, en
            // « transformant un coup unique en multiplicateur » — les mots du cadrage.
            //
            // Sans cette condition, `ogn-199-298` (deux mouvements, aucun ready) passait de 2
            // à 3 sans qu'un seul mouvement de plus soit possible.
            $inherent += 1;
            $refunded += $refunds;
        }

        return [
            'ceiling' => $direct + $inherent + $refunded,
            'direct' => $direct,
            'inherent' => $inherent,
            'refunded' => $refunded,
        ];
    }

    /**
     * @param list<array<string, mixed>> $nodes
     */
    private function produced(array $nodes, string $eventId): int
    {
        $count = 0;
        foreach ($nodes as $node) {
            if ($this->producesEvent($node, $eventId)) {
                ++$count;
            }
        }

        return $count;
    }

    /**
     * Ce nœud fait-il survenir cet événement — **l'unique prédicat**, et la raison qu'il soit
     * unique.
     *
     * Il sert le compte du plafond et le repérage que `producingNodes()` rend à la confrontation.
     * Les écrire séparément aurait fait deux réponses à « qu'est-ce qui produit cet événement ? »,
     * et l'étape 12 a montré deux fois ce que deux dérivations d'un même fait finissent par dire.
     *
     * La traduction `nœud → effet` vit dans {@see NodeEffect}, partagée avec l'index et le
     * rendement. Sans elle, les dérivations divergeaient en silence : l'index comptait `Poro Snax`
     * (coût `kill`) et `Gust Monk` (coût `banish`) comme fournisseurs de leur événement, tandis
     * que le plafond leur répondait **0** — un appariement affiché « ≤0 », c'est-à-dire un
     * appariement que la mesure elle-même déclarait impossible. Trouvé en lisant la
     * distribution des plafonds sur le corpus, pas par un test.
     *
     * Les `kind` de structure (`action`, `sequence`, `cost_gated`…) ne sont dans aucun
     * vocabulaire d'effets, donc `produces()` leur rend une liste vide : aucun filtre
     * supplémentaire n'est nécessaire.
     *
     * @param array<string, mixed> $node
     */
    private function producesEvent(array $node, string $eventId): bool
    {
        $effectId = $this->nodeEffect->of($node);

        return $effectId !== null && \in_array($eventId, $this->events->producedBy($effectId, $node), true);
    }

    /**
     * Les bindings que la capacité a **bougés** — l'identité que le cadrage appelle « la carte
     * qu'on vient de bouger ».
     *
     * @param list<array<string, mixed>> $nodes
     *
     * @return list<string>
     */
    private function movedBindings(array $nodes): array
    {
        $bindings = [];
        foreach ($nodes as $node) {
            $target = $node['target'] ?? null;
            $bindingId = \is_array($target) ? ($target['bindingId'] ?? null) : null;
            if (($node['effectId'] ?? null) === 'move' && \is_string($bindingId)) {
                $bindings[] = $bindingId;
            }
        }

        return $bindings;
    }

    /**
     * Les `ready` qui visent l'un de ces bindings.
     *
     * Le rapprochement se fait sur toute la **capacité** et non sur une seule `sequence` : la
     * première version de cette mesure ne regardait qu'une séquence et ne voyait qu'une carte
     * sur les trois — `Rogue Assassin` place son `ready` sous une condition (« if I'm
     * [Empowered] »), donc dans un autre nœud. Un plafond compte cette branche : elle est
     * atteignable, et c'est tout ce qu'un plafond affirme.
     *
     * @param list<array<string, mixed>> $nodes
     * @param list<string>               $moved
     */
    private function refunds(array $nodes, array $moved): int
    {
        $count = 0;
        foreach ($nodes as $node) {
            if (($node['effectId'] ?? null) !== 'ready') {
                continue;
            }

            $target = $node['target'] ?? null;
            $reference = \is_array($target) ? ($target['reference'] ?? null) : null;
            $binding = \is_array($reference) ? ($reference['targetBindingId'] ?? null) : null;

            if (\is_string($binding) && \in_array($binding, $moved, true)) {
                ++$count;
            }
        }

        return $count;
    }

    /**
     * @param array<mixed> $node
     *
     * @return \Generator<array<string, mixed>>
     */
    private function walk(array $node): \Generator
    {
        if (!array_is_list($node)) {
            /** @var array<string, mixed> $node */
            yield $node;
        }

        foreach ($node as $value) {
            if (\is_array($value)) {
                yield from $this->walk($value);
            }
        }
    }
}
