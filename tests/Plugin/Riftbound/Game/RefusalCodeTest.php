<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game;

use App\Plugin\Riftbound\Game\RefusalCode;
use PHPUnit\Framework\TestCase;

/**
 * Le recensement des refus — **pas de site sans code, pas de code sans site**.
 *
 * Il lit les sources plutôt que d'exercer le moteur, et c'est délibéré : la question posée n'est
 * pas « ce refus-là se comporte-t-il bien » (les tests du moteur s'en chargent, refus par refus)
 * mais « en existe-t-il un que personne n'a nommé ». Aucun test de comportement ne peut y
 * répondre, puisqu'un refus anonyme est justement celui qu'on a oublié d'écrire.
 *
 * **Les deux sens comptent autant l'un que l'autre.** Un site sans code rendrait un `422` qu'un
 * écran ne saurait pas distinguer d'un autre ; un code qu'aucun site ne lève serait une promesse
 * d'API que rien ne tient — la discipline « dérivé, jamais inventé d'avance » qui vaut pour
 * `AwaitingKind::producers()`, pour les dictionnaires du pipeline CardAst et pour
 * `resources/deck-baseline/`. Les codes des refus **futurs** naissent avec leur tranche
 * (`docs/tasks/task-01`), donc ce test doit rougir quand une tranche ajoute un refus, et c'est ce
 * qu'on lui demande.
 *
 * La table ci-dessous **est** le recensement : elle se lit comme la liste des endroits où ce
 * projet dit non, et un `throw` ajouté ailleurs la fait échouer tant qu'il n'y figure pas.
 */
