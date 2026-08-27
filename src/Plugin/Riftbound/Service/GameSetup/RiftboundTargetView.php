<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **355.9** — quelles cibles du plateau une contrainte admet, décrites pour qu'on puisse les
 * montrer et les choisir.
 *
 * La frontière habituelle, à la place habituelle : `TargetRequirement` est une valeur pure de
 * `Game/Play/` et ne sait pas ce qu'est une unité ; `CardInstance` ne porte qu'un `cardId`. C'est
 * ici, comme dans `RiftboundBaseView` et `RiftboundPlayableCards`, que le corpus répond — et donc
 * ici que la classification d'une carte est lue.
 *
 * <a id="ou"></a>
 * ## Où l'on cherche, et pourquoi les deux endroits
 *
 * ```
 * 355.9.a.1. "Unit," "gear," and "rune" refer to objects on the Board unless specified otherwise.
 * 141.1.a.1. [une unité est à sa Base ou à un Battlefield]
 * ```
 *
 * Une contrainte sans zone balaie donc **tout le Board** — les deux Bases et tous les
 * Battlefields — et une contrainte `atBattlefield` (355.10.b) ne garde que les seconds. Ne
 * chercher qu'à la Base aurait rendu injouable, en silence, exactement la moitié du corpus visé,
 * puisque la task-06 y a mis des unités.
 *
 * **Les deux Bases et pas seulement la sienne** : la 355.9.b fait de « friendly » et « enemy » des
 * *restrictions*, ce qui suppose que les deux camps soient candidats avant filtrage. Restreindre la
 * recherche au siège qui joue ferait de « Kill an enemy unit » une clause sans cible.
 *
 * <a id="deflect"></a>
 * ## `[Deflect]` (809) — la cible est ÉCARTÉE, et c'est un aveu qui se compte
 *
 * ```
 * 356.2.a.2.  The cost imposed by the Deflect keyword is a Mandatory Additional Cost.
 * 809.1.c.    "Spells and abilities an opponent controls that target [me] cost an amount of Power
 *             equal to [Deflect Value] more to play as an additional cost for each time they
 *             choose [me]."
 * ```
 *
 * Deflect ne rend pas intargetable : il rend **plus cher**. Et il le rend plus cher à l'étape 3
 * (356), c'est-à-dire *après* que la 355 a choisi la cible — ce qui est précisément l'ordre du
 * Process of Play que cette tranche a mis en place, et précisément ce qui rend l'oubli dangereux :
 * une cible à Deflect choisie sans surcoût serait une carte **jouée au mauvais prix**, ce qui ne
 * planterait rien et fausserait la partie.
 *
 * Ce moteur ne sait pas augmenter un Total Cost — les modificateurs de coût sont refusés à la
 * compilation (`unsupported_keyword: deflect`, 37 cartes ; `additional_cost`, 50). La contrainte
 * n'admet donc **pas** une cible qui porte le mot-clef, et le refus est du même genre que
 * `[Hidden]` avant lui : offrir *moins* que la règle est sûr, offrir un prix qu'on n'a pas calculé
 * ne l'est pas. Ce qui le débloque est la 356.2 — le calcul du Total Cost après le choix des
 * cibles — et pas une ligne de plus ici.
 *
 * **Il n'est écarté que pour un adversaire**, ce que la 809.1.c écrit : « *spells and abilities an
 * **opponent** controls* ». Viser sa propre unité à Deflect ne coûte rien de plus, donc rien ne
 * justifierait de l'écarter.
 *
 * <a id="untargetable"></a>
 * ## L'Untargetability (757-758) n'a aucun producteur, et ce n'est pas un oubli
 *
 * ```
 * 757. Some Game Effects declare that a Game Object can't be chosen by a certain set of spells and
 *      abilities. Those effects designate the Game Object as Untargetable.
 * ```
 *
 * « *Game Effects* » : dans ce corpus, ce sont des capacités **statiques** (« *I can't be chosen by
 * enemy spells or abilities* »), et `unsupported_ability: static` en refuse 131 — aucune carte
 * portant une telle passive n'est jouable, et aucune n'arrive sur le plateau autrement. Aucun objet
 * de ce moteur ne peut donc être Untargetable, et un filtre écrit ici serait une branche que rien
 * n'atteindrait — ce que la task-04 a déjà payé une fois en écrivant puis retirant une machinerie
 * sans entrée. Il s'écrira avec le `LayersResolver` (473-480), qui est ce qui rendra la 758.1
 * (mistarget à la résolution) observable en même temps.
 */
