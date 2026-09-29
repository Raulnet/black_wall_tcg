# Le plateau Riftbound — front de la vue de partie

> **Se consulte par ancre, jamais entier** : `grep -n '<a id=' plateau.md`, puis la section seule.
> Fichier déménagé **en entier et mot pour mot** depuis `.agent/plateau.md` (commit `a67673e6`) par
> la task-146 ([ADR 0076](../../../../docs/adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md)) :
> seuls les chemins relatifs des liens ont été recalculés. `.agent/plateau.md` n'en garde que la
> doctrine commune à tout jeu.

<!-- fin de l'en-tête — le corps recopié mot pour mot commence à la ligne suivante -->
# Le plateau — front de la vue de partie

**Ce fichier décrit l'INSTANT T du front de la vue de partie** — la doctrine qui gouverne son JS,
les conventions qu'une tranche à venir doit respecter, et les **remontées au design encore
ouvertes**. Sa doctrine est celle de `.agent/roadmap.md` § « Mis de côté » : écarter est permis,
écarter en silence ne l'est pas, et chaque ligne porte **ce qui la débloquerait**.

Le RÉCIT — tranche par tranche, ce que chacune a rendu et ce qu'elle a appris — vit dans le dossier
de la task qui l'a livrée (`docs/tasks/task-NN-*.md`, section `## Journal des .agent`) ; les
DÉCISIONS vivent en ADR (`docs/adr/README.md`). Voir `.agent/conventions.md` § « Où va
l'historique ».

### La règle du JS de cet écran

**Le JS rend et envoie un geste, il ne décide rien** — pas de légalité calculée dans le navigateur,
pas de choix pré-fait. Il **compose** l'identifiant canonique de ce qu'il envoie à partir de ce
qu'il dessine déjà (une instance, une case, un rang servi) ; `POST /action` vérifie l'appartenance
à l'offre. [ADR 0014](../../../../docs/adr/0014-le-js-du-plateau-est-supprime-et-repris.md).

**Cinq disciplines en découlent, chacune payée au moins une fois :**

- **la question OUVERTE gagne le nœud.** Quand deux modules promettent un geste sur la même carte,
  celui qui répond à l'attente en cours retire la marque de l'autre, qui la repose à l'état suivant
  (`designate.js` contre `move.js` et `drag.js`, le tiroir du Trash contre le glissé de défausse).
  Posée une fois, appliquée trois, c'est une règle et non un cas ;
- **l'écran n'affiche et ne compare que ce que le serveur NOMME.** Décrire une capacité, un
  Battlefield ou une carte demande le corpus, que le navigateur n'a pas ; comparer deux versions de
  plan est une **égalité de deux chaînes servies**, jamais une dérivation ;
- **un rang est SERVI et jamais compté par l'écran.** La position d'un item dans le DOM est une
  position d'affichage, `rank` est une position de règle, et les confondre enverrait un ordre que
  personne n'a donné dès le premier réordonnancement. Le cas n'est pas théorique — deux entrées
  peuvent porter la même carte, et même la même instance (808.2.a) ;
- **la promesse et le gestionnaire arrivent ensemble ou pas du tout** (`designate.js claim()`). Un
  `role="button"` ou un `cursor: grab` dessiné sans écouteur promet un geste que personne n'entend ;
- **un geste au glissé a toujours une alternative** (RFT-UX-006) — clavier ou menu contextuel. Le
  menu est une **seconde porte**, jamais un remplacement : un parcours vérifie que les deux chemins
  écrivent la même ligne de journal.

**Une inversion est nommée, isolée et éprouvée dans les deux sens** — la seule du dossier où le
front **convertit** ce qu'il envoie : la liste des déclenchements est en ordre de **RÉSOLUTION**
(340.1 résout du plus récent) et l'identifiant `order:{rangs}` en ordre de **PLACEMENT** (383.3.d).
Afficher l'ordre de pose aurait été littéral et aurait produit deux écrans qui se contredisent à une
seconde d'intervalle, la surimpression de la Chain affichant déjà la pile à l'envers.
`orderActionId()` la porte, et le panneau l'écrit **en toutes lettres**.

<a id="touches"></a>
### Convention des touches du plateau — la règle, pas la note (2026-08-25)

Cet écran a désormais assez de raccourcis pour qu'un choix au coup par coup finisse par se
contredire. La règle vaut pour **toutes les tranches à venir**, et elle tient en quatre points :

1. **Les touches de FONCTION sont réservées aux bascules d'AFFICHAGE**, sans aucun état de partie,
   dans l'ordre du plus petit au plus grand — `F9` range les overlays **posés sur** le cadre (les
   deux mains, le panneau de tour), `F10` replie le chrome **autour** de lui, `F11` passe le
   navigateur en plein écran et **n'est lié nulle part** : c'est le navigateur, et c'est ce qui rend
   la rangée lisible plutôt qu'inventée. Une prochaine bascule d'affichage prend `F8` ou `F12` et
   **jamais une lettre** ;
2. **Les LETTRES désignent un geste sur la carte survolée ou focalisée** — `I` ouvre son détail
   (UX §14), et c'est le seul aujourd'hui. Une lettre ne bascule **jamais** un affichage : sur cet
   écran, ce qu'une lettre fait dépend de ce que le pointeur désigne, et ce qu'une touche de
   fonction fait n'en dépend jamais. Les mélanger rendrait les deux illisibles ;
3. **`Entrée`, `Espace`, `Menu` et `Échap` gardent leur sens natif** — activer, activer, clic droit,
   renoncer. **Et « clic droit » a un sens unique depuis la task-32 : OUVRIR LE MENU de la carte
   désignée.** C'est la contrepartie du point 2 pour la souris — une lettre dépend de ce que le
   pointeur désigne, le clic droit aussi, et il n'envoie plus jamais un geste implicite. Les deux
   qu'il envoyait (recycler une rune, armer une reprise) sont des **entrées** de ce menu ; Ce sont les touches que le navigateur et le système ont déjà chargées de sens, et leur
   en donner un second selon le contexte est ce qui rend un raccourci inutilisable. C'est pour ça
   que `Espace` a cédé la place à `F9` ;
4. **Toute touche nouvelle entre dans `#help-modal` DANS LE MÊME COMMIT**, et se lie par
   `keys.js` (`bindKey`) et jamais par un `addEventListener('keydown')` écrit à la main — la garde
   de saisie et le `preventDefault` vivent là, et un second écouteur en divergerait sur exactement ce
   point. Le renvoi croisé est tenu par un test :
   `SessionPlayPageTest::test_every_documented_key_is_bound_by_a_board_module()` confronte chaque
   `<kbd>` du gabarit aux littéraux de touche de `public/js/session/*.js`, **dans les deux sens**.
   Une touche liée sans ligne d'aide, ou une ligne d'aide dont le geste a disparu, rougit là.

Deux lignes de la modale n'ont **pas** de littéral, `Tab` et `F11`, et ce ne sont pas des
exceptions : ce sont les touches que le navigateur lie. Chacune reçoit dans le garde l'assertion qui
rend sa promesse vraie — la page reste atteignable au clavier pour la première, **aucun module ne lie
`'F11'`** pour la seconde —, et une troisième qu'on ajouterait sans écrire la sienne fait échouer le
`default` du `match`. Lister une touche sans la confronter est précisément ce que ce garde interdit.

**`bindKey()` écoute `KeyboardEvent.code`, donc une POSITION de touche** : c'est pourquoi le bouton
d'aide n'a **pas** de raccourci à lui — le `?` d'un clavier français est `Comma`+Maj, celui d'un
américain `Slash`, et une ligne « `?` — ouvrir cette aide » serait fausse pour une partie des
lecteurs, dans le tableau qui existe précisément pour ne pas mentir sur les touches. Et un `keydown`
écrit par-dessus un `<button>` ferait partir le geste **deux fois**.

**`F9` sert à ATTEINDRE un geste, pas seulement à dégager la vue** : la main **recouvre** la rangée
de runes du siège du bas (`.rb-bd-hand` est à `pointer-events: none` au repos et ce sont les cartes
qui le remettent à `auto`), donc sans elle un joueur dont la main est pleine ne peut pas recycler la
rune que son propre coût lui demande (164.2.b).

<a id="ordre-physique-des-battlefields"></a>
### L'ordre d'affichage des Battlefields est l'ordre PHYSIQUE — BF0 · BF2 · BF1

**Décision Raulnet (2026-08-29).** À trois lieux, le troisième est dessiné **au CENTRE**, entre
celui de chaque joueur — l'ordre de la table, et non celui de la liste.

**C'EST LA VUE QUI LE PORTE, et jamais le serveur.** La projection **nomme** les cases
(`{index, card, controller, contestedBy, units}`, `.agent/routing.md`) ; où on les **place** est une
question de géométrie d'écran, et la faire décider par le moteur y mettrait une décision
d'affichage que rien d'autre ne lirait. Le champ `battlefields` ne bouge donc pas d'une clef,
`src/` pas d'une ligne, et le CSS non plus : la grille du thème (`repeat(3, 1fr)`) place dans
l'ordre du **DOM**.

**AUCUN IDENTIFIANT NE BOUGE**, et c'est ce qui garde le correctif petit. `battlefield:{index}`
reste l'index **servi** partout. Deux positions cohabitent donc et il ne faut jamais les confondre :
le bout extérieur (`--start` / `--end`) suit la position **dessinée**, l'index et la marque
`--optional` suivent l'index **servi**. La règle est isolée dans une fonction pure et nommée
(`board.js` `#ordre-physique`), donc éprouvée sans navigateur — c'est une **permutation** et pas un
tri, ce qu'un test tient dans les deux sens.

**⚠️ AUCUN PLATEAU NE L'ATTEINT AUJOURD'HUI, mesuré** : la 485.4 ne place que **DEUX** Battlefields
en Duel (`GameMode::battlefieldCount()`), donc la branche à trois n'est prise par aucune partie
réelle ni par aucun plateau pré-monté. Le thème, lui, l'anticipe depuis toujours — sa grille est à
**trois** colonnes par défaut et c'est le Duel qui la ramène à deux. Ce qui le débloquera est un
`GameMode`, pas une ligne de JS.

