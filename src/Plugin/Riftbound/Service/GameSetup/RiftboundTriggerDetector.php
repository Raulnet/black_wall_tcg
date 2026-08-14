<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;

/**
 * **Le moteur détecte, personne ne décide** (§50, 383.3) — ce qui vient de se produire, croisé avec
 * ce que le plateau écoute, donne les capacités qui partent.
 *
 * <a id="jamais-demande"></a>
 * ## Ni le front ni l'IA ne déclenchent quoi que ce soit
 *
 * C'est la contrainte RFT de §50, et elle se lit dans la signature : cette classe prend un plateau
 * et rend ce qui est parti. Aucun identifiant d'action, aucune ligne de `session_decisions` — un
 * déclenchement n'est pas une décision, personne n'a choisi, et `alternatives` y serait vide.
 * `.agent/database.md` refuse déjà d'y consigner les tâches imposées, pour exactement ce motif.
 *
 * <a id="quand"></a>
 * ## Quand elle tourne, et pourquoi pas plus tôt
 *
 * **Après le travail d'un pas, avant son snapshot.** Les deux moitiés comptent :
 *
 * - *après le travail* — 383.2.c : « *The Condition of a Trigger is evaluated **after** a
 *   potentially inciting event has been processed* », et la 383.4.a.2 le dit encore plus
 *   précisément pour une Play Effect (« *after the Permanent these effects correspond to is
 *   finalized and **enters the board*** »). Détecter à l'intérieur de la résolution violerait
 *   l'atomicité de §52 (`EffectExecutor` `#atomique`) ;
 * - *avant le snapshot* — la file d'événements n'est **jamais sérialisée** (`Boardgame` `#transitoire`),
 *   donc un événement qui traverserait un snapshot serait un événement perdu. L'item de Chain que
 *   la détection pose, lui, est bien dans l'état : c'est la trace, et la seule.
 *
 * <a id="ou"></a>
 * ## Où l'on cherche des oreilles
 *
 * Les **Game Objects durables** (107) : la Base de chaque joueur, sa Legend Zone, et les
 * battlefields. Pas la main (une carte en main n'a aucune capacité active), pas le Trash, pas la
 * Champion Zone — la 383.2.c.1 fait bien dépendre l'écoute de la zone où la capacité est active, et
 * aucune capacité déclenchée exécutable du corpus n'est active depuis ces deux zones-là. Les y
 * ajouter demanderait de savoir *depuis quelle zone* une capacité écoute, ce que l'artefact ne dit
 * pas encore.
 *
 * <a id="ordre"></a>
 * ## L'ordre des départs, et l'écart assumé
 *
 * 383.3.d.1 donne l'ordre **entre joueurs** : « *starting with the Turn Player and proceeding in
 * Turn Order* ». C'est une dérivation, elle est écrite ici.
 *
 * 383.3.d donne l'autre moitié **au joueur** : « *the player that controls the Abilities selects
 * the order to place them on the Chain* ». Ce moteur ne la lui demande pas — il ordonne par la
 * lecture des zones, puis par le rang de la capacité, puis par l'ordre d'émission. **C'est un écart
 * nommé, pas un oubli** : le producteur qui le fermerait est `AwaitingKind::OrderTriggers`, écarté
 * en roadmap avec ce qui le débloque, et il ne devient observable qu'à partir de deux capacités
 * d'un **même** siège faisant des choses différentes — ce qu'aucune partie de cette tranche ne
 * produit, la liste des capacités exécutables du corpus tenant en quatre cartes.
 */
