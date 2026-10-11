# Moteur Riftbound — Cacher une carte et jouer depuis la face cachée

> **Se consulte par ancre, jamais entier** : [`MOTEUR_INDEX.md`](../MOTEUR_INDEX.md) donne, pour chaque
> ancre et chaque titre, le fichier qui la porte. Corps déménagé **mot pour mot** depuis
> `.agent/moteur.md` (lignes 948 à 1079 au commit `be3807e7`) par la task-146
> ([ADR 0076](../../../../../docs/adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md)) :
> seuls les chemins relatifs des liens ont été recalculés.

<!-- fin de l'en-tête — le corps recopié mot pour mot commence à la ligne suivante -->
<a id="cacher-une-carte"></a>
**CACHER UNE CARTE (422) EST ÉCRIT, ET CE N'EST NI JOUER NI DÉPLACER** (task-134) : la 811.1.c.1
écarte la route voisine en toutes lettres — « *Hide is not a subset of Play* » — et la 811.1.c.2
ferme la seconde — « *Hiding a card does not open a chain* ». `Game/Action/Hide` est donc une Game
Action à elle : aucun Chain Item n'est posé, personne ne reçoit Priority, rien ne peut y réagir.
**C'est UN pas**, le régime d'un `[Add]` (430.2) et le critère de
l'[ADR 0008](../../../../../docs/adr/0008-le-critere-de-decoupe-d-une-tache.md) appliqué au cas le plus net
qu'il y ait.

**L'offre de la Main Phase gagne un CINQUIÈME préfixe**, `hide:{instance}:battlefield:{n}`
({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions} `#hide`) — une entrée par
couple (carte, Battlefield), la forme de `move:`. La destination est **toujours** un Battlefield :
la 107.3.a n'associe de Facedown Zone qu'à eux, donc la Base n'est jamais une réponse.

**Les CINQ prérequis de la 811.1.b sont lus DEUX fois**, et ce ne sont pas les mêmes questions :
l'offre n'ÉNUMÈRE PAS (une offre doit être vraie), la Game Action REFUSE (une liste peut être
contournée, une règle non — la stance d'`assertSatisfiableAbility()`, 403.3). Le moment (son tour,
un Open State de la **310** et non une phase), la zone d'origine (422.2.a — la main **ou** la
Champion Zone), le lieu contrôlé (107.3.c), sa zone libre (107.3.b) et le coût. **Un sixième vit
dans l'offre SEULE** : le mot-clef `[Hidden]` imprimé (811.5) se lit au corpus, que `Game/` ne
touche pas (§7.3).

**Le coût est un `[A]` que la RÈGLE écrit et qu'aucune carte n'imprime** (811.1.b, 135.2.e.5) —
le seul de ce moteur dans ce cas —, et il traverse le site unique du Total Cost
({@see \App\Plugin\Riftbound\Game\Play\CostResolver} `#le-cout-dun-hide`). **AUCUN modificateur
de la 356.4 ne l'atteint**, et c'est encore la 811.1.c.1 : les remises et surcoûts du corpus
s'écrivent tous « *… to **play*** ». Ce que `Swift Scout` écrit (« *You may pay [1] to hide a card
with [Hidden] **instead of [A]*** », 002) est un coût **ALTERNATIF** et non une remise — deux
composantes bougent en sens opposés, ce qu'un `CostModifier` ne sait pas porter —, et **rien n'est
stocké** : une `Swift Scout` qui meurt entre l'offre et le geste fait **remonter** le prix (131.4).

**`RunePoolPayment` est née de ce quatrième payeur** : l'ordre de dépense — le domaine demandé, les
poches applicables (`#les-poches-flechees`), l'universel en dernier (`#luniversel-du-pool`) — est
trois décisions de règle, et deux copies auraient divergé. `#jamais-deux-listes` posé sur un
paiement plutôt que sur une liste. **Aucune poche bornée par une ACTION ne paie ceci** (377.2.b,
`Payable::other()`) : une poche « *use only to play spells* » borne un **Play**.