<a id="garnison-et-hiddingzone"></a>
### Une bande de Battlefield a DEUX blocs — « Garnison » et « BF + HiddingZone »

**Structure validée par Raulnet (2026-08-29).** La carte du lieu est la tête d'une **colonne**
(`.rb-bd__bfcol`) qui traverse les deux rangées, avec la **HiddingZone** empilée dessous. Une bande
se lit donc en deux blocs : la **garnison** (les deux strips) et le **BF + HZ**, à son bout
extérieur — miroir `--start`/`--end` tenu, le lieu du centre étant un `--start` comme les autres.

Le motif est une règle et non un goût : la **107.3.a** associe à **chaque** Battlefield une
**Facedown Zone**, et il n'existait aucun endroit où la poser. La case est un porte-carte 5/7
tireté, étiqueté « Hidden », d'occupation maximale **un** (107.3.b) — donc une case et jamais un
flux, comme une pioche vide reste une case (`pile()`).

**⚠️ ELLE EST SERVIE, ET AUCUN PIXEL NE LA REND** (task-134) — l'hôte a son producteur, et c'est le
sens de la case qui change, pas sa structure :

- **la Facedown Zone est PEUPLÉE.** La Game Action Hide (421, `src/Plugin/Riftbound/.agent/moteur/08-cacher-et-face-cachee.md#cacher-une-carte`)
  y pose une carte depuis la main ou la Champion Zone, et l'offre de la Main Phase porte un
  `hide:{instance}:battlefield:{n}`. Le Cleanup savait déjà en **retirer** (107.3.d) et le fait
  désormais en **RÉVÉLANT** (421.4) ;
- **la projection sert `battlefields[].facedown`.** `{count}` aux **deux** sièges — la zone est
  publique (107.3.f) et `0` est un fait —, et `card` au **seul contrôleur du lieu**, la clef étant
  **ABSENTE** pour l'autre : la même phrase de la 107.3.f coupe en deux (« *though facedown cards
  located there are Private* »). Elle porte `instanceId`, `cardId` et `hiddenAtTurn` (811.1.b).

**La branche « occupée » n'est toujours pas écrite**, et c'est désormais une remontée au design
plutôt qu'un hôte en attente : ce qu'elle fera est documenté au point exact où le champ est lu
(`board.js` `#la-hz-na-aucun-producteur`). Ce qu'une spécification doit trancher **en plus** de la
règle d'affichage ci-dessous : ce que la case montre à l'**adversaire**, qui lit `count: 1` sans
avoir droit à la carte — un dos suffit-il, ou faut-il distinguer « occupée » de « occupée et je sais
par quoi » ?

<a id="jouer-une-carte-cachee-au-navigateur"></a>
**ET LA PORTE NAVIGATEUR D'UN `play:` DEPUIS LA CASE HIDDEN N'EXISTE PAS** (task-135, **zéro ligne
de JS ni de CSS**). Le moteur offre `play:{instance}:battlefield:{n}` sur une carte cachée depuis un
tour antérieur (811.1.b), en Main Phase **et** dans les deux fenêtres (811.6), et `gestures` porte
l'entrée sur le nœud que `battlefields[].facedown.card` décrit — pour le **seul contrôleur du
lieu** (107.3.f). Aucun module ne la lit : `drag.js` glisse une carte de la MAIN, `context-menu.js`
ouvre le menu d'une face que l'écran dessine, et la HZ n'a **aucune face** rendue.

Ce qu'une spécification doit trancher, **en plus** de la règle d'affichage ci-dessous :

- **la case doit devenir un nœud CLIQUABLE** — c'est le premier geste de ce dossier posé sur une
  carte que l'écran montre **dos visible** : on joue une carte dont on est le seul à savoir ce
  qu'elle est, et le menu contextuel la nommerait à qui regarde par-dessus l'épaule ;
- **le prix affiché est ZÉRO** (356.1.b) alors que la carte en imprime un. L'écran doit dire
  *pourquoi* sans traduire un identifiant — la question de `#pourquoi-pas-jouable` à l'envers ;
- **la destination n'est pas un choix** (811.1.d.1) : l'identifiant porte un `battlefield:{n}` que
  le joueur ne décide pas. `#deplacer-une-unite` note qu'aucune affordance de destination n'existe ;
  ici il n'en faut **aucune**, et c'est une différence à ne pas gommer ;
- **elle est jouable dans une fenêtre** (811.6), donc la case doit rester atteignable quand
  `[data-playable]` atténue le plateau (`#pourquoi-pas-jouable`, la remontée la plus coûteuse de
  cette liste).

**⚠️ AUCUN SIÈGE CPU N'Y MÈNERA**, et c'est mesuré : aucune politique ne cache
([ADR 0065](../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)),
donc une partie CPU contre CPU laisse la case vide de bout en bout. Sur 30 parties d'une paire qui
porte treize cartes `[Hidden]`, **461 `hide:` offerts et ZÉRO joué** — un parcours de navigateur ne
verra donc jamais une HZ occupée sans un plateau monté à la main, et **jamais** un `play:` depuis
elle.

**LA RÈGLE D'AFFICHAGE EST TRANCHÉE D'AVANCE (Raulnet)** : une HZ occupée montre le **dos officiel**
`public/images/game/riftbound/back-blue.png`, par une `<img>`. Jamais l'art — la **107.3.f** fait de
la zone un espace **public** dont la carte est **privée** —, et jamais le dos **CSS** des pioches
(`.rb-bd__face--down`) : le dos d'un deck est un `background`, celui-ci est une carte posée face
cachée à un lieu. `face()` ne convient pas non plus — il décide du dos par l'**absence** de `cardId`
(`cards.js` `#cardid-decide`) et rendrait le dos de deck principal.

<a id="la-case-hidden-fermee-par-un-saboteur"></a>
**ET UNE CASE HIDDEN PEUT ÊTRE FERMÉE PAR UNE CARTE D'EN FACE** (task-144, **zéro ligne de JS ni de
CSS**). `Noxus Saboteur` (« *Your opponents' [Hidden] cards can't be revealed here* ») retire de
l'offre le `play:` depuis la Facedown Zone de SON lieu (054.1, `.agent/moteur/08-cacher-et-face-cachee.md#le-saboteur`)
— le geste est **absent**, jamais grisé, et `gestures` n'en dit rien de plus. Ce qu'une
spécification doit trancher **en plus** de la porte ci-dessus : si la case doit **dire** qu'elle est
fermée — le joueur voit sa carte cachée depuis un tour antérieur, qu'il avait le droit de jouer, et
elle ne répond plus parce qu'une unité ENNEMIE se tient au même lieu. Sans marque, rien ne distingue
« fermée par le Saboteur » de « cachée ce tour-ci » (811.1.b), deux causes qui ne s'ouvrent pas de la
même façon — l'une au tour suivant, l'autre quand le Saboteur quitte le lieu. **Aucun siège CPU n'y
mène** — aucune politique ne cache (ADR 0065) —, donc seul un plateau monté à la main le montre.

### Les remontées au design encore ouvertes

Ce que le thème n'a pas, il ne l'a toujours pas. **Chaque entrée nomme ce qu'une spécification doit
trancher**, et ce qui vit dans `public/css/rb-bd-*.css` en attendant est un **symptôme**, jamais un
composant (`.agent/frontend.md` : on surcharge ce qui n'existe nulle part, jamais ce que le thème
dirait autrement).

<a id="unite-blessee"></a>
**SIX ÉTATS D'UNE UNITÉ SONT SERVIS ET AUCUN N'EST DESSINÉ — et un SEPTIÈME n'est pas même servi.** Pour les cinq premiers la donnée est
là et l'écran la pose sur le nœud (`board.js` `#la-garnison`, `cards.js` `#la-troisieme-marque` —
elle décrit l'objet rendu, aucun geste ne la lit) ; **aucun pixel ne la rend**. Le sixième est servi
et **même pas posé** — la task-70 n'a écrit aucune ligne de JS :

| État | Champ servi | Attribut posé | Ce qui le distingue des autres |
|---|---|---|---|
| **blessée** | `damage` (143.1) + `might` (142.4.b) | `data-damage` / `data-might` | un **couple** et pas un chiffre : 2 dégâts sur 3 de Might et 2 sur 5 ne sont pas le même état, donc servir le numérateur sans le dénominateur serait pire que rien |
| **renforcée** | `might` seule | `data-might` | la Might bouge **sans** qu'aucun dégât soit marqué — et sous un mot-clef accordé elle ne monte que **pendant un Combat** (807.1.d.1), donc la même unité affiche 3 tout le tour puis 6 le temps d'un Showdown. **Depuis la task-64 elle monte aussi avec l'XP du contrôleur** (`[Level N]`, 824.1.c) : une unité inchangée gagne sa Might quand son joueur franchit un seuil, et la reperd s'il dépense (730.2) — la seule des causes de ce tableau qui ne soit **écrite nulle part sur la carte rendue** |
| **porteuse d'un compteur** | `buffed` (426, 704) | `data-buffed`, par **présence** | un compteur est un **objet** posé sur la carte, pas un nombre : la 702.2.b le dépense, la 705 l'emporte, un déclenchement l'écoute. **Depuis la task-148 il peut y en avoir PLUSIEURS** (426.1.b.2, schéma 1.58, `Lee Sin, Ascetic`) et le **compte n'est servi nulle part** : `buffed` reste un booléen, donc deux unités à un et à trois compteurs se lisent pareil — une spécification doit trancher si le compte voyage (`buffs`) et ce que la carte en montre |
| **équipée** | `attachments[]` (718, 719) avec `mightBonus` | `data-attachments="{n}"` | une ou plusieurs **autres cartes** posées dessous — la 434.1.b décrit un **empilement** dont seuls les Effect Texts et les Might Bonuses dépassent, pas une pastille ; la 434.1.b.1 ajoute qu'il peut y en avoir plusieurs et que leur ordre ne veut rien dire |
| **Empowered** | `empowered` (441.1.a) | `data-empowered`, par **présence** | il ne pèse sur **aucun nombre servi** : ce qu'il change est ce que la carte **fait** (828.1.b.1), donc deux unités identiques sur toutes les colonnes ne jouent pas pareil — sauf quand une Empowered Ability fait monter la `might`, et alors les deux marques bougent **ensemble**, pour la même cause |
| **Stunned** | `stunned` (423.1.a) | **aucun** — rien ne le pose | le seul dont le rendu devra dire **le contraire** du nombre servi à côté : la 423.1.b retire sa Might de la **somme** de Combat (465.2.a/b) et la 423.1.c la garde ENTIÈRE pour mourir, donc une unité Stunned de 5 Might affiche 5, ne frappe pas, et meurt toujours à 5 dégâts. Il tombe au 3d du ménage de fin de TOUR (423.1.a.2), donc il dure un tour entier et pas un Combat |
| **interdite de Move** | **rien** — la restriction n'est dans aucun champ | **aucun** | le seul de ce tableau dont la donnée elle-même ne voyage pas : ce que l'écran voit est l'**ABSENCE** du geste — une unité sous restriction (144, task-76) n'a aucun `move:` dans son offre, absent et jamais grisé. Elle expire à la **317.2.c** quand le Stun qui l'accompagne tombe au 3d (423.1.a.2), donc les deux peuvent diverger le jour où une carte n'écrira que l'une des deux |

