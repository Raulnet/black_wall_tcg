<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Trigger;

/**
 * **Les événements que le corpus écoute et que ce moteur n'émet pas** — le complément exact de
 * `GameEvent`, et la table de « qui produirait quoi » que la décision du 2026-08-16 exigeait.
 *
 * <a id="pourquoi"></a>
 * ## Pourquoi une table, et pas une intuition
 *
 * Jusqu'ici, « cet événement n'est pas dans `GameEvent` » suffisait à refuser la carte entière.
 * C'était juste dans un sens et faux dans l'autre : `Traveling Merchant` (« *When I move, you may
 * discard 1 to draw 1* ») était injouable alors que **jouer** l'unité ne ment sur rien — elle entre
 * sur le Board, ce que la 359.2.c décrit et que ce moteur fait. Ce qui mentirait serait de la
 * laisser **bouger**, puisque le Move produirait le fait dont personne ne crie l'événement.
 *
 * Cet enum est ce qui rend la distinction calculable : chaque événement y porte le **producteur**
 * que ce moteur lui connaît (`EventProducer`), donc le refus peut se poser sur l'action plutôt que
 * sur la carte. Les issues sont documentées sur `EventProducer` `#grain`.
 *
 * **⚠️ Le paragraphe ci-dessus a perdu son exemple le 2026-08-25 (task-37), et il est gardé
 * entier.** `Traveling Merchant` est la carte qui a fait naître la doctrine du grain, et elle
 * **bouge** depuis que `move_completed` a son émetteur : ce fichier ne porte donc plus aucun
 * `OwnStandardMove`, et le cas 2 n'a plus d'exemple au corpus. La doctrine, elle, n'a pas bougé
 * d'un mot — un refus se pose toujours sur la plus petite action qui mentirait —, et
 * `EventProducer` `#grain` garde le tableau des trois cas avec la date à laquelle le deuxième s'est
 * vidé.
 *
 * <a id="les-designations-sont-parties"></a>
 * **⚠️ Et les DEUX désignations de Combat sont parties le 2026-08-26 (task-40, tranche 1)** :
 * `gains_attacker_designation` et `gains_defender_designation` ont leur émetteur
 * (`Cleanup::assignCombatDesignations()`, 464.2.c.3), donc elles ont rejoint `GameEvent`. Leurs
 * docblocks les ont suivies plutôt que d'être effacés — le précédent de `CardDiscarded`,
 * `UnitBuffed`, `BuffSpent`, `BecameMighty`, `Attached` et `MoveCompleted` — et le second portait
 * la phrase qui explique pourquoi le cas 3 était le bon verdict : « *on défend parce que
 * l'adversaire attaque* ». Elle reste vraie, et elle n'a jamais été un motif de silence : le refus
 * tombe parce que le cri existe, pas parce que la règle a changé.
 *
 * <a id="le-conquer-et-le-combat-gagne-sont-partis"></a>
 * **⚠️ Et `conquered` et `combat_won` sont partis le 2026-08-26 (task-40, tranche 2)** : le premier
 * est crié par `CombatProcess::conquer()` (469.1, le point unique des deux chemins — 466.5.d et
 * 348.2.a.1), le second par `resolveCombat()` à l'étape 466.3. `conquered` était **le plus écouté
 * des événements sans émetteur** de tout ce fichier (38 cartes au motif, 86 capacités dans les
 * artefacts), et son fait se produisait depuis la task-06 : les remesures CPU vs CPU comptent
 * 30 parties sur 30 finies par les points. Il aura donc attendu son cri quatorze tasks.
 *
 * **`combat_lost` (466.3.b) n'entre nulle part, et c'est une décision et non un oubli** : aucune
 * capacité du corpus ne l'écoute, donc l'écrire produirait un cri que rien n'entend et un `case`
 * de plus dans deux enums. La 466.3.b est calculée de fait — c'est le complément de la 466.3.a que
 * `resolveCombat()` évalue —, elle n'est simplement pas publiée.
 *
 * <a id="empowered-est-parti"></a>
 * **⚠️ Et `became_empowered` est parti le 2026-08-27 (task-41, tranche 1)** : la Game Action 441
 * est écrite (`Empower::perform()`) et son handler d'effet avec elle, donc l'événement a rejoint
 * `GameEvent` avec son docblock (`BecameEmpowered` `#empowered-releve`). C'est le premier départ
 * de ce fichier dont le fait ne se produit **encore jamais en partie** : les 67 cartes qui portent
 * un `empower` sont refusées plus tôt (`Empower` `#pas-encore-atteinte`), donc le cri est écrit et
 * sans appelant du corpus.
 *
 * **Ce n'est pas une entorse à la condition d'entrée de `GameEvent`**, qui porte sur le **moteur**
 * et jamais sur le corpus : le geste existe, à un endroit nommé, et c'est tout ce que l'enum
 * d'en face demande. `unit_buffed` et `buff_spent` y sont entrés dans les mêmes termes.
 *
 * <a id="returned-est-parti"></a>
 * **⚠️ Et `returned` est parti le 2026-08-31 (task-53)** : le handler `return` est écrit
 * (`ExecutableEffect::Return`) et son geste avec lui (`ReturnToHand::perform()`), donc l'événement a
 * rejoint `GameEvent` avec son docblock (`GameEvent::Returned` `#returned-releve`). C'est le
 * **premier** départ de ce fichier dont la règle citée ne soit **pas un numéro de Game Action** —
 * aucune règle ne nomme un « retour en main », la 454-458 ne couvrant que le Recall (qui va toujours
 * à la Base et que la 456 déclare ne pas être un Move). Ce que `GameEvent` cite à la place est la
 * règle du **fait** : la 124.1, l'objet qui franchit la frontière du Board.
 *
 * <a id="ferme"></a>
 * ## Fermé sur le corpus, et vérifié
 *
 * Les événements que les artefacts CardAst emploient se répartissent **sans reste** entre
 * `GameEvent` (ceux qui ont un émetteur) et cet enum (ceux qui n'en ont pas) — `UnemittedEventTest`
 * le vérifie sur les artefacts eux-mêmes plutôt que sur une liste
 * recopiée. Un set qui arriverait avec un événement neuf fait donc rougir ce test, et **en
 * attendant** la carte est refusée : `of()` rend `null` et le compilateur retombe sur son refus
 * historique, ce qui est le comportement sûr (`EventProducer` `#conservateur`).
 *
 * **Le nom de ce test était FAUX dans ce docblock jusqu'au 2026-08-25** — il citait un
 * `UnemittedEventTableTest` qui n'a jamais existé, et le fichier réel s'appelle
 * `UnemittedEventTest`. Une dérive de nom et non un test manquant : ce qui est décrit ici est bien
 * ce qu'il fait.
 *
 * <a id="stun-est-parti"></a>
 * **⚠️ Et `unit_stunned` est parti le 2026-09-05 (task-70, tranche 2)** : le handler `stun` est
 * écrit (`ExecutableEffect::Stun`) et son geste avec lui (`Stun::perform()`), donc l'événement a
 * rejoint `GameEvent` avec son docblock (`GameEvent::UnitStunned` `#stun-releve`).
 *
 * **C'est le départ que `#date` annonçait en exemple**, et il est le seul de ce fichier à l'avoir
 * été : la phrase disait « *écrire le handler `stun` (423) déplace `unit_stunned` et **referme** les
 * cartes qui l'écoutent* », ce qui est arrivé mot pour mot — les six capacités que
 * `riftbound:effects:coverage` comptait en `no_producer` ne sont plus inertes, donc leurs cartes
 * redeviennent refusées et la liste jouable raccourcit. Le compte des déclencheurs neutralisés
 * **descend**, et c'est le seul chiffre de ce dossier dont une remontée serait une bonne nouvelle
 * (`.agent/moteur.md#grain-action`).
 *
 * <a id="reveal-est-parti"></a>
 * **⚠️ Et `reveal` est parti le 2026-09-05 (task-72, tranche 2)**, le lendemain de `unit_stunned` et
 * pour la même raison : le handler `reveal` est écrit (`ExecutableEffect::Reveal`), donc le fait a
 * lieu et l'événement a rejoint `GameEvent` (`GameEvent::Reveal` `#reveal-releve`).
 *
 * **Il n'a REFERMÉ aucune carte, et c'est ce qui le distingue de `stun`** : ses deux écoutantes
 * (`sfd-018-221`, `sfd-175-221`) butent toutes deux ailleurs — la première est une `replacement`
 * (367), la seconde écoute depuis le **Main Deck**, qui n'est pas une zone qui écoute
 * (`.agent/moteur.md`, « Les zones qui écoutent »). Le compte des déclencheurs neutralisés ne bouge
 * donc pas d'un cran, et c'est un fait mesuré et non une prévision.
 *
 * <a id="chosen-est-parti"></a>
 * **⚠️ Et `chosen` est parti le 2026-09-06 (task-87, tranche 1)** — le **premier départ d'un
 * `EngineFact`** de ce fichier, et il ne ressemble à aucun des précédents. Les onze autres
 * attendaient un **geste** (un handler, une Game Action) ; celui-ci l'avait depuis la task-16 — la
 * 355.8 fait choisir des cibles à chaque sort ciblé —, et ce qui manquait était le **cri**. C'est
 * exactement ce que le verdict `EngineFact` disait : « *le fait se produit, rien ne peut
 * l'empêcher, la carte reste refusée* ».
 *
 * **Il n'a donc REFERMÉ aucune carte** — il n'y avait rien à refermer, un `EngineFact` ne rendant
 * jamais une capacité inerte (`EventProducer` `#grain`, cas 3) : les dix écoutantes étaient
 * refusées avant, **cinq sont entrées** (les cinq Irelia, Fervent — `sfd-225-221`,
 * `sfd-225-star-221`, `sfd-057-221`, `sfd-057a-221`, `ven-174-166`) et **cinq restent refusées sous
 * le nom de leur obstacle suivant** (`targeting_effect` ×2, `unsupported_node` ×1,
 * `unsupported_trigger_restriction: event_qualifier` ×1, `unsupported_trigger: role:any_player`
 * ×1). Le compte des déclencheurs neutralisés ne bouge pas d'un cran, et tout cela est **mesuré** :
 * 818 → 813 refusées, `docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md#mesures`.
 *
 * **Les cinq entrantes sont celles qui écoutent `chosen | unit_readied` en `logic: or`**, ce que la
 * tranche a mesuré avant d'écrire une ligne plutôt que de le supposer : `or` a un lecteur
 * (`RiftboundEffectCompiler` `#or-nest-pas-une-logique`, 383.2.a) et `unit_readied` un émetteur
 * (`GameEvent::UnitReadied`, 415), donc il ne manquait que ce cri-ci.
 *
 * Ce que `GameEvent::Chosen` a dû trancher et que ce fichier ne portait pas est le **moment** :
 * aucune règle ne date « chosen », donc c'est le moteur qui le date (`GameEvent::Chosen`
 * `#a-la-finalisation`).
 *
 * <a id="recycle-et-draw-sont-partis"></a>
 * **`recycle` et `draw` sont partis le même jour (task-87, tranche 2)** — les deux derniers
 * `EngineFact` que le moteur FAISAIT sans le dire, et leur départ tranche la question que ce
 * fichier ne posait pas : le **GRAIN** du cri. La 416.1 décrit **une** action qui déplace « *one
 * or more cards* », donc un recyclage crie par **ACTE** (⚖️ n°2) ; la 413.1 écrit « *a single
 * card* », donc une pioche crie par **CARTE** (⚖️ n°3) — et `Frigid Jewel` compte « *your second
 * card each turn* », ce qu'un cri par acte ne saurait pas dire. Les deux raisonnements sont sur
 * `GameEvent::Recycle` `#un-cri-par-acte` et `GameEvent::Draw` `#un-cri-par-carte`.
 *
 * **Il reste DEUX `EngineFact`** — `ability_activated` (399) et `left_board` (351.1) —, chacun un
 * cadrage à part.
 *
 * <a id="date"></a>
 * ## Chaque verdict est daté du moteur qui le porte
 *
 * Un `NoProducer` dit « aujourd'hui, rien ne fait arriver ça ici » — pas « la règle l'interdit ».
 * Écrire le handler d'un des dix restants déplace son événement vers `GameEvent` et **referme** les
 * cartes qui l'écoutent. C'est arrivé **deux fois en deux jours** — `stun` (`#stun-est-parti`) puis
 * `reveal` (`#reveal-est-parti`) —, c'est la re-mesure qu'une tranche d'émetteurs doit faire en les
 * livrant, et c'est pourquoi `riftbound:effects:coverage` compte ces cartes dans une colonne à
 * elles.
 *
 * <a id="cleanup-started-est-parti"></a>
 * ## Un `case` part aussi quand il cesse d'avoir une CARTE, et pas seulement un émetteur
 *
 * `cleanup_started` (318) est parti le 2026-09-04 sans gagner d'émetteur, ce qu'aucun départ
 * précédent n'avait fait. Les dix cartes qui disaient « *At the end of your turn* » étaient rangées
 * sous cet identifiant par la grammaire ; elles nomment en réalité l'Ending Step (317.1.a) et la
 * task-60 les y a déplacées, laissant le `case` avec **ZÉRO écoutante**.
 *
 * C'est exactement ce que `UnemittedEventTest` `#no_verdict_exists_without_a_card` interdit — « *un
 * `case` ajouté « pour la suite » est un verdict que personne n'a confronté à une carte réelle* » —
 * donc le retirer était le geste, et non lui écrire une exception. **Rien n'est perdu par le
 * retrait** : `of()` rend désormais `null` sur cet identifiant, et le compilateur retombe sur son
 * refus historique (`RiftboundEffectCompiler::inertOrRefused()`), c'est-à-dire la **même** réponse
 * qu'un verdict `EngineFact` produisait. L'identifiant reste au dictionnaire pour ses alias
 * (« *cleanup occurs* », « *special cleanup* », « *combat cleanup* ») ; le jour où une grammaire en
 * produira un, `test_every_event_the_corpus_listens_for_is_accounted_for` rougira, ce qui est
 * précisément le signal qu'il est écrit pour donner.
 *
 * **Ne PAS l'émettre est une décision et pas un oubli** : la 319 rend un Cleanup Outstanding après
 * chaque Move, résolution et transition, donc un cri y produirait des dizaines de faits par tour que
 * rien n'entend. `EventProducer` `#vacuite` demande de re-mesurer cette vacuité au prochain
 * chantier d'émetteurs plutôt que de la tenir pour acquise.
 */
