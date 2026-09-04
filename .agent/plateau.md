# Le plateau — front de la vue de partie

Ce fichier est la section « Mis de côté — nommé, pas oublié » de `.agent/roadmap.md`,
déménagée le 2026-08-20 (décision Raulnet) — un déménagement mot pour mot, sans réécriture.
Sa doctrine reste énoncée là-bas : écarter est permis, écarter en silence ne l'est pas, et
chaque ligne porte **ce qui la débloquerait**.

### ⚠️ 2026-08-16 — le JS de la vue de partie a été SUPPRIMÉ en entier

Décision de Raulnet, le soir : **on supprime tout le JS du boardgame et on reprend étape par
étape**. Le motif est que ces modules portaient trop de logique métier — surlignage des cartes
jouables calculé à l'écran, modale de paiement qui pré-choisissait les runes, consommation directe
de `legalActions`. Ils se réécrivent **interaction par interaction**, sur un principe unique : **le
JS rend et envoie un geste, il ne décide rien** — pas de légalité calculée dans le navigateur, pas
de choix pré-fait.

**Le HTML et le CSS sont conservés**, intégralement : le gabarit, ses crochets `data-*`, ses hôtes
vides, la modale de retour arrière, le thème et les `rb-bd-*.css`. C'est le shell contre lequel les
modules reviendront.

**Les paragraphes ci-dessous décrivent des modules qui n'existent plus** (`session-play.js`,
`session-highlight.js`, `session-drag.js` et les huit autres). Ils sont gardés **comme historique de
ce qui avait été appris**, pas comme description de l'écran courant — et les **remontées au design**
qu'ils portent restent valables : ce que le thème n'a pas, il ne l'a toujours pas.

**La tranche 1 est livrée le même jour** (`docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`) :
le squelette — charger l'état, rendre le plateau, avancer d'un tour à la fois derrière un bouton —
sept modules sous `public/js/session/` et **aucun geste de jeu**. Les sept tranches suivantes y sont
ordonnées, avec le ⚖️ de la cinquième (le PLAY, qui retire `legalActions` et `pay:N`) à poser avant
de l'écrire.

**La tranche 2 suit dans la foulée** — le Mulligan (117), donc le premier geste que ce front envoie
et le premier `422` qu'un joueur y lit : la modale n'applique **aucun** plafond (117.1 est une règle,
elle est au moteur), elle **compose** l'identifiant canonique `declared:…` au lieu de le chercher
dans `legalActions`, et le refus s'affiche dans la modale avec son code fermé et sa règle.

**La tranche 3 ajoute le premier geste du TOUR** — finir le sien (305), et c'est **un seul** bouton
parce que « passer » et « finir le tour » sont le même mot : la Main Phase est la seule position qui
attende un joueur (410.1), donc la passer termine ce qui restait à décider. Il est toujours présent,
actif quand `awaiting` nomme ce siège, et **éteint avec la ligne d'attente pour `title`** — ce qui
n'est pas une légalité calculée à l'écran mais `awaiting` rendu une seconde fois, sous forme
d'affordance. Il n'envoie **que** la 305 : `chain:pass_priority` (339) et `showdown:pass_focus`
(347.2) sont deux autres passes et deux autres tranches, et un test unitaire tient les deux cas.

> **Amendement du 2026-08-20 (sous-tranche 5.4)** : ce bouton porte désormais **deux** verbes — sous
> une attente `reaction` il dit « Passer » et envoie `chain:pass_priority` (338.1.b, 339), et le
> bandeau `.rb-bd-turn__alert` de la task-12 (« Vous pouvez réagir », 309.1.a) a enfin son
> producteur. Ce n'est pas un second bouton : UX §41 veut l'action qui permet de continuer toujours
> au même endroit, donc c'est le **verbe** qui suit `awaiting` et non le nombre de contrôles. Le
> reste du paragraphe tient mot pour mot, `showdown:pass_focus` compris — les trois passes restent
> trois identifiants, et le test unitaire en tient maintenant trois.

**La tranche 6 (2026-08-21) donne au plateau son second glissé** — le Standard Move (144) — et au
bouton unique son **troisième** verbe, « Passer le Focus » (347.2). ⚖️ Raulnet : **zéro `src/`**, le
moteur étant complet des deux côtés depuis la task-06, et **aucune lecture `state.*` nouvelle**.
Trois choses valent d'être retenues d'ici : `move:` n'a **pas** de forme sans destination, donc
l'aire ne s'allume pas pendant un Move et un lâcher dedans ne compose rien (la seule différence de
grammaire avec la 5.2) ; le refus `listener_event_unemitted` du Move retenu
(`.agent/moteur.md#grain-action` cas 2) a enfin sa **voix**, un toast, ce que la 5.5 avait laissé
sans porte ; et le chemin sans souris est un **armement** — Entrée sur l'unité, les Locations
deviennent des commandes, Entrée sur l'une d'elles, Échap pour renoncer. C'est la première tranche à
consommer les plateaux pré-montés de la task-22 (deux checkpoints, `move-offert` et
`showdown-focus`, 100 pas joués une fois en 0,965 s).

**La tranche 7a (2026-08-22) rouvre la porte que la 5.5 avait fermée en la nommant** — choisir une
cible (355.8). C'est la première tranche depuis la 5.1 à toucher `src/`, et pour une seule raison :
un rang d'instruction n'est **pas composable** sans connaître l'instruction pendante, donc c'est le
seul geste de ce chantier dont le front ne pouvait pas fabriquer l'identifiant tout seul. L'attente
sert désormais sa question (`awaiting.detail` = `{stepIndex, source, candidates}`, ⚖️ n°1 forme
pleine, aucune clef `id` : le front compose), l'écran marque les candidates avec `.fx-target` — **du
thème**, section 30.4, la deuxième des trois affordances de UX §94 — et la ligne d'attente dit qui
demande. Deux choses valent d'être retenues : la question **ouverte gagne le nœud** quand deux
modules promettent une activation sur la même carte (`target.js` retire `data-move-gesture`, que
`move.js` repose à l'état suivant), et l'unique ligne de CSS écrite est un **symptôme** — en Closed
State le thème atténue tout le plateau depuis que `[data-playable]` n'a plus de producteur, y compris
la carte qu'on demande de désigner.

**La tranche 7b (2026-08-24) donne au plateau son TROISIÈME glissé** — la défausse (422.1.a), de la
main vers la case Trash —, et c'est le premier geste de ce dossier qui réponde à une question posée
**au milieu d'une résolution** (419.3). Trois choses valent d'être retenues :

- **la question est servie ET MASQUÉE.** `awaiting.detail` porte `{stepIndex, remaining, source,
  candidates}` pour le siège attendu, et la clef est **absente** pour l'autre (⚖️ n°1, Raulnet
  2026-08-22) : les candidates sont une main (108.7), et la 422.1.a dit « *may use Private
  Information* ». Le module n'a donc rien à masquer lui-même — il ne reçoit rien à masquer, ce qui
  est la seule façon sûre ;
- **une carte de main promet deux gestes, et un seul part.** Toute carte de la main du spectateur
  est saisissable (`drag.js`), et une candidate en est une : `discard.js` retire
  `data-play-gesture` à ce qu'il claime, `drag.js` le repose à l'état suivant. C'est la règle que la
  7a avait posée pour le Move — **la question ouverte gagne le nœud** — appliquée une seconde fois,
  et donc devenue une discipline plutôt qu'un cas ;
- **zéro ligne de CSS**, comme la tranche 6 : la case Trash prend `.fx-drop` (« emplacement valide »,
  RFT-UX-004) et les candidates `.fx-target` (« les candidats éligibles », section 30.4), les deux du
  thème. **Une remontée reste** : `.fx-target` a été écrite pour une carte du **plateau** et sert ici
  une carte de **main**, qui est un overlay hors du cadre — la marque tient parce qu'elle ne dépend
  que de la classe, mais le design n'a jamais été consulté sur ce cas-là.

**La tranche 2 de la task-23 (2026-08-25) ne rend RIEN de neuf à l'écran, et c'est nommé** : elle
fait exécuter au moteur un `modifier` arithmétique à durée (« *Give a unit +2 [M] this turn* »,
477.3), donc la **Might servie change** — `projection.battlefields[].units[].might` descend et
remonte —, et c'est tout ce qu'un navigateur en voit. La clef est celle que la tranche 0 a payée et
que `session-battlefields.spec.js` constate déjà ; le nœud la porte en `data-might`, et **aucun
pixel ne la dessine**. La remontée reste celle de `#unite-blessee` : le thème n'a pas de composant
pour un chiffre posé sur une carte, et l'inventer dans `app.css` est ce que `.agent/frontend.md`
interdit. Ce que la tranche ajoute à cette remontée est un second producteur — une Might qui bouge
sans qu'aucun dégât n'ait été marqué —, donc le composant demandé doit distinguer **blessée** de
**renforcée**, ce que la seule donnée `damage` ne disait pas.

**La tranche 4 (2026-08-25) ne rend RIEN de neuf non plus, et elle ajoute une DIFFICULTÉ à la même
remontée.** Un mot-clef accordé (« *Give a unit [Assault 3] this turn* », 477.2) ne change la
`might` servie **que pendant un Combat**, parce qu'il ne vaut rien sans sa désignation (807.1.d.1) :
à l'écran, la même unité affiche 3 tout le tour puis 6 le temps d'un Showdown, sans qu'aucun geste
ne se soit produit entre les deux. Le composant demandé doit donc distinguer un **quatrième** état —
une Might qui monte parce qu'une désignation la rend active, et qui retombe avec elle. C'est la
seule chose que cette tranche ajoute côté écran, et elle n'a toujours ni pixel ni classe.

**Ce que la tranche ouvre et qui, lui, se VERRA** : `Cleave` (ogn-004-298) est la première carte
exécutable du corpus à porter `[Action]` seul, donc la première qu'un **Showdown** puisse offrir
(347.1). Un joueur qui tient un Showdown y voyait toujours « Passer le Focus » et rien d'autre ; il
peut désormais y jouer une carte, par le glissé de la 5.2 et sans une ligne de JS de plus — l'offre
vient du serveur, et l'écran ne fait que la dessiner (`.agent/mesures.md#une-action-enfin`).

**Ce que la tranche N'A PAS pu rendre, et c'est nommé** : aucune carte du corpus ne compile une
instruction de défausse (`docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md#7b-sans-carte`), donc **aucun scénario task-22 ni aucun
parcours Playwright** ne peut atteindre cet écran. Le geste est écrit, éprouvé en unitaire
(`tests/js/unit/session-discard.test.js`) et son attente l'est de bout en bout sur le chemin HTTP
depuis un plateau monté à la main — mais personne ne l'a encore vu dans un navigateur. Ce qui le
débloquerait est une carte, pas une ligne de code.

**LA CARTE EST ARRIVÉE LE 2026-08-25** (task-23, tranche 1) : `Chemtech Enforcer` (ogn-003-298)
porte `[Assault 2]` **et** « *when you play me, discard 1* », et c'est le mot-clef qui la refusait —
le résolveur de couches l'applique désormais (807). Les deux pièces manquantes sont livrées :
le plateau pré-monté `defausse-attendue` (graine 2, **15 pas**, la carte posée au premier tour) et
`tests/js/e2e/session-discard.spec.js`, **quatre** tests. **Le glissé main → Trash a été vu dans un
navigateur**, ainsi que le chemin sans souris.

Trois choses que ce premier passage a apprises :

- **le scénario affirme le MASQUAGE**, et c'est ce qu'un parcours ne pouvait pas faire seul : un
  second checkpoint (`defausse-attendue-adverse`) lit la projection du siège **1** et vérifie que
  `awaiting.detail` y est **absent** pendant que `kind`, `seat` et `rule` y sont servis. Le ⚖️ n°1 de
  la 7b est donc constaté par la **production** de `make db-e2e`, une fois pour tous les parcours ;
- **la case Trash porte bien deux gestes, et le tiroir cède** — la discipline « la question ouverte
  gagne le nœud » vérifiée à l'écran plutôt qu'en lecture ;
- **deux défauts de MOTEUR tombaient dès qu'un client bouclait sur `POST /advance`** pendant la
  question, et aucun n'était atteignable depuis un plateau monté à la main. Ils sont nommés dans
  `docs/tasks/task-23-layers-resolver-la-might-derivee.md#7b-atteint` : la Chain repartait résoudre l'item suspendu (339.1 ne regardait
  pas la suspension), et le **Smart Pass** prenait la résolution suspendue pour une fenêtre de la
  359.3.c.

