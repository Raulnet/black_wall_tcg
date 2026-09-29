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
  (`target.js` contre `move.js`, `discard.js` contre `drag.js`, le tiroir du Trash contre le glissé
  de défausse). Posée une fois, appliquée trois, c'est une règle et non un cas ;
- **l'écran n'affiche et ne compare que ce que le serveur NOMME.** Décrire une capacité, un
  Battlefield ou une carte demande le corpus, que le navigateur n'a pas ; comparer deux versions de
  plan est une **égalité de deux chaînes servies**, jamais une dérivation ;
- **un rang est SERVI et jamais compté par l'écran.** La position d'un item dans le DOM est une
  position d'affichage, `rank` est une position de règle, et les confondre enverrait un ordre que
  personne n'a donné dès le premier réordonnancement. Le cas n'est pas théorique — deux entrées
  peuvent porter la même carte, et même la même instance (808.2.a) ;
- **la promesse et le gestionnaire arrivent ensemble ou pas du tout** (`target.js claim()`). Un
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

<a id="predire-au-navigateur"></a>
**LA PORTE NAVIGATEUR D'UNE PRÉDICTION N'EXISTE PAS** (task-61 T3, **zéro ligne de JS écrite**). Le
moteur sert une attente `choice` dont les candidates sont les cartes du dessus du **Main Deck**
(436.1) et dont l'offre porte **une réponse de plus**, `predict:{rang}:keep` (436.1.a, « je garde le
reste »). Le module qui répond aujourd'hui aux `choice:` est `discard.js`, et il ne sait faire ni
l'un ni l'autre : il glisse une carte de la **main** vers le **Trash**, et n'a aucun geste pour une
réponse qui ne désigne personne. Trois questions à trancher, et elles rejoignent celles de
`#refonte-chaine-et-trash` :

- **où l'on montre des cartes qu'aucune zone du plateau ne dessine.** Le dessus d'un deck n'est pas
  une case : la pioche est un dos, et ces cartes-là sont face visible **pour le seul siège attendu**
  (108.2.a). C'est le troisième contexte de `.fx-target` après le plateau et la main ;
- **comment on renonce.** « Je garde le reste » est un geste **positif** que la règle écrit, pas un
  `Échap` : le confondre avec une annulation ferait croire qu'on peut revenir en arrière ;
- **ce que « X cartes, une à la fois » montre.** La 422.5 lue pour la 436 pose `remaining`
  questions successives, donc l'écran doit dire combien il en reste sans redessiner la liste entière
  à chaque réponse.

**Aucun siège CPU n'y mènera jamais**, et c'est ce qui rend la remontée nécessaire :
`keeps_top_card` répond `keep` à 100 % des prédictions (52 sur 52, mesuré) — un parcours de
navigateur ne verra donc jamais un recyclage sans un plateau monté à la main.

**ET LA MÊME PORTE MANQUE POUR UN LOT REGARDÉ** (task-136, **zéro ligne de JS écrite**). Le moteur
sert le **même** arrêt et la **même** forme (`src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md#choisir-dans-un-lot-regarde`), avec
deux différences que l'écran devra porter :

- **les candidates peuvent être PUBLIQUES.** Un lot **révélé** (424.1) est servi aux deux sièges,
  un lot **regardé** (108.2.a) au seul siège attendu — donc la même case montre tantôt des cartes à
  tout le monde, tantôt à un seul, et rien dans le `kind` ne le dit ;
- **« aucune » n'est PAS toujours une réponse.** `predict:{stepIndex}:keep` est offert sur un
  « *You may play one* » et **absent** sur un « *Put 1 into your hand* » : l'écran ne peut donc pas
  dessiner un bouton de renoncement en dur, il doit lire l'offre.

**Aucun siège CPU n'y mènera non plus** : `keeps_top_card` garde tout, donc un lot regardé se
recycle entier sans qu'une carte en sorte jamais — et **trois des cinq cartes ne sont dans aucune
liste du corpus** (`Rek'Sai, Swarm Queen`, `Void Burrower`, `Void Rush`).

<a id="nommer-une-case-en-resolution"></a>
**LA PORTE NAVIGATEUR D'UNE DESTINATION N'EXISTE PAS** (task-73 T1, **zéro ligne de JS écrite**).
Le moteur sert une attente `choice` dont les candidates ne sont **ni des cartes ni des rangs** mais
des **cases du Board** (449.1) — `detail = {stepIndex, source, locations[{id, index, name}]}`,
l'action `location:{stepIndex}:{id}` —, et aucun module de cet écran ne sait y répondre :
`discard.js` glisse une carte de la main vers le Trash, `target.js` désigne un objet, et une case
n'est ni l'un ni l'autre. Trois questions à trancher :

