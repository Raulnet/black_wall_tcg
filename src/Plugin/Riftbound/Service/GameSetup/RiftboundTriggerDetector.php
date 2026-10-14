<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Ast\Grammar\TriggerSubject;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Delayed\DelayedAbility;
use App\Plugin\Riftbound\Game\Delayed\DelayedQuantifier;
use App\Plugin\Riftbound\Game\Delayed\DelayedWindow;
use App\Plugin\Riftbound\Game\Effect\Condition\EventLocatedPredicate;
use App\Plugin\Riftbound\Game\Effect\DelayedInstruction;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\PermissionGrants;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\TextCopies;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\EventIdentity;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Trigger\PendingTrigger;
use App\Plugin\Riftbound\Game\Trigger\PendingTriggers;
use App\Plugin\Riftbound\Game\Trigger\TriggerDesignation;
use App\Plugin\Riftbound\Game\ZoneId;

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
 * <a id="la-garnison-ecoute"></a>
 * ## ⚠️ « et les battlefields » ne voulait dire que LE CARTON, et c'était un défaut (task-39)
 *
 * Le paragraphe ci-dessus est vrai depuis la task-04 et son implémentation ne l'était qu'à moitié :
 * la boucle ne prenait que `$battlefield->card`, c'est-à-dire le **lieu**, et jamais les unités qui
 * s'y trouvent. Une unité qui marche sur un Battlefield quitte donc `$player->base` et **cesse
 * d'écouter** — alors que la 141.1.a.1 en fait l'une des deux Locations d'une unité sur le Board et
 * que la 107.1.d y met le Board tout entier.
 *
 * **Personne ne pouvait le voir avant le 2026-08-25** : les cinq écoutantes du corpus écoutaient
 * `card_played`, `held` et `permanent_killed` — trois faits qu'aucune ne pouvait recevoir *depuis*
 * un Battlefield. `move_completed` (455, task-37) est le premier événement dont l'objet est, par
 * définition, une unité qui vient d'arriver là ; `Traveling Merchant` est la première carte à
 * l'écouter, et sa capacité ne partait pas.
 *
 * **La garnison est lue par SON contrôleur et non par celui du lieu.** La 141.1.a.1 met les unités
 * des deux joueurs au même endroit et la 189 fait du contrôle une propriété de l'objet, donc lire
 * la garnison sous le siège qui contrôle le Battlefield ferait écouter une unité pour le compte de
 * son adversaire — et taire celles d'un lieu que personne ne contrôle (190.2.b), qui est le cas le
 * plus fréquent.
 *
 * <a id="ordre"></a>
 * ## L'ordre des départs, et l'écart assumé
 *
 * 383.3.d.1 donne l'ordre **entre joueurs** : « *starting with the Turn Player and proceeding in
 * Turn Order* ». C'est une dérivation, elle est écrite ici.
 *
 * 383.3.d donne l'autre moitié **au joueur** : « *the player that controls the Abilities selects
 * the order to place them on the Chain* ».
 *
 * <a id="l-ecart-est-ferme"></a>
 * **⚠️ L'ÉCART EST FERMÉ LE 2026-08-26 (task-40, tranche 2b), et il l'est par une SÉPARATION.**
 * Ce docblock écrivait « *ce moteur ne la lui demande pas — il ordonne par la lecture des zones,
 * puis par le rang de la capacité, puis par l'ordre d'émission* », et nommait
 * `AwaitingKind::OrderTriggers` comme le producteur qui le fermerait. Il est écrit.
 *
 * Ce qu'il a fallu n'était pas un tri mais un **instant** : détecter et placer étaient un seul
 * geste, donc il n'existait aucun moment où une capacité soit partie sans être sur la Chain — et
 * c'est exactement ce moment que la 383.3.d décrit. `collect()` rend ce qui est parti, `place()`
 * pose ce qui n'a rien à choisir et **s'arrête** devant un lot de plusieurs, `resume()` reprend
 * quand le siège a répondu.
 *
 * **L'ordre d'avant n'a pas disparu, il est devenu un DÉFAUT nommé** : c'est celui de la file que
 * `collect()` rend, donc celui que la politique d'aveu reprend (`OfferOrderPolicy` `#aveu`) et que
 * l'offre présente en premier. Ce qui change est qu'un joueur peut désormais en choisir un autre.
 */