**Ce qui se STOCKE est le TOUR** (schéma 1.50,
[ADR 0071](../../../../../docs/adr/0071-schema-1-50-le-tour-ou-une-carte-a-ete-cachee.md)) : la 811.1.b ouvre le
jeu « *beginning on the next turn* », donc une comparaison avec le tour courant — et le second
nombre n'est écrit nulle part, le registre du tour (1.35) n'en portant qu'UN. Le `[Reaction]` de la
811.6 ne monte **pas** avec lui : il se dérive de ce tour (`#reaction-le-tour-suivant`).

**`GameEvent::CardHidden` est le VINGT-SEPTIÈME émetteur**, un cri par CARTE, crié **APRÈS** le
déplacement (la forme de la 423.1.b et non celle du Kill) ; `UnemittedEvent::CardHidden` quitte la
table, et `Katarina, Reckless` (unl-023-219) — **seule** écoutante du corpus — a enfin un fait à
entendre. **La 422.4 est écrite au seul site qui retirait déjà une carte cachée** (le Cleanup,
107.3.d) : un `reveal` (425) au nom du **PROPRIÉTAIRE** (127.1), posé **avant** le déplacement parce
que la règle écrit « *would* » ({@see \App\Plugin\Riftbound\Game\Cleanup\Cleanup} `#la-421-4`).

**⚠️ AUCUNE POLITIQUE CPU NE CACHE, et c'est l'aveu publié plutôt que caché**
([ADR 0065](../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)) :
les trois ordres de Main Phase n'énumèrent que `Play`, `Activate` et `Move`, et
`MainPhaseView::candidates()` **retire** le genre `Hide` — aucune `ActionFeature` n'en lit quoi que
ce soit, donc le noter le classerait sur un vecteur **NUL**, c'est-à-dire par l'ordre de l'offre.
Ce serait `first_*` déguisé sur un geste qu'aucune mesure ne justifie. **L'offre, elle, n'a rien
perdu** : le journal consigne chaque `hide:` en `alternatives`, donc « il n'avait rien à cacher » se
distingue après coup de « il a choisi de ne pas ». **Mesuré : 461 `hide:` OFFERTS sur 28 des 30
parties d'une paire qui en porte, ZÉRO joué.**

Somme close, les deux paires et le verdict e2e :
[task-134](../../../../../docs/tasks/task-134-cacher-une-carte.md#mesures).

<a id="jouer-depuis-la-face-cachee"></a>
**ET LA SECONDE MOITIÉ EST ÉCRITE : ON JOUE DEPUIS LA FACE CACHÉE** (811.1.b, task-135). La règle
tient en une phrase — « *Beginning on the next turn, this gains [Reaction] and you may play this,
**ignoring its base cost*** » — et elle décide de quatre choses, chacune à un site déjà écrit.

**L'offre porte `play:{instance}:battlefield:{n}`**, une entrée par carte cachée dont le tour
d'arrivée est **antérieur** au tour courant (schéma 1.50) et dont le lieu est toujours contrôlé
(107.3.c). C'est la **CINQUIÈME origine** de la 420.1.a (`#la-troisieme-origine`), aussi
conditionnelle que le Trash : une carte n'est jamais jouable *parce qu'*elle est face cachée, c'est
le texte du mot-clef qui l'autorise, et `PlayCard::fromOrigin()` n'ouvre la zone que pour une carte
que l'offre y a nommée. Une carte cachée CE tour-ci n'est pas offerte et ne porte **aucun
verdict** — la stance de `#pas-de-verdict-au-trash`.

**Le prix se DÉRIVE de l'origine au site unique du Total Cost** (356.1.b,
{@see CostResolver} `#le-cout-dune-cachee`) plutôt que de voyager en argument : trois lecteurs
demandent ce nombre — l'offre, la **reprise d'un item Pending** (`RiftboundPlayableCards::pending()`
rebâtit le prix depuis la CARTE) et le paiement —, et l'origine est la seule chose que les trois
aient sous la main. C'est le trou que `LimitedPlay` `#le-perimetre` nomme pour la 420.3.b, refermé
ici. Zéro n'est pas « moins beaucoup » : un surcoût de la 356.3 et le `[Deflect]` de la 809.1.c
restent dus.