- **où l'on clique.** Une destination est une case que l'écran dessine déjà (`.rb-bd__bf`, la Base),
  donc c'est la première attente de ce dossier dont les candidates sont des **conteneurs** et non
  des cartes. `.fx-target` a été écrite pour une carte du plateau (`#cibler-au-clic`) et sert déjà
  une carte de main : ce serait un **quatrième** contexte, et le premier sans carte du tout ;
- **avec quoi ça se confond.** L'écran porte déjà un geste vers une case — le Standard Move
  (`move:{instance}:{location}`, glissé et menu contextuel) — et c'est le **même vocabulaire**
  d'identifiant pour une question qui n'est pas la même : là on choisit *quelle unité* bouge, ici
  le moteur l'a déjà choisie et demande *où*. La discipline « la question ouverte gagne le nœud »
  vaut donc une quatrième fois, sur une **case** au lieu d'une carte ;
- **ce que la case dit d'elle-même.** `name` est servi pour un Battlefield et vaut `null` sur la
  Base (141.1) : l'écran doit nommer l'une sans inventer d'étiquette pour l'autre — et
  `#deplacer-une-unite` note déjà qu'aucune affordance de destination n'existe dans le thème.

**Aucun siège CPU n'y mènera dans une partie de la paire de référence**, et c'est mesuré :
`Lux Proving Grounds / Garen Proving Grounds` rend 24-6 et 12 645 pas **identiques graine par
graine** avant et après la task-73 — aucune des deux listes ne porte de `move` à destination
choisie. `first_location` prendrait de toute façon la première case offerte, donc un parcours de
navigateur ne verra jamais une destination *choisie* sans un plateau monté à la main.

**⚠️ ET UN SIÈGE CPU Y MÈNE DEPUIS LA TASK-96, sur les DEUX paires de mesure** : la 439.2.b.1 fait
NOMMER la case d'un token créé (`src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md#la-destination-dun-token`), et c'est la même
attente sous la même forme — `location:{stepIndex}:{id}`, un troisième énumérateur derrière le même
arrêt. `create_object` est résolu **220 fois** sur `Lux Proving Grounds / Garen Proving Grounds` et
**426 fois** sur `Viktor Champion Deck / Best Of Ivern Rqutrecht`, donc la question n'est plus
théorique — elle est simplement répondue par `first_location`, qui prend la Base.

Ce que ça change pour la spécification : la porte navigateur n'a toujours **aucune ligne**, mais le
plateau pré-monté n'est plus nécessaire pour la voir arriver. Ce qui reste vrai est la troisième
question ci-dessus — une case n'a pas de nom sur la Base (141.1) — et une quatrième s'y ajoute : le
geste ne désigne **aucune carte**, puisque l'objet n'existe pas encore au moment où l'on demande.

<a id="designer-un-joueur"></a>
**LA PORTE NAVIGATEUR D'UNE DÉSIGNATION DE JOUEUR N'EXISTE PAS** (task-97, **zéro ligne de JS
écrite**). Le moteur sert une attente `target` dont le `detail` porte `players[{index}]` au lieu de
`candidates[]` (355.9.a, `.agent/routing.md`), et l'identifiant à composer est
`target:{stepIndex}:player:{siège}`. `target.js` désigne une **carte** ; ici il n'y en a aucune —
c'est le premier `target` de ce dossier dont la réponse ne montre rien à cliquer sur une face.

Ce qu'une spécification doit trancher :

- **où l'on clique.** Un siège n'est ni une carte ni une case : ce que l'écran dessine d'un joueur
  est sa rangée, sa piste de score et son nom, et aucun de ces trois n'a d'affordance de
  désignation. `.fx-target` a été écrite pour une carte du plateau, sert déjà une carte de main et
  une case (`#nommer-une-case-en-resolution`) — ce serait un **cinquième** contexte, et le premier
  sur du chrome plutôt que sur du plateau ;