**Ce qu'une spécification doit trancher** : **cinq** producteurs différents font bouger la même
`might` (un `+X this turn` 477.3, un compteur 703, un Might Bonus d'attaché 137, une Empowered
Ability, et depuis la task-64 un **niveau d'XP** 824.1.c), donc un écran qui les dessinerait
séparément afficherait deux fois le même fait. Le cinquième est le seul dont la cause vive sur le
**joueur** et non sur l'objet — l'XP est déjà servi (`seats[i].xp`) et déjà une remontée ouverte
(`#lxp-nest-pas-dessinee`), donc « la Might a monté » et « le seuil est atteint » sont deux faits que
l'écran devra relier sans les compter deux fois.

**Stunned n'est PAS un sixième producteur de `might`**, et c'est ce qui en fait un cas à part dans
cette liste : il ne déplace aucun nombre servi, il annule une contribution que ce payload ne porte
pas. L'écran devra donc dire « *cette unité ne frappera pas* » **sans toucher au chiffre affiché** —
la seule marque de ce tableau dont le rendu contredirait la colonne d'à côté si on la lisait comme
les autres.

**Et la SEPTIÈME ligne ne demande peut-être RIEN au serveur**, ce qu'une spécification doit trancher
avant d'ajouter un champ : une unité interdite de Move n'a pas de `move:` dans ses `gestures`, donc
l'écran sait déjà qu'elle ne bougera pas — ce qu'il ne sait pas est **pourquoi**, et c'est la même
question que `#pourquoi-pas-jouable` pose pour une carte de main. Servir un motif ici demanderait
l'équivalent d'`unplayable` sur une unité du Board, que ce payload n'a nulle part (voir
`[data-playable]` plus bas). Elle est nommée avec les six autres parce que c'est le même écran et le
même geste de lecture — pas parce qu'elle attend la même chose.

<a id="lxp-nest-pas-dessinee"></a>
**L'XP D'UN JOUEUR EST SERVI ET AUCUN PIXEL NE LE REND** (task-61 T1). `projection.seats[i].xp`
porte l'XP marqué sur le joueur (730.1), **toujours présent** et servi aux deux sièges — la 729.2 en
fait de l'Information Publique. Ce qu'une spécification doit trancher :

- **où il se pose.** Ce n'est pas un point de victoire : la piste de score (`.rb-bd__rail`, section
  27) compte ce qui gagne la partie (469), l'XP est une **ressource** (729) que la 317.2.d ne fait
  pas tomber à l'Expiration Step et qui se dépense (730.2). Le poser sur le rail ferait lire « ce joueur
  est plus proche de gagner » ;
- **avec quoi il se lit.** Douze cartes du corpus portent `[Level X]` (824), une passive dont la
  condition est une **comparaison sur ce nombre** : le jour où elle sera écrite, l'écran devra dire
  *quel seuil* est franchi, pas seulement le compteur. La donnée est là, le seuil ne l'est pas.

<a id="le-panneau-des-reponses"></a>
**LE PANNEAU DES RÉPONSES — toute réponse sans carte est un bouton du bandeau** (task-172,
[ADR 0101](../../../../docs/adr/0101-awaiting-detail-sert-les-reponses-sans-objet.md)). `public/js/session/answers.js` rend
dans `[data-turn-actions]`, devant le contrôle principal, un bouton par verbe que `awaiting.detail.answers` sert
(`keep`, `done`, `pay`, `accept`, `decline`, `amount`) et par entrée que le `detail` énumère (modes, cases, joueurs,
parts d'une répartition) ; il nomme la source et son contrôleur quand la carte est adverse. Il ne prend une question
que si aucun module ne la prend : une candidate qu'une case dessine reste à la désignation, une candidate sans case y
devient une face (`#designer-partout`).
Aucun bouton n'est pré-choisi ni focalisé ; les réponses se parcourent au `Tab` et s'activent à `Entrée` / `Espace`,
sans touche nouvelle. **Remontée au design** : le thème n'a aucun composant pour une rangée de réponses — le panneau
emploie le bouton du bandeau (`btn-outline-light btn-sm`) et les utilitaires de Bootstrap (`d-flex flex-wrap gap-2`),
et une borne de montant ou une répartition longue étire le bandeau (`.rb-bd-turn`, une seule ligne). Ce que la
spécification doit trancher : une surface de réponses — sur l'item de la Chain, sous la ligne d'attente ou en panneau
contextuel (UX §55) — et un contrôle de nombre.

<a id="designer-partout"></a>
**UNE CANDIDATE SERVIE SE DÉSIGNE OÙ QU'ELLE SOIT** (task-173). `public/js/session/designate.js` est la seule
désignation de l'écran, sous `target` (355.8) comme sous `choice` (422.1.a et ses énumérateurs) : il cherche le nœud
qui porte l'`instanceId` servi — une unité, un gear, le carton d'un Battlefield (`.rb-bd__bfcard`), la Legend Zone,
la Chain, la main, une ligne du tiroir du Trash — et le marque `.fx-target`, au clic et à `Entrée` / `Espace`. Le
tiroir s'ouvre sur le premier Trash qui porte une candidate, une fois par question, et se referme quand elle est
tranchée. Ce qu'aucune case ne dessine — le dessus d'un deck, un lot regardé ou révélé, la main d'en face — devient
une FACE du panneau des réponses, dans l'ordre servi (⚖️ n°1 de la task-173, tranché en A). L'objet d'une question
qui n'est pas une candidate (l'unité en suspens d'un Replacement, le membre d'un « *for each* ») prend `.fx-select`.
Le glissé de la main vers la défausse reste l'alternative d'une candidate de la main (`discard.js`). **Remontées au
design** : une face hors d'une case n'a aucun composant (une hauteur posée dans `rb-bd-target.css`, et le bandeau
s'étire) ; `.fx-target` est employé sur une ligne de tiroir et sur un carton de lieu, deux contextes que le thème n'a
pas dessinés ; `.fx-select` y dit « l'objet de la question », un sens que la section 30.4 ne lui donne pas ; et un item
de la Chain désigné par sa SOURCE (`Not So Fast`) marque la carte du plateau sans rien qui la relie à l'item — la
surimpression de B (`#refonte-chaine-et-trash`) reste la cible.

<a id="predire-au-navigateur"></a>
**UNE PRÉDICTION SE RÉPOND AU PANNEAU, SES CARTES Y SONT DES FACES.** « *Je garde le reste* »
(`predict:{rang}:keep`, 436.1.a) est un bouton du panneau des réponses (`#le-panneau-des-reponses`), dessiné
**seulement** quand l'attente sert le verbe `keep` — il l'est sur un « *You may play one* » et pas sur un « *Put 1
into your hand* » (lot regardé, task-136), et c'est `answers` qui le dit. Les candidates, le dessus d'un deck, n'ont
aucune case (128.4 — servies au seul siège attendu, ou aux deux après un `reveal`, 424.1) : elles sont des faces du
même panneau, dans l'ordre du regard (`#designer-partout`).
**Aucun siège CPU n'y mène** : `keeps_top_card` garde tout.

<a id="nommer-une-case-en-resolution"></a>
**UNE DESTINATION SE NOMME AU PANNEAU** (449.1). L'attente `choice` qui sert `locations[{id, index, name}]` se répond
par un bouton par case (`location:{rang}:{id}`, `#le-panneau-des-reponses`) : le `name` servi d'un Battlefield, et
« Base » pour la Base, qui n'en imprime aucun (141.1) — l'étiquette est une décision d'écran. Ce qui reste ouvert est le
geste **direct** sur la case (`.rb-bd__bf`, la Base), un contexte de `.fx-target` sans carte : une case n'est pas une
candidate, et la désignation ne marque que des objets. Un siège CPU y mène sur les deux paires de mesure (la 439.2.b.1 fait nommer la case d'un token,
`first_location` prend la Base).

<a id="designer-un-joueur"></a>
**UN JOUEUR SE DÉSIGNE AU PANNEAU** (355.9.a). L'attente `target` qui sert `players[{index}]` se répond par un bouton
par siège (`target:{rang}:player:{siège}`, `#le-panneau-des-reponses`), étiqueté du nom servi du siège et « (vous) »
pour le sien — se désigner soi-même est légal sur « *choose a player* » et le panneau ne le suggère pas. Ce qui reste
ouvert est une affordance de désignation sur la rangée ou la piste de score d'un joueur, un contexte de `.fx-target`
sur du chrome. Un siège CPU prend la première offerte (l'adversaire).

<a id="un-cout-de-base-optionnel-au-navigateur"></a>
**UN COÛT DE BASE OPTIONNEL SE PAIE OU SE DÉCLINE AU PANNEAU** (383.3.a). L'attente `pay` sert `answers` —
`["pay", "decline"]`, `pay` seulement si le pool couvre — et le panneau compose `basecost:{verbe}:{instance}` sur
l'item Pending de `chain.items[]`. Décliner n'est ni un `unplay:` (444.2.a) ni `Échap` : la 383.3.a.2 déclare la
capacité « *to have not triggered* ». Sur `equipement-offert`, équiper `B.F. Sword` ouvre la question de `Grand
Duelist`, et deux parcours y répondent (`session-equip.spec.js` `#la-question-de-la-legend-a-ses-boutons`). Ce qui
reste ouvert est la place : la question porte sur la CAPACITÉ (377.3.a.1), et deux boutons **sur l'item** de la
surimpression de la Chain la diraient mieux qu'un bandeau.

<a id="sarreter-de-designer"></a>
**« JE N'EN DÉSIGNE PAS DAVANTAGE » EST UN BOUTON** (355.13). L'attente `target` qui désigne « *jusqu'à N* » sert
`remaining` et le verbe `done` ; le panneau compose `target:{rang}:done` (`#le-panneau-des-reponses`). C'est un geste
**positif**, jamais `Échap` : la 355.15 fige ce qui est déjà désigné. Ce qui reste ouvert tient au GROUPE (355.11) :
sous « *at the same location* », la première désignation retire des marques sans qu'aucune carte ne bouge, et rien ne
le dit. Un siège CPU y mène sur les deux paires de mesure (`Singularity`, `Lux Proving Grounds`) et ne répond jamais
`done` tant qu'une candidate reste ; le plateau `reponse-arreter` y mène un siège humain.

<a id="repartir-un-split-au-navigateur"></a>
**UNE RÉPARTITION SE DIT AU PANNEAU** (355.14.e). L'attente `choice` qui sert `candidates[{instanceId, name, min,
max}]` et `remaining` (le MONTANT restant) se répond par un bouton par candidate et par montant de SA borne servie
(`split:{rang}:{instance}:{montant}`, `#le-panneau-des-reponses`) — l'écran ne calcule rien, la 355.14.g est déjà dans
`min`. L'entrée d'offre porte `splitInstanceId` et pas `instanceId` : aucun menu contextuel ne s'y pose. Ce qui reste
ouvert est le geste sur la carte elle-même (un nombre posé sur la cible). Un siège CPU y mène dès qu'une
liste porte `Volibear, Furious`.