final class RefusalCodeTest extends TestCase
{
    /**
     * Chaque site de refus, dans l'ordre du fichier, avec le code qu'il porte.
     *
     * `propagated` est un refus qui en relaie un autre sans le réécrire : le puits de
     * `RiftboundApplySessionAction::refuse()` et les deux `catch` qui lui repassent `$e->refusalCode`.
     * Traduire un code au moment où on le rattrape ferait dire à l'API autre chose qu'à la règle.
     *
     * @var array<string, list<string>>
     */
    private const SITES = [
        'src/Plugin/Riftbound/Game/Action/AddAbilities.php' => [
            'CardAlreadyExhausted',   // 416.1
            'CardAlreadyExhausted',   // 416.1 — le geste à montant (task-171, `#payer-pour-ajouter`)
            'CostNotPayable',         // 204.3.a — un montant que le pool ne paie pas
            'CardAlreadyReadied',     // 416.1
            'AddedResourcesSpent',    // 430.1
            'RuneNotFloating',        // 417.1
            'RecycledRuneMoved',      // 417.1.b
            'AddedResourcesSpent',    // 164.2.b
            'CardNotOnBoard',         // 107.1.c
        ],
        // 427 / 702.2 — les deux gestes du compteur de Buff, et UN SEUL refus pour les deux.
        // `place()` ne lève jamais (427.2.a laisse un Game Effect buffer n'importe quelle unité,
        // `Buff` `#pas-de-refus`) ; `spend()` refuse le siège qui ne contrôle pas l'unité, ce que
        // la 702.2.b.2 écrit en toutes lettres. Une unité SANS compteur n'est pas un refus des
        // deux côtés — la 427.1.c et la 702.2.b.1 en font une issue silencieuse.
        'src/Plugin/Riftbound/Game/Action/Buff.php' => [
            'UnitNotControlled',      // 702.2.b.2
        ],
        // 423 — la Game Action de la tranche 7b. Un seul refus : la carte nommée n'est pas dans la
        // main de ce siège. La main VIDE n'en est pas un — la 423.4 en fait une instruction
        // ignorée, appliquée au moment où la résolution se suspend (`PlayCard`
        // `#quatre-vingt-deux-quatre`).
        'src/Plugin/Riftbound/Game/Action/Discard.php' => [
            'NotInHand',              // 423.1
        ],
        // 422 / 811.1.b — le Hide. Les QUATRE prérequis de la 811.1.b qui peuvent être contournés,
        // dans l'ordre du règlement : le moment (« *on your turn during an Open State* »), la zone
        // d'origine (422.2.a), le lieu non contrôlé (107.3.c), sa zone déjà occupée (107.3.b), et le
        // pool qui ne couvre pas (445.1). Le mot-clef `[Hidden]` imprimé n'en est PAS un : il se lit
        // au corpus, donc l'offre seule le sait (`RiftboundHideView`), et `Game/` n'a rien à en
        // dire (§7.3).
        'src/Plugin/Riftbound/Game/Action/Hide.php' => [
            'CostNotPayable',         // 445.1
            'WrongTurnPosition',      // 811.1.b
            'NotInHand',              // 422.2.a
            'IllegalLocation',        // 107.3.c
            'IllegalLocation',        // 107.3.b
        ],
        // 144 — le Standard Move. Trois refus et pas un de plus : le moment (144.1), l'objet
        // (448.1) et la destination (144.4). Le COÛT n'en est pas un — une unité épuisée n'a
        // simplement aucune destination (`StandardMove::destinations()`), ce qui la retire de
        // l'offre plutôt que de la refuser après coup.
        'src/Plugin/Riftbound/Game/Action/StandardMove.php' => [
            // 144.3 (task-232) — le Move SIMULTANÉ, `performSimultaneous()` : le moment, une unité qui ne peut pas
            // rejoindre la destination commune (144.3.a), moins de deux unités, une taxe que le pool ne couvre pas
            // (204.4.c). L'offre ne les sert pas ; ces refus gardent qui contournerait la liste.
            'WrongTurnPosition',      // 144.1
            'IllegalLocation',        // 144.3.a
            'ActionNotOffered',       // 144.3
            'ActionNotOffered',       // 204.4.c
            'WrongTurnPosition',      // 144.1
            'CardNotOnBoard',         // 448.1
            'IllegalLocation',        // 144.4
        ],
        'src/Plugin/Riftbound/Game/Chain/ChainProcess.php' => [
            'NoPriority',             // 312.1
        ],
        'src/Plugin/Riftbound/Game/Play/PlayCard.php' => [
            // 054.1 (task-145, schéma 1.54) — le refus DOUBLÉ du droit retiré à un JOUEUR
            // (`#un-droit-retire-a-un-joueur`) : l'offre ne porte pas la carte, donc ce refus n'est
            // atteignable qu'en la contournant — le code des énumérateurs.
            'ActionNotOffered',
            // 054.1 / 762 (task-204) — le sort NOMMÉ par une source adverse, le même refus doublé
            // (`PermissionRestrictions` `#le-sort-nomme`).
            'ActionNotOffered',
            // 204.3.a / 445.1 (task-158) — `payChosenAmount()` : l'instruction ne demande aucun montant,
            // ou le pool ne couvre pas le X nommé (`CostGatedInstruction` `#un-montant-choisi`).
            'ActionNotOffered',
            'CostNotPayable',
            // 445.1 (task-145) — le prix d'un « *unless its controller pays [2]* », payé du pool du
            // PAYEUR (`#payer-le-prix`) : le même code que les autres paiements.
            'CostNotPayable',
            // 383.3.a (task-52) — payer le coût OPTIONNEL d'une capacité déclenchée. Le même code
            // que la 358.2 plus bas, et pour la raison qui l'y met déjà : le `rule` dit QUI refuse
            // (la 445.1 ici), le code dit CE QUI n'allait pas.
            'CostNotPayable',
            // 832.1.c.2 (task-224) — `answerShowOff()` : rien n'attend de `[Show Off]`, ou pas ce siège-là.
            'NobodyIsAwaited',
            'NotYourSeat',
            // 383.3.a — et les deux gardes de l'ouverture : rien n'attend de réponse, ou ce n'est
            // pas ce siège-là. Ils arrivent AVANT ceux de la 423.1.a parce que la question du coût
            // optionnel se pose avant qu'aucune résolution ait commencé.
            'NobodyIsAwaited',
            'NotYourSeat',
            // 383.3.a.3 (task-81 T2) — LES MÊMES TROIS, pour la même question à un autre moment :
            // le coût qu'un « you may » demande EN RÉSOLUTION. Le pool ne porte pas ce que l'offre
            // avait promis (445.1), rien n'attend, ou ce n'est pas ce siège-là. Ce qui les
            // distingue des trois d'au-dessus est la RÈGLE citée, jamais le code — le `rule` dit
            // qui refuse, le code dit ce qui n'allait pas (`RefusalCode` `#codes`).
            'CostNotPayable',
            'NobodyIsAwaited',
            'NotYourSeat',
            // 762 / 763 (task-204) — nommer en résolution (`PlayCard` `#nommer`, `RiftboundNamingChoice`).
            'NobodyIsAwaited',
            'NotYourSeat',
            'ActionNotOffered',
            // 423.1.a — la réponse à une résolution suspendue (tranche 7b) : rien n'attend, ou ce
            // n'est pas ce siège-là qu'on attend.
            'NobodyIsAwaited',
            'NotYourSeat',
            // 437.1 (task-61 T3) — la carte désignée n'est PAS sur le dessus du Main Deck. Le même
            // code que les trois `ActionNotOffered` des énumérateurs, et pour la même raison : la
            // liste a été construite une fois, et ce refus n'est atteignable qu'en la contournant.
            'ActionNotOffered',
            // 417.6 (task-102) — la carte désignée n'est PAS dans le Trash de ce siège. Le même
            // code que le `recyclePredicted()` juste au-dessus, et pour la même raison : la liste
            // a été construite une fois ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundActivationCostChoice}),
            // et ce refus n'est atteignable qu'en la contournant.
            'ActionNotOffered',
            // 429.1.a (task-149) — l'objet désigné pour un Kill de COÛT n'est pas un ami du Board
            // (`PlayCard` `#tuer-pour-payer`) : le troisième jumeau, le même code.
            'ActionNotOffered',
            // 702.2.b (task-151) — l'unité désignée pour dépenser un buff de COÛT n'est pas une amie
            // buffée du Board (`PlayCard::spendBuffForCost()`) : le jumeau du Kill juste au-dessus.
            'ActionNotOffered',
            // 415.4 (task-156) — l'objet désigné pour un épuisement de COÛT n'est pas un ami prêt du
            // Board (`PlayCard` `#epuiser-pour-payer`) : le jumeau du buff juste au-dessus.
            'ActionNotOffered',
            // 124 (task-165) — l'objet désigné pour un renvoi en main de COÛT n'est pas un ami du
            // Board (`PlayCard` `#rendre-pour-payer`) : le jumeau de l'épuisement juste au-dessus.
            'ActionNotOffered',
            // 428.1 (task-213) — `banishForCost()` : la carte désignée n'est pas dans le Trash du siège (`#bannir-pour-payer`).
            'ActionNotOffered',
            // 417.6 (task-156) — `recycleFromTrash()` : rien n'attend, pas ce siège, ou une carte qui
            // n'est pas dans son Trash (`PlayCard` `#recycler-du-trash`).
            'NobodyIsAwaited',
            'NotYourSeat',
            'ActionNotOffered',
            // 417.3 — les deux gardes d'`assertRecycling()`, jumelles de celles de la 423.1.a
            // ci-dessus et de celles de la 437.1 au-dessus : une liste peut être contournée, une
            // règle non.
            'NobodyIsAwaited',
            'NotYourSeat',
            // 417.3 — le Trash ne porte pas de quoi payer. Le même code que la 358.2 et la 383.3.a,
            // et pour la même raison : le `rule` dit QUI refuse, le code dit CE QUI n'allait pas.
            // Il double la garde de l'offre (`RiftboundActivations` `#completable`), qui a déjà
            // écarté la capacité — la 403.3 étant lue avant que l'item existe.
            'CostNotPayable',
            // 403.3 (task-114) — son JUMEAU sur l'autre zone : la MAIN ne porte pas de quoi payer
            // une défausse de coût. Même code, autre `rule` — le règlement n'écrit la phrase de la
            // 417.3 que pour le recyclage, donc une défausse impayable tombe sous la règle générale
            // ({@see \App\Plugin\Riftbound\Game\Play\ActivationDiscard} `#quatre-cent-deux-trois`).
            'CostNotPayable',
            // 425.4.a (task-99) — la carte désignée n'est PAS parmi celles qu'on regarde. Le même
            // code que le `recyclePredicted()` juste au-dessus, et pour la même raison : les deux
            // répondent à la MÊME question (437.1) avec un autre geste, donc le même contournement.
            'ActionNotOffered',
            // 437.1 (task-150) — la carte GARDÉE d'un lot que CHAQUE joueur regarde (`PlayCard`
            // `#chaque-siege-regarde`) : « aucune » n'est pas une réponse, et une carte hors lot non plus.
            'ActionNotOffered',
            'ActionNotOffered',
            // 370.1.b (task-189) — `recycleLooked()` : la carte désignée n'est PAS celle du dessus que le
            // regard d'un Replacement ouvre (`PlayCard` `#regarder-avant-de-reveler`) — le même
            // contournement que le `recyclePredicted()` plus haut, donc le même code.
            'ActionNotOffered',
            // 355.14.e / 355.14.f (task-145) — `assignSplit()` : rien n'attend de répartition,
            // pas ce siège-là, ou une part que l'offre ne porte pas (une liste peut être contournée).
            'NobodyIsAwaited',
            'NotYourSeat',
            'ActionNotOffered',
            // 417.5.a (task-175) — `orderRecycledRune()` : aucune rune n'attend son ordre, pas son
            // propriétaire, ou une rune qui n'attend pas (`PlayCard` `#lordre-des-runes`).
            'NobodyIsAwaited',
            'NotYourSeat',
            'ActionNotOffered',
            // 412.1 (task-154) — `designateForEachSeat()` : rien n'attend que chaque siège désigne,
            // pas ce siège-là, ou un objet qu'il ne contrôle pas (une liste peut être contournée).
            'NobodyIsAwaited',
            'NotYourSeat',
            'ActionNotOffered',
            // 412.1 (task-162) — `keepForEachSeat()` : un objet que ce siège ne peut pas GARDER à cette
            // question (`PlayCard` `#chaque-siege-garde`) ; une liste peut être contournée.
            'ActionNotOffered',
            // 437.1 (task-136) — la carte désignée n'est PAS parmi celles du LOT, c'est-à-dire
            // plus sur le dessus du Main Deck. Troisième jumelle du `recyclePredicted()` et du
            // `takeRevealed()` ci-dessus, et pour la même raison : les trois répondent à la MÊME
            // question avec trois gestes, donc le même contournement.
            'ActionNotOffered',
            // 355.9 (task-158) — la carte désignée dépasse la borne de Might de la prise
            // (`PoolSelection` `#une-borne-de-might`) : la garde double la liste.
            'ActionNotOffered',
            // 124 / 355.13 — « aucune » répondue à une instruction qui n'est pas un « you may ».
            // L'offre ne porte alors aucun `keep`, et la garde double la liste.
            'ActionNotOffered',
            // 437.1 — les deux gardes de `assertPredicting()`, jumelles de celles de la 423.1.a
            // ci-dessus : une liste peut être contournée, une règle non.
            'NobodyIsAwaited',
            'NotYourSeat',
            // 448.1 (task-73 T1) — la case nommée n'est PAS une Location que ce Move peut
            // atteindre. Le même code que le `recyclePredicted()` juste au-dessus, et pour la même
            // raison : la liste a été construite une fois
            // ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundLocationChoice}
            // `#un-seul-lecteur`), et ce refus n'est atteignable qu'en la contournant.
            'ActionNotOffered',
            // 451.1 — les deux gardes d'`assertNamingALocation()`, TROISIÈMES jumelles des deux
            // paires ci-dessus. Le `rule` change (451.1 et non 423.1.a ou 437.1), les codes non :
            // ce qui n'allait pas est le même — personne n'attend, ou pas ce siège-là.
            'NobodyIsAwaited',
            'NotYourSeat',
            // 358.5 — la reprise (sous-tranche 5.1.5) : un seul code pour les trois façons de
            // n'avoir rien à défaire, parce qu'elles ont la même réponse d'écran.
            'NothingToWithdraw',
            'CostNotPayable',         // 358.2
            // 420.1.a / 829.1.b (task-65) — la carte EST au Trash, et rien n'autorise à l'en
            // jouer. Il précède `NotInHand` parce que `fromOrigin()` distingue les deux avant de
            // rendre le refus générique ({@see \App\Plugin\Riftbound\Game\RefusalCode}
            // `#pas-le-meme-refus`).
            'NotPlayableFromTrash',
            'NotInHand',              // 354
            // 357.2 / 415.4 / 702.2.b.1 (task-29, tranche 2) — un coût NON STANDARD incomplétable.
            // Le même code que la 358.2 juste au-dessus, et c'est le contrat de `RefusalCode` : le
            // `rule` dit QUI refuse — la règle du coût, `ActivationCost::rule()` — et le code dit
            // CE QUI n'allait pas, « ce coût ne peut pas être payé ». Un joueur n'a pas à
            // distinguer un Rune Pool trop court d'une source déjà épuisée : dans les deux cas le
            // geste attend autre chose.
            'CostNotPayable',         // 415.4 / 702.2.b.1
            // 730.2 (task-64, tranche 3) — la QUATRIÈME forme de la 357.2 : l'XP que le contrôleur
            // dépense. Le même code une troisième fois, et pour la troisième fois la même raison —
            // ce qui bouge est le `rule` (730.2), pas ce qui n'allait pas.
            'CostNotPayable',         // 730.2
            // 356.2.b / 805.2 (task-42, tranche 1) — un coût additionnel DÉCLARÉ que la carte
            // n'offre pas. Le SECOND code neuf de ce dossier après `CardAlreadyEmpowered`, et pour
            // une raison voisine : les trois qu'on aurait pu réemployer décrivent un **moment**
            // (`not_a_reaction`), une **destination** (`illegal_location`) ou un **pool**
            // (`cost_not_payable`), et celui-ci décrit ce que la CARTE offre — un défaut qui ne
            // s'ouvrira jamais, quel que soit le tour ou le pool (`RefusalCode`
            // `#pas-cost-not-payable`).
            //
            // Il est levé en QUATRIÈME dans `begin()`, après la zone (420.1.a), le timing
            // (338.1.a.2) et la Location (355.2.a) : l'ordre du Process of Play, alors que ce
            // recensement suit l'ordre du FICHIER — d'où sa place ici, avant les trois.
            'AdditionalCostNotOffered', // 356.2.b / 805.1.b
            // 356.2.b.1 (task-206) — la provenance d'une forme : déclarée ≠ offerte, puis l'objet du Board parti
            // (`PlayCard` `#la-provenance`).
            'AdditionalCostNotOffered', // 356.2.b.1
            'AdditionalCostNotOffered', // 356.2.b.1 / 366.1
            'IllegalLocation',        // 355.2.b (task-206, aucun lieu n'offrait le coût déclaré)
            'NotAReaction',           // 338.1.a.2
            // 380 / 381 / 145.2 / 151.2 (task-29) — les trois refus d'une ACTIVATION, dans l'ordre
            // de leur portée. Deux d'entre eux réemploient un code posé ailleurs, ce que
            // `RefusalCode` `#codes` prévoit : le `rule` dit QUI refuse, le code dit CE QUI n'allait
            // pas. « Cette source n'est pas sur mon Board » est le même défaut d'écran que la
            // 107.1.c d'`AddAbilities`, et « ce n'est pas mon tour » celui de la 316.5.b.
            'CardNotOnBoard',         // 380 — la source n'est ni à la Base ni à un Battlefield
            // 190.6.a / 190.6.c (task-215) — la capacité d'un Battlefield : à son contrôleur, ou au joueur du tour
            // qu'elle nomme (« *Each player may use this ability once on their turn* », `#la-capacite-dun-lieu`).
            'CardNotOnBoard',         // 190.6.a — ni contrôleur du lieu, ni nommé par la capacité
            'WrongTurnPosition',      // 190.6.c / 304 — « on their turn »
            // 377.2.b (task-41, tranche 2) — la condition d'usage de la capacité. **Le seul des
            // quatre refus d'activation à porter un code neuf**, et c'est la stance de la 416.1 :
            // les trois autres réemploient un code posé ailleurs parce qu'ils décrivent le MOMENT
            // ou la SOURCE, celui-ci décrit un **état** de l'objet que rien d'autre ne nomme.
            // Il est levé AVANT les trois de `assertActivationTiming()` dans le fichier et APRÈS
            // eux à l'exécution : ce recensement suit l'ordre du fichier, l'appelant celui de la
            // portée (`PlayCard` `#restriction`).
            // 812.1.c (task-144) — la seconde condition d'usage, `[Legion]` : un `throw` à elle,
            // posé avant celui de la 827.1.c.1 (`PlayCard::assertUseRestriction()`).
            'NoOtherCardFinalized',   // 377.2.b / 812.1.c
            'SourceNotAtABattlefield', // 377.2.b — « only while I'm at a battlefield » (task-148)
            'AbilityAlreadyUsedThisTurn', // 377.2.b — « Use only once per turn » (task-165)
            'CardAlreadyEmpowered',   // 377.2.b / 827.1.c.1
            'NotYourSeat',            // 381 — « *on the Controlling Player's Turn* »
            'NotDuringShowdown',      // 145.2 / 151.2 — « *and not during a Showdown* »
            'NotAReaction',           // 381 — « *during an Open State* » (310.2)
            // 149.2 (task-38) — « *Gear can only be played to a player's Base* ». **Un TROISIÈME
            // site pour ce code**, et il est posé AVANT celui de la 355.2.a parce qu'ils ne
            // refusent pas la même chose : la 355.2.a laisserait entrer un Gear à un Battlefield
            // que ce siège contrôle, ce que la 149.2 interdit quel qu'en soit le contrôleur.
            // 054.1 / 054.2 (task-100) — « *Can't beats Can* », et le SEUL refus de Location qui
            // se pose avant la Base : « *Play me only to a battlefield you conquered this turn* »
            // retire ce que la 355.2.a donnait sans condition. Même code que les trois voisins,
            // pour la raison qui les réunit déjà — « cette Location n'est pas offerte ».
            'IllegalLocation',        // 054.1
            'IllegalLocation',        // 355.2.b (task-206, la Location qu'un coût offert impose)
            // 811.1.d.1 / 811.1.d.1.a (task-135) — une carte jouée depuis sa FACE CACHÉE doit
            // l'être au Battlefield où elle était cachée, gear compris. Même code que ses quatre
            // voisins et pour la même raison — « cette Location n'est pas offerte » —, et il est
            // posé APRÈS la 054.1 et AVANT la 149.2 : la règle nomme elle-même ce qu'elle
            // **écarte** (« *overrides the normal restriction that gear have* »), donc il doit
            // rendre avant que ce refus-là ne soit lu.
            'IllegalLocation',        // 811.1.d.1
            // 830.1.b (task-222) — « *Play … this only to a battlefield* » : un gear `[Deploy]` refusé à la Base, posé
            // AVANT la 149.2 que son mot-clef écarte (`PlayCard` `#le-gear-deploye`).
            'IllegalLocation',        // 830.1.b
            'IllegalLocation',        // 149.2
            'IllegalLocation',        // 355.2.a
            // 822.3 — la Location d'Ambush relue à la finalisation. **Le même code que la 355.2.a
            // ci-dessus, et deux règles derrière** : c'est le contrat que `RefusalCode` énonce —
            // le `rule` dit QUI refuse, le code dit CE QUI n'allait pas, et « cette Location n'est
            // pas offerte » est le même défaut aux deux moments. Un code neuf aurait obligé l'écran
            // à traduire deux fois la même phrase.
            'IllegalLocation',        // 822.3
        ],
        'src/Plugin/Riftbound/Game/Turn/RiftboundTurnEngine.php' => [
            'WrongTurnPosition',      // 303
            'ChainNotEmpty',          // 305
            'NobodyIsAwaited',        // 305
            'NotYourSeat',            // 316.5.b
        ],
        // 377 — l'appartenance d'un `activate:{instance}:{index}` à ce que le plateau offrait. Même
        // stance que les autres `assertLegal*` : la légalité a été établie en construisant la
        // liste, donc ce refus n'est atteignable qu'en la contournant.
        'src/Plugin/Riftbound/Service/GameSetup/RiftboundActivateAction.php' => [
            'ActionNotOffered',       // 377
        ],
        'src/Plugin/Riftbound/Service/GameSetup/RiftboundAddAbilityAction.php' => [
            'CardNotOnBoard',         // 107.1.c
            'UnknownAbilityVerb',     // 316.5.a
            'CardAddsNothing',        // 430.2
            'CardAddsNothing',        // 204.3.a — la carte ne paie aucun montant pour ajouter (task-171)
            'RuneDomainUnknown',      // 164.2.b.1
        ],
        // 117 — le siège CPU qu'on ne peut pas faire décider. Le site a QUITTÉ
        // `RiftboundCpuMulligan` à la task-07 : un profil de siège couvre les cinq genres de
        // décision, donc la question « ce siège peut-il répondre ? » ne pouvait plus vivre dans la
        // classe qui n'en traite qu'un.
        'src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php' => [
            'SeatCannotDecide',       // 117
        ],
        'src/Plugin/Riftbound/Service/GameSetup/RiftboundApplySessionAction.php' => [
            'SessionHasNoState',      // 110
            // 408.2 / 408.4 (task 3.3) — le temps déclaré : hors d'une partie en cours, ou une seconde fois. La
            // déclaration n'est plus offerte ; un code neuf demanderait sa ligne dans `REFUSALS` d'`api.js`.
            'ActionNotOffered',
            'NotYourSeat',            // 117
            'propagated',             // le refus de `decisionFor()`, relayé
            'NobodyIsAwaited',        // 303
            'NotYourSeat',            // 337.1, 312.1 ou 316.5.b, selon ce qu'on attend du siège
            'propagated',             // le refus de l'action elle-même, relayé
            'ActionNotOffered',       // 371.2.a (task-160) — un tap que la question d'un Replacement n'offre pas
            'propagated',             // le puits : il refuse avec le code qu'on lui donne
        ],
        // 423.1.a — l'appartenance d'un `choice:{rang}:{instance}` à ce que la main offrait. Même
        // site et même code que son jumeau de la 355.8 : la liste a été construite une fois, et la
        // recontrôler produirait une seconde lecture de la 423.1 qui finirait par diverger.
        'src/Plugin/Riftbound/Service/GameSetup/RiftboundChoiceActions.php' => [
            'ActionNotOffered',       // 423.1.a
        ],
        // 451.1 — l'appartenance d'un `location:{rang}:{id}` à ce que le Board offrait. Même site et
        // même code que ses jumeaux de la 355.8, de la 423.1.a et de la 355.3 : la liste a été
        // construite une fois (`RiftboundLocationChoice` `#un-seul-lecteur`), et un identifiant
        // bien formé n'est pas un identifiant offert.
        'src/Plugin/Riftbound/Service/GameSetup/RiftboundLocationChoice.php' => [
            'ActionNotOffered',       // 451.1
        ],
        // 355.3 — l'appartenance d'un `mode:{rang}:{rang}` à ce que la carte offrait. Même code que
        // ses deux jumeaux de la 355.8 et de la 423.1.a : la liste a été construite une fois, et un
        // identifiant bien formé n'est pas un identifiant offert
        // (`RiftboundModeActions` `#mode-et-pas-choice`).
        'src/Plugin/Riftbound/Service/GameSetup/RiftboundModeActions.php' => [
            'ActionNotOffered',       // 355.3
            'ActionNotOffered',       // 355.3 — un mode servi NON SÉLECTIONNABLE (task-227, `#un-mode-garde-reste-servi`)
        ],
        'src/Plugin/Riftbound/Service/GameSetup/RiftboundMoveAction.php' => [
            // ⚠️ Cette entrée en portait DEUX jusqu'au 2026-08-25 (task-37), et la première est
            // partie avec son site : `ListenerEventUnemitted` était « le Move retenu de la décision
            // du 2026-08-16 — la carte est jouable *parce que* son Move est refusé », le seul refus
            // de ce recensement qui protégeait une CARTE et non un état de partie. `move_completed`
            // a son émetteur (`GameEvent::MoveCompleted` `#le-cas-2`), donc `assertMovable()` n'a
            // plus rien à retenir et le `case` de l'enum est parti avec elle.
            //
            // La clef de fichier RESTE, parce que `perform()` porte toujours le refus ci-dessous —
            // c'est ce que ce test vérifie par un `assertSame` sur la table entière.
            //
            // 355.2 — une Location qui n'appartient à aucun vocabulaire. Distinct du refus de la
            // 144.4 plus haut, qui refuse une Location parfaitement écrite mais interdite à CETTE
            // unité.
            'IllegalLocation',
            // 355.2 — la même, pour le Move simultané (144.3, task-232).
            'IllegalLocation',
        ],
        'src/Plugin/Riftbound/Service/GameSetup/RiftboundMulliganActions.php' => [
            'ActionNotOffered',       // 117.1
        ],
        'src/Plugin/Riftbound/Service/GameSetup/RiftboundNamingChoice.php' => [
            // 762 / 763 (task-204) — nommer en résolution (`PlayCard` `#nommer`, `RiftboundNamingChoice`).
            'ActionNotOffered',
        ],
        // 383.3.d — l'appartenance à la liste des ORDRES offerts, sixième énumération et même code
        // que les cinq autres : la question est toujours « cet identifiant était-il dans la liste ».
        // Ce que celle-ci énumère n'est pourtant pas de la même nature — ce sont des permutations
        // et non des objets à désigner (`RiftboundOrderTriggersActions` `#forme`) —, et le code ne
        // s'en aperçoit pas, ce qui est exactement ce qu'un vocabulaire fermé doit faire.
        'src/Plugin/Riftbound/Service/GameSetup/RiftboundOrderTriggersActions.php' => [
            'ActionNotOffered',       // 383.3.d
        ],
        'src/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardAction.php' => [
            // 832.1.c.2 (task-224) — `chooseShowOff()` : aucun `[Show Off]` attendu.
            'NobodyIsAwaited',
            // 762 / 763 (task-204) — nommer en résolution (`PlayCard` `#nommer`, `RiftboundNamingChoice`).
            'NobodyIsAwaited',
            // 355.14.e (task-145) — `chooseSplit()` : plus aucune répartition attendue.
            'NobodyIsAwaited',
            // 383.3.a.3 (task-81 T2) — plus aucun coût à décider, alors qu'on répond à une attente
            // `choice`. Un client en retard d'un pas, pas une règle en tort — le jumeau exact des
            // trois `NobodyIsAwaited` qui suivent, sous une quatrième règle.
            'NobodyIsAwaited',
            // 383.3.a.3 — le verbe envoyé n'est PAS dans l'offre. Le même code que les
            // `ActionNotOffered` des énumérateurs, et pour la même raison : la liste a été
            // construite une fois ({@see
            // \App\Plugin\Riftbound\Service\GameSetup\RiftboundResolutionCost}), et ce refus
            // n'est atteignable qu'en la contournant.
            'ActionNotOffered',
            // 451.1 (task-73 T1) — plus aucune destination à nommer, alors qu'on répond à une
            // attente `choice`. Un client en retard d'un pas, pas une règle en tort — le jumeau
            // exact des deux `NobodyIsAwaited` qui suivent, sous une troisième règle.
            'NobodyIsAwaited',
            // 355.3 — plus aucun mode à trancher, alors qu'on répond à une attente `choice`
            // (task-58). Un client en retard d'un pas, pas une règle en tort.
            'NobodyIsAwaited',
            // 337.1 — le mode est un DEVOIR du contrôleur de l'item, la même lecture que les choix
            // de la 355 plus bas dans ce fichier.
            'NotYourSeat',
            'CostNotPayable',         // 358.2
            // 355.8 — plus aucune cible à choisir, alors qu'on répond à une attente `target`. Un
            // client en retard d'un pas, pas une règle en tort.
            'NobodyIsAwaited',
            // 337.1 — les choix de la 355 sont un DEVOIR du contrôleur de l'item, pas un droit :
            // le même code que la Main Phase, une quatrième règle derrière lui (`RefusalCode`
            // `#codes`).
            'NotYourSeat',
            // 423.1.a — plus aucune défausse à désigner, alors qu'on répond à une attente `choice`
            // (tranche 7b). Même lecture qu'au-dessus : un client en retard d'un pas.
            'NobodyIsAwaited',
            'EffectNotExecutable',    // 340.1
            'NobodyIsAwaited',        // 337.1 — le paiement, plus bas dans le fichier
            // 355.13 (task-156) — `stopKillingForCost()` : s'arrêter de tuer pour payer est un
            // DEVOIR du siège qui paie, le même code que les choix de la 355.
            'NotYourSeat',
            // 437.1 (task-136) — la carte désignée n'est plus sur le dessus du Main Deck. Ce site
            // DOUBLE celui de `PlayCard::takeFromPool()` et il est là pour une raison de journal :
            // cette couche rend la `CardInstance` que la ligne consignée nomme, donc elle doit la
            // trouver avant que la règle s'exécute.
            'ActionNotOffered',
            // 751 (task-162) — `chooseNewTarget()` : refaire les cibles est le devoir du NOUVEAU
            // contrôleur de l'item, le même code que les choix de la 355.
            'NotYourSeat',
            // 752.1 (task-175) — `chooseNewMode()` : aucun mode n'attend d'être refait, ou pas le siège
            // qui refait les choix (`RiftboundModeChoice` `#refaire-le-mode`).
            'NobodyIsAwaited',
            'NotYourSeat',
            // 355.11.b (task-175) — `chooseSubsetTarget()` : rechoisir le sous-ensemble est le devoir
            // du contrôleur du sort qui résout (`RiftboundTargetChoice` `#le-sous-ensemble`).
            'NotYourSeat',
            // 355.11.b.1 (task-225) — s'arrêter alors qu'une cible d'origine peut encore rejoindre le sous-ensemble.
            'ActionNotOffered',
        ],
        // 371.2.a (task-160) — l'appartenance d'un `replace:{verbe}:{instance}` à ce que la question
        // d'un Replacement optionnel offre.
        'src/Plugin/Riftbound/Service/GameSetup/RiftboundReplacementChoice.php' => [
            'ActionNotOffered',       // 371.2.a
        ],
        // 445 — l'appartenance à ce qu'un item **Pending** laisse à son contrôleur : les capacités
        // `[Add]` que la 445.2.c ouvre (sous-tranche 5.1.2), et elles seules depuis que la 5.1.3 a
        // retiré les rangs `pay:{n}` **avec leur site** — `RiftboundPaymentActions` a disparu du
        // recensement, pas son code, qui reste porté par les cinq autres énumérations. La question
        // est toujours la même : « cet identifiant y était-il ».
        'src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOffer.php' => [
            'ActionNotOffered',       // 445
        ],
        // 355.14.e (task-145) — une part de répartition que l'offre ne porte pas.
        'src/Plugin/Riftbound/Service/GameSetup/RiftboundShowOffChoice.php' => [
            // 832.1.c (task-224) — l'appartenance à l'offre de `[Show Off]` (`RiftboundShowOffChoice` `#deux-parts`).
            'ActionNotOffered',
        ],
        'src/Plugin/Riftbound/Service/GameSetup/RiftboundSplitChoice.php' => [
            'ActionNotOffered',
        ],
        // 355.8 — l'appartenance à la liste des cibles offertes, quatrième énumération et même code
        // que les trois autres : la question est toujours « cet identifiant était-il dans la
        // liste ».
        'src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetActions.php' => [
            'ActionNotOffered',       // 355.8
        ],
        // 355.8 — « *valid choices must be made for all targets* » : une instruction sans cible
        // légale empêche de poser la carte sur la Chain. L'énumération l'écarte déjà, donc ce refus
        // ne s'écrit que pour qui contourne la liste — et il doit alors citer la règle qui refuse.
        'src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetChoice.php' => [
            'NoLegalTarget',          // 355.8 — une CARTE sans cible légale
            // 403.3 — la même chose pour une CAPACITÉ (task-44). Deux règles derrière un même
            // code, ce que ce fichier autorise nommément (`not_your_seat` le fait déjà pour la 117
            // et la 316.5.b) : le code dit CE QUI n'allait pas, la règle dit QUI a refusé.
            'NoLegalTarget',
        ],
        'src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php' => [
            'ActionNotOffered',       // 316.5.a — la Main Phase
            // 338.1 — la fenêtre de Reactions. Le refus a QUITTÉ `RiftboundApplySessionAction` avec
            // la task-12 : tant que la fenêtre n'offrait que le Pass, une comparaison de chaînes y
            // suffisait ; maintenant qu'elle énumère, l'appartenance se demande là où elle est
            // construite, comme celle de la Main Phase. Un site déplacé, pas un site de plus.
            'ActionNotOffered',
            // 347 — la fenêtre d'un Showdown (task-06). Troisième énumération, même code : la
            // question est toujours « cet identifiant était-il dans la liste », ce qui change est la
            // règle qui l'avait construite.
            'ActionNotOffered',
        ],
    ];