- **ce que la candidate dit d'elle-même.** `{index}` et rien d'autre : le serveur ne sert **aucun
  nom** (un joueur n'a pas de description que le corpus puisse rendre), donc l'étiquette est une
  décision d'écran — et « Joueur 2 » inventé côté serveur est exactement ce que la Base d'un
  `location:` refuse déjà (141.1) ;
- **se désigner SOI-MÊME est une réponse légale** sur « *choose a player* » (355.9.a, deux cartes du
  corpus), et l'écran doit le rendre possible sans le suggérer. « *Choose an opponent* » n'atteint
  jamais l'écran en Duel : une réponse unique se pose sans qu'on demande (355.10.d.2).

**Aucun siège CPU n'y mènera visiblement** : la politique du genre prend la première offerte, et
l'offre met l'adversaire en tête. Mesuré sur `Baron Do Mf Things` / `Zed Champion Deck`, 30
parties : `Blade Twirler` désigne **204 fois** et choisit l'adversaire **204 fois**.

<a id="un-cout-de-base-optionnel-au-navigateur"></a>
**LA PORTE NAVIGATEUR D'UN COÛT DE BASE OPTIONNEL N'EXISTE PAS, ET UN PLATEAU PRÉ-MONTÉ Y MÈNE
DÉSORMAIS UN SIÈGE HUMAIN** (task-133, **zéro ligne de JS écrite** — décision Raulnet du 2026-09-15 :
les remontées au design se consignent et se traitent après le moteur). `.agent/routing.md` date
l'écart depuis la task-40 : quatre entrées d'offre ne portent pas d'`instanceId` — `basecost:pay:`,
`basecost:decline:` (383.3.a) et `rescost:accept:`, `rescost:decline:` (383.3.a.3) — et « *le
navigateur les compose toutes les quatre depuis `chain.items[]` — cette ligne de front n'est pas
écrite* ». Ce qui a changé est l'**atteignabilité** : sur `equipement-offert`, équiper `B.F. Sword`
rend `Laurent Duelist` Mighty (708), la Legend `Grand Duelist` part sur `became_mighty` avec un coût
de base **optionnel**, et le siège humain se retrouve devant `awaiting {kind: pay, rule: 444,
detail {energy: 0, paidWith: ["exhaust"]}}` avec un item `ability` Pending `suspended {remaining: 1}`
sur la Chain — une question à laquelle l'écran n'offre **aucun geste**. Le parcours la contourne en
attendant l'attache et non la Chain vide ; un joueur, lui, resterait devant.

Ce qu'une spécification doit trancher :

- **où se pose la question.** La surimpression de la Chain (§12.13) montre déjà l'item Pending et
  son état suspendu ; ce qui manque est **deux boutons** sur cet item — payer, décliner — et non un
  panneau de plus, parce que la question porte sur la CAPACITÉ (377.3.a.1) et pas sur une carte
  qu'on pourrait glisser ;
- **ce que « payer » montre.** Le `detail` de la 444 sert le reste-à-payer **et** `paidWith` en
  identifiants (`exhaust`, `kill`, `xp:{n}`, `recycle:{n}`, `discard:{n}`, 357.2) : un coût de base
  n'est pas toujours des runes, et « épuiser la source » est un mot que l'écran doit choisir ;
- **décliner n'est PAS reprendre.** La 383.3.a.2 déclare la capacité « *to have not triggered* » ;
  ce n'est ni un `unplay:` (444.2.a) ni un `Échap` — le confondre avec une annulation ferait croire
  qu'on revient en arrière ;
- **et la même réponse pour le coût EN RÉSOLUTION** (`rescost:`, 383.3.a.3) : même item, autre
  moment, et `accept` n'est pas `pay` (⚖️ n°1 de la task-83).

**Aucun siège CPU n'y mènera visiblement** : `declines_optional_costs` décline toujours (ADR 0065),
donc une partie CPU contre CPU ne montre jamais la question. Un parcours avec un siège humain la
rencontre dès le premier `[Equip]` sur une unité que l'attache rend Mighty.

<a id="sarreter-de-designer"></a>
**LA PORTE NAVIGATEUR DE « JE N'EN DÉSIGNE PAS DAVANTAGE » N'EXISTE PAS** (task-132, **zéro ligne
de JS écrite**). Le moteur sert une attente `target` dont le `detail` porte **`remaining`** (355.13)
et dont l'offre porte une réponse de plus, `target:{stepIndex}:done` — elle ne désigne aucune
carte, elle n'est **pas** une candidate, et elle referme le rang avec ce qui a déjà été retenu.
`target.js` sait marquer des candidates et envoyer `target:{stepIndex}:{instance}` ; il n'a **aucun
geste** pour une réponse qui ne désigne personne, exactement comme `discard.js` n'en a aucun pour
`predict:{rang}:keep` (`#predire-au-navigateur`).

Ce qu'une spécification doit trancher — et les deux premières questions sont **les mêmes** que
celles de la prédiction, ce qui est l'argument pour les traiter ensemble :

- **comment on s'arrête.** « Je n'en veux pas d'autre » est un geste **positif** que la règle
  écrit, pas un `Échap` : le confondre avec une annulation ferait croire qu'on peut revenir en
  arrière, alors que la 355.15 fige ce qui est déjà désigné ;
- **ce que « jusqu'à N, une à la fois » montre.** `remaining` décroît d'une question à l'autre
  (la forme de la 422.5), donc l'écran doit dire combien il en reste **sans** redessiner la liste
  entière à chaque réponse — et une candidate déjà retenue a QUITTÉ l'offre, donc elle cesse d'être
  marquée alors qu'elle est toujours sur le plateau ;
- **ce que le GROUPE dit** (355.11). Sous « *at the same location* », la première désignation
  **retire** de l'offre toutes les candidates des autres Locations : l'écran voit des marques
  disparaître sans qu'aucune carte n'ait bougé, ce qu'aucune autre attente ne lui fait faire.

**Un siège CPU y mène sur les deux paires de mesure**, et c'est ce qui distingue cette remontée de
`#predire-au-navigateur` : `Singularity` est dans six listes du corpus, dont `Lux Proving Grounds`
— la paire de référence. `first_legal_target` désigne les premières candidates jusqu'à N et ne
répond **jamais** `done` tant qu'une candidate reste, donc ce que le parcours ne verra jamais est
le renoncement lui-même.

<a id="repartir-un-split-au-navigateur"></a>
**LA PORTE NAVIGATEUR D'UNE RÉPARTITION N'EXISTE PAS** (task-145, **zéro ligne de JS écrite**). Le
moteur sert une attente `choice` d'une SIXIÈME forme — `{stepIndex, source, remaining,
candidates[{instanceId, cardId, name, min, max}]}`, `remaining` étant le MONTANT de dégâts restant à
répartir (355.14.e) — et l'identifiant à composer est `split:{stepIndex}:{instance}:{montant}`.
Aucun module ne sait y répondre : `target.js` désigne une carte sans nombre, et aucune réponse de ce
dossier ne porte un MONTANT choisi.

Ce qu'une spécification doit trancher :

- **où se dit le montant.** C'est la première question de l'écran dont la réponse est une carte ET
  un nombre ; un clic sur la cible ne suffit plus, et `min`/`max` sont servis par candidate pour
  que l'écran n'ait rien à calculer (355.14.g — chaque cible au moins 1) ;
- **une cible à la fois, et la dernière prend le reste** sans qu'on le lui demande : l'écran voit
  donc une candidate disparaître à chaque réponse, puis la question se refermer sur la dernière ;
- **l'entrée d'offre ne porte PAS `instanceId`** (`splitInstanceId`, `RiftboundSplitChoice`
  `#pas-dinstanceid`) : aucun menu contextuel ne s'y pose, faute de geste de carte pour un montant.