final readonly class RiftboundTriggerDetector
{
    public function __construct(
        private RiftboundEffectCompiler $effects,
        private RiftboundHandView $cards,
    ) {
    }

    /**
     * Draine ce qui vient de se produire et pose sur la Chain les capacités qui partent (383.3).
     *
     * @return list<array{cardId: string, instanceId: string, seatIndex: int, abilityIndex: int, event: string}>
     *         ce qui est parti, dans l'ordre où la Chain l'a reçu — la narration d'un pas, jamais
     *         une action rejouable
     */
    public function detect(Boardgame $board): array
    {
        $events = $board->drainEvents();
        if ($events === []) {
            return [];
        }

        $triggered = [];

        foreach ($this->sources($board, $events) as $source) {
            foreach ($this->effects->listeners($source['cardId']) as $listener) {
                foreach ($events as $event) {
                    if (!$this->matches($board, $source, $listener, $event)) {
                        continue;
                    }

                    $board->pushChainItem(new ChainItem(
                        instanceId: $source['instanceId'],
                        controllerIndex: $source['controllerIndex'],
                        kind: ChainItemKind::Ability,
                        sourceAbilityIndex: $listener->abilityIndex,
                    ));

                    $triggered[] = [
                        'cardId' => $source['cardId'],
                        'instanceId' => $source['instanceId'],
                        'seatIndex' => $source['controllerIndex'],
                        'abilityIndex' => $listener->abilityIndex,
                        'event' => $event->event->value,
                    ];
                }
            }
        }

        return $triggered;
    }

    /**
     * **La condition est-elle remplie** (383.2) — l'événement, le siège, puis le sujet.
     *
     * @param array{instanceId: string, cardId: string, controllerIndex: int} $source
     */
    private function matches(
        Boardgame $board,
        array $source,
        TriggerListener $listener,
        EmittedEvent $event,
    ): bool {
        if (!$listener->listensTo($event->event)) {
            return false;
        }

        // 383 — le fait doit être arrivé **au contrôleur** de cette capacité. Deux rôles passent le
        // compilateur (`RiftboundEffectCompiler` `#role-self`) et se comparent ici de la MÊME façon,
        // ce qui est la condition à laquelle le second est accepté : `role: self` n'est admis
        // qu'accolé à `object: self`, où « c'est arrivé à moi » implique « c'est arrivé à mon
        // contrôleur », et c'est `requiresTheSource()` ci-dessous qui porte la moitié « à moi ».
        if (!in_array($listener->role, RiftboundEffectCompiler::MATCHABLE_ROLES, true)
            || $source['controllerIndex'] !== $event->seatIndex) {
            return false;
        }

        // 383.4.a / 359.3.f.1 — « me » et « here » se comparent tous deux à l'objet auquel le fait
        // est arrivé (`TriggerListener` `#source`). C'est LE contrôle qui empêche `Cloud Drake` de
        // repartir à chaque carte jouée, et `Grove of the God-Willow` de partir deux fois.
        if ($listener->requiresTheSource() && $event->sourceInstanceId !== $source['instanceId']) {
            return false;
        }

        return !$listener->filtersTheObject() || $this->passesFilter($board, $listener, $event);
    }

    /**
     * Le sujet filtré, évalué sur **ce à quoi** l'événement est arrivé.
     *
     * <a id="introuvable"></a>
     * **Un objet qu'on ne sait pas décrire ne déclenche pas**, et c'est la 359.3.e.6 sous une autre
     * forme : une instruction qu'on ne peut pas suivre est ignorée. Deux cas y mènent — un
     * événement sans objet, et une carte que le corpus ne connaît pas (les artefacts sont
     * gitignorés). Faire partir la capacité « dans le doute » serait affirmer que le filtre est
     * satisfait, ce que rien ne dit.
     */
    private function passesFilter(Boardgame $board, TriggerListener $listener, EmittedEvent $event): bool
    {
        if ($event->sourceInstanceId === null) {
            return false;
        }

        $instance = $board->findCard($event->sourceInstanceId);
        if ($instance === null) {
            return false;
        }

        $described = $this->cards->describe([$instance])[0] ?? null;
        if ($described === null || ($described['types'] ?? []) === []) {
            // Aucune classification : la carte n'a pas été résolue dans le corpus (`#introuvable`).
            return false;
        }

        /** @var list<string> $types */
        $types = $described['types'];
        if ($listener->cardTypeIds !== [] && array_intersect($listener->cardTypeIds, $types) === []) {
            return false;
        }

        foreach ($listener->statFloors as $stat => $floor) {
            if ($this->printedCost($described, $stat) < $floor) {
                return false;
            }
        }

        return true;
    }

    /**
     * Le coût **imprimé** que le filtre compare (383, `RiftboundEffectCompiler` `#filtre`).
     *
     * `null` vaut zéro, et c'est la lecture du corpus et non un défaut : une carte sans Power
     * imprimé en coûte zéro, ce qu'aucun « *or more* » d'un seuil positif ne satisfait.
     *
     * @param array<string, mixed> $described
     */
    private function printedCost(array $described, string $stat): int
    {
        $key = $stat === 'power_cost' ? 'power' : 'energy';

        return is_int($described[$key] ?? null) ? $described[$key] : 0;
    }

    /**
     * Les Game Objects durables qui peuvent écouter, **dans l'ordre de la 383.3.d.1**.
     *
     * Voir `#ou` pour les zones retenues et `#ordre` pour ce que cet ordre doit à la règle et ce
     * qu'il lui prend.
     *
     * @param list<EmittedEvent> $events
     *
     * @return list<array{instanceId: string, cardId: string, controllerIndex: int}>
     */
    private function sources(Boardgame $board, array $events): array
    {
        $seats = count($board->players());
        $turnPlayer = $board->turnPlayerIndex();

        $departed = $this->departed($board, $events);
        $sources = [];
        // 383.3.d.1 — « starting with the Turn Player and proceeding in Turn Order ». La distance
        // est dérivée plutôt que stockée : l'ordre du tour EST celui des index de siège.
        for ($distance = 0; $distance < $seats; $distance++) {
            $seat = ($turnPlayer + $distance) % $seats;
            $player = $board->player($seat);

            // Les objets qui viennent de quitter leur zone d'écoute (`#look-back`) : dans l'ordre
            // du tour comme tous les autres, et avant les survivants de ce siège parce qu'ils y
            // étaient encore quand le fait s'est produit.
            foreach ($departed as $source) {
                if ($source['controllerIndex'] === $seat) {
                    $sources[] = $source;
                }
            }

            foreach ([$player->base, $player->legendZone] as $zone) {
                foreach ($zone->cards() as $card) {
                    $sources[] = $this->source($card, $seat);
                }
            }

            // 190.2.b — « Controlled by no one » est un état légal, et un battlefield dans cet
            // état ne peut satisfaire aucun `role: controller` : la boucle par siège l'exclut
            // d'elle-même, ce qui est voulu et non un effet de bord.
            foreach ($board->battlefields() as $battlefield) {
                if ($battlefield->controllerIndex() === $seat) {
                    $sources[] = $this->source($battlefield->card, $seat);
                }
            }
        }

        return $sources;
    }

    /**
     * **Les oreilles que le fait a emportées** (808.1.d.3) — les objets qu'un événement nomme et
     * qui ne sont plus dans une zone d'écoute quand on le lit.
     *
     * <a id="look-back"></a>
     * ## Pourquoi c'est nécessaire, et pourquoi c'est étroit
     *
     * Un Deathknell écoute la mort de **sa propre carte**. Quand ce détecteur tourne — après le
     * travail d'un pas, avant son snapshot (`#quand`) — cette carte est déjà au Trash : la boucle
     * de `sources()` ne la trouve plus, et la capacité ne partirait jamais. La règle a prévu
     * exactement ce décalage :
     *
     * ```
     * 808.1.d.3. Before the card is moved to the Trash, note its location, its attributes, and any
     *            other details related to the effect of its triggered ability to process the
     *            trigger after it has been Finalized.
     * ```
     *
     * La note, ici, est l'événement lui-même : `Cleanup::deathTriggers()` l'émet **avant** le Kill
     * (323.4 avant 323.5), et il porte l'`instanceId` de l'objet mort.
     *
     * **`GameEvent::looksBack()` est ce qui garde la porte étroite**, et ce n'est pas une précaution
     * de style. Rattraper en bloc tous les objets nommés par un événement ferait écouter un **sort**
     * à son propre `card_played` depuis la Chain, où la 383.4.a ne le met pas — cette règle ne parle
     * que de permanents entrés sur le Board. Seule la mort regarde en arrière, parce que seule elle
     * a une capacité qui était active sur le Board à l'instant du fait.
     *
     * **Ce n'est pas « le Trash écoute »**, et la distinction est celle que `.agent/roadmap.md`
     * garde ouverte : une capacité **active depuis le Trash** (`Immortal Phoenix`, 383.2.c.1) est un
     * autre chantier, qui demande de savoir *depuis quelle zone* une capacité écoute. Ici on ne
     * rattrape qu'un objet dont l'événement dit qu'il vient d'en partir.
     *
     * @param list<EmittedEvent> $events
     *
     * @return list<array{instanceId: string, cardId: string, controllerIndex: int}>
     */
    private function departed(Boardgame $board, array $events): array
    {
        $departed = [];
        $seen = [];

        foreach ($events as $event) {
            $instanceId = $event->sourceInstanceId;
            if (!$event->event->looksBack() || $instanceId === null || isset($seen[$instanceId])) {
                continue;
            }

            $card = $board->findCard($instanceId);
            if ($card === null) {
                continue;
            }

            $seen[$instanceId] = true;
            // Le siège de l'événement et non le contrôleur courant de la carte : la 124 fait de
            // l'objet au Trash un NOUVEL objet, dont le contrôleur ne veut plus rien dire. Ce que
            // la 808.1.d.3 demande de noter est l'état d'avant, et l'événement le porte.
            $departed[] = $this->source($card, $event->seatIndex);
        }

        return $departed;
    }

    /**
     * @return array{instanceId: string, cardId: string, controllerIndex: int}
     */
    private function source(CardInstance $card, int $controllerIndex): array
    {
        return [
            'instanceId' => $card->instanceId,
            'cardId' => $card->cardId,
            'controllerIndex' => $controllerIndex,
        ];
    }
}