<a id="unless-a-lautre-siege"></a>
**« *… UNLESS ITS CONTROLLER …* » SE RÉPOND AU PANNEAU, ET LE PANNEAU NOMME LE SORT ADVERSE.** `Shakedown` et `Hard
Bargain` ouvrent la 383.3.a.3 au contrôleur de la cible ; le panneau lui sert « Accepter » / « Décliner »
(`rescost:{verbe}:{source}`) et nomme la source et son contrôleur — « *« Shakedown » — sort de …* » —
(`answers.js` `sourceLine()`). Accepter y **évite** l'instruction au lieu de la débloquer : le libellé suit le verbe
servi, jamais une supposition sur ce qu'il produit. Ce qui reste ouvert est de dire CE QUE chaque réponse empêche,
que le serveur ne sert pas. Un siège CPU subit toujours (`declines_optional_costs`).

<a id="un-mode-a-lautre-siege"></a>
**UN MODE SE CHOISIT AU PANNEAU, Y COMPRIS À L'AUTRE SIÈGE** (355.3). Les `modes[{rank, steps[]}]` servis deviennent un
bouton chacun (`mode:{rang}:{rank}`), libellé « Mode {rank} » et ses identifiants d'instruction, et le panneau nomme
la source et son contrôleur quand la carte est adverse (`Party Favors`). Ce qui reste ouvert : un identifiant
d'instruction (`draw`, `channel`) ne dit pas que les deux joueurs en profitent. Un siège CPU répond `first_mode`.
Le refus `source_not_at_a_battlefield` a sa phrase (`api.js`) ; le motif grisé `not_at_a_battlefield` est un
`UnplayableReason`, que l'écran **imprime** sans le traduire (`UnplayableReason` `#ferme`).

<a id="emprunter-au-navigateur"></a>
**LA PORTE NAVIGATEUR D'UNE CAPACITÉ EMPRUNTÉE N'EXISTE PAS** (task-149, **zéro ligne de JS
écrite**). Le moteur offre `activate:{instance}:borrowed:{cardId}:{index}` sur `Heimerdinger,
Inventor` (477.2, schéma 1.60), et `gestures` porte `borrowedCardId` à côté d'`abilityIndex`. Le menu
contextuel compose `activate:{instance}:{index}` sans lire cette clef : il enverrait le rang d'une
capacité que la SOURCE n'imprime pas, que `POST /action` refuse (`action_not_offered`) — un refus,
jamais un geste faux. Ce qu'une spécification doit trancher : **comment le menu NOMME une capacité
qu'une autre carte imprime** (le serveur ne sert aucun libellé, seulement la carte du texte), et
**comment deux entrées de même rang se distinguent** quand deux prêteurs en portent une.

**⚠️ UN SIÈGE CPU Y MÈNE** : `Viktor Champion Deck` joue `Heimerdinger`, et la politique de Main Phase
prend l'identifiant servi par l'offre — le compte est dans la mesure de la task-149.

<a id="un-kill-de-cout-au-navigateur"></a>
**LE KILL QUI DÉSIGNE SE DÉSIGNE SUR LE PLATEAU** : le coût de `Malzahar, Fanatic` pose l'attente
`choice` avec des candidates du **Board** — publiques (107.1.d), servies aux deux sièges —, et la
désignation les marque là où elles sont (`#designer-partout`). Aucune liste ne porte la carte ; le
geste est celui que `Cull the Weak` fait jouer à un humain (`tuer-une-unite`).

<a id="un-tour-supplementaire"></a>
**UN TOUR SUPPLÉMENTAIRE NE SE VOIT NULLE PART** (task-150, schéma 1.61, **zéro ligne de JS**). `Time
Warp` insère un tour dans la file (735-738, `Boardgame` `#la-file-des-tours`), et l'écran de tour
dessine le Turn Player et la phase — rien ne dit que ce tour-ci est un tour **inséré** ni qui joue
après lui. `state.turnQueue` est servi brut (ADR 0012) et la projection n'en porte rien. Ce qu'une
spécification doit trancher : où se lit « *tour supplémentaire* » (le marqueur « \* » de la 738), et
si l'écran montre la file entière ou seulement le prochain siège.