**Un siège CPU y mène sans plateau pré-monté** dès qu'une liste porte `Volibear, Furious` et qu'il
attaque face à deux unités ennemies ou plus : l'aveu (`first_legal_target`) donne un dégât à chaque
cible et le reste à la première.

<a id="unless-a-lautre-siege"></a>
**« *… UNLESS ITS CONTROLLER …* » POSE LA QUESTION À L'AUTRE SIÈGE, ET L'ÉCRAN NE LE DIT PAS**
(task-145, **zéro ligne de JS écrite**). `Shakedown` et `Hard Bargain` ouvrent l'arrêt de la
383.3.a.3 (`rescost:accept:` / `rescost:decline:`) au CONTRÔLEUR de la cible — l'adversaire du
lanceur, le plus souvent —, et le sens des deux réponses est INVERSÉ : accepter paie le prix
(« *has you draw 2* », « *pays [2]* ») et SAUTE l'instruction, décliner la laisse s'exécuter. Ce
qu'une spécification doit trancher, en plus de `#un-cout-de-base-optionnel-au-navigateur` dont la
porte manque déjà :

- **le libellé des deux gestes s'inverse** — « payer » n'y débloque rien, il évite ; l'écran imprime
  le verbe servi (`accept`, `decline`) et doit dire ce qu'il empêche, pas ce qu'il débloque ;