**La tranche 8 (2026-08-24) ferme la reprise du plateau — lire la partie, et y revenir.** C'est la
dernière, et elle a une propriété qu'aucune autre n'a eue : **tout existait déjà**, côté serveur
comme côté gabarit. Les quatre hôtes que la suppression du 2026-08-16 avait gardés vides — le
tiroir de journal, le tiroir du Trash, la colonne d'outils, la surimpression de la Chain — ont
désormais leur producteur, et **aucun hôte de cet écran n'est plus inerte**. Quatre lecteurs, un
seul geste d'écriture, deux champs de projection (⚖️ n°1 et n°2, option A), et quatre propriétés de
CSS dont aucune n'est un composant.

Quatre choses valent d'être retenues :

- **le temps 3 du cycle du plan a enfin son lecteur**, celui que `.agent/plan-de-deck.md` nomme
  depuis la task-15 : le tiroir de journal rapproche `detail.plan.version` (ce qui a décidé) de
  `seats[i].plan.version` (ce que le dépôt dérive, ⚖️ n°1) et **signale la dérive**. Il compare
  **deux chaînes servies** — aucun `.playbook.json` lu, aucune empreinte recalculée : le précédent
  du surlignage, « ne comparer que des identifiants », appliqué une fois de plus ;
- **la surimpression MENTAIT sur la hauteur de la pile, et rien ne pouvait le dire.** L'état
  pré-monté `cible-attendue` tient **deux** items — un sort et une capacité déclenchée posée
  par-dessus — et l'écran en montrait un : `cardItems()` filtrait par sorte. Le défaut était
  invisible parce que rien ne l'affichait, et il est tombé au premier passage du parcours neuf ;
- **le voile de §12.13 volait les clics de tout le plateau**, ce que la 5.3 avait constaté sans le
  corriger (« à `z-index: 29` sur toute l'aire, il prendrait les clics des runes que le joueur doit
  précisément taper »). Le correctif n'est pas un `if` mais `pointer-events: none` : `aria-hidden`
  dit déjà que c'est une teinte, et une teinte qui vole les clics **est** la modale que UX §54
  refuse. Remontée n°1 de la tranche ;
- **la discipline « la question ouverte gagne le nœud » sert une TROISIÈME fois** — la case Trash
  porte deux gestes (ouvrir le tiroir, recevoir un glissé de défausse), et c'est le tiroir qui cède.
  Posée par la 7a pour le Move, appliquée par la 7b à la main, elle n'est plus un cas mais une règle.

**Ce que la tranche a REFUSÉ de rendre, et c'est le ⚖️ n°3 (Raulnet, 2026-08-24)** : le mode
lecture seule de `?sequence=`. Reprendre plus tôt ne demande pas de *voir* plus tôt — les cibles
sont des tours, la modale confirme, et l'état repris s'affiche à la reprise. L'entrée qui le nomme
est la dernière de ce fichier, et elle y reste.

**Hors tranche, le 2026-08-25 (demande de Raulnet) : `F9` range les deux mains ET le panneau de
tour.** Un appui range, un autre rend — un seul geste pour les trois overlays, parce que la question
du joueur est « montre-moi le plateau » et jamais « montre-moi le plateau sauf ce coin ».
`public/js/session/hands-toggle.js`, **zéro ligne de logique de jeu** : il bascule une classe, ne lit
aucun état, n'envoie rien.

Deux choses valent d'être retenues :

- **le CSS avait SURVÉCU neuf jours sans producteur.** `.rb-bd-hand.is-hidden` et
  `.rb-bd-turn.is-hidden` sont dans le dépôt depuis la suppression du 2026-08-16 — le geste vivait
  dans `session-play.js` sur la **barre d'espace** et est parti avec lui. Rien n'a été redessiné
  ici : le module rend un producteur à des règles qui attendaient, exactement comme la tranche 6 l'a
  fait pour `.fx-source` et `.fx-drop` ;
- **`Espace` est devenue `F9`, et c'est mieux.** `Espace` est une touche d'**activation**
  (`ACTIVATION_KEYS` de `keys.js`) : elle tape une rune, confirme un armement de Move, désigne une
  cible. Lui laisser en plus un rôle global la ferait faire deux choses selon ce qui a le focus. La
  convention qui suit est née de là.

**Hors tranche également, le 2026-08-25 : la surimpression NOMME une capacité.** C'était la
quatrième remontée de la tranche 8, et elle n'en était pas une — le composant existait
(`.rb-chain__name`, §12.13), c'est la **donnée** qui manquait, donc l'écran y écrivait la sorte
(« Capacité »). `projection.chain.items[].source` sert désormais la carte qui **porte** la capacité,
décrite par le serveur dans la forme de la 7a (`{instanceId, cardId, name, location}`) ;
`chain.js nameOf()` est la seule ligne qui la lit, à côté de celle de `card`. La **sorte** reste dite
sur la sous-ligne `.rb-chain__by`, où elle a toujours été : c'est le nom qui manquait, pas la sorte
qui était de trop.

Deux choses valent d'être retenues :

- **c'est la troisième fois que la même discipline paie** — l'écran n'affiche et ne compare que ce
  que le serveur **nomme**. Décrire une capacité demande de retrouver sa source dans une zone et de
  lire le corpus, exactement ce que `.agent/moteur.md` interdit au navigateur depuis la Base et la
  main ;
- **zéro ligne de CSS, et aucun geste** : le champ n'a ni attente, ni identifiant à composer, ni
  `POST` à vérifier. C'est le seul travail `src/` de ce dossier qui n'ouvre **rien** — il rend
  lisible ce qui était déjà rendu.

**La task-24 (2026-08-25) RETIRE un clic et n'ajoute aucun pixel** — le Smart Pass du Showdown
(347, §45-46). Un joueur dont la main ne porte aucune carte à permission payable ne voit plus la
fenêtre : le moteur passe le Focus pour lui, l'écran ne s'arrête pas, et le bouton unique garde son
verbe de la 305 au lieu de prendre le troisième. **Zéro ligne de JS, zéro ligne de CSS** — `loop.js`
redemande un pas quand `projection.advance` le dit, et c'est déjà ce qu'il fait.

Deux choses valent d'être retenues :

- **le troisième verbe du bouton ne disparaît pas**, il devient conditionnel à ce qu'un joueur peut
  réellement faire. Le parcours qui l'éprouve garde son plateau (`showdown-focus`) : à ce
  Showdown-là, la main tient `Falling Comet`, une `[Action]` payable, donc la fenêtre s'ouvre pour de
  bon. C'est la moitié « il a une réponse » du contrat, et elle est affirmée par le checkpoint
  lui-même (`seats.0.hand.2.unplayable: null`) plutôt que par le parcours ;
- **la moitié « il n'a rien » se constate par une ABSENCE**, et c'est un plateau pré-monté de plus :
  `showdown-smart-pass` reprend l'état où la partie a traversé un Showdown que le siège tenu n'a
  jamais vu. Le journal le prouve — deux passes ont refermé la fenêtre (347.2.a) et une seule est
  consignée, celle du siège CPU. C'est le premier parcours de ce dossier dont l'assertion porte sur
  quelque chose qui **n'a pas eu lieu**.

**La task-32 (2026-08-25) donne au plateau son PREMIER menu — le clic droit (⚖️ n°1, option C).**
« Que puis-je faire de cette carte ? » est enfin une question qu'on peut poser à l'écran, sur toute
carte portant une instance : la main, la Base, une garnison, le Chosen Champion, le Champion Legend,
la carte Pending de la Chain, une rune. `public/js/session/context-menu.js`, une seule ligne de CSS,
et **aucune touche nouvelle** — `Menu`/`Maj+F10` gardent leur sens natif.

Cinq choses valent d'être retenues :

- **il n'énumère rien lui-même.** Les entrées viennent de `gestures`, servi par carte décrite, qui
  est une projection de l'offre que `POST /action` vérifie (`.agent/routing.md`). C'est le seul
  champ que la reprise du plateau ait fait revenir depuis le retrait de `legalActions`, et il ne le
  contredit pas : le front **compose** toujours l'identifiant, et ne reçoit jamais d'`id` tout fait ;
- **une SECONDE porte, jamais un remplacement** (précision de Raulnet). Le glissé de la 5.2, celui
  de la tranche 6 et celui de la 7b sont intacts, et un parcours vérifie que les deux chemins
  écrivent **la même ligne de journal** (`session-discard.spec.js` `#deux-portes-un-geste`) ;
- **les deux clics droits IMPLICITES sont devenus des entrées** : recycler une rune (164.2.b) et
  reprendre une carte Pending (444.2.a) se lisent désormais avant de se faire. `Arming` — « armer
  puis confirmer » — disparaît avec ce qu'il protégeait : ouvrir un menu deux fois n'envoie rien,
  donc la garde est devenue structurelle au lieu d'être une machine d'état ;
- **un refus est GRISÉ avec son motif**, et c'est la première réponse à `#pourquoi-pas-jouable` qui
  se voie : la donnée était servie depuis le 2026-08-16 et son seul lecteur était un `console.info`.
  Le motif reste l'identifiant fermé du moteur, imprimé et jamais traduit ;
- **le menu se replie au bord de l'écran**, et c'est la MAIN qui l'a imposé : mesuré au premier
  passage e2e, une carte de main du siège du bas ouvre un menu qui descendait sous le pli, avec ses
  entrées basses inatteignables — dans la zone même où la question se pose le plus (UX §15).

<a id="avec-accelerate"></a>
**ET LE MENU GAGNE SA PREMIÈRE ENTRÉE QUI DIT UN PRIX — task-42, tranche 1 (2026-08-27).** Une unité
à `[Accelerate]` (805) donne **deux** entrées « Jouer à la Base », dont la seconde se lit « Jouer à
la Base **avec [Accelerate]** » et compose `play:{instance}:base:accelerate`. C'est **une** ligne de
JS et pas zéro, ce que le cadrage demandait de dire : `context-menu.js` gagne deux constantes et
deux expressions, `drag.js` un paramètre que le glissé ne passe **jamais**.

Trois choses valent d'être retenues, et la première est la raison d'être du menu :

- **c'est le premier geste que le glissé ne peut PAS composer.** Un lâcher désigne une **case**, pas
  un prix — il n'a nulle part où poser le troisième segment. Le ⚖️ n°1 (option A, Raulnet) fait
  porter le choix par l'**action**, donc il n'y a aucune attente de plus ; ce qui manquait était une
  porte capable d'**énumérer** deux formes du même geste, et c'est exactement ce qu'un menu est ;
- **le suffixe est APRÈS la destination**, parce que l'entrée se lit « Jouer *où*, *comment* » : les
  deux entrées d'une même carte partagent `kind` **et** `destination`, donc le mot qui les sépare
  doit être le **dernier** — au milieu, elles seraient indistinguables au premier coup d'œil ;
- **une forme impayable est ABSENTE, jamais grisée.** Le serveur n'énumère la seconde que si le pool
  peut couvrir le total (805.1.a.1), donc il n'y a pas de verdict à imprimer : « ce coup n'existe
  pas » et « ce coup est refusé, et voici pourquoi » sont deux réponses, et griser la première
  inventerait un motif — ce que la puce « un geste sans verdict est ABSENT » interdit déjà.

**ZÉRO LIGNE DE CSS**, et aucune remontée au design : le menu, ses entrées et leur état désactivé
sont ceux de la task-32, et une entrée de plus n'est qu'une ligne de plus dans la même liste.

**Ce qu'aucun navigateur n'a encore vu** : ce parcours-là. Aucun plateau pré-monté ne peut le
porter, et c'est la sixième fois — `app:e2e:stage` ne **fabrique** aucun état, un plateau ne naît que
d'une suite de gestes qu'une partie réelle produit, et **un siège CPU ne déclare jamais** un coût
optionnel (il prend la première forme offerte, la nue). Le geste est donc éprouvé au moteur, en
unitaire côté JS, et de bout en bout sur le chemin HTTP (`tests/Api/GameSessionAccelerateTest.php`,
depuis un plateau monté à la main). Ce qui le débloquera est la **task-44**, pas une carte.

**À REMONTER AU DESIGN — un composant « menu contextuel » ancré à un POINT.** Le thème porte la
liste (`.dropdown-menu`), ses entrées (`.dropdown-item`) et leur état désactivé, tous employés tels
quels ; ce qu'il n'a pas est l'**ancrage** : sa seule liste flottante est le `dropdown` de la navbar
(§8), que Popper accroche sous un bouton. Un clic droit n'a pas de bouton. `.rb-bd-menu` porte donc
trois propriétés dans `app.css` — `position`, `z-index`, `margin` — et rien d'autre ; c'est un
**symptôme** comme la ligne de la 7a, et il tombera avec le composant. Les trois questions qu'un
dropdown de navbar ne pose pas et qu'une spécification devra trancher : la largeur, l'ombre, et le
comportement au bord de l'écran.