**La destination est FORCÉE** (811.1.d.1), gear compris — « *This includes hidden gear, and
**overrides** the normal restriction that gear have in only being allowed to be played to base* »
(811.1.d.1.a). Ce n'est donc ni un accord de passive (task-93) ni une permission de mot-clef
(822.1.b) mais une borne que la règle pose sur l'**ACTE** : `locationsFor()` n'est pas appelée du
tout, et la 054.1 filtre quand même en sortie (« *Can't beats Can* » précède tout accord). **Un
SORT la porte aussi** : il n'entre nulle part (359.3.d), mais l'item doit se souvenir d'où il vient
pour qu'une reprise (445.2.a) le rende à la BONNE Facedown Zone — la 107.3.a en associe une à
**chaque** Battlefield.

<a id="reaction-le-tour-suivant"></a>
**Le `[Reaction]` de la 811.6 se DÉRIVE de l'état et de sa date** — « *gains Reaction **the turn after it is
hidden** while facedown or played from facedown* » —, lu par `RiftboundEffectCompiler::wouldHaveReaction()` sur
`hiddenAtTurn < turnNumber` : « *the turn after* » est le tour suivant du compteur de la partie, celui de
l'adversaire compris ([task-225](../../../../../docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md#t6-reaction),
⚖️ n°3). Rien n'est stocké de plus que le tour, et la 811.6.a le rend
**privé** : un champ posé sur l'objet serait lisible dans `state`, servi brut (ADR 0012). La carte
entre donc dans les deux fenêtres (338.1.a, 347.1) **sans une ligne de plus**, la 813.1 emboîtant
`[Reaction]` dans `[Action]`.

**La 422.4 est criée au PLAY comme au Cleanup** : jouer EST un changement de zone, donc le `reveal`
(425) part **avant** le déplacement — la règle écrit « *would* » — au nom du PROPRIÉTAIRE (127.1).
Ce n'est pas redondant avec la 328, qui décrit l'état APRÈS.

<a id="la-borne-dune-carte-cachee"></a>
**Les CIBLES sont bornées au Battlefield où la carte était cachée** (811.1.d.2), par cible
(811.1.d.4 — vrai par construction, chaque rang appelant l'énumérateur pour son compte). La borne
est un **filtre de Location posé par l'ORIGINE** et jamais un champ de la contrainte : elle se
dérive de l'item — son `origin` plus sa Location (355.15) —, donc **rien n'est stocké de plus** et
elle survit à un item resté Pending le temps d'une question.

**La clause « *unless … makes this impossible* » est STRUCTURELLE** ({@see TargetRequirement}
`#une-borne-de-lieu`) : un Chain Item (355.9.a.2), une carte d'une zone hors Board (355.9.a) et un
JOUEUR n'ont **aucune** Location, donc les borner ne laisserait aucune candidate à des clauses que
la règle ne veut pas fermer. C'est l'**impossibilité** qui est constatée, jamais un texte lu.

<a id="le-saboteur"></a>
**UNE PASSIVE PEUT RETIRER CE GESTE À SON LIEU** (054.1, 811.1.b, task-144) : « *Your opponents'
[Hidden] cards can't be revealed here* » (`Noxus Saboteur`). La règle n'écrit « *reveal* » que pour
la 422.4 ; ce qu'un JOUEUR fait qui révèle une carte cachée à un lieu est la JOUER depuis sa Facedown
Zone, et c'est ce geste-là, lui seul, que la passive retire (⚖️ n°3, option A) — la 422.4 reste
obligatoire, le Cleanup devant révéler une carte dont le lieu a changé de contrôle (107.3.d).
`PassivePermission::RevealedHere` est lu par un FILTRE de l'offre (`PlayPermissions`
`#jouer-depuis-la-face-cachee-ici`) par le même balayage des deux Boards que « *Units can't be played
here* » : le camp relativement au siège qui JOUE (740.1.a), le « *here* » à la Location de la source.
Un geste retiré n'est pas offert et n'a **aucun verdict**. **Aucun siège CPU n'y mène** — aucune
politique ne cache (ADR 0065) —, donc la mesure est un plateau monté à la main.