- **la question s'adresse au siège qui n'a PAS joué la carte**, pendant la résolution d'un sort
  adverse : c'est la première fois qu'un joueur humain est interrogé au milieu d'une résolution
  qu'il ne contrôle pas, hors d'une défausse (422.1.a).

**Un siège CPU subit toujours** (`declines_optional_costs`), donc une partie CPU contre CPU ne montre
jamais le cas « payé ».

<a id="un-mode-a-lautre-siege"></a>
**UN MODE POSÉ À L'ADVERSAIRE N'A PAS DE PORTE NAVIGATEUR QUI LE DISE** (task-148, **zéro ligne de
JS écrite**). « *Each other player chooses Cards or Runes* » (`Party Favors`) ouvre l'attente
`choice` des modes (355.3, `mode:{stepIndex}:{rank}`) au siège qui n'a PAS joué la carte, pendant que
le sort est Pending. Le `detail` est la forme connue des modes ; ce qui manque est ce que l'écran dit :

- **la question s'adresse au siège d'en face, sur une carte qu'il n'a pas jouée** — la même rupture
  que `#unless-a-lautre-siege`, à l'étape 2 plutôt qu'en résolution ;
- **les deux branches changent AUSSI le camp de celui qui choisit** (« *you and that player each
  draw 1* ») : le libellé d'un mode (`draw`, `channel`) ne dit pas que tout le monde en profite.

**Un siège CPU répond `first_mode`** (Cards), donc une partie CPU contre CPU ne montre jamais Runes.

**ET DEUX IDENTIFIANTS NEUFS N'ONT AUCUNE PHRASE À L'ÉCRAN** (task-148) : le verdict grisé
`not_at_a_battlefield` (377.2.b, « *Use this ability only while I'm at a battlefield* ») et le refus
`source_not_at_a_battlefield` ne sont pas dans la table de `public/js/session/api.js`, qui imprime
alors son repli — la stance de `no_other_card_finalized` (task-144), dont la ligne manque aussi.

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
**ET LE KILL QUI DÉSIGNE N'A PAS DE PORTE NON PLUS** (task-149, **zéro ligne de JS**) : le coût de
`Malzahar, Fanatic` pose l'attente `choice` de la 1.44 avec des candidates du **Board** — publiques
(107.1.d), servies aux deux sièges. Le module qui répond aux `choice:` d'un coût glisse une carte
de la main ou du Trash ; une unité du plateau n'y a aucun geste, et c'est le **troisième** contexte
de `.fx-target` pour la même question (`#refonte-chaine-et-trash`).

<a id="un-tour-supplementaire"></a>
**UN TOUR SUPPLÉMENTAIRE NE SE VOIT NULLE PART** (task-150, schéma 1.61, **zéro ligne de JS**). `Time
Warp` insère un tour dans la file (735-738, `Boardgame` `#la-file-des-tours`), et l'écran de tour
dessine le Turn Player et la phase — rien ne dit que ce tour-ci est un tour **inséré** ni qui joue
après lui. `state.turnQueue` est servi brut (ADR 0012) et la projection n'en porte rien. Ce qu'une
spécification doit trancher : où se lit « *tour supplémentaire* » (le marqueur « \* » de la 738), et
si l'écran montre la file entière ou seulement le prochain siège.

<a id="chaque-joueur-regarde-au-navigateur"></a>
**ET LE LOT DE L'ADVERSAIRE ARRIVE SANS PORTE PROPRE** (task-150, `Promising Future`) : la question
de la 436.1 est posée à CHAQUE siège, l'un après l'autre, au même rang — donc un joueur humain reçoit
une attente `choice` au milieu de la résolution d'un sort ADVERSE, sur le dessus de SON deck (108.2.a,
masquée pour l'autre siège). C'est la forme de `#predire-au-navigateur` sans le « *keep* » (« *chooses
one* » n'est pas un « you may »), et la même porte manque.

<a id="une-valeur-de-prevent"></a>
**UNE VALEUR DE PREVENT NE SE VOIT NULLE PART** (task-151, schéma 1.62, **zéro ligne de JS**).
`Ki Barrier` pose un `ActiveEffect` `prevent` qui décroît à chaque dégât absorbé (437.3), et
`Unyielding Spirit` une fenêtre retardée pour le tour : l'écran ne dessine ni la valeur restante sur
l'unité ni la fenêtre. `state.activeEffects` est servi brut (ADR 0012) et la projection n'en porte rien.
Ce qu'une spécification doit trancher : où se lit « *prévient encore N* » sur une carte, et si la
fenêtre « *tous les dégâts de sorts et capacités* » se montre au niveau de la partie.

<a id="un-membre-demande"></a>
**UNE QUESTION « *FOR EACH … YOU MAY* » NOMME SON MEMBRE, ET L'ÉCRAN NE LE MONTRE PAS** (task-151,
`Overt Operation`). L'attente `rescost` porte désormais `detail.memberInstanceId` — l'unité dont on
demande de dépenser le buff —, et les identifiants de réponse portent son instance : un écran qui
compose `rescost:accept:{source}` ne répondra pas. Ce qu'une spécification doit trancher : comment la
carte demandée se distingue sur le plateau pendant les N questions successives.

<a id="chaque-siege-designe-au-navigateur"></a>
**« *EACH PLAYER KILLS ONE OF THEIR UNITS* » POSE UNE ATTENTE `choice` SUR LE BOARD, ET À L'ADVERSAIRE**
(task-154, schéma 1.63, **zéro ligne de JS**). `Cull the Weak` et `Acceptable Losses` posent l'arrêt
`each_seat_choice` à chaque siège tour à tour : un joueur humain reçoit une attente `choice` au milieu
de la résolution d'un sort ADVERSE, avec des candidates du **Board** (ses propres unités ou gear,
publiques). C'est le contexte de `#un-kill-de-cout-au-navigateur` — une unité du plateau n'a aucun
geste de `choice:` — posé à l'autre siège. Ce qu'une spécification doit trancher : comment l'écran dit
« *désigne une de tes unités à tuer* » quand le sort n'est pas le tien.