**Ce que la tranche RENVOIE au design sans le rendre** : rien de neuf. Les quatre états d'une unité
(`#unite-blessee`) sont inchangés, et la marque positive `[data-playable]` n'a toujours pas de
producteur — le menu répond à « que puis-je faire de **celle-ci** » et jamais à « **lesquelles**
puis-je jouer », qui reste la remontée ouverte.

**La task-37 (2026-08-25) ne rend RIEN de neuf à l'écran, et elle RETIRE un toast.** L'émetteur
`move_completed` (453) fait disparaître le **cas 2** de `.agent/moteur.md#grain-action`, donc le refus
`listener_event_unemitted` n'a plus de site — et c'était exactement celui dont la tranche 6 disait
qu'il « *a enfin sa voix, un toast, ce que la 5.5 avait laissé sans porte* ». Le toast reste, son
motif n'a plus d'occurrence. **Zéro ligne de JS, zéro ligne de CSS.**

Deux choses valent d'être retenues :

- **une unité de plus est saisissable, et l'écran l'apprend sans rien savoir** : le glissé de la
  tranche 6 lit l'offre, l'offre a changé, donc `Traveling Merchant` et les sept autres se
  déplacent. C'est la discipline « le JS rend et envoie, il ne décide rien » vérifiée par une
  **suppression** plutôt que par un ajout ;
- **une carte de MAIN de plus est grisée**, et elle porte son motif : les huit sortent de la liste
  jouable (`unplayable = {layer: not_executable, reason: unsupported_trigger, detail: role:none}`).
  C'est `#pourquoi-pas-jouable` qui s'applique, et le menu contextuel de la task-32 en fait
  désormais une entrée **grisée avec sa raison** plutôt qu'une absence — la première fois qu'un
  motif de refus né d'un émetteur se lit à l'écran sans qu'on ait rien écrit pour lui.

<a id="marchand-impossible"></a>
> **✅ IL EXISTE DEPUIS LE 2026-08-26 (task-39) — `session-merchant.spec.js`, trois parcours, et le
> plateau pré-monté `marchand-bouge` (46 pas).** Le paragraphe ci-dessous est gardé parce qu'il a
> **nommé ses deux murs avant de renoncer**, et que les deux sont tombés dans le même commit : le
> rôle **niché** du déclencheur, et le `cost_gated` lu comme le **coût de base** de la 383.3.b.
>
> Un **troisième** mur est tombé avec eux, et il n'était dans aucun cadrage : le détecteur
> n'écoutait pas la **garnison** d'un Battlefield, donc une unité qui vient d'y marcher cessait
> d'écouter (`.agent/mesures.md#move-completed-sans-auditeur`).
>
> **Le geste a été vu dans un navigateur** : le glissé du marchand vers un Battlefield ouvre une
> question de défausse — le premier Move de ce dossier à en poser une —, on y répond par le glissé
> main → Trash **et** par le menu contextuel, et la pioche se constate. Zéro ligne de JS, zéro ligne
> de CSS : la question du coût de base est celle de la 422.1.a, donc `discard.js` et
> `context-menu.js` y répondent tels quels.
>
> **Une chose a dû être apprise du navigateur et pas du serveur** : le pas qui **ouvre** la question
> est un pas du moteur (383.3.b.1), donc il arrive **après** le `POST /action` du Move. Entre les
> deux, la projection dit `awaiting: none` et `advance: true` — un état légal que `settle()` ne
> distingue pas d'un repos, et sur lequel le premier passage a lu trop tôt
> (`session-merchant.spec.js` `#un-pas-de-moteur-separe`).

**⚠️ ET LE PARCOURS DEMANDÉ EST IMPOSSIBLE, mesuré avant d'écrire une ligne de spec.** Le cadrage
demandait un plateau pré-monté `marchand-bouge` et un `session-merchant.spec.js` : le marchand
bouge, sa capacité pose la question de la 422.1.a, on y répond par le glissé **et** par le menu, et
la pioche se constate.

Rien de tout ça n'est montable, et **pour deux raisons dont une seule aurait suffi** :

1. **le marchand n'est plus jouable depuis une main** (`role:none`), donc aucune suite de gestes
   réels ne le pose sur le Board — et `app:e2e:stage` monte par `GameSessionService` et déroule par
   le vrai moteur, exactement comme la vue de partie ;
2. **sa capacité ne compile pas**, donc même posé à la main il ne poserait aucune question :
   l'émetteur n'a **aucun auditeur** au corpus (`.agent/mesures.md#move-completed-sans-auditeur`).

**C'est le mur de la tranche 2 de la task-32 (`equipement-offert`) et celui de la 7b avant
`Chemtech Enforcer`**, pour la troisième fois — et il se raconte de la même façon : le geste est
écrit, éprouvé au moteur (`StandardMoveTest`, quatre tests neufs) et sur le chemin HTTP de bout en
bout (`GameSessionMoveCompletedTest`, cinq tests), et **personne ne l'a vu dans un navigateur**. Le
montage à la main a été écarté plutôt que choisi : il aurait éprouvé un plateau que personne ne
joue, ce que la famille des scénarios pré-montés existe pour éviter.

Ce qui le débloquerait est nommé et n'est pas une ligne de code de cette task : la forme **nichée**
du `reference.role` (179 déclenchements du corpus, `#le-role-est-niche`), puis le `cost_gated` de la
grammaire sur « *discard 1, then draw 1* ».

<a id="un-gear-se-joue-et-sequipe"></a>
**La task-38 (2026-08-26) rend le geste que la task-32 avait dû refuser — poser un Gear, puis
l'équiper.** `session-equip.spec.js`, trois parcours, et le plateau pré-monté `equipement-offert`
(118 pas). **Zéro ligne de JS, zéro ligne de CSS** : un Gear se lâche à la Base par le glissé de la
5.2, son `[Equip]` s'active par le menu de la 32, et la cible se désigne par le clic de la 7a — les
trois modules y répondent tels quels, parce que ce que la task-38 change est une **classification**
et pas un geste.

**Le mur était nommé et il a été nommé juste** (`GameSessionEquipTest` `#le-mur-est-tombe`) : « *un
Gear n'est pas jouable depuis une main … ce qui le débloquerait est une classification, pas une
ligne de code* ». C'est la troisième fois qu'un parcours annoncé impossible devient montable —
après `defausse-attendue` (task-23 tranche 1) et `marchand-bouge` (task-39) —, et la première où le
mur n'était ni un émetteur ni un artefact.

Trois choses valent d'être retenues, et deux n'ont pas été trouvées par lecture :

- **une seule cible légale n'est pas une question, et le parcours l'a appris en rougissant.** Il
  attendait une attente `target` entre l'activation et le coût ; il a reçu `pay`. La 355.10.d.2 dit
  qu'une cible unique reste une cible mais n'est pas un choix, donc le moteur la pose **sans insérer
  de pas** — même arbitrage que la 444 quand le pool couvre. `GameSessionEquipTest` déroule le cycle
  en **quatre** pas parce que son plateau monté à la main porte deux unités ; celui-ci en fait
  **trois** parce qu'il en porte une. La règle est la même, ce qui change est ce que le plateau
  offre — et aucun des deux ne le dirait seul ;

  <a id="f9-sert-enfin-a-quelque-chose"></a>
- **la main RECOUVRE la rangée de runes du siège du bas**, mesuré par Chromium lui-même, qui a
  refusé le clic droit pendant cinq minutes en nommant l'intercepteur (« *`<img alt="sfd-167-221">`
  from `<div data-hand="p1">` subtree intercepts pointer events* »). Ce n'est pas un défaut —
  `.rb-bd-hand` est à `pointer-events: none` au repos et ce sont les **cartes** qui le remettent à
  `auto` — et **`F9` est la réponse écrite** (`#touches`). C'est la première fois qu'un parcours
  s'en sert pour **atteindre** un geste plutôt que pour l'éprouver : `session-skeleton.spec.js` le
  teste, celui-ci l'emploie. Ce que ça vaut se dit alors autrement — sans F9, un joueur dont la main
  est pleine ne peut pas recycler la rune que son propre coût lui demande (164.2.b) ;
- **`data-attachments` a enfin un plateau qui le porte.** La task-32 l'avait posé sur le nœud
  (`cards.js` `#la-troisieme-marque`) en constatant qu'aucun plateau ne pouvait le porter, donc
  `session-battlefields.spec.js` n'en tenait que la **forme**. `equipement-offert` le porte pour de
  bon, et le parcours l'affirme des deux côtés — absent avant l'attache, `"1"` après. **Aucun pixel
  ne le dessine toujours** : c'est le quatrième état de `#unite-blessee`, et la remontée ne bouge
  pas d'une ligne.

**Ce que la tranche ajoute à la remontée `#unite-blessee`** : rien de neuf, et une confirmation. Les
quatre états (blessée, renforcée, porteuse d'un compteur, équipée) sont inchangés ; ce qui change est
que le quatrième cesse d'être théorique — un joueur voit désormais une unité dont la Might passe de
3 à 6 sans qu'aucun marqueur ne dise pourquoi.

<a id="une-capacite-vise"></a>
**La task-40 (tranche 3, 2026-08-27) rend le geste que le module de la 7a savait déjà faire —
désigner la cible d'une CAPACITÉ.** `session-attack-target.spec.js`, trois parcours, et le plateau
pré-monté `attaque-cible` (462 pas, le plus gros des huit). **Zéro ligne de JS, zéro ligne de CSS.**

C'est la seconde fois de ce dossier qu'une tranche moteur ouvre un geste sans écrire une ligne de
front, après le coût de base de la task-39 — et pour la même raison : la question est la **même**
(355.8), servie dans la **même** forme, répondue par le **même** identifiant composé. `target.js` y
répond tel quel, et ce parcours existe pour le **constater** plutôt que pour le promettre : un test
de moteur ne dit rien de ce qu'un écran a eu à réécrire.

Trois choses valent d'être retenues, et deux n'ont pas été trouvées par lecture :

- **c'est la première attente `target` de ce dossier posée PENDANT un Combat.** Celle de la 7a naît
  d'une carte jouée en Main Phase ; celle-ci naît d'une désignation d'Attacker (464.2.c.3), donc
  `data-state` vaut `showdown closed` et non `neutral closed`. Rien à l'écran ne le dit autrement
  que par cet attribut — ce qui est correct, et ce qui montre que le plateau n'a **pas** de branche
  pour la sorte de l'item qui demande ;
- **le scénario n'a pas été écrit à la main, il a été DÉRIVÉ d'une mesure.** L'état demandé — un
  `Crackshot Corsair` mené à un Battlefield où l'adversaire tient **deux** unités — coûte vingt
  tours, et aucune suite de gestes ne s'invente à cette longueur. Une partie CPU vs CPU a été jouée
  sur 30 graines, `session_decisions` interrogée pour trouver le seul choix de cible d'une capacité
  du siège 0, et les **47** décisions de ce siège recopiées comme gestes humains. C'est ce qui rend
  un plateau de vingt tours écrivable sans fabriquer un état que personne ne joue
  (`StagedScenario` `#rien-nest-fabrique`) ;
- **DEUX plateaux pré-montés ont bougé de six pas** (`cible-attendue` 117 → 123,
  `move-et-showdown` 111 → 117), et **tous leurs checkpoints tiennent** : les deux sont la graine
  26001 sur `Lux` / `Garen`, et `Garen` porte trois Corsairs. Ce qu'un checkpoint affirme est un
  **état**, pas un compte de pas — c'est la première fois que la distinction se paie.

**Ce que la tranche RENVOIE au design sans le rendre** : rien de neuf. Les quatre états d'une unité
(`#unite-blessee`) sont inchangés — un `deal_damage` de capacité pose un `damage` que rien ne
dessine, exactement comme celui d'un sort depuis la task-16.

<a id="ordonner-des-declenchements"></a>
**La MINI-TRANCHE DE PLATEAU de la task-40 (2026-08-27) rend le DERNIER geste humain que le contrat
d'état attendait — ordonner des déclenchements simultanés (382, et la 383.3.d qui en est la
sous-règle).** `public/js/session/order-triggers.js`, un hôte de plus au gabarit, **zéro ligne de
CSS**, **zéro ligne de `src/`**.

C'est la neuvième et dernière valeur d'`AwaitingKind` à recevoir sa porte côté navigateur : la
tranche 2b lui avait donné son producteur en écrivant, en toutes lettres, ce que le front devrait
composer (« *`order:{rangs}` depuis les `rank` servis, sur le modèle exact de la modale de
Mulligan* »). C'est ce qui a été écrit, et rien d'autre.