<a id="la-declenchee-dun-permanent-cache"></a>
**LA DÉCLENCHÉE DE POSE D'UN PERMANENT CACHÉ EST BORNÉE AUSSI** (811.1.d.2, task-175) : le `card_played`
d'un permanent joué depuis sa Facedown Zone porte le fait `hidden_at`, et SA déclenchée de pose — l'objet du
fait est sa source (383.4.a) — borne ses cibles au même Battlefield ; une autre capacité partie du même fait
ne l'est pas. Un seul lecteur : `ChainItem::hiddenAt()` (`#le-battlefield-cache`). `Blastcone Fae`,
`Windsinger`, `Mischievous Marai`, `Edge of Night` en sont les occupants.

<a id="au-battlefield-cache"></a>
**L'UNITÉ QU'UNE CARTE CACHÉE FAIT JOUER VA À SON BATTLEFIELD, SANS QUESTION** (811.1.d.5, task-175) : le
token de `Sprite Call` joué depuis Hidden, comme une unité qu'un sort caché ou la déclenchée d'un permanent
caché fait jouer, entre au Battlefield où la carte était cachée (`PlayCard` `#au-battlefield-cache`). Le
`[Hidden]` **imprimé** reste ignoré à la compilation (811.3, ADR 0006). Schéma 1.70, [ADR 0102](../../../../../docs/adr/0102-schema-1-70-les-regles-partielles-d-ogs-et-d-ogn.md).
Mesures : [task-135](../../../../../docs/tasks/task-135-jouer-depuis-la-face-cachee.md#mesures),
[task-175](../../../../../docs/tasks/task-175-les-regles-partielles-d-ogs-et-d-ogn.md#mesures).

<a id="cacher-sans-payer"></a>
**« *YOU CAN HIDE CARDS IGNORING COSTS THIS TURN* » EST UNE PASSIVE RETARDÉE DU TOUR** (422.2.a, 356.1.b,
391.4, 317.2.c, task-161 — `Guerilla Warfare`). Le compilateur inscrit une entrée `DelayedInstruction::
$hidesIgnoringCosts` au siège du contrôleur ; le site unique du coût d'un Hide la lit et met la composante
de base à ZÉRO avant tout coût alternatif (`CostResolver` `#cacher-sans-payer`) ; l'entrée tombe au 3d.
La carte est offerte depuis la main, son `[C]` payé dans l'un ou l'autre de ses domaines (135.2.e.6.c,
[`15-rune-pool-et-total-cost.md#le-power-bi-domaine`](15-rune-pool-et-total-cost.md#le-power-bi-domaine)). Mesure : [task-161](../../../../../docs/tasks/task-161-fox-fire-guerilla-warfare-kaisa-blind-fury-et-kings-edict.md#mesures).

<a id="une-carte-cachee-de-plus"></a>
**L'OCCUPATION D'UNE FACEDOWN ZONE EST DÉRIVÉE** (107.3.b, 107.3.b.1, 190.6.d, task-159 — `Bandle Tree` :
« *You may hide an additional card here* »). `PermissionGrants::maximumOccupancy()` rend 1 plus une par
passive vivante qui accorde `hide_additional_card_here` depuis ce Battlefield contrôlé ; l'offre
(`RiftboundHideView`) et l'exécution (`Hide`) posent la question au même site, et rien n'est stocké.
La 107.3.b.2 (une occupation qui redescend sous le nombre de cartes) n'a **aucun producteur** : aucun
Battlefield ne quitte le Board dans ce moteur, et une perte de contrôle met déjà toute la zone au Trash.
Mesure : [task-159](../../../../../docs/tasks/task-159-les-neuf-battlefields-dogn.md#mesures).

<a id="la-declenchee-de-pose"></a>
**« *… IF I WAS PLAYED FROM FACE DOWN* » SE LIT AUSSI DANS LA DÉCLENCHÉE DE POSE** (811, 811.1.d.2, task-213 — `Elnuk Herd`) :
`ItemWasPlayedFromFacedown` `#la-declenchee-de-pose` répond par le `hidden_at` que le fait `card_played` porte quand
l'item qui résout est une capacité. Mesure : [task-213](../../../../../docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md#mesures).
