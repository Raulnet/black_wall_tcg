<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Chain;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;

/**
 * **FEPR** — Finalize, Execute, Pass, Resolve (règles 337-340), comme **fonction pure d'un
 * `Boardgame`**, exactement au même titre que `RiftboundTurnEngine` (voir son docblock `#pure`).
 *
 * ```
 * 334. Whenever a Player takes one or more actions that incur Tasks they should refer to the
 *      process of HOT FEPR: Handle Outstanding Tasks; then Finalize, Execute, Pass, Resolve.
 * ```
 *
 * <a id="pas"></a>
 * **Un pas se termine là où une fenêtre d'opportunité s'ouvre** (arbitrage Raulnet du 2026-08-12,
 * `docs/tasks/task-02`), et c'est ce critère et non le nombre d'opérations qui découpe cette
 * classe en quatre méthodes :
 *
 * | Méthode | Ce que ça fait | Ouvre une fenêtre ? |
 * |---|---|---|
 * | `finalize()` | 337 — le plus ancien item Pending finit d'être joué | non : 337.1.a, finaliser ne passe pas Priority |
 * | *Execute* | 338 — le joueur prioritaire joue une Reaction… | **oui**, et c'est pourquoi elle n'est pas une méthode d'ici |
 * | `passPriority()` | 338.1.b / 339 — …ou passe | **oui** : chaque pass est un pas, et une décision |
 * | `resolve()` | 340 — le plus récent item Finalized résout | fin de la fenêtre |
 *
 * **Il n'y a pas de méthode `execute()`, et c'est le hors-périmètre le plus important de cette
 * tranche.** L'étape 2 offre deux choses (338.1) : jouer une carte ou une capacité légalement
 * timée, ou passer Priority. La seconde est ici ; la première **est** le Process of Play (349),
 * que la task-03 apporte avec le premier producteur de la Chain. Une `execute()` qui ne saurait
 * que passer serait un nom qui ment sur la moitié de sa règle.
 *
 * <a id="hors-perimetre"></a>
 * **Trois branches du règlement sont nommées ici sans être écrites**, parce qu'aucune n'a de
 * producteur — écarter est permis, écarter en silence ne l'est pas (`.agent/roadmap.md`) :
 *
 * - **337.2** — **écrite depuis la task-03** : voir `#immediat`. La troisième moitié de la règle,
 *   la capacité qui **Add**, n'atteint toujours jamais cette classe — la 429.2 la fait résoudre
 *   **hors** de la Chain (`AddAbilities` docblock `#chain`) ;
 * - **340.1** — « *execute its game effects in their entirety* » : `resolve()` retire l'item et
 *   n'exécute rien, faute d'`EffectExecutor` (task-04). C'est le no-op assumé de la tranche ;
 * - **340.2.a** — le Focus passe au joueur suivant si la résolution a lieu pendant un Showdown.
 *   Il n'y a ni Showdown ni Focus dans ce moteur (313.5, `PriorityAndFocus` `#focus-sans-producteur`).
 */