Cinq choses valent d'être retenues, et deux ne se devinaient pas :

- **⚠️ LA LISTE EST EN ORDRE DE RÉSOLUTION, L'IDENTIFIANT EN ORDRE DE PLACEMENT**, et c'est le seul
  endroit de ce dossier où le front **convertit** ce qu'il envoie. Deux règles tirent en sens
  contraire : la 383.3.d fait choisir « *the order to **place them on the Chain*** » — ce que
  `order:{rangs}` porte — et la 340.1 résout du plus **récent**, donc le premier posé résout en
  dernier. Le thème avait tranché avant nous (le commentaire de `.rb-order__n`, section 30.7 : « *le
  numéro est l'ordre de RÉSOLUTION, pas un rang de liste : il se relit dans la chaîne* »), et la
  surimpression de la Chain affiche déjà la pile **à l'envers** en écrivant « résout du haut »
  (§12.13). Afficher l'ordre de POSE aurait été littéral et aurait produit deux écrans qui se
  contredisent à une seconde d'intervalle. L'inversion est donc **nommée, isolée dans une fonction
  pure, éprouvée dans les deux sens** (`orderActionId()`, et un test qui vérifie que la relire rend
  l'ordre de départ), et le panneau l'écrit **en toutes lettres** — ce que §12.13 exige d'une flèche
  pour exactement ce motif ;
- **LES BOUTONS, ET PAS DE POIGNÉE DE GLISSEMENT.** Le thème porte `.rb-order__grip`
  (`cursor: grab`) à côté de `.rb-order__btn`, et son propre commentaire dit lequel est le chemin
  principal : « *RFT-UX-006 : toute action au glisser doit avoir une alternative. Ici les BOUTONS
  sont le chemin principal et le glisser l'option — l'inverse rendrait l'ordre des déclenchements
  inaccessible au clavier* ». La poignée n'est donc **pas rendue** : un `cursor: grab` dessiné sans
  gestionnaire promet un glissement que personne n'écoute, ce que `target.js claim()` refuse mot pour
  mot pour `role="button"` (« la promesse et le gestionnaire arrivent ensemble ou pas du tout ») ;
- **AUCUNE TOUCHE NOUVELLE, donc aucune ligne de `#help-modal`** — et c'est `#touches` appliqué sans
  rien y ajouter : `.rb-order__btn` sont des `<button>`, donc `Entrée` et `Espace` les activent
  déjà, et écrire un `keydown` par-dessus ferait partir le geste **deux fois**, la stance de la
  modale de Mulligan. **Pas d'`Échap` non plus** : la 383.3.d ne rend pas l'ordre facultatif, donc
  il n'y a rien à renoncer — une porte de sortie ferait croire qu'on peut ne pas répondre, alors que
  le tour est gelé tant que le lot n'a pas gagné la Chain ;
- **le rang est SERVI et jamais compté par l'écran**, ce que `#detail-d-ordre` demandait mot pour
  mot. C'est ce qui rend une liste réordonnable sûre : la position d'un item dans le DOM est une
  position d'**affichage**, `rank` est une position de **règle**, et les confondre enverrait un
  ordre que personne n'a donné dès le premier glissement. Le cas n'est pas théorique — deux entrées
  peuvent porter la **même carte**, et même la même instance (808.2.a, deux Deathknell d'un même
  permanent), donc rien d'autre qu'un rang servi ne les distingue ;
- **le focus SUIT l'entrée déplacée.** Sans ça, la troisième pression tomberait sur une autre
  capacité que celle qu'on déplace — le défaut que la modale de Mulligan avait payé une fois en
  redessinant son panneau entier à chaque clic. La liste seule est redessinée, et le bouton
  homologue de la nouvelle position reprend le focus (l'autre bouton de la même entrée quand celui-ci
  s'éteint à une extrémité).

**À REMONTER AU DESIGN — un CONTENANT pour les panneaux de décision EN COURS DE PARTIE.** La section
30.7 donne la **liste** (`.rb-order`, `__n`, `__btns`, `__btn`, `__grip`), employée telle quelle et
sans une propriété de surcharge ; ce qu'elle ne donne pas est la boîte qui la porte. La section 30.6
est dans le même cas — les composants de la modale de paiement (`.rb-pay__*`) existent, son
contenant non — donc ce n'est pas un oubli isolé mais **une case vide du thème**, et §12.12 promet
pourtant « *un composant chacun* » pour les neuf attentes.

Le seul overlay du thème est celui de la **mise en place** (`.rb-setup` / `.rb-setup__panel`,
section 28), et ce module l'emprunte : la règle que sa propre documentation énonce — « *UNE MODALE
PAR DÉCISION, jamais par étape* » — vaut mot pour mot ici, la 383.3.d **est** une décision et elle
gèle le tour tant qu'elle n'a pas de réponse. Les deux règles empruntées sont génériques (un fond
fixe, une boîte bordée) et aucune ne porte de mise en place, d'où **zéro ligne de `app.css`** ; mais
le nom ment, et c'est le nom qu'une spécification doit corriger. Trois questions à trancher avec :
le contenant se partage-t-il avec la modale de paiement, porte-t-il un rail d'étapes (`.rb-steps`
est propre à la 117), et que devient `.rb-order__grip` si le glisser n'est jamais écrit.

**⚠️ ET PERSONNE NE L'A ENCORE VU DANS UN NAVIGATEUR — mesuré, 210 parties.** Aucun plateau
pré-monté n'est livré avec ce geste, et ce n'est pas faute d'avoir cherché : `app:e2e:stage` ne
**fabrique** aucun état (`StagedScenario` `#rien-nest-fabrique`), donc un plateau ne peut naître que
d'une suite de gestes qu'une partie réelle produit. Six appariements ont été joués sur la paire de
référence et sur les cinq decks du corpus les mieux dotés en écoutantes — dont le miroir
`Garen` / `Garen`, six `Crackshot Corsair` sur la table — et `session_decisions` ne porte **aucune**
ligne `kind = 'order_triggers'`. Un siège CPU en aurait laissé une, ce qu'un test d'API affirme :
le zéro est une absence d'**occurrence** et non de trace.

Les 43 écoutantes exécutables ont été énumérées pour comprendre : la grande majorité écoute « *when
you play me* », un fait qui ne concerne **qu'une carte à la fois**. Les trois familles qui pourraient
batcher sont hors de portée de la politique par défaut, et la troisième est la plus instructive —
`Zaun Warrens` plus un Equipment qui écoute `conquered` forme un lot de deux **structurellement
présent** dans deux decks, inatteignable parce qu'un `[Equip]` est une capacité **activée** et qu'un
siège CPU n'active jamais (`FirstPlayThenFirstMovePolicy` `#never-activates`). Ce qui débloquerait ce
parcours n'est donc pas une carte mais un `CardScorer`. Le détail est dans le dossier de la task.

**C'est le mur de `marchand-bouge` (task-39) et d'`equipement-offert` (task-32), pour la troisième
fois** : le geste est écrit, éprouvé en unitaire, son attente l'est de bout en bout sur le chemin
HTTP — et le navigateur ne l'a pas encore vu. Les deux précédents ont été débloqués par une tranche
ultérieure.

**Ce que la tranche RENVOIE au design sans le rendre** : rien de neuf. Les quatre états d'une unité
(`#unite-blessee`) sont inchangés, et `[data-playable]` n'a toujours pas de producteur.

<a id="un-geste-grise-sans-une-ligne-de-js"></a>
**La task-41 (tranche 2, 2026-08-27) rend une ENTRÉE GRISÉE de plus au menu sans écrire une ligne de
JS** — l'activation d'un `[Empower]` dont la source l'est déjà (377.2.b, 827.1.c.1). **Zéro ligne de
logique, zéro ligne de CSS** : la seule ligne de `public/js/` qui bouge est une **phrase** dans la
table `REFUSALS` d'`api.js`, pour le `422` qu'un joueur récolterait en contournant la liste.

C'est la troisième fois de ce dossier qu'une tranche moteur ouvre quelque chose que le front sait
déjà rendre, après le coût de base de la task-39 et la cible d'une capacité de la task-40 — et pour
la même raison : `context-menu.js` n'énumère rien, il lit `gestures`, et `gestures` porte l'entrée
avec son `unavailable`. Ce que le serveur ajoute est **un motif de plus dans un vocabulaire fermé**,
et le menu l'imprime sans le traduire.

Deux choses valent d'être retenues :

- **c'est le premier motif de ce vocabulaire qui ne parle pas d'une carte de MAIN.** Les onze autres
  répondent de `RiftboundPlayableCards::verdicts()` ; celui-ci répond d'une **activation**,
  c'est-à-dire d'un geste sur une carte déjà posée. Le vocabulaire est resté le même plutôt que d'en
  ouvrir un second — le client imprime l'identifiant, donc deux listes de motifs pour un même champ
  seraient deux choses à tenir d'accord ;
- **une SIXIÈME couche, et elle change ce qu'une spécification devra dessiner** : `restricted` n'est
  pas `not_now`. `.agent/frontend.md` renvoie déjà l'affichage d'un motif au design
  (`#pourquoi-pas-jouable`), et cette couche ajoute une nuance à ce qu'il devra distinguer — un
  refus qui s'ouvre **au pas suivant** et un refus qui ne s'ouvre **jamais de lui-même** ne se
  dessinent pas pareil, exactement comme `not_payable` et `cost_not_representable`.

**⚠️ ET AUCUN PLATEAU PRÉ-MONTÉ NE PORTE CE GESTE, mesuré avant d'écrire une ligne de spec.** Trois
raisons, chacune suffisante : aucune carte `[Empower]` du corpus n'est exécutable (leur Dependent
Ability les retient, tranche 3), un siège CPU n'active jamais (`#never-activates`), et
`app:e2e:stage` ne **fabrique** aucun état. C'est le mur de `marchand-bouge` (task-39),
d'`equipement-offert` (task-32) et de `defausse-attendue` (7b) pour la **quatrième** fois — le geste
est écrit, son cycle entier est éprouvé sur le chemin HTTP depuis un plateau monté à la main
(`GameSessionEmpowerTest`), et **personne ne l'a vu dans un navigateur**. Les trois précédents ont
été débloqués par une tranche ultérieure.

<a id="ordre-physique-des-battlefields"></a>
### L'ordre d'affichage des Battlefields est l'ordre PHYSIQUE — BF0 · BF2 · BF1 (2026-08-29)

**Décision Raulnet.** À trois lieux, le troisième est dessiné **au CENTRE**, entre celui de chaque
joueur — l'ordre de la table, et non celui de la liste. `board.js` les rendait dans l'ordre servi
(BF0 · BF1 · BF2), donc le lieu disputé se retrouvait tout à droite, à côté de celui d'un seul des
deux sièges, avec en prime le style « optionnel » qui le désignait là où il n'avait rien à faire.

**C'EST LA VUE QUI LE PORTE, et jamais le serveur** — c'est le seul point de doctrine de ce
correctif. La projection **nomme** les cases (`{index, card, controller, contestedBy, units}`,
`.agent/routing.md`) ; où on les **place** est une question de géométrie d'écran, et la faire
décider par le moteur y mettrait une décision d'affichage que rien d'autre ne lirait. Le champ
`battlefields` ne bouge donc pas d'une clef, `src/` pas d'une ligne, et le CSS non plus : la grille
du thème (`repeat(3, 1fr)`) place dans l'ordre du **DOM**, donc il suit tout seul.

**AUCUN IDENTIFIANT NE BOUGE, et c'est ce qui rend le correctif petit.** `battlefield:{index}` reste
l'index **servi** partout — dans `data-battlefield`, dans les `move:` et `play:` que le navigateur
compose, et dans les libellés (« *Ionia* (Battlefield 1) » garde son rang servi). Deux positions
cohabitent donc désormais et il ne faut jamais les confondre : le bout extérieur (`--start` /
`--end`) suit la position **dessinée**, l'index et la marque `--optional` suivent l'index **servi**.
La règle est isolée dans une fonction pure et nommée (`board.js` `#ordre-physique`), donc elle est
éprouvée sans navigateur — c'est une **permutation** et pas un tri, ce qu'un test tient dans les
deux sens.

**⚠️ ET AUCUN PLATEAU NE L'ATTEINT AUJOURD'HUI, mesuré avant d'écrire une ligne** : la **485.4**
ne place que **DEUX** Battlefields en Duel (`GameMode::battlefieldCount()` rend 2, alors que la
485.4.a en fait fournir trois à chaque joueur au deckbuilding), donc la branche à trois n'est prise
par aucune partie réelle ni par aucun plateau pré-monté — `session-skeleton.spec.js` mesure
`data-battlefields="2"`. Le thème, lui, l'anticipe depuis toujours : sa grille est à **trois**
colonnes par défaut et c'est le Duel qui la ramène à deux, `--optional` étant pointillé pour ce
troisième lieu-là. Le correctif est donc écrit pour la table et **inerte jusqu'au premier mode qui
en pose trois** — ce qui le débloquera est un `GameMode`, pas une ligne de JS.

**Ce que la tranche RENVOIE au design sans le rendre** : rien de neuf. Les cinq états d'une unité
(`#unite-blessee`) sont inchangés, et aucune remontée n'est ouverte — zéro ligne de CSS.

<a id="garnison-et-hiddingzone"></a>
### Une bande de Battlefield a DEUX blocs — « Garnison » et « BF + HiddingZone » (2026-08-29)

**Structure validée par Raulnet sur `.local/boardgame/demo.html`**, et intégrée telle quelle. La
carte du lieu cesse d'être un item de la **première rangée** de sa bande pour devenir la tête d'une
**colonne** (`.rb-bd__bfcol`) qui traverse les deux, avec la **HiddingZone** empilée dessous. Une
bande se lit donc désormais en deux blocs : la **garnison** (les deux strips, inchangés) et le
**BF + HZ**, à son bout extérieur — miroir `--start`/`--end` tenu, le lieu du centre étant un
`--start` comme les autres.

Le motif est une règle et non un goût : la **107.3.a** associe à **chaque** Battlefield une
**Facedown Zone**, et il n'existait aucun endroit où la poser. La case est un porte-carte 5/7
tireté, étiqueté « Hidden », d'occupation maximale **un** (107.3.b) — donc une case et jamais un
flux, comme une pioche vide reste une case (`pile()`).

**⚠️ ET C'EST UN HÔTE : elle est servie VIDE, et rien ne peut la remplir.** Mesuré avant d'écrire
une ligne, deux fois plutôt qu'une, et l'une des deux suffirait :

- **rien ne peuple une Facedown Zone.** `Battlefield::$facedownZone` existe et se sérialise dans les
  deux sens, et le seul appelant d'`add()` dans `src/` est sa **propre relecture** — la **811.1.c**
  (le Hide, une Discretionary Action) n'a aucun handler. Le Cleanup sait déjà en **retirer**
  (107.3.d) : c'est la seconde moitié d'un mécanisme dont la première n'existe pas ;
- **la projection n'en sert AUCUN champ.** `RiftboundBattlefieldView` rend `index`, `card`,
  `controller`, `contestedBy` et `units`, et rien d'autre.

**La branche « occupée » n'est donc pas écrite**, et ce qu'elle fera est documenté au point exact
où le futur champ sera lu (`board.js` `#la-hz-na-aucun-producteur`) plutôt que deviné le jour venu.
C'est la doctrine du shell — les hôtes vides ont précédé leurs producteurs depuis le reset du
2026-08-16 —, et l'inverse aurait été un état que rien ne pilote, ce que `.rb-bd__waiting` refuse
depuis le premier jour de ce fichier.

**LA RÈGLE D'AFFICHAGE EST TRANCHÉE D'AVANCE (Raulnet)** : une HZ occupée montre le **dos officiel**
`public/images/game/riftbound/back-blue.png`, par une `<img>`. Jamais l'art — la **107.3.f** fait de
la zone un espace **public** dont la carte est **privée** —, et jamais le dos **CSS** des pioches
(`.rb-bd__face--down`, qui le tire de `--bd-back-main`). Les deux se ressemblent aujourd'hui, et ce
n'est pas la même chose : le dos d'un deck est un `background`, celui-ci est une carte posée face
cachée à un lieu. `face()` ne convient donc pas non plus — il décide du dos par l'**absence** de
`cardId` (`cards.js` `#cardid-decide`) et rendrait le dos de deck principal.

**AUCUN IDENTIFIANT NE BOUGE, et c'est ce qui garde le correctif petit** : `data-battlefield`,
`data-strip`, les `move:` et `play:` que le navigateur compose, et `physicalOrder()`
(`#ordre-physique-des-battlefields`) sont intacts. Le gabarit non plus, à une balise près : les
bandes sont construites par `board.js`, donc la structure y entre — `play.html.twig` ne gagne que le
`<link>` de la feuille de page.

**À REMONTER AU DESIGN — le thème n'a rien pour ce bloc, et il en CONTREDIT trois déclarations.**
Sa section 27 décrit une bande comme deux rangées superposées dont la seconde traverse toute la
largeur, la carte du lieu étant posée dans la première : **aucun conteneur où empiler quoi que ce
soit sous elle**. `public/css/rb-bd-hz.css` porte la surcharge, chaque règle commentée à sa place, et
les trois contradictions se remontent **ensemble** :

| Ce que le thème déclare | Pourquoi ça ne tient plus |
|---|---|
| `.rb-bd__bf--start .rb-bd__strip--p1 { grid-column: 1 / -1 }` | vrai tant que rien n'occupait la colonne de la carte sous la première rangée ; la HZ l'occupe, et sans la surcharge la garnison du joueur passe **sous** elle |
| `.rb-bd__strip { padding-inline: var(--bd-gap) }` | juste tant que la carte du lieu est un item de la **même rangée** ; elle est dans une colonne qui porte son propre retrait, et les deux s'additionnent à la frontière |
| `.rb-bd__bfcard`, son `align-self: start` **et** son placement par sélecteurs **descendants** | les plus importantes des trois — voir ci-dessous |

**⚠️ La troisième est celle qui vaut d'être lue**, parce qu'elle dit quelque chose du thème et pas
de cette tranche : il place `.rb-bd__bfcard` par `.rb-bd__bf--end .rb-bd__bfcard { grid-column: 2 }`,
un sélecteur **descendant** qui continue de matcher quand la carte est nichée dans un
sous-conteneur — `grid-column` s'applique alors à la grille de **ce** conteneur. Mesuré au navigateur
sur la maquette : sur la bande `--end`, la carte partait à droite dans une seconde colonne
implicite, la HZ était auto-placée à gauche, les deux cessaient d'être empilées et la colonne passait
de 210 px à 356 px. Sur `--start` le même mécanisme est **invisible**, `grid-column: 1` étant là où
l'auto-placement les mettait déjà : le défaut ne se voyait que d'un seul côté. **Aujourd'hui le thème
ne sait pas nicher un conteneur dans une bande sans lui fuir dessus**, et c'est ce qu'une
spécification doit corriger — la surcharge place les deux enfants explicitement en attendant.

**Ce que la tranche RENVOIE au design sans le rendre** : rien de neuf du côté des unités — les cinq
états de `#unite-blessee` sont inchangés. Ce qu'elle **ajoute** à la remontée est la case elle-même :
où vit l'étiquette d'une case vide de ce genre, et ce qu'un porte-carte 5/7 tireté partage avec
`.rb-bd__slot.is-empty`, dont il emprunte le vocabulaire sans en être un.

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
| `Vi, Destructive` (ogn-036-298) — « *Recycle 1 from your trash: give me +1 [M] this turn* » | choisir UNE carte à recycler, comme COÛT d'une activation (357.2) | une attente `choice` dont les candidates sont le Trash — la 3ᵉ zone après la main (422.1.a) et le dessus du deck (436, task-61) |
| `Last Rites` (sfd-150-221) — « *[Equip] — [Chaos], Recycle 2 cards from your trash* » | en choisir DEUX, un coût non standard à deux désignations | la même attente, `remaining: 2` (422.5) |
| `[Flow]` (829, **18 cartes**), `Immortal Phoenix`, `Death from Below` (419.3) — jouer une carte DEPUIS le Trash | choisir la carte à jouer, puis la payer | une **zone d'origine** de plus dans `PlayCard::begin()` (`fromOrigin()` n'en connaît que deux, 419.1.a), et l'offre qui l'énumère — donc `gestures` sur les cartes du Trash |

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
lignes (une attente `choice` avec des candidates servies, la forme de la 7b), et la troisième est une
task moteur à part (`[Flow]`, 829 — réserve du plan 5) dont la vue attendra le producteur. **Zéro
ligne de JS ni de CSS tant que la spécification n'existe pas.**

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

