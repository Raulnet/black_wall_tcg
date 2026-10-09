<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Trigger;

/**
 * **Qui, dans ce moteur, ferait arriver le fait qu'un événement nomme** — le verdict que
 * `UnemittedEvent` porte, et la moitié de la décision du 2026-08-16.
 *
 * <a id="grain"></a>
 * ## Le grain d'un refus est l'action, pas la carte
 *
 * Décision de Raulnet, née de `Traveling Merchant` (ogn-185-298) trouvée injouable en partie 95 :
 * **un refus se pose sur la plus petite action qui mentirait, jamais sur la carte entière.** Jouer
 * une unité est exécutable — elle entre sur le Board (359.2.c) et ce moteur sait le faire ; ce qui
 * mentirait est l'action qui produirait l'événement que personne n'émet.
 *
 * La question « cette capacité peut-elle partir ici ? » se décompose donc en une seconde, qui est
 * celle que cet enum tranche : **quelle action de ce moteur ferait arriver ce fait ?** Trois
 * réponses, et trois conséquences différentes.
 *
 * | Verdict | Ce qu'il constate | Ce que le moteur en fait |
 * |---|---|---|
 * | `NoProducer` | aucune action, aucune tâche, aucun handler ne produit ce fait | la capacité est **inerte par vacuité**, la carte redevient jouable |
 * | ~~`OwnStandardMove`~~ | le fait ne vient que du Standard Move de l'unité **elle-même** (144) | la carte était jouable et **son** Move retenu — **retiré le 2026-08-25** |
 * | `EngineFact` | le fait se produit, et personne ne peut décliner ce qui le produit | la carte reste refusée (`UnemittedEvent`) |
 *
 * <a id="le-cas-2-est-vide"></a>
 * ## Le CAS 2 n'a plus d'exemple, et il est barré plutôt qu'effacé (task-37, 2026-08-25)
 *
 * `move_completed` (455) était son **unique** porteur — la table le disait, « *il est le seul du
 * corpus aujourd'hui* » — et il a gagné son émetteur (`GameEvent::MoveCompleted` `#le-cas-2`).
 * `Traveling Merchant` (ogn-185-298), la carte qui a fait naître cette décision en partie 95,
 * **bouge** : son Move n'est plus retenu.
 *
 * **Sa capacité ne part pas pour autant**, et c'est mesuré plutôt que supposé : le cri n'a **aucun
 * auditeur** au corpus — les 44 écoutantes de `move_completed` sont refusées à la compilation, 41
 * sur la forme nichée de leur `reference.role`. Ce que la levée du cas 2 donne est donc un **Move**,
 * pas un effet (`.agent/mesures.md#move-completed-sans-auditeur`).
 *
 * **Ce qui disparaît est le verdict, jamais la DOCTRINE.** « Un refus se pose sur la plus petite
 * action qui mentirait » est intact, et le cas 2 reste une **issue possible** — le jour où un
 * événement n'aura pour producteur qu'une action discrétionnaire de son propre objet, il se
 * réécrira. Le `case` a été retiré et non gardé vide parce qu'un verdict qu'aucun événement ne
 * porte est une branche que rien n'exerce, ce que `UnemittedEvent` refuse déjà par ailleurs à un
 * `case` qu'aucune carte n'écoute.
 *
 * **La ligne est barrée et non supprimée** parce que le raisonnement de ce tableau est ce qui
 * décidera du prochain cas : trois issues et non deux, et ce qui les sépare est *qui peut décliner
 * le geste qui produit le fait*.
 *
 * <a id="vacuite"></a>
 * ## `NoProducer` est un constat daté, pas une propriété de la règle
 *
 * Une capacité inerte par vacuité **redevient bloquante le jour où un émetteur ou un handler
 * naît** : c'est arrivé au `stun` (424) le 2026-09-05 — le handler écrit a fait exister le fait,
 * donc `unit_stunned` a quitté cet enum et les six capacités qui l'écoutaient ont cessé d'être
 * inertes (`UnemittedEvent` `#stun-est-parti`). C'est pourquoi
 * `riftbound:effects:coverage` compte ces cartes **à part** plutôt que de les fondre dans les
 * jouables, et pourquoi une tranche d'émetteurs re-mesure en les livrant — ce que la task-40 a fait
 * le 2026-08-26 pour les deux désignations de Combat, sans qu'aucune carte n'en profite
 * (`.agent/mesures.md#designations-sans-auditeur`).
 *
 * L'argument de vacuité n'est jamais « je n'ai pas trouvé » : le règlement range la plupart de ces
 * actions en **Limited Actions** que seul un Game Effect déclenche (424.2.a, 425.2.a, 427.2.a,
 * 428.4.a, 435.2.a, 442.3.a), et aucun `effectId` correspondant n'a de handler
 * (`ExecutableEffect`). Le fait ne peut donc pas se produire, il ne se trouve pas « pas encore ».
 *
 * <a id="conservateur"></a>
 * ## En cas de doute, `EngineFact`
 *
 * Le pire comportement possible reste celui que `EffectCompilationRefusal::UnemittedEvent` existe
 * pour empêcher : une carte jouable dont le texte promet quelque chose qui n'arrivera **jamais**,
 * sans erreur et sans trace. Un événement dont on hésite sur le producteur est donc rangé ici, et
 * l'hésitation est écrite dans le `case` qui la porte.
 */
enum EventProducer: string
{
    /**
     * **Rien ne produit ce fait** — la capacité ne peut pas partir, donc elle n'est rien.
     *
     * C'est le cas 1 de la décision (`#vacuite`). La carte redevient jouable, et le compteur
     * change de colonne au lieu de disparaître.
     */
    case NoProducer = 'no_producer';

    /**
     * **Le fait se produit, et rien ne peut l'empêcher** — la carte reste refusée.
     *
     * C'est le cas 3 : un Conquer (471.1), une désignation d'Attacker (466.2.c), une pioche de
     * tour (414.2.a), le début d'une phase. Aucun de ces faits n'est une action que le contrôleur
     * de la capacité pourrait décliner, donc le seul refus honnête porte sur la carte.
     */
    case EngineFact = 'engine_fact';
}