<a id="chaque-joueur-regarde-au-navigateur"></a>
**LE LOT DE L'ADVERSAIRE SE RÉPOND AU PANNEAU** (task-150, `Promising Future`) : la question de la
436.1 est posée à CHAQUE siège, l'un après l'autre, au même rang — donc un joueur humain reçoit une
attente `choice` au milieu de la résolution d'un sort qui peut être ADVERSE, sur le dessus de SON deck
(128.4, masqué pour l'autre siège). Ses candidates sont des faces du panneau, sans « *keep* »
(« *chooses one* » n'est pas un « you may ») ; le plateau `lot-regarde` y mène un humain sur sa carte.

<a id="une-valeur-de-prevent"></a>
**UNE VALEUR DE PREVENT NE SE VOIT NULLE PART** (task-151, schéma 1.62, **zéro ligne de JS**).
`Ki Barrier` pose un `ActiveEffect` `prevent` qui décroît à chaque dégât absorbé (437.3), et
`Unyielding Spirit` une fenêtre retardée pour le tour : l'écran ne dessine ni la valeur restante sur
l'unité ni la fenêtre. `state.activeEffects` est servi brut (ADR 0012) et la projection n'en porte rien.
Ce qu'une spécification doit trancher : où se lit « *prévient encore N* » sur une carte, et si la
fenêtre « *tous les dégâts de sorts et capacités* » se montre au niveau de la partie.

<a id="un-membre-demande"></a>
**UNE QUESTION « *FOR EACH … YOU MAY* » SE RÉPOND AU PANNEAU, SUR SON MEMBRE** (702.2.b, `Overt Operation`). Le
panneau compose `rescost:{verbe}:{memberInstanceId}` et non l'instance de la source, et l'unité demandée est marquée
`.fx-select` sur le plateau pendant chacune des N questions (`#designer-partout`).

<a id="chaque-siege-designe-au-navigateur"></a>
**« *EACH PLAYER KILLS ONE OF THEIR UNITS* » SE DÉSIGNE SUR LE PLATEAU** (task-154, `Cull the Weak`,
`Acceptable Losses`) : l'arrêt `each_seat_choice` pose à chaque siège tour à tour une attente `choice`
dont les candidates sont ses unités ou gear du **Board** ; la désignation les marque là où elles sont,
et le panneau nomme la source et son contrôleur quand le sort est adverse (`#designer-partout`, plateau
`tuer-une-unite`). Ce qui reste ouvert : dire « *désigne une de tes unités à TUER* » — le verbe de
l'instruction n'est pas servi, et la marque dit « Désigner ».

<a id="decliner-au-navigateur"></a>
**« *EACH PLAYER MAY RETURN A UNIT* » SE DÉCLINE AU PANNEAU** (411.1, `Whirlwind`) : le verbe `keep` y est servi et le
panneau compose `predict:{rang}:keep`, libellé « Garder » — un libellé par verbe, pas par question. Les candidates
du Board de cette attente se désignent sur le plateau (`#designer-partout`).

<a id="arreter-de-tuer-au-navigateur"></a>
**« *KILL ANY NUMBER OF FRIENDLY UNITS* » S'ARRÊTE AU PANNEAU** (355.13, `Commander Ledros`) : le verbe `keep` est
servi sous l'attente du coût et le panneau compose `predict:{rang}:keep` — l'identifiant du moteur, qui n'est **pas**
un `choice:{rang}:keep`. Les unités du Board se désignent sur le plateau (`#designer-partout`) ; reste ouverte la
remise déjà acquise (`detail.killed` du journal, non servie).

<a id="designer-dans-son-trash-au-navigateur"></a>
**« *RECYCLE 3 FROM YOUR TRASH* » SE DÉSIGNE DANS LE TIROIR** (task-156, `Dr. Mundo, Expert`). L'arrêt
`trash_choice` sert des `choice:{rang}:{instance}` dont les cartes sont dans le Trash du siège (108.2.d) :
la question ouvre le tiroir, ses lignes se marquent, il se redessine d'une question à l'autre et se
referme quand la dernière est tranchée ; `remaining` est imprimé par la ligne d'attente
(`#designer-partout`, plateau `recycler-du-trash`). Ce qui reste ouvert est la vue qu'on PARCOURT
(`#refonte-chaine-et-trash`).

<a id="designer-un-battlefield-au-navigateur"></a>
**« *CHOOSE A BATTLEFIELD* » SE DÉSIGNE SUR LE CARTON DU LIEU** (task-157). Une attente `target` peut
offrir le carton d'un Battlefield (`target:{rang}:{instance}`, `location: battlefield:N` — `Stormbringer`,
`Siphon Power`, `Stare Down`) : `.rb-bd__bfcard` porte l'instance servie et se marque, au clic comme au
clavier (`#designer-partout`, plateau `designer-un-battlefield`).

<a id="deux-cartes-cachees-au-navigateur"></a>
**UNE FACEDOWN ZONE PEUT PORTER DEUX CARTES** (task-159, **zéro ligne de JS**). `Bandle Tree` porte
l'occupation maximale à deux (107.3.b.1) : l'offre `hide:` reste ouverte sur ce Battlefield avec une carte
déjà cachée, et le `facedown.count` d'un Battlefield servi par la projection peut valoir deux. Ce qu'une spécification doit trancher est
comment l'écran montre deux cartes face cachées au même lieu, et le plafond que le lieu porte.

<a id="un-remplacement-optionnel-au-navigateur"></a>
**UN REPLACEMENT OPTIONNEL SE RÉPOND AU PANNEAU** (371.2.a, `The Boss`, `Unlicensed Armory`) : `answers` sert
`accept` seulement si le pool couvre et que la source est prête, `decline` toujours, et le panneau compose
`replace:{verbe}:{replacement.instanceId}` ; les taps de la 444.2.c se font sur les runes, comme pour tout paiement.
L'unité EN SUSPENS — elle n'est pas morte (370.1.c) — est marquée `.fx-select` pendant la question
(`#designer-partout`).

<a id="un-montant-au-navigateur"></a>
**« *PAY ANY AMOUNT OF [A]* » SE PAIE AU PANNEAU** (204.3.b, `Bullet Time`, `Hextech Anomaly`) : l'attente sert le verbe
`amount` et la borne `amount: {min, max}` — jamais N verbes —, et le panneau dessine un bouton « Payer X » par valeur
de la borne (`rescost:amount:{X}:{source}`), plus « Décliner ». Ce qui reste ouvert est un contrôle de nombre qui ne
soit pas une rangée de boutons quand la borne est grande.

<a id="decliner-une-defausse-de-base-au-navigateur"></a>
**« *YOU MAY DISCARD 1 TO …* » POSE DEUX QUESTIONS À LA SUITE** (`Super Mega Death Rocket!`) : la première se répond au
panneau (« Accepter » / « Décliner »), la seconde est la défausse ordinaire de `discard.js`. Ce qui reste ouvert est de
dire que la seconde suit un oui.

<a id="ce-quune-revelation-montre"></a>
**CE QU'UNE RÉVÉLATION MONTRE N'EST SERVI NULLE PART** (task-72 T2, **zéro ligne de JS écrite**).
Le handler `reveal` (424) présente les N cartes du dessus du Main Deck « *to all players* » et la
424.1.a.2 les laisse dans leur zone : rien ne bouge, rien n'est marqué, et **`projection` n'en porte
aucun champ**. C'est le régime de la prédiction (`#predire-au-navigateur`) avec une différence qui
change tout pour l'écran :

- une **prédiction** ouvre une attente, donc l'écran a un moment où poser la question. Une
  révélation n'en ouvre aucune — la 424.1.b dit « *does nothing else beyond become temporarily known
  information* », donc le fait passe **entre deux snapshots** et l'écran ne le voit jamais ;
- ce qu'elle montre est **public** (424.1, « *to all players* ») là où le dessus d'un deck prédit
  n'est vu que du siège attendu (108.2.a). Les deux ne se dessinent donc pas au même endroit.

Ce qu'une spécification doit trancher : **où montrer une information publique et temporaire** —
la 424.1.a.3 la borne à la résolution en cours, donc ce n'est ni un état de carte ni une zone. Le
journal ne la porte pas non plus, et c'est nommé : une résolution est une tâche du moteur, pas une
décision (`.agent/database.md`). **Aucun siège CPU n'y mènera** — les 15 nœuds compilables sont dans
des cartes qu'aucune liste du corpus ne joue.

**ET IL Y A UN TROISIÈME CAS DEPUIS LA TASK-99, le seul dont une PARTIE de la donnée soit servie** :
la 424.3.a fait présenter la **main d'un autre joueur**, puis y désigner une carte. L'attente `target`
et ses candidates — publiques, parce que la 424.1 les a présentées « *to all players* »
(`.agent/routing.md`) — atteignent l'écran, et les candidates sont des faces du panneau des réponses
(`#designer-partout`, plateau `main-adverse-revelee`, `Mindsplitter` dans `Baron Do Mf Things`) ; ce
qui ne l'atteint pas est **le reste de la main**, que la révélation a rendu connu tout autant.

Ce qu'une spécification doit trancher **en plus** des deux questions ci-dessus : une main d'en face
n'a **aucune case** sur ce plateau — l'overlay de main est celui du spectateur (`#touches`, `F9`) —,
donc la montrer ENTIÈRE, distincte de sa propre main, demande un contenant qui n'existe pas (le B du
⚖️ n°1 de la task-173).

<a id="la-pile-a-perdu-son-plateau"></a>
**LA PILE MIXTE N'A PLUS DE PLATEAU PRÉ-MONTÉ** (task-86, mesuré). §12.13 promet que la
surimpression montre la pile **entière**, capacité comprise, et le seul état du dossier qui tenait
un sort **et** une déclenchée était `cible-attendue`. Les capacités retardées (390) rendent
`Confront` jouable, le siège CPU pose une unité de plus, et la déclenchée du Legend part
**après** que le sort a résolu au lieu de s'empiler dessus — l'état tient désormais **un** item.

La seule pile à deux qui subsiste (`attaque-cible`, séquences **186-190** — une fenêtre et non plus
deux depuis la task-128) est faite de deux **capacités**, donc sans aucune face à dessiner : le
parcours ne peut plus éprouver la **ligne sans face** à côté d'une carte. Il garde tout ce que §12.13
promet sur la pile SERVIE — l'inversion, les ordinaux, le compte de faces, le mot d'état, le voile —
et l'écart est nommé plutôt que retiré en silence (`session-read.spec.js`
`#la-pile-a-perdu-son-plateau`).

**ET LE SMART PASS A PERDU LE SIEN AU MÊME TITRE** (task-128, mesuré) : l'état que
`move-et-showdown` nommait `showdown-smart-pass` prouvait une **absence** — une fenêtre de la 347
que le siège tenu n'avait jamais vue —, et le Smart Pass ne tire que si l'offre de ce siège ne porte
**que la passe** (`src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md#le-smart-pass`). `Lux Proving Grounds` tient deux `Stupefy`
jouables en Showdown (347.1), donc le siège EST interrogé : l'état s'appelle désormais
`showdown-referme` et le parcours affirme ce qui est vrai — **deux** passes consignées, celle du CPU
(`only_legal_action`) et celle du joueur (`decidedBy` nul). Le Smart Pass reste écrit et testé au
moteur ; ce qu'aucun plateau pré-monté ne montre plus est son **effet à l'écran**.

**Ce qui rendrait les deux n'est pas un producteur mais un SCÉNARIO** : une suite de gestes qui
empile délibérément un sort Pending et une déclenchée pour la première, et un plateau dont la main du
siège tenu n'a **rien** à jouer dans une fenêtre pour la seconde. `app:e2e:stage` ne fabrique aucun
état (`StagedScenario` `#rien-nest-fabrique`), donc il faut les jouer.

<a id="un-sort-joue-en-resolution-au-navigateur"></a>
**UN SORT JOUÉ EN RÉSOLUTION N'A JAMAIS ÉTÉ VU À L'ÉCRAN** (task-161) : `Kai'Sa, Evolutionary` pose un sort Pending
au-dessus d'une résolution PARQUÉE (`moteur/19-play-en-resolution.md#un-sort-joue-en-resolution`) ; le chemin est tenu
par le moteur et par `POST /action` (`GameSessionSpellPlayedInResolutionTest`), et aucune liste ne porte la carte. Un
« *any number* » (`Fox-Fire`) se ferme au bouton « Arrêter là » (`done`, `#sarreter-de-designer`). Ce qui reste à
regarder est ce que la surimpression de la Chain dit de l'item parqué.

<a id="les-nouveaux-choix-au-navigateur"></a>
**LES NOUVEAUX CHOIX SE GARDENT AU PANNEAU** (753, `Mystic Reversal`) : l'arrêt `new_choices` sert le verbe `keep`
sous l'attente `target`, et le panneau compose `target:{rang}:keep`. `Twisted Fate, Gambler` (un item Pending
au-dessus de celui qui résout) et `Divine Judgment` (jusqu'à huit questions `choice` par siège, dont deux sur la MAIN)
n'ont jamais été vus à l'écran : aucune liste ne porte ces cartes. Leurs candidates se marquent là où elles sont
dessinées — le Board, la main — par la désignation (`#designer-partout`).

<a id="le-power-bi-domaine-au-navigateur"></a>
**LE POWER D'UNE CARTE BI-DOMAINE SE LIT « L'UN OU L'AUTRE »** (135.2.e.6.c) : la ligne d'attente écrit `powerOneOf`
en toutes lettres — « 1 Mind ou Order » —, sans symbole de domaine, à côté de l'Energy (`translate.js`
`remainingCostLine()`). Le geste ne change pas : le joueur tape la rune qu'il veut.