    /** Ce qui ouvre un refus de règle, où qu'il soit écrit. */
    private const CONSTRUCTS = [
        'new SessionActionRefusedException(',
        'new TurnRuleViolationException(',
    ];

    /**
     * Le puits d'un plugin, qui refuse pour ses appelants — recensé **chez les plugins seulement**.
     *
     * Les contrôleurs d'API ont une méthode du même nom qui rend une `JsonResponse` et ne lève
     * rien : ses codes (`UNAUTHENTICATED`, `STALE_SEQUENCE`) sont ceux du **transport**, décidés
     * par le contrôleur, et n'appartiennent pas à ce vocabulaire-ci. Un refus de règle vient
     * toujours du moteur.
     */
    private const PLUGIN_CONSTRUCT = '$this->refuse(';

    /**
     * Aucun refus n'est anonyme, et le recensement dit où ils sont.
     *
     * L'échec le plus utile de ce test est celui qu'on ne cherchait pas : un `throw` ajouté dans
     * un fichier que la table ne connaît pas.
     */
    public function test_every_refusal_site_carries_a_code(): void
    {
        $found = [];

        foreach ($this->sources() as $relative => $source) {
            $codes = $this->codesIn($source, str_starts_with($relative, 'src/Plugin/'));

            if ($codes !== []) {
                $found[$relative] = $codes;
            }
        }

        self::assertSame(self::SITES, $found, 'le recensement des refus');
    }