**La tranche 4 rend le premier geste qui touche une RESSOURCE** — les deux capacités de la 164.2
(épuiser une rune pour 1 Energy, la recycler pour 1 Power de son domaine) et leurs deux annulations,
au clic gauche, au clic droit, et au clavier. Elle porte aussi un **correctif transversal décidé par
Raulnet** : la modale de détail d'une carte ne s'ouvre plus au **clic** sur cet écran — un clic sur
le plateau est un geste de jeu, et elle s'ouvrait par-dessus — mais à la touche `I`, sur la carte
survolée ou focalisée. Trois remontées au design en sortent : une rune **flottante** (recyclée et
encore reprenable) n'a aucune marque dans le thème alors que les compteurs la comptent, le curseur
du plateau promettait un clic sur toute carte des deux sièges, et la modale partagée **ne finit
jamais son ouverture** sous ce thème — donc ni `Échap` ni `hide()` ne la referment, ce qui vaut
probablement aussi pour les écrans de deck.

### Indicateur de tour (§12.9, section 29 du thème)

Trois des cinq repères que la spec décrit sont rendus ; deux n'ont pas de producteur, et
**afficher un repère que rien ne pilote serait pire que l'absence** — il dirait toujours la même
chose et se lirait comme un état.

- [x] Le tour (315+), la main (312, servie par `awaiting.seat`), la séquence de phases

      **À remonter au design** : les quatre phases d'avant la Main s'affichent par leur initiale
      (A, B, C, D) et seules Main et Ending gardent leur nom — décision d'affichage de Raulnet du
      2026-08-16, que la section 29 du thème appelait déjà (« sept phases toutes lisibles, c'est
      sept fois rien de lisible ») sans la rendre. Elle vit dans `session-play.js` en attendant,
      et le nom complet reste porté par `title`/`aria-label` sur chaque segment.
- [x] **La bande d'état de 310 — allumée par la task-11.** `closed` est dérivable et **vaut enfin
      `true` par moments** : un sort finalisé tient la Chain pendant toute la fenêtre de Reactions
      (task-04), là où la task-03 ne la fermait que le temps d'un paiement. C'est le premier état
      Closed qu'un joueur peut réellement observer. Le plateau porte désormais `data-state` avec
      les quatre valeurs de la règle (`neutral open` … `showdown closed`), ce qui est le
      vocabulaire que les deux sélecteurs du thème lisent chacun par un bout.

      **`showdown` a cessé de valoir `null` avec la task-06 (tranche 2), et le pari de la task-11 a
      payé sans qu'une ligne de JS ne bouge.** `reflectTurnState()` dérive `data-state` de
      `projection.state` (`showdown === true ? 'showdown' : 'neutral'`), donc le plateau porte
      désormais `showdown open` et `showdown closed` **par le seul fait que le serveur les sert**.
      C'est le bénéfice, constaté plutôt qu'espéré, d'avoir servi les quatre valeurs de la 310 avant
      d'en avoir le producteur.

      **Et le `null` du payload était le bon aveu**, ce qui se vérifie après coup : il disait « je ne
      modélise pas la question » là où `false` aurait affirmé « il n'y a pas de Showdown ». Le champ
      a changé de type en gagnant son producteur et **un test l'a vu** ; un `false` posé d'avance
      serait passé de faux à vrai sans que personne ne remarque qu'il avait menti entre-temps.

      **Vérifiée et non réécrite par la task-12** (tranche 2), ce qui était la bonne issue : les deux
      lecteurs de `projection.state` — la bande du bandeau et le `data-state` du plateau — étaient
      déjà justes. Ce qui manquait était la preuve aux DEUX bouts, et deux tests neufs la posent :
      Neutral Open après un `[Add]` seul (la bande se tait, 310.1) et Closed pendant un paiement
      (354.1). Le troisième bout, la fenêtre de Reactions, était déjà tenu par
      `GameSessionPlaySpellTest`.
- [ ] **`.rb-bd__waiting` — « l'IA calcule ».** Aucun moment de calcul asynchrone n'existe :
      `advance()` fait décider les sièges CPU **dans la requête**. Une barre indéterminée
      permanente affirmerait un calcul qui n'a pas lieu. Elle arrive avec une IA qui réfléchit
      assez longtemps pour qu'on l'attende — donc avec `SearchEngine`.