<a id="une-fois-par-tour-au-navigateur"></a>
**CE QUE LA TASK-165 SERT SANS L'AVOIR JAMAIS MONTRÉ** : une CAPACITÉ visée par un contre (`Not So Fast`) se désigne
par sa SOURCE, donc l'écran marque la candidate sur le plateau et non sur la pile (`#designer-partout`), sans rien qui
la relie à l'item ; un Equipment offert en
`[Reaction]` par `Jax, Unmatched` se joue comme toute Reaction. Le refus `ability_already_used_this_turn` a sa phrase
(`api.js`) ; le motif grisé `already_used_this_turn` est un `UnplayableReason`, imprimé tel quel par le menu
contextuel (`UnplayableReason` `#ferme`). Les chemins sont tenus par le moteur
(`SpiritforgedRanksThirtySixToFiftyNineTest`).

<a id="deux-fenetres-du-tour-au-navigateur"></a>
**CE QUE LA TASK-166 SERT SANS L'AVOIR JAMAIS MONTRÉ** (task-166). Trois formes : la carte du Trash que `Rumble,
Hotheaded` désigne à l'étape 2 (`#la-seconde-designation`) se désigne dans le tiroir comme toute candidate du Trash
(`#designer-partout`), mais aucune bulle ne dit « *le Mech que vous jouerez si vous recyclez* » ; les
deux fenêtres du tour — l'Énergie ignorée de `Jayce, Man of Progress` et le `[Repeat]` accordé par `Temporal Portal` —
ne se voient qu'à travers le prix et la forme `repeat` que l'offre sert, sans marqueur de la fenêtre elle-même ; et un
Score que `Tianna Crownguard` interdit n'est signalé nulle part (le Battlefield passe au contrôleur, le compteur de
points ne bouge pas). Les chemins sont tenus par le moteur (`SpiritforgedRanksSixtyToEightyFourTest`), jamais par le
navigateur.

<a id="le-bannissement-na-aucune-case"></a>
**LE BANNISSEMENT N'A AUCUNE CASE SUR LE PLATEAU** (task-94, **zéro ligne de JS écrite**). La 108.6
en fait une zone **publique** — au même titre que le Trash (108.2.d), qui a son tiroir depuis la
tranche 8 — et le moteur y envoie désormais des cartes par deux chemins : la sortie de Chain d'un
`[Flow]` (829.1.b.1, task-65) et la Game Action Banish (427, task-94). **Rien ne les montre**, et
`projection` n'en sert aucun champ.

Ce qu'une spécification doit trancher :

- **où la poser.** Ce n'est pas un second Trash : la 108.6 en fait une zone dont rien ne revient,
  donc l'écran doit dire « ces cartes sont hors de la partie » là où le Trash dit « ces cartes
  peuvent revenir » (829, 416). Les deux ne peuvent pas partager le même tiroir sans effacer cette
  différence ;
- **ce qu'elle montre d'un aller-retour.** Les quatre cartes de la task-94 y déposent une unité et
  la rejouent **dans le même pas de résolution** : entre deux snapshots, le Bannissement est vide
  avant et vide après. Un tiroir qui ne montre que l'état ne verrait donc jamais rien — c'est la
  même question que `#ce-quune-revelation-montre` pose pour une information temporaire ;
- **combien ça compte.** Sur 30 parties `Teemo Turbo Tempo` / `Kai'Sa`, 66 bannissements suivis de
  66 rejeux : la zone est traversée, jamais peuplée durablement.

<a id="pourquoi-pas-jouable"></a>
**POURQUOI UNE CARTE EST GRISE — la donnée est livrée, le rendu est nommé et non rendu.** Chaque
carte de la main du spectateur porte un `unplayable` (`null` quand le moteur l'offre, sinon
`{layer, reason, rule, detail}`, vocabulaire fermé — `.agent/routing.md`), et le menu contextuel
grise l'entrée avec son motif — la seule réponse qui se voie aujourd'hui. Ce que la spécification
doit prévoir :

- **une affordance de raison sur la carte atténuée** — la **couche** décide de ce qu'un joueur fait
  ensuite : `not_executable` ne s'ouvrira pas pendant la partie, `not_payable` s'ouvre en préparant
  une rune, `no_legal_choice` dès qu'une unité arrive, `not_now` au pas suivant, et `restricted`
  quand l'**état de la source** change — jamais de lui-même. Les six ne se dessinent pas pareil, et
  confondre `not_now` avec `restricted` enverrait attendre un tour qui ne changera rien ;
- **une place pour le motif**, qui est un identifiant du moteur et non une phrase : le traduire à
  l'écran est une décision de design, pas une décision de moteur — le serveur ne sert que
  l'identifiant, et c'est ce qui garde `riftbound:effects:coverage`, la roadmap et l'écran d'accord
  sur le même mot.

**`[data-playable]` N'A AUCUN PRODUCTEUR, et c'est la remontée la plus coûteuse de cette liste.** Le
thème ne connaît cette marque que sous sa forme **négative** —
`.rb-bd[data-state^="showdown"] .rb-bd__face:not([data-playable]) { opacity: .42 }` — donc **tout le
plateau s'atténue** dès qu'un Showdown s'ouvre ou qu'un état est Closed, pendant que la **main ne
s'atténue pas du tout** (elle est un overlay hors de `.rb-bd`, c'est-à-dire exactement la zone où
« laquelle puis-je jouer ? » se pose, UX §15). C'est l'inverse de ce que UX §17 et RFT-UX-003
exigent en REQUIS, et une propriété de `public/css/rb-bd-target.css` la contourne pour rendre
lisible la carte qu'on demande de désigner. **Ce qui le débloquerait n'est pas une ligne de JS mais
une DONNÉE** : les unités du Board n'ont pas d'`unplayable`, et celui de la main n'est pas dessiné —
reposer la marque sans elles demanderait de décider *ce qui est jouable* dans le navigateur.

<a id="cibler-au-clic"></a>
**CE QUE LA CIBLE VA SUBIR N'EST PAS DIT.** L'affordance de cible existe (`.fx-target`, section 30.4)
et le rang de l'instruction est rendu en texte ; ce qui manque est de relier le surlignage à la
surimpression de §12.13, seule à savoir ce que l'item pendant fera de la cible — l'action ne le
porte pas, et délibérément (`RiftboundTargetActions` `#pas-la-carte`). **La troisième affordance de
UX §94 reste sans producteur** — `.fx-target.is-chosen`, « celui qui est retenu » : désigner referme
la question dans le même pas, donc il n'y a rien à marquer après.

<a id="deplacer-une-unite"></a>
**RIEN À L'ÉCRAN NE DIT *OÙ* UNE CASE ENVERRA LA CARTE.** Le chemin sans souris l'annonce par
`aria-label` (« Déplacer *X* vers *Ionia* (Battlefield 1) ») : un lecteur d'écran l'entend, un œil ne
le lit pas. L'**affordance de destination** n'a aucun composant dans le thème, et le nom du lieu est
servi — c'est le rendu qui manque, plus la donnée. Le thème allume un emplacement valide sur
`.rb-bd__slot` (`.fx-drop`, RFT-UX-004), mais une case de Battlefield est un `.rb-bd__bf` et n'en est
pas un ; et il n'a aucun **état de survol** pour dire *laquelle* de ces cases recevra la carte
(`rb-bd-drop.css` en attendant).

**UN COMPOSANT « MENU CONTEXTUEL » ANCRÉ À UN POINT.** Le thème porte la liste (`.dropdown-menu`),
ses entrées (`.dropdown-item`) et leur état désactivé, tous employés tels quels ; ce qu'il n'a pas
est l'**ancrage** — sa seule liste flottante est le `dropdown` de navbar (§8), que Popper accroche
sous un bouton, et un clic droit n'a pas de bouton. `.rb-bd-menu` porte donc trois propriétés dans
`app.css` (`position`, `z-index`, `margin`) et rien d'autre. Les trois questions qu'un dropdown de
navbar ne pose pas : la largeur, l'ombre, et le comportement au bord de l'écran — ce dernier
**mesuré** : une carte de main du siège du bas ouvre un menu qui descend sous le pli, dans la zone
même où la question se pose le plus.

<a id="ordonner-des-declenchements"></a>
**UN CONTENANT POUR LES PANNEAUX DE DÉCISION EN COURS DE PARTIE.** La section 30.7 donne la
**liste** d'ordonnancement (`.rb-order`, `__n`, `__btns`, `__btn`, `__grip`), employée sans une
propriété de surcharge ; ce qu'elle ne donne pas est la boîte qui la porte. La section 30.6 est dans
le même cas — les composants de la modale de paiement (`.rb-pay__*`) existent, son contenant non —
donc ce n'est pas un oubli isolé mais **une case vide du thème**, et §12.12 promet pourtant « *un
composant chacun* » pour les neuf attentes. Le seul overlay du thème est celui de la **mise en
place** (`.rb-setup`, section 28), emprunté par ses deux règles génériques (un fond fixe, une boîte
bordée) : **zéro ligne d'`app.css`**, mais le nom ment. Trois questions à trancher : le contenant se
partage-t-il avec la modale de paiement, porte-t-il un rail d'étapes (`.rb-steps` est propre à la
117), et que devient `.rb-order__grip` si le glisser n'est jamais écrit — le thème le dessine
(`cursor: grab`) et **rien ne l'écoute**, les BOUTONS étant le chemin principal.

<a id="colonne-outils"></a>
**LA COLONNE D'OUTILS DU PLATEAU** — un composant entier hors thème. **Sa position est une décision
de Raulnet (2026-08-16), vérifiée à l'écran** : tout à gauche du cadre, la piste de score à sa
droite, donc l'ordre des pistes est `outils | rail | aire de jeu`, porté par l'ordre du **document**
(pas un `order` CSS, qui séparerait le visuel de la tabulation) et verrouillé par un test de page.
Le thème ne connaît qu'une colonne de chrome dans le cadre 16/9, la piste de score
(`.rb-bd__rail`, section 27), et n'a **rien** pour les commandes qui agissent sur la *partie* plutôt
que sur le *jeu*. `public/css/rb-bd-tools.css` la porte, chargé par la seule vue de partie : la
poser dans `app.css` donnerait une troisième piste à tout plateau rendu ailleurs.