    /**
     * Chaque code recensé est bien une valeur de l'enum — et non une chaîne écrite à la main.
     *
     * Le compilateur le garantit déjà pour `TurnRuleViolationException`, qui prend l'enum ; il ne
     * peut rien pour `SessionActionRefusedException`, qui vit dans le Core et ne prend qu'une
     * chaîne opaque. C'est ce trou-là que ce test bouche.
     */
    public function test_every_recorded_code_is_a_case_of_the_enum(): void
    {
        $names = array_column(RefusalCode::cases(), 'name');

        foreach (self::SITES as $file => $codes) {
            foreach ($codes as $code) {
                if ($code === 'propagated') {
                    continue;
                }

                self::assertContains($code, $names, sprintf('%s cite un code inconnu', $file));
            }
        }
    }

    /**
     * **Et l'inverse : aucun code n'attend un site.**
     *
     * C'est la moitié du vocabulaire fermé que rien d'autre ne surveille. Un code ajouté « pour
     * la suite » est un refus que l'API annonce et que le moteur ne lève jamais ; les tranches
     * 02→06 ajoutent les leurs au moment où elles créent le refus, dans le même commit.
     */
    public function test_no_code_exists_without_a_site(): void
    {
        $used = [];

        foreach (self::SITES as $codes) {
            foreach ($codes as $code) {
                $used[] = $code;
            }
        }

        $used = array_unique($used);

        foreach (RefusalCode::cases() as $case) {
            self::assertContains($case->name, $used, sprintf(
                'RefusalCode::%s n’est levé nulle part — un code sans site est une promesse vide',
                $case->name,
            ));
        }
    }