final readonly class RiftboundTargetView
{
    /**
     * 809 — le mot-clef qui impose un Mandatory Additional Cost pour être choisi (`#deflect`).
     */
    public const DEFLECT_KEYWORD = 'deflect';

    public function __construct(
        private RiftboundHandView $cards,
        private RiftboundEffectCompiler $effects,
    ) {
    }

    /**
     * Les cibles que cette contrainte admet, décrites, **dans un ordre stable**.
     *
     * L'ordre est celui du plateau — la Base du siège 0, celle du siège 1, puis les Battlefields
     * dans l'ordre de la 190 — et il est un engagement, exactement comme celui de
     * `RiftboundTurnActions::forMainPhase()` : une politique qui prend « la première » doit prendre
     * la même sur deux parties de même graine, sinon deux mesures cessent d'être comparables.
     *
     * <a id="ici"></a>
     * ## « *here* » filtre la COLLECTE, comme `atBattlefield`, et pas `admits()`
     *
     * ```
     * 359.3.f.1. Some information used by abilities is referenced from the source of those
     *            abilities … words like "here," "my," or "its."
     * 141.1.a.1. Units are at one of several Locations while on the Board: a Battlefield or their
     *            Base.
     * ```
     *
     * `atSourceLocation` ne se lit sur aucune candidate — il compare **deux** Locations —, donc il
     * est appliqué là où les Locations existent : dans la collecte, à côté du `atBattlefield` de la
     * 355.10.b, et jamais dans `admits()` qui ne voit qu'une carte à la fois. Le `location` que
     * `RiftboundCardLocator` compose (`{zone}:{index}`) **est** l'identité d'une Location, donc la
     * comparaison est une égalité de chaînes et non une seconde notion de lieu.
     *
     * <a id="source-introuvable"></a>
     * **Une source qui n'est à aucune Location n'admet AUCUNE candidate**, et c'est un aveu et non
     * un repli : la 359.3.f.2.a dit qu'un référent qui ne trouve rien « *will return "null" and all
     * instructions related to it will be ignored* ». Rendre la liste entière ferait viser n'importe
     * où une capacité qui dit « ici » ; rendre `[]` la fait refuser par la 355.8, ce qui est
     * exactement ce que la règle demande. Le cas est atteignable — la source d'une capacité peut
     * mourir avant que son item ne soit finalisé (466.1) — et il n'est pas hypothétique.
     *
     * @param int         $chooserIndex     le **contrôleur de l'item**, jamais le joueur du tour —
     *                                      voir `TargetController` `#relatif`
     * @param string|null $sourceInstanceId l'objet dont « *here* » parle (359.3.f.1). `null` quand
     *                                      l'appelant n'en a pas — une carte joue depuis la Chain
     *                                      (328), qui n'est pas une Location du Board
     *
     * @return list<array<string, mixed>> la carte décrite, avec son `instanceId` et son `location`
     */
    public function legalFor(
        Boardgame $board,
        int $chooserIndex,
        TargetRequirement $requirement,
        ?string $sourceInstanceId = null,
    ): array {
        $candidates = [];

        if (!$requirement->atBattlefield) {
            // 141.1.a.1 — l'autre Location d'une unité sur le Board. Les deux Bases, pour la raison
            // que `#ou` donne : « enemy » est une restriction, pas un périmètre de recherche.
            foreach ($board->players() as $seatIndex => $player) {
                foreach ($player->base->cards() as $card) {
                    $candidates[] = [$card, RiftboundCardLocator::at(ZoneId::Base, $seatIndex)];
                }
            }
        }

        foreach ($board->battlefields() as $index => $battlefield) {
            foreach ($battlefield->units->cards() as $card) {
                $candidates[] = [$card, RiftboundCardLocator::at(ZoneId::Battlefield, $index)];
            }
        }

        if ($requirement->atSourceLocation) {
            $here = $this->locationOf($board, $sourceInstanceId);

            $candidates = $here === null
                ? []
                : array_values(array_filter(
                    $candidates,
                    static fn (array $candidate): bool => $candidate[1] === $here,
                ));
        }

        return $this->admitted($candidates, $chooserIndex, $requirement);
    }

    /**
     * **141.1.a.1** — la Location de cet objet sur le Board, ou `null` s'il n'y en a pas
     * (`#source-introuvable`).
     *
     * Elle balaie les MÊMES zones que la collecte ci-dessus et compose le lieu par le MÊME
     * `RiftboundCardLocator` : une seconde façon de nommer une Location finirait par ne plus
     * coïncider avec la première, et le désaccord se lirait comme « aucune cible légale ».
     */
    private function locationOf(Boardgame $board, ?string $sourceInstanceId): ?string
    {
        if ($sourceInstanceId === null) {
            return null;
        }

        foreach ($board->players() as $seatIndex => $player) {
            if ($player->base->find($sourceInstanceId) !== null) {
                return RiftboundCardLocator::at(ZoneId::Base, $seatIndex);
            }
        }

        foreach ($board->battlefields() as $index => $battlefield) {
            if ($battlefield->units->find($sourceInstanceId) !== null) {
                return RiftboundCardLocator::at(ZoneId::Battlefield, $index);
            }
        }

        return null;
    }

    /**
     * Le filtre proprement dit, une fois les candidats rassemblés.
     *
     * @param list<array{0: CardInstance, 1: string}> $candidates
     *
     * @return list<array<string, mixed>>
     */
    private function admitted(array $candidates, int $chooserIndex, TargetRequirement $requirement): array
    {
        $described = $this->cards->describe(array_map(
            static fn (array $candidate): CardInstance => $candidate[0],
            $candidates,
        ));

        $legal = [];
        foreach ($described as $position => $card) {
            [$instance, $location] = $candidates[$position];

            if (!$this->admits($requirement, $card, $instance, $chooserIndex)) {
                continue;
            }

            $card['instanceId'] = $instance->instanceId;
            $card['location'] = $location;
            $legal[] = $card;
        }

        return $legal;
    }

    /**
     * @param array<string, mixed> $card la carte décrite par le corpus
     */
    private function admits(
        TargetRequirement $requirement,
        array $card,
        CardInstance $instance,
        int $chooserIndex,
    ): bool {
        $types = array_map(strval(...), $card['types'] ?? []);
        $matches = false;
        foreach ($types as $type) {
            $matches = $matches || $requirement->admitsType($type);
        }

        if (!$matches) {
            return false;
        }

        // 355.9.b — la restriction de contrôleur, relative au siège qui choisit.
        if ($requirement->controller?->admits($chooserIndex, $instance->controllerIndex()) === false) {
            return false;
        }

        // 809 — voir `#deflect` : écartée plutôt que visée à un prix qu'on n'a pas calculé.
        return $instance->controllerIndex() === $chooserIndex
            || !$this->effects->carriesDeflect((string) $card['cardId']);
    }
}
