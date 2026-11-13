<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;

/**
 * La Base d'un siège, lue comme le plateau la montre : les runes d'un côté, les permanents de
 * l'autre, et les runes flottantes à part.
 *
 * **Elle existe parce que deux chemins posent la même question.** La projection en a besoin pour
 * rendre le plateau, et `RiftboundApplySessionAction` pour savoir quelles actions la Main Phase
 * ouvre — et la réponse demande de savoir ce qu'est une rune, c'est-à-dire de lire le corpus.
 * Deux résolutions séparées auraient fini par diverger sur exactement la question qu'un joueur
 * remarque : une carte cliquable dans un écran et refusée par le serveur.
 *
 * **Ce n'est PAS une zone de plus.** 107.1.c dit que les permanents *et* les runes résident dans
 * la Base, et `ZoneId::Runes` n'existe pas : le découpage est un choix d'affichage, l'état ne
 * porte qu'une Base et doit continuer.
 *
 * **Les flottantes ne sont pas dans la Base**, elles sont au fond du Rune Deck (417.1.b). Elles
 * sont ici quand même parce qu'elles comptent encore et qu'on peut les reprendre — voir
 * `Boardgame::$floatingRunes`, qui dit pourquoi ce mot n'est pas du règlement.
 */
final readonly class RiftboundBaseView
{
    /**
     * La classification du corpus qui fait d'une carte une rune — l'identifiant que
     * `card/_types.html.twig` rend déjà en pictogramme.
     */
    public const RUNE_TYPE = 'rune';

    public function __construct(
        private RiftboundHandView $cards,
        private RiftboundActivatedAdds $adds,
        private PrintedCharacteristics $printed,
        private UnitMight $might,
        // task-177 — `damage`, `buffed`, `buffs`, `printedMight`, `mightCauses`, `prevent` : la même
        // source qu'à la garnison (`RiftboundUnitState` `#une-seule-source`).
        private RiftboundUnitState $state,
    ) {
    }

    /**
     * @return array{runes: list<array<string, mixed>>, permanents: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>}
     */
    public function of(Boardgame $board, int $seatIndex): array
    {
        $player = $board->player($seatIndex);

        $onBoard = $this->describe($this->topMostOnly($player->base->cards()), $board);
        $runes = [];
        $permanents = [];
        foreach ($onBoard as $card) {
            if ($this->isRune($card)) {
                $runes[] = $card;

                continue;
            }

            $permanents[] = $card;
        }

        return [
            'runes' => $runes,
            'permanents' => $permanents,
            'floating' => $this->describeFloating($board, $seatIndex),
            // Tout ce qui, sur ce plateau, donne quelque chose quand on l'épuise — runes et
            // permanents mélangés, parce que la 430.2 ne distingue pas les deux. C'est cette
            // liste que les actions légales lisent, jamais `runes`.
            'adds' => array_values(array_filter($onBoard, fn (array $card): bool => isset($card['adds']))),
        ];
    }

    /**
     * 718 / 719 — les cartes attachées à celle-ci, décrites, la **forme de la 7a** plus le Might
     * Bonus (`RiftboundBattlefieldView` `#attachments`, `#pas-de-might`).
     *
     * Un lot par carte porteuse et non un lot global, à la différence de la garnison : un porteur à
     * la Base est rare et la boucle appelante décrit déjà l'essentiel en un aller — décrire ici
     * n'ouvre le corpus que pour ce qui est réellement attaché.
     *
     * @return list<array<string, mixed>>
     */
    private function describeAttachments(Boardgame $board, CardInstance $card): array
    {
        $attached = $board->attachedTo($card->instanceId);
        if ($attached === []) {
            return [];
        }

        $out = [];
        foreach ($this->cards->describe($attached) as $position => $described) {
            $out[] = [
                ...$described,
                'instanceId' => $attached[$position]->instanceId,
                // 718.5.e / 718.5.f — le contrôleur de l'attaché, jamais celui du porteur.
                'controller' => $attached[$position]->controllerIndex(),
                // 719.4 — deux états d'épuisement distincts.
                'exhausted' => $attached[$position]->isExhausted(),
                // 137 — ce qu'il ajoute à la Might du porteur (`#pas-de-might`).
                'mightBonus' => $this->printed->mightBonusOf($attached[$position]),
            ];
        }

        return $out;
    }

    /**
     * <a id="un-jeton-sur-le-plateau"></a>
     * ## Un jeton synthétique est servi au plateau avec les types de sa création (task E3/1.1.1)
     *
     * ```
     * 185.1.a Token Game Objects cannot lose their token nature by any means.
     * 440.2   … the effect that creates the token defines its characteristics …
     * ```
     *
     * Un jeton que le corpus ne décrit pas (Sand Soldier, Mech, Shadow Clone, Tentacle :
     * `token:{nom}:{types}:{might}`, `RiftboundTokenIdentity` `#la-forme`) n'a aucune carte de base, et
     * `RiftboundHandView::describe()` lui rend `types: []` (`#un-jeton-du-reglement`, borné aux jetons du
     * règlement). Ses types existent pourtant : l'effet les a écrits sur l'objet (`DeclaredTokenCharacteristics`).
     * **La projection du Board les sert donc** — la Base ici, les Battlefields dans `RiftboundBattlefieldView::of()`
     * —, et un jeton unité y est une unité pour tout lecteur des faits publics (`PublicFactsReader` : `base_units`,
     * `might`). Un jeton qui n'est pas une unité sert ses propres types (`gear`), jamais `unit`.
     *
     * **La correction est bornée à la PROJECTION du Board**, pas à `describe()` : l'offre du Move et la
     * désignation lisent `describe()` directement, et la version large y déplace la partie (task-222, écart n°5).
     * Une entrée dont le corpus ou un `BecameType` donne des types les garde : seule la liste vide d'un objet
     * déclaré est remplacée.
     *
     * @param array<string, mixed> $card une entrée déjà décrite
     *
     * @return list<string>
     */
    public static function typesOf(array $card, CardInstance $instance): array
    {
        $types = is_array($card['types'] ?? null) ? array_values(array_map(strval(...), $card['types'])) : [];

        return $types === [] && $instance->declared !== null ? $instance->declared->cardTypeIds : $types;
    }

    /** @param array<string, mixed> $card une entrée déjà décrite */
    public function isRune(array $card): bool
    {
        return in_array(self::RUNE_TYPE, $card['types'] ?? [], true);
    }

    /**
     * Le domaine d'une rune, ou `null` si le corpus ne connaît pas la carte.
     *
     * Une rune n'en porte qu'un (163.2.a) ; `null` n'est pas « aucun domaine » — 163.1.a appelle
     * ça `colorless` et c'en est un — mais « je ne sais pas », et un appelant qui ajouterait du
     * Power sur cette réponse-là en inventerait.
     *
     * @param array<string, mixed> $card
     */
    public function domainOf(array $card): ?string
    {
        return $card['domains'][0] ?? null;
    }

    /**
     * Les flottantes décrites, avec l'état dans lequel elles ont QUITTÉ le plateau.
     *
     * **C'est le seul endroit où `exhausted` ne se lit pas sur l'instance**, et il ne le peut pas :
     * `AddAbilities::recycle()` efface le drapeau en rangeant la carte, parce qu'une rune dans un
     * deck n'a pas d'état d'épuisement. La réponse vit sur le plateau (`Boardgame` `#exhausted`),
     * et c'est elle qui compte ici — une flottante épuisée a déjà payé le coût de la 164.2.a, donc
     * l'écran doit la compter comme couchée tant qu'elle est reprenable, et sa reprise la rendra
     * couchée.
     *
     * @return list<array<string, mixed>>
     */
    private function describeFloating(Boardgame $board, int $seatIndex): array
    {
        $described = $this->describe($this->floating($board, $seatIndex), $board);

        foreach ($described as $position => $card) {
            $described[$position]['exhausted'] = $board->floatingRuneWasExhausted(
                $seatIndex,
                (string) $card['instanceId'],
            );
        }

        return $described;
    }

    /**
     * Les instances flottantes, retrouvées dans le Rune Deck où le Recycle les a mises.
     *
     * Un identifiant que le deck ne porte plus est **ignoré silencieusement ici**, et c'est le
     * seul endroit où ce silence est correct : la vue ne corrige pas l'état. `AddAbilities`
     * refuse la reprise et nettoie la liste, ce qui est une décision de règle et lui appartient.
     *
     * @return list<CardInstance>
     */
    private function floating(Boardgame $board, int $seatIndex): array
    {
        $deck = $board->player($seatIndex)->runeDeck;

        $instances = [];
        foreach ($board->floatingRunes($seatIndex) as $instanceId) {
            $rune = $deck->find($instanceId);
            if ($rune !== null) {
                $instances[] = $rune;
            }
        }

        return $instances;
    }

    /**
     * Ce que cette carte ajoute quand on l'épuise, ou `null`.
     *
     * **Deux sources, et l'ordre compte.** Une rune tient sa capacité de la règle — 164.2.a la
     * donne à toute rune de base sans l'imprimer, donc son artefact CardAst est vide et le
     * chercher là ne rendrait jamais rien. Tout le reste tient la sienne de son texte, compilé
     * en artefact (`RiftboundActivatedAdds`). Demander d'abord au corpus puis se replier sur la
     * règle marcherait aujourd'hui et cesserait le jour où une rune imprimerait une capacité
     * de plus.
     *
     * @param array<string, mixed> $card
     */
    private function addsOf(array $card, Boardgame $board, int $controllerIndex, ?CardInstance $source = null): ?AddAbility
    {
        if ($this->isRune($card)) {
            return AddAbility::ruleGrantedRuneEnergy();
        }

        // 824.1.c (task-180) — le plateau et le contrôleur voyagent : un `[Add]` de `[Level N]` n'existe
        // que sous le seuil de CE siège (`RiftboundActivatedAdds` `#un-add-de-niveau`).
        // 828.1.c (task-196) — la SOURCE voyage aussi : « *If this is [Empowered], [Add] [2] instead* » se
        // relit sur son statut (`RiftboundActivatedAdds` `#un-add-au-lieu-de`).
        return $this->adds->forCard((string) $card['cardId'], $board, $controllerIndex, $source);
    }

    /**
     * <a id="stunned-a-la-base"></a>
     * ## Le statut Stunned est servi ICI AUSSI, et la 424.1 l'impose
     *
     * ```
     * 424.1. Stunning is the act of selecting one or more Units ON THE BOARD and rendering them
     *        Stunned.
     * ```
     *
     * La règle borne le geste au **Board**, dont la Base fait partie (107) — et une unité y arrive
     * stunnée sans qu'aucun effet ne la vise là : la 3d d'un Combat Cleanup rappelle les Repelled
     * Attackers à leur Base (468.1.a.2) et la 424.1.a.2 ne retire le statut qu'à la **fin de
     * tour**, donc le cas est atteignable par le seul déroulement des règles. Le raisonnement de
     * `#empowered-a-la-base`, avec une règle qui nomme le **geste** là où la 442.2 nommait la zone.
     *
     * **Sa `might` reste entière ici aussi** (424.1.c) : ce que le statut retire vit dans la somme
     * de la 467.2.a/b, et une unité à sa Base n'est dans aucun Combat.
     *
     * <a id="empowered-a-la-base"></a>
     * ## Le statut Empowered est servi ICI AUSSI, et la 442.2 l'impose
     *
     * ```
     * 442.2.   "Empowered" is a state for Game Objects ON THE BOARD that other game effects and
     *          abilities can reference.
     * 827.1.a. Empower is normally present on permanents and legends.
     * ```
     *
     * La règle borne l'état au **Board**, dont la Base fait partie (107) — et la 827.1.a met
     * `[Empower]` sur les permanents, c'est-à-dire là où ils sont le plus souvent posés. Le servir
     * au seul Battlefield ferait donc un écran muet sur le cas le plus fréquent, exactement le
     * défaut que `#might-a-la-base` a coûté une fois.
     *
     * <a id="le-buff-manque-ici"></a>
     * **`buffed`, `buffs` et `damage` sont servis ici comme à la garnison** : la Base et le Battlefield
     * lisent la même source (`RiftboundUnitState` `#une-seule-source`, task-177), donc une unité
     * buffée ou blessée à sa Base se décrit comme ailleurs.
     *
     * <a id="might-a-la-base"></a>
     * ## La Might servie ici était l'IMPRIMÉE, et c'était faux — trouvé par la task-30
     *
     * `RiftboundHandView::describe()` lit le corpus, donc la `might` qu'il pose est celle de la
     * **carte** ; c'est exact en main (711 — un objet hors du Board porte sa Might imprimée) et ça
     * ne l'est plus dès qu'un objet est **sur le Board**. `RiftboundBattlefieldView` `#might`
     * l'écrase pour cette raison depuis la task-23 ; la Base ne l'écrasait pas, et personne ne
     * l'avait vu parce qu'il fallait, pour s'en apercevoir, une unité **à sa Base** dont la Might
     * courante diffère de l'imprimée.
     *
     * Le défaut est donc plus vieux que la task-30 : un `+2 [M] this turn` (479.4, task-23
     * tranche 2) ou un compteur de Buff (703, tranche 3) posés sur une unité de Base produisaient
     * déjà un écran qui affiche 3 là où le Cleanup compare 5. Ce qui a changé est qu'un Equipment
     * **rend le cas fréquent** — une unité s'équipe le plus souvent chez elle avant de marcher.
     *
     * `null` reste `null` pour tout ce qui n'est pas une Unit (`UnitMight` `#null`), donc une rune
     * et un gear gardent la réponse qu'ils avaient : la question ne se pose pas pour eux.
     *
     * **435.1.b / 719.3 — ce que la Base montre, sans les cartes ATTACHÉES.**
     *
     * <a id="attaches-a-la-base"></a>
     * Une unité peut entrer à sa Base (355.2.a.1) et y être équipée : la 719.3 met alors le gear
     * **à la même Location**, donc il est dans cette zone. La 435.1.b le décrit posé **sous** son
     * porteur (« *nothing else from the card or cards Attached* » n'est visible), donc le rendre à
     * plat dessinerait deux cartes côte à côte là où il n'y en a qu'une.
     *
     * C'est le geste que `RiftboundBattlefieldView` `#attachments` fait pour la garnison, appliqué
     * à la seconde Location du Board — et il vaut **aussi pour les runes** sans qu'il y ait de cas
     * à écrire : `isRune()` classe ce qui reste, donc une rune attachée (rien n'en attache
     * aujourd'hui) sortirait de la liste par la même ligne.
     *
     * @param list<CardInstance> $instances
     *
     * @return list<CardInstance>
     */
    private function topMostOnly(array $instances): array
    {
        return array_values(array_filter(
            $instances,
            static fn (CardInstance $card): bool => $card->attachedToInstanceId() === null,
        ));
    }

    /**
     * @param list<CardInstance> $instances
     *
     * @return list<array<string, mixed>>
     */
    private function describe(array $instances, Boardgame $board): array
    {
        $described = $this->cards->describe($instances);

        foreach ($described as $position => $card) {
            // 185 / 440.2 — un jeton synthétique sert les types de sa création (`#un-jeton-sur-le-plateau`).
            $described[$position]['types'] = self::typesOf($card, $instances[$position]);
            // L'état épuisé vit sur l'instance et non sur la carte : 416.1.a parle de CETTE
            // rune-ci. Les deux listes sont dans le même ordre, ce que `describe()` garantit en
            // décrivant position par position.
            $described[$position]['exhausted'] = $instances[$position]->isExhausted();
            $described[$position]['instanceId'] = $instances[$position]->instanceId;
            // 142.4.b / 475-482 — la Might COURANTE et jamais l'imprimée (`#might-a-la-base`).
            $described[$position]['might'] = $this->might->of($board, $instances[$position]);
            // 442.1.a / 442.2 — le statut Empowered, servi ICI AUSSI (`#empowered-a-la-base`).
            $described[$position]['empowered'] = $instances[$position]->isEmpowered();
            // 424.1.a / 124.2 — le statut Stunned, servi ICI AUSSI (`#stunned-a-la-base`).
            $described[$position]['stunned'] = $instances[$position]->isStunned();
            // 718 / 719 — ce qui lui est attaché, décrit (`#attaches-a-la-base`). Toujours servi,
            // `[]` compris : ici « rien n'est attaché » et « la question ne se pose pas » sont la
            // même chose, comme pour `chain.items[].suspended`.
            $described[$position]['attachments'] = $this->describeAttachments($board, $instances[$position]);
            // task-177 — les clefs d'UNITÉ, posées sur une Unit seule (`might` non nulle) : une rune
            // ou un gear n'a ni dégâts ni Might à expliquer (`RiftboundUnitState` `#une-seule-source`).
            // C'est ce qui ferme `#le-buff-manque-ici`.
            if ($described[$position]['might'] !== null) {
                $described[$position] = [
                    ...$described[$position],
                    ...$this->state->of($board, $instances[$position], $described[$position]['might'], $described[$position]['attachments']),
                ];
            }

            // 204.3.a / 430.2 (task-171) — « *Pay any amount of Energy to [Add] that much* »
            // (`RiftboundActivatedAdds` `#un-montant-choisi`) : la ressource ajoutée par Energy
            // payée, et le plus grand montant que le pool de son contrôleur paie maintenant. ABSENTE
            // partout ailleurs ; la carte n'entre pas dans `adds` — elle ne s'épuise pas sans payer,
            // donc ni le paiement d'une carte ni l'annulation ne la lisent.
            $anyAmount = $this->isRune($card) ? null : $this->adds->anyAmountForCard((string) $card['cardId']);
            if ($anyAmount !== null) {
                $described[$position]['addsAnyAmount'] = [
                    'resource' => $anyAmount->resource,
                    'domain' => $anyAmount->domain,
                    'max' => $board->player($instances[$position]->controllerIndex())->energy(),
                ];
            }

            $adds = $this->addsOf($card, $board, $instances[$position]->controllerIndex(), $instances[$position]);
            if ($adds !== null) {
                // Servi à l'écran autant qu'au moteur : une carte qui donne du Power Chaos doit
                // pouvoir le dire avant qu'on clique dessus.
                $described[$position]['adds'] = [
                    'resource' => $adds->resource,
                    'domain' => $adds->domain,
                    'amount' => $adds->amount,
                    // 377.2.b — la BORNE d'usage, en identifiants et jamais en phrase (task-104).
                    // ABSENTE quand la ressource est librement dépensable, ce que le pool a
                    // toujours été : une clef posée à `null` se lirait « on a regardé » sur les
                    // 99 % de cartes qui ne bornent rien.
                    ...($adds->purpose === null ? [] : ['purpose' => $adds->purpose->jsonSerialize()]),
                    // 430.5 — ABSENTE quand rien ne l'accompagne (`AddAbility` `#deux-ressources`).
                    ...($adds->energyAlongside === 0 ? [] : ['energyAlongside' => $adds->energyAlongside]),
                ];
            }
        }

        return $described;
    }
}