final readonly class RiftboundTriggerDetector
{
    /** 710 / 711 — « *Mighty* » (`SubjectCondition` `#mighty`) : la couche 0 suffit à le construire. */
    private LayersResolver $layers;

    public function __construct(
        private RiftboundEffectCompiler $effects,
        private RiftboundHandView $cards,
        private KeywordsResolver $keywords,
        private PrintedCharacteristics $printed,
    ) {
        $this->layers = new LayersResolver($printed);
    }

    /**
     * Draine ce qui vient de se produire et pose sur la Chain les capacités qui partent (383.3).
     *
     * @return list<array{cardId: string, instanceId: string, seatIndex: int, abilityIndex: int|null, event: string}>
     *         ce qui est parti, dans l'ordre où la Chain l'a reçu — la narration d'un pas, jamais
     *         une action rejouable
     */
    public function detect(Boardgame $board): array
    {
        // 383.3.d — **on ne pose rien par-dessus une question d'ordre ouverte** : un lot qui attend
        // son ordre garde sa place, et les faits neufs s'y AJOUTENT derrière. La file d'événements
        // n'est jamais sérialisée (`Boardgame` `#transitoire`), donc ce qui est drainé doit rester
        // quelque part — dans `pendingTriggers`, qui l'est.
        // <a id="pas-pendant-une-resolution"></a>
        // 321 (task-175) — « *while Chain Items are Resolving, a Cleanup cannot occur* » : ce qui part pendant
        // qu'une résolution est arrêtée sur une question ATTEND dans `pendingTriggers`, sérialisé, et
        // sera posé quand elle aura fini (`RiftboundAdvanceSession` `#les-declenchements-en-attente`).
        // Le poser sur la Chain la ferait reprendre sur le mauvais item — la Chain rend son dessus.
        // Mesuré : `Promising Future`, la déclenchée de pose de l'unité d'un siège pendant que l'autre
        // nomme sa case (`Jayce Aurora Blue 1` / `Garen Proving Grounds`, graine 11).
        //
        // **Ce qui attend n'est jamais écrasé** : les faits neufs s'AJOUTENT derrière (383.3.d.1), là
        // où drainer par-dessus un lot en attente d'ordre le perdrait (`Boardgame` `#transitoire`).
        $held = $board->pendingTriggers();
        $events = $board->drainEvents();
        $pending = new PendingTriggers([
            ...$held->triggers,
            ...($events === [] ? [] : $this->collect($board, $events)),
        ]);

        // 357 / 383.3 (task-185) — `Boardgame` `#une-carte-en-cours-de-jeu` : rien ne se pose par-dessus un
        // jeu que son contrôleur paie encore.
        if ($board->resolutionInProgress() || $held->awaitedSeat() !== null || $board->aCardIsBeingPlayed()) {
            $board->setPendingTriggers($pending);

            return [];
        }

        if ($pending->isEmpty()) {
            return [];
        }

        return $this->place($board, $pending);
    }

    /**
     * **Place ce qui peut l'être, et s'ARRÊTE devant un choix d'ordre** (383.3, 383.3.d).
     *
     * <a id="place"></a>
     * La boucle avance lot par lot, un lot étant les capacités **de tête** d'un même siège
     * (`PendingTriggers::leadingBatch()`) :
     *
     * - **une seule** — le siège n'a rien à choisir (383.3.d dit « *multiple Abilities* »), donc
     *   l'item est posé sans insérer de pas. C'est l'arbitrage de la 355.10.d.2 pour une cible
     *   unique et celui de la 445 quand le pool couvre, appliqué une troisième fois ;
     * - **plusieurs** — la 383.3.d donne l'ordre au joueur. Ce qui reste est **mis en attente sur
     *   le plateau** et la boucle s'arrête là : les capacités des sièges suivants restent dans la
     *   file, parce que la 383.3.d.1 les fait passer *après* et qu'un pas ne place rien au-delà de
     *   la question qu'il vient de poser.
     *
     * @param PendingTriggers $pending ce qui reste à placer, dans l'ordre de la 383.3.d.1
     *
     * @return list<array{cardId: string, instanceId: string, seatIndex: int, abilityIndex: int|null, event: string}>
     */
    public function place(Boardgame $board, PendingTriggers $pending, int $owed = 0): array
    {
        $placed = [];

        while (!$pending->isEmpty()) {
            // 383.3.d — on ne s'arrête que devant une question qui n'a PAS encore été posée.
            // `$owed` est ce qu'un siège vient d'ordonner : le réinterroger sur son propre lot
            // ferait boucler la partie sur la question qu'il vient de trancher (`#deja-repondu`).
            if ($owed === 0 && $pending->awaitedSeat() !== null) {
                break;
            }

            $trigger = $pending->triggers[0];
            $board->pushChainItem(new ChainItem(
                // 393 — `null` sur une capacité RETARDÉE, dont la source a quitté le plateau
                // ({@see ChainItem} `#sans-source`). Le contrôleur, lui, est celui de l'ENTRÉE.
                instanceId: $trigger->instanceId,
                controllerIndex: $trigger->seatIndex,
                kind: ChainItemKind::Ability,
                sourceAbilityIndex: $trigger->abilityIndex,
                sourceAbilitySection: $trigger->section,
                // 816.1.b — `null` pour tout ce qui se lit dans un artefact (`#temporary-synthetise`).
                sourceKeyword: $trigger->keyword,
                delayedAddress: $trigger->delayedAddress,
                delayedStepIndex: $trigger->delayedStepIndex,
                // task-98 — la charge utile du fait suit la capacité jusqu'à sa RÉSOLUTION
                // ({@see \App\Plugin\Riftbound\Game\Trigger\EventFacts} `#voyage`).
                facts: $trigger->facts,
                // schéma 1.52 — et son IDENTITÉ, recopiée telle quelle : ce que le fait ÉTAIT ne se
                // relit plus une fois la file drainée ({@see EventIdentity} `#a-cote-des-nombres`).
                identity: $trigger->identity,
                // 479.3.a (task-169) — le TEXTE d'une capacité accordée (`AbilitySection` `#accordee`).
                borrowedCardId: $trigger->borrowedCardId,
                // 393 (task-209) — l'IDENTITÉ d'une capacité retardée (`ChainItem` `#lidentite-dun-retarde`).
                delayedId: $trigger->delayedId,
            ));

            $placed[] = [
                // 393 — la narration nomme la CARTE qui a créé l'attente, que la recette porte :
                // un item retardé n'a pas d'instance, mais son `cardId` est connu.
                'cardId' => $trigger->instanceId === null
                    ? (string) $trigger->delayedAddress?->cardId
                    : $this->cardIdOf($board, $trigger->instanceId),
                'instanceId' => $trigger->instanceId ?? '',
                'seatIndex' => $trigger->seatIndex,
                'abilityIndex' => $trigger->abilityIndex,
                'event' => $trigger->event,
            ];

            $pending = $pending->withoutFirst();
            $owed = max(0, $owed - 1);
        }

        $board->setPendingTriggers($pending);

        return $placed;
    }

    /**
     * **383.3.d — le siège répond, et la pose REPREND là où elle s'était arrêtée.**
     *
     * `$order` est une permutation des rangs du lot de tête, vérifiée par celui qui l'a offerte
     * (`PendingTriggers::reordered()` `#une-permutation-et-rien-d-autre`). La reprise réordonne, et
     * `place()` reprend sa boucle — donc le siège **suivant** peut être interrogé à son tour sans
     * qu'une ligne soit écrite pour ça.
     *
     * @param list<int> $order
     *
     * @return list<array{cardId: string, instanceId: string, seatIndex: int, abilityIndex: int|null, event: string}>
     */
    public function resume(Boardgame $board, array $order): array
    {
        $pending = $board->pendingTriggers()->reordered($order);

        // <a id="deja-repondu"></a>
        // Le lot que le siège vient d'ordonner est placé **en entier**, et c'est ce que `$owed`
        // porte : sans lui, `place()` retrouverait un lot de plusieurs à la tête de la file et
        // reposerait la question à laquelle on vient de répondre — une partie qui tourne en rond
        // sur son propre choix, et le seul défaut que cette tranche pouvait produire.
        return $this->place($board, $pending, count($pending->leadingBatch()));
    }

    /**
     * **Ce qui est PARTI, dans l'ordre de la 383.3.d.1** — la détection seule, sans la pose.
     *
     * <a id="detecter-nest-plus-placer"></a>
     * Les deux gestes étaient un seul jusqu'à la task-40, et c'est la 383.3.d qui les a séparés :
     * elle décrit un instant — « *the player … selects the order to place them on the Chain* » —
     * qui n'existe qu'entre les deux. Ce que cette méthode rend est donc une **file de capacités
     * parties**, et la Chain n'a encore rien reçu.
     *
     * @param list<EmittedEvent> $events
     *
     * @return list<PendingTrigger>
     */
    private function collect(Boardgame $board, array $events): array
    {
        $triggered = [];

        foreach ($this->sources($board, $events) as $source) {
            // 136.2.b / 718.3 — un objet ATTACHÉ écoute par sa section 136 et **jamais** par son
            // Rules Text, que la 135.4 rend Inactive pendant ce temps. Les deux listes ne
            // s'additionnent donc pas : c'est l'attache qui dit laquelle est active
            // (`#lecoute-dun-attache`).
            $section = $source['section'];
            $listeners = $section === AbilitySection::EffectText
                ? $this->effects->effectTextListeners($source['cardId'])
                : $this->effects->listeners($source['cardId']);
            $heard = array_map(
                static fn (TriggerListener $listener): array => [$listener, $section, null],
                $listeners,
            );

            // <a id="accordee"></a>
            // 479.3.a (task-169) — les capacités ACCORDÉES à cet objet par un effet actif (`Relentless
            // Pursuit`) écoutent comme les siennes, leur texte relu sur la carte qui les accorde
            // (`AbilitySection` `#accordee`).
            foreach ($board->activeEffects() as $effect) {
                if ($effect->operation !== ModifierOperation::GrantAbility
                    || $effect->targetInstanceId !== $source['instanceId']
                    || $effect->grantedCardId === null || $effect->grantedIndex === null
                ) {
                    continue;
                }

                foreach ($this->effects->grantedListeners($effect->grantedCardId, $effect->grantedIndex) as $granted) {
                    $heard[] = [$granted, AbilitySection::Granted, $effect->grantedCardId];
                }
            }

            foreach ($heard as [$listener, $section, $borrowedCardId]) {
                // 385.2 — une capacité qui se décrit depuis le Trash n'écoute que là, et les autres
                // jamais de là (`TriggerListener` `#depuis-le-trash`).
                if ($listener->listensFromTrash !== ($source['fromTrash'] ?? false)) {
                    continue;
                }

                /** @var array<string, array{event: EmittedEvent, objects: list<string|null>}> $lots `#un-acte` */
                $lots = [];

                foreach ($events as $position => $event) {
                    // 383.4.g.1 (task-159) — une activation n'est entendue que des sources qu'elle
                    // nomme (`EmittedEvent` `#une-activation`).
                    if ($event->activatedFor !== [] && !in_array($source['instanceId'], $event->activatedFor, true)) {
                        continue;
                    }

                    // 383.1 — **une fois par OBJET qui satisfait le sujet** (⚖️ n°1 de la task-80,
                    // option A) : « *when X happens* » compte des faits, et trois unités qui
                    // meurent d'un même Combat sont trois morts. `matches()` rend donc un COMPTE
                    // et non un booléen (`#un-par-objet`).
                    foreach ($this->matches($board, $source, $listener, $event) as $object) {
                        // <a id="un-acte"></a>
                        // 383.4.e.2.a (task-227) — un écouteur de GROUPE (`TriggerListener` `#un-sujet-de-groupe`)
                        // part une fois par ACTE : les objets des faits d'un même acte forment UN lot
                        // (`EventIdentity` `#le-lot`). Un fait qui ne déclare aucun acte est le sien.
                        if ($listener->group) {
                            $act = $event->act === null ? 'fact:' . $position : 'act:' . $event->act;
                            $lots[$act] ??= ['event' => $event, 'objects' => []];

                            if (!in_array($object, $lots[$act]['objects'], true)) {
                                $lots[$act]['objects'][] = $object;
                            }

                            continue;
                        }

                        $triggered = [...$triggered, ...$this->fire($board, $source, $listener, $section, $borrowedCardId, $event, $object)];
                    }
                }

                foreach ($lots as $lot) {
                    $objects = array_values(array_filter($lot['objects'], is_string(...)));
                    $triggered = [...$triggered, ...$this->fire(
                        $board,
                        $source,
                        $listener,
                        $section,
                        $borrowedCardId,
                        $lot['event'],
                        $lot['objects'][0] ?? null,
                        count($objects) > 1 ? $objects : [],
                    )];
                }
            }
        }

        foreach ($this->synthesized($board, $events) as $trigger) {
            $triggered[] = $trigger;
        }

        // 383.3.d.1 — **après** les sources du Board, parce que l'ordre de cette file EST l'ordre de
        // pose et qu'une capacité retardée n'a pas de place antérieure à revendiquer. Une activation
        // (383.4.g.1) n'atteint aucune retardée : ce ne sont pas des capacités des unités d'ici.
        $real = array_values(array_filter($events, static fn (EmittedEvent $event): bool => $event->activatedFor === []));

        foreach ($this->delayed($board, $real) as $trigger) {
            $triggered[] = $trigger;
        }

        return $triggered;
    }

    /**
     * **Une capacité part** (383.1) : le rang par tour, l'item, ses copies de texte et ses amplifications — pour UN
     * objet du fait, ou pour le LOT d'un acte quand l'écouteur est de groupe (`#un-acte`).
     *
     * @param array{instanceId: string, cardId: string, controllerIndex: int, section: AbilitySection, fromTrash?: bool, copies?: int} $source
     * @param list<string> $lot
     *
     * @return list<PendingTrigger>
     */
    private function fire(
        Boardgame $board,
        array $source,
        TriggerListener $listener,
        AbilitySection $section,
        ?string $borrowedCardId,
        EmittedEvent $event,
        ?string $object,
        array $lot = [],
    ): array {
        $fired = [];

        // 383.3.e.1 (task-184) — « *Once each turn* » : déjà accomplie autant de fois
        // que la carte le permet, elle ne part pas ; sinon elle est notée à son départ
        // (`TriggerListener` `#n-fois-par-tour`).
        if ($listener->perTurn !== null) {
            if ($board->turnLedger()->abilityUses($source['instanceId'], $listener->abilityIndex) >= $listener->perTurn) {
                return [];
            }

            // 383.3.e.2.a (task-232) — un « *you may* » en tête s'inscrit à l'acceptation (`TriggerListener`
            // `#a-lacceptation`).
            if (!$listener->countedOnAcceptance) {
                $board->turnLedger()->recordAbilityUse($source['instanceId'], $listener->abilityIndex);
            }
        }

        $trigger = new PendingTrigger(
            instanceId: $source['instanceId'],
            // 190.6.c (task-187) — le joueur que la capacité d'un Battlefield nomme
            // pour choisir la CONTRÔLE, quel que soit le contrôleur du lieu
            // (`TriggerListener` `#la-190-6-c`).
            seatIndex: $listener->controlledByPlayerOfEvent && $this->isABattlefield($board, $source['instanceId'])
                ? $event->seatIndex
                : $source['controllerIndex'],
            abilityIndex: $listener->abilityIndex,
            section: $section,
            event: $event->event->value,
            // 812.3 — « *whether or not a card has Legion … may be checked or
            // referenced* » : l'item porte le mot-clef qui l'a écrit, ce que `hunt`
            // et `vision` disent déjà de leur côté. Il porte AUSSI son rang, et
            // c'est la différence avec les cinq mots-clefs synthétisés — la
            // capacité est dans l'artefact, donc c'est le rang qui la compile
            // ({@see \App\Plugin\Riftbound\Game\Layers\TriggeredKeyword}
            // `#ecrite-sur-la-carte`).
            keyword: $listener->requiresLegion ? TriggeredKeyword::Legion : null,
            // task-98 — la CHARGE UTILE du fait voyage avec la capacité : une
            // condition d'effet (« *if you assigned 3 or more* ») se lit à la
            // RÉSOLUTION (359.3.e) et le fait, lui, ne se relit plus
            // ({@see EventFacts} `#voyage`).
            facts: $event->facts,
            // schéma 1.52 — l'IDENTITÉ du fait à côté de ses nombres : le siège qui
            // l'a produit (412.1) et l'objet RETENU par le sujet (383.4.a). Les deux
            // voyagent pour la même raison que `facts` — le fait ne se relit plus à
            // la résolution ({@see EventIdentity} `#a-cote-des-nombres`).
            identity: new EventIdentity($event->seatIndex, $object, $lot),
            borrowedCardId: $borrowedCardId,
        );

        // <a id="le-texte-deux-fois"></a>
        // 136.2.c / 808.2 (task-190) — un porteur qui a son texte N fois a N fois
        // cette capacité, et chacune part (`TextCopies` `#la-source-unique`). Les N
        // items sont identiques ; leur ordre (383.3.d) est demandé comme celui des
        // départs d'un amplificateur, que ce détecteur posait déjà à l'identique. Seul le Rules Text du porteur est copié — un Effect Text, une capacité
        // accordée et une écoute depuis le Trash partent une fois.
        $copies = $section === AbilitySection::RulesText ? ($source['copies'] ?? 1) : 1;

        for ($copy = 0; $copy < $copies; ++$copy) {
            $fired[] = $trigger;

            // 383.1 — l'amplificateur ajoute des départs, et la copie suit
            // IMMÉDIATEMENT l'original : l'ordre de cette file est celui de la 383.3.d.1,
            // donc insérer ailleurs déplacerait la capacité d'un autre siège
            // (`#lamplificateur`).
            for ($extra = $this->amplifications($board, $trigger, $event); $extra > 0; --$extra) {
                $fired[] = $trigger;
            }
        }

        return $fired;
    }

    /**
     * <a id="les-retardees"></a>
     * **391.2 / 393 — les capacités RETARDÉES que le plateau porte, et qui partent.**
     *
     * ```
     * 393. Delayed Abilities are not associated with Units or Gear; they are created by other
     *      Abilities or Spells. As such they are executed when their condition and/or specified
     *      time occurs regardless of whether the source of the Delayed Ability is still on the
     *      board or not.
     * ```
     *
     * Elles ne passent par {@see self::sources()} ni par {@see self::synthesized()}, et ne
     * pouvaient pas : le premier balaie le **Board**, le second les objets qu'un mot-clef décore.
     * Une capacité retardée n'a de porteur nulle part — c'est la phrase même de la 393 —, donc son
     * énumération part de la liste que `Boardgame` porte pour cette raison exacte.
     *
     * <a id="rien-nest-stocke"></a>
     * **Aucun `listener` n'est stocké** : ce que chaque entrée écoute se **recompile** depuis sa
     * recette (`DelayedAbility` `#la-recette`), à chaque drain. « *On ne stocke que ce que rien ne
     * redérive* », et le coût est N entrées × M événements — N valant 0, 1 ou 2 au corpus, mesuré
     * plutôt que pré-optimisé.
     *
     * <a id="lentree-a-servi"></a>
     * **Une entrée `first` est consommée ICI et non à la pose**, et l'écart au cadrage est
     * délibéré : elle a servi au moment où elle produit une capacité partie, et la faire vivre
     * jusqu'à la pose obligerait le `PendingTrigger` à porter l'identifiant d'une entrée que la
     * réponse d'ordre (383.3.d) pourrait trouver disparue — les deux vérités que le ⚖️ n°2 refuse
     * pour le Chain Item. La 383.3.a.2 (« *considered to have not triggered* ») ne s'y applique
     * pas : cette capacité a bel et bien été déclenchée.
     *
     * @param list<EmittedEvent> $events
     *
     * @return list<PendingTrigger>
     */
    private function delayed(Boardgame $board, array $events): array
    {
        $triggered = [];

        foreach ($board->delayedAbilities() as $entry) {
            $instruction = $this->effects->delayedAt($entry->address, $entry->stepIndex);

            if ($instruction === null || !$instruction->isTrigger()) {
                continue;
            }

            // <a id="la-fenetre-liee"></a>
            // 391.5.a / 391.5.c.1 (task-185) — `DelayedWindow` `#tant-quelle-reste-bannie` : une entrée
            // liée dont l'objet n'est plus banni a fini sa fenêtre, et elle tombe sans partir.
            if ($entry->window === DelayedWindow::WhileTargetBanished
                && ($entry->targetInstanceId === null
                    || $board->findCard($entry->targetInstanceId)?->zone() !== ZoneId::Banishment)
            ) {
                $board->removeDelayedAbility($entry->id);

                continue;
            }

            $fired = 0;

            foreach ($events as $event) {
                if ($event->event !== $instruction->event) {
                    continue;
                }

                // 391.5 / 383.4.d.2.b (task-185) — « *When THEY hold* » (`DelayedInstruction`
                // `#par-un-adversaire`).
                if ($instruction->byAnOpponent && $event->seatIndex === $entry->controllerIndex) {
                    continue;
                }

                // 383.1 — **une fois par OBJET qui satisfait le sujet** (⚖️ n°1 de la task-80) :
                // trois morts sont trois faits. Un événement qui ne nomme aucun objet — une phase —
                // est un fait unique, ce que rend le `1` de la troisième branche.
                foreach ($this->delayedFirings($board, $entry, $instruction, $event) as $matched) {
                    // 391.2 (task-211) — « *the next N times* » ne part pas plus de N fois (`DelayedAbility` `#n-fois`).
                    if ($entry->remaining !== null && $fired >= $entry->remaining) {
                        break 2;
                    }

                    $triggered[] = new PendingTrigger(
                        instanceId: null,
                        seatIndex: $entry->controllerIndex,
                        abilityIndex: null,
                        section: $entry->address->section,
                        event: $event->event->value,
                        // 359.3.f.3.a / 359.3.f.3.b (task-209) — le lieu que la capacité génératrice a NOTÉ
                        // (`DelayedAbility` `#le-lieu-note`) voyage comme celui d'un fait : c'est lui que
                        // « *this battlefield* » nomme, et rien du plateau ne le redérive.
                        facts: $entry->notedLocation === null ? $event->facts : $event->facts->with(EventFact::At, $entry->notedLocation),
                        delayedAddress: $entry->address,
                        delayedStepIndex: $entry->stepIndex,
                        // 393 / schéma 1.52 — une capacité retardée n'a AUCUNE source sur le Board,
                        // donc l'objet que son effet vise ne se relit nulle part : il a été résolu à
                        // l'inscription et voyage sur l'entrée ({@see DelayedAbility}
                        // `#surveille-et-vise`). Le siège, lui, est celui du fait comme partout.
                        // 383.4.a (task-157) — une entrée qui DÉCRIT une population et ne vise rien
                        // (« *When any unit takes damage this turn, kill IT* », `Imperial Decree`)
                        // porte l'objet qui l'a fait partir : c'est lui que « *it* » nomme.
                        identity: new EventIdentity($event->seatIndex, $entry->targetInstanceId ?? $matched),
                        // 393 (task-209, schéma 1.94) — l'entrée NOMME l'item qu'elle fait partir.
                        delayedId: $entry->id,
                    );
                    ++$fired;
                }
            }

            if ($fired > 0 && $entry->remaining !== null) {
                $board->spendDelayedAbility($entry->id, $fired);
            } elseif ($fired > 0 && $instruction->quantifier === DelayedQuantifier::First) {
                $board->removeDelayedAbility($entry->id);
            }
        }

        return $triggered;
    }

    /**
     * **Combien de fois cette entrée part sur ce fait** (383.1, 383.4.a).
     *
     * Trois sujets et trois lectures, celles que {@see DelayedInstruction} tient : un objet NOMMÉ
     * (359.3.e.14, « *when **it** dies* ») — le fait le concerne ou non ; une population DÉCRITE
     * (355.9.b) — une fois par objet qu'elle admet ; **aucun objet** — le fait est une phase, et
     * c'est un fait unique.
     *
     * Une entrée par départ, portant l'objet admis quand la population en décrit un (`null`
     * sinon) — c'est lui que l'effet d'une entrée sans cible nomme (task-157).
     *
     * @return list<string|null>
     */
    private function delayedFirings(
        Boardgame $board,
        DelayedAbility $entry,
        DelayedInstruction $instruction,
        EmittedEvent $event,
    ): array {
        if ($instruction->bound) {
            return $event->concerns($entry->boundToInstanceId) ? [null] : [];
        }

        if ($instruction->applies === null) {
            return [null];
        }

        $firings = [];

        foreach ([$event->sourceInstanceId, ...$event->participantInstanceIds] as $instanceId) {
            $card = $instanceId === null ? null : $board->findCard($instanceId);

            if ($card !== null && $this->admitsDelayed($entry, $instruction->applies, $card)) {
                $firings[] = $card->instanceId;
            }
        }

        return $firings;
    }

    /**
     * **355.9.b / 740.1.a — cet objet est-il celui que l'entrée décrit ?**
     *
     * Le contrôleur est lu **relativement au contrôleur de l'entrée** (740.1.a), et jamais au siège
     * dont l'action a produit le fait : une unité amie peut être jouée pendant que l'adversaire agit.
     */
    private function admitsDelayed(
        DelayedAbility $entry,
        TargetRequirement $requirement,
        CardInstance $card,
    ): bool {
        foreach ($this->printed->cardTypesOf($card) as $type) {
            if ($requirement->admitsType($type)) {
                return $requirement->controller === null
                    || $requirement->controller->admits($entry->controllerIndex, $card->controllerIndex());
            }
        }

        return false;
    }

    /**
     * **816.1.c / 359.3.f.1 — le déclenchement de ce mot-clef est-il retiré à la Location du
     * permanent ?** (`LeBlanc, Everywhere at Once`, task-182) Vrai quand une unité du MÊME siège au
     * MÊME Battlefield porte la passive qui le retire (« *YOUR [Temporary] effects at MY battlefield* ») ;
     * un permanent en Base n'est à aucun Battlefield, et rien ne l'y retire.
     */
    private function suppressedHere(Boardgame $board, int $seat, CardInstance $permanent, TriggeredKeyword $keyword): bool
    {
        foreach ($board->battlefields() as $battlefield) {
            if ($battlefield->units->find($permanent->instanceId) === null) {
                continue;
            }

            foreach ($battlefield->unitsOf($seat) as $unit) {
                if (in_array($keyword, $this->effects->suppressedKeywordsOf($unit->cardId), true)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * **816.1.b — la capacité que le MOT-CLEF écrit, et qu'aucun artefact ne porte.**
     *
     * ```
     * 816.1.b. It is functionally short for "At the start of this permanent's controller's
     *          Beginning Phase, before scoring, kill this."
     * 816.1.c. The Trigger Condition is the controller of the permanent's Beginning Phase starting.
     * 816.3.   Temporary … is a characteristic of the permanent.
     * ```
     *
     * <a id="temporary-synthetise"></a>
     * ## Pourquoi elle est SYNTHÉTISÉE et jamais lue — ⚖️ n°1 de la task-57, tranché par la règle
     *
     * La boucle d'au-dessus lit les capacités d'un **artefact**, à un rang. `[Temporary]` n'en a
     * pas, et ce n'est pas un trou de grammaire : la 816.3 en fait une **caractéristique**, donc
     * elle s'attrape par trois chemins dont deux ne touchent aucun artefact de la carte concernée.
     * Mesuré sur les 1 180 artefacts, les dix-huit occurrences du mot-clef se répartissent ainsi :
     *
     * | Origine | Combien | Ce que l'artefact de l'objet porte |
     * |---|---|---|
     * | **imprimée** (`kind: keyword`) | 7 cartes | un nœud nu, qui ne dit rien de plus que le mot |
     * | **accordée** (`grant_keyword`, 479.3) | 8 cartes | rien : la capacité est sur l'AUTRE carte |
     * | **portée par un token** (`grantedKeywordIds`) | 11 nœuds | rien : le token n'imprime pas le mot |
     *
     * Lire l'artefact ne servirait donc **que le premier tiers**, et ferait mourir une unité que
     * `Fading Memories` a rendue temporaire sans que rien ne le dise. C'est
     * `KeywordsResolver::has()` qui répond, sur les trois sources d'un mot-clef, et le détecteur
     * fabrique la capacité depuis la réponse.
     *
     * **La grammaire connaît pourtant la forme**, et c'est mesuré plutôt que supposé :
     * `KeywordAbilityResolver` sait déplier `temporary` en `triggered(beginning_phase_started)`,
     * et **aucune** des sept imprimeuses ne porte cette expansion dans son artefact — les sept
     * portent un `keyword` nu. La brancher n'aurait donc rien changé pour elles, et rien du tout
     * pour les deux autres tiers.
     *
     * <a id="une-par-permanent"></a>
     * ## UNE par permanent, jamais une par instance du mot-clef (816.2)
     *
     * « *Multiple instances of Temporary are redundant* » : une unité qui l'imprime **et** se le
     * fait accorder meurt une fois. `has()` rend un booléen et non un compte, donc la redondance
     * est tenue par le type plutôt que par une déduplication (`GrantableKeyword` `#pas-de-predicat`).
     *
     * **Le contrôleur de l'item est celui du PERMANENT** (816.1.c : « *this permanent's
     * controller* »), qui est ici le siège dont la phase commence — la 315.2 n'en ouvre qu'une.
     *
     * <a id="ou-cherche-t-on"></a>
     * ## Où l'on cherche — la Base et les garnisons, jamais la Legend Zone
     *
     * La 816.1.a dit « *present on Permanents* », et les permanents d'un siège vivent aux deux
     * Locations de la 141.1.a.1 : sa Base et les Battlefields. La Legend Zone est sur le Board
     * (107.4) et n'est pas une Location de permanent — une Legend ne se joue pas (107.4.d) et rien
     * ne la tue —, donc elle n'est pas visitée.
     *
     * **Les runes ne sont pas filtrées, et c'est mesuré plutôt que négligé** : elles partagent la
     * Base avec les permanents (161.1.a dit expressément qu'une rune n'en est pas un), et **aucune**
     * ne peut porter la caractéristique — les sept imprimeuses sont des unités ou des tokens, et les
     * huit accords visent « *a unit or gear* », « *a gear* » ou leur propre source. `has()` répond
     * donc `false` pour chacune, par le corpus et non par un `if`. Le jour où un effet accorderait
     * `[Temporary]` à une rune, c'est la 161.1.a qu'il faudra lire ici — pas un filtre à deviner.
     *
     * @param list<EmittedEvent> $events
     *
     * @return list<PendingTrigger>
     */
    private function synthesized(Boardgame $board, array $events): array
    {
        $triggered = [];

        foreach ($events as $event) {
            if ($event->event !== GameEvent::BeginningPhaseStarted) {
                continue;
            }

            $seat = $event->seatIndex;
            $player = $board->player($seat);

            $permanents = $player->base->cards();
            foreach ($board->battlefields() as $battlefield) {
                foreach ($battlefield->unitsOf($seat) as $unit) {
                    $permanents[] = $unit;
                }
            }

            foreach ($permanents as $permanent) {
                if (!$this->keywords->has($board, $permanent, TriggeredKeyword::Temporary)) {
                    continue;
                }

                // 816.1.c / 359.3.f.1 (task-182) — « *Your [Temporary] effects at my battlefield don't
                // trigger* » (`TriggerSuppressorShape`) : un permanent du même siège à la même Location
                // retire le déclenchement.
                if ($this->suppressedHere($board, $seat, $permanent, TriggeredKeyword::Temporary)) {
                    continue;
                }

                $triggered[] = new PendingTrigger(
                    instanceId: $permanent->instanceId,
                    seatIndex: $seat,
                    // 816.1.b — aucune liste où compter un rang (`ChainItem`
                    // `#capacite-synthetisee`).
                    abilityIndex: null,
                    section: AbilitySection::RulesText,
                    event: $event->event->value,
                    keyword: TriggeredKeyword::Temporary,
                );
            }
        }

        foreach ($this->hunted($board, $events) as $trigger) {
            $triggered[] = $trigger;
        }

        foreach ($this->quickDrawn($board, $events) as $trigger) {
            $triggered[] = $trigger;
        }

        foreach ($this->visionary($board, $events) as $trigger) {
            $triggered[] = $trigger;
        }

        foreach ($this->weaponmastered($board, $events) as $trigger) {
            $triggered[] = $trigger;
        }

        foreach ($this->deployed($board, $events) as $trigger) {
            $triggered[] = $trigger;
        }

        foreach ($this->disarmed($board, $events) as $trigger) {
            $triggered[] = $trigger;
        }

        return $triggered;
    }

    /**
     * <a id="disarm-synthetise"></a>
     * **831.1.d — « *When I attack, give an enemy unit here -X [M] this turn* »**, la capacité que `[Disarm]` écrit
     * (task-223).
     *
     * ```
     * 831.1.b.   Disarm is an Attack Trigger.
     * 383.4.e.   Attack Triggers are Triggered Abilities that trigger when a Unit or Player gains the Attacker
     *            designation for the first time during a combat.
     * 831.1.d.1. Regardless of how many instances of the Disarm keyword a unit has, it will only trigger once using
     *            the total Disarm Value.
     * ```
     *
     * Le fait est `GainsAttackerDesignation`, qui ne crie que la TRANSITION (`Cleanup` `#elle-crie-la-transition`,
     * 383.4.e.2.a) et dont la source est l'unité elle-même : « *I* » est le sujet du fait, jamais un participant.
     * **UNE capacité par UNITÉ** (831.1.d.1), la stance de `[Temporary]` et de `[Hunt]` (`#une-par-permanent`) — et
     * c'est ici la règle qui la dicte, plus seulement le booléen de `has()`. Le contrôleur de l'item est celui de
     * l'unité (383.4.d.2.b). La valeur n'est pas lue ici (`RiftboundEffectCompiler` `#disarm-la-capacite`).
     *
     * @param list<EmittedEvent> $events
     *
     * @return list<PendingTrigger>
     */
    private function disarmed(Boardgame $board, array $events): array
    {
        $triggered = [];

        foreach ($events as $event) {
            $attacker = $event->event === GameEvent::GainsAttackerDesignation && $event->sourceInstanceId !== null
                ? $board->findCard($event->sourceInstanceId)
                : null;

            if ($attacker === null || !$this->keywords->has($board, $attacker, TriggeredKeyword::Disarm)) {
                continue;
            }

            $trigger = new PendingTrigger(
                instanceId: $attacker->instanceId,
                seatIndex: $attacker->controllerIndex(),
                abilityIndex: null,
                section: AbilitySection::RulesText,
                event: $event->event->value,
                keyword: TriggeredKeyword::Disarm,
            );

            $triggered[] = $trigger;

            for ($copy = $this->amplifications($board, $trigger, $event); $copy > 0; --$copy) {
                $triggered[] = $trigger;
            }
        }

        return $triggered;
    }

    /**
     * <a id="deploy-synthetise"></a>
     * **830.1.b — « *When an opponent holds here, kill this* »**, la moitié déclenchée de `[Deploy]` (task-222).
     *
     * ```
     * 471.2.     Hold: A player maintains Control of a Battlefield they did not yet Score this turn during their
     *            Beginning Phase.
     * 383.4.d.2. … Abilities that reference the player that performed the Hold action.
     * 359.3.f.1  "here" refers to the location of the source.
     * ```
     *
     * Le fait est le `held` que `ScoreHolds` crie, un par Battlefield tenu, et son LIEU est la clef `at` : « *here* »
     * est la Location du gear, donc ses écoutants sont les objets de CE Battlefield. « *An opponent* » se lit sur le
     * contrôleur du GEAR (740.1.a) et le siège du fait est celui qui tient — un gear de celui qui tient ne part pas.
     * **UNE par permanent** (830.2 : redondant) ; le contrôleur de l'item est celui du gear (383.4.d.2.b, « *the player
     * that controls the triggering source* »). C'est une capacité de Hold (383.4.d) : l'amplificateur de Hold du
     * contrôleur la compte, la stance de `hunted()`.
     *
     * @param list<EmittedEvent> $events
     *
     * @return list<PendingTrigger>
     */
    private function deployed(Boardgame $board, array $events): array
    {
        $triggered = [];

        foreach ($events as $event) {
            $at = $event->event === GameEvent::Held ? $event->facts->at() : null;
            $prefix = ZoneId::Battlefield->value . ':';

            if ($at === null || !str_starts_with($at, $prefix)) {
                continue;
            }

            $battlefield = $board->battlefields()[(int) substr($at, strlen($prefix))] ?? null;

            foreach ($battlefield === null ? [] : $battlefield->units->cards() as $permanent) {
                if ($permanent->controllerIndex() === $event->seatIndex
                    || !$this->keywords->has($board, $permanent, TriggeredKeyword::Deploy)
                ) {
                    continue;
                }

                $trigger = new PendingTrigger(
                    instanceId: $permanent->instanceId,
                    seatIndex: $permanent->controllerIndex(),
                    abilityIndex: null,
                    section: AbilitySection::RulesText,
                    event: $event->event->value,
                    keyword: TriggeredKeyword::Deploy,
                );

                $triggered[] = $trigger;

                for ($copy = $this->amplifications($board, $trigger, $event); $copy > 0; --$copy) {
                    $triggered[] = $trigger;
                }
            }
        }

        return $triggered;
    }

    /**
     * <a id="weaponmaster-synthetise"></a>
     * **821.1.c — la capacité que `[Weaponmaster]` écrit**, sur le mécanisme exact de la 819 : un
     * Play Effect à l'oreille sur le `card_played` de la carte elle-même.
     *
     * ```
     * 821.1.b.   Weaponmaster is a Play Effect …
     * 821.1.c.   "When you play me, you may choose a Card you control with the Equipment tag …"
     * 821.1.c.7. Multiple instances of Weaponmaster trigger separately …
     * 821.2.     Weaponmaster has no function while on the board.
     * ```
     *
     * ## Le sujet est la carte JOUÉE, et elle est sur le Board quand la capacité se lit
     *
     * Même lecture que `#quick-draw-synthetise` : `card_played` est crié par `PlayCard::begin()`
     * alors que la carte est encore sur la Chain, mais une unité résout à sa **finalisation**
     * (337.2) et la déclenchée synthétisée se place **après**, donc « *attach it to **this
     * unit*** » vise un objet du Board. La polarité est en revanche l'INVERSE de la 819 : chez
     * Quick-Draw la source EST l'Equipment qui s'attache, ici la source est l'unité et ce qui se
     * désigne est l'Equipment (821.1.c).
     *
     * ## 821.1.c.7 — « séparément », et ce que ce moteur en fait
     *
     * `KeywordsResolver::has()` rend un **booléen** et non un compte, donc une unité qui
     * imprimerait le mot-clef ET le recevrait d'un accord (`Emperor of the Sands`) ne fait partir
     * qu'une capacité. C'est la même borne, nommée au même endroit, que `#vision-synthetise` pour
     * la 817.2 : la lever demande un compteur dans `has()`, pas une seconde boucle ici. **Mesuré
     * (2026-09-04)** : aucune carte du corpus n'atteint le cas — les 2 accords d'`Emperor of the
     * Sands` visent des tokens Sand Soldier, qui n'impriment rien.
     *
     * @param list<EmittedEvent> $events
     *
     * @return list<PendingTrigger>
     */
    private function weaponmastered(Boardgame $board, array $events): array
    {
        $triggered = [];

        foreach ($events as $event) {
            $instanceId = $event->sourceInstanceId;

            if ($event->event !== GameEvent::CardPlayed || $instanceId === null) {
                continue;
            }

            $played = $board->findCard($instanceId);

            if ($played === null
                || !$this->keywords->has($board, $played, TriggeredKeyword::Weaponmaster)
            ) {
                continue;
            }

            $triggered[] = new PendingTrigger(
                instanceId: $instanceId,
                // 383.4.a — le Play Effect appartient à qui a joué la carte.
                seatIndex: $played->controllerIndex(),
                abilityIndex: null,
                section: AbilitySection::RulesText,
                event: $event->event->value,
                keyword: TriggeredKeyword::Weaponmaster,
            );
        }

        return $triggered;
    }

    /**
     * <a id="vision-synthetise"></a>
     * **817.1.b — la capacité que `[Vision]` écrit**, sur le même sujet que `[Quick-Draw]`.
     *
     * ```
     * 817.1.b. It is functionally short for "When this is played, predict."
     * 817.1.c. The trigger is the permanent entering the Board.
     * 817.2.   Multiple instances of Vision trigger separately.
     * ```
     *
     * <a id="ce-quon-ecoute"></a>
     * ## `card_played` et pas « l'entrée sur le Board », et l'écart est MESURÉ
     *
     * La 817.1.c dit « *the permanent entering the Board* », ce qui couvre aussi un token créé
     * (440) et un objet `return`é (124.1). **Aucun événement d'entrée n'existe** dans `GameEvent` —
     * `card_played` (420.1) est le seul point de passage qu'un permanent franchisse aujourd'hui, et
     * c'est celui que la 817.1.b écrit en toutes lettres (« *When this is **played*** »). Le moteur
     * offre donc **moins** que la règle, ce qui est sûr ; ce qui l'ouvrirait est un émetteur
     * d'entrée, pas une ligne ici.
     *
     * <a id="817-2-na-pas-doccupant"></a>
     * ## ⚠️ La 817.2 est écrite dans la règle et N'A AUCUN OCCUPANT ici — mesuré, pas négligé
     *
     * « *Multiple instances of Vision trigger separately* » demanderait de **compter** les
     * instances, or `KeywordsResolver::has()` rend un **booléen** — c'est le contrat de
     * `GrantableKeyword` `#pas-de-predicat`, et il est juste pour les quatre autres familles, toutes
     * redondantes. Deux mesures disent que le cas est vide aujourd'hui :
     *
     * - **aucune carte du corpus n'imprime `[Vision]` deux fois** (13 nœuds sur 13 cartes) ;
     * - **le seul accordeur, `Gemcraft Seer` (« *other friendly units have Vision* »), passe par
     *   `friendlyGrants()`**, que `has()` ne lit délibérément PAS
     *   (`KeywordsResolver` `#pas-la-passive-amie`).
     *
     * Le jour où l'un des deux tombe, c'est un **compteur** qu'il faudra à `has()`, pas une seconde
     * boucle ici — et ce docblock est ce qui le dira.
     *
     * @param list<EmittedEvent> $events
     *
     * @return list<PendingTrigger>
     */
    private function visionary(Boardgame $board, array $events): array
    {
        $triggered = [];

        foreach ($events as $event) {
            $instanceId = $event->sourceInstanceId;

            if ($event->event !== GameEvent::CardPlayed || $instanceId === null) {
                continue;
            }

            $played = $board->findCard($instanceId);

            if ($played === null || !$this->keywords->has($board, $played, TriggeredKeyword::Vision)) {
                continue;
            }

            $triggered[] = new PendingTrigger(
                instanceId: $instanceId,
                seatIndex: $played->controllerIndex(),
                abilityIndex: null,
                section: AbilitySection::RulesText,
                event: $event->event->value,
                keyword: TriggeredKeyword::Vision,
            );
        }

        return $triggered;
    }

    /**
     * <a id="quick-draw-synthetise"></a>
     * **819.1.c — la capacité que `[Quick-Draw]` écrit**, et le sujet redevient la SOURCE.
     *
     * ```
     * 819.1.   Quick-Draw is a Triggered Ability keyword. It is also a Permissive keyword.
     * 819.1.a. It is present on Gear with Equip abilities.
     * 819.1.c. It allows cards to be played and Attached using Reaction timing.
     * 819.2.   Quick-Draw has no effect beyond the first instance.
     * ```
     *
     * « *When you play it* » (383.4.a, Play Effect) : ce qui écoute est la carte **elle-même**, donc
     * `sourceInstanceId` et non un participant — l'inverse exact de `[Hunt]` (`#hunt-synthetise`),
     * et les deux formes cohabitent parce que ce sont deux sujets et non deux mécanismes.
     *
     * **La carte est sur la CHAIN quand l'événement est crié** (420.1, `PlayCard::begin()`) et sur
     * le Board quand il est LU : la 337.2 fait résoudre un Gear dès sa finalisation, et rien ne lit
     * la file avant la fin du pas. C'est ce qui rend l'attache possible — attacher un objet qui est
     * encore un carton sur la Chain (328) n'aurait aucun porteur.
     *
     * **819.2 — UNE capacité, jamais une par instance** : `has()` rend un booléen, la redondance est
     * tenue par le type (`GrantableKeyword` `#pas-de-predicat`). C'est la stance de `[Temporary]`
     * (816.2), et l'inverse de celle de `[Vision]` (817.2).
     *
     * @param list<EmittedEvent> $events
     *
     * @return list<PendingTrigger>
     */
    private function quickDrawn(Boardgame $board, array $events): array
    {
        $triggered = [];

        foreach ($events as $event) {
            $instanceId = $event->sourceInstanceId;

            if ($event->event !== GameEvent::CardPlayed || $instanceId === null) {
                continue;
            }

            $played = $board->findCard($instanceId);

            // 819.1.d / 366.2.a (task-165) — ou ACCORDÉ tant que la carte était en main
            // (`QuickDrawGrantShape` `#un-mot-clef-lu-en-main`), lu sur l'origine que le cri porte.
            if ($played === null
                || (!$this->keywords->has($board, $played, TriggeredKeyword::QuickDraw)
                    && !(new PermissionGrants($this->printed))->grantsQuickDraw($board, $played->controllerIndex(), $played, $event->playedFrom))
            ) {
                continue;
            }

            $triggered[] = new PendingTrigger(
                instanceId: $instanceId,
                // 383.4.a — le Play Effect appartient à qui a joué la carte, et c'est déjà le
                // contrôleur du permanent que la résolution vient de poser.
                seatIndex: $played->controllerIndex(),
                abilityIndex: null,
                section: AbilitySection::RulesText,
                event: $event->event->value,
                keyword: TriggeredKeyword::QuickDraw,
            );
        }

        return $triggered;
    }

    /**
     * <a id="hunt-synthetise"></a>
     * **823.1.c.1 — la capacité que `[Hunt]` écrit**, sur le même mécanisme que `[Temporary]` et
     * avec un sujet qui n'est pas le même.
     *
     * ```
     * 823.1.b.   Hunt is both a Conquer and a Hold effect.
     * 823.1.c.1. "When I Conquer or Hold, my controller gains X XP."
     * 468.3.c.   … the objects that participated inherit the fact.
     * ```
     *
     * ## Le sujet est un PARTICIPANT et jamais la source de l'événement
     *
     * « *When **I** Conquer or Hold* » : ce qui conquiert est une unité, alors que
     * `EmittedEvent::$sourceInstanceId` porte le **Battlefield** — la localité, celle que le
     * « *here* » des écoutantes du corpus compare (471.1, `Conquered` `#participants`). Lire la
     * source ferait déclencher un `[Hunt]` porté par un carton de lieu et se taire pour l'unité qui
     * a gagné le combat. C'est la forme de `combat_won` (`Nidalee`), reprise telle quelle.
     *
     * **DEUX événements et une seule capacité par fait** : la 823.1.b dit « *both a Conquer and a
     * Hold effect* », or un même tour ne peut pas produire les deux sur un même Battlefield — la 472
     * n'autorise qu'un score par lieu et par tour, et `Boardgame::hasScoredThisTurn()` le tient. Il
     * n'y a donc rien à dédoublonner ici, et une garde qui le ferait cacherait le jour où la règle
     * changerait.
     *
     * **Une capacité par instance du mot-clef ? Non — une par PERMANENT**, comme `[Temporary]` :
     * la 823 ne dit pas « *redundant* », mais `has()` rend un booléen, et **aucune carte du corpus
     * n'imprime deux fois le mot-clef** (mesuré : 16 nœuds sur 16 cartes). Le jour où l'une le
     * ferait, c'est la 823.2 qu'il faudra relire, pas ce code.
     *
     * @param list<EmittedEvent> $events
     *
     * @return list<PendingTrigger>
     */
    private function hunted(Boardgame $board, array $events): array
    {
        $triggered = [];

        foreach ($events as $event) {
            if ($event->event !== GameEvent::Conquered && $event->event !== GameEvent::Held) {
                continue;
            }

            foreach ($event->participantInstanceIds as $instanceId) {
                $participant = $board->findCard($instanceId);

                if ($participant === null
                    || !$this->keywords->has($board, $participant, TriggeredKeyword::Hunt)
                ) {
                    continue;
                }

                $trigger = new PendingTrigger(
                    instanceId: $instanceId,
                    // 823.1.c.1 — « *MY controller* » : le contrôleur du PERMANENT (189), lu sur
                    // lui et non sur le siège de l'événement. Les deux coïncident sur tout ce que
                    // le corpus produit — les participants d'un Conquer comme d'un Hold sont les
                    // unités du marqueur —, et c'est la règle qui décide, pas la coïncidence.
                    seatIndex: $participant->controllerIndex(),
                    abilityIndex: null,
                    section: AbilitySection::RulesText,
                    event: $event->event->value,
                    keyword: TriggeredKeyword::Hunt,
                );

                $triggered[] = $trigger;

                // 383.1 — un `[Hunt]` sur un Hold EST un « hold effect » : ce que l'amplificateur
                // compte est le FAIT (471.2) et non l'écriture de la capacité (`#lamplificateur`).
                for ($copy = $this->amplifications($board, $trigger, $event); $copy > 0; --$copy) {
                    $triggered[] = $trigger;
                }
            }
        }

        return $triggered;
    }

    /**
     * <a id="lamplificateur"></a>
     * **383.1 — combien de départs de PLUS cette capacité reçoit**, et de qui.
     *
     * ```
     * 383.1.    A Triggered Ability will trigger once for each time its condition is met.
     * 363.      Passive Abilities are Abilities that apply as long as their source is on the board.
     * 740.1.a.  A "friendly" object is an object controlled by the same player.
     * 359.3.f.1 "here" refers to the location of the source.
     * 808.1.d.  The Trigger for this and similar effects that trigger on their source's death …
     * ```
     *
     * **Le « *Your* » se lit sur le contrôleur de la capacité AMPLIFIÉE** (740.1.a) et jamais sur
     * le siège du fait : une capacité amie peut partir d'un `permanent_killed` que l'adversaire a
     * produit, et c'est précisément ce qu'un Deathknell fait.
     *
     * **Le balayage est celui d'une passive amie** (`LayersResolver::boardObjectsOf()` mot pour
     * mot) : un amplificateur qui vient de quitter le Board n'amplifie plus rien, ce qui est la
     * 363 lue à la lettre — le *look-back* de la 808.1.d.3 rattrape l'OReille d'un mort, jamais la
     * passive d'un tiers.
     *
     * **Une capacité RETARDÉE n'est pas amplifiée** : la 393 lui retire toute source, donc « *your
     * … effects* » — qui parle des capacités d'objets qu'on contrôle — n'a rien à y lire. Zéro
     * occupant au corpus, les trois amplificateurs surveillant une mort, un Hold et un Conquer.
     */
    private function amplifications(Boardgame $board, PendingTrigger $trigger, EmittedEvent $event): int
    {
        $extra = 0;

        foreach ($this->controlledObjects($board, $trigger->seatIndex) as $source) {
            foreach ($this->printed->triggerAmplifiers($source->cardId) as $amplifier) {
                if ($amplifier->event !== $event->event) {
                    continue;
                }

                // 808.1.d — un `[Deathknell]` est une capacité « *that triggers on their source's
                // death* » : ce que le fait nomme DOIT être la source de la capacité amplifiée.
                if ($amplifier->onTheDeadObject && !$event->concerns($trigger->instanceId)) {
                    continue;
                }

                // 359.3.f.1 — « *for holding HERE* » : le Hold (471.2) et le Conquer (471.1) sont
                // criés avec le Battlefield en source, donc « ici » se compare à cette carte-là.
                if ($amplifier->atSourceLocation && !$this->atTheSameLocation($board, $source, $event)) {
                    continue;
                }

                // 383.1 / 136.2.c (task-190) — un amplificateur dont le porteur a son texte deux fois
                // ajoute deux fois ses départs (`TextCopies` `#la-source-unique`).
                $extra += $amplifier->additionalTimes * TextCopies::of($board, $source, $this->printed);
            }
        }

        return $extra;
    }

    /**
     * **359.3.f.1 / 471.1 / 471.2 — l'amplificateur est-il à la Location du fait ?**
     *
     * `false` quand le fait ne nomme aucun Battlefield, ce qui est la réponse sûre : un « *here* »
     * sans lieu n'a aucun référent, et l'amplifier ferait partir deux fois une capacité que la
     * carte ne nomme pas.
     */
    private function atTheSameLocation(Boardgame $board, CardInstance $source, EmittedEvent $event): bool
    {
        $where = $this->battlefieldOfEvent($board, $event);

        return $where !== null && $board->locationOf($source->instanceId) === $where;
    }

    /**
     * <a id="le-lieu-dun-fait"></a>
     * **471.1 / 471.2 — la Location que ce fait NOMME**, ou `null`.
     *
     * Un Conquer et un Hold portent le **Battlefield en source** (`EmittedEvent` `#participants`),
     * qui n'est ni à une Base ni dans une garnison : `Boardgame::locationOf()` ne cherche que les
     * occupants, donc la carte d'un lieu se résout par son INDEX — la lecture que
     * `PermissionRestrictions::sources()` fait déjà pour un « *here* » de Battlefield.
     *
     * Ses DEUX lecteurs sont l'amplificateur (383.1, task-122) et la condition d'une déclenchée
     * (383.2.a, task-142) : `#jamais-deux-listes` posé sur une question de lieu.
     */
    private function battlefieldOfEvent(Boardgame $board, EmittedEvent $event): ?string
    {
        foreach ($board->battlefields() as $index => $battlefield) {
            if ($battlefield->card->instanceId === $event->sourceInstanceId) {
                return ZoneId::Battlefield->value.':'.$index;
            }
        }

        // 808.1.d.3 (task-222) — une MORT n'a pas de Battlefield pour source : son lieu est celui que `Kill` a noté
        // (la clef `at`), ce que « *Friendly [Deathknell] effects HERE* » compare (`Detonation Amplifier`).
        $at = $event->event === GameEvent::PermanentKilled ? $event->facts->at() : null;

        return $at !== null && str_starts_with($at, ZoneId::Battlefield->value.':') ? $at : null;
    }

    /**
     * <a id="parti-dici"></a>
     * **421.1 / 359.3.f.1 — le Move a-t-il quitté la Location de la source ?**
     *
     * La Location quittée est celle que le cri porte (`EventFact` `#dou-part-le-move`), et celle de
     * la source se lit au plateau de la détection : un Battlefield est sa propre Location
     * (`#le-lieu-dun-fait`, résolu par son rang), une unité est là où `locationOf()` la trouve.
     * `false` quand l'un des deux manque — un « *here* » sans lieu n'a aucun référent.
     *
     * @param array{selfInstanceId: string, controllerIndex: int, ...} $source
     */
    private function departedFromTheSource(Boardgame $board, array $source, EmittedEvent $event): bool
    {
        $from = $event->facts->movedFrom();

        return $from !== null && $this->locationOfTheSource($board, $source) === $from;
    }

    /**
     * <a id="note-ici"></a>
     * **359.3.f.1 — « *here* » est un LIEU, et un fait qui NOTE son lieu se compare à celui de la source** (task-227) :
     * « *When one or more friendly units attack here* », « *When you hold here* » (`Demacian Standard`) — un gear posé à
     * un Battlefield n'est ni l'objet ni un participant du cri, mais le fait a eu lieu à SA case : la désignation porte le
     * Battlefield du Combat (`Cleanup` `#elle-crie-la-transition`), la tenue celui qu'on tient (`ScoreHolds`). Seulement
     * pour un sujet qui n'est pas « *me* », et seulement quand le fait note une Location : sinon la comparaison par
     * participant ci-dessus reste la seule.
     *
     * @param array{instanceId: string, cardId: string, controllerIndex: int, selfInstanceId: string, section: AbilitySection, fromTrash?: bool, copies?: int} $source
     */
    private function notedHere(Boardgame $board, array $source, TriggerListener $listener, EmittedEvent $event): bool
    {
        $at = $event->facts->at();

        return $listener->location === TriggerSubject::LOCATION_HERE && $listener->object !== TriggerSubject::OBJECT_SELF
            && $at !== null && $at === $this->locationOfTheSource($board, $source);
    }

    /**
     * 359.3.f.1 — « *here* » : la Location de la source, celle d'un carton de Battlefield se lisant
     * par son rang (199.1), `null` hors d'une Location.
     *
     * @param array{selfInstanceId: string, ...} $source
     */
    private function locationOfTheSource(Boardgame $board, array $source): ?string
    {
        foreach ($board->battlefields() as $index => $battlefield) {
            if ($battlefield->card->instanceId === $source['selfInstanceId']) {
                return ZoneId::Battlefield->value . ':' . $index;
            }
        }

        return $board->locationOf($source['selfInstanceId']);
    }

    /**
     * **740.1.a — les objets du Board que ce siège contrôle**, le balayage d'une passive amie
     * (`LayersResolver::boardObjectsOf()`, recopié pour la raison qui le recopie déjà dans
     * {@see \App\Plugin\Riftbound\Game\Play\EntryStateResolver} : le résolveur de couches ne
     * l'expose pas, et en dépendre ferait de la détection un lecteur de Might).
     *
     * @return list<CardInstance>
     */
    private function controlledObjects(Boardgame $board, int $seatIndex): array
    {
        $objects = [];

        foreach ($board->players() as $player) {
            foreach ([...$player->base->cards(), ...$player->legendZone->cards()] as $object) {
                if ($object->controllerIndex() === $seatIndex) {
                    $objects[] = $object;
                }
            }
        }

        foreach ($board->battlefields() as $battlefield) {
            foreach ($battlefield->units->cards() as $unit) {
                if ($unit->controllerIndex() === $seatIndex) {
                    $objects[] = $unit;
                }
            }
        }

        return $objects;
    }

    /**
     * L'identifiant de corpus d'un objet du plateau, pour la **narration** du pas.
     *
     * <a id="le-cardid-est-relu"></a>
     * Il était porté par la détection et il est relu à la pose, parce que les deux gestes ne sont
     * plus le même (`#detecter-nest-plus-placer`) : le mettre dans `PendingTrigger` l'aurait fait
     * traverser un snapshot pour une valeur qui se retrouve en une lecture — c'est la discipline
     * qui interdit déjà de recopier une carte décrite dans un `detail` que la projection sait
     * composer. `''` est l'aveu d'un objet introuvable, et il ne peut atteindre qu'une ligne de
     * narration : aucune règle ne lit ce champ.
     */
    private function cardIdOf(Boardgame $board, string $instanceId): string
    {
        return $board->findCard($instanceId)->cardId ?? '';
    }

    /**
     * **La condition est-elle remplie** (383.2) — l'événement, le siège, puis le sujet.
     *
     * <a id="un-par-objet"></a>
     * ## Un COMPTE et non un booléen (383.1, ⚖️ n°1 de la task-80)
     *
     * Elle rend **combien de fois** la capacité part pour cet événement-ci : `0` si la condition
     * n'est pas remplie, `1` pour tout sujet qui ne filtre pas d'objet, et **un par objet du fait
     * qui satisfait le filtre** sinon. « *When a buffed friendly unit dies, buff another* » sur un
     * Combat qui tue deux unités amies buffées est **deux** déclenchements — répondre `true` une
     * fois en perdrait un, sans erreur et sans trace.
     *
     * **Zéro occupant au corpus aujourd'hui, et c'est mesuré** : les seuls événements à plusieurs
     * participants sont le Conquer, le Hold, le Combat, le Reveal et le Burn, et aucun sujet
     * `filtered` du corpus n'en écoute un. Un `permanent_killed` est crié **par unité** (`Kill::
     * announce()`), donc deux morts simultanées sont déjà deux événements. La branche est écrite
     * parce que c'est la règle, pas parce qu'une carte l'exige.
     *
     *
     * <a id="un-objet-par-depart"></a>
     * **Ce qu'elle rend est la LISTE des objets, et non plus leur compte** (schéma 1.52) : chaque
     * départ nomme l'objet auquel le fait est arrivé (383.4.a), et c'est cet identifiant que
     * l'item porte jusqu'à sa résolution pour les cartes qui disent « *… to ready **it*** »
     * ({@see \App\Plugin\Riftbound\Game\Trigger\EventIdentity} `#deux-champs-deux-questions`).
     * Un sujet qui ne filtre aucun objet rend **une** entrée, la source du fait — `null` compris,
     * qui est la réponse d'un fait de phase.
     *
     * @return list<string|null> un élément par DÉPART (383.1), vide quand la capacité ne part pas
     *
     * @param array{instanceId: string, cardId: string, controllerIndex: int, selfInstanceId: string, section: AbilitySection, fromTrash?: bool, copies?: int} $source
     */
    private function matches(
        Boardgame $board,
        array $source,
        TriggerListener $listener,
        EmittedEvent $event,
    ): array {
        // <a id="loreille-dune-dependante"></a>
        // 828.1.c / 383.2.c.1 — **une Dependent Ability n'est ACTIVE que sous le statut**, donc
        // elle n'a pas d'oreille en dehors. Le contrôle est posé ici et non dans le `trigger`
        // parce que ce qu'il garde n'est pas l'événement mais l'existence de la capacité
        // (`TriggerListener` `#dependante`) — c'est l'attache de la 135.4 / 718.3 sous une autre
        // forme, et elle se décide au même endroit.
        //
        // **Le statut se lit sur `selfInstanceId` et non sur `instanceId`** : 828.1.b.1 dit
        // « *While **I** have the Empowered status* », et la 718.3 fait de « *I* » le **porteur**
        // quand le texte vient de la section 136. Les deux clefs coïncident partout ailleurs
        // (`#je-suis-le-porteur`). Mesuré : les 44 Dependent Abilities du corpus sont toutes au
        // Rules Text, donc cette distinction ne se voit aujourd'hui sur aucune carte — elle est
        // écrite parce que c'est la règle, et non parce qu'un cas l'exige.
        if ($listener->requiresEmpowered
            && $board->findCard($source['selfInstanceId'])?->isEmpowered() !== true) {
            return [];
        }

        // <a id="loreille-dune-legion"></a>
        // 812.1.c / 383.2.c.1 — **le même contrôle, sur un fait du TOUR** : une `[Legion]` n'est
        // Active que si son contrôleur a Finalized une AUTRE carte ce tour-ci, donc elle n'a pas
        // d'oreille avant. Il est posé ici et pas dans le `trigger` pour la raison qui y met déjà
        // le statut Empowered — ce qui est gardé est l'existence de la capacité
        // ({@see TriggerListener} `#la-812-1-c`).
        //
        // **Trois lectures, et chacune est un mot de la règle** : le fait est une FINALISATION
        // (329.3, et non la résolution que `card_played` crie — 420.4.a.1, donc un sort **contré**
        // compte), « *by you* » est le contrôleur de la SOURCE (740.1.a) et jamais le siège du fait
        // courant, et « *a card different* » exclut la porteuse elle-même — dont le propre
        // `card_finalized` précède son `card_played` au registre, ce qui rendrait toute Legion
        // active dès sa première copie.
        if ($listener->requiresLegion && !$board->turnLedger()->anotherCardFinalizedBefore(
            $event,
            $source['controllerIndex'],
            $source['selfInstanceId'],
        )) {
            return [];
        }

        // <a id="la-condition-dune-declenchee"></a>
        // 383.2.a / 383.2.c.1 — **le « *if* » de la CAPACITÉ**, et c'est le troisième contrôle
        // posé au même endroit et pour la même raison que les deux au-dessus : ce qu'il garde
        // n'est pas l'événement mais l'**oreille** ({@see TriggerListener} `#la-condition`). ⚖️ n°1
        // de la task-118 (option A) : une déclenchée dont la condition est fausse **ne part pas**,
        // au lieu d'être posée sur la Chain puis retirée par la 383.3.a.2.
        //
        // **Il est posé AVANT les clauses** parce que la 383.2.a met la condition par-dessus
        // elles : une carte à deux clauses (`#une-clause-suffit`) porte UNE condition, pas deux.
        //
        // **Le sujet est `selfInstanceId` et le siège le contrôleur de la SOURCE** — la lecture
        // d'`underEmpoweredStatus()` mot pour mot : « *while I'm at a battlefield* » parle du
        // porteur (718.3), et « *friendly* » se lit relativement à lui (740.1.a) jamais au siège
        // du fait courant. La charge utile du fait voyage avec, pour que la 383.2.a puisse un jour
        // porter ce que les `qualifiers` portent déjà (task-98) — aucune carte du corpus n'en lit
        // une ici, et la passer coûte un argument plutôt qu'une branche.
        //
        // **383.2.a — et le Battlefield du FAIT y arrive ici, ou nulle part** : « *if you have 4+
        // units at **that** battlefield* » se lit à cet instant et n'est porté par aucun
        // `PendingTrigger` (⚖️ n°4 de la task-142, option A —
        // {@see \App\Plugin\Riftbound\Game\Effect\Condition\EventLocatedPredicate}
        // `#rien-nest-stocke`). Un prédicat qui n'en parle pas se rend lui-même.
        $condition = $listener->condition;

        if ($condition instanceof EventLocatedPredicate) {
            $condition = $condition->atEventLocation($this->battlefieldOfEvent($board, $event));
        }

        if ($condition !== null && !$condition->isSatisfiedBy(
            $board,
            $source['controllerIndex'],
            $source['selfInstanceId'],
            $event->facts,
        )) {
            return [];
        }

        $objects = $this->matchesOne($board, $source, $listener, $event);
        if ($objects !== []) {
            return $objects;
        }

        // <a id="une-clause-suffit"></a>
        // 383.2.a / 383.3.a.3 — la Condition peut tenir PLUSIEURS clauses (« *When you play me OR
        // WHEN I hold* »), et il suffit qu'une soit remplie. Chaque alternative est un écouteur
        // complet, donc on lui pose EXACTEMENT les mêmes questions
        // (`TriggerListener` `#alternatives`).
        //
        // **On s'arrête à la première qui répond**, et c'est la 383.1 : « *once for each time its
        // condition is met* » — un fait est UNE fois, donc deux clauses remplies par le même
        // événement font partir la capacité une seule fois. Sommer les comptes ferait partir deux
        // fois sur « *me or another Dragon* » le jour où une carte serait les deux.
        foreach ($listener->alternatives as $alternative) {
            $objects = $this->matchesOne($board, $source, $alternative, $event);

            if ($objects !== []) {
                return $objects;
            }
        }

        return [];
    }

    /**
     * **UNE clause de la Condition** — la question de `matches()`, posée à un seul écouteur.
     *
     * @param array{instanceId: string, cardId: string, controllerIndex: int, selfInstanceId: string, section: AbilitySection, fromTrash?: bool, copies?: int} $source
     *
     * @return list<string|null> voir `#un-objet-par-depart`
     */
    private function matchesOne(
        Boardgame $board,
        array $source,
        TriggerListener $listener,
        EmittedEvent $event,
    ): array {
        if (!in_array($event->event, $listener->events, true)) {
            return [];
        }

        // 383 — le fait doit être arrivé au siège que le RÔLE nomme, et `none` n'en nomme aucun
        // (`TriggerListener` `#quel-siege`). La comparaison vit sur le listener depuis la task-80 :
        // quatre rôles y répondent différemment, et un `!==` écrit ici aurait dû grandir avec eux.
        if (!in_array($listener->role, RiftboundEffectCompiler::MATCHABLE_ROLES, true)
            || !$listener->seatMatches($source['controllerIndex'], $event->seatIndex)) {
            return [];
        }

        // <a id="personne-na-dit-you"></a>
        // 190.6.d — « *If the battlefield has no Controller, "you" refers to no one* » : sur un
        // Battlefield sans contrôleur (`#un-battlefield-sans-controleur`), seul `any_player` —
        // « *a player* », « *each player's* » — part.
        if ($listener->role !== RiftboundEffectCompiler::ANY_PLAYER_ROLE
            && $this->isAnUncontrolledBattlefield($board, $source['instanceId'])
        ) {
            return [];
        }

        // 383.4.a / 359.3.f.1 — « me » et « here » se comparent tous deux à l'objet auquel le fait
        // est arrivé (`TriggerListener` `#source`). C'est LE contrôle qui empêche `Cloud Drake` de
        // repartir à chaque carte jouée, et `Grove of the God-Willow` de partir deux fois.
        // 136.2.d / 718.3 — « *I* » n'est PAS la carte qui porte le texte quand celui-ci vient de
        // la section 136 : la capacité est appendue au Rules Text du **porteur**, donc c'est lui
        // que « me » désigne (`#je-suis-le-porteur`). `selfInstanceId` porte cette identité, et
        // vaut `instanceId` partout ailleurs.
        // 468.3.c — **source OU participant** depuis la task-40 (⚖️ n°1, `EmittedEvent`
        // `#participants`) : un fait de joueur porte sa localité et les objets qui en héritent, ce
        // qui laisse « *When I conquer* » et « *When you conquer here* » entendre le MÊME
        // événement, chacun par son bout.
        if ($listener->requiresTheSource() && !$event->concerns($source['selfInstanceId'])
            && !$this->notedHere($board, $source, $listener, $event)
        ) {
            return [];
        }

        // 435 / 818.2.a (task-165) — « *attach an Equipment TO ME* » : l'attaché est la source du
        // fait, et c'est lui qui doit porter le tag (`TriggerListener` `#lattache-a-moi`).
        if ($listener->attachedTags !== [] && !$this->attachedCarries($board, $event, $source['selfInstanceId'], $listener->attachedTags)) {
            return [];
        }

        // 355.8 / 359.3.f.1 (task-159) — « *chooses a friendly unit HERE* » : la Location notée par
        // le choix (`TriggerListener` `#un-choix-ici`).
        if ($listener->hearsAChoiceHere() && !$this->chosenHere($board, $source, $event)) {
            return [];
        }

        if ($listener->requiresABattlefield() && !$this->atABattlefield($board, $source, $listener, $event)) {
            return [];
        }

        // 359.3.f.1 (task-187) — « *plays a unit HERE* » : la Location où la carte a été jouée
        // ({@see TriggerListener} `#un-jeu-ici`).
        if ($listener->hearsAPlayHere() && $event->facts->at() !== $this->locationOfTheSource($board, $source)) {
            return [];
        }

        // 421.1 — « *moves FROM here* » : la Location QUITTÉE est celle de la source
        // ({@see TriggerListener} `#depuis-ici`).
        if ($listener->departsFromHere && !$listener->requiresABattlefield()
            && !$this->departedFromTheSource($board, $source, $event)
        ) {
            return [];
        }

        // 115.2 / 485.7 — la PREMIÈRE Beginning Phase de ce siège : il n'a encore jamais channelé
        // (315.3 suit 315.2 dans chaque tour — {@see TriggerListener} `#la-premiere-de-la-partie`).
        if ($listener->firstOfTheGame && $board->hasChannelled($event->seatIndex)) {
            return [];
        }

        if (!$this->underTheRightCircumstances($board, $source, $listener)) {
            return [];
        }

        // task-98 — la CIRCONSTANCE DU FAIT, confrontée à la charge utile qu'il porte
        // (`TriggerListener` `#les-qualifiers`). Elle est posée ici plutôt que dans
        // `underTheRightCircumstances()` parce qu'elle n'interroge pas le plateau : ce qui répond
        // est l'événement lui-même, et lui seul sait ce qui l'a causé.
        if (!$listener->admitsTheFacts($event->facts)) {
            return [];
        }

        // 420.1.a / 811 — D'OÙ la carte est partie, posée au seul cri de `card_played`
        // ({@see TriggerListener} `#lorigine`). Elle est ici pour la raison qui y met déjà les
        // qualifiers : ce qui répond est l'ÉVÉNEMENT et non le plateau — l'item qui la portait a
        // quitté la Chain dans le pas qui a crié ({@see EmittedEvent} `#lorigine-ne-se-stocke-pas`).
        if (!$listener->admitsTheOrigin($event->playedFrom)) {
            return [];
        }

        // 740.2.a / 740.2.b — « *attacks or defends ALONE* », lu sur l'unité DÉSIGNÉE et sur le
        // Board de l'instant ({@see TriggerDesignation} `#lu-a-la-detection`).
        if ($listener->designation !== null
            && !$listener->designation->holdsFor($board, $event->sourceInstanceId, $this->printed)
        ) {
            return [];
        }

        // 383.1 / 315 (task-185) — « *during YOUR Beginning Phase* » (`TriggerListener` `#pendant-ta-phase`) :
        // hors de cette phase, ou au tour d'un autre, le rang ne se pose pas.
        if ($listener->ordinalPhase !== null
            && ($board->turnLedger()->phaseOf($event) !== $listener->ordinalPhase
                || $board->turnPlayerIndex() !== $source['controllerIndex'])
        ) {
            return [];
        }

        if ($listener->filtersTheObject() && $listener->countsOccurrences()) {
            return $this->theNthMatchingObject($board, $source, $listener, $event);
        }

        if (!$this->atTheRightOccurrence($board, $source, $listener, $event)) {
            return [];
        }

        return $listener->filtersTheObject()
            ? $this->matchingObjects($board, $source, $listener, $event)
            // 383.4.a — un sujet qui ne filtre rien part UNE fois, et l'objet qu'il nomme est la
            // source du fait. `null` est une réponse : un fait de phase n'a aucun objet.
            : [$event->sourceInstanceId];
    }

    /**
     * `#lattache-a-moi` — la carte attachée n'est pas « *me* » et porte chacun des tags.
     *
     * @param list<string> $tags
     */
    private function attachedCarries(Boardgame $board, EmittedEvent $event, string $self, array $tags): bool
    {
        $attached = $event->sourceInstanceId === null || $event->sourceInstanceId === $self
            ? null
            : $board->findCard($event->sourceInstanceId);

        return $attached !== null && array_diff($tags, $this->printed->tagsOf($attached)) === [];
    }

    /**
     * <a id="la-nieme-fois"></a>
     * **383.1 — « *the [Nth] time … each turn* »**, posé au registre du tour et non compté ici.
     *
     * ```
     * 383.1.b. If an ability triggers "the [Nth] time" something happens and that trigger condition
     *          is met multiple times simultaneously, the ability's controller picks one of those
     *          instances to serve as the trigger condition. The ability triggers only once …
     * ```
     *
     * **Le compte porte sur ce qui s'est produit AVANT cet événement-ci**, ce qui est ce qui rend
     * la 383.1.b vraie sans qu'aucune question soit posée : deux morts simultanées entrent au
     * registre l'une après l'autre, la première n'a rien avant elle et part, la seconde en a une
     * et ne part pas ({@see \App\Plugin\Riftbound\Game\Trigger\TurnLedger} `#avant-celui-ci`).
     *
     * **DEUX portées, et ce sont celles du sujet** — l'objet quand le sujet exige la source
     * (383.4.a), le siège sinon (`reference.role: controller`). Un sujet **filtré** n'arrive
     * jamais ici avec un rang : le compilateur le refuse, faute de pouvoir redécrire un objet
     * passé (`RiftboundEffectCompiler` `#ordinal-et-filtre`).
     *
     * @param array{selfInstanceId: string, controllerIndex: int, ...} $source
     */
    private function atTheRightOccurrence(
        Boardgame $board,
        array $source,
        TriggerListener $listener,
        EmittedEvent $event,
    ): bool {
        if (!$listener->countsOccurrences()) {
            return true;
        }

        $byObject = $listener->requiresTheSource();
        $seen = $board->turnLedger()->occurrencesBefore(
            $event,
            $byObject ? $source['selfInstanceId'] : null,
            $byObject ? null : $source['controllerIndex'],
        );

        return $seen === $listener->ordinal - 1;
    }

    /**
     * <a id="le-nieme-objet-filtre"></a>
     * **383.1 — « *The first time a friendly unit dies each turn* »** (`Wraith of Echoes`, task-150,
     * ⚖️ n°2 option A) : un rang posé sur un sujet FILTRÉ.
     *
     * ```
     * 383.1.b. … Example: Wraith of Echoes reads "The first time another friendly unit dies each
     *          turn, draw 1." …
     * ```
     *
     * **Le compte relit le registre du tour et REFILTRE chaque objet passé** par le MÊME prédicat que
     * l'objet courant (`passesFilter()`, `#jamais-deux-listes`) : l'instance que le fait nomme se
     * retrouve où qu'elle soit — Trash compris, le *look-back* de la 808.1.d.3 — et le compilateur
     * n'admet ce compte que sur des critères qui SURVIVENT au changement de zone (le contrôleur,
     * 189 ; les types, les coûts imprimés, « *another* »), jamais sur un état qui tombe
     * (`RiftboundEffectCompiler` `#ordinal-et-filtre`).
     *
     * **Un objet qu'on ne retrouve plus ne compte pas, et c'est la lecture de l'objet COURANT** : un
     * token qui a cessé d'exister (186.1) échoue à `passesFilter()` pour son propre fait comme pour
     * un fait passé, donc le sujet filtré ignore les tokens de la même façon dans les deux sens —
     * un écart NOMMÉ (le fait ne décrit pas son objet, la famille F de la task-71), jamais deux
     * réponses pour une même question.
     *
     * **La 383.1.b est tenue par l'ORDRE**, comme au registre : de deux objets satisfaisants dans un
     * même fait, le Nième au total part, et lui seul.
     *
     * @param array{selfInstanceId: string, controllerIndex: int, ...} $source
     *
     * @return list<string|null>
     */
    private function theNthMatchingObject(
        Boardgame $board,
        array $source,
        TriggerListener $listener,
        EmittedEvent $event,
    ): array {
        $seen = 0;

        foreach ($board->turnLedger()->sameEventsBefore($event) as $earlier) {
            if ($listener->hearsAChoiceHere() && !$this->anEarlierChoiceHere($board, $source, $listener, $earlier, $event)) {
                continue;
            }

            // 383.1 / 359.3.f.1 (task-187) — « *The first time a player plays a non-token unit HERE each
            // turn* » (`Star Spring`) : un jeu PASSÉ du même joueur, à la Location que son fait a notée
            // (`TriggerListener` `#un-jeu-ici`), jamais celle où l'unité est aujourd'hui.
            if ($listener->hearsAPlayHere()
                && ($earlier->seatIndex !== $event->seatIndex || $earlier->facts->at() !== $this->locationOfTheSource($board, $source))
            ) {
                continue;
            }

            // 383.1 / 315 (task-185) — `TriggerListener` `#pendant-ta-phase` : un fait d'une autre phase
            // n'est pas une occurrence de celle-ci.
            if ($listener->ordinalPhase !== null && $board->turnLedger()->phaseOf($earlier) !== $listener->ordinalPhase) {
                continue;
            }

            $seen += count($this->matchingObjects($board, $source, $listener, $earlier));
        }

        $position = (int) $listener->ordinal - 1 - $seen;
        $matching = $this->matchingObjects($board, $source, $listener, $event);

        return $position >= 0 && isset($matching[$position]) ? [$matching[$position]] : [];
    }

    /**
     * 355.8 / 359.3.f.1 (task-159) — l'objet choisi était-il à la Location de la source au moment du
     * choix ? Un Battlefield est sa propre Location (199.1) ; un fait sans lieu noté ne répond pas.
     *
     * @param array{selfInstanceId: string, controllerIndex: int, ...} $source
     */
    private function chosenHere(Boardgame $board, array $source, EmittedEvent $event): bool
    {
        $where = $event->facts->chosenAt();

        return $where !== null && $where === $board->locationOfDesignated($source['selfInstanceId']);
    }

    /**
     * <a id="le-premier-choix-du-joueur"></a>
     * **383.1 — un choix PASSÉ compte-t-il pour « *for the first time each turn* » ?** (`The Dreaming
     * Tree`, task-159) : s'il remplit la même Condition — ici, avec une circonstance relue sur sa
     * charge utile (355.9.a.2), et par le MÊME joueur, « *a player … for the first time* » se comptant
     * par joueur (le « *they* » qui pioche est celui qui a choisi). Le lieu d'un fait passé est celui
     * que le choix a noté (`EventFact` `#le-lieu-du-choix`), jamais celui d'aujourd'hui.
     *
     * @param array{selfInstanceId: string, controllerIndex: int, ...} $source
     */
    private function anEarlierChoiceHere(
        Boardgame $board,
        array $source,
        TriggerListener $listener,
        EmittedEvent $earlier,
        EmittedEvent $event,
    ): bool {
        return $earlier->seatIndex === $event->seatIndex
            && $listener->admitsTheFacts($earlier->facts)
            && $this->chosenHere($board, $source, $earlier);
    }

    /**
     * <a id="au-battlefield"></a>
     * **141.1.a.1 — l'objet de l'événement est-il à UN Battlefield ?** Le lieu fermé du schéma
     * 2.155, confronté au plateau plutôt que porté par l'événement.
     *
     * **Le lieu se lit APRÈS COUP, et c'est ce qui rend la moitié de la famille lisible.**
     * `StandardMove` crie `move_completed` (455) une fois l'unité déplacée, donc « *When I move TO
     * a battlefield* » se vérifie en demandant au plateau où elle est **maintenant** — pas de champ
     * de plus, pas de seconde source de vérité. Son miroir « *move FROM a battlefield* » n'a pas
     * cette chance et est refusé à la compilation (`RiftboundEffectCompiler` `#direction-from`) :
     * l'unité n'y est plus, et rien n'a noté d'où elle venait.
     *
     * **`Boardgame::locationOf()` et rien d'autre** : le même balayage que le ciblage (359.3.f.1)
     * et les passives amies (363) interrogent déjà, ce qui est `#jamais-deux-listes` posé sur une
     * question de lieu — deux balayages qui finiraient par ne plus coïncider répondraient « aucune
     * cible » d'un côté et « ce déclenchement part » de l'autre.
     *
     * **740.1.a — « *other than mine* » EXIGE que la source ait un « mien ».** Une source qui n'est
     * à aucun Battlefield n'a pas de Battlefield à exclure, donc la restriction n'a **aucun
     * référent** et l'instruction est ignorée (359.3.f.2.a) : `false`, jamais « tous les autres ».
     * Répondre « tout Battlefield est autre que le mien » ferait partir `Volibear, Imposing` depuis
     * sa base, ce que sa parenthèse imprimée dément (« *Bases are not battlefield.* »).
     *
     * @param array{selfInstanceId: string, controllerIndex: int, ...} $source
     */
    private function atABattlefield(
        Boardgame $board,
        array $source,
        TriggerListener $listener,
        EmittedEvent $event,
    ): bool {
        $prefix = ZoneId::Battlefield->value . ':';
        // 449.1 (task-168) — « *moves FROM a battlefield* » : le Battlefield est l'ORIGINE du Move,
        // que le cri porte (`TriggerListener` `#depuis-ici`) ; l'unité n'y est plus.
        $where = match (true) {
            $listener->departsFromHere => $event->facts->movedFrom(),
            $event->sourceInstanceId === null => null,
            // 808.1.d.3 (task-213) — un objet déjà parti (« *When a friendly gear at a battlefield DIES* ») : la Location
            // que le fait a notée avant le déplacement (`EventFact` `#la-ou-le-fait-est-arrive`), le plateau ne la dit plus.
            default => $board->locationOf($event->sourceInstanceId) ?? $event->facts->at(),
        };

        if ($where === null || !str_starts_with($where, $prefix)) {
            return false;
        }

        // 190.2.b / 740.1.a (task-160) — « *a battlefield you control* » : le Battlefield de l'événement
        // est contrôlé par le contrôleur de la source (`TriggerListener` `#un-battlefield-que-tu-controles`).
        if ($listener->requiresAControlledBattlefield()) {
            return $board->battlefieldAt((int) substr($where, strlen($prefix)))->controllerIndex()
                === $source['controllerIndex'];
        }

        if (!$listener->excludesTheSourcesBattlefield()) {
            return true;
        }

        $mine = $board->locationOf($source['selfInstanceId']);

        return $mine !== null && str_starts_with($mine, $prefix) && $mine !== $where;
    }

    /**
     * <a id="circonstances"></a>
     * **Les deux CIRCONSTANCES que ce moteur évalue** (schéma 2.156) — de qui est le tour (304)
     * et quelle fenêtre est ouverte (308.1, 466). Les quatre autres genres ne parviennent jamais
     * ici : ils font refuser la carte à la compilation (`RiftboundEffectCompiler` `#deux-genres`),
     * ce qui est la garantie que `TriggerListener` `#pourquoi-typé` énonce — un écouteur ne
     * transporte que de l'évaluable.
     *
     * **Le tour se compare au CONTRÔLEUR et jamais à un siège écrit** : la grammaire dit
     * `self`/`opponent` parce que 740.1.a fait lire tout filtre relativement à sa source, et c'est
     * ici, la source sous la main, que le siège se résout.
     *
     * **`combat` demande le Showdown ET son état** : la 466 fait du Combat une étape DANS un
     * Showdown (308.1), donc « *die in combat* » exige les deux et « *during a showdown* » n'exige
     * que le premier. Les confondre ferait partir `Draven, Audacious` sur un Showdown qui n'a
     * jamais donné de Combat.
     *
     * @param array{selfInstanceId: string, controllerIndex: int, ...} $source
     */
    private function underTheRightCircumstances(Boardgame $board, array $source, TriggerListener $listener): bool
    {
        if ($listener->turnOwner !== null) {
            $isOwnTurn = $board->turnPlayerIndex() === $source['controllerIndex'];
            if ($isOwnTurn !== ($listener->turnOwner === 'self')) {
                return false;
            }
        }

        if ($listener->window === null) {
            return true;
        }

        $showdown = $board->showdown();

        return $showdown !== null && ($listener->window !== 'combat' || $showdown->isCombat());
    }

    /**
     * Le sujet filtré, évalué sur **chacun** des objets auxquels l'événement est arrivé — et la
     * LISTE de ceux qui le satisfont (`#un-par-objet`, `#un-objet-par-depart`).
     *
     * <a id="introuvable"></a>
     * **Un objet qu'on ne sait pas décrire ne déclenche pas**, et c'est la 359.3.e.6 sous une autre
     * forme : une instruction qu'on ne peut pas suivre est ignorée. Deux cas y mènent — un
     * événement sans objet (la liste est alors vide, donc le compte est zéro), et une carte que le
     * corpus ne connaît pas (les artefacts sont gitignorés). Faire partir la capacité « dans le
     * doute » serait affirmer que le filtre est satisfait, ce que rien ne dit.
     *
     * @param array{selfInstanceId: string, controllerIndex: int, ...} $source
     *
     * @return list<string|null>
     */
    private function matchingObjects(
        Boardgame $board,
        array $source,
        TriggerListener $listener,
        EmittedEvent $event,
    ): array {
        $matching = [];

        foreach ($this->objectsOf($event) as $instanceId) {
            // 424.1.a — la charge utile décrit la SOURCE du fait (`EventFact` `#stunned`) : elle ne
            // parle d'un participant que s'il EST cette source.
            $facts = $instanceId === $event->sourceInstanceId ? $event->facts : null;

            if ($this->passesFilter($board, $source, $listener, $instanceId, $facts, $event->event)) {
                // 383.4.a — l'objet RETENU, et non un compteur : c'est lui que l'item portera
                // jusqu'à sa résolution (`#un-objet-par-depart`).
                $matching[] = $instanceId;
            }
        }

        return $matching;
    }

    /**
     * <a id="les-objets-du-fait"></a>
     * **Les objets auxquels ce fait est arrivé** — la source **et** les participants (383.4.a,
     * 468.3.c), dans cet ordre.
     *
     * C'est la population qu'`EmittedEvent::concerns()` interroge déjà pour « *me* » et « *here* »
     * (`#participants` : les deux sont disjointes par construction, la source étant la localité et
     * les participants ce qu'elle contient). Un sujet FILTRÉ pose la même question sans nommer
     * d'identifiant, donc il lit la même liste — deux populations différentes pour une même règle
     * feraient répondre `self` et `filtered` sur deux plateaux.
     *
     * @return list<string>
     */
    private function objectsOf(EmittedEvent $event): array
    {
        $objects = $event->sourceInstanceId === null ? [] : [$event->sourceInstanceId];

        foreach ($event->participantInstanceIds as $participant) {
            if (!in_array($participant, $objects, true)) {
                $objects[] = $participant;
            }
        }

        return $objects;
    }

    /**
     * Un objet du fait satisfait-il le sujet ? — la classification, le coût imprimé, le
     * **contrôleur** (740.1.a) et l'exclusion de la source.
     *
     * @param array{selfInstanceId: string, controllerIndex: int, ...} $source
     */
    private function passesFilter(
        Boardgame $board,
        array $source,
        TriggerListener $listener,
        string $instanceId,
        ?EventFacts $facts = null,
        ?GameEvent $event = null,
    ): bool {
        $instance = $board->findCard($instanceId);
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
            // `TriggerListener` `#au-dessus-de-chaque-autre` (task-212) — une marge de Might, pas un coût.
            if ($stat === TriggerListener::MIGHT_MARGIN) {
                if ($this->mightMargin($board, $instance) < $floor) {
                    return false;
                }

                continue;
            }

            if ($this->costOf($described, $stat, $event, $facts) < $floor) {
                return false;
            }
        }

        // 740.1.a — « friendly »/« enemy » se lisent sur l'objet, **relativement à la source** et
        // jamais au siège de l'événement (`TriggerListener` `#le-controleur-de-lobjet`). Le
        // contrôleur survit au changement de zone, donc le *look-back* de la 808.1.d.3 le lit
        // encore sur une unité déjà au Trash — ce qui n'est vrai d'aucun état binaire (124.1).
        // 133.8.a / 187.1 — « *non-Recruit* » (`TriggerListener` `#sans-ce-tag`) : un tag imprimé ou
        // déclaré survit au changement de zone, donc il se relit sur un objet déjà au Trash. 150.2 —
        // « *another Dragon* » par le même site (`TriggerListener` `#avec-ce-tag`, task-182).
        if ($listener->readsTags() && !$listener->admitsTags($this->printed->tagsOf($instance))) {
            return false;
        }

        // 830.3 (task-222) — « *a gear with [Deploy]* » (`TriggerListener` `#avec-ce-mot-clef`) : une caractéristique de
        // l'objet du fait, à travers les couches.
        if ($listener->keyword !== null && !$this->keywords->has($board, $instance, $listener->keyword)) {
            return false;
        }

        // 127.1 (task-200) — « *a card you own* » (`TriggerListener` `#que-tu-possedes`).
        return $listener->admitsController($source['controllerIndex'], $instance->controllerIndex())
            && $listener->admitsOwner($source['controllerIndex'], $instance->ownerIndex())
            && $listener->admitsConditions(
                $instance,
                $facts,
                $listener->readsAMight() ? $this->layers->of($board, $instance) : null,
            )
            && $listener->admitsObject($source['selfInstanceId'], $instanceId);
    }

    /**
     * <a id="la-marge"></a>
     * **710 (task-212) — de combien la Might courante de cet objet dépasse la plus haute des AUTRES unités du Board**
     * (`TriggerListener` `#au-dessus-de-chaque-autre`). Un objet qui n'est pas une unité n'en a aucune : la marge est
     * minimale. Sans autre unité, elle est maximale — « *greater than each other unit* » ne demande rien à personne.
     */
    private function mightMargin(Boardgame $board, CardInstance $instance): int
    {
        $might = $this->layers->of($board, $instance);

        if ($might === null) {
            return PHP_INT_MIN;
        }

        $highest = null;

        foreach ($board->allZones() as $zone) {
            foreach ($zone->cards() as $other) {
                if ($other->instanceId === $instance->instanceId || !$other->zone()->isOnBoard()) {
                    continue;
                }

                $theirs = $this->layers->of($board, $other);
                $highest = $theirs === null ? $highest : max($highest ?? $theirs, $theirs);
            }
        }

        return $highest === null ? PHP_INT_MAX : $might - $highest;
    }

    /**
     * <a id="le-cout-de-base-dune-capacite"></a>
     * **206 / 206.1 — le coût que le seuil compare** (task-205) : celui de la CARTE pour un fait de carte
     * (206, l'imprimé), celui de BASE de la CAPACITÉ pour un `ability_activated` (206.1), lu sur le fait
     * (`EventFact::BaseEnergyCost`) — l'objet de ce fait est la source, dont l'imprimé n'est pas le coût de
     * la capacité. Jamais le total payé (356.4 : une remise change ce qui est payé). Un fait qui ne porte
     * pas la base, ou une autre statistique sur une capacité, vaut `-1` : rien n'est admis.
     *
     * @param array<string, mixed> $described
     */
    private function costOf(array $described, string $stat, ?GameEvent $event, ?EventFacts $facts): int
    {
        if ($event !== GameEvent::AbilityActivated) {
            return $this->printedCost($described, $stat);
        }

        $base = $stat === 'energy_cost' ? $facts?->count(EventFact::BaseEnergyCost) : null;

        return $base ?? -1;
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
     * @return list<array{instanceId: string, cardId: string, controllerIndex: int, selfInstanceId: string, section: AbilitySection, fromTrash?: bool, copies?: int}>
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
                    // 135.4 — « *A card's printed Rules Text is **Inactive** while that card is
                    // Attached* ». Une carte attachée n'écoute donc PAS par cette liste : elle
                    // écoute par l'autre, et `attachedEars()` l'y remet (`#lecoute-dun-attache`).
                    if ($card->attachedToInstanceId() !== null) {
                        continue;
                    }

                    $sources[] = $this->source($card, $seat, TextCopies::of($board, $card, $this->printed));
                }
            }

            // 385.1 / 385.2 (task-158) — le Trash de ce siège, zone PUBLIQUE (108.2.d) : seules y
            // écoutent les capacités qui s'y décrivent (`TriggerListener` `#depuis-le-trash`).
            foreach ($player->trash->cards() as $card) {
                $sources[] = [...$this->source($card, $seat), 'fromTrash' => true];
            }

            // 718.3 / 136.2.b — les oreilles que l'ATTACHE réveille (`#lecoute-dun-attache`).
            foreach ($this->attachedEars($board, $seat) as $ear) {
                $sources[] = $ear;
            }

            // 190.2.b — « Controlled by no one » est un état légal, et un battlefield dans cet
            // état ne peut satisfaire aucun `role: controller` : la boucle par siège l'exclut
            // d'elle-même, ce qui est voulu et non un effet de bord.
            foreach ($board->battlefields() as $battlefield) {
                // <a id="un-battlefield-sans-controleur"></a>
                // 190.6.b (task-155) — un Battlefield SANS contrôleur écoute aussi, et le Turn Player
                // est « *treated as their Controller* » : l'exemple de la règle est `The Arena's
                // Greatest`, qui « *will usually trigger while the battlefield has no controller* ».
                // Seul un rôle qui ne nomme PERSONNE y répond (`#personne-na-dit-you`) : la 190.6.d
                // fait de « *you* » un joueur absent, donc « *your* », « *you conquer* » ou
                // « *an opponent* » ne se comparent à rien.
                if ($battlefield->controllerIndex() === $seat
                    || ($battlefield->controllerIndex() === null && $seat === $board->turnPlayerIndex())
                ) {
                    $sources[] = $this->source($battlefield->card, $seat);
                }

                // 141.1.a.1 / 107.1.d — **LA GARNISON ÉCOUTE AUSSI** (`#la-garnison-ecoute`). Une
                // unité *à* un Battlefield est sur le Board au même titre qu'à sa Base, donc ses
                // capacités y sont actives (383.2.c.1). Elle est lue par SON contrôleur et non par
                // celui du lieu : la 141.1.a.1 met les unités des deux joueurs au même endroit, et
                // la 189 fait du contrôle une propriété de l'objet.
                foreach ($battlefield->unitsOf($seat) as $unit) {
                    // 135.4 — même exclusion qu'à la Base : un attaché n'écoute pas par son Rules
                    // Text, il écoute par sa section 136 et `attachedEars()` l'y remet.
                    if ($unit->attachedToInstanceId() !== null) {
                        continue;
                    }

                    $sources[] = $this->source($unit, $seat, TextCopies::of($board, $unit, $this->printed));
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
     * (808.1.d.2 avant 323.4), et il porte l'`instanceId` de l'objet mort.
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
     * @return list<array{instanceId: string, cardId: string, controllerIndex: int, selfInstanceId: string, section: AbilitySection, fromTrash?: bool, copies?: int}>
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

            // 186.1 / 808.1.d.3 (task-222) — un token qui a cessé d'exister au Trash reste trouvable le temps que sa
            // mort se traite (`Boardgame` `#les-tokens-qui-ont-cesse`).
            $card = $board->findCard($instanceId);
            if ($card === null) {
                continue;
            }

            $seen[$instanceId] = true;
            // Le siège de l'événement et non le contrôleur courant de la carte : la 124 fait de
            // l'objet au Trash un NOUVEL objet, dont le contrôleur ne veut plus rien dire. Ce que
            // la 808.1.d.3 demande de noter est l'état d'avant, et l'événement le porte.
            // 808.1.d.3 / 719.5 (task-190) — ce que le porteur portait au moment du fait : la 719.5
            // l'a détaché depuis, et la note de `Kill` est ce qui reste de l'attache.
            $departed[] = $this->source(
                $card,
                $event->seatIndex,
                TextCopies::ofNoted($board, $event->attachedAtDeparture, $this->printed),
            );
        }

        return $departed;
    }

    /**
     * **718.3 / 136.2.b — les oreilles qu'un attachement réveille, pour ce siège.**
     *
     * <a id="lecoute-dun-attache"></a>
     * ## Ce que l'attache fait, et ce qu'elle DÉFAIT
     *
     * Une carte attachée échange une liste contre l'autre, elle n'en gagne pas une seconde :
     * la 135.4 rend son Rules Text **Inactive** pendant ce temps (« *A card's printed Rules Text is
     * Inactive while that card is Attached* ») et la 136.2.b réveille son Effect Text. `detect()`
     * choisit donc l'une **ou** l'autre par la section, et jamais les deux.
     *
     * **Elles sont indexées sur le siège du PORTEUR** et non sur celui de l'attaché, ce qui est la
     * conséquence de la 718.3 : la capacité appartient désormais au porteur, donc c'est son
     * contrôleur que la 383 compare au siège de l'événement. La 718.5.e rend le cas réel — un gear
     * adverse attaché à une unité amie écoute pour l'ami.
     *
     * **Le porteur INTROUVABLE est ignoré**, comme partout ici : un lien qui pend au bout d'un
     * objet que `findCard()` ne rend plus est un état que le Cleanup coupera (719.5), et faire
     * écouter « dans le doute » affirmerait un porteur que rien ne décrit.
     *
     * @return list<array{instanceId: string, cardId: string, controllerIndex: int, selfInstanceId: string, section: AbilitySection, fromTrash?: bool, copies?: int}>
     */
    private function attachedEars(Boardgame $board, int $seat): array
    {
        $ears = [];

        // Les MÊMES zones que la boucle du Rules Text, et pas `allZones()` : ce détecteur n'écoute
        // qu'à la Base, à la Legend Zone et sur le carton d'un Battlefield (`#ou`). Un attaché posé
        // ailleurs n'écouterait donc pas plus que la carte qui le porte — la limite est HÉRITÉE et
        // non introduite ici, et l'élargir aux garnisons est le chantier que `#ou` nomme déjà.
        foreach ([$board->player(0)->base, $board->player(1)->base,
            $board->player(0)->legendZone, $board->player(1)->legendZone] as $zone) {
            foreach ($zone->cards() as $card) {
                $topMostId = $card->attachedToInstanceId();
                if ($topMostId === null) {
                    continue;
                }

                $topMost = $board->findCard($topMostId);
                if ($topMost === null || $topMost->controllerIndex() !== $seat) {
                    continue;
                }

                $ears[] = $this->attachedSource($card, $topMost);
            }
        }

        return $ears;
    }

    /** 190.6.c — cette source est-elle le carton d'un Battlefield ? */
    private function isABattlefield(Boardgame $board, string $instanceId): bool
    {
        foreach ($board->battlefields() as $battlefield) {
            if ($battlefield->card->instanceId === $instanceId) {
                return true;
            }
        }

        return false;
    }

    /** 190.6.b — cette source est-elle le carton d'un Battlefield que personne ne contrôle ? */
    private function isAnUncontrolledBattlefield(Boardgame $board, string $instanceId): bool
    {
        foreach ($board->battlefields() as $battlefield) {
            if ($battlefield->card->instanceId === $instanceId) {
                return $battlefield->controllerIndex() === null;
            }
        }

        return false;
    }

    /**
     * Une oreille du Rules Text — la carte écoute pour elle-même.
     *
     * @return array{instanceId: string, cardId: string, controllerIndex: int, selfInstanceId: string, section: AbilitySection, fromTrash?: bool, copies?: int}
     */
    private function source(CardInstance $card, int $controllerIndex, int $copies = 1): array
    {
        return [
            'copies' => $copies,
            'instanceId' => $card->instanceId,
            'cardId' => $card->cardId,
            'controllerIndex' => $controllerIndex,
            // 383.4.a — « *me* », c'est elle. Les deux clefs coïncident pour tout ce qui écoute par
            // son Rules Text, et c'est l'attache qui les sépare (`#je-suis-le-porteur`).
            'selfInstanceId' => $card->instanceId,
            'section' => AbilitySection::RulesText,
        ];
    }

    /**
     * **718.3 — une oreille de l'EFFECT TEXT** : la carte porte le texte, le porteur est « *je* ».
     *
     * ```
     * 135.4.   A card's printed Rules Text is Inactive while that card is Attached to another card.
     * 136.2.c. The abilities in the Effect Text section of a card are appended to the Rules Text of
     *          the card to which the card with the Effect Text is Attached.
     * 136.2.d. Effect Text may refer to "this" … Doing so refers to the Attached game object and
     *          not the Top-Most Card.
     * 718.3.   While in this state, Abilities in the card's Effect Text are appended to the Rules
     *          Text of the Top-Most Card.
     * ```
     *
     * <a id="je-suis-le-porteur"></a>
     * ## Les trois clefs ne désignent pas la même carte, et chacune a sa règle
     *
     * - **`cardId` et `instanceId` sont le GEAR** — c'est son artefact qui contient le texte, donc
     *   c'est lui que la résolution doit relire (`AbilitySection` `#un-rang-ne-suffit-plus`), et
     *   c'est aussi ce que « *this* » désigne (136.2.d) ;
     * - **`selfInstanceId` est le PORTEUR** — la capacité est appendue à SON Rules Text (718.3),
     *   donc « *me* » et « *I* » sont lui. La 136.2.d le dit par la négative en réservant « *this* »
     *   à l'attaché, et son exemple de `Brutalizer` le dit par l'affirmative : « *If **this** was
     *   attached to **me** this turn, **I** have an additional +2 [M]* » — deux cartes, une phrase ;
     * - **`controllerIndex` est celui du PORTEUR**, parce que la 383 fait dépendre le déclenchement
     *   du contrôleur de la **capacité**, et la 718.3 vient de la donner au porteur. La 718.5.e
     *   autorise justement les deux contrôleurs à différer, donc le choix est observable.
     *
     * @return array{instanceId: string, cardId: string, controllerIndex: int, selfInstanceId: string, section: AbilitySection, fromTrash?: bool, copies?: int}
     */
    private function attachedSource(CardInstance $attached, CardInstance $topMost): array
    {
        return [
            'instanceId' => $attached->instanceId,
            'cardId' => $attached->cardId,
            'controllerIndex' => $topMost->controllerIndex(),
            'selfInstanceId' => $topMost->instanceId,
            'section' => AbilitySection::EffectText,
        ];
    }
}