enum UnemittedEvent: string
{
    /**
     * 399 / 429 — une capacité activée est posée sur la Chain et traitée.
     *
     * **Ambigu, donc refusé** (`EventProducer` `#conservateur`). Les seules capacités activées de ce
     * moteur sont les deux de la 164.2 que porte toute rune de base, et la 429.2 les fait résoudre
     * **hors** de la Chain — sous la lettre du dictionnaire (« *put on the Chain and processed* »),
     * aucune n'est donc produite. Mais le fait « un joueur a activé une capacité » se produit bel et
     * bien à chaque Main Phase, et trancher que non pour une seule carte du corpus ne vaut pas le
     * risque.
     */
    case AbilityActivated = 'ability_activated';

    /**
     * 427 — une carte est placée en Banishment.
     *
     * 427.4.a : Limited Action, réservée aux Game Effects. La zone `Banishment` existe sur
     * `Player`, et **rien** ne l'écrit hors d'un test de sérialisation.
     */
    case Banish = 'banish';

    /**
     * 421 — une carte est posée face cachée à un Battlefield qu'on contrôle.
     *
     * L'action Hide est **discrétionnaire** (421.2) et n'est pas écrite : rien ne peuple la
     * `FacedownZone`, ce que `.agent/roadmap.md` nomme déjà comme le verrou de la 811.
     */
    case CardHidden = 'card_hidden';