**Son coût est nommé** : `--bd-w` dérive de `--bd-h`, donc le cadre garde ses dimensions et la place
vient de l'**aire de jeu**, qui perd ~3 % de largeur. L'alternative — poser la colonne hors du
cadre — aurait décentré le plateau et cassé le seul invariant du composant. Elle **accueille plus
d'un bouton** (le retour arrière, l'aide) : c'est une pile et non une commande isolée, et la
remontée doit porter le côté et l'ordre, pas seulement le composant.

<a id="modale-sans-fondu"></a>
**AUCUNE MODALE DE CET ÉCRAN NE SUPPORTE `fade`, ET LA CAUSE N'EST PAS ÉTABLIE.** Bootstrap attend
la fin de la transition d'ouverture avant de se déclarer ouvert ; cet instant n'arrive jamais ici,
donc ni `Échap` ni `hide()` ne referment (`preview.js` `#louverture-doit-finir`). **Mesuré** sur
`#rollback-modal` par une sonde Playwright : `_isTransitioning: true` / `_isShown: true` deux
secondes après `Échap`. Les trois modales de cet écran sont contournées une à une en s'écrivant
**sans `fade`** — et **aucune ne l'est à la source** : la quatrième naîtra avec le même défaut tant
que le thème ne le corrigera pas. La modale d'aperçu, elle, est **partagée** avec les écrans de
carte et de deck et doit garder son fondu ailleurs, donc son contournement est en JS.

<a id="rangee-runes"></a>
**LA STRUCTURE DE LA RANGÉE DES RUNES** (décision Raulnet, 2026-08-16) : les trois compteurs sont une
case à eux, au même rang structurel que la Legend une rangée plus loin, donc la rangée de niveau 1
est `deck de runes | compteurs | runes * | trash` en bas et son miroir en haut. Le thème ne prévoit
rien de tout ça — sa `.rb-bp__row--lv1` a **trois** colonnes et son seul compteur pour cette case est
`.rb-bd__pool`, une pastille absolue au bord extérieur. Le gabarit à quatre colonnes vit dans
`rb-bd-runes.css`, et la teinte du tour a dû être étendue à la main (`app.css`) parce qu'elle
s'accroche à `.rb-bd__slot` et que les compteurs n'en sont pas un. **Une rune flottante** (recyclée
et encore reprenable) n'a par ailleurs aucune marque dans le thème alors que les compteurs la
comptent.

**ET LES POCHES FLÉCHÉES DU POOL SONT SERVIES SANS QU'AUCUN PIXEL NE LES RENDE** (task-104, **zéro
ligne de JS ni de CSS**). `projection.seats[i].pockets` porte les parts du Rune Pool dont l'usage est
borné par un texte de carte (377.2.b — `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md#les-poches-flechees`), avec leur borne en
identifiants ; la case des compteurs, elle, ne connaît qu'Energy et Power. Ce qu'une spécification
doit trancher :

- **où se lit « 2 Energy, mais seulement pour un sort »**. Ce n'est ni un troisième compteur ni une
  fraction du premier : le total dépensable dépend de **ce qu'on paie** (une unité n'y a pas droit),
  donc un chiffre unique serait faux pour la moitié des gestes de la main ;
- **ce que la borne dit d'elle-même.** Le serveur sert `{action, cardTypes}` ou `{window}` en
  identifiants et **aucun libellé** — « seulement pour jouer des sorts » est une décision d'écran,
  la stance de `#pourquoi-pas-jouable` pour un motif d'`unplayable` ;
- **ce qu'elle devient quand elle est vide.** Une poche à zéro reste servie jusqu'à la 316.3, donc
  l'écran doit distinguer « fléchée et dépensée » de « aucune poche » — ou choisir de ne rien
  montrer, ce qui est une réponse et pas un oubli.

**Sept cartes du corpus en produisent une**, et deux des trois paires de mesure les jouent : la
question n'est pas théorique, elle est simplement invisible.

**ET LE POOL A UNE COLONNE DE PLUS QUE PERSONNE NE DESSINE** (163.2.b, task-112, schéma 1.47) :
`projection.seats[i].powerPool` porte `universal`, le Power **universel** que dix cartes ajoutent
(« *[Add] [A]* »), et `pockets[].power` porte le sien quand la carte le flèche. La case des
compteurs ne connaît qu'Energy et Power **par domaine**. Ce qu'une spécification doit trancher :
**où se lit un Power qui paie n'importe quelle couleur** — le ranger sous un domaine serait faux (la
163.2.a en donne la liste fermée et « n'importe lequel » n'en est pas un), le sommer aux autres
ferait lire une couleur qu'on n'a pas, et le poser à part demande une colonne de plus dans une case
qui en a déjà trois. Deux des cartes sont des **Legends** : la question se pose donc dès le tour 1 de
toute partie qui les joue, et non à la faveur d'un tirage.