<a id="decliner-au-navigateur"></a>
**« *EACH PLAYER MAY RETURN A UNIT* » AJOUTE UNE ENTRÉE SANS INSTANCE À CETTE ATTENTE** (task-155,
**zéro ligne de JS**). `Whirlwind` sert, à côté des `choice:` du Board, l'entrée `predict:{rang}:keep`
(règle `411.1`) : décliner. L'écran la dessine aujourd'hui pour la seule prédiction et le lot ; ce
qu'une spécification doit trancher est son libellé quand la question porte sur le Board d'un sort
éventuellement adverse.

<a id="arreter-de-tuer-au-navigateur"></a>
**« *KILL ANY NUMBER OF FRIENDLY UNITS* » AJOUTE L'ENTRÉE `keep` À L'ATTENTE D'UN COÛT** (task-156,
**zéro ligne de JS**). `Commander Ledros` sert, à côté des `choice:{rang}:{instance}` des unités amies,
l'entrée `choice:{rang}:keep` (règle `355.13`) : s'arrêter de tuer. L'écran la dessine pour la seule
prédiction ; ce qu'une spécification doit trancher est son libellé sous un coût, et s'il faut montrer la
remise déjà acquise (`detail.killed` du journal).

<a id="designer-dans-son-trash-au-navigateur"></a>
**« *RECYCLE 3 FROM YOUR TRASH* » OUVRE UNE ATTENTE `choice` SUR LE TRASH** (task-156, **zéro ligne de
JS**). L'arrêt `trash_choice` (`Dr. Mundo, Expert`) sert des `choice:{rang}:{instance}` dont les cartes
sont dans le Trash du siège, zone publique (108.2.d) : l'écran les dessine aujourd'hui comme une main.
Ce qu'une spécification doit trancher est où les montrer — le Trash ouvert, ou une liste — et comment
dire qu'il en reste N à désigner.