    /**
     * Une carte est vue en regardant le dessus du deck sans la piocher.
     *
     * **Aucune règle ne nomme ce moment** — le dictionnaire le dit lui-même —, et rien ici ne
     * regarde le dessus d'un deck.
     */
    case CardSeenWhileLooking = 'card_seen_while_looking';

    /**
     * 351.1 — le pendant symétrique : un Game Object cesse d'en être un.
     *
     * Se produit à chaque Kill (`Game/Action/Kill`), qui envoie le permanent au Trash à la
     * sous-étape 323.5.
     */
    case LeftBoard = 'left_board';

    /**
     * 710 — la Might d'un objet **change**, quel que soit le sens et quelle que soit la valeur.
     *
     * <a id="might-changed-relu"></a>
     * **Son motif a été REMPLACÉ le 2026-08-25 (task-25) et son verdict tenu**, ce qui est la
     * troisième fois que ce fichier le fait. Il disait « même vacuité que `BecameMighty` … rien ici
     * ne modifie une Might » : les deux moitiés sont mortes le même jour — quatre choses modifient
     * une Might depuis la task-23, et `became_mighty` a son émetteur depuis cette tranche-ci.
     *
     * Ce qui reste vrai est plus étroit, et c'est ce qui distingue les deux règles :
     * `Cleanup::observeMight()` compare une Might à celle du Cleanup précédent et ne crie qu'au
     * **franchissement de 5 vers le haut** (709). Un `might_changed` demanderait de crier à chaque
     * delta, dans les deux sens, et rien ne le fait — l'y adosser ferait passer pour un changement
     * ce qui n'est qu'un seuil, et se tairait sur toutes les variations qui ne le traversent pas.
     * Le fait ARRIVE, donc, et personne ne le crie : c'est la même lecture que celle que
     * `became_mighty` a portée pendant trois tranches, un cran plus bas.
     */
    case MightChanged = 'might_changed';