**LES QUATRE PHASES D'AVANT LA MAIN s'affichent par leur initiale** (A, B, C, D), seules Main et
Ending gardant leur nom — décision d'affichage de Raulnet du 2026-08-16, que la section 29 appelait
déjà (« sept phases toutes lisibles, c'est sept fois rien de lisible ») sans la rendre. Le nom
complet reste porté par `title`/`aria-label` sur chaque segment.

**`/design/board-kit.html` A ÉTÉ LIVRÉ ET N'A PAS ÉTÉ CONFRONTÉ.** §12.13 le désigne comme l'épreuve
de référence des HUIT composants du plateau interactif ; la structure HTML de la chaîne avait dû
être **dérivée des sélecteurs** faute d'épreuve, et la relecture qui confronte la dérivation à
l'épreuve reste un travail nommé et non fait. Ce que cette dérivation a trouvé au passage : la
section 30.1 positionne `.rb-chain` et `.rb-chain-veil` en absolu **sans qu'aucune règle ne déclare
de bloc conteneur**, donc les deux se résolvent contre le viewport et le voile couvre l'écran entier
— exactement la modale que §12.13 refuse d'en faire. Celle-là n'a **pas** à être corrigée à la
source : §12.13 écrit que les positions sont légitimement du CSS de page, et l'ancre vit dans
`app.css` (avec le `pointer-events: none` qui empêche une teinte de voler les clics).

**LE THÈME NE SAIT PAS NICHER UN CONTENEUR DANS UNE BANDE SANS LUI FUIR DESSUS**, et c'est ce qu'une
spécification doit corriger. Trois déclarations se contredisent une fois la HZ empilée sous la carte
du lieu, et `public/css/rb-bd-hz.css` les surcharge chacune avec son commentaire :

| Ce que le thème déclare | Pourquoi ça ne tient plus |
|---|---|
| `.rb-bd__bf--start .rb-bd__strip--p1 { grid-column: 1 / -1 }` | vrai tant que rien n'occupait la colonne de la carte sous la première rangée ; la HZ l'occupe, et sans la surcharge la garnison du joueur passe **sous** elle |
| `.rb-bd__strip { padding-inline: var(--bd-gap) }` | juste tant que la carte du lieu est un item de la **même rangée** ; elle est dans une colonne qui porte son propre retrait, et les deux s'additionnent à la frontière |
| le placement de `.rb-bd__bfcard` par sélecteurs **descendants** | la plus importante des trois : `.rb-bd__bf--end .rb-bd__bfcard { grid-column: 2 }` continue de matcher quand la carte est nichée, et `grid-column` s'applique alors à la grille de **ce** conteneur. **Mesuré au navigateur** : sur la bande `--end` la carte partait dans une seconde colonne implicite et la colonne passait de 210 px à 356 px ; sur `--start` le même mécanisme est **invisible**, donc le défaut ne se voyait que d'un seul côté |

**`.fx-target` A ÉTÉ ÉCRITE POUR UNE CARTE DU PLATEAU** et sert désormais une carte de **main** (un
overlay hors du cadre) : la marque tient parce qu'elle ne dépend que de la classe, mais le design
n'a jamais été consulté sur ce cas-là — et le Trash sélectionnable ci-dessous en fera un troisième
contexte. **Où vit l'étiquette d'une case vide** comme la HiddingZone, et ce qu'un porte-carte 5/7
tireté partage avec `.rb-bd__slot.is-empty` dont il emprunte le vocabulaire sans en être un, sont
les deux dernières questions ouvertes de cette liste.

<a id="refonte-chaine-et-trash"></a>
### À REFAIRE APRÈS LES MÉCANIQUES — le HTML de la Chain, et un Trash qu'on parcourt et où l'on choisit (décision Raulnet, 2026-09-03)

**Deux remontées au design, datées et NON commencées** : elles attendent que les mécaniques du plan 5
et de sa réserve soient livrées, parce que ce qu'elles doivent afficher n'a pas encore tous ses
producteurs. Elles sont écrites ici pour que la spécification parte de ce que le moteur SERVIRA, et
jamais d'une maquette qui devinerait.

**1. La surimpression de la Chain (§12.13) manque de lisibilité.** Ce qu'elle rend est juste — la
pile entière à l'envers, « résout du haut », le nom de la source d'une capacité, l'état suspendu —
et c'est devenu trop dense pour se lire pendant une partie : une pile de trois items dont deux sont
des capacités synthétisées (`[Temporary]`, task-57) ou déclenchées (task-40), avec leurs cibles,
leurs coûts de base et leurs questions ouvertes, ne se distingue plus d'un coup d'œil. Le HTML est à
**refaire**, pas à surcharger dans `app.css` (`.agent/frontend.md`) — c'est une spécification à
produire, avec les données que `projection.chain` sert déjà (`items[].card/source/status/
suspended/choices`) et rien d'autre.

**2. Le Trash doit devenir une vue où l'on PARCOURT et où l'on CHOISIT.** Aujourd'hui le tiroir
(`trash.js`) **liste**, et ses lignes se marquent quand une question y désigne (`#designer-partout`). Trois
familles de cartes vont lui demander une SÉLECTION, et toutes désignent des cartes d'une zone
**publique** (108.2.d), donc servies aux deux sièges sans le masquage de la main :

| Carte | Ce que le joueur fera dans le Trash | Ce que le moteur servira |
|---|---|---|
| `Vi, Destructive` (ogn-036-298) — « *Recycle 1 from your trash: give me +1 [M] this turn* » | choisir UNE carte à recycler, comme COÛT d'une activation (357.2) | **SERVI depuis la task-102** : une attente `choice` dont les candidates sont le Trash — la 3ᵉ zone après la main (422.1.a) et le dessus du deck (436, task-61) —, `remaining: 1`, et **AUCUN masquage** (108.2.d). La spécification part donc du servi, comme pour le `[Flow]` ci-dessous |
| `Last Rites` (sfd-150-221) — « *[Equip] — [Chaos], Recycle 2 cards from your trash* » | en choisir DEUX, un coût non standard à deux désignations | **SERVI par son ACTIVATION** (`remaining: 2`, 422.5 lue pour la 416.6) et **PAS par la 821** : un Weaponmaster paie ce coût « *as though that Equip ability was being activated* » **sans l'activer** (821.1.c.6), donc aucun item Pending ne porte la question et l'Equipment reste où il est (821.1.c.5) |
| `[Flow]` (829, **15 sorts**) — jouer un sort DEPUIS le Trash | choisir la carte à jouer, puis la payer | **SERVI depuis la task-65** : `gestures` porte un `kind: play` sur les cartes du Trash qu'un `[Flow]` autorise, `[]` sur les autres, et **aucun `unplayable`** nulle part. La spécification peut donc partir de ce qui est servi ; `Immortal Phoenix` et `Death from Below` (419.3), elles, n'ont **toujours** pas de producteur — leur refus est au-dessus du nœud `play` (`src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md#la-troisieme-origine`) |

Ce qu'une spécification devra trancher, et que le tiroir actuel ne sait pas faire : **parcourir un
Trash grand** (trente cartes au tour 15 est ordinaire — défilement, pagination ou filtre par type,
et la 108.2.d ne borne rien) ; **marquer les candidates** dans une liste où toutes ne le sont pas
(le tiroir d'aujourd'hui pose `.fx-target` sur une ligne, un contexte que le thème n'a pas dessiné —
`#designer-partout`) ; **choisir PLUSIEURS** d'un geste, là où le tiroir répond une question à la fois
et laisse la ligne d'attente imprimer `remaining` ; et **distinguer** « je regarde le Trash » de « je
choisis dans le Trash » (une question posée au seul siège attendu), que le tiroir ne distingue que par
ses marques.

**Ce que la remontée ne demande PAS au moteur** : rien de neuf côté données pour les deux premières
lignes (une attente `choice` avec des candidates servies, la forme de la 7b), et la troisième a son
producteur depuis la task-65 — le `gestures` d'une carte du Trash est servi, et **aucune ligne de
projection n'a été écrite pour ça** (`pose()` le pose sur tout nœud à `instanceId`). Une question de
plus lui est **propre** : une carte du Trash n'a **aucun** `unplayable`, donc l'écran ne peut pas
dire pourquoi un `[Flow]` impayable n'est pas offert — il est absent, pas grisé. Le tiroir désigne
une carte par question depuis la task-173 (`#designer-partout`) ; la vue qu'on parcourt attend la
spécification.

### Ce que l'écran ne sait pas encore faire

- [ ] **`.rb-bd__waiting` — « l'IA calcule ».** Aucun moment de calcul asynchrone n'existe :
      `advance()` fait décider les sièges CPU **dans la requête**. Une barre indéterminée
      permanente affirmerait un calcul qui n'a pas lieu. Elle arrive avec une IA qui réfléchit
      assez longtemps pour qu'on l'attende — donc avec `SearchEngine`.
- [ ] **`GET /state?sequence=N` est servi et rien à l'écran ne le demande.** `session/main.js`
      appelle `GET /state` sans rang et rend le dernier état, toujours ; `stagedState()`
      (`tests/js/e2e/_game.js` `#lecture-a-deux-etages`) rend donc **deux étages** en le disant —
      la projection au rang nommé, l'écran à l'état courant. Ce qui le débloque est un mode
      **lecture seule** de la vue de partie, écarté nommément par
      [ADR 0015](../../../../docs/adr/0015-pas-de-mode-lecture-seule-de-sequence.md) : c'est un chantier de
      **rendu entier** (tout l'écran doit accepter un état non courant, gestes éteints, attente
      d'époque), qui viendra seul ou avec le replay (phase 4).
- [ ] **Un plateau pré-monté pour `order_triggers` — le geste est ATTEIGNABLE, le scénario reste à
      écrire.** `app:e2e:stage` ne **fabrique** aucun état (`StagedScenario` `#rien-nest-fabrique`),
      donc un plateau ne naît que d'une suite de gestes qu'une partie réelle produit — et une partie
      réelle en produit : **54 lignes `kind = 'order_triggers'` sur 360 parties** (`order:0,1`, deux
      options à chaque fois), toutes sur `Lux Proving Grounds`. Ce qui manque est un scénario qui
      joue jusque-là et un parcours qui le regarde, pas un producteur.

      **Le motif qui figurait ici — « ce qui le débloquerait n'est pas une carte mais un
      `CardScorer` » — est FAUX**, et la task-69 l'a mesuré sans le chercher : les 54 lignes se
      répartissent 18/18/18 entre trois profils de Main Phase, donc elles se produisent
      **identiquement sous `deck_plan` nu**. Une tranche entre les deux mesures a donné un producteur
      à un lot de deux déclenchements, sur une paire que la mesure de l'époque ne couvrait pas
      ([task-69](../../../../docs/tasks/task-69-un-siege-cpu-qui-active.md#plateaux)).
- [ ] **DÉCLARER un coût additionnel optionnel — et depuis la task-82 il est OFFERT dans une vraie
      partie.** Un siège CPU ne le déclare jamais : `first_play_*` prend la forme **nue**, toujours
      offerte en tête (`RiftboundTurnActions` `#une-action-par-forme`). Ce qui a changé est le
      **premier terme** de l'aveu, et il est mesuré sur 60 parties CPU contre CPU
      (`Rumble Mecha Zero Battering Ram` / `Ambessa Fox And Wolf`, plus la paire de référence) :

      | Coût | Offert | Déclaré |
      |---|---|---|
      | `[Repeat]` (820) | **41 fois** | **0** |
      | un coût écrit par la **CARTE** (356.2.b, `additional`) | **35 fois** | **0** |
      | `[Accelerate]` (805) | 0 | 0 |
      | `[Empower]` (827) | 0 | 0 |

      **La troisième ligne est arrivée par la task-143**, et elle est mesurée sur une AUTRE paire —
      `Zed Champion Deck` / `Garen Proving Grounds`, 30 parties, qui joue trois `Ruthless Strike`
      (« *As you play me, you may discard 1 as an additional cost* »). Elle ne change rien à l'aveu :
      la forme nue reste offerte en tête et aucune politique ne déclare.

      C'est la **première** fois qu'une seconde forme de `play:` apparaît dans les `alternatives`
      d'une partie réelle, donc la première fois qu'un plateau pré-monté n'est plus nécessaire pour
      *voir* le geste — il l'est encore pour le **faire**, aucune politique ne déclarant. Une des 41
      porte par ailleurs une forme que le navigateur n'a jamais rencontrée : `play:{instance}:repeat`
      **sans destination**, la 820 ne réservant rien aux unités (`.agent/routing.md`).

      Les deux gestes sont éprouvés au moteur, en unitaire côté JS, et de bout en bout sur le chemin
      HTTP depuis un plateau monté à la main.

      **Ce qui a changé pour les trois : un scénario peut enfin NOMMER la politique de son siège
      CPU** (`seats[i].behaviour`, optionnel, task-69 T3) — le format ne portait que le contrôleur,
      donc tout plateau pré-monté jouait le défaut du plugin et rien ne pouvait en demander un
      autre.

      **⚠️ LE MENU CONTEXTUEL N'AFFICHE PAS `gestures.repeat`, et c'est une remontée et non un
      oubli** (task-82, **zéro ligne de JS écrite** — le périmètre l'interdisait). `context-menu.js`
      lit `gesture.accelerate` par un **littéral**, en deux endroits : la composition de
      l'identifiant (`#avec-accelerate`) et le suffixe affiché. Le serveur sert désormais une
      seconde clef, `repeat`, qu'aucun des deux ne regarde — donc la seconde entrée composerait
      l'identifiant de la **forme nue** et porterait le **même libellé** qu'elle. Deux entrées
      identiques dont l'une envoie un geste que le joueur n'a pas demandé : c'est pire qu'une
      absence, et ce module refuse déjà la légalité dérivée pour cette raison exacte.

      Ce qu'une spécification doit trancher, et c'est le `#deux-formes-un-menu` de la task-42 rouvert
      avec un occupant réel : **le suffixe est une décision d'écran** (` avec [Accelerate]` est
      écrit à la main, entre crochets parce que la carte l'imprime ainsi), donc chaque coût
      additionnel en demande un — et le serveur ne sert **aucun libellé**, seulement l'identifiant du
      coût. Trois questions : d'où vient le mot affiché, ce que l'entrée dit du **montant** (que le
      payload ne sert pas non plus), et comment l'écran énumère une clef de coût sans en tenir une
      liste — le moteur en a **trois** depuis la task-143 (`accelerate`, `repeat`, `additional`) et
      l'ajout d'un quatrième ne doit pas demander une ligne de JS.

      **⚠️ ET LE TROISIÈME EST ARRIVÉ SANS QUE RIEN NE LE LISE** (task-143, **zéro ligne de JS
      écrite**) : `gestures` porte désormais la clef `additional` par présence, servie exactement
      comme les deux autres ({@see RiftboundTurnActions} — « *la clef est le coût LUI-MÊME et jamais
      un littéral* »), et `context-menu.js` lit toujours `gesture.accelerate` par littéral. Ce qu'il
      ajoute à la question ci-dessus est un **libellé que la carte n'imprime pas entre crochets** :
      `[Accelerate]` et `[Repeat]` sont des mots-clefs imprimés, un coût de la 356.2.b n'a aucun nom
      — l'écran devra dire « en défaussant une carte », « en payant 3 XP » ou « en tuant une unité
      amie » à partir d'un identifiant qui ne dit que « oui ».