<a id="designer-un-battlefield-au-navigateur"></a>
**« *CHOOSE A BATTLEFIELD* » SERT UN BATTLEFIELD COMME CANDIDATE** (task-157, **zéro ligne de JS**). Une
attente `target` peut désormais offrir le carton d'un Battlefield (`target:{rang}:{instance}`, `location:
battlefield:N` — `Siphon Power`, `Stormbringer`, `Stare Down`) : l'écran les dessine comme des unités,
qu'il n'y a pas. Ce qu'une spécification doit trancher est comment désigner le Battlefield lui-même sur
le plateau.

<a id="deux-cartes-cachees-au-navigateur"></a>
**UNE FACEDOWN ZONE PEUT PORTER DEUX CARTES** (task-159, **zéro ligne de JS**). `Bandle Tree` porte
l'occupation maximale à deux (107.3.b.1) : l'offre `hide:` reste ouverte sur ce Battlefield avec une carte
déjà cachée, et le `facedown.count` d'un Battlefield servi par la projection peut valoir deux. Ce qu'une spécification doit trancher est
comment l'écran montre deux cartes face cachées au même lieu, et le plafond que le lieu porte.

<a id="un-remplacement-optionnel-au-navigateur"></a>
**UN REPLACEMENT OPTIONNEL ATTEND UNE RÉPONSE OUI / NON** (task-160, **zéro ligne de JS**). Quand une unité
sous `The Boss` ou `Unlicensed Armory` allait mourir, l'attente `choice` (règle 371.2.a) sert au siège qui
décide `replace:accept:{instance}` (offert seulement si le pool couvre le coût et que la source est prête),
`replace:decline:{instance}` et les taps `add:` de ses runes ; `awaiting.detail.replacement` porte l'objet, la
source et le coût. Ce qu'une spécification doit trancher est comment l'écran montre l'unité en suspens et la
question posée à un siège qui n'a rien joué.

<a id="un-montant-au-navigateur"></a>
**« *PAY ANY AMOUNT OF [A]* » OFFRE UNE RÉPONSE PAR MONTANT** (task-158, **zéro ligne de JS**). L'attente
`resolution_cost` d'une porte au montant choisi (`Bullet Time`, `Hextech Anomaly`) sert
`rescost:amount:{X}:{source}` pour X = 1 … ce que le pool couvre, plus `rescost:decline:{source}`, et
aucun `accept` : l'écran ne dessine que l'acceptation et le refus. Ce qu'une spécification doit trancher
est comment choisir un nombre sur le plateau.

<a id="decliner-une-defausse-de-base-au-navigateur"></a>
**« *YOU MAY DISCARD 1 TO …* » POSE DEUX QUESTIONS À LA SUITE** (task-158, **zéro ligne de JS**).
`Super Mega Death Rocket!` ouvre d'abord l'attente du coût optionnel (payer / décliner, sans prix), puis
celle de la défausse de base : l'écran dessine la seconde comme une défausse ordinaire, et rien ne dit au
joueur qu'elle suit un oui. Ce qu'une spécification doit trancher est si les deux se montrent ensemble.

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
la 424.3.a fait présenter la **main d'un autre joueur**, puis y désigner une carte. Ce qui atteint
l'écran est l'attente `target` et ses candidates — publiques, sans masquage, parce que la 424.1 les
a présentées « *to all players* » (`.agent/routing.md`) ; ce qui ne l'atteint pas est **le reste de
la main**, que la révélation a rendu connu tout autant. L'écran montrerait donc trois cartes à
désigner là où le joueur en a vu sept, sans rien qui dise que les quatre autres ont été vues.

Ce qu'une spécification doit trancher **en plus** des deux questions ci-dessus : une main d'en face
n'a **aucune case** sur ce plateau — l'overlay de main est celui du spectateur (`#touches`, `F9`) —,
donc montrer celle de l'adversaire demande un contenant qui n'existe pas, et le distinguer de sa
propre main est la moitié du travail. **Aucun siège CPU n'y mènera non plus** : `first_legal_target`
prend la première candidate, et `Mindsplitter` n'est dans aucune liste du corpus.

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
**UN SORT JOUÉ EN RÉSOLUTION N'A JAMAIS ÉTÉ VU À L'ÉCRAN** (task-161, consigné) : `Kai'Sa, Evolutionary` pose
un sort Pending au-dessus d'une résolution PARQUÉE (`moteur/19-play-en-resolution.md#un-sort-joue-en-resolution`)
— la Chain porte alors deux items, dont l'un « résout » sans rien attendre, et l'item Pending pose ses
questions de cible et de paiement comme une carte de la main. Le chemin est tenu par le moteur et par
`POST /action` (`GameSessionSpellPlayedInResolutionTest`), jamais par le navigateur : aucune liste ne porte
la carte, donc aucun plateau pré-monté. Ce qui reste à regarder est ce que la surimpression de la Chain dit
de l'item parqué, et si « *any number* » (`awaiting.detail`, `anyNumber`, sans `remaining`) se lit
comme une question qu'on peut fermer à tout moment (`Fox-Fire`, `GameSessionFoxFireTest`).