    /**
     * L'événement, ou `null` si ce vocabulaire ne le connaît pas.
     *
     * `tryFrom()` sous un autre nom, et il porte le sens : un identifiant inconnu **doit** faire
     * refuser la carte, parce qu'on ne sait alors rien de son producteur (`EventProducer`
     * `#conservateur`).
     */
    public static function of(string $eventId): ?self
    {
        return self::tryFrom($eventId);
    }

    /**
     * Ce qui, dans ce moteur, ferait arriver ce fait — le verdict de la décision du 2026-08-16.
     *
     * Le `match` est exhaustif par construction : ajouter un `case` sans lui donner de verdict ne
     * compile pas, ce qui est exactement la garantie qu'on veut d'une table.
     *
     * <a id="deux-verdicts-depuis-la-37"></a>
     * **Il ne rend plus que DEUX verdicts depuis le 2026-08-25 (task-37)**, et c'est la table qui a
     * rétréci, pas la doctrine : `move_completed` était l'unique porteur d'`OwnStandardMove` — le
     * **cas 2** de `EventProducer` `#grain` — et il a gagné son émetteur
     * (`GameEvent::MoveCompleted` `#le-cas-2`). Le cas 2 n'a donc plus aucun exemple, et
     * l'énumération l'a perdu avec lui : un verdict qu'aucun événement ne porte est une branche que
     * rien n'exerce, ce que ce fichier refuse par ailleurs à un `case` sans carte qui l'écoute.
     */
    public function producer(): EventProducer
    {
        return match ($this) {
            self::Banish,
            self::CardHidden,
            self::CardSeenWhileLooking,
            self::MightChanged => EventProducer::NoProducer,

            self::AbilityActivated,
            self::LeftBoard => EventProducer::EngineFact,
        };
    }

    /** Le numéro de règle qui définit ce fait — celui que le dictionnaire d'événements cite. */
    public function rule(): string
    {
        return match ($this) {
            self::AbilityActivated => '399',
            self::Banish => '427',
            self::CardHidden => '421',
            self::CardSeenWhileLooking => '—',
            self::LeftBoard => '351.1',
            self::MightChanged => '710',
        };
    }
}