    /** Les valeurs sont en snake_case, comme `AwaitingKind` : un vocabulaire fermé, une casse. */
    public function test_the_values_are_snake_case(): void
    {
        foreach (RefusalCode::cases() as $case) {
            self::assertMatchesRegularExpression('/^[a-z]+(_[a-z]+)*$/', $case->value);
        }
    }

    /**
     * Tout le code du plugin et de la session, lu une fois.
     *
     * Le balayage porte sur des dossiers et non sur la liste de `SITES`, sans quoi il ne pourrait
     * jamais découvrir un site que la table ignore — c'est-à-dire précisément ce qu'il cherche.
     *
     * @return array<string, string>
     */
    private function sources(): array
    {
        $root = \dirname(__DIR__, 4);
        $sources = [];

        foreach (['/src/Plugin/Riftbound', '/src/Core/Session', '/src/Api'] as $directory) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root . $directory));

            foreach ($files as $file) {
                if (!$file instanceof \SplFileInfo || $file->getExtension() !== 'php') {
                    continue;
                }

                $sources[substr($file->getPathname(), strlen($root) + 1)] = (string) file_get_contents(
                    $file->getPathname(),
                );
            }
        }

        ksort($sources);

        return $sources;
    }

    /**
     * Le code porté par chaque refus d'un fichier, dans l'ordre.
     *
     * Il lit l'argument et pas la ligne : un `sprintf()` sur trois lignes est courant ici, et
     * chercher `RefusalCode::` à distance fixe rattacherait le code du refus suivant. Les chaînes
     * sont retirées avant de compter les parenthèses, un message étant libre d'en contenir.
     *
     * @return list<string>
     */
    private function codesIn(string $source, bool $plugin): array
    {
        $codes = [];
        $stripped = $this->code($source);
        $constructs = self::CONSTRUCTS;

        if ($plugin) {
            $constructs[] = self::PLUGIN_CONSTRUCT;
        }

        foreach ($constructs as $construct) {
            $offset = 0;

            while (($at = strpos($stripped, $construct, $offset)) !== false) {
                $open = $at + strlen($construct) - 1;
                $arguments = $this->arguments($stripped, $open);
                $offset = $at + strlen($construct);

                $codes[$open] = preg_match('/RefusalCode::(\w+)/', $arguments, $match) === 1
                    ? $match[1]
                    : ($this->propagates($arguments) ? 'propagated' : 'ANONYMOUS');
            }
        }

        ksort($codes);

        return array_values($codes);
    }

    /** Un refus qui relaie celui d'un autre : le code lui arrive, il ne le choisit pas. */
    private function propagates(string $arguments): bool
    {
        return preg_match('/\$(e->refusalCode|code)\b/', $arguments) === 1;
    }

    /** Ce qu'il y a entre la parenthèse ouvrante et celle qui lui répond. */
    private function arguments(string $source, int $open): string
    {
        $depth = 0;

        for ($at = $open; $at < strlen($source); $at++) {
            $depth += match ($source[$at]) {
                '(' => 1,
                ')' => -1,
                default => 0,
            };

            if ($depth === 0) {
                return substr($source, $open, $at - $open);
            }
        }

        return substr($source, $open);
    }

    /**
     * Le code seul : commentaires et chaînes blanchis, à la longueur près.
     *
     * **Tokenisé et non regexé**, et il a fallu se tromper pour le voir : une expression
     * régulière qui prend `'` pour une ouverture de chaîne avale tout un fichier dès le premier
     * `l'appelant` d'un docblock français, et fait disparaître en silence la moitié des refus
     * qu'on lui demandait de compter. `token_get_all()` sait, lui, ce qu'est une apostrophe dans
     * un commentaire.
     *
     * Les blancs gardent la longueur d'origine pour que les positions restent celles du fichier —
     * c'est ce qui permet de rendre les refus dans l'ordre où on les lit.
     */
    private function code(string $source): string
    {
        $blanked = '';

        foreach (token_get_all($source) as $token) {
            if (is_string($token)) {
                $blanked .= $token;

                continue;
            }

            $blanked .= in_array($token[0], [
                \T_COMMENT,
                \T_DOC_COMMENT,
                \T_CONSTANT_ENCAPSED_STRING,
                \T_ENCAPSED_AND_WHITESPACE,
                \T_INLINE_HTML,
            ], true)
                ? preg_replace('/\S/', ' ', $token[1])
                : $token[1];
        }

        return $blanked;
    }
}