<a id="les-nouveaux-choix-au-navigateur"></a>
**LES NOUVEAUX CHOIX ET LA BRANCHE RÉFLEXE N'ONT JAMAIS ÉTÉ VUS À L'ÉCRAN** (task-162, consigné, zéro ligne
de JS). `Mystic Reversal` sert l'arrêt `new_choices` sous l'attente `target` d'un item FINALISÉ
(`moteur/09-banish-burn-zones-controle.md#le-controle-dun-sort`) ; son offre porte, en queue de chaque rang,
`target:{rang}:keep` (753) — une action sans instance, comme le `done` de la 355.13, que l'écran doit rendre
en bouton « *garder* ». `Twisted Fate, Gambler` pose un item Pending AU-DESSUS de celui qui résout
(`moteur/03-fenetres-continuations-et-regards.md#la-branche-reflexe`) ; `Divine Judgment` pose jusqu'à huit
questions `choice` par siège, dont deux sur la MAIN, masquées au spectateur. Les chemins sont tenus par le
moteur et par `POST /action` (`GameSessionMysticReversalTest`), jamais par le navigateur : aucune liste ne
porte les cartes.

<a id="le-power-bi-domaine-au-navigateur"></a>
**LE POWER D'UNE CARTE BI-DOMAINE N'A JAMAIS ÉTÉ VU À L'ÉCRAN** (task-163, consigné, zéro ligne de JS). Le
reste-à-payer de l'attente `pay` porte une clef `powerOneOf: {domains, amount}` quand la carte demande un `[C]`
payable dans l'un OU l'autre de ses domaines (135.2.e.6.c, `routing.md`) ; `power` reste vide dans ce cas.
L'écran ne lit que `energy` et `power` : il affichera un reste dû sans Power alors qu'un Power est dû. Le geste,
lui, ne change pas — le joueur tape la rune qu'il veut, et le chemin est tenu par `POST /action`
(`GameSessionBiDomainPowerTest`), jamais par le navigateur.

<a id="une-fois-par-tour-au-navigateur"></a>
**CE QUE LA TASK-165 SERT SANS L'AVOIR JAMAIS MONTRÉ** (task-165, consigné, zéro ligne de JS). Trois formes : le refus
`ability_already_used_this_turn` (`RefusalCode`) et le motif grisé `already_used_this_turn` (`UnplayableReason`,
couche `restricted`, 377.2.b — `Azir, Ascendant`) n'ont pas de phrase dans `public/js/session/api.js`, qui les
affiche en forme brute ; une CAPACITÉ visée par un contre (`Not So Fast`) se désigne par sa SOURCE, donc la
candidate servie est une carte du Board alors que ce qui sera contré est un item de la Chain — l'écran la marquera
sur le plateau et non sur la pile ; un Equipment offert en `[Reaction]` par `Jax, Unmatched` se joue comme toute
Reaction, et son attache de la 819.1.d pose la question de cible ordinaire. Les chemins sont tenus par le moteur
(`SpiritforgedRanksThirtySixToFiftyNineTest`), jamais par le navigateur.

<a id="deux-fenetres-du-tour-au-navigateur"></a>
**CE QUE LA TASK-166 SERT SANS L'AVOIR JAMAIS MONTRÉ** (task-166, consigné, zéro ligne de JS). Trois formes : la carte
du Trash que `Rumble, Hotheaded` désigne à l'étape 2 (`#la-seconde-designation`) est une candidate en zone publique,
servie comme les autres cibles en zone, mais aucune bulle ne dit « *le Mech que vous jouerez si vous recyclez* » ; les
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
(`trash.js`, tranche 8) **liste et n'envoie rien** — il ouvre sur `seats[i].trash` et referme. Trois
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
(`.fx-target` a été écrite pour une carte du plateau, la 7b l'emploie déjà hors cadre sur une main —
troisième contexte) ; **choisir PLUSIEURS** avec un compte servi (`remaining`) et confirmer ; et
**distinguer** « je regarde le Trash » (le tiroir d'aujourd'hui, les deux sièges) de « je choisis
dans le Trash » (une question posée au seul siège attendu) — la discipline « la question ouverte
gagne le nœud » vaut ici une troisième fois, la case Trash portant déjà deux gestes (`#deux-gestes-
une-case`).

**Ce que la remontée ne demande PAS au moteur** : rien de neuf côté données pour les deux premières
lignes (une attente `choice` avec des candidates servies, la forme de la 7b), et la troisième a son
producteur depuis la task-65 — le `gestures` d'une carte du Trash est servi, et **aucune ligne de
projection n'a été écrite pour ça** (`pose()` le pose sur tout nœud à `instanceId`). Une question de
plus lui est **propre** : une carte du Trash n'a **aucun** `unplayable`, donc l'écran ne peut pas
dire pourquoi un `[Flow]` impayable n'est pas offert — il est absent, pas grisé. **Zéro ligne de JS
ni de CSS tant que la spécification n'existe pas.**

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