final readonly class ChainProcess
{
    public function __construct(
        /**
         * 355.6 / 141 (task-170) — la sorte de la SOURCE d'une capacité qui choisit
         * (`EventFact` `#la-capacite-dune-unite`). `null` est le régime des montages à la main : le
         * fait est alors absent, ce qui le lit « pas une unité ».
         */
        private ?PrintedCharacteristics $printed = null,
    ) {
    }

    /**
     * RFT-GAME-016 — passer Priority est une **Command**, donc une ligne de `session_decisions`,
     * jamais une absence de réponse.
     *
     * L'identifiant est nommé ici et n'a pas encore de consignateur : rien ne peut poser d'item
     * sur la Chain en partie réelle avant la task-03, donc le chemin session ne l'atteint pas. Il
     * est distinct du `pass` de la 305 (`RiftboundTurnEngine::PASS`) parce que ce sont deux règles
     * différentes — l'une finit une phase, l'autre rend la parole à l'adversaire.
     */
    public const PASS_PRIORITY = 'chain:pass_priority';

    /**
     * **Étape 1 : Finalize** (337).
     *
     * 337.1 fait finaliser au contrôleur du **plus ancien** item Pending les étapes de son jeu,
     * dans l'ordre où ils ont été ajoutés (337.1.b). Rend l'item finalisé, ou `null` s'il n'y en
     * avait aucun à finaliser — ce qui est la question de la 337.4 et non une erreur.
     *
     * **Finaliser ne passe pas Priority** (337.1.a) : le seul mouvement de droit ici est celui de
     * la 337.4, quand il ne reste plus rien à finaliser et que le processus passe à l'étape 2.
     *
     * <a id="immediat"></a>
     * **337.2 court-circuite l'étape 2, et c'est ce qui prive une unité de fenêtre de Reaction.**
     *
     * ```
     * 337.2. If, after finalizing the Chain Item, that item is a Unit, Gear, or an ability that
     *        Adds resources, it resolves immediately—Move to Step 4: Resolve.
     * ```
     *
     * Personne ne reçoit Priority dans ce cas : l'appelant enchaîne sur `resolve()`. La 359.2 le
     * dit depuis l'autre bout — « *A Permanent leaves the Chain and becomes a Game Object* » — et
     * c'est pour ça que jouer une unité est **un seul pas** alors que jouer un sort en fait trois :
     * le critère de découpe est la fenêtre d'opportunité, et il n'y en a pas ici. Un sort, lui,
     * « lingers on the chain » (359.3) et la 359.3.c ouvre la fenêtre.
     *
     * <a id="ability-resolvesimmediately"></a>
     * **`$resolvesImmediately` porte la TROISIÈME moitié de la 337.2 — « *an ability that Adds
     * resources* » — depuis task-51.** `ChainItemKind::resolvesOnFinalize()` ne peut pas le dire :
     * son propre docblock nomme le manque (« *ça, c'est la 429.2, une propriété de ce que la
     * capacité **fait**, pas de ce qu'elle est* »), et « ce qu'elle fait » suppose d'avoir compilé
     * son texte — un fait du corpus que `Game/` ne lit jamais (§7.3). L'appelant qui PEUT le lire
     * (`RiftboundActivateAction`, via `RiftboundActivation::$effect`) le passe donc en argument, la
     * même forme que `$isNonUnitGear` sur `PlayCard::complete()` — jamais un champ de plus sur
     * `ChainItem`, ce qui aurait monté `Boardgame::SCHEMA_VERSION` pour un fait qui ne survit pas
     * au pas où il se décide.
     */
    public function finalize(Boardgame $game, bool $resolvesImmediately = false): ?ChainItem
    {
        $item = $game->chain()->oldestPending();

        if ($item === null) {
            return null;
        }

        // 329.3 — l'item n'est plus Pending.
        $item->finalize();

        // <a id="le-choix-est-un-fait"></a>
        // 355.8 — les cibles sont CHOISIES, et c'est ici que le choix devient un fait (task-87,
        // ⚖️ n°1). La 358.1 vérifie à ce moment que « *all chosen targets are legal* » et la
        // 809.1.c fait payer « *each time they choose* » à l'étape 3, qui vient de se terminer :
        // un choix posé plus tôt (`RiftboundTargetChoice::record()`) peut encore être défait par
        // une reprise (444.2.a → 358.5), et rien ici ne sait décrier un événement.
        //
        // **Un cri par cible retenue**, l'objet choisi en SOURCE et le contrôleur de l'item en
        // siège — le raisonnement complet est sur {@see GameEvent::Chosen} `#un-cri-par-cible`.
        // Ce site sert les trois familles d'item : une carte, une capacité activée et une
        // déclenchée (355.5.b), qui finalisent toutes par ici.
        // task-98 — la CHARGE UTILE du choix : de quelle SORTE est l'item qui a choisi
        // (355.9.a.2, « *When you choose me with a spell* ») et ce qu'il a payé (444.1). Les deux
        // se lisent sur le même item, donc le second est gratuit — l'étape 4 vient d'avoir lieu
        // ({@see \App\Plugin\Riftbound\Game\Trigger\EventFacts}).
        $facts = EventFacts::none()->with(EventFact::CauseKind, $item->kind->value);
        if ($this->causeIsAUnit($game, $item)) {
            $facts = $facts->with(EventFact::CauseUnit, true);
        }
        $energy = $item->energyPaid();
        if ($energy !== null) {
            $facts = $facts->with(EventFact::EnergySpent, $energy);
        }

        foreach ($item->chosenTargets() as $chosen) {
            // 355.8 / 383.1 (task-159) — OÙ l'objet était quand on l'a choisi (`EventFact`
            // `#le-lieu-du-choix`), absent hors du Board.
            $where = $game->locationOf($chosen);
            $game->emit(new EmittedEvent(
                GameEvent::Chosen,
                $item->controllerIndex,
                $chosen,
                facts: $where === null ? $facts : $facts->with(EventFact::ChosenAt, $where),
            ));
        }

        // <a id="la-finalisation-est-un-fait"></a>
        // 329.3 / 812.1.c — **la finalisation d'une CARTE est un fait**, et c'est le seul endroit du
        // moteur où elle a lieu. `[Legion]` demande « *a card … has been Finalized by you on the
        // same turn* », ce qu'un sort **contré** a bel et bien été : lire `card_played` l'aurait
        // manqué, ce cri-là partant à la RÉSOLUTION (419.4.a.1) que le contre empêche
        // ({@see GameEvent::CardFinalized} `#finalisee-nest-pas-resolue`).
        //
        // **Une CAPACITÉ n'en crie aucun** : la 812.1.c dit « *a card* », et un item `Ability` n'en
        // est pas une (400). Le cri part AVANT la résolution d'un permanent (337.2), donc avant son
        // propre `card_played` — ce qui est ce qui permet à la 812.1.c d'exclure « *the one with the
        // Legion ability* » par son instance plutôt que par un rang de registre.
        if ($item->kind !== ChainItemKind::Ability && $item->instanceId !== null) {
            $game->emit(new EmittedEvent(GameEvent::CardFinalized, $item->controllerIndex, $item->instanceId));
        }

        // 337.2 — voir `#immediat` et `#ability-resolvesimmediately` : on saute à l'étape 4, donc
        // pas de Priority à accorder.
        if ($item->kind->resolvesOnFinalize() || $resolvesImmediately) {
            return $item;
        }

        // 337.3 — il en reste : on revient à l'étape 1, donc l'appelant rappelle. Priority ne
        // bouge pas (337.1.a).
        if ($game->chain()->oldestPending() !== null) {
            return $item;
        }

        // 337.4 / 312.2.c — plus rien à finaliser : le contrôleur du prochain item sur la Chain
        // gagne Priority, et l'étape 2 s'ouvre. `top()` est ce « prochain item » : c'est celui qui
        // résoudra (340.1), donc celui dont le contrôleur a quelque chose à défendre.
        $game->grantPriorityTo($game->topChainItem()?->controllerIndex);

        return $item;
    }

    /**
     * **Étape 2 → 3 : le joueur prioritaire passe** (338.1.b, 339).
     *
     * 339.1 : quand tous les joueurs ont passé **d'affilée sans rien ajouter à la Chain**, on
     * résout. Sinon 339.2 rend Priority au joueur suivant dans l'ordre du tour et on retourne à
     * l'étape 2 — l'adversaire reçoit son opportunité, ce qui est la fenêtre que la découpe des
     * pas fait exister (`#pas`).
     *
     * **Quand tout le monde a passé, personne ne détient plus Priority.** C'est ce qui rend
     * `RiftboundTurnEngine::awaitedSeat()` juste sans un cas de plus : la Chain n'attend plus un
     * siège, elle attend le moteur, qui doit appeler `resolve()`.
     *
     * @throws TurnRuleViolationException si le siège n'a pas Priority (312.1)
     */
    public function passPriority(Boardgame $game, int $seatIndex): void
    {
        $this->assertExecuting($game);

        if (!$game->mayTakeDiscretionaryActions($seatIndex)) {
            throw new TurnRuleViolationException(sprintf(
                'Rule 312.1: Priority is the singular exclusive right to act, and seat %d does not hold it (%s does).',
                $seatIndex,
                $game->priorityIndex() === null ? 'nobody' : sprintf('seat %d', $game->priorityIndex()),
            ), '312.1', RefusalCode::NoPriority);
        }

        $game->chain()->recordPass();

        // 339.1 — tous ont passé : plus personne n'a Priority, l'étape 4 revient au moteur.
        // 339.2 — sinon, au joueur suivant dans l'ordre du tour (deux sièges : l'adversaire).
        $game->grantPriorityTo($this->readyToResolve($game) ? null : 1 - $seatIndex);
    }

    /**
     * 339.1 — tous les joueurs ont-ils passé d'affilée sans rien ajouter à la Chain ?
     *
     * Compté sur le nombre de sièges plutôt que sur deux, pour la raison que `Boardgame` donne à
     * garder ses joueurs en liste : la 483.1 autorise des Modes à 3 et 4 joueurs, et « tous ont
     * passé » y veut dire trois ou quatre passes.
     *
     * <a id="pas-pendant-une-suspension"></a>
     * ## Une résolution SUSPENDUE l'interdit, et ce garde est daté
     *
     * ```
     * 340.1. …resolve the effects of that item in their entirety…
     * ```
     *
     * Une résolution qui s'est arrêtée pour demander (419.3, 422.1.a) laisse son item **sur la
     * Chain** et ne touche ni aux passes ni aux Pending : les trois conditions ci-dessus restent
     * donc vraies, et le moteur repartait résoudre le même item — `Boardgame::suspendResolution()`
     * levait alors « *cannot suspend while … already has* ». C'est le défaut que la tranche 1 de la
     * task-23 a trouvé le jour où une carte du corpus a **atteint** ce producteur pour la première
     * fois (`Chemtech Enforcer`, ogn-003-298), et il était inatteignable avant : la tranche 7b a
     * éprouvé la suspension depuis un plateau monté à la main, où personne ne redemandait un pas au
     * moteur entre la question et la réponse.
     *
     * Le garde est ici plutôt que chez ses appelants parce que c'est une propriété de la **Chain** :
     * rien ne se produit à l'intérieur d'une résolution, donc aucune autre ne commence.
     */
    public function readyToResolve(Boardgame $game): bool
    {
        return !$game->chainIsEmpty()
            // 419.3 / 359.3 — une frame PARQUÉE laisse la Chain résoudre le sort qu'elle a joué
            // (`Boardgame` `#une-question-ouverte`).
            && !$game->hasOpenQuestion()
            && $game->chain()->oldestPending() === null
            && $game->chain()->passesInSequence() >= count($game->players());
    }

    /**
     * **Étape 4 : Resolve** (340).
     *
     * 340.1 fait résoudre le **plus récent** item Finalized — LIFO, à l'inverse de la
     * finalisation. Exécuter ses effets de jeu est la task-04 : cette méthode retire l'item et
     * s'arrête là, ce qui est le no-op annoncé (`#hors-perimetre`).
     *
     * Ce qu'elle fait quand même, parce que c'est de la structure et non de l'effet :
     *
     * - **340.2** — la Chain est vide : on repart en Open State, et plus personne ne porte
     *   Priority (`Boardgame::popChainItem()` s'en charge, avec le pourquoi) ;
     * - **340.4** — il reste des items et aucun Pending : le contrôleur du plus récent gagne
     *   Priority et l'étape 2 rouvre ;
     * - **340.3** — il reste des Pending : l'appelant retourne à `finalize()`.
     */
    public function resolve(Boardgame $game, ?ChainItem $resolved = null): ?ChainItem
    {
        // <a id="la-branche-au-dessus"></a>
        // 388.1 / 401.2 (task-162) — une branche réflexe a été posée AU-DESSUS de l'item qui résout
        // pendant sa résolution : c'est CET item qui sort, pas le plus récent.
        $item = $resolved === null ? $game->popChainItem() : $game->removeChainItem($resolved);

        // 340.4 — un item de moins, et la parole revient au contrôleur du suivant. 340.3 (des
        // Pending subsistent) ne touche pas à Priority : c'est l'étape 1 qui reprend.
        $this->giveTheFloorBack($game, $item);

        return $item;
    }

    /**
     * **337.2 — « *that item* resolves immediately »**, et ce n'est pas forcément le plus récent.
     *
     * <a id="pas-le-top"></a>
     * La 340.1 résout le plus récent item Finalized, et `resolve()` reste ce chemin-là. Celui-ci
     * est l'exception que la règle nomme mot pour mot : après finalisation, **cet** item résout,
     * qu'il y en ait ou non un plus récent au-dessus de lui.
     *
     * **Ce n'était indiscernable que tant que rien ne posait d'item pendant qu'une carte attendait
     * son paiement.** Depuis la tranche 2, un déclenchement détecté à la fin du pas où une carte
     * s'est arrêtée sur la 444 se retrouve **au-dessus** d'elle sur la Chain ; `resolve()` aurait
     * alors retiré la capacité en croyant retirer l'unité qui vient d'entrer sur le plateau, sans
     * qu'une seule ligne ne plante. Voir `PlayCard` `#337-2`.
     *
     * La 337.3 garde son sens : s'il reste des Pending, Priority ne bouge pas et l'appelant
     * retourne à l'étape 1.
     */
    public function resolveImmediate(Boardgame $game, ChainItem $item): ?ChainItem
    {
        $removed = $game->removeChainItem($item);

        // 340.4 — comme `resolve()` : la parole revient au contrôleur du suivant, sauf s'il reste
        // quelque chose à finaliser (337.3).
        $this->giveTheFloorBack($game, $removed);

        return $removed;
    }

    /**
     * <a id="retrait"></a>
     * **383.3.a.2 — une capacité déclenchée QUITTE la Chain sans résoudre**, et il faut rendre la
     * parole comme après une résolution.
     *
     * ```
     * 383.3.a.2. … it is removed from the chain and considered to have not triggered.
     * 340.2.     If the Chain is empty, play proceeds in an Open State.
     * 346.1.     Focus will not pass … if the chain opened as a result of a triggered ability …
     * ```
     *
     * <a id="le-troisieme-gel"></a>
     * ## Le TROISIÈME gel de ce dossier, et le même que les deux premiers
     *
     * `removeChainItem()` retire Priority à tout le monde dès que la Chain se vide (340.2), comme
     * `popChainItem()`. Les deux sorties par RÉSOLUTION appelaient déjà `returnToAnOpenState()` ;
     * celle-ci ne le faisait pas, donc une capacité déclenchée retirée pendant un **Showdown**
     * laissait le détenteur du Focus sans Priority — et `RiftboundTurnEngine::awaitedSeat()` rend
     * `null` sur un plateau que personne ne peut plus faire avancer.
     *
     * **Le défaut est ANTÉRIEUR à la task-95 et la task-95 n'a fait que L'ATTEINDRE** : il fallait
     * une capacité déclenchée qui CIBLE, ouvre la Chain PENDANT un Showdown, et n'y trouve aucune
     * cible légale (355.8). `Kennen, Keeper of Balance` (ven-135-166) écrit exactement ça — « *When
     * you play me **or I attack**, you may pay [E]2 to [Stun] a unit* » — et sa seconde clause n'a
     * commencé d'exister qu'avec `TriggerNode.alternatives` (383.2.a). Mesuré : **20 parties sur
     * 30** gelaient sur `Kennen Draft` / `Shen Champion Deck`, sans qu'une ligne ne plante.
     *
     * **Le Focus ne passe PAS** : une déclenchée est exemptée par la 346.1, et `awaitsItsController()`
     * répond `false` pour elle — ce qui est le comportement qu'on veut deux fois plutôt qu'une,
     * puisque la 383.3.a.2 la déclare « *to have not triggered* ».
     */
    public function withdraw(Boardgame $game, ChainItem $item): void
    {
        $this->giveTheFloorBack($game, $game->removeChainItem($item));
    }

    /**
     * <a id="la-parole-apres-un-depart"></a>
     * **Un item a QUITTÉ la Chain — par résolution, par résolution immédiate ou par retrait — et
     * quelqu'un doit reprendre la parole.** Les TROIS sorties passent ici, et c'est la raison
     * d'être de cette méthode.
     *
     * ```
     * 337.4.  If, after finalizing the Chain Item, there are no more items on the chain to be
     *         Finalized, the controller of the next item on the chain gains Priority.
     * 340.2.  If the Chain is empty, play proceeds in an Open State.
     * 340.4.  If the Chain is not empty and there are no Pending Items, the controller of the newest
     *         item on the chain gains Priority. Return to Step 2: Execute.
     * ```
     *
     * <a id="le-quatrieme-gel"></a>
     * ## Le QUATRIÈME gel de ce dossier, et le même que les trois premiers (task-147)
     *
     * Les deux sorties par RÉSOLUTION rendaient Priority au contrôleur du suivant (340.4) puis
     * passaient par `returnToAnOpenState()` ; le **retrait** (383.3.a.2, 383.3.b.1) ne faisait que
     * la seconde moitié, celle qui ne sert qu'une Chain VIDE (`#le-troisieme-gel`). Une capacité
     * déclenchée retirée devant un item FINALISÉ laissait donc la Chain non vide, sans Pending, et
     * sans personne pour y tenir Priority — `RiftboundTurnEngine::awaitedSeat()` rend `null` sur un
     * plateau que personne ne peut plus faire avancer.
     *
     * **Mesuré** : `Renekton Draft` / `Zed Look At The Moves`, graine 17 — deux `Traveling
     * Merchant` bougent ensemble, le premier paie sa défausse de base (383.3.b), le second n'a plus
     * de main pour payer la sienne et est RETIRÉ (383.3.b.1) : le premier reste finalisé sur la
     * Chain, `priority: null`. La 337.4 dit ce que le retrait devait faire, et c'est ce que la
     * finalisation fait déjà quand le dernier Pending part.
     */
    private function giveTheFloorBack(Boardgame $game, ?ChainItem $departed): void
    {
        if (!$game->chainIsEmpty() && $game->chain()->oldestPending() === null) {
            $game->grantPriorityTo($game->topChainItem()?->controllerIndex);
        }

        $this->returnToAnOpenState($game, $departed);
    }

    /**
     * <a id="346"></a>
     * **346 — la Chain se vide PENDANT un Showdown : quelqu'un doit reprendre la parole.**
     *
     * ```
     * 340.2.  If the Chain is empty, play proceeds in an Open State.
     * 346.    When the last item on the chain resolves and the turn returns to an Open State during
     *         a Showdown, Focus passes, and the next Player gains both Focus and Priority.
     * 346.1.  Focus will not pass in this way if the chain opened as a result of a triggered
     *         ability being added to the chain, nor … an Add ability.
     * ```
     *
     * <a id="le-gel-etait-reel"></a>
     * ## Écrite le 2026-08-27 parce que la task-40 (tranche 3) l'a rendue ATTEIGNABLE
     *
     * `.agent/moteur.md` nommait cette règle comme non écrite depuis la task-06, avec sa condition
     * de levée : « *ce qui manque est un item de Chain qui résolve **pendant** un Showdown* ». La
     * cible d'une capacité déclenchée (355.5.b) en produit un à chaque Attack Trigger, et le trou
     * a cessé d'être théorique : **la 340.2 retire Priority à tout le monde** (`popChainItem()`),
     * le Showdown reste ouvert, son détenteur du Focus n'a plus Priority — et
     * `RiftboundTurnEngine::awaitedSeat()` rend `null` sur un plateau que personne ne peut plus
     * faire avancer.
     *
     * **Mesuré : 10 parties sur 30 gelaient** sur la paire de référence, sans qu'une seule ligne ne
     * plante — le pire des comportements, et celui que ce dossier existe pour empêcher.
     *
     * <a id="l-opener-est-le-dernier-retire"></a>
     * ## Le « *chain opened as a result of* » de la 346.1 se DÉRIVE, sans champ de plus
     *
     * La Chain est une pile : le dernier item retiré est le **premier** qui y a été posé,
     * c'est-à-dire celui qui l'a ouverte. L'item que cette méthode reçoit **est** donc l'opener de
     * la 346.1, et le stocker aurait été une seconde vérité à tenir d'accord avec l'ordre de la
     * pile — la stance de `TurnState` (310) appliquée une fois de plus.
     *
     * **Ce qu'il faut lire de l'item est « déclenchée » et non « capacité »** : la 346.1 exempte
     * une capacité **déclenchée** et jamais une **activée** (377), que son contrôleur a décidé de
     * jouer comme il aurait joué une carte. `awaitsItsController()` distingue exactement les deux
     * (`ChainItem` `#devoir`) — `false` pour une déclenchée que la 383.3 pose toute faite.
     *
     * **La seconde moitié de la 346.1 est VIDE et le restera** : une capacité qui `[Add]` n'atteint
     * jamais la Chain (429.2, `AddAbilities` `#chain`), donc il n'y a rien à en exempter.
     */
    private function returnToAnOpenState(Boardgame $game, ?ChainItem $opener): void
    {
        // 340.2 — hors Showdown, un Open State est un état où personne ne porte Priority tant que
        // la Main Phase ne la rend pas au joueur actif (`Boardgame::priorityIndex()`).
        if ($opener === null || !$game->chainIsEmpty() || $game->showdown() === null) {
            return;
        }

        $focus = $game->focusIndex();
        if ($focus === null) {
            return;
        }

        // 346 / 346.1 — le Focus passe, sauf si c'est un déclenchement qui a ouvert la Chain. Dans
        // les deux cas quelqu'un regagne Focus **et** Priority : `grantFocus()` accorde les deux
        // (313.2), ce qui est exactement ce que la 346 demande.
        $game->grantFocus($opener->awaitsItsController() ? 1 - $focus : $focus);
    }

    /**
     * L'étape 2 est-elle bien celle où l'on se trouve ?
     *
     * **Une `LogicException` et non un refus de règle**, à la différence de tout ce qui refuse une
     * action de joueur : aucun joueur ne peut arriver ici, puisque la liste des actions offertes
     * est construite par le moteur et ne contient `PASS_PRIORITY` que sur une Chain finalisée.
     * Ce qui peut arriver ici, c'est du code moteur qui a sauté une étape — et un refus poli le
     * ferait remonter jusqu'au navigateur comme si un joueur avait mal cliqué.
     */
    private function assertExecuting(Boardgame $game): void
    {
        if ($game->chainIsEmpty()) {
            throw new \LogicException(
                'Rule 338: there is no Chain to pass Priority on. Ending a phase is rule 305.',
            );
        }

        if ($game->chain()->oldestPending() !== null) {
            throw new \LogicException(
                'Rule 337.3: a Chain Item is still Pending, so the process is at step 1, not step 2.',
            );
        }
    }

    /** `EventFact` `#la-capacite-dune-unite` — une capacité dont la source est une unité (141). */
    private function causeIsAUnit(Boardgame $game, ChainItem $item): bool
    {
        if ($this->printed === null || $item->kind !== ChainItemKind::Ability || $item->instanceId === null) {
            return false;
        }

        $source = $game->findCard($item->instanceId);

        return $source !== null && in_array('unit', $this->printed->cardTypesOf($source), true);
    }
}