- [x] **`[data-playable]` et l'atténuation des cartes injouables — livrés ENSEMBLE (task-11)**,
      comme cette entrée l'exigeait.

      > **⚠️ `[data-playable]` N'A PLUS AUCUN PRODUCTEUR depuis le 2026-08-16**, et la tranche 6 l'a
      > constaté à l'écran plutôt que par une lecture (2026-08-21). La marque est partie avec le JS
      > du plateau, et la sous-tranche 5.5 a retiré le champ dont elle se nourrissait : les quatre
      > occurrences qui restent dans `public/js/` sont des **docblocks qui disent de ne pas la
      > poser**. Le thème, lui, l'attend toujours sous sa forme négative —
      > `.rb-bd[data-state^="showdown"] .rb-bd__face:not([data-playable]) { opacity: .42 }` — donc
      > **tout le plateau s'atténue** dès qu'un Showdown s'ouvre ou qu'un état est Closed, pendant
      > que la **main ne s'atténue pas du tout** (elle est un overlay hors de `.rb-bd`, ce que
      > l'entrée ci-dessous nommait déjà). C'est l'inverse de ce que UX §15 et §17 demandent.
      >
      > **Ce qui le débloquerait n'est pas une ligne de JS mais une DONNÉE**, et les deux moitiés
      > sont déjà nommées ailleurs : les unités du Board n'ont pas d'`unplayable` (5.5), et la main
      > en a un que rien ne dessine (`#pourquoi-pas-jouable`). Reposer la marque sans elles
      > demanderait de décider *ce qui est jouable* dans le navigateur, ce que la reprise refuse.

      `session-highlight.js` est le seul endroit qui pose les deux,
      ce qui rend la contrainte structurelle plutôt que verbale : la marque vient de
      `legalActions[].instanceId` et de rien d'autre, et elle couvre le plateau **et les deux
      mains**.

      **Deux choses trouvées en la posant, qui ne se devinaient pas.** D'abord, le thème ne
      connaît `[data-playable]` que sous sa forme **négative** : il atténue ce qui ne le porte
      pas, et rien ne marque ce qui le porte. Or l'atténuation ne se déclenche qu'en Closed ou
      en Showdown — donc en Neutral Open, c'est-à-dire presque toute la partie, le joueur n'avait
      **aucun** signe de ce qui est jouable, ce que UX §17 et RFT-UX-003 exigent en REQUIS. La
      marque positive est en CSS custom (`rb-bd-play.css`) et **doit remonter au design**.
      Ensuite, l'atténuation du thème est ancrée sur `.rb-bd` : la main est un overlay hors du
      cadre, donc hors de portée — et c'est justement la zone où « laquelle puis-je jouer ? » se
      pose (UX §15).

      **Deux autres remontées au design, trouvées par la task-12 et rangées ici parce que c'est où
      elles se relisent ensemble.** D'abord, **`/design/board-kit.html` n'existait pas** : §12.13 le
      désigne comme l'épreuve de référence des HUIT composants du plateau interactif, et la
      resynchronisation du 2026-08-14 n'a livré que la **section 30 du CSS**. La structure HTML de la
      chaîne a donc dû être dérivée des sélecteurs eux-mêmes — ce qui marche, mais ne vérifie rien :
      les tasks 12 et 13 consomment un vocabulaire dont personne n'a monté l'épreuve. **Livrée le
      2026-08-19** (resynchro design du même jour, avec `toast.html` / `toast-variants.html` et la
      section 31 du thème) : la structure dérivée reste à confronter à l'épreuve, ce qui est un
      travail de relecture nommé et non fait. Ensuite, et
      c'est ce que cette dérivation a trouvé, **la section 30.1 positionne `.rb-chain` et
      `.rb-chain-veil` en absolu sans qu'aucune règle ne déclare de bloc conteneur** : sans ancre,
      les deux se résolvent contre le viewport et le voile couvre l'écran entier, c'est-à-dire
      exactement la modale que §12.13 refuse d'en faire. Celle-là seule n'a **pas** à être corrigée à
      la source — §12.13 écrit que les positions sont légitimement du CSS de page, et l'ancre vit
      dans `app.css`.

      **Le Standard Move s'y est marqué tout seul (task-06, tranche 1)** : une action
      `move:{id}:{location}` porte son `instanceId` comme les autres, donc l'unité déplaçable
      s'allume sans un cas particulier. Ce qui **manque** est l'autre moitié du geste — `[data-playable]`
      dit *quelle carte*, jamais *vers où*, et la 144.4 offre plusieurs destinations. Deux rendus
      nouveaux sont donc **nommés et non écrits** (front en pause) : une affordance de destination,
      qui n'a aucun composant dans le thème, et le fait que `session-turn.js` lise
      `view.selection.action` au **singulier** — une unité à deux destinations produit deux entrées
      de même `instanceId` et l'écran n'en montrerait qu'une, silencieusement. À remonter au design
      avec la marque positive ci-dessus.

      <a id="poser-une-carte"></a>
      **Un rendu est LIVRÉ, et il a demandé une tranche moteur d'abord — « poser une carte »
      (355.2, demande de Raulnet du 2026-08-16).** Une unité choisit désormais où elle entre — sa
      Base ou un Battlefield qu'elle contrôle, la 355.2.a mot pour mot — et le geste est un
      glisser-déposer : on prend la carte, on la pose, l'annonce et le choix se font ensemble, ce
      que la règle décrit (la 355.2 est l'étape 2 du Process of Play, faite à l'annonce).

      **Ce qui manquait n'était pas le front mais la QUESTION** : `PlayLocation` portait les deux
      formes depuis la task-03 et `PlayCard` refusait déjà la mauvaise, mais
      `RiftboundPlayableCard::location()` rendait `base()` en dur — le cas légal levait même une
      `LogicException`. La task-06 avait fait tomber le dernier obstacle (`Battlefield::$units`,
      puis un contrôleur) sans que personne ne rouvre la question.

      L'action porte la destination — `play:{instance}:{location}` — et **pas une attente de plus** :
      un choix fait à l'annonce se porte par l'action qui annonce, exactement comme
      `move:{instance}:{location}` le fait pour la 144.4. Un **sort** garde `play:{instance}` tout
      court : la 355.2 dit « *For Units* », et lui donner une destination nommerait un choix que la
      règle ne lui offre pas.

      **Trois choses trouvées en le posant, dont deux qui ne se devinaient pas.**

      - **Les bandes de Battlefield étaient rendues VIDES**, et c'est un défaut plus vieux que la
        tranche : depuis le Standard Move de la task-06, une unité qui marchait sur un battlefield
        **disparaissait de l'écran** alors que le moteur la rangeait bel et bien. Le drop l'aurait
        rendu spectaculaire — la carte se serait évaporée au bout du geste qu'on venait de faire.
        `buildBattlefields()` les peuple, en lisant `controllerIndex` et jamais une convention de
        position : la 141.1.a.1 met les unités des deux joueurs au même endroit ;

        <a id="battlefields-servis"></a>
        **Elle les peuple depuis `projection.battlefields` DEPUIS LE 2026-08-25** (task-23,
        tranche 0, ⚖️ n°3) et non plus depuis `state.battlefields` : la clef du contrôleur change
        avec la source (`units[].controller` au lieu de `units.cards[].controllerIndex`), et la
        garnison arrive **décrite** par le serveur. C'était la dernière lecture du snapshot brut de
        cet écran, et le grep `state.` sur `public/js/` ne rend plus que `projection.state` — les
        deux axes de la 310, qui portent le même mot et ne sont pas le snapshot ;
      - **le thème avait posé `.is-dragging` D'AVANCE**, dans `rb-bd-hand.css`, sous un commentaire
        qui disait « pour que le glisser-déposer n'ait pas à réécrire la géométrie quand il
        arrivera ». Il est arrivé, et il l'emploie tel quel — la seule marque des trois qui n'ait
        rien coûté ;
      - **le chemin sans souris a dû S'ÉTENDRE et pas seulement survivre.** Le panneau de sélection
        rendait UN bouton `Play` (un `find()` sur `legalActions`) ; avec deux Locations il en aurait
        joué une en silence. Il en rend un par destination — c'est le défaut que cette section avait
        prévu pour `move:`, arrivé ici en premier.

      **À remonter au design** : le thème allume un emplacement valide sur `.rb-bd__slot`
      (`.fx-drop`, RFT-UX-004), mais une case de Battlefield est un `.rb-bd__bf` et n'en est pas
      un ; et il n'a aucun **état de survol** pour dire *laquelle* de ces cases recevra la carte.
      Les deux vivent dans `rb-bd-drop.css` en attendant.

      <a id="unite-blessee"></a>
      **UNE TROISIÈME REMONTÉE, née de la task-23 (tranche 0, 2026-08-25) : rien ne dessine une
      unité BLESSÉE, ni une Might modifiée.** La donnée est là — `projection.battlefields[i].
      units[]` porte `damage` (143.1) et `might`, la Might **courante** que le `LayersResolver`
      sert (142.4.b) — et l'écran la pose sur le nœud en `data-damage` / `data-might`
      (`board.js` `#la-garnison`, le précédent de `data-instance-id` : elle décrit l'objet rendu,
      aucun geste ne la lit). **Aucun pixel ne la rend**, et c'est délibéré : le thème n'a aucun
      composant pour ça, et l'inventer dans `app.css` est ce que `.agent/frontend.md` interdit.

      Le cas qui l'a fait naître est daté et vaut d'être lu : Raulnet joue *Incinerate* (« Deal 2 »)
      sur *Flame Chompers* (Might 3) en session 2 du 2026-08-25. **Le cycle est juste de bout en
      bout** — ciblage, fenêtre, résolution, `damage: 2`, guérison en fin de tour (317.2.b) — et
      **rien ne se voit**. Ce qu'une spécification doit trancher est donc un couple et pas un
      chiffre : une unité à 2 dégâts sur 3 de Might et une unité à 2 sur 5 ne sont pas dans le même
      état, donc servir le numérateur sans le dénominateur serait pire que rien. Les deux chiffres
      sont servis pour cette raison.

      **La remontée a gagné un TROISIÈME état le 2026-08-25 (task-23, tranche 3) : le compteur de
      Buff.** `projection.battlefields[i].units[]` porte désormais `buffed` (426, 704), et
      `board.js` le pose sur le nœud en `data-buffed` — **par présence** et jamais à `false`, comme
      `[data-playable]` dont le thème ne connaît que la forme négative. Aucun pixel ne le dessine,
      pour la raison inchangée.

      Ce que la spécification doit trancher gagne donc une distinction, et elle n'est pas cosmétique :
      un compteur est un **objet** posé sur la carte (704) là où une Might modifiée est un
      **nombre** — la 702.2.b le dépense, la 705 l'emporte, et un déclenchement l'écoute. Une unité
      à Might 4 « parce qu'elle est buffée » et une unité à Might 4 « parce qu'un sort lui a donné
      +1 ce tour » se lisent pareil aujourd'hui et ne se jouent pas pareil. **Trois producteurs,
      trois marques à prévoir** : blessée, renforcée, et porteuse d'un compteur.

      **ET IL EST POSÉ SUR LE NŒUD DEPUIS LA TASK-32 (tranche 2)** : `cards.js applyState()`
      `#la-troisieme-marque` écrit `data-attachments="{n}"` par PRÉSENCE, sur les **deux** Locations
      du Board — la garnison d'un Battlefield *et* la Base, parce qu'une unité s'équipe le plus
      souvent chez elle avant de marcher (`.agent/mesures.md#might-a-la-base`) et que la Base ne passe
      pas par `strip()`. Il porte le NOMBRE là où `data-buffed` est une présence nue : la 702.3 borne
      un compteur à un, la 434.1.b.1 ne borne pas les attachés. **Aucun pixel ne le dessine**, et
      aucun plateau ne peut le porter aujourd'hui — un Gear n'est pas jouable depuis une main
      (351.1), donc `session-battlefields.spec.js` tient la FORME (l'attribut est absent) et pas une
      valeur, comme il le fait déjà pour `buffed`.

      **UN QUATRIÈME ÉTAT DEPUIS LA TASK-30 (tranche 1, 2026-08-25) : ÉQUIPÉE.**
      `projection.battlefields[i].units[].attachments` porte les cartes **attachées** à l'unité
      (718, 719), et la même clef est servie sur chaque carte de `seats[i].base`. Aucun pixel ne les
      dessine, pour la raison inchangée.

      Ce que la spécification doit trancher gagne donc une distinction **de nature** et non
      d'intensité, et c'est la plus grosse des quatre : les trois premières sont des **nombres ou un
      booléen posés sur la carte**, celle-ci est une ou plusieurs **autres cartes** posées dessous.
      La 434.1.b décrit le geste physique en toutes lettres — « *physically laying the Top-Most card
      on top of the other or others such that all **Effect Texts** and **Might Bonuses** are
      showing, but nothing else* » —, donc ce que le design doit dessiner n'est pas une pastille
      mais un **empilement** dont deux bandes seulement dépassent. La 434.1.b.1 ajoute qu'il peut y
      en avoir plusieurs et que leur ordre ne veut rien dire.

      **La donnée est servie pour ça** : chaque attaché arrive décrit, avec son `mightBonus` (le
      nombre qui explique l'écart de la `might` du porteur) et son propre `controller` — la 718.5.e
      autorise un gear adverse attaché à une unité amie, ce qu'aucune des trois autres marques ne
      pouvait produire. **Quatre producteurs, quatre marques à prévoir** : blessée, renforcée,
      porteuse d'un compteur, et équipée.

      **Rien n'est visible aujourd'hui de toute façon**, et c'est nommé plutôt que caché : aucune
      carte du corpus ne compile encore une instruction `buff`
      (`.agent/mesures.md#buff-sans-carte`), donc aucun plateau — pré-monté ou joué — ne peut porter
      un compteur. `session-battlefields.spec.js` tient la **forme** (la clef est servie, l'attribut
      est absent) et pas une valeur, ce que son propre docblock dit.

      **UN CINQUIÈME ÉTAT DEPUIS LA TASK-41 (tranche 1, 2026-08-27) : EMPOWERED.**
      `projection.battlefields[i].units[].empowered` et `seats[i].permanents[].empowered` portent le
      statut binaire de la 441.1.a, et `board.js` le pose en `data-empowered` **par présence**, pour
      la raison de `data-buffed` : la règle ne connaît que deux états, donc `="false"` sur chaque
      unité serait un fait écrit là où il n'y a rien. Aucun pixel ne le dessine.

      Ce que la spécification doit trancher gagne une distinction que les quatre autres n'avaient
      pas : les quatre premières marques disent quelque chose de la **Might** ou de ce qui est posé
      sur la carte, et celle-ci ne pèse sur **aucun nombre servi**. Ce qu'elle change est ce que la
      carte **fait** (828.1.b.1, « *While I have the Empowered status, this card gains …* »), donc
      deux unités identiques sur toutes les autres colonnes ne jouent pas pareil — et c'est
      précisément ce qu'un joueur ne peut deviner d'aucun chiffre. **Cinq producteurs, cinq marques
      à prévoir** : blessée, renforcée, porteuse d'un compteur, équipée, Empowered.

      **Rien n'est visible aujourd'hui non plus**, et pour un motif de plus : le geste qui pose le
      statut est l'**activation** d'un `[Empower]` (827), que la tranche 2 ouvrira — aucune carte du
      corpus ne l'atteint (`.agent/mesures.md#empower-remesure`), donc aucun plateau pré-monté ne
      peut le porter.

      **⚠️ ET CE CINQUIÈME ÉTAT A CESSÉ D'ÊTRE MUET LE 2026-08-27** (task-41, tranche 3) : il ne
      dit plus seulement « cette unité est Empowered », il dit **pourquoi ça compte**. L'Empowered
      Ability (828.1.b.1) est appliquée, donc une unité qui gagne le statut voit sa `might` **monter
      dans la projection** — sept cartes du corpus le font, dont deux qui accordent aussi une
      permission de Move (810) qu'aucun champ ne sert.

      Ce que la spécification doit trancher **ne change pas de nature** et gagne une difficulté :
      la marque `data-empowered` et la Might servie bougent **ensemble**, pour la même cause, et un
      écran qui dessinerait les deux séparément afficherait deux fois le même fait. C'est le
      quatrième producteur d'une Might qui bouge — après le `+2 [M] this turn` (477.3), le compteur
      de Buff (703) et le Might Bonus d'un attaché (137) —, et le seul dont la cause soit **déjà
      dessinable** par une autre marque du même nœud.

      **Rien n'est visible pour autant**, et la raison a changé de camp : ce n'est plus le corpus
      qui borne (sept cartes entrent, trois decks les portent) mais la **politique** — un siège CPU
      n'active jamais, donc `app:e2e:stage` ne peut pas produire un plateau qui porte le statut.
      C'est la **task-44** qui le débloquera (`.agent/mesures.md#empowered-ability-remesure`).

      <a id="deplacer-une-unite"></a>
      **Le SECOND glissé est livré — « déplacer une unité » (144, tranche 6, 2026-08-21).** Même
      geste sur une carte déjà posée, même vocabulaire de cible, un verbe de plus
      (`move:{instance}:{location}`), et **zéro ligne de CSS** : c'est la seule tranche de front du
      chantier dont on puisse le dire, parce que les deux marques dont elle avait besoin étaient
      dans le thème **sans producteur** — `.fx-source` (« la source qui demande ») et `.fx-drop`
      (« emplacement valide »), les deux premières des trois que UX §94 demande (section 30.4).

      Deux manques restent, et ce sont ceux que la 5.2 avait déjà nommés, vus d'un cran plus loin :

      - **rien à l'écran ne dit *où* une case enverra la carte.** Le chemin sans souris l'annonce par
        `aria-label` (« Déplacer *X* vers Battlefield 2 (144.4) ») : un lecteur d'écran l'entend, un
        œil ne le lit pas. C'est l'affordance de destination que la task-06 avait déjà réclamée pour
        `move:` et que la 5.2 a payée pour `play:` sans la rendre visible ;
      - ~~**le libellé ne peut pas nommer le Battlefield**, seulement son rang~~ — `projection` ne
        décrivait pas les battlefields du tout, donc l'écran n'avait que l'index de `PlayLocation`.
        C'était la dette `projection.battlefields` vue depuis un **troisième** endroit (les deux
        autres étant le dessin des garnisons et l'emphase du Showdown).

        **PAYÉE le 2026-08-25** (task-23, tranche 0) : `board.js` pose le nom **servi** sur la case
        et `move.js destinationLabel()` le lit — « *Ionia* (Battlefield 1) ». Le rang reste écrit à
        côté, et ce n'est pas une redondance : c'est lui que `move:` porte (`battlefield:1`), donc
        un joueur qui lit un refus doit pouvoir relier la phrase à l'identifiant. Une case dont le
        corpus ne connaît pas la carte garde son rang **seul**, plutôt qu'un identifiant recopié en
        guise de nom.

        **Ce qui reste de cette entrée est la PREMIÈRE puce** : le libellé n'est toujours annoncé
        que par `aria-label`, donc un lecteur d'écran l'entend et un œil ne le lit pas.
        L'affordance de destination reste sans composant.

      <a id="cibler-au-clic"></a>
      **Un rendu de plus est NOMMÉ et non écrit — « cliquer une cible » (355.8, task-16).** Le
      producteur existe côté serveur et le contrat est complet : `awaiting.kind` vaut `target`, et
      l'offre du moteur porte des `target:{rang}:{instance}` avec leur `instanceId`, leur `cardId`,
      leur `name` et leur `location`.

      > **Ce paragraphe disait « `legalActions` porte… » jusqu'au 2026-08-20**, et la sous-tranche
      > 5.5 de la task-19 a retiré ce champ — attente `target` **comprise** (⚖️ Raulnet, retrait
      > total). Ce que ça change pour ce rendu-là : les candidates ne sont **plus servies du tout**,
      > et la tranche 7 devra les faire venir par `awaiting.detail` (l'instruction, son `stepIndex`,
      > ses candidates), la forme que le `{energy, power}` du paiement a installée. Un rang n'est pas
      > composable sans connaître l'instruction pendante : c'est le seul geste de ce chantier dont le
      > front ne puisse pas fabriquer l'identifiant tout seul.

      Le surlignage, lui, ne changera pas de forme : il ne compare que des `instanceId` — c'est la
      troisième fois que cette discipline paie. Ce qui manque est ce que le thème n'a pas :

      - **une affordance de CIBLE, distincte de `[data-playable]`.** Marquer « on peut jouer ceci »
        et « on peut viser ceci » du même trait ferait lire une désignation comme un coup ;
      - **de quoi montrer POUR QUELLE instruction on vise**, quand une carte en demande plusieurs.
        `Icathian Rain` (ogn-248-298) pose **six** choix d'affilée, et le `stepIndex` est servi à
        côté de chaque action précisément pour ça — un écran qui l'ignorerait afficherait six fois
        la même question ;
      - **de quoi dire ce que la cible va subir.** L'action ne le porte pas, et délibérément
        (`RiftboundTargetActions` `#pas-la-carte`) : c'est la Chain que `projection.chain` sert déjà
        qui le dit, donc c'est la surimpression de §12.13 qu'il faut relier au surlignage.

      À remonter au design avec la marque positive ci-dessus, et **avant** que le plateau ne
      reprenne : un joueur à qui l'on demande de viser sans lui montrer quoi est bloqué, là où les
      manques précédents ne coûtaient que de la lisibilité.

      **RENDU — tranche 7a de la task-19 (2026-08-22)**, et deux des trois manques ci-dessus
      n'étaient pas des manques :

      - **l'affordance de cible EXISTE dans le thème** : `.fx-target` (section 30.4), avec son
        contour, son curseur, son clignotement et son repli `prefers-reduced-motion`. C'est la
        deuxième des trois que UX §94 demande, et elle attendait un producteur exactement comme
        `.fx-source` et `.fx-drop` que la tranche 6 a trouvées. **La troisième reste sans
        producteur** — `.fx-target.is-chosen`, « celui qui est retenu » : désigner referme la
        question dans le même pas, donc il n'y a rien à marquer après ;
      - **le rang est rendu, en texte** : « *Falling Comet* vise — instruction 1, 2 cibles », composé
        depuis `awaiting.detail` (`translate.js targetLine()`) et posé dans la ligne d'attente, à
        côté du reste-à-payer dont c'est le pendant. Le +1 est un choix d'affichage, comme pour un
        Battlefield ;
      - **ce que la cible va subir n'est toujours pas dit**, et ça reste la remontée : c'est la
        surimpression de §12.13, que la tranche 8 reliera.

      **UNE PROPRIÉTÉ DE CSS A ÉTÉ ÉCRITE, et c'est un symptôme et non un composant**
      (`public/css/rb-bd-target.css`) : la section 29 atténue `.rb-bd__face:not([data-playable])` en
      Closed State, or une attente `target` **est** un Closed State (354.1) et `[data-playable]` n'a
      plus de producteur — la carte qu'on demande de désigner est donc à `opacity: .42`. La
      surcharge la rend lisible et rien d'autre ; elle tombera avec le correctif de fond, qui est
      celui de la remontée n°1 de la tranche 6 (une **donnée**, pas une ligne de JS).

      <a id="pourquoi-pas-jouable"></a>
      **Et le manque symétrique de la marque positive : POURQUOI une carte est grise (2026-08-16,
      demande de Raulnet née de sa session 20 — « je ne peux pas jouer `Overzealous Fan` et rien ne
      me dit pourquoi »).** `[data-playable]` marque ce qui EST jouable ; l'absence d'une marque
      n'est pas une raison, et le front ne pouvait pas en fabriquer une — il ne connaît que
      `legalActions`, et une liste ne dit jamais pourquoi quelque chose n'y figure pas.

      **La DONNÉE est livrée, le rendu est nommé et non rendu.** Chaque carte de la main du
      spectateur porte un `unplayable` (`null` quand elle est offerte, sinon
      `{layer, reason, rule, detail}`, vocabulaire fermé du moteur — `.agent/routing.md`), et
      `session-play.js` l'imprime dans un `console.info` au clic. C'est assumé comme un **outil de
      mise au point** : aucun pixel, aucune classe, aucun composant, parce que le thème n'a rien
      pour dire « voici pourquoi celle-ci est grise » et que l'inventer dans `app.css` est ce que
      `.agent/frontend.md` interdit.

      Ce que la spécification doit prévoir, et que la donnée rend enfin possible :

      - **une affordance de raison sur la carte atténuée** — la couche décide de ce qu'un joueur
        fait ensuite (attendre son tour, préparer une rune, ou renoncer à la carte pour toute la
        partie), donc les cinq ne se dessinent pas pareil ;
      - **une place pour le motif**, qui est un identifiant du moteur et non une phrase : le
        traduire à l'écran est une décision de design, pas une décision de moteur — le serveur ne
        sert que l'identifiant, et c'est ce qui garde `riftbound:effects:coverage`, la roadmap et
        l'écran d'accord sur le même mot.

      **Ce que ça a montré du moteur, et qui ne se devinait pas** : `PaymentSolver::options()` rend
      la liste vide dans **deux** cas que rien ne distinguait — un coût illisible (163.2, les 41
      bi-domaines à Power non nul) et un coût simplement impayé. Le premier ne s'ouvrira jamais de
      la partie, le second au tour suivant. Il a fallu servir la raison pour que le besoin de les
      séparer apparaisse ; ils sont deux motifs depuis (`UnplayableReason`).

      <a id="colonne-outils"></a>
      **Un COMPOSANT entier est neuf et à remonter — la colonne d'outils du plateau (2026-08-15).**
      **Sa position est une décision de Raulnet, vérifiée à l'écran (2026-08-16) : tout à gauche
      du cadre, la piste de score à sa droite** — l'ordre des pistes est donc `outils | rail |
      aire de jeu`, porté par l'ordre du document (pas un `order` CSS, qui séparerait le visuel
      de la tabulation) et verrouillé par un test de page. La remontée au design doit porter le
      côté et l'ordre, pas seulement le composant.
      Le thème ne connaît qu'une colonne de chrome dans le cadre 16/9, la piste de score
      (`.rb-bd__rail`, section 27), et n'a **rien** pour les commandes qui agissent sur la *partie*
      plutôt que sur le *jeu* — reprendre plus tôt aujourd'hui, ce qui s'y ajoutera demain.
      `public/css/rb-bd-tools.css` la porte en attendant, et n'est chargé que par la vue de partie :
      la seule règle qui touche au thème est le gabarit de grille de `.rb-bd`, et la poser dans
      `app.css` donnerait une troisième piste à tout plateau rendu ailleurs.

      **La géométrie demandée est tenue, et son coût est nommé** : hauteur de la piste de score
      (une piste de grille s'étire sur tout le cadre), largeur `calc(var(--bd-rail) / 2)` — dérivée
      du rail plutôt que recopiée. Ce qui ne se devine pas : `--bd-w` dérive de `--bd-h`, donc le
      cadre garde ses dimensions et la place vient de l'**aire de jeu**, qui perd ~3 % de largeur
      (28 px à `--bd-h: 900`). L'alternative — poser la colonne hors du cadre — aurait décentré le
      plateau et cassé le seul invariant du composant.

      **LA COLONNE PORTE UN SECOND OUTIL DEPUIS LE 2026-08-24 (demande de Raulnet) — l'aide, `?`.**
      Elle ouvre une modale Bootstrap qui liste les touches du plateau (`I`, `F9`, `F10`, `F11`,
      `Tab`, `Entrée`/`Espace`, `Menu`/`Maj+F10`, `Échap` — les trois touches de fonction ajoutées
      ou regroupées le 2026-08-25, voir « [Convention des touches du plateau](#touches) ») et
      rappelle en une phrase pourquoi consulter une
      carte a sa propre touche : **sur cet écran, un clic sur une carte est un geste de jeu**
      (décision du 2026-08-16). La remontée au design ne bouge pas d'une ligne — c'est toujours le
      même composant hors thème, au même endroit, et ce qu'une spécification devra trancher reste
      l'ordre des deux pistes de chrome, pas leur existence. Ce qui s'ajoute est ce que la remontée
      doit désormais couvrir : **la colonne accueille plus d'un bouton**, donc elle est une pile et
      non une commande isolée.

      Quatre choses valent d'être retenues :

      - **`?` et non `i`**, et le motif est local : la touche `I` est déjà prise par la chose la plus
        proche — le détail de la carte survolée. Deux glyphes homographes pour deux gestes différents
        à trois centimètres l'un de l'autre est la confusion qu'un caractère de plus évite ;
      - **le bouton part ACTIF**, à l'inverse de ↺. « Éteinte dit *pas encore*, absente dirait
        *jamais* » vaut pour une commande dont la cible dépend de la partie ; l'aide n'a aucune
        condition, donc l'éteindre au chargement mentirait dans l'autre sens ;
      - **le contenu est STATIQUE, dans le gabarit** : une liste de raccourcis ne décrit pas la
        partie mais ce que l'écran promet. La composer en JS en ferait une seconde vérité à côté des
        modules qui lient les touches — celle qui se trompe en silence dans le seul endroit censé les
        expliquer. `help.js` l'ouvre et ne la compose pas, et c'est le seul module de
        `public/js/session/` qui n'apparaisse pas dans `refresh()`. Le garde qui l'empêche de mentir
        est un test de page qui confronte chaque `<kbd>` aux littéraux de touche des modules ;
      - **elle n'a PAS de raccourci à elle**, et c'est une décision : `bindKey()` écoute
        `KeyboardEvent.code`, donc une **position** de touche — le `?` d'un clavier français est
        `Comma`+Maj, celui d'un américain `Slash`. Une ligne « `?` — ouvrir cette aide » serait
        fausse pour une partie des lecteurs, dans le tableau qui existe précisément pour ne pas
        mentir sur les touches.

      <a id="modale-sans-fondu"></a>
      **ET LA REMONTÉE DE LA TRANCHE 4 S'ÉLARGIT — mesurée sur une SECONDE modale de cet écran.**
      L'aide a été écrite avec `fade`, comme sa voisine du retour arrière, et `Échap` ne la refermait
      pas : c'est le symptôme exact que `preview.js` `#louverture-doit-finir` avait mesuré en
      tranche 4 (Bootstrap attend la fin de la transition d'ouverture avant de se déclarer ouvert,
      cet instant n'arrive jamais ici, donc `hide()` sort tout de suite). Elle s'écrit donc sans
      `fade` — pas une ligne de JS, à la différence de l'aperçu, qui est la modale **partagée** des
      écrans de carte et de deck et doit garder son fondu ailleurs.

      **`#rollback-modal` a le même défaut, et c'est MESURÉ et non supposé** (sonde Playwright du
      2026-08-24, jetée après lecture) : ouverte, elle rend `_isTransitioning: true` / `_isShown:
      true` / `_isAnimated: true`, et elle est **toujours visible deux secondes après `Échap`**. Son
      parcours e2e ne l'avait jamais vu parce qu'il la referme au bouton **Reprendre**, jamais au
      clavier.

      **CONTOURNÉE À SON TOUR le 2026-08-25 (décision de Raulnet), un jour après avoir été nommée.**
      Même correctif que l'aide et pour la même raison qu'elle — la modale n'existe que dans ce
      gabarit, donc elle s'écrit sans `fade`, sans une ligne de JS ; `rollback.js` n'attendait aucune
      fin de transition (il écoute `show.bs.modal`, qui part AVANT, et appelle `hide()`), donc rien
      ne dépendait du fondu. Le parcours 4 de `session-read.spec.js` porte désormais l'assertion qui
      manquait : ouvrir, `Échap`, refermé, puis rouvrir et confirmer comme avant — il rougit si la
      classe revient.

      **La remontée au design reste ENTIÈRE, et c'est le point à ne pas perdre** : les trois modales
      de cet écran sont maintenant contournées une à une, **aucune ne l'est à la source**. La cause du
      blocage n'est toujours pas établie, et la quatrième modale de cette page — quelle qu'elle soit —
      naîtra avec le même défaut tant que le thème ne le corrigera pas.

      <a id="rangee-runes"></a>
      **La STRUCTURE de la rangée des runes est une décision de Raulnet (2026-08-16), et elle est à
      remonter avec le reste.** Les trois compteurs — épuisées, recyclées, tri par domaine —
      vivaient DANS la case des runes ; ils en sont sortis pour devenir une case à eux, au même
      rang structurel que la Legend une rangée plus loin. La rangée de niveau 1 est donc
      `deck de runes | compteurs | runes * | trash` en bas, et son miroir en haut.
      Le thème ne prévoit rien de tout ça : sa `.rb-bp__row--lv1` a **trois** colonnes et son seul
      compteur pour cette case est `.rb-bd__pool`, une pastille absolue au bord extérieur. Le
      gabarit à quatre colonnes vit donc dans `rb-bd-runes.css`, pour la raison qui met celui de la
      colonne d'outils dans `rb-bd-tools.css` — une quatrième piste posée dans `app.css` se lirait
      comme un trou sur toute rangée à trois enfants rendue ailleurs.

      Trois choses trouvées en le faisant, dont deux qui ne se devinaient pas :

      - **le gabarit obtenu est celui du niveau 2, mot pour mot**, donc la colonne des compteurs
        tombe exactement sur la case Legend. Elle visait déjà cette largeur (`--bd-card-w` écrit à
        la main « donc celle de la case Legend au-dessus ») ; la grille la lui donne, ce qui rend
        l'alignement structurel au lieu d'approché ;
      - **la moitié haute était asymétrique et personne ne l'avait vu** : l'ancienne colonne était
        collée à gauche des deux côtés, alors que tout le reste de la rangée s'inverse. Le thème
        disait pourtant où elle allait — `.rb-bd__pool` est à droite en haut et à gauche en bas,
        exactement le côté que la case occupe désormais. Les runes se lisent donc de droite à
        gauche dans la moitié haute (`justify-content` inversé), ce qui est la rotation de 180° et
        non un changement de sens de lecture ;
      - **la teinte du tour a dû être étendue à la main** (`app.css`) : elle s'accroche à
        `.rb-bd__slot`, et les compteurs n'en sont pas un — ils ne contiennent aucune carte. Sans
        cette ligne, la rangée se serait teintée aux trois quarts, et c'est un invariant que le
        déplacement aurait perdu en silence.

      **Aucune ligne de CODE de `session-play.js` n'a bougé** (son commentaire, si), et c'est la
      troisième fois que la même discipline paie : tout y est atteint par `data-*` depuis
      `#board`, et les gestes de plateau y sont délégués — donc l'icône de domaine reste
      cliquable où qu'on la range.

      **Le plateau entier atténué n'est pas le défaut que cette entrée craignait**, et la task-12 a
      rendu le cas plus rare encore. La fenêtre de Reactions offre désormais les **deux** gestes de
      la 338.1, donc une carte `[Reaction]` payable arrive avec son `instanceId` et se marque **sans
      un cas particulier** dans `session-highlight.js` — la preuve que « ne comparer que des
      identifiants » était la bonne discipline. Et quand la main n'en porte aucune, le Smart Pass
      fait que la fenêtre ne s'affiche pas du tout. « Tout gris » ne subsiste donc que pour le siège
      qui regarde sans détenir Priority, à qui c'est l'information exacte de la 309.1.a.
- [x] **`Cleanup` (318) n'est pas un `case` de `Phase` — tranché (2026-08-12, sur relecture de la
      règle ; `docs/tasks/task-05`).** La 318-324 relue le confirme : un Cleanup est une Task
      rendue Outstanding après chaque Move, résolution ou transition (319), répétée au point fixe
      (322) — elle court à l'intérieur des phases, pas entre elles. L'enum reste à six ; le
      septième emplacement de l'épreuve est une erreur de la spec de design, à remonter à
      `docs/getdesign.md` comme `.agent/frontend.md` le prescrit, pas à absorber dans le moteur.

### La vue n'a aucun lecteur de `?sequence=` — constaté par la task-22 (2026-08-20)

- [ ] **`GET /state?sequence=N` est servi et rien à l'écran ne le demande.** `session/main.js`
      appelle `GET /state` sans rang et rend le dernier état, toujours. La task-22 l'a constaté en
      écrivant `stagedState()` (`tests/js/e2e/_game.js` `#lecture-a-deux-etages`), qui rend donc
      deux étages en le disant : la **projection** au rang nommé, l'**écran** à l'état courant —
      les deux coïncident après une reprise et divergent dès qu'un parcours a joué. Ce qui le
      débloque : un mode **lecture seule** de la vue de partie qui rende un état antérieur — la
      route existe depuis la task-09, seul le front ne la demande pas.

      **RELU AVEC LA TRANCHE 8, ET LAISSÉ DEHORS — ⚖️ n°3 tranché par Raulnet le 2026-08-24.** La
      formule « reprendre plus tôt commence par pouvoir *voir* plus tôt » était jolie et fausse : le
      retour arrière n'a besoin de rien de tout ça, ses cibles sont des **tours** (des rangs et des
      numéros, jamais une carte), la modale confirme, et l'état repris s'affiche à la reprise —
      livré, et sans un lecteur de `?sequence=`. Ce qu'un mode lecture seule coûte réellement est un
      chantier de **rendu entier** : tout l'écran doit accepter un état non courant, gestes éteints,
      attente d'époque — exactement ce que le précédent « elle fait trop de choses » découpe. Il
      viendra seul, ou avec le replay (phase 4).

      **Ce qui a changé de nature au passage** : cette entrée était la moitié « regarder » d'une
      tranche qui livrait la moitié « revenir » ; elle est maintenant une entrée à part entière,
      dont plus aucune tranche n'attend rien.
