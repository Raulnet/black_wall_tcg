# Task 19 — Plateau V2 : le JS rend et envoie un geste, il ne décide rien

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 36 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Décidée par Raulnet le 2026-08-16 au soir**, dans le même mouvement que la suppression du
JavaScript de la vue de partie (commit `c0a05e5`) : « on supprime tout le JS du boardgame et on
reprend étape par étape ».

## Le fait qui l'a décidée

Les onze modules du plateau portaient de la **logique métier** : surlignage des cartes jouables
calculé à l'écran, modale de paiement qui pré-choisissait les runes, consommation directe de
`legalActions`. Le motif n'est pas la dette — c'est la **frontière**. Un navigateur qui décide de
ce qui est jouable est une seconde implémentation des règles, qui diverge de la première sans que
rien ne le dise, et le joueur ne le découvre qu'au `422`.

L'étape 0 n'a rien réécrit : elle a vidé. Le premier module revient contre une page sans JS, ce qui
est la seule façon de garantir qu'aucun morceau de l'ancien ne survive par inadvertance.

## Le principe — écrit une fois, rappelé en tête de chaque fichier

> **LE JS REND ET ENVOIE UN GESTE, IL NE DÉCIDE RIEN.**
>
> Pas de légalité calculée à l'écran, pas de surlignage « jouable », pas de choix pré-fait, pas de
> lecture de `legalActions` — **le champ n'est plus servi du tout depuis la sous-tranche 5.5**
> (2026-08-20), la clef étant absente de la réponse, et le front **compose** l'identifiant qu'il
> envoie. Toute question vient du back (`projection.awaiting`), toute erreur vient du back (`422` +
> `RefusalCode` + règle), et le front l'affiche.

**Critère de recette** : si un fichier JS décide quelque chose, la tranche est refusée.

## Ce qui est conservé

Le **HTML** et le **CSS**, intégralement : le gabarit `templates/session/play.html.twig` et ses
partiels, les crochets `data-*`, les hôtes vides, la modale de retour arrière, le thème et les cinq
`rb-bd-*.css`. « Le HTML et le CSS sont bons » (Raulnet), et c'est le shell contre lequel les
modules reviennent. Restent aussi `card-modal.js`, `card-foil.js`, `chain-reading.js`, `tab-pane.js`,
`session-new.js` (l'écran de création, pas le plateau), et `hand.js` / `keys.js`, orphelins depuis
la suppression.

## Les tranches, dans l'ordre validé par Raulnet

| # | Tranche | Ce qu'elle ouvre |
|---|---|---|
| **1** | **Le squelette** — charger, rendre, avancer d'un tour à la fois. **Aucun geste de jeu.** | livrée, voir plus bas |
| **2** | Le **Mulligan** (117) — l'hôte `[data-mulligan]` et sa décision | livrée, voir plus bas |
| **3** | **Passer / finir le tour** — un seul geste (305) | livrée, voir plus bas |
| 4 | **Taper une rune** (164.2) — épuiser, recycler, reprendre | livrée, voir plus bas |
| 5 | **PLAY** — **découpée en cinq sous-tranches le 2026-08-17** (Raulnet : « elle fait trop de choses »), voir plus bas : 5.1 le contrat de paiement (moteur), 5.2 poser une carte par glisser-déposer, 5.3 la carte en attente de paiement et sa reprise, 5.4 la fenêtre de Réactions et la passe de Priority, 5.5 le retrait de `legalActions`. Le ⚖️ de 5.1 est **posé et tranché** le même jour. | 5.1 à 5.5 livrées |
| 6 | **Move / Combat / Showdown** (144, 341-348, 461-466) | livrée, voir plus bas — **le Move (144) et la passe de Focus (347.2)**, front seul |
| 7 | **Cibler et choisir** (355.8, 355.3, et le choix d'une carte — `Chemtech Enforcer`, « *discard 1* ») — **découpée en 7a (cibler) / 7b (choisir) le 2026-08-21** (⚖️ n°2) | cadrée le 2026-08-21, **les deux ⚖️ tranchés** (forme pleine du `detail`, 7a d'abord) — voir plus bas |
| 8 | **Journal, Trash, retour arrière, Chain** | cadrée le 2026-08-24, **les trois ⚖️ tranchés** — voir plus bas |

**Aucune tranche avant la 5 ne touche `src/`.**

---

## Tranche 1 — livrée (2026-08-16)

### Ce que le squelette fait

1. **Charger** `GET /api/sessions/{id}/state` à l'ouverture — l'identifiant vient d'un `data-*` du
   gabarit, la vue ne rend aucun état dans son HTML (`.agent/routing.md`) — et **rendre** : la main
   du spectateur face visible, la main d'en face en dos, la Base, les runes et leur état
   prêt/épuisé, les piles avec leurs compteurs, la Legend, le Chosen Champion, les battlefields avec
   leurs garnisons, la piste de score, l'indicateur de tour (numéro, à qui, séquence de phases
   `A B C D Main Ending`), la bande d'état 310 (`data-state` sur `#board`), et la **ligne
   d'attente** lue mot pour mot dans `projection.awaiting`.
2. **Avancer** : `POST /advance` tant qu'un pas revient, **avec arrêt à chaque fin de tour**
   (`step.endsTurn`, 317.3) et un bouton « Tour suivant » qui relance. Une partie CPU contre CPU se
   déroule ainsi jusqu'à sa fin.
3. **Le circuit d'erreur**, écrit et testé unitairement même si aucun geste ne le fait encore
   poster une action : c'est le seul endroit qui parle HTTP.

Ce que la tranche **n'a pas** : mulligan, journal, tiroir du Trash, retour arrière, Chain,
sélection de carte, glisser-déposer, marque `[data-playable]`, raccourcis clavier. Leurs hôtes sont
servis vides et le restent — un hôte vide dit « pas encore », le supprimer dirait « jamais ».

### La découpe, et pourquoi

Sept modules sous `public/js/session/`, chargés par **une seule** balise `<script type="module">`
(un test de page le verrouille : une seconde balise serait une seconde façon d'ajouter du
comportement à cet écran, ce que les onze modules avaient fini par devenir).

| Module | Rôle | Pourquoi il est séparé |
|---|---|---|
| `api.js` | le **seul** module qui parle HTTP : `readState`, `advance`, `action`, les cinq `Outcome`, les deux tables de phrases | un geste ne peut pas contourner le garde du double envoi s'il n'existe pas d'autre chemin ; et c'est le seul module éprouvable sans DOM ni navigateur |
| `translate.js` | les traductions **pures** : initiale des phases, ligne d'attente, `data-state`, côté d'un siège | fonctions sans DOM, donc `make js-test` les tient ; ce sont les seules décisions d'affichage de la tranche |
| `cards.js` | la fabrique de cartes — **une seule pour les sept zones** | main, garnison, Base, runes, Trash, Legend, Champion dessinent la MÊME carte ; deux fabriques divergeraient sur le repère d'épuisement ou sur `draggable`, et ça ne se verrait que sur l'une des sept |
| `board.js` | remplir les hôtes du cadre 16/9 | tout y est atteint par `data-*` depuis `#board`, jamais par une imbrication |
| `chrome.js` | ce qui vit **hors** du cadre : bandeau du haut, ligne d'attente, boîte d'erreur, résumé §15.4 | le cadre a un ratio à tenir ; le chrome n'en a pas, et les deux ne se relisent pas ensemble |
| `loop.js` | la boucle de pas, l'arrêt sur frontière de tour, le garde de ré-entrance | c'est le module où la tentation de décider est la plus forte : l'isoler rend visible qu'il ne lit que `projection.advance` |
| `main.js` | le point d'entrée : les routes lues dans les `data-*`, le câblage, `[data-driving]` | un seul point d'entrée, et aucune façon d'en ajouter un « en passant » |

**`hand.js` est réutilisé tel quel** — `PlayerHand` et `fanPositions()`. Il ne connaît ni Riftbound,
ni les règles, ni le plateau : il reçoit des données opaques et une fonction qui sait en rendre une,
et il pose `--x/--y/--rot/--z` que `rb-bd-hand.css` compose. Il ne décide rien, il place. Il cesse
donc d'être orphelin. **`keys.js` reste orphelin** : la tranche 1 n'a aucun raccourci.

### Ce qui a été constaté

- **Le thème atténue TOUT le plateau en état Closed ou Showdown**, et c'est structurel :
  `theme-neon-rift.css` ne connaît `[data-playable]` que sous sa **forme négative**
  (`.rb-bd[data-state$="closed"] .rb-bd__face:not([data-playable]) { opacity: .42 }`), et la
  tranche 1 ne pose jamais cette marque. En Neutral Open — l'immense majorité d'une partie — rien
  ne se voit ; dès qu'un sort tient la Chain, les soixante faces du cadre passent à 42 %.
  **Aucun contournement n'a été écrit** : la marque positive est une remontée au design que
  `.agent/plateau.md` porte déjà, et la poser ici demanderait de lire `legalActions`. Les deux
  mains n'en souffrent pas — elles sont hors de `.rb-bd`, ce que `.agent/plateau.md` nomme aussi.
- **Une grande main recouvre le bandeau du haut, et plus rien ne la range.** L'éventail est un
  overlay `position: fixed` ; à vingt cartes (une fin de partie par Burn Out), il déborde sur la
  turnbar. C'était la barre d'espace qui répondait à ça, et elle vit dans `keys.js`, hors périmètre.
  Constaté à l'écran, non contourné.
- **`projection` ne décrit pas les Battlefields du tout** — ni le champ, ni sa garnison, ni son
  contrôleur. C'est la **seule** lecture de `state` du dossier (`state.battlefields`), et le choix
  était entre elle et des bandes vides, c'est-à-dire une unité qui disparaît de l'écran. Ce n'est
  pas une fuite (107.1.d en fait une zone publique) mais une dépendance, et son correctif est déjà
  nommé dans la roadmap : `projection.battlefields`.
- **Tout le reste du plateau sort de `projection`**, y compris ce que l'écran précédent lisait
  encore dans `state` : les piles (`mainDeckCount`, `runeDeckCount`, `trashCount`), la Legend, le
  Chosen Champion, les points, le joueur du tour (`projection.turn.player`). `state.players` n'est
  plus lu du tout.
- **Le bouton de tri des runes reste inerte**, comme le retour arrière : trier est un geste de
  lecture, mais c'est un geste, et la tranche 1 n'en offre aucun. Les deux compteurs de la case,
  eux, sont rendus.
- **Les hôtes du HTML n'ont posé aucune difficulté** : pas une balise n'a eu besoin de changer pour
  la tranche 1. Le seul changement de gabarit est la suppression ci-dessous, qui est une décision et
  non un ajustement.

### La suppression du compteur de Rune Pool (décision Raulnet, 2026-08-16)

`.rb-bd__res` — le bloc `energy` / `power` ancré au bord extérieur de chaque BoardPlayer — est jugé
**« inutile et faux »** et **retiré du gabarit**, avec les deux surcharges de position qui
l'accompagnaient dans `app.css`. Le motif : il annonçait un **total** de réservoir (166.2) là où ce
qui se lit sur un plateau est **d'où** la ressource vient.

La lecture des ressources est donc, désormais et **uniquement**, la case des compteurs qui suit le
deck de runes (`_slot_rune_counters`) :

| Ce qu'il compte | Ce que ça vaut | Règle |
|---|---|---|
| les runes **couchées** sur le total | l'Energy produite | 164.2.a, 415.1.a |
| les runes **recyclées**, par domaine | le Power produit, et de quelle couleur | 164.2.b, 416 |

Le second est par **domaine** et jamais en total : 103.1.b.2 fait de l'identité de domaine du deck
celle de son Champion Legend, un deck en porte le plus souvent deux, et « trois runes recyclées »
répondrait à une question que personne ne pose — c'est *lequel* qui change ce qu'on peut payer.

Le thème garde ses règles `.rb-bd__res` : il ne se modifie jamais, et elles ne coûtent rien tant que
rien ne porte la classe. Un test de page tient les deux moitiés ensemble — l'absence du bloc **et**
la présence de ce qui le remplace : vérifier l'absence seule laisserait passer un écran qui ne dit
plus rien des ressources.

### Les tests, et les mesures

Tous mesurés dans cette session, dans les conteneurs.

| Cible | Avant | Après |
|---|---|---|
| `make js-check` | vert | vert (7 fichiers de plus) |
| `make js-test` | 15 tests | **44 tests**, ~70 ms |
| `make js-e2e` | 5 tests / 13 s | **7 tests / 7 min 30** |
| `make test` | 1 442 tests, 33 252 assertions | **1 444 tests, 33 262 assertions** |
| `make stan` / `make cs-check` | propres | propres |

**Les deux tests unitaires** portent sur ce qui n'a pas de DOM : `api.js` (le statut décide, un code
inconnu est bruyant, `Object.hasOwn` ferme la table, une seule Command en vol, le canal se rouvre
après une panne) et `translate.js` (la frontière des initiales est **lue** et non recopiée, un
`kind` inconnu est signalé **et** affiché, `data-state` en deux mots, `null` n'est pas `false`).

**Les deux parcours e2e** se répondent : une partie **CPU contre CPU** (zéro siège humain, valide —
`.agent/routing.md`) qui se déroule entièrement au bouton, et une partie avec un **humain au siège
0** qui s'arrête sur la 117 et où **rien n'est cliquable**.

**Le parcours long est mesuré plutôt que subi** : `45 relances, jusqu'à T46, en 425,8 s`, soit
~600 pas à ~0,7 s le pas, reproductible à la graine près (423,1 s au passage précédent). L'essentiel
est le serveur, pas le navigateur : la boucle demande **deux** requêtes par pas, et c'est le prix de
l'invariant « `GET /state` est le seul chemin par lequel un état atteint l'écran » — la réponse
d'`advance` ne porte pas les Battlefields, donc s'en servir donnerait deux sérialisations du même
plateau dont une seule serait éprouvée. Le plafond du parcours est posé à quinze minutes, un peu
plus du double du mesuré.

**Le rouge est vérifié sur deux défauts construits**, et sur les deux étages à la fois :

| Défaut | Ce qui rougit |
|---|---|
| l'initiale déborde d'un rang (`index <= named`) | `make js-test` (2 tests) **et** `make js-e2e` (`Main` rendu `M`) |
| la ligne d'attente perd sa règle (`rule = null`) | `make js-e2e` (la puce `117` n'existe plus) |

### Ce que la tranche n'a pas eu à écrire, et qui vaut d'être noté

`[data-driving]` est le seul attribut neuf de la tranche, posé par `main.js` sur l'hôte du bandeau
tant que la boucle demande des pas. Ce n'est pas un état du **jeu** — le moteur ne sait pas qu'un
navigateur anime ses pas — mais un état de la **vue**, et il rend observable une chose qui ne
l'était pas. Il sert au parcours e2e à ne pas cliquer entre deux pas, et il servira au design le
jour où `.rb-bd__waiting` (§12.9) aura un producteur.

Aucun CSS n'a été ajouté ni modifié, sauf la suppression des deux surcharges du Rune Pool.

---

## Tranche 2 — livrée (2026-08-16)

### Ce que le module fait

Un module, `public/js/session/mulligan.js`, branché depuis `main.js` sur le **même flux d'état** que
le reste — une seule source de rendu, après chaque état reçu, jamais un événement à lui.

1. **Ouvrir** la modale de §12.11 quand `projection.awaiting.kind === 'mulligan'` **et** que
   `awaiting.seat === projection.viewerSeat`. Les deux, ou rien : le `kind` dit *quoi*, le siège dit
   *à qui*, et `viewerSeat` est **servi** par le serveur plutôt que deviné — une déduction qui marche
   par coïncidence (« le seul siège dont `hand` n'est pas nul ») casse quand le masquage bouge.
2. **Rendre** la main de la 116, la graine, le rail des huit étapes de la mise en place, et le texte
   qui dit ce qui arrive aux écartées : **Recyclées au fond du deck** (117.3, 416.1, 416.5), jamais
   défaussées. Un libellé « défaussées » ferait croire à une perte et changerait la décision.
3. **Marquer / démarquer** au clic, `aria-pressed` sur chaque carte, **sans aucun plafond**.
4. **Envoyer** — « Garder cette main » → `declared:none`, « Mulligan de N » → `declared:{positions
   triées}` — par `api.js`, avec le `seq` de l'état sous les yeux.
5. **Afficher le refus** : `422` → code fermé + phrase + règle **dans la modale**, qui reste ouverte
   avec ses marques ; `409` → resynchronisation silencieuse ; `2xx` → la boucle de pas repart et
   c'est `render()` qui referme, parce que la projection n'attend plus ce siège.

### Ce qu'il ne fait pas — et c'est le critère de recette

- **Il ne lit pas `legalActions`.** Pas une ligne du dossier ne le nomme, ce qu'un `git grep` dit.
- **Il n'applique aucun plafond.** 117.1 (« up to two ») est une règle, donc elle est au moteur.
  Trois cartes se marquent, le compteur affiche `3 / 2`, l'envoi part, et le `422` s'affiche.
- **Il ne repeint pas le plateau.** La réponse de `POST /action` porte pourtant une projection
  complète ; s'en servir donnerait deux sérialisations du même plateau dont une seule serait
  éprouvée. `GET /state` reste le seul chemin.
- **Il n'écrit aucun `keydown`.** Ce sont des `<button>` : Entrée et Espace les activent déjà, et un
  gestionnaire par-dessus ferait partir le geste **deux fois**.
- **Aucune ligne de `src/`**, aucun CSS neuf. Le gabarit a changé de deux commentaires.

### Ce qui a été constaté

- **`awaiting` porte `min` et `max`, et personne ne les avait jamais lus.** La projection les sert
  depuis que la 117 a un producteur (`min: 0`, `max: MulliganDecision::MAX_SET_ASIDE`). Le compteur
  « n / 2 » vient donc du **moteur** et non d'une constante du navigateur : imprimer le nombre que
  le moteur annonce n'est pas appliquer la règle, c'est la citer. C'est ce qui a permis de retirer
  la constante `MAX_SET_ASIDE` de l'ancien module sans perdre l'information à l'écran. Un `max`
  absent fait tomber le compteur sur le seul compte — un aveu, pas un `2` inventé.
- **La boîte d'erreur du gabarit est INATTEIGNABLE sous cette modale.** `.rb-setup` est un
  `position: fixed; inset: 0; z-index: 1080` : un `422` écrit dans `[data-board-error]` serait un
  refus que personne ne peut lire. Le module a donc sa propre boîte, dans le panneau, avec la même
  composition que celle du chrome (phrase, code entre crochets, règle). Constaté en montant la
  tranche, pas prévu.
- **`detail` et `actionId` ne répondent pas à la même question**, et le premier passage du parcours
  l'a montré en rougissant : `session_decisions.detail.setAside` porte des **identifiants de
  corpus** (`ogn-103-298`), `actionId` des **positions** (`declared:0,1`). Les deux sont justes —
  « sur quoi ça portait » et « qu'a-t-il choisi » — et une position ne dit plus rien du premier une
  fois la main repiochée.
- **La main d'ouverture fait QUATRE cartes, pas sept** (116, « players each draw 4 »). C'est ce
  chiffre qui décide du reste : 117.1 ouvre onze décisions sur quatre cartes (un keep, quatre
  singletons, six paires), ce que `RiftboundMulliganActions::forHandSize()` énumère.
- **Un refus est une ligne de journal comme une autre**, et le parcours le vérifie : la tentative à
  trois cartes laisse `outcome: refused`, `refusedCode: action_not_offered`, `rule: 117.1`. Le
  journal raconte donc ce qui a échoué, pas seulement ce qui a réussi.
- **`settle()` seul ne suffit pas après un geste**, et c'est un piège de parcours plutôt qu'un
  défaut de l'écran : il attend `[data-turn-actions]:not([data-driving])` et passe *immédiatement*
  tant que la boucle n'a pas eu le temps de se marquer. `openAndKeep()` attend donc que la ligne
  d'attente cesse de dire `mulligan` — le siège d'en face doit encore la sienne, et c'est
  `POST /advance` qui la lui fait faire.
- **`composer` a remplacé `chercher`, et c'est un renversement assumé.** L'ancien module cherchait
  son action dans `legalActions` sous une bonne raison (ne pas s'accorder à la main avec le
  serveur) ; mais chercher, c'est **filtrer** — le bouton s'éteignait dès que la sélection sortait
  de l'énumération, donc le refus du moteur n'était jamais atteint et 117.1 finissait appliquée dans
  le navigateur par la bande. Le front compose et envoie ; le moteur accepte ou refuse en nommant sa
  règle.
- **Le parcours du squelette a dû être AMENDÉ**, et l'amendement est une mesure : il affirmait
  « rien n'est cliquable » pour un siège humain, ce qui a cessé d'être vrai. Ce qui reste vrai — et
  qui était l'énoncé réel — est que le **plateau** n'offre rien : pas de `[data-playable]`, aucune
  action de jeu dans le cadre.

### Les tests, et les mesures

Tous mesurés dans cette session, dans les conteneurs.

| Cible | Avant (tranche 1) | Après |
|---|---|---|
| `make js-check` | vert | vert (1 fichier de plus) |
| `make js-test` | 44 tests | **55 tests**, ~66 ms |
| `make js-e2e` | 7 tests / 7 min 30 | **9 tests / 7 min 40** (le mulligan coûte 13 s) |
| `make test` | 1 444 tests, 33 262 assertions | **1 445 tests, 33 266 assertions** |
| `make cs-check` | propre | propre |

Le test unitaire porte sur les deux fonctions **pures** : `declaredId()` (la grammaire du moteur, le
tri croissant, la déduplication, le refus bruyant d'une position non entière, et l'absence de
plafond) et `mulliganTarget()` (à qui la modale s'adresse, et le refus d'ouvrir pour un autre siège,
pour un spectateur, ou sur une autre attente). Le parcours e2e joue **deux parties réelles** : celle
qui se fait refuser trois cartes puis en écarte deux, et celle qui garde sa main.

**Le rouge est vérifié sur deux défauts construits**, et chacun rougit à l'étage qui doit le voir :

| Défaut | Ce qui rougit |
|---|---|
| un plafond de deux réintroduit dans le marquage (`if (this.aside.size < 2)`) | `make js-e2e` seul — le compteur reste `2 / 2` et le refus n'est jamais atteint. `js-test` reste vert, ce qui est exact : la fonction pure n'est pas en cause, et c'est pourquoi le parcours existe |
| `declaredId([])` rend `declared:` au lieu de `declared:none` | `make js-test` (1 test) **et** `make js-e2e` (« Garder » ne franchit plus la 117) |

### Ce que la tranche n'a pas eu à écrire

Le HTML et le CSS, exactement comme la tranche 1 : pas une balise du gabarit n'a eu besoin de
changer — seulement deux commentaires, qui annonçaient un hôte inerte. Les classes de §12.11
(`.rb-setup`, `.rb-steps`, `.rb-hand__card`, `.rb-seed`, `.rb-mull__count`) sont celles du thème, et
la surcharge `.rb-setup .rb-hand__card { margin-inline: 0 }` d'`app.css` — écrite le 2026-08-14
contre une collision de noms **interne au thème** — fait toujours son travail. Le parcours le
constate désormais par une mesure de géométrie plutôt que par confiance : une carte de la modale
fait plus de 100 px de large.

---

## Hors tranche — l'équilibre haut/bas du cadre, et le retour de F10 (2026-08-16)

Deux demandes de Raulnet arrivées entre la tranche 2 et la 3, sans rapport avec le Mulligan et
livrées à part. Elles ne sont pas une tranche : elles réparent une **géométrie** et un **raccourci**,
et aucune des deux ne touche à ce que le front décide (rien).

### L'épaisseur sous le plateau

Le cadre 16/9 touchait le bas de la fenêtre pendant que le haut portait le bandeau : l'écran
penchait. Il lui faut la même épaisseur en dessous, et c'est ce que réservent **deux** lignes
d'`app.css` qui se lisent ensemble — `--bd-chrome: calc(2 * var(--app-chrome))` sur `#board` (sinon
le cadre garde sa hauteur et l'épaisseur du bas déborde de la fenêtre) et `padding-bottom` sur
`body:has(#board)`.

**C'est un `padding` sur `body` et pas une marge sur le cadre**, et ce n'est pas une préférence : la
marge basse du dernier enfant du flux se **fusionne** avec celle de son parent et ne réserve rien —
mesuré. `:has()` garde le rembourrage sur la seule page qui porte un plateau plutôt que d'en donner
un à tout le site.

**Mesuré en 1600×900** : au-dessus du cadre 49 px, en dessous 7 px avant, **63 px après**. Le résidu
de 14 px est expliqué et il ne se corrige pas ici : `--app-chrome` vaut 56 px — un **budget**, écrit
une fois pour les trois composants qui en dépendent — et le bandeau se rend en 49, donc 7 px de mou
tombent en bas. La hauteur du document ne bouge pas d'un pixel : le cadre perd 56 px, le
rembourrage en rend 56.

### F10

**Il ne faisait plus rien depuis la suppression du 2026-08-16**, constaté par Raulnet : la bascule
vivait dans `session-play.js`. Elle revient dans `public/js/session/chrome-toggle.js` — quatre lignes
qui basculent `body.is-chrome-hidden`, donc du **rendu pur** : aucun état de partie lu, rien
d'envoyé. `keys.js` est **réemployé et non réécrit** (c'est lui qui porte la garde de saisie et le
`preventDefault` de la touche du menu du navigateur) et cesse d'être orphelin. La barre d'espace,
elle, reste dehors : elle rangeait les mains, et ce geste-là n'a pas encore de tranche.

Une seule variable commande les deux épaisseurs, donc F10 les replie **d'un seul geste** — vérifié :
le cadre passe de 788 à 882 px et remonte à `y = 0`, puis revient exactement. La croissance est
bornée par la **largeur** (`--bd-h` est un `min()`), d'où un parcours qui éprouve « ça grandit et le
bandeau ne prend plus de place » plutôt qu'un nombre de pixels.

**Un défaut trouvé en le remettant** : `main.js` écoutait `transitionend` sur `height` pour replacer
les mains, alors qu'`app.css` anime `max-height` — délibérément, une propriété transitionnée dont la
valeur de départ vient d'un `var()` ne s'amorce pas. L'événement n'arrivait donc jamais. Corrigé.

### Ce qui le tient

Un dixième parcours e2e, dans `session-skeleton.spec.js` : il mesure l'équilibre (l'épaisseur du bas
est **au moins** celle du haut — l'énoncé lui-même, vrai à tout viewport), puis F10 aller-retour. Le
rouge est vérifié sur deux défauts construits : `--bd-chrome` ramené à un seul chrome (le bas retombe
à 7 px), et `bindChromeToggle()` débranché (la classe n'est jamais posée).

---

## Tranche 1 — correctif : le rendu de la main est STABLE (2026-08-16)

**Défaut constaté en navigateur par Raulnet** : à chaque changement d'état — donc cinq fois entre
l'Awaken Phase et la Main Phase (315.1 à 315.4), et une fois par pas de la boucle d'`advance` —
l'éventail se **redéployait**. Une carte présente depuis dix états était, à l'écran, une carte qui
venait d'arriver.

### La cause, qui n'est pas celle qu'on suppose

Ce n'est pas une animation d'entrée : aucun `@keyframes` ne touche une carte de main. C'est la
**reconstruction** — `PlayerHand.render()` faisait `root.textContent = ''` et recréait tous les
nœuds — combinée à une subtilité qui vaut d'être écrite. Un nœud fraîchement inséré ne transitionne
pas, il n'a pas d'état « avant ». Mais `layout()` appelle `getComputedStyle()` **après**
l'insertion, ce qui force un calcul de style : les cartes acquièrent alors leur transform par défaut
(`--x` absent, donc toutes empilées au centre), et l'écriture des variables qui suit devient un vrai
changement, donc une transition. **Le redéploiement était la conséquence d'une mesure, pas d'une
règle de style.**

### Le correctif

`render()` **réconcilie** au lieu de reconstruire. Les nœuds sont clefés (`keyOf`, une option neuve
de `PlayerHand`), ceux qui restent sont gardés **tels quels**, les partis détachés, les arrivants
créés, et l'ordre du document remis d'aplomb — mais **seulement quand il le faut** : `insertBefore`
sur un nœud déjà placé le détache et le réinsère, ce qui relancerait les transitions qu'on vient de
supprimer.

La clef vient du module qui connaît le jeu et pas du composant générique : `board.js` rend
`instanceId` pour une carte décrite (un exemplaire, pas une carte — deux copies de la même carte en
main sont deux objets), et le **rang** pour un dos. Le rang n'est pas un repli : deux cartes face
cachée sont interchangeables (108.7, 128 — la projection ne sert qu'un compte), donc passer de
quatre à cinq dos doit garder quatre nœuds et en ajouter un, ce qui est exactement ce qu'il produit.

Les trois comportements obtenus sont ceux qu'on voulait : une carte qui reste ne rejoue rien (et
**glisse** vers sa nouvelle place si l'éventail change de forme, ce qui décrit ce qui s'est passé) ;
une carte qui **arrive** joue son entrée, par le mécanisme ci-dessus, étant le seul nœud neuf ; une
carte qui **part** disparaît.

### Les autres zones : vérifié, et non concerné

`board.js` reconstruit aussi la piste de score, les battlefields, les garnisons, les piles, la Base
et les runes à chaque état. **Aucune de ces zones ne rejoue quoi que ce soit**, et c'est mesuré
plutôt que supposé : un balayage des cinq feuilles `rb-bd-*.css`, d'`app.css` et du thème ne trouve
ni `animation` ni `transition` sur `.rb-bd__face`, `.rb-bd__slot` ou `.rb-bd__strip`. Les deux
seules animations du plateau n'ont pas de producteur dans cette tranche — `.rb-bd__waiting` (§12.9,
aucun producteur) et `.rb-bd[data-emphasis] .rb-bd__strip` (l'attribut n'est jamais posé) — et
`rb-step-in` de `rb-bd-chain.css` est conditionnée à `.rb-bd-turn[data-step]`, que rien n'écrit.
La main était donc le seul composant animé, et le seul à corriger.

**Ce qui reste vrai et qui est nommé sans être corrigé** : `main.js` re-rend **tout** le plateau à
chaque état, et rien ne l'oblige. Ça ne produit aucun rejeu visible (ci-dessus) mais ça recrée une
soixantaine d'`<img>` par pas, donc autant de décodages. Ce n'est pas un défaut mesuré, et la
réponse — si elle vient un jour — est la même que celle-ci : clefer et réconcilier, zone par zone,
avec le geste qui en a besoin.

### Ce qui le tient

`reconcileKeys()` est une fonction **pure** (deux listes de clefs entrent, `{kept, added, removed}`
sort), donc `make js-test` la tient : neuf cas, dont celui qui compte — une main **inchangée** ne
fait bouger aucun nœud, ce qui est littéralement le défaut d'origine. `kept` est nommé bien que le
rendu n'en fasse rien : c'est la garantie de la tranche, et c'est ce qu'un test doit constater.

Le parcours e2e éprouve l'autre moitié, celle qui a un DOM : on marque un nœud de main d'une
propriété que rien ne sérialise, on joue un tour entier, et on vérifie qu'il est encore là. **La
preuve est l'identité du nœud et pas l'absence d'animation** — compter les transitions ne dirait
rien, puisque l'éventail change bel et bien de forme quand une carte est piochée et que les cartes
gardées doivent alors glisser.

| Cible | Avant | Après |
|---|---|---|
| `make js-test` | 55 tests | **64 tests**, ~80 ms |
| `make js-e2e` | 10 tests / 7 min 55 | **11 tests / 8 min 15** |

**Rouge vérifié** en remettant `root.textContent = ''` en tête de `render()` : le parcours tombe sur
« le nœud de la première carte a été recréé », et il est vert sans.

---

## Tranche 3 — livrée (2026-08-16)

### Un seul geste, et c'est une décision de règle

**« Passer » et « finir le tour » sont le même mot** (décision Raulnet). 305 : passer termine « the
current phase or step of the turn » ; or la Main Phase est la **seule** position du tour qui attende
un joueur (410.1), donc la passer finit le tour pour de bon — l'Ending Phase et le changement de
main (316.5) se déroulent sans que personne soit consulté. Il n'y avait donc pas deux gestes à
offrir, et en offrir deux aurait fait chercher la différence entre eux.

Un module, `public/js/session/turn.js`, branché depuis `main.js` sur le **même flux d'état** que le
reste — une seule source de rendu, après chaque état reçu, jamais un événement à lui.

1. **Rendre un bouton**, `[data-end-turn]`, dans la zone d'action du bandeau (`.rb-bd-turn`). Il est
   **toujours présent** (UX §41 : l'action qui permet de continuer est toujours au même endroit),
   **actif** quand `awaiting.kind === 'discretionary'` et `awaiting.seat === viewerSeat`, **éteint**
   sinon.
2. **Dire pourquoi** quand il est éteint : son `title` est **la ligne d'attente elle-même**, avec sa
   règle entre parenthèses — « attend CPU — mulligan (117) ». Offert, il porte la 305 au survol.
3. **Envoyer** au clic `{seq, actionId: 'pass'}` sur `POST /api/sessions/{id}/action`, par le canal
   d'`api.js` — donc derrière le même garde du double envoi que la boucle et la modale.
4. **Afficher le refus** : `422` → code fermé + phrase + règle dans la boîte du gabarit
   (`[data-board-error]`, atteignable ici puisque aucune modale ne la recouvre) ; `409` →
   resynchronisation silencieuse ; `2xx` → la boucle de pas repart et c'est `render()` qui redessine.

### Ce qu'il ne fait pas — et c'est le critère de recette

- **Il ne lit pas `legalActions`.** Pas une ligne du dossier ne le nomme, ce qu'un `git grep` dit.
- **Il n'envoie ni `chain:pass_priority` ni `showdown:pass_focus`.** Ce sont deux AUTRES passes
  (339, 347.2) et deux autres tranches (5 et 6) ; une attente `reaction` ou `showdown` **éteint** ce
  bouton et n'offre rien d'autre. Un test unitaire tient les deux cas, parce que les confondre serait
  une faute de règle — une passe de Priority pendant un Showdown ne le ferme pas.
- **Il ne repeint pas le plateau.** `GET /state` reste le seul chemin par lequel un état atteint
  l'écran, comme pour le Mulligan et pour la boucle.
- **Il n'écrit aucun `keydown`.** C'est un `<button>` : Entrée et Espace l'activent déjà, et un
  gestionnaire par-dessus ferait partir le geste **deux fois**. Un parcours e2e compte les lignes de
  journal pour le vérifier, plutôt que de le supposer.
- **Aucune ligne de `src/`, aucun CSS neuf, aucune balise de gabarit changée.**

### Éteindre un bouton n'est pas décider d'une légalité

C'est le seul point de la tranche qui méritait qu'on s'y arrête, parce qu'un bouton désactivé
ressemble à une légalité calculée à l'écran. C'est l'inverse : la condition n'est pas « ce geste
est-il légal ? » mais « **le serveur dit-il qu'il attend ce siège ?** », elle se lit dans
`projection.awaiting` mot pour mot, et le front n'ouvre ni le coût, ni la phase, ni la Chain pour la
former. La tranche 1 rend déjà `awaiting` en toutes lettres ; ce bouton le rend une seconde fois,
sous la forme d'une affordance — et le parcours e2e le constate en comparant le `title` du bouton au
**texte** de la ligne d'attente, parenthèses ôtées : ils sont identiques caractère pour caractère.

Le refus reste atteignable par le chemin qui compte. Si l'attente et l'offre venaient à diverger, le
clic part et le `422` s'affiche — ce que la vérification du rouge ci-dessous montre pour de bon.

### Ce qui a été constaté

- **Le nom d'un siège avait un quatrième lecteur, et il est monté d'un étage.** `chrome.js` portait
  un `nameOf()` privé pour trois usages (le bandeau, l'étiquette du siège, le résumé) ; le titre du
  bouton éteint en est le quatrième, et il vit dans un autre module. `seatName()` est donc passée
  dans `translate.js` — deux replis recopiés auraient fini par nommer le même siège de deux façons
  dans deux phrases qui décrivent le même moment.
- **Le bouton partage son hôte avec la ligne d'attente, qui remplace ses enfants.** `turn.render()`
  est donc appelée **après** `chrome.awaiting()`, aux deux endroits où celle-ci l'est (le rendu d'un
  état, et l'arrêt de la boucle). Le nœud est créé **une fois** et ré-attaché, ce qui rend la méthode
  idempotente et évite le nœud neuf sous le curseur que le correctif de la main avait appris à
  éviter. **Le focus, lui, ne survit pas au remplacement** : c'est nommé et non corrigé — le bouton
  reste atteignable au Tab, et entre deux tours il est de toute façon éteint.
- **Le libellé est en FRANÇAIS, et c'est un écart assumé.** L'ancien bandeau écrivait `End Turn` au
  nom de RFT-UX-015 (« les termes du jeu en anglais, la phrase qui les entoure en français »). La
  règle vaut toujours et ne s'applique pas ici : le règlement ne connaît pas de terme « End Turn »,
  il dit *pass* (305). « Fin de tour » ne remplace donc aucun terme de jeu par du vocabulaire de
  moteur, et le reste du chrome repris est déjà en français (« Tour suivant », « Garder cette main »).
- **Le premier joueur est tiré au sort (115), donc le parcours ne peut pas supposer qu'il ouvre.**
  Le siège humain joue le premier une fois sur deux ; le repère est le bouton lui-même — « il est
  offert » est exactement l'état cherché —, ce qui garde le parcours indépendant de la graine.
- **La boîte d'erreur du gabarit est bien atteignable ici**, contrairement à celle du Mulligan que
  `.rb-setup` recouvrait : mesuré en construisant le défaut, le `422` s'y affiche avec son code
  fermé. Le module n'a donc pas eu besoin d'une boîte à lui.

### Les tests, et les mesures

Tous mesurés dans cette session, dans les conteneurs.

| Cible | Avant (tranche 1 + correctif) | Après |
|---|---|---|
| `make js-check` | vert | vert (1 fichier de plus) |
| `make js-test` | 64 tests | **73 tests**, ~71 ms |
| `make js-e2e` | 11 tests | **13 tests**, +51 s |

**Le coût des deux parcours est mesuré à part, et c'est le seul chiffre qui soit imputable à cette
tranche** : 32,9 s et 18,6 s. Le TOTAL du fichier, lui, est relevé à 9 min 50 dans cette session
contre 8 min 15 auparavant, et l'écart n'est **pas** la tranche : le parcours long a tourné pendant
qu'un second passage Playwright occupait la même base de dev (461,1 s pour ses 45 relances contre
423 s mesurées seul, même graine, même nombre de relances, même tour d'arrivée T46). Le dire vaut
mieux que publier une régression qui n'en est pas une.

`make test` est vert — **1 450 tests, 33 288 assertions** — et ce chiffre n'est pas non plus le
nôtre : cette tranche n'ajoute aucun test PHP, et l'arbre portait au même moment le travail d'une
autre tranche (le passage du bloc « session » derrière l'authentification). Il est relevé comme un
constat de non-régression, pas comme une mesure de ce qui est livré ici.

Le test unitaire porte sur la fonction **pure** `endTurnControl()` et sur l'identifiant : la
condition d'offre (les deux moitiés, `kind` et siège), le titre du bouton éteint, le repli d'un
siège que la projection ne nomme pas, `none` qui n'invente aucun siège, et les deux autres passes qui
l'éteignent. Le parcours e2e joue **deux parties réelles** : celle qui finit un tour au clic et
revient à une Main Phase un tour plus loin, et celle qui le fait à la touche Entrée.

**Le rouge est vérifié sur deux défauts construits**, et chacun rougit à l'étage qui doit le voir :

| Défaut | Ce qui rougit |
|---|---|
| l'identifiant devient `end_turn` au lieu de `pass` | `make js-test` (1 test) **et** `make js-e2e` — et le parcours montre au passage que le `422` s'affiche bel et bien : `[action_not_offered]` apparaît dans `[data-board-error]`, le tour ne finit pas, « Tour suivant » n'arrive jamais |
| la condition de siège est retirée (`awaiting.seat === viewerSeat`) | `make js-test` (1 test) — le bouton s'offrirait pendant la Main Phase d'en face |

### Ce que la tranche n'a pas eu à écrire

Le HTML et le CSS, comme les deux précédentes : `.rb-bd-turn` habille déjà ses boutons et le thème
fait de `--rb-primary` l'accent d'action, donc les classes de l'ancien bandeau (`btn btn-primary
btn-sm`) suffisent. Pas une balise du gabarit n'a changé.

**La puce `.rb-ruleref` n'est pas revenue sur ce bouton**, et c'est la décision de Raulnet reprise de
l'ancien bandeau (`#sans-puce`) : la puce reste là où le MOMENT se discute, et « quand ai-je le droit
de finir mon tour ? » est une question que le libellé ferme. Le numéro reste au survol.

---

## Tranche 4 — livrée (2026-08-16)

### Les quatre gestes, décidés par Raulnet

C'est le premier geste de cet écran qui touche une **ressource**, donc celui sur lequel le paiement
de la tranche 5 s'appuiera : un joueur qui joue une carte tapera ses runes lui-même.

164.2 donne deux capacités à toute rune de base **sans les imprimer** — l'épuiser pour 1 Energy
(164.2.a), la recycler pour 1 Power de son domaine (164.2.b, 164.2.b.1). Ce sont des capacités
`[Add]`, donc elles se résolvent dès leur finalisation et n'ouvrent **aucune fenêtre** (429.2,
429.2.a, 400.2, 337.2) : c'est ce qui permet à ce geste d'exister avant que la Chain ait un rendu.

| Geste | Ce qu'il envoie |
|---|---|
| clic gauche / Entrée / Espace sur une rune **prête** de la Base du spectateur | `add:exhaust:{rune}` |
| le même sur une rune **couchée** | `add:ready:{rune}` |
| clic droit / touche Menu contextuel sur une rune | `add:recycle:{rune}` |
| clic gauche / Entrée sur l'**icône de domaine** des recyclées | `add:takeback:{flottante de ce domaine}` |

Les deux dernières lignes de ce tableau sont des **annulations**, et aucune règle ne les autorise :
315.1.b redresse à l'Awaken Phase, rien n'un-Recycle quoi que ce soit. Elles existent parce qu'un
écran a des clics et qu'un clic peut être une erreur, et le moteur les borne à ce que la rune a
produit et qui doit être encore intact (`AddAbilities` `#undo`). Le front n'en sait rien : il
envoie, le moteur tranche.

Un module, `public/js/session/runes.js`, branché depuis `main.js` sur le **même flux d'état** que le
reste — une seule source de rendu, après chaque état reçu, jamais un événement à lui.

### Ce qu'il ne fait pas — et c'est le critère de recette

- **Il ne lit pas `legalActions`.** Pas une ligne du dossier ne le nomme, ce qu'un `git grep` dit.
  L'ancien écran y *cherchait* son action, ce qui revenait à filtrer : une rune que le serveur
  n'offrait pas ne partait pas, donc le refus n'était jamais atteint. Ici l'identifiant est
  **composé** dans la grammaire du moteur (`RiftboundTurnActions::actionId()`).
- **Il ne regarde ni la phase, ni le tour, ni qui a la main.** Un geste hors de son tour part, et
  revient en `422` dans la boîte du plateau. C'est le seul endroit où le joueur apprend *pourquoi*,
  et l'éteindre aurait été la 316.5.b appliquée dans le navigateur par la bande.
- **Il ne touche pas les runes d'en face**, et ce n'est pas une règle mais un **rendu** : la Base de
  l'adversaire n'a aucune attente pour le spectateur, et `viewerSeat` est SERVI par le serveur.
- **Il ne touche pas les flottantes**, pour la même raison : la projection les sert dans une liste
  séparée de la Base, donc « celle-ci n'est plus sur le plateau » est un fait servi et non la
  416.1.b que le navigateur aurait tirée.
- **Il ne repeint pas le plateau.** `GET /state` reste le seul chemin.
- **Aucune ligne de `src/`.**

### Nommé et non fait : les permanents à `[Add]`

`Seal of Discord` est un **Gear** qui lit `[E]: [Reaction] — [Add] [Chaos]`, et 27 cartes du corpus
portent cette forme : même règle (429.2), même grammaire (`add:exhaust:{id}`), et le serveur les
liste déjà — `RiftboundBaseView` range dans `adds` les runes **et** les permanents. Ce qui manque
n'est donc pas le moteur mais la décision d'affichage : ils vivent dans la case Base et pas dans la
rangée des runes, un `[Add]` de Gear n'a pas de Recycle, et leur donner le clic gauche sans leur
donner leur propre lecture de ressource ferait deux gestes qui se ressemblent pour deux choses
différentes.

### Ce qui a été constaté

- **Une rune recyclée doit se VOIR, et le thème n'avait rien pour ça.** Les deux compteurs de la
  case comptent les flottantes **des deux côtés de la barre** (défaut relevé en jouant le
  2026-08-14 : recycler une rune déjà épuisée retirait son exemplaire des deux termes et le
  compteur retombait à zéro alors que son Energy était encore dans le pool). Un dénominateur qui
  compte une carte que l'écran ne montre nulle part est un nombre que rien n'explique — et un clic
  droit paraissait faire disparaître une rune. Elle est donc dessinée à sa place, atténuée et
  tiretée : **trois déclarations** dans `rb-bd-runes.css`, reprenant le `0.42` que le thème donne
  déjà à toute carte hors d'atteinte. À remonter au design.
- **`has-floating` n'est PAS reposée, et c'est délibéré.** L'ancien écran allumait le deck de runes
  quand une flottante y dormait, parce qu'un clic droit dessus la reprenait. Ce geste n'est pas
  dans la table de Raulnet ; allumer une case dont le clic ne fait rien serait une promesse que
  l'écran ne tient pas. Les deux règles CSS restent, sans balise à peindre, et le disent.
- **Le curseur du plateau promettait plus que l'écran ne fait.** `rb-bd-runes.css` posait
  `cursor: pointer` sur `[data-instance-id]`, c'est-à-dire toute carte des deux sièges — la Base
  d'en face comprise. Le sélecteur lit maintenant `[data-rune-gesture]`, la marque que le module
  pose sur les seules cartes qu'il écoute : le curseur ne peut plus mentir, et le jour où les Gears
  entreront, ils entreront par la marque sans que la règle bouge.
- **Le flux de cartes a dû devenir RÉCONCILIÉ, et le focus clavier est la seule raison.** Ces zones
  ne rejouent aucune animation (mesuré à la tranche 1), mais un `replaceChildren()` après chaque
  geste détache la carte qu'on vient d'activer : au clavier, on ne pourrait taper qu'une rune par
  tour. `BoardView.flow()` garde donc les nœuds par instance et ne réécrit que ce qui **bouge**
  sous une instance — `exhausted` et `floating`, que `cards.js` `#ce-qui-bouge` borne. Oublier ce
  second appel afficherait l'état d'avant le clic, sans erreur et sans trace : c'est le piège que la
  réconciliation apporte avec elle, et `hand.js` en prévenait déjà.
- **Effacer une marque DÉFOCALISE, et l'ordre du rendu a dû changer pour ça.** La passe d'affordance
  effaçait tout puis reposait ; or retirer `tabindex` d'un élément focalisé le blurre, donc le focus
  était perdu à chaque état — c'est-à-dire à chaque geste, annulant exactement ce que la
  réconciliation venait d'acheter. Elle **marque d'abord et n'efface que ce qui n'a pas été
  marqué**. Trouvé par le parcours clavier, pas par la lecture.
- **Une carte de plateau est un `<div>`, donc le `keydown` est ici NÉCESSAIRE.** C'est la seule
  tranche qui en écrit un, et ce n'est pas une contradiction avec les tranches 2 et 3 (« ce sont des
  `<button>`, ne rien écrire par-dessus ») : `role="button"` sur un `<div>` **promet** une
  activation que rien ne fournit. La touche de recyclage n'est pas choisie au goût — le geste souris
  *est* un clic droit, donc c'est la touche **Menu contextuel** (et `Shift+F10`, son synonyme), pas
  une lettre que cet écran inventerait et qui heurterait le premier champ de saisie qu'on y posera.
  Le navigateur peut dériver un `contextmenu` de cette touche **en plus** du `keydown` : c'est le
  garde du canal — une seule Command en vol — qui fait que les deux chemins ne produisent qu'un
  geste, et le parcours le compte dans le journal.
- **`runeTally()` a monté dans `runes.js`.** Le décompte « couchées sur total » est une lecture de
  ce que les deux capacités de la 164.2 ont produit, donc il appartient au module qui les joue — et
  il y est une fonction pure que `make js-test` tient, là où il était noyé dans le rendu.
- **`resumeUntilOwnMainPhase()` a monté dans `_game.js`**, pour la raison qui a fait monter
  `seatName()` dans `translate.js` à la tranche 3 : il est né dans le parcours de la 305 et il a un
  second lecteur. Deux copies auraient fini par attendre deux choses différentes sous le même nom.

### Correctif transversal — la modale de détail ne s'ouvre plus au clic (décision Raulnet)

**Défaut constaté en jouant par Raulnet le jour même** : un clic gauche sur une rune la tapait
**et** ouvrait la modale de détail de la carte par-dessus le plateau. Le parcours e2e des runes l'a
reproduit tout seul avant qu'on le corrige — il n'arrivait plus à cliquer la seconde fois, la modale
interceptant le pointeur.

La cause n'est pas dans cette tranche mais dans la **1** : `cards.js` posait `data-card-preview` sur
chaque face, et `card-modal.js` — partagé avec le catalogue et les fiches de deck — délègue depuis
`document`. Tant qu'aucun clic n'était un geste, ça se lisait comme un service ; le premier geste en
a fait un parasite.

**Sur le plateau, un clic est un geste de JEU** (les runes aujourd'hui, la main demain). La
consultation change donc de porte : **le pointeur désigne, le clavier confirme**.

1. **Le retrait est dans la fabrique et non dans `card-modal.js`**, ce qui était le second chemin
   possible : ce module est partagé, et le neutraliser « pour cette page » l'aurait fait dépendre de
   l'écran qui le charge. Une fabrique qui ne pose pas l'attribut n'a besoin de convaincre personne,
   et **les autres écrans gardent le clic, sans qu'une ligne y change**.
2. **`I` ouvre le détail** de la carte survolée ou focalisée — `session/preview.js`, `keys.js` pour
   la garde de saisie, et l'ouverture **programmatique que `card-modal.js` expose déjà**
   (`window.rbCardPreview`), jamais une seconde. `I` referme aussi, et la question de la fermeture
   est posée **avant** celle de la carte désignée : la modale ouverte couvre le plateau, donc le
   pointeur n'est plus sur aucune carte. Sans carte désignée, la touche ne fait rien.
3. **La route vient du gabarit**, et c'est le seul `data-*` du dépôt qui porte un **gabarit** d'URL :
   l'aperçu est clefé sur l'identifiant de **corpus**, connu seulement au survol, donc `path()`
   écrit `/cards/origin/__ORIGIN__/preview` et le module ne substitue que l'identifiant. L'écran
   précédent recopiait la route en JavaScript ; c'est exactement ce que `.agent/routing.md` refuse.
4. **Le rappel est un mot du bandeau** — `I · détail`, un `<span class="rb-label">` et rien d'autre,
   la phrase entière au survol. Une touche qu'on ne dit nulle part est une fonction qui n'existe pas.

**Ce que le correctif a trouvé, et qui est plus large que la tranche** : sur cette page, la modale
partagée **ne finit jamais son ouverture**. `shown.bs.modal` ne se déclenche pas, `_isTransitioning`
reste vrai plusieurs secondes après qu'elle est à l'écran, et un `transitionend` posé à la main la
débloque instantanément — mesuré. Les deux conséquences sont celles qui comptent ici : la garde de
focus de Bootstrap ne s'active pas, donc `Échap` ne trouve personne à qui parler ; et `hide()` sort
tout de suite, donc **rien ne referme**. `preview.js` retire donc `fade` de cette modale-ci
(Bootstrap n'attend alors aucune transition), le fondu restant partout ailleurs puisque ce module
n'est chargé que par la vue de partie. **La cause exacte du blocage n'est pas établie et c'est à
remonter** : la même modale s'ouvre au clic sur les écrans de deck et de carte.

### Les tests, et les mesures

Tous mesurés dans cette session, dans les conteneurs.

| Cible | Avant (tranche 3) | Après |
|---|---|---|
| `make js-check` | vert | vert (2 fichiers de plus) |
| `make js-test` | 73 tests, ~73 ms | **90 tests**, ~87 ms |
| `make js-e2e` | 13 tests | **16 tests** |
| `make test` | 1 450 tests, 33 288 assertions | inchangé (aucun test PHP ajouté) |

Les deux tests unitaires portent sur ce qui n'a pas de DOM : la composition « geste + état de la
rune → identifiant » (les quatre verbes, le refus bruyant d'un geste inconnu, la lecture stricte
d'`exhausted`), la traduction « domaine → flottante » (la première du domaine, et `null` quand il
n'y en a pas — l'icône reste alors un compteur), les deux nombres de la case des compteurs, et la
composition de l'URL d'aperçu depuis le gabarit servi.

Les deux parcours e2e des runes jouent une partie réelle : celui du **pointeur** enchaîne les quatre
gestes sur la même rune et vérifie à chaque fois le plateau **et** les deux compteurs, tente un
geste **hors de son tour** (`422` dans la boîte, plateau intact), constate que l'Awaken Phase
redresse au tour suivant, et lit dans le journal les quatre identifiants canoniques du moteur avec
leurs deux règles (429.2 et 164.2.b) plus la ligne du refus. Celui du **clavier** vérifie qu'Entrée
et la touche Menu font partir le geste **une** fois chacun, et que le focus **survit** à l'état qui
suit — ce que la réconciliation du flux a été écrite pour obtenir. Le troisième parcours est celui
de l'aperçu : le clic ne l'ouvre plus, `I` l'ouvre sur la bonne carte, `Échap` et `I` la ferment, et
sans carte désignée la touche ne fait rien.

**Le rouge est vérifié sur deux défauts construits**, et chacun rougit aux étages qui doivent le
voir :

| Défaut | Ce qui rougit |
|---|---|
| le verbe devient `add:tap:` au lieu d'`exhaust`/`ready` | `make js-test` (3 tests) **et** les **deux** parcours de runes — le geste part, le moteur refuse par `unknown_ability_verb` (316.5.a), et la rune ne se couche jamais |
| `data-card-preview` remis sur les faces | `make js-e2e` (le parcours d'aperçu : 32 nœuds portent l'attribut, donc le clic redevient une ouverture de modale) |

### Ce que la tranche n'a pas eu à écrire

Le HTML du plateau : pas une case, pas un crochet `data-*`. Les deux seules balises touchées le sont
par le correctif transversal et non par les runes — le gabarit d'URL d'aperçu sur `#board`, et le mot
`I · détail` dans le bandeau.

Côté CSS, **une** règle neuve (la rune flottante) et **un** sélecteur resserré (le curseur), les deux
dans `rb-bd-runes.css` avec leur pourquoi ; `app.css` ne gagne que deux commentaires, qui disent
laquelle de ses deux marques de flottante le nouvel écran emploie et pourquoi pas l'autre. Le thème
n'a pas été touché, et la classe `is-takebackable` qu'il ne connaît pas était déjà dessinée là depuis
la task-11.

### Addendum — A1 : la rune TOURNE (demande de Raulnet, 2026-08-18)

« Rajoute l'animation card FX **A1** lorsqu'on tape une carte. » L'effet existait déjà, mais pas là
où on tape : `public/design/card-fx.html` porte A1 — « *Épuisée : rotation 90° (415.1.a), pas un
grisé* », avec sa `transition: transform var(--rb-dur-base) var(--rb-ease)` — tandis que la **règle
de plateau** du thème (`.rb-bd__rune--exhausted`) ne rend que l'état final. Le catalogue d'effets et
la règle du plateau ne s'étaient jamais rencontrés. **Zéro ligne de JavaScript** : tout tient dans
`public/css/rb-bd-runes.css`, parce que le flux réconcilié garde le nœud de la rune d'un état à
l'autre et ne bascule que `exhausted` (`board.js` `#flux-reconcilie`) — c'est ce qui donne à une
transition CSS quelque chose à interpoler, et c'est la troisième fois que cette réconciliation paie.

**La contrainte de rendu, trouvée au navigateur et non supposée.** Poser `transition: transform` sur
l'illustration du thème ne suffit pas, pour **deux** raisons dont la seconde ne se devinait pas :

1. l'illustration **change de mode de placement** — dans le flux quand la rune est prête
   (`position: static`, 100 % × 100 %), en absolu centré quand elle est couchée. `transform`
   partirait de `none` et le `top`/`left` basculerait sans transition : la carte serait à son point
   d'arrivée dès le premier frame ;
2. **les deux boîtes ne font pas la même taille.** La case prête tire sa hauteur de la RANGÉE
   (`height: 100%`, 118,83 px), la case couchée la tire des TOKENS (`var(--bd-card-w)`, 87,55 px,
   aspect 7/5). Une rune tapée **grandit donc de 3,1 %** dans le thème d'aujourd'hui,
   instantanément, sans que personne l'ait jamais remarqué.

D'où la forme retenue : l'illustration est absolue-centrée dans les deux états, à une taille
exprimée en `cqh` contre le flux (`container-type: size`) plutôt que contre la case, qui est
justement ce qui change. **L'état prêt est rendu au pixel près comme avant** — mesuré, 84,875 ×
118,828 des deux côtés du correctif — et la boîte peinte ne bouge plus entre les deux états : il ne
reste que la rotation à animer.

**La case s'anime aussi, et c'est la mesure qui l'a tranché** (les deux formes ont été essayées,
comme demandé). Case instantanée : la carte est centrée sur une boîte qui passe de 84,88 à 122,56 px
de large d'un frame à l'autre, donc son centre **se téléporte de 18,84 px** avant de commencer à
tourner — le saut déplacé d'un cran, pas supprimé — et les voisines sautaient de 37,7 px. Case
animée (`width`/`height` en `cqh`, transitionnées) : le centre reste où il était au premier frame
(mesuré 432,86 → 432,89) et la rangée entière respire avec la carte. Effet de bord voulu : la case
couchée mesure enfin exactement la carte tournée, au lieu des 3,1 % de plus que les tokens lui
donnaient.

**Un troisième obstacle est apparu en le posant** : `.rb-bd__face` porte `overflow: hidden` et
`clip-path`, donc une carte qui tourne DANS cette fenêtre est **coupée dès le premier frame** (la
case est déjà couchée, 87,55 px de haut, quand la carte est encore debout, 122,56). La bordure et la
découpe passent donc sur l'illustration, qui les emporte dans sa rotation — ce que A1 fait
littéralement, il tourne `.card`, cadre compris — et la face redevient une pure boîte de mise en
page. Ce qui reste rogné ne peut pas ne pas l'être : une carte de 87 × 122 qui pivote balaie un
disque de 150 px et la case en fait 120, donc le balayage est coupé en son milieu, symétriquement,
et se referme tout seul.

**`prefers-reduced-motion: reduce`** coupe les deux transitions (l'illustration et sa case) et rien
d'autre : la rotation, elle, **est** l'état (415.1.a) et ne se coupe jamais — même arbitrage que
`app.css` et que le catalogue lui-même. **Le rendu initial n'anime pas** : le nœud arrive dans le
DOM avec sa classe, donc il n'y a aucune valeur de départ à interpoler, et un test le constate en
rechargeant la page sur une rune déjà couchée.

**À remonter au design**, et c'est tout l'objet du bloc de commentaires en tête de la règle : A1
existe dans le catalogue et **pas** dans la règle de plateau du thème ; la case prête et la case
couchée n'y tirent pas leur taille de la même source (3,1 % d'écart, jamais vu parce que rien
n'animait entre les deux) ; et le jour où la spécification rapprochera les deux, ces déclarations
disparaissent.

**Un CONSTAT désagréable, trouvé en écrivant le parcours et sans rapport avec A1** :
`tests/js/playwright.config.js` annonce `use: { reducedMotion: 'reduce' }` pour toute la suite —
mesuré sur Playwright 1.62.1, **cette option n'a aucun effet**. `matchMedia('(prefers-reduced-motion:
reduce)')` répond `false` dans tous les parcours, y compris ceux qui n'y touchent pas, et
`test.use({ reducedMotion: … })` n'y change rien non plus ; seul `page.emulateMedia()` bascule
réellement le média. Les deux parcours d'A1 posent donc leur mode eux-mêmes et resteront justes
quand la configuration sera réparée. **La réparation est laissée ouverte** : elle éteindrait les
animations de toute la suite d'un coup, ce qui n'est pas un effet de bord à s'offrir en passant.

| Cible | Avant | Après |
|---|---|---|
| `make js-check` | vert | vert (aucun fichier JS touché) |
| `make js-test` | 90 tests, ~87 ms | **inchangé** — la tranche est entièrement CSS |
| `make js-e2e` | 16 tests | **18 tests** (+23,4 s : 20,5 s le parcours animé, 2,9 s celui de `reduce`) |
| `make test` | 1 450 tests, 33 288 assertions | inchangé (aucun fichier PHP touché) |

Le passage **complet** a été repris après coup pour vérifier que la règle ne dérange rien ailleurs
sur le plateau : **18 verts en 11 min 12**, dont la partie CPU contre CPU à 459,7 s pour les mêmes
45 relances jusqu'au même T46 — la partie est identique, ce qui est le contrôle qu'on attend d'un
changement de rendu.

Le parcours animé constate ce qu'aucune lecture ne pouvait dire : la transition `transform` va
**jusqu'au bout** (un `transitionend` capté par un écouteur posé **avant** le geste, donc qui a
survécu à l'état suivant), l'angle passe de 0° à 90° puis revient, la boîte peinte a **exactement**
la même taille dans les deux états, et le rendu initial ne lance aucune animation
(`getAnimations()` vide). Il dépose aussi trois captures dans `tests/js/test-results/` — prête, en
vol, couchée —, dont celle du milieu n'affirme rien et sert à l'œil.

---

## Tranche 5 — cadrée et découpée (2026-08-17)

**Décision de Raulnet** : la tranche 5 telle que le tableau la nommait « fait trop de choses » —
jouer une carte par glisser-déposer, la fenêtre de Réactions (sous condition), et la passe de Priority
sur la Chain. Elle est **découpée en cinq sous-tranches**, dans l'ordre des dépendances, et le
découpage suit les étapes du Process of Play lui-même : la 354 pose, la 357 paie, la 359.3.c ouvre
la fenêtre — « un pas se termine là où une fenêtre s'ouvre » (task-02).

| # | Sous-tranche | Touche `src/` |
|---|---|---|
| **5.1** | **Le contrat de paiement** — le joueur tape ses runes D'ABORD, pose ensuite, le moteur paie depuis le pool ou refuse ; `pay:N` disparaît ; la reprise (carte + runes) | oui — le ⚖️ est tranché ci-dessous |
| 5.2 — **livrée** | **Poser une carte par glisser-déposer** (353 + 355.2), depuis la main. Pas de modale. La **Champion Zone** comme seconde origine attend 5.1.4 (moteur) | non — livrée sans une ligne de `src/` |
| 5.3 — **livrée** | **La carte en attente de paiement** : rendue dans l'hôte Chain, grisée (Closed) et marquée C4, et sa reprise au double clic droit — deux ⚖️ tranchés le 2026-08-19, voir plus bas | non — livrée sans une ligne de `src/` |
| 5.4 — **livrée** | **La fenêtre de Réactions** (359.3.c) et la passe de Priority (338.1.b, 339) — ⚖️ tranché le 2026-08-20 : le sort finalisé se rend dans l'hôte Chain, voir plus bas | non |
| 5.5 — **livrée** | **Retirer `legalActions`** de la projection humaine, quand plus rien ne le lit — ⚖️ tranché le 2026-08-20 : retrait TOTAL, attente `target` comprise, voir plus bas | oui — contrat |
| 5.6 | **Hide** (811) — payer `[A]` depuis le pool, poser face cachée dans la zone cachée d'un Battlefield contrôlé ; puis jouer depuis la face cachée | oui — `FacedownZone`, action `Hide` |

### 5.1 — Le contrat de paiement : ⚖️ posé et TRANCHÉ (Raulnet, 2026-08-17)

**Ce que la tranche 4 avait préparé** : un joueur qui joue une carte tape ses runes lui-même. La
décision en tire la conséquence entière et supprime l'attente `pay:N` que `RiftboundPaymentActions`
énumérait (« *le serveur a énuméré, le front rejoue* ») — un rang de paiement est un choix
**pré-fait** par le serveur parmi les runes du joueur, ce que le principe de cette task refuse dans
le navigateur et n'a aucune raison d'accepter du serveur.

**La séquence décidée, dans les mots de Raulnet, et sa règle** :

| Ce que fait le joueur | Ce que fait le moteur | Règle |
|---|---|---|
| **1. tape ses runes** — les gestes de la tranche 4, `add:exhaust` / `add:recycle` | remplit le Rune Pool, hors de toute Chain (429.2) | 164.2, 165 |
| **2. pose sa carte dans la zone** — glisser-déposer, main ou Champion Zone → Base, Battlefield contrôlé, ou l'aire pour un sort | 354 : la carte va sur la Chain, Pending, l'état est Closed | 353, 354.1, 355.2 |
| **3. le moteur valide le paiement — ou pas** | le pool couvre le coût → il paie **depuis le pool** (444.1) et le pas finit (359, 337.2 pour un permanent : « la carte finit sur le Board », un seul pas, comme aujourd'hui) | 357.1, 444.1 |
| | le pool **ne couvre pas** → la carte reste Pending, **grisée** ; rien n'est énuméré, rien n'est choisi pour lui | 354.2, 444.2.c |
| **4a. tape encore des runes** | 444.2.c mot pour mot : « *Players may activate abilities that Add resources … at any time that they are instructed to Pay* » — les `add:*` restent acceptés pour le contrôleur de l'item Pending, et à lui seul (312.1.b : personne n'a Priority) | 357.1.a, 444.2.c |
| **4b. double clic droit sur la carte** — **il récupère sa carte ET ses runes** | 444.2.a : ne pas payer « *will cause the act of playing the card … to be undone* » — la carte revient dans sa zone d'origine (358), et les runes tapées **pour elle** reviennent comme les annulations de la tranche 4 (`AddAbilities` `#undo` : ce qu'elles ont produit doit être encore intact — et il l'est, puisque rien n'a été payé) | 444.2.a, 358 |

**Ce que ça garde du moteur d'aujourd'hui, et ce que ça change** :

- `PaymentSolver` **paie déjà depuis le pool en premier** (`#pool-dabord`) : quand le pool couvre,
  le reste à énumérer est vide et il n'y a qu'une façon — le play est **un pas** aujourd'hui déjà.
  Le cas nominal de la séquence (taper, puis poser) ne change donc **rien** au moteur ;
- ce qui change est le cas où le pool ne couvre pas : au lieu d'énumérer des combinaisons de runes
  et d'attendre `pay:N`, l'item reste Pending et l'attente `pay` a pour seules réponses les `add:*`
  du contrôleur et la reprise. `RiftboundPaymentActions` disparaît, `AwaitingKind::Pay` reste (la
  règle 444 attend bien quelqu'un) mais ne porte plus d'options ;
- **la reprise est une Command nouvelle**, avec son `RefusalCode` dans le même commit (task-01) :
  elle n'est légale que sur un item Pending dont on est le contrôleur, et elle rend la carte à la
  zone d'où elle vient — main ou Champion Zone —, ce qui est la seconde raison de traiter l'origine
  comme une donnée de l'item et non comme « la main » en dur ;
- **le chemin CPU doit passer par la même porte** : `MostRunesReadyPolicy` choisissait un rang de
  `PaymentSolver`. Une machine tape désormais ses runes puis pose, comme un humain — le solveur lui
  sert encore à **choisir lesquelles** (c'est une politique, et elle garde son nom), mais le
  paiement lui-même n'a plus qu'une implémentation, celle qui lit le pool. L'alternative — garder un
  paiement « par option » pour le CPU — ferait deux façons de payer, ce que ce dépôt refuse partout.

**Une question reste, nommée pour être tranchée à l'écriture de 5.1 et pas découverte dedans** :
quand une rune tapée en 4a fait passer le pool au-dessus du coût, le play **finit-il tout seul** au
pas suivant (le joueur a déclaré en posant, payer est l'achèvement) ou attend-il un geste de plus ?
La lecture proposée est « tout seul » : la 444.2 dit « *may* », mais le choix de ne pas payer a
déjà sa porte — le double clic droit —, et un geste de confirmation serait le clic de trop que la
tranche 4 a précisément supprimé (« pas de modale, la carte se joue en la posant »).

### 5.1 découpée à son tour — 5.1.1 à 5.1.5, un commit chacune (Raulnet, même soir)

**La règle de numérotation, posée ici pour toutes les sous-tranches** : un troisième niveau
(`5.x.y`) s'ouvre dès qu'une sous-tranche porte plus d'un chantier livrable seul — et il s'ouvre au
moment de la livrer, jamais d'avance. Chaque `5.x.y` est **un commit**, ses tests, sa mesure ; l'ordre
est celui des dépendances, et le motif de chaque coupe est écrit à côté d'elle. 5.1 est découpée
tout de suite parce qu'elle seule touche le moteur sur quatre fronts distincts.

| # | Pas | Pourquoi une coupe ici | Ce qui le prouve |
|---|---|---|---|
| **5.1.1** | **Le CPU tape puis pose.** `MostRunesReadyPolicy` cesse de choisir un rang de `PaymentSolver` : elle choisit **quelles runes** (le solveur reste sa façon de décider, elle garde son nom) et le siège émet les `add:*` puis le `play:` — le chemin d'une machine devient celui d'un humain | c'est ce qui rend `pay:N` **inatteignable** pour le CPU avant de le supprimer ; couper après aurait cassé toutes les parties CPU vs CPU pendant une tranche | `GameSessionCpuPlaysTest` (le journal montre les taps puis le play), la remesure `#duree-cpu-16` reproduite à l'identique — mêmes graines, mêmes issues, sinon la politique a changé de décision et pas seulement de forme |
| **5.1.2** — **livrée** | **L'attente `pay` accepte les `add:*` du contrôleur de l'item Pending** (444.2.c, 357.1.a), et à lui seul (312.1.b) ; **achèvement automatique** quand le pool couvre — le joueur a déclaré en posant (lecture proposée plus haut, **confirmée** dans ce commit) | c'est le chemin humain de la séquence décidée, indépendant de la reprise et du retrait de `pay:N` | un test qui pose une carte pool vide, tape une rune, constate le play fini ; un test qui refuse le tap de l'autre siège (`not_your_seat`) |
| **5.1.3** — **livrée** | **`pay:N` supprimé.** `RiftboundPaymentActions` retiré, l'attente `pay` sert « **ce qui reste à payer** » — Energy, Power par domaine, dans `awaiting.detail` —, jamais des options | ne peut venir qu'après 5.1.1 et 5.1.2 : les deux lecteurs du rang sont partis | `AwaitingKindProducerTest` (le genre reste, ses options non), un test d'absence de `pay:` dans toute réponse d'API, `RefusalCodeTest` (aucun code orphelin) |
| **5.1.4** — **livrée** | **L'origine est une donnée de l'item Pending** — main ou **Champion Zone** —, et `PlayCard::begin()` gagne sa seconde zone d'origine (le Chosen Champion, « *même processus, autre zone* ») | la reprise (5.1.5) doit rendre la carte **d'où elle vient**, et 5.2 pose depuis les deux zones ; écrire l'origine « main » en dur dans l'une aurait été à défaire dans l'autre | un scénario rejouable qui joue le Chosen Champion depuis sa zone (`GameScenarioRunner`), la liste jouable de `RiftboundPlayableCardsTest` qui gagne les Champions payables — chiffre à publier |
| **5.1.5** — **livrée** | **La reprise** — 444.2.a → 358 : une Command nouvelle avec son `RefusalCode`, légale sur un item Pending dont on est le contrôleur ; la carte revient à sa zone d'origine, et les runes dont le produit est encore intact reviennent (`AddAbilities` `#undo` — épuisée → prête, recyclée → reprise) | dernière parce qu'elle lit tout ce qui précède : l'origine (5.1.4), l'attente sans options (5.1.3) | un test qui pose, tape, reprend, et constate carte en main + runes rendues + pool vidé de ce qu'elles avaient produit ; un test qui refuse la reprise d'un item **Finalized** (il n'y a plus rien à défaire) |

**Ce que la coupe laisse volontairement dehors** : quelles runes reviennent à la reprise est borné
par ce que le moteur sait déjà — le produit doit être **encore dans le pool** (`#undo`). Une rune
tapée avant la pose et dont l'Energy a servi à autre chose entre-temps ne revient pas, et c'est
juste : rien ne l'a tapée « pour » cette carte. Si Raulnet veut que la reprise rende **exactement**
les runes tapées depuis la pose, il faudra dater les taps sur l'item — à trancher dans 5.1.5, pas
avant.

### 5.1.1 — livrée (2026-08-17) : le CPU tape puis pose

**Ce qui a changé, en une phrase** : un siège CPU active ses runes **avant** de poser sa carte
(444.2.c, 164.2), par les mêmes Commands qu'un humain, si bien que le Rune Pool couvre le coût au
moment du `play:` — et l'attente `pay` comme `pay:{n}` deviennent **inatteignables** pour une
machine, sans qu'une ligne soit supprimée.

#### La conception : le pas se RE-DÉCIDE à chaque avance, rien n'est porté

Aucun champ nouveau, aucun état intermédiaire, `Boardgame::SCHEMA_VERSION` inchangée. À chaque
`advance()` d'un siège CPU en Main Phase :

1. la politique de Main Phase choisit dans l'offre, comme avant ;
2. si c'est un `play:X` et que le pool ne couvre pas encore X, le pas est **un seul tap** — la
   première `PaymentSource` de l'option que la politique de **paiement** retient parmi celles que
   `PaymentSolver` énumère pour X, pool déjà déduit (`#pool-dabord`) ;
3. sinon le pas est ce que la politique avait choisi.

Au pas suivant tout est rejoué de zéro : le pool a grossi, le coût restant a diminué, et la carte
finit par n'avoir plus rien à payer. **Le navigateur garde le rythme**, un tap = un pas = un
snapshot.

**Pourquoi la suite est déterministe** — c'est la seule chose qu'il fallait démontrer avant
d'écrire, et elle tient à une propriété du solveur : **un tap ne rend jamais payable une carte qui
ne l'était pas**. Épuiser une rune déplace 1 Energy d'une source vers le pool et lui laisse son
Recycle (`PaymentSource` `#deux-par-rune`), donc la capacité totale est **inchangée** ; recycler la
retire du plateau (416.1.b), donc la capacité **diminue**. Rien ne s'ouvre : aucune carte plus tôt
dans la main ne peut passer devant X, et X reste payable puisque les sources restantes de l'option
n'ont pas bougé. La politique de Main Phase redésigne donc la même carte, tap après tap.

#### Où ça vit, et ce qui n'a pas bougé

| Fichier | Ce qui change |
|---|---|
| `RiftboundDiscretionaryAction` | `tapBefore()` (l'option → la première rune, `#tape-puis-pose`) et `tapsAmong()` (les `add:` offerts, pour le journal) |
| `RiftboundAdvanceSession` | `mainPhase()` insère la branche de tap ; `discretionaryStep()` est extrait, unique écrivain des deux branches |
| `MostRunesReadyPolicy` | **docblock seulement** — pas une ligne de code : le nom, le critère et l'ordre de départage sont intacts |

**Le tap traverse exactement le chemin d'un humain** : `perform()` → `RiftboundAddAbilityAction` →
`AddAbilities`. C'est le **même** `AddAbilities` que `PlayCard::pay()` appelait, ce qui est ce qui
rend la substitution sûre — le plateau ne sait pas dire par où une rune a été activée.

`payCard()` **reste**, avec sa `LogicException` et un commentaire daté (`#inatteignable`) : 5.1.2
doit d'abord donner au chemin **humain** sa façon de payer, et c'est 5.1.3 qui retirera `pay:{n}`
des deux côtés à la fois.

#### Le journal d'un tap

`kind` = `discretionary` (410.1), `decided_by` = `most_runes_ready`, `alternatives` = les autres
`add:` offerts, `detail.paysFor` = l'action de jeu pour laquelle on tape.

**`rule` porte le mot du GESTE et non celui du paiement** — `429.2` pour un épuisement, `164.2.b`
pour un recyclage — et c'est un écart assumé au cadrage, qui annonçait « 164.2.a ou 164.2.b ».
`RiftboundAddAbilityAction` écrit déjà `429.2` parce qu'un **Gear** s'épuise aussi là où la 164.2.a
ne parle que des runes, et `PaymentMode` exige depuis la task-03 qu'« *un journal de partie n'ait
pas deux mots pour le même geste selon qu'il a été fait à la main ou en payant une carte* ». Écrire
`164.2.a` ici aurait fabriqué le second mot.

#### La remesure `#duree-cpu-16`, avant et après

Mêmes graines (1-30), même paire (`Lux Proving Grounds` / `Garen Proving Grounds`), même chemin
(`RiftboundStartGameSession` puis `advance()` en boucle), même script, base jetable
(`black_wall_tcg_measure_test`). La ligne « avant » **reproduit à l'identique** les chiffres publiés
par la task-16 — 62,4 / σ 17,3 / 1 210 pas `play:` / 21 choix de cible / 107 kills / 29-1 — ce qui
est ce qui rend la comparaison lisible.

**Ce qui ne bouge pas — la partie est la même, tête pour tête :**

| | avant | après |
|---|---|---|
| demi-tours (min / max / moy. / σ) | 19 / 78 / **62,4** / 17,3 | 19 / 78 / **62,4** / 17,3 |
| dernier pas portant un Burn Out | 14 / 30 | 14 / 30 |
| Burn Out au total | 49 | 49 |
| **cartes jouées** (pas qui achèvent une carte) | **657** | **657** |
| choix de cible | 21 | 21 |
| résolutions | 612 | 612 |
| résolutions à effet `kill` / `deal_damage` | 107 / 199 | 107 / 199 |
| victoires | **29 / 1** | **29 / 1** |

**Ce qui bouge — la forme, et rien d'autre :**

| | avant | après | écart |
|---|---|---|---|
| pas `add:` (les taps) | 0 | **3 697** | +3 697 |
| pas `play:` | 1 210 | **657** | −553 |
| snapshots | 21 319 | **24 463** | +3 144 |
| lignes de `session_decisions` | 5 057 | **8 201** | +3 144 |
| dont `kind: pay` | **553** | **0** | −553 |
| dont `kind: discretionary` | 2 741 | **6 438** | +3 697 |
| dont `decided_by: most_runes_ready` | 553 | **3 697** | +3 144 |

**La colonne « après » a été mesurée DEUX fois**, la seconde après le déplacement du `CleanupTrigger`
dans `AddAbilities` (découverte n°1 ci-dessous) : mêmes graines, mêmes agrégats, et **identiques
graine par graine** — 30 lignes, aucun champ qui bouge. Un Cleanup rendu Outstanding n'est pas un
pas et n'écrit aucun snapshot ; le contrôle le montre plutôt que le supposer.

**L'arithmétique se referme sur elle-même, et c'est le contrôle qui vaut le plus** : 3 697 − 553 =
3 144, exactement le nombre de snapshots et de décisions gagnés ; et 1 210 − 657 = 553, exactement
le nombre de pas de paiement disparus. Autrement dit chaque `pay:{n}` d'avant est devenu un ou
plusieurs taps, et rien d'autre n'a été ni ajouté ni perdu. Le compte de **cartes jouées** est
d'ailleurs strictement identique (657) : avant la sous-tranche, une carte payable de plusieurs
façons produisait **deux** pas portant le même identifiant `play:` — l'annonce (353) puis le
paiement (444) —, ce qui est pourquoi « 1 210 cartes jouées » de la task-16 comptait des pas et non
des cartes.

#### Ce que les tests tiennent

| Test | Ce qu'il constate |
|---|---|
| `GameSessionCpuPlaysTest::…taps_its_runes_right_before_it_plays_the_card_they_pay_for` | trois `add:exhaust:` `most_runes_ready` **immédiatement** avant le `play:`, chacun avec son `paysFor` |
| `…nothing_is_tapped_when_the_rune_pool_already_covers_the_cost` | pool pré-rempli → la première décision est la carte, aucun tap |
| `…never_answers_a_payment_request_any_more` | plateau à **deux domaines** (celui qui produisait une 444) → aucune ligne `kind: pay` |
| `…names_the_policy_and_still_admits_a_forced_pass` | trois noms dans `decided_by` au lieu de deux, `most_runes_ready` en Main Phase |
| `RiftboundPaymentTapTest` (neuf) | le verbe et l'ORDRE au seuil : épuisement d'abord, recyclage une fois l'Energy en pool, `null` quand le pool couvre, `null` sur un `pass`/`move:` |
| `CleanupTimingTest` (3 cas neufs + le recensement) | 319.7 sur un `exhaust` nu, 319.6 sur un `recycle` nu, et les quatre gestes d'affilée sans que le point fixe de la 322 ne s'emballe |

**Compteurs** : `make test` **1 471 → 1 481** tests (33 743 assertions), suite `engine` 691 → **701**
(`test-suites-check` : 1 481 = 701 + 195 + 497 + 88). `make stan` sans rien de neuf, `make cs` sans
diff. Aucun test JS : cette sous-tranche ne touche pas `public/js`.

**Un piège d'outillage, parce qu'il coûte une mesure entière** : un script qui boote le kernel à la
main (celui de la remesure) lit le conteneur **compilé** de `var/cache/test`. Ajouter une dépendance
à un service du moteur le rend périmé, et le script meurt en `ArgumentCountError` là où PHPUnit, qui
reconstruit son cache, passe. `php bin/console cache:clear` avant de mesurer.

#### Ce qu'elle a fait apparaître, et qui n'était pas prévu

- **Le chemin d'un JOUEUR ne rendait aucun Cleanup Outstanding en tapant une rune** —
  **corrigé dans le même livrable, site unique dans `AddAbilities`.** `PlayCard::pay()` posait
  `CleanupTrigger::StatusChanged` après chaque source activée ; `RiftboundAddAbilityAction`, le
  `add:` qu'un joueur clique, ne posait **rien**. Le même geste devait donc un ménage d'un côté et
  pas de l'autre, et 5.1.1 a rendu le défaut partagé en faisant emprunter la porte du joueur à une
  machine.

  **Deux sous-règles, et elles ne disent pas la même chose** — c'est ce qui décide du grain :

  ```
  319.6. After any number of Game Objects enter or leave the Board
  319.7. After the status of any number of Game Objects changes for any reason
  ```

  | Geste | Déclencheur | Pourquoi |
  |---|---|---|
  | `exhaust` (164.2.a) | `StatusChanged` (319.7) | la carte change d'état (415) |
  | `ready` — l'annulation | `StatusChanged` (319.7) | un statut qui change dans l'autre sens en est un |
  | `recycle` (164.2.b) | `BoardChanged` (319.6) | la rune **quitte le Board** pour le fond du Rune Deck (416.1.b) |
  | `takeback` — l'annulation | `BoardChanged` (319.6) | elle y revient, la même règle lue à l'envers |

  Le recyclage n'est pas rangé sous la 319.7 alors qu'il efface aussi le drapeau d'épuisement : la
  319.6 nomme le plus grand des deux faits, et un carton dans un deck n'a plus de statut dont parler.

  **`PlayCard::pay()` perd son site plutôt que d'en garder un second.** Un double appel serait
  inoffensif — `Cleanup::becomesOutstanding()` est **ré-entrant** (322.1 : un Cleanup posé pendant
  un Cleanup rend `iterations: 0` et est absorbé) et un second appel séquentiel trouve un plateau
  inchangé et s'arrête au premier tour de la 322 — mais « inoffensif » n'est pas « un seul
  écrivain ». `CleanupTimingTest::SITES`, le recensement qui lit les sources, a fait tomber le test
  au moment exact où le site a bougé : c'est lui qui rend un timing impossible à déplacer en silence.

  **Une conséquence de câblage à ne pas reperdre** : `Cleanup` porte l'état de la 322.1 sur
  l'**instance** (`$running`), donc `AddAbilities` et `PlayCard` doivent partager le même objet. Le
  conteneur le fait déjà (service partagé) ; les cinq montages de test qui construisent les deux à
  la main le font désormais explicitement, et `GameScenarioRunner` mémorise le sien.
- **`pay:{n}` n'a jamais été le seul pas de paiement à disparaître** : la carte payable d'**une**
  seule façon en avait un aussi, fondu dans le `play:`. C'est ce qui explique les 553 pas `play:`
  perdus et pourquoi il fallait un compte de cartes jouées **invariant** pour comparer les deux
  mesures (`detail.spent` non nul, ou `detail.played` pour une carte achevée par un choix de cible).
- **Le worktree d'un agent n'a ni `Resources/Knowledge/CardAst/`, ni `InteractionIndex.json`** — les
  deux sont générés et gitignorés. Sans le second, quinze tests de `DeckChainsControllerTest`
  échouent en annonçant un playbook « non porté », ce qui ressemble à une régression et n'en est pas
  une : `php bin/console riftbound:index:build` après `riftbound:ast:generate`.

### 5.1.2 — livrée (2026-08-17) : un JOUEUR tape ses runes, et le play s'achève tout seul

**Ce qui a changé, en une phrase** : quand une carte qu'un humain vient de poser attend son coût,
l'attente `pay` accepte désormais les quatre Commands de la 164.2 (444.2.c) **en plus** des rangs
`pay:{n}` — et dès que le Rune Pool couvre le coût, la carte finit d'être jouée **dans le pas du
tap**. Le chemin humain rejoint donc celui qu'une machine emprunte depuis 5.1.1, sans qu'aucune
ligne ne soit supprimée.

#### Le site qui refusait, et il n'était pas là où on l'attendait

**Aucune garde du moteur ne refusait un `add:` en état Closed.** `AddAbilities` ne consulte ni la
phase ni la Chain — la 429.2 fait résoudre une capacité `[Add]` hors chaîne, ce que son docblock
`#chain` défend depuis la task-03 — et `RiftboundAddAbilityAction` non plus. Le refus venait d'un
seul endroit, et c'était une **énumération** :

```php
// RiftboundApplySessionAction::payment(), avant la sous-tranche
$option = $this->paymentActions->optionFor($actionId, …);   // -> ActionNotOffered
```

`RiftboundPaymentActions::optionFor()` parse `pay:{n}` et refuse tout le reste. Un `add:` arrivait
donc jusque-là et se faisait renvoyer comme « pas une des façons de payer ce coût » — ce qui était
exact de ce que le serveur offrait et faux de ce que la 444.2.c autorise. **Rien à déverrouiller,
donc : il fallait offrir.**

#### Ce qui a été écrit, et où

| Fichier | Ce qui change |
|---|---|
| `RiftboundTurnActions` | `forPayment()` (444.2.c) et `addActions()`, l'émetteur **partagé** des quatre gestes du plateau — `forMainPhase()` l'appelle aussi (`#un-seul-emetteur-add`) |
| `RiftboundSeatOffer` | `paymentActions()` / `assertLegalPayment()`, le couple qui assemble les **deux** réponses (`#deux-reponses`) — sixième site de `ActionNotOffered` |
| `RiftboundPaymentAction` (neuf) | applique l'une ou l'autre, et **achève le play** quand le pool couvre (`#achevement`) |
| `RiftboundApplySessionAction` | `payment()` délègue ; la dépendance `RiftboundPaymentActions` devient `RiftboundPaymentAction` (douze, inchangé) |
| `RiftboundSessionProjection` | la branche `pay` sert la liste assemblée, et **perd** sa dépendance à l'énumérateur de rangs |

**Le `type` d'un tap vaut `pay` et non `discretionary`**, et la règle citée est `444.2.c` et non
`429.2` — même forme que la fenêtre de Reactions, qui cite `338.1.a` là où la Main Phase cite `353`.
Le motif est de règle : en état Closed personne ne détient Priority (312.1.b), donc ce n'est plus
une Discretionary Action (312.1) ; la 444.3 range d'ailleurs le paiement parmi les **Limited
Actions**. Les deux **annulations** (`ready`, `takeback`) gardent en revanche le numéro de la
capacité qu'elles défont : aucune règle ne les autorise (`AddAbilities` `#undo`), donc leur prêter
la 444.2.c leur prêterait une règle.

#### L'achèvement automatique — la lecture proposée est CONFIRMÉE, avec un critère plus strict

Le cadrage laissait la question ouverte (« le play finit-il tout seul ? ») et proposait « oui ».
C'est ce qui est écrit : le joueur a **déclaré en posant**, payer est l'achèvement de ce qu'il a
déclaré, et le refus de payer a sa propre porte — la 444.2.a en fait une **reprise** (358), qui est
la sous-tranche 5.1.5. Demander une confirmation aurait été le clic de trop que la tranche 4 avait
supprimé.

**Le critère retenu est plus strict que « il ne reste qu'une façon »**, et c'est la décision
d'écriture de cette sous-tranche : la carte s'achève seulement quand `PaymentSolver` rend **une
option sans aucune source**, c'est-à-dire quand le pool couvre à lui seul (`#pool-dabord` déduit le
pool avant d'énumérer). Le critère large aurait dépensé une rune que le joueur n'a pas cliquée, ce
que la séquence décidée refuse — c'est LUI qui tape. Et il converge toujours : les sources de
l'option restante sont toutes des `add:` de la même offre, donc taper les unes après les autres
finit forcément par couvrir le coût.

#### Trois choses trouvées en l'écrivant

- **La Base doit être RELUE après le tap, et l'oublier aurait rendu l'achèvement inatteignable.**
  Épuiser une rune la retire des sources disponibles *et* met son Energy dans le pool ; réinterroger
  `PaymentSolver` avec la Base d'avant lui ferait compter la même rune deux fois — une fois en pool,
  une fois comme source — et il rendrait alors plusieurs options là où il n'en reste qu'une. La
  carte n'aurait jamais fini, en silence. `RiftboundPaymentAction` `#base-relue`.
- **La projection lisait « des options existent » là où l'attente lit « un item est Pending », et
  les deux divergent.** `awaiting()` range un item Pending en `pay` sans regarder s'il est payable ;
  `legalActions()` testait `$options !== []` et retombait, si la liste était vide, dans la branche
  des **Reactions** — l'écran aurait donc annoncé `pay` en offrant une passe de Priority que
  personne ne détient (312.1.b). Le cas était inatteignable tant que seul `pay:{n}` répondait (une
  carte impayable n'atteignait jamais cet état) ; un tap qui *rend* la carte momentanément impayable
  y entre. Les deux lectures sont alignées sur `oldestPending()`, comme
  `RiftboundApplySessionAction::awaitedKind()` et `RiftboundTurnEngine::awaitedSeat()` `#ordre`
  l'exigeaient déjà.
- **Aucun `RefusalCode` n'a été ajouté**, et c'est le bon résultat : le refus du siège adverse est
  celui qui existait (`not_your_seat`, cité sous la 337.1 par `discretionary()`), et le refus d'un
  identifiant hors liste est l'appartenance (`action_not_offered`), sixième site du même code. Un
  code neuf aurait dit qu'une question neuve se posait, alors que ce sont les deux mêmes.

#### La coexistence avec `pay:{n}`, et pourquoi elle est testée

Les rangs répondent toujours — 5.1.3 les retirera — et `GameSessionPaymentTapTest` les éprouve **sur
le même plateau** que les taps, jusqu'à comparer les deux issues d'un **sort** : payé en tapant ou
payé par un rang, il *lingers* identiquement (359.3) et la fenêtre de la 359.3.c s'ouvre pareil.
C'est le contrôle qui vaut le plus du fichier : si les deux portes ne menaient pas au même état,
la 444.2.c aurait créé une seconde façon de jouer une carte.

> **Ce contrôle a disparu avec l'une des deux portes le 2026-08-18** (5.1.3), et c'est l'issue
> recherchée plutôt qu'une perte : il n'y a plus qu'une façon de payer, donc plus rien à comparer.
> L'ancre `#coexistence` du test est devenue `#plus-de-rangs`.

#### Le journal

`kind` = `pay` (444, l'attente à laquelle le siège répond), `rule` = le mot du **geste** (`429.2`
pour un épuisement, `164.2.b` pour un recyclage — le même que la Main Phase écrit, `PaymentMode`
exigeant qu'un journal n'ait pas deux mots pour un même geste), `action_id` = le `add:…`,
`decided_by` = `null` (un humain a répondu lui-même), `alternatives` = la liste assemblée.

Quand le tap **achève** le play, `detail.played` porte ce que `pay()` avait à dire — `spent`,
`location`, `cardId`, le pool après. C'est la forme exacte de `chooseTarget()` `#quel-outcome`, et
pour la même raison : un pas raconte ce qu'il a fait, une **décision** nomme ce qui a été choisi, et
le siège a cliqué une rune. **Un seul snapshot** pour ce pas, comme pour un `pay:{n}`.

#### Ce que les tests tiennent

| Test | Ce qu'il constate |
|---|---|
| `GameSessionPaymentTapTest::…offers_both_the_taps_and_the_ranks` | les huit `add:` des quatre runes **et** les deux rangs, aucun `play:` (331.1.a), `type: pay` et `rule: 444.2.c` |
| `…the_taps_that_cover_the_cost_finish_the_play_in_the_same_step` | 1 puis 2 Energy sur 3 laissent l'item Pending ; le troisième tap l'achève en **un** pas (`seq + 1`), Chain vide, état Open, unité sur le plateau |
| `…the_journal_carries_the_tap_and_what_it_paid_for` | `kind: pay`, `rule: 429.2`, `decidedBy: null`, `detail.played.spent` vide (le pool suffisait) |
| `…the_other_seat_cannot_tap_during_a_payment` | `422 not_your_seat` (337.1), et `legalActions` vide pour lui (312.1.b) |
| `…a_tap_on_something_the_seat_does_not_hold_is_refused` | `422 action_not_offered` — l'appartenance est le seul garde |
| `…a_payment_rank_still_answers` | `pay:0` épuise ses trois runes et pose l'unité (`#coexistence`) |
| `…a_spell_paid_by_tapping_lingers_exactly_as_one_paid_by_a_rank` | deux montages, deux portes, **la même** projection finale (attente, état, statut de l'item) |
| `RiftboundSeatOfferTest` (2 neufs) | l'ordre de la liste assemblée (taps puis rangs) et le refus d'appartenance |
| `GameSessionPlayCardTest` (repris) | le décompte de `legalActions` porte désormais sur le **sous-ensemble** `pay:`, et la liste contient bien un `add:` |
| `RefusalCodeTest` (recensement) | `RiftboundSeatOffer` entre dans la table, sixième site d'`ActionNotOffered` |

**Compteurs** : suite `engine` **701 → 710** tests (3 414 → 3 517 assertions), `make test`
1 481 → **1 490** (33 743 → **33 848**), `make test-suites-check` : 1 490 = 710 + 195 + 497 + 88.
`make stan` sans rien de neuf, `make cs` sans diff. Aucun test JS : cette sous-tranche ne touche pas
`public/`.

**Le piège d'outillage de 5.1.1 a une SECONDE moitié** : `riftbound:index:build` n'a **pas**
d'option `-w`, et il échoue en la refusant — donc un passage qui la lui passe croit avoir construit
l'index et laisse rougir les quinze `DeckChainsControllerTest`, exactement comme s'il ne l'avait
jamais lancé. La commande se lance **nue**.

**Aucune remesure CPU vs CPU** : le chemin d'un siège CPU n'est pas traversé. `RiftboundAdvanceSession`
n'appelle ni `RiftboundPaymentAction` ni `RiftboundSeatOffer::paymentActions()`, et depuis 5.1.1 une
machine tape **avant** de poser, si bien que l'attente `pay` lui est inatteignable (`kind: pay`
mesuré à 0 sur 30 parties). Les trois fichiers du moteur qu'un CPU traverse — `AddAbilities`,
`RiftboundAddAbilityAction`, `PlayCard` — sont inchangés au caractère près.

### 5.1.3 — cadrée (2026-08-18) : `pay:{n}` supprimé, l'attente `pay` sert ce qui RESTE à payer

**Ce qu'elle referme** : les deux lecteurs du rang sont partis — le CPU tape puis pose depuis 5.1.1,
le joueur tape depuis 5.1.2 —, donc `pay:{n}` n'est plus atteint par personne et n'a plus qu'à
disparaître. Le contrat de 5.1 le dit en une ligne : « *au lieu d'énumérer des combinaisons de runes
et d'attendre `pay:N`, l'item reste Pending et l'attente `pay` a pour seules réponses les `add:*` du
contrôleur et la reprise* ». La reprise est 5.1.5 ; tout le reste de cette phrase est ici.

**Un commit, ses tests, sa mesure**, comme les deux précédentes. Aucune ligne de `public/js/` : le
front n'a jamais lu `pay:{n}` (vérifié — `translate.js` connaît `pay` comme genre d'attente, et c'est
tout ce qu'il doit continuer à connaître).

#### Ce qui part

| Site | Ce qui disparaît | Ce qui reste |
|---|---|---|
| `RiftboundPaymentActions` | la classe entière — `forOptions()`, `actionId()`, `parse()`, `#rang` | rien |
| `RiftboundPaymentAction` `#deux-reponses` | la seconde ligne du tableau (`pay:{n}` → l'option est appliquée) | la première : les `add:*` du contrôleur, et l'achèvement automatique `#achevement` / `#pool-seul` |
| `RiftboundSeatOffer::paymentActions()` | sa seconde moitié (`...$this->payments->forOptions($options)`) et le paramètre `$options` | les `add:*` de `forPayment($base)` ; `assertLegalPayment()` garde son `ActionNotOffered` (444) |
| `RiftboundAdvanceSession::payCard()` et `#inatteignable` | la méthode, la branche `AwaitingKind::Pay` du chemin CPU, la `LogicException` « a Pending Chain Item has no way to be paid for » | le tableau du docblock perd sa ligne barrée ; **`AwaitingKind::Pay` reste cité par la projection et par `RiftboundApplySessionAction`**, donc `AwaitingKindProducerTest` reste vert dans les deux sens sans qu'on touche à `producers()` |
| `RiftboundPlayCardAction` `#deux-commandes` | la ligne `pay:{n}` du tableau, `pendingOptions()`, `paymentActionsFor()`, et le chemin qui applique une `PaymentOption` à sources | `play()`, `#reaction`, `#apres-la-cible`, l'outcome |
| `PlayCard::complete()` / `pay()` | la `PaymentOption` en paramètre : **le paiement n'a plus qu'une implémentation, celle qui lit le pool** (444.1). Les `add:*` d'une option ne sont plus jamais activés par le Process of Play lui-même — c'est le joueur, ou la politique CPU, qui tape | `assertCovers()` (358.2), la `LogicException` 444.1 « the Rune Pool did not hold what the payment promised » |
| `MostRunesReadyPolicy::choose()` | rien — elle choisit encore **quelles runes** parmi les options du solveur (5.1.1), et garde son nom | tout |
| `PaymentSolver` | rien — trois lecteurs légitimes : l'offre (`RiftboundPlayableCards::isPayable`, la couche `not_payable`), la politique CPU (lesquelles taper), et le critère d'achèvement (« le pool couvre » ⇔ l'option sans source, `#pool-dabord`) | tout, mais son docblock doit cesser de dire qu'il énumère pour le front |
| `GameSessionPaymentTapTest` | le (d) `#coexistence` et toute assertion sur `pay:0` / `pay:1` | (a) (b) (c), et il gagne les assertions de `awaiting.detail` ci-dessous |
| `RefusalCodeTest` | les sites des classes retirées | zéro code orphelin — `ActionNotOffered` garde ses sites, aucun code n'est créé ici (la reprise et le sien sont 5.1.5) |

**Un endroit qui ne s'appelle pas `pay:{n}` et qui part quand même, parce que c'est le même rang
sous un autre nom** : `RiftboundPlayCardAction::play()` achève une carte dès que
`needsAPaymentDecision()` est faux, c'est-à-dire dès qu'il n'y a **qu'une** option — même si cette
option **tape une rune** (une carte à 1 Energy devant une seule rune prête est jouée en épuisant la
rune, sans que le joueur l'ait cliquée). C'est un choix pré-fait par le serveur, exactement ce que
le ⚖️ de 5.1 refuse (« *rien n'est énuméré, rien n'est choisi pour lui* », étape 3 de la séquence),
et `RiftboundPaymentAction` `#pool-seul` l'écrit déjà pour le tap : « *le critère est « le pool
couvre », jamais « il ne reste qu'une façon »* ». 5.1.3 aligne le play sur ce critère : **une carte
posée s'achève dans le pas si le pool couvre son coût, sinon elle reste Pending — quel que soit le
nombre de façons de la payer**. `needsAPaymentDecision()` devient « le pool ne couvre pas » (ou
disparaît au profit d'une lecture directe du solveur : l'option vide existe-t-elle ?).

Ce que ça change, et ce que ça ne change pas :

- **rien pour une machine** : elle tape avant de poser (5.1.1), donc le pool couvre au `play:` — la
  remesure `#duree-cpu-16` doit le prouver en restant identique, graine par graine ;
- **un pas de plus pour un joueur qui pose sans avoir tapé** une carte payable d'une seule façon :
  elle reste Pending et il tape (5.1.2), là où le moteur tapait pour lui. C'est la séquence
  décidée, et 5.3 la rendra visible (la carte grisée, C4) ;
- **`GameScenarioRunner::play()`** construisait une `PaymentOption` depuis les runes de la Base et la
  passait à `PlayCard::complete()` pour que la carte se paie en tapant à sa place. Il est sous
  `tests/`, il court sans corpus, et il a le droit d'appeler `Game/` directement : il **tape
  lui-même** ses runes par `AddAbilities` (le nombre voulu par le coût déclaré, dans l'ordre de la
  Base) puis appelle `complete()` qui paie depuis le pool. Les scénarios existants doivent rendre
  **la même suite d'identifiants de pas et le même état final** — un tap du runner n'est pas un
  pas de session, donc rien ne bouge dans la suite ; si quelque chose bouge, c'est un défaut à
  instruire, pas une fixture à réécrire.

#### Ce qui arrive : `awaiting.detail` pour `pay`

Quand `awaiting.kind` vaut `pay`, la projection porte un `detail` — **ce qui reste à payer**, jamais
des options, jamais des runes :

```json
"awaiting": {"kind": "pay", "seat": 0, "rule": "444", "detail": {"energy": 2, "power": {"fury": 1}}}
```

- **`energy`** : le Total Cost en Energy moins l'Energy du pool, borné à 0 ; **`power`** : par
  domaine, ce qui reste dû, les domaines à 0 **absents** (`{}` quand plus rien n'est dû en Power).
  Les deux clefs sont **toujours** présentes quand `kind` vaut `pay` — un `detail` absent ne doit
  pas se lire comme « rien à payer », puisqu'un item Pending est par définition impayé ;
- **une seule source** : le coût est celui de l'item Pending tel que `RiftboundPlayCardAction`
  le résout déjà (`CardCost` depuis le corpus, `#un-seul-site` de la résolution) ; la projection
  demande le reste-à-payer à cette classe (ou à `PlayCard`, si le `CardCost` est porté par l'item)
  et **ne recalcule rien** depuis le coût imprimé. Après un tap, le même `detail` se relit un cran
  plus bas ; quand il tombe à `{energy: 0, power: {}}` le play s'est achevé dans le pas et
  l'attente n'est plus `pay` — donc ce couple ne s'observe jamais servi ;
- **la forme ne nomme ni rune ni option**, et c'est le contrat que « *Ce que le contrat de 5.1
  doit laisser OUVERT* » exige : la 357.2 fait payer « *any non-standard Cost … in any order* », et
  un `discard`, un `kill` comme coût additionnel entreront un jour **à côté** d'`energy` et de
  `power`, dans le même objet, sans réécrire ce que ce commit sert. Le test de forme ci-dessous
  verrouille les deux clefs **exactement**, pour qu'une troisième soit un geste et pas une dérive ;
- **`Brazen Buccaneer` (ogn-002-298) est la carte de contrôle de cette forme**, désignée par
  Raulnet : « *As you play me, you may discard 1 as an additional cost. If you do, reduce my cost
  by :rb_energy_2:* » — un `additional_cost` optionnel dont la conséquence est un `cost_modifier`
  de −2 Energy sur son propre coût de jeu (356.2 puis 356.1). Son reste-à-payer est **6 ou 4**
  selon une décision que le joueur prend à l'étape 3 du Process of Play, avant tout paiement : un
  `detail` calculé depuis le coût imprimé serait faux dès qu'il défausse. Elle est **refusée**
  aujourd'hui (`RiftboundEffectCompiler`, `UnsupportedAbility: additional_cost`, 50 cartes) et
  **5.1.3 ne la rend pas jouable** — « défausses-tu ? » est une attente `choice` sans producteur,
  chantier de la tranche 7 —, mais elle borne la forme : un test **daté** affirme qu'elle reste
  refusée sous ce motif exact et écrit ce que sa jouabilité demandera (décider le coût additionnel
  **avant** de servir le reste-à-payer ; la 357.2 pour poser le `discard` dans le même `detail`).
  Le jour où le refus tombe, ce test rougit et dit où aller.

#### Le journal, inchangé et à vérifier

- un tap humain sous l'attente `pay` s'écrit toujours `kind: pay` (l'attente à laquelle il répond),
  `rule` du geste (429.2 / 164.2.b), `decidedBy: null` — c'est 5.1.2, mot pour mot ; ses
  `alternatives` ne portent plus que des `add:*` ;
- le chemin CPU n'écrit plus **aucune** ligne `kind: pay` (déjà vrai depuis 5.1.1, `553 → 0`) et
  n'en a plus le code ;
- `.agent/database.md` (« *`kind = pay` n'a plus de producteur CPU, et il en garde un humain jusqu'à
  la sous-tranche 5.1.3* ») et `.agent/moteur.md` (le bullet `pay`, les mentions de `pay:{n}` et
  de 5.1.3) sont mis à jour dans le même commit — dire ce que 5.1.3 a réellement laissé (le genre,
  le producteur humain par les taps) et non « supprimé » en bloc.

#### Ce qui le prouve

| Test | Ce qu'il tient |
|---|---|
| `GameSessionPaymentTapTest` (repris) | pose à pool vide → `awaiting.detail = {energy: N, power: {…}}` ; un tap → le détail baisse d'autant ; le dernier tap → le play s'achève dans le pas et `awaiting.kind` n'est plus `pay` ; le tap de l'autre siège → `not_your_seat` (déjà là) ; **aucun** identifiant `pay:` dans `legalActions` ni dans `alternatives` |
| un test d'absence, corpus d'API | sur les réponses des tests d'API existants qui traversent une attente `pay` (`GameSessionPlayCardTest`, `GameSessionPaymentTapTest`), aucun `id` ne commence par `pay:` — un `str_starts_with` sur toute la liste, pas sur deux entrées choisies |
| `RiftboundPlayCardActionTest` (nouveau cas) | une carte payable d'**une seule** façon qui tape une rune, pool vide → l'item reste **Pending**, la rune reste **prête**, l'attente est `pay` ; la même carte, pool couvrant → un pas, sur le Board |
| test de forme du `detail` | les clefs sont exactement `energy` et `power`, `power` ne porte que des domaines à montant > 0 ; le docblock dit pourquoi la liste est fermée aujourd'hui et ouverte demain (357.2) |
| test daté `Brazen Buccaneer` | ogn-002-298 est refusée par le compilateur sous `UnsupportedAbility` / `additional_cost` ; le message du test nomme ce que sa jouabilité demandera |
| `AwaitingKindProducerTest` | vert sans changement de `producers()` : `Pay` est toujours produit (projection, `RiftboundApplySessionAction`) |
| `RefusalCodeTest` | zéro code orphelin, aucun code ajouté |
| `GameScenarioTest` (la famille) | mêmes suites de pas, mêmes états finaux, avec un runner qui tape par `AddAbilities` |
| `make stan`, `make cs-check`, `make test` complet, `make js` | verts ; `phpstan-baseline.neon` ne grossit pas |

**La mesure** : la remesure `#duree-cpu-16` reproduite à l'identique — 30 graines, même paire, mêmes
agrégats **et graine par graine** (62,4 / σ 17,3, 30/30, 657 cartes jouées, 3 697 taps, 21 choix
de cible, 107 kills, 29-1, 24 463 snapshots, 8 201 décisions dont 0 `kind: pay`). Une machine ne
passe plus par cette branche depuis 5.1.1 ; si un chiffre bouge, le retrait a changé une décision
et pas seulement une forme. Faite après fusion, sur l'arbre principal (le script vit hors dépôt,
`.local/measure/`).

**Ce que 5.1.3 laisse à 5.1.4 et 5.1.5, nommé** : l'origine sur l'item Pending et le Chosen
Champion (5.1.4) ; la reprise 444.2.a → 358, son `RefusalCode`, et la question des runes datées sur
l'item (5.1.5). Le `detail` de cette sous-tranche est ce que le bandeau de 5.3 affichera — « le
pool ne couvre pas : 2 Energy, 1 Fury » — sans rien recalculer.

#### 5.1.3 — livrée (2026-08-18)

**Ce qui a changé, en une phrase** : `pay:{n}` n'existe plus nulle part, l'attente `pay` sert
`awaiting.detail = {energy, power}` — ce qui **reste** à payer —, et une carte posée ne s'achève
dans son pas que si le Rune Pool couvre son coût, **quel que soit le nombre de façons de le payer**.

##### Ce qui est parti, et où

| Site | Ce qui a disparu |
|---|---|
| `RiftboundPaymentActions` | la classe entière (`forOptions()`, `actionId()`, `parse()`, `optionFor()`, `spent()`) |
| `RiftboundSeatOffer` | le paramètre `$options` de `paymentActions()` / `assertLegalPayment()`, la dépendance à l'énumérateur, et l'assemblage des deux listes (`#plus-de-rangs`) |
| `RiftboundPaymentAction` | la seconde réponse de `perform()` ; un identifiant qui n'est pas un `add:` y lève désormais (l'appartenance est contrôlée en amont) |
| `RiftboundPlayCardAction` | `pendingOptions()`, `paymentActionsFor()`, la `PaymentOption` de `pay()` et de `finish()` |
| `RiftboundAdvanceSession` | `payCard()` — la branche CPU de la 444 est un `throw` d'une ligne, `#inatteignable` |
| `PlayCard` | la `PaymentOption` de `complete()`, la boucle d'activation de `pay()`, **et la dépendance `AddAbilities`** — payer est un retrait du pool et rien d'autre (444.1, `#depuis-le-pool`) |

**`PaymentSolver` et `MostRunesReadyPolicy` n'ont pas bougé d'une ligne**, ce que le cadrage
annonçait : le solveur garde ses trois lecteurs légitimes (l'offre, la politique CPU, le critère
d'achèvement) et la politique choisit toujours **quelles runes**.

##### Ce qui est arrivé : `awaiting.detail`

`RiftboundPlayCardAction::remainingCost()` rend `{energy, power}` — le Total Cost moins le pool,
borné à 0, les domaines à 0 **absents** —, et la projection le sert sous `kind: pay` et sous ce
genre seul. Le coût vient d'**un seul site** : `RiftboundPlayableCards::costOf()`, extrait pour
l'occasion et appelé aussi bien par l'offre que par le reste-à-payer, parce que la 356 rendra ce
coût modifiable et que deux lectures divergeraient ce jour-là.

##### Trois choses trouvées en l'écrivant

- **`pending()` ne pouvait PAS servir de source au reste-à-payer**, et c'est le seul vrai piège de
  la sous-tranche : elle traverse `among()`, donc elle rend `null` dès que la carte cesse d'être
  **payable** — ce qu'un recyclage mal placé produit au milieu d'un paiement. Or c'est exactement
  l'état où un joueur a besoin de lire ce qu'il doit. D'où `pendingCost()`, qui répond au **coût**
  sans poser la question de la jouabilité (`RiftboundPlayableCards` `#cout-sans-payabilite`) ;
- **`detail.spent` est parti avec la `PaymentOption`**, et le remplacer par un `paid: bool` était
  la seule issue honnête : depuis que le paiement ne consomme que du Rune Pool, la liste des runes
  « dépensées par le paiement » aurait été **toujours vide**. Ce que le journal perd, il l'avait
  déjà ailleurs et mieux : chaque tap est un pas journalisé qui nomme la carte qu'il paie
  (`detail.paysFor`) ;
- **la branche CPU de la 444 lève au lieu de disparaître.** Le cadrage disait « la méthode, la
  branche, la `LogicException` » ; retirer la branche entière l'aurait fait tomber dans celle des
  Reactions, c'est-à-dire offrir à un siège CPU une passe de Priority que personne ne détient
  (312.1.b) — un défaut silencieux là où il en faut un bruyant. La méthode et son énumération sont
  bien parties ; il reste un `throw` d'une ligne dans le `match`.

##### Ce que les tests tiennent

| Test | Ce qu'il constate |
|---|---|
| `GameSessionPaymentTapTest` (repris) | l'attente n'offre que les taps, `awaiting.detail` vaut 3 puis 2 puis 1, le dernier tap achève le play **et fait disparaître `detail`** ; `assertNoPaymentRankIn()` balaie `legalActions` **et** `alternatives` |
| `…::test_the_remaining_cost_names_exactly_energy_and_power` | les clefs sont **exactement** `energy` et `power`, et un domaine à 0 est absent (`#forme-detail`) |
| `RiftboundPlayCardActionTest` (neuf, 4 cas) | une seule façon de payer + pool vide → item Pending, runes **prêtes**, `paid: false` ; le même plateau avec 3 Energy en pool → un pas, l'unité sur le Board ; plus le test **daté** `Brazen Buccaneer` |
| `GameSessionPlayCardTest` (repris) | `test_a_single_way_to_pay_is_no_longer_applied_without_asking` — le test dit désormais l'inverse de ce qu'il disait, et son renversement **est** la décision |
| `RiftboundSeatOfferTest` (repris) | l'offre de paiement porte **24 identifiants et pas un de plus** — les taps, et rien d'autre |
| `RefusalCodeTest` | `RiftboundPaymentActions` a quitté le recensement ; **aucun code ajouté**, `ActionNotOffered` garde ses cinq autres sites |
| `AwaitingKindProducerTest` | vert **sans que `producers()` bouge** : `Pay` est toujours cité par la projection et par `RiftboundApplySessionAction` |
| `GameScenarioTest` (la famille) | mêmes suites de pas et mêmes états finaux, avec un runner qui tape lui-même par `AddAbilities` (`GameScenarioRunner` `#tape-lui-meme`) |

**Compteurs** : `make test` 1 490 → **1 494** (33 848 → **33 860**), suite `engine` 710 → **714** ;
`make test-suites-check` : 1 494 = 714 + 195 + 497 + 88. `make stan` sans rien de neuf et
`phpstan-baseline.neon` inchangé, `make cs` sans diff, `make js` vert (`js-check` + 100 tests
`js-test`) — **aucune ligne de `public/js/` n'a bougé**, ce que le cadrage annonçait : le front n'a
jamais lu `pay:{n}`.

##### Le montage des tests d'API a dû TAPER, et c'est un renseignement

Quatre fichiers d'API (`GameSessionPlaySpellTest`, `GameSessionTargetTest`, `GameSessionTriggerTest`,
`GameSessionPlayCardTest`) posaient leurs cartes sur un Rune Pool **vide** en comptant sur le moteur
pour taper à leur place. Ils tapent désormais eux-mêmes — par `AddAbilities` dans le montage, ou par
`POST /action` quand c'est le geste humain qui est mesuré. Deux choses en sont sorties :

- **le tap doit venir APRÈS `openMainPhase()`**, jamais avant : la 316.3 vide le Rune Pool à
  l'entrée en Main Phase, donc un montage qui remplit d'abord ne laisse rien. Trouvé en une
  exécution, et c'est le genre de fait qu'aucune lecture ne donne ;
- **un coût en Power demande un RECYCLAGE et pas un épuisement** (164.2.a contre 164.2.b), donc les
  montages de `Progress Day` et de `Vengeance` recyclent la ou les premières runes. Ces deux
  fixtures décrivaient un plateau que le solveur savait résoudre et qu'aucun joueur n'avait joué ;
  elles décrivent maintenant l'état d'après les gestes.

**La mesure CPU vs CPU — FAITE le 2026-08-19 après fusion, sur l'arbre principal, et IDENTIQUE** :
30 graines, même paire, **0 écart** sur les agrégats comme graine par graine (demi-tours, cartes,
taps, cibles, kills, Burn Out, gagnant, snapshots, décisions) contre le fichier de la 5.1.1 —
62,4 / σ 17,3, 657 cartes jouées, 3 697 taps, 21 choix de cible, 107 kills, 29-1, 24 463 snapshots,
8 201 décisions dont 0 `kind: pay`. Une précision de lecture : le script compte **14** parties dont
le dernier pas porte un Burn Out et **16** sans, dans les deux fichiers — c'est son critère
(`endedOnBurnOut` = un Burn Out sur le pas final), pas celui du « 30/30 par les points » de
`#duree-cpu-16`, qui compte la source du point gagnant ; les deux ne se contredisent pas et le second
n'a pas été remesuré ici. Le chemin d'une machine n'est
pas traversé — elle tape avant de poser depuis 5.1.1, donc le pool couvre au `play:` — et c'est
désormais **vérifié** plutôt qu'affirmé.

##### Ce que 5.1.3 laisse à 5.1.4 et 5.1.5, inchangé

L'origine sur l'item Pending et le Chosen Champion (5.1.4) ; la reprise 444.2.a → 358, son
`RefusalCode`, et la question des runes datées sur l'item (5.1.5).


### 5.1.4 — cadrée (2026-08-19) : l'origine est une DONNÉE de l'item Pending, et le Chosen Champion se joue depuis sa zone

**Ce qu'elle ouvre** : la seconde zone d'origine du Process of Play. La 354 dit « *Move the card
from its **current zone** to the Chain* » — jamais « from hand » —, la 419.1.a nomme les deux zones
par défaut (« *a player can only Play cards from their hand or their Chosen Champion zone* ») et la
108.3.d le redit du côté de la zone (« *The Chosen Champion can be played from here as normal,
following the rules of Playing a Card* »). `PlayCard::fromHand()` était donc une lecture **plus
étroite** que la règle, et `RefusalCode::NotInHand` l'écrivait dans son propre docblock (« *une carte
jouée depuis une autre zone — le Chosen Champion de la Champion Zone … — est un chantier nommé, pas
ce refus-ci* »). C'est ce chantier, et la roadmap le résume depuis la task-03 : « *même processus,
autre zone d'origine* ».

**Pourquoi maintenant et pas dans 5.1.5** : la reprise (444.2.a → 358.5, « *the actions taken in this
process are undone* ») doit rendre la carte **d'où elle vient**, et 5.2 pose déjà depuis la main —
« la Champion Zone comme seconde origine attend 5.1.4 ». Écrire l'origine « main » en dur dans la
reprise aurait été à défaire ici ; l'écrire ici d'abord fait de 5.1.5 une lecture et non un choix.

**Un commit, ses tests, sa mesure**, comme les trois précédentes. **Deux lignes de `public/js/`, et
pas une de plus** (⚖️ Raulnet, 2026-08-19, voir `#projection-champion`) : `board.js single()` lit un
champ qui change de forme, et `api.js` corrige une phrase de refus. Aucune des deux ne **décide** —
le glisser depuis la case champion est une 5.2.x, nommée par la 5.2 elle-même.

#### Ce qui arrive : `origin` sur l'item

<a id="origin-sur-l-item"></a>
`ChainItem` gagne un champ **`origin`** — la zone d'où la carte est partie (`ZoneId::Hand` ou
`ZoneId::ChampionZone`), `null` pour une **capacité** (sa source ne bouge pas, `ChainItem` `#zone`).
Trois choses à tenir, chacune pour une raison :

- **c'est un FAIT et pas un `choice`** : la 355 réserve `choices` aux décisions de l'étape 2, et la
  carte ne choisit pas d'où elle vient — `begin()` le constate. Un champ nommé, à côté de
  `sourceAbilityIndex`, qui est un fait du même genre ;
- **il est sérialisé, donc le schéma monte : `Boardgame::SCHEMA_VERSION` 1.13 → 1.14**, justifié
  dans le docblock de la constante comme les treize précédents. Un payload 1.13 se lit `origin =
  hand` pour un item-carte et `null` pour une capacité, et c'est la lecture **EXACTE** et non un
  défaut : aucun 1.13 ne peut porter autre chose, la main ayant été la seule origine ;
- **`jsonSerialize()` / `fromArray()` sont le seul endroit qui le lise et l'écrive**, et un test de
  `ChainTest` tient l'aller-retour et la lecture tolérante d'un item 1.13.

`PlayCard::begin()` **remplace `fromHand()` par `fromOrigin()`** : la carte est cherchée dans la main
de ce siège, puis dans sa Champion Zone, et le refus cite la **419.1.a** (la règle qui borne les
origines) là où il citait la 354. **`RefusalCode::NotInHand` garde son nom et sa valeur** — c'est un
vocabulaire fermé, miroité par la table `REFUSALS` d'`api.js`, et le seul cas atteignable est un
client qui contourne la liste — mais son docblock cesse de dire « ce chantier est nommé, pas ce
refus-ci » et dit ce qu'il refuse désormais : ni la main ni la Champion Zone de ce siège
(419.1.a). La phrase d'`api.js` suit (« *Cette carte n'est ni dans votre main ni dans votre Champion
Zone.* ») — c'est la seconde des deux lignes de JS. La zone d'origine est retirée par le **même**
geste qu'aujourd'hui (`remove()` sur la zone trouvée), l'item porte `origin`, et le reste de
`begin()` ne bouge pas : timing (338.1.a.2), Location (355.2.a), émission de `card_played` (419.1 —
jouer le Chosen Champion **est** jouer une carte, `Lecturing Yordle` compte aussi celle-là).

**Ce que le champ ne fait PAS encore, et qu'il faut savoir** : rien ne le relit dans cette
sous-tranche, hors le journal et les tests. Son premier lecteur de règle est 5.1.5 — la reprise —,
qui rendra la carte à `origin`. Deux règles à lire ce jour-là et pas aujourd'hui : la 108.3.c (« *The
Chosen Champion cannot be returned to this zone by normal means* ») et la 108.3.c.1 (« *only … if
there is not a card already in this zone* »). Défaire un Process of Play (358.5) n'est pas un « moyen
normal » de retour, et la zone est vide puisque la carte vient d'en sortir — les deux conditions
sont satisfaites par construction, ce qui est ce que 5.1.5 devra écrire.

#### Ce qui arrive : l'offre gagne la Champion Zone

`RiftboundPlayableCards::verdicts()` balaie **la main puis la Champion Zone** de ce siège, dans cet
ordre, et rien d'autre ne change dans la cascade — le Chosen Champion est une unité (103.2.a.2), donc
il a une sorte de Chain Item (351.1), un texte à compiler (340.1), un coût à couvrir (444) et ses
Locations (355.2.a). `find()`, `of()` et le chemin humain suivent sans une ligne : c'est le point
d'avoir un seul passage.

- **L'ordre est une DÉCISION nommée et arbitraire** (le cadrage, 2026-08-19) : la main d'abord,
  parce que la liste d'aujourd'hui en devient un **préfixe** et que `FirstPlayThenFirstMovePolicy`
  (« la première offerte », `#aveu`) vide donc sa main avant de jouer son champion. C'est un aveu de
  plus dans un nom qui en porte déjà trois, pas une stratégie — et sur les deux decks de la mesure
  de référence il ne change **rien** (voir la mesure) ;
- **`RiftboundHandView::describe()` décrit déjà n'importe quelle `CardInstance`** (le Trash passe
  par lui) : aucune seconde description. Le nom de la vue est plus étroit que ce qu'elle fait — à
  laisser tel quel, la renommer coûterait plus qu'elle ne ment ;
- **`UnplayableHandCard` / `UnplayableReason::NotPlayableFromHand`** ne bougent pas : un Chosen
  Champion est toujours une unité, donc il n'atteint jamais ce refus-là. Si un test le montre
  atteignable, c'est un défaut à instruire, pas une raison à renommer ;
- **`RiftboundPlayCardAction::assertExecutable()`** lit `hand->find()` et se tait sinon : il doit
  chercher **aux deux origines** de la 419.1.a, sinon un champion refusé par le compilateur passerait
  ce garde en silence — et c'est le seul autre site qui lisait la main en dur.

<a id="projection-champion"></a>
#### Ce qui arrive : la projection sert le champion comme une carte — ⚖️ tranché (Raulnet, 2026-08-19)

`seats[i].champion` cesse d'être un cardId nu (`firstCardId()`) et devient **une carte décrite**, de
la même forme qu'une entrée de `hand` ou de `trash` (`RiftboundHandView::describe()` — `instanceId`,
`cardId`, nom, image, coût, types…). **Servie pour les DEUX sièges** — la 108.3.e en fait de
l'information **publique** — et `null` quand la zone est vide (le champion a été joué).

**`unplayable` y est posé pour le siège qui regarde, et ABSENT pour l'autre**, et l'absence n'est pas
un détail : sur la main, `null` veut dire « le moteur l'offre » (`.agent/routing.md`), donc servir
`unplayable: null` sur le champion d'en face affirmerait qu'on peut le jouer, alors que la question
n'a simplement pas été posée — les verdicts sont calculés pour le spectateur seul (`$blocks`). Absent
= « pas ta question », `null` = « offert », objet = « refusé, et voici pourquoi ». Un test tient les
trois formes. Le champion **du spectateur** sort du **même passage** que sa main (`annotate()` sur
`[champion]`), ce qui est le contrat de `#verdicts` : compter « pourquoi » là où l'on décide « quoi ».

**Le seul lecteur JS adapte sa lecture** : `board.js single(side, 'champion', view.champion)` reçoit
un objet et lit `.cardId` (la Legend reste un cardId — elle ne se joue pas, et l'asymétrie est
celle de la 108.3.d). C'est une lecture, pas une décision, et un test `node:test` du rendu tient les
deux formes si `board.js` en a un ; sinon l'E2E existant (`session-skeleton.spec.js`, l'`img` de la
case champion) suffit à voir qu'elle s'affiche encore. **Ce que ça prépare sans le faire** : la
5.2.x qui fera de `[data-zone="champion"]` une source de glissé aura son `instanceId` dans le DOM,
et son `unplayable` pour le `console.info` de mise au point.

`legend` ne bouge pas : un seul champ change de forme, celui qui en avait la raison.

#### Le journal

Le `detail` d'un pas `play:` porte **`origin`** (`hand` / `champion_zone`, la valeur de `ZoneId`) à
côté de `location`, `cost`, `paid` — c'est ce que 5.1.5 relira, et c'est ce qui rend lisible après
coup qu'un siège a joué son champion et non une copie de sa main (103.2.a.3 : une copie au main deck
est **aussi** le Chosen Champion, donc le nom de la carte ne le dit pas). Aucune ligne de
`.agent/database.md` n'a à bouger pour ça — `detail` est du plugin, opaque au Core.

#### Le scénario rejouable et le runner

`GameScenarioRunner::play()` prend `hand->cards()[0]` : il gagne un intent `from: champion` (ou un
verbe distinct — au choix de l'agent, pourvu que l'intent le **déclare** et ne le devine pas) qui joue
la carte de la Champion Zone du siège par le même `PlayCard::begin()`. Un scénario nouveau dans le
provider — *« the Chosen Champion is played from its zone »* — constate : la carte quitte la Champion
Zone, entre sur le Board **épuisée** (359.2.c) à la Location déclarée, l'item portait
`origin: champion_zone`, la zone est vide, et le reste de la suite de pas est celle d'une unité de la
main. **Les scénarios existants rendent la même suite d'identifiants de pas et le même état final** —
si quelque chose bouge, c'est un défaut à instruire.

#### Ce qui le prouve

| Test | Ce qu'il tient |
|---|---|
| `PlayCardTest` (repris) | `begin()` depuis la Champion Zone : la carte va sur la Chain, l'item porte `origin = champion_zone`, la zone est vide ; depuis la main : `origin = hand` ; une carte qui n'est ni dans l'une ni dans l'autre → `NotInHand`, règle **419.1.a** ; une capacité → `origin = null` |
| test de sérialisation (`ChainItem` / `Boardgame`) | aller-retour d'`origin` ; un item écrit sans le champ se lit `hand` (carte) / `null` (capacité) — la lecture 1.13, exacte |
| `RiftboundPlayableCardsTest` (repris + neuf) | un plateau à champion **exécutable** en zone (`Jinx, Rebel`, ogn-202-298) et le pool qui couvre → il est offert, **après** la main, avec ses Locations ; le même à pool vide → `unplayable` `not_payable` ; un champion **refusé** par le compilateur (`Lux, Crownguard`) → `not_executable`, jamais offert ; les DEUX listes du corpus (24 / 27) **inchangées** — le balayage `wholeCorpus()` met le corpus en main, la Champion Zone y est vide |
| `RiftboundPlayCardActionTest` (neuf cas) | `assertExecutable()` refuse un champion non compilable posé en Champion Zone (340.1) — le garde qui se taisait |
| `RiftboundSessionProjectionPublicZonesTest` (repris — la Champion Zone est publique, 108.3.e) | `champion` est une carte décrite pour les deux sièges ; `unplayable` présent pour le spectateur (objet ou `null`), **clef absente** pour l'autre ; `null` quand la zone est vide ; `legend` toujours un cardId |
| `GameSessionStateControllerTest` / `GameSessionControllerTest` (repris) | les deux fixtures qui affirment `'champion' => [$cards[1]]` suivent la forme — et un test d'API joue le champion par `POST /action` (`play:{instance du champion}:base`) sur un montage à pool couvrant, puis lit `detail.origin = champion_zone` dans le journal et `champion: null` dans l'état |
| `GameScenarioTest` (la famille) | le scénario neuf ci-dessus ; les autres inchangés, pas et état final |
| `RefusalCodeTest` | zéro code ajouté, zéro orphelin ; `NotInHand` garde ses sites |
| `AwaitingKindProducerTest` | vert sans changement — aucun genre d'attente n'est touché |
| `js-test` / `js-check` | verts ; le rendu de la case champion, si un test de `board.js` existe, tient l'objet ; `api.js` : la phrase de `not_in_hand` cite les deux zones |
| `make stan`, `make cs-check`, `make test` complet, `make js` | verts ; `phpstan-baseline.neon` ne grossit pas |

**La mesure — deux nombres, et le premier est un contrôle** :

- **la remesure `#duree-cpu-16` reproduite à l'identique**, graine par graine (62,4 / σ 17,3, 30/30,
  657 cartes jouées, 3 697 taps, 21 choix de cible, 107 kills, 29-1, 24 463 snapshots, 8 201
  décisions). C'est attendu et c'est **mesuré d'avance** : sur les 36 decks du corpus, **2 seulement**
  ont un Chosen Champion que le compilateur accepte (`endless_jinx`, `endless_riches_jinx` —
  `Jinx, Rebel`, ogn-202-298, dont le déclencheur « *when you discard* » est inerte faute de
  producteur), et ni `Lux Proving Grounds` (`Lux, Crownguard`, `unsupported_ability`) ni
  `Garen Proving Grounds` (`Garen, Commander`, `unsupported_ability`) n'en font partie. Sur le corpus
  entier : **295** unités Champion, **8 cartes / 5 noms** exécutables (`Aphelios, Exalted`,
  `Fiora, Worthy`, `Hwei, Brooding Painter`, `Jinx, Rebel` — toutes « exécutables sans rien
  exécuter »), toutes les autres refusées sous les motifs que `riftbound:effects:coverage` compte
  déjà. Si un chiffre de la remesure bouge, l'offre a changé une décision qu'elle ne devait pas
  changer ;
- **une partie CPU vs CPU où le champion est JOUÉ** — `endless_jinx` contre l'un des deux decks de
  référence, quelques graines : le journal doit porter au moins un `play:` dont `detail.origin` vaut
  `champion_zone`, sur l'instance `p{n}:ogn-202-298:0` (ou `202a`). C'est la preuve que la 419.1.a
  a un producteur en partie réelle et pas seulement en test — publiée avec son nombre de parties, ses
  graines, et le tour moyen auquel le champion sort. Faite après fusion, sur l'arbre principal, avec
  le script hors dépôt (`.local/measure/`).

**Ce que 5.1.4 laisse à 5.1.5, nommé** : la reprise 444.2.a → 358.5 et son `RefusalCode`, qui rend
la carte à `origin` (108.3.c.1 satisfaite par construction, à écrire) et les runes dont le produit
est encore intact (`AddAbilities` `#undo`), plus la question des runes datées sur l'item. **Et à une
5.2.x** : la case champion comme source de glissé — l'`instanceId` sera dans le DOM dès cette
sous-tranche, il ne manquera que l'écoute.

**Ce que 5.1.4 n'ouvre PAS, et qu'il ne faut pas lui faire dire** : le « statut de Chosen
Champion » de la 103.2.a.3 (une copie au main deck compte aussi) — aucune règle exécutable ne le
lit ; les zones d'origine **au-delà** de la 419.1.a — le Trash d'`Immortal Phoenix` (« *play me from
your trash* », 383.2.c.1) et la Facedown Zone d'une carte `[Hidden]` (811.1.d) restent les
chantiers nommés de la roadmap, et `fromOrigin()` doit rester une liste de **deux** zones, pas une
recherche dans toutes.


#### 5.1.4 — livrée (2026-08-19)

**Ce qui a changé, en une phrase** : le Process of Play a sa **seconde zone d'origine** — le Chosen
Champion se joue depuis la Champion Zone (419.1.a, 108.3.d) —, l'item Pending porte **d'où la carte
est partie** (`ChainItem::$origin`, schéma **1.14**), et la projection sert le champion comme une
carte décrite plutôt que comme un identifiant nu.

##### Ce qui est arrivé, site par site

| Site | Ce qui a changé |
|---|---|
| `ChainItem` | `$origin` (`ZoneId::Hand` \| `ZoneId::ChampionZone` \| `null` pour une capacité), sérialisé, lu tolérant |
| `Boardgame::SCHEMA_VERSION` | **1.13 → 1.14**, justifiée dans le docblock de la constante comme les treize précédentes |
| `PlayCard::begin()` | `fromHand()` → `fromOrigin()` : la main **puis** la Champion Zone, une liste de deux zones et jamais une boucle ; la carte est retirée de la zone où on vient de la **trouver** |
| `RefusalCode::NotInHand` | nom et valeur **inchangés** ; règle citée `354` → **`419.1.a`**, et le docblock cesse de renvoyer cette zone à « un chantier nommé » |
| `RiftboundPlayableCards::verdicts()` | balaie la main puis la Champion Zone, `among()` inchangé — un seul passage pour deux zones |
| `RiftboundPlayCardAction::assertExecutable()` | cherche aux **deux** origines ; c'était le seul autre site qui nommait une zone |
| `RiftboundPlayCardAction::outcome()` | `detail.origin` à côté de `location`, `cost`, `paid` |
| `RiftboundSessionProjection` | `seats[i].champion` devient une carte décrite (`champion()`), pour les deux sièges |
| `public/js/session/board.js` | `single()` lit la forme reçue — un identifiant pour `legend`, un objet pour `champion` |
| `public/js/session/api.js` | la phrase de `not_in_hand` cite les deux zones |
| `GameScenarioRunner` | l'intent `play` gagne `from`, **déclaré** et jamais deviné (`#origine-declaree`) |

##### Trois choses trouvées en l'écrivant

- **`sourceAbilityIndex` n'est PAS le discriminateur « carte ou capacité »**, et la lecture
  tolérante l'a fait dire tout de suite. Le premier jet lisait un payload 1.13 comme
  « `sourceAbilityIndex === null` donc c'est une carte, donc elle vient de la main » — ce qui est le
  contrat que `ChainItem` `#quelle-capacite` écrit, mais **pour l'item que le détecteur pose
  complet**. `BoardgameSerializationTest` monte une capacité sans index, et cet item s'est relu
  « venu de la main » : une reprise l'aurait rendu à une main où il n'a jamais été. Le
  discriminateur est `kind` (328/400), qui est servi et ne peut pas manquer ;
- **`isset()` confond « absent » et « `null` »**, et c'est exactement la distinction dont ce champ
  vit : la clef **absente** identifie un 1.13, la clef **présente** se relit telle quelle. La
  lecture passe par `array_key_exists()`, sans quoi un item qu'on venait d'écrire à `null` se
  relisait « venu de la main » — un aller-retour qui n'en est pas un ;
- **les deux fixtures que le cadrage annonçait (`'champion' => [$cards[1]]`) n'avaient rien à
  voir** : ce sont des sections de **liste de deck**, pas des assertions de projection. Rien ne
  vérifiait la forme de `seats[i].champion` avant cette sous-tranche, ce qui est précisément
  pourquoi elle pouvait changer sans qu'un test rougisse. Trois tests neufs la tiennent désormais.

**Une mesure du cadrage était fausse d'un nom, et elle est corrigée ici plutôt que recopiée** : il
annonçait « 8 cartes / **5** noms » exécutables ; le balayage en rend **4** — `Aphelios, Exalted`
(3 impressions), `Fiora, Worthy` (2), `Hwei, Brooding Painter`, `Jinx, Rebel` (2). Le compte de
**cartes** était juste, c'est le regroupement par nom qui ne l'était pas ; les deux autres chiffres
(295 unités Champion, 2 decks sur 36) sont reproduits à l'identique.

##### Ce que les tests tiennent

| Test | Ce qu'il constate |
|---|---|
| `PlayCardTest` (repris + 2 neufs) | `begin()` depuis la Champion Zone : la carte va sur la Chain, l'item porte `origin = champion_zone`, la zone est vide, elle entre épuisée à la Location choisie ; depuis la main : `origin = hand` ; ni l'une ni l'autre → `NotInHand`, règle **419.1.a** ; une capacité → `origin = null` |
| `BoardgameSerializationTest` (2 neufs) | l'aller-retour d'`origin` ; un item écrit **sans la clef** se lit `hand` (carte) / `null` (capacité) — la lecture 1.13, exacte, et clefée sur `kind` |
| `RiftboundPlayableCardsTest` (3 neufs) | `Jinx, Rebel` en zone avec un pool couvrant → offert **après** la main, avec ses Locations ; pool vide → `cost_not_payable` ; `Lux, Crownguard` → couche `not_executable`, jamais offert. **Les deux listes de corpus sont INCHANGÉES (24 / 27)** — le balayage met le corpus en main et la Champion Zone y est vide |
| `RiftboundPlayCardActionTest` (2 neufs) | le garde `assertExecutable()` refuse un champion non compilable posé en Champion Zone (340.1) — il se taisait ; et il reste muet sur une carte qu'aucune des deux origines ne porte |
| `RiftboundSessionProjectionPublicZonesTest` (3 neufs) | `champion` est une carte décrite pour les deux sièges ; `unplayable` **présent** pour le spectateur, clef **absente** pour l'autre ; `null` quand la zone est vide ; `legend` toujours un identifiant de corpus |
| `GameSessionChosenChampionTest` (neuf, 2 cas) | le chemin HTTP entier : le champion est servi avec son `instanceId` et offert dans `legalActions`, puis joué par `POST /action` — la zone se vide, l'unité entre épuisée, et le **journal** porte `detail.origin = champion_zone` |
| `ReplayableScenarioTest` (1 scénario neuf) | *« the Chosen Champion is played from its zone »* — même suite de pas que son jumeau de la main, à ceci près que la main ne perd **pas** de carte (6 au lieu de 5). Les treize autres scénarios sont inchangés, pas et état final |
| `session-api.test.js` (1 neuf) | la phrase de `not_in_hand` nomme la main **et** la Champion Zone ; les 24 codes de `RefusalCode` ont toujours leur phrase |
| `RefusalCodeTest`, `AwaitingKindProducerTest` | verts sans changement — aucun code ajouté ni renommé, aucun genre d'attente touché |

**Compteurs** : `make test` 1 494 → **1 510** (33 860 → **33 930**), suite `engine` 714 → **730** ;
`make test-suites-check` : 1 510 = 730 + 195 + 497 + 88. `make stan` sans rien de neuf et
`phpstan-baseline.neon` **inchangé**, `make cs` sans diff, `js-check` vert, `js-test` 100 → **101**.

**La mesure, et le premier nombre est un contrôle** :

- **295 unités Champion** au corpus, **8 cartes / 4 noms** que le compilateur accepte
  (`Aphelios, Exalted` ×3, `Fiora, Worthy` ×2, `Hwei, Brooding Painter`, `Jinx, Rebel` ×2, toutes
  « exécutables sans rien exécuter »), et **2 decks sur 36** dont le Chosen Champion en fait partie
  (`endless_jinx`, `endless_riches_jinx`). Ni `Lux Proving Grounds` (`Lux, Crownguard`) ni
  `Garen Proving Grounds` (`Garen, Commander`) n'en sont, donc la remesure `#duree-cpu-16` est
  attendue **à l'identique**, graine par graine — et un chiffre qui bougerait dirait que l'offre a
  changé une décision qu'elle ne devait pas changer ;
- **la remesure de référence est IDENTIQUE** (faite le 2026-08-19 après fusion, sur l'arbre
  principal, contre la mesure post-5.1.3 prise le même jour) : 30 graines, **0 écart** sur les
  agrégats et graine par graine — 62,4 / σ 17,3, 657 cartes,
  3 697 taps, 21 cibles, 107 kills, 29-1, 24 463 snapshots, 8 201 décisions — et **0 pas `play:`
  d'origine `champion_zone`** sur les 30 parties, ce qui est le contrôle attendu ;
- **une partie CPU vs CPU où le champion est JOUÉ** — `Endless Jinx` contre `Garen Proving Grounds`,
  10 graines, même script (`DECK_ONE`/`DECK_TWO` par l'environnement, un compteur `championPlays`
  et le premier demi-tour où ça arrive) : **`Jinx, Rebel` sort dans 10 parties sur 10**, une fois par
  partie, au **demi-tour 4 à 7** (médiane 5, soit le 2e ou 3e tour de son siège — 5 Energy + 1 Power
  demandent 6 runes, la seconde en a une de plus par la 485.7), et chaque `play:` porte
  `detail.origin = champion_zone`. La 419.1.a a donc un producteur en partie réelle et pas seulement
  en test. Ce que ces dix parties disent **d'autre** ne se lit pas comme une force du champion :
  20,8 demi-tours (σ 0,9), 10-0 pour `Endless Jinx`, 30 cartes jouées **en tout** sur les deux
  sièges — `Endless Jinx` n'a presque rien d'autre d'exécutable et `Garen Proving Grounds` n'a ni
  retrait ni champion, donc le premier Conquer non contesté gagne, la mesure de la task-07 mot pour
  mot (« *une paire dont un seul camp peut agir ne mesure que la vitesse d'un Conquer non
  contesté* »). Le mulligan y est décidé par le plan (`keeps_for:chain_distance:event:card_played:d0`
  ×10) : `endless_jinx` a un playbook.

##### Ce que 5.1.4 laisse à 5.1.5 et à une 5.2.x

La reprise 444.2.a → 358.5 et son `RefusalCode` : elle rend la carte à `origin`, et les deux
conditions de la 108.3.c sont satisfaites **par construction** — défaire un Process of Play n'est
pas un « moyen normal » de retour, et la zone est vide puisque la carte vient d'en sortir. Restent
aussi les runes dont le produit est encore intact (`AddAbilities` `#undo`).

Et à une **5.2.x** : la case champion comme source de glissé. L'`instanceId` est dans le DOM depuis
ce commit — `face()` le pose dès qu'on lui donne la carte décrite — il ne manque que l'écoute.


### 5.1.5 — cadrée (2026-08-19) : la REPRISE — 444.2.a → 358.5, la carte revient d'où elle vient, les runes au produit intact reviennent

**Ce qu'elle referme** : la dernière porte de 5.1. Depuis 5.1.2, un joueur qui pose sans avoir tapé
laisse sa carte **Pending** et l'attente `pay` n'a qu'une sortie — payer. La 444.2.a en nomme une
seconde : « *If the instruction to Pay resources is part of paying costs for a card or ability,
choosing not to pay those resources will cause the act of playing the card or ability to be
undone.* » — et la 358.5 dit ce que « undone » veut dire : « *the actions taken in this process are
undone and the action is cancelled* ». C'est le ⚖️ de 5.1 (Raulnet) mot pour mot : « *double clic
droit = reprise carte + runes* ». Le geste lui-même (le clic) est **5.3** ; ici, le moteur, la
Command, et son contrat.

**⚖️ tranché (Raulnet, 2026-08-19) — option A : reviennent les runes dont le produit est ENCORE dans
le pool**, jamais « exactement celles tapées depuis la pose ». Rien n'est daté sur l'item, aucun
état de plus, le schéma reste **1.14**. Ce que ça coûte est dit et accepté : une rune tapée *avant*
la pose pour rien revient aussi (son produit est là), une rune tapée *pour* cette carte dont l'Energy
aurait servi entre-temps ne revient pas (rien ne l'a tapée « pour » elle — `AddAbilities` `#undo`,
la garde est la ressource). L'option B (dater les taps) reste **nommée** pour le jour où une mesure
montrerait que A trompe un joueur.

**Un commit, ses tests, sa mesure**, comme les quatre précédentes. **Aucune ligne de `public/js/`
sauf une** — la phrase du nouveau `RefusalCode` dans la table `REFUSALS` d'`api.js` (et son test) —,
le double clic droit étant 5.3.

#### Ce qui arrive : la Command `unplay:{instance}`

<a id="unplay"></a>
Une Command **nouvelle** au sens du lexique de `RefusalCode` (un geste de joueur que le moteur
traduit), légale **sous l'attente `pay` seulement**, sur l'item Pending **dont on est le
contrôleur** (337.1) — donc pour le siège que l'attente nomme, et lui seul (312.1.b : personne
d'autre n'a la parole). Elle rejoint les `add:*` dans `RiftboundTurnActions::forPayment()` (règle
**444.2.a**, type `pay`), donc dans `RiftboundSeatOffer::paymentActions()` / `assertLegalPayment()`
et dans les `legalActions` que la projection sert sous `kind: pay` — c'est ce que 5.3 lira. Une
machine ne l'emprunte **jamais** : elle tape avant de poser (5.1.1), et le `throw` `#inatteignable`
de `RiftboundAdvanceSession` ne bouge pas.

**Le nom** : `unplay` et non `withdraw`/`cancel`, parce que c'est l'inverse exact de `play:` — la
358.5 défait le **Process of Play**, pas un paiement — et qu'un identifiant se lit à côté de son
contraire dans un journal.

#### Ce qui arrive : `PlayCard::withdraw()` — la 358.5 écrite

Dans `PlayCard`, à côté de `begin()`/`complete()` (c'est le même Process, à l'envers) :

1. **les gardes, avant toute mutation** (`#avant`) : l'item est le plus ancien Pending (337.1), il
   est **une carte** (`kind` ≠ Ability), et son contrôleur est ce siège. **Ce qui est posé
   au-dessus de lui ne peut être que des capacités déclenchées PAR sa pose**, et elles partent avec
   lui — voir `#au-dessus`. Sinon refus — voir `#codes` ;
2. la carte quitte la Chain (`Boardgame::removeChainItem()`, qui rend Priority à personne si la
   Chain se vide — 340.2, déjà écrit) et **la zone de la Chain** ;
3. elle **revient à `origin`** — la main ou la Champion Zone (5.1.4 : c'est pour ça que le champ
   existe). Pour la Champion Zone, la 108.3.c.1 (« *only if there is not a card already in this
   zone* ») est **vraie par construction** — la carte vient d'en sortir — et l'écrire quand même est
   une `LogicException` d'une ligne, pas une règle de jeu ; la 108.3.c (« *cannot be returned by
   normal means* ») ne s'applique pas : défaire un Process of Play n'est pas un moyen normal, c'est
   la 358.5 ;
4. **les `choices` de l'item partent avec lui** — Location (355.2), cibles déjà figées (355.15) :
   il n'y a plus d'item, donc plus de choix. La 355.15 interdit de *changer* un choix, pas d'annuler
   l'acte qui le portait ;
5. les Cleanups : `ItemRemoved`, `StateChanged` (la Chain a peut-être rouvert l'état, 340.2 /
   310.1), et ce que les annulations de runes posent d'elles-mêmes (`AddAbilities` `#menage`).

**Ce qu'il ne fait PAS** : il n'émet aucun événement (rien dans le dictionnaire ne dit « une carte
a été retirée de la Chain » — et `card_played` a déjà été émis à la pose, 419.1 : la carte **a été
jouée** puis l'acte défait, ce que le journal dira) ; il ne touche pas à Priority ni au Focus
au-delà de ce que `removeChainItem()` fait déjà — dans une fenêtre de Reactions (`[sort finalisé,
Reaction Pending]`), retirer la Reaction rend la Chain à ce qu'elle était et la parole reste où elle
était, puisque poser n'avait rien passé (337.1.a) ; il ne relit pas le coût.

<a id="runes"></a>
#### Ce qui arrive : les runes reviennent — dans la couche session, pas dans `Game/`

**Pourquoi pas dans `PlayCard`** : annuler un tap demande de savoir ce que la carte avait ajouté
(l'`AddAbility` d'une rune, le domaine d'un recyclage), et ça vient du corpus par
`RiftboundBaseView` — `Game/` ne le connaît pas (`AddAbilities` : « *the Domain … is therefore an
ARGUMENT* »). C'est donc `RiftboundPaymentAction::perform()`, qui reçoit `unplay:`, qui enchaîne :
`PlayCard::withdraw()`, **puis** le retour des runes depuis la vue de Base **relue** (`#base-relue`,
même piège que 5.1.2), dans l'ordre :

- **les runes flottantes** (recyclées et encore reprenables, `floating`) → `takeBack()` tant que
  le pool porte encore le Power de leur domaine ;
- **les cartes épuisées de `adds`** (runes, et un Gear `[E]: Add` le jour où il sera jouable) →
  `readyBack()` tant que le pool porte encore ce qu'elles avaient ajouté.

**Dans l'ordre de la Base, sans exception attrapée** : la garde est posée AVANT chaque annulation
(le pool porte-t-il encore le produit ?), jamais en attrapant `AddedResourcesSpent` — un `try` qui
avale un refus de règle est ce que ce dépôt refuse partout. Deux runes épuisées pour 1 Energy
restante : la **première** dans l'ordre de la Base revient, l'autre reste épuisée, et c'est
déterministe et arbitraire — dit dans le docblock. Ce que ça ne fait pas : reprendre une rune
d'un **autre** siège, ni une rune dont le produit a servi.

**Le pool après la reprise** : ce qui reste est ce qui flottait avant la pose sans venir d'une
rune reprenable — le plus souvent zéro. La 316.3 le videra de toute façon au tour suivant.

<a id="codes"></a>
#### Les refus, et UN code au plus

| Situation | Code | Règle |
|---|---|---|
| `unplay:` hors de l'attente `pay`, ou d'un autre siège, ou sur une instance qui n'est pas l'item attendu | `ActionNotOffered` (existant — l'offre ne le porte pas) et `NotYourSeat` (existant) — **par la liste**, comme aujourd'hui | 444 / 312.1.b |
| contournement de la liste : l'item n'est plus Pending (Finalized), ou n'est pas une carte, ou n'est pas le plus ancien Pending de ce siège | **un** code nouveau, `nothing_to_withdraw` (nom à confirmer par l'agent, sens fixé : « il n'y a pas d'item Pending de ce siège dont l'acte de jeu puisse être défait ») ; **jamais deux codes neufs** | 358.5 |

<a id="au-dessus"></a>
**Ce qui est posé au-dessus de la carte qui attend part avec elle, et c'est une lecture de la 358.5
à tenir plutôt qu'un refus.** Le cas est **atteignable** : `Lady of Luminosity - Starter` (une Legend
du corpus — « *When you play a spell that costs 5 or more, draw 1* ») et `Yordle Explorer` (« *When
you play a card with Power cost 2 or more* ») écoutent le jeu d'une **autre** carte, donc une carte
posée à pool vide peut avoir, un pas plus tard, une capacité Pending posée au-dessus d'elle
(`PlayCard` `#337-2` : `[carte Pending, capacité Pending]`). Trois issues, une seule tient :

- **refuser la reprise** tant qu'il y a quelque chose au-dessus créerait une **impasse** : une
  carte devenue impayable (5.1.3 `#cout-sans-payabilite` — un recyclage mal placé) qu'on ne peut
  plus reprendre est un tour qui ne finit jamais ;
- **reprendre la carte et laisser la capacité** ferait piocher pour un sort qu'on a repris, et
  reposer/reprendre en boucle serait une pioche infinie — silencieusement faux, et exploitable ;
- **reprendre la carte ET les capacités posées au-dessus** est la 358.5 lue à la lettre : « *the
  actions taken in this process are undone* » — le déclenchement est une conséquence de la pose
  (419.1), et **pendant une attente `pay` rien d'autre ne peut avoir posé un item** (312.1.b :
  seul le contrôleur agit, et son offre n'a que des `add:*` — 429.2 hors Chain — et la reprise ;
  aucun événement n'est émis entre la pose et la reprise). Tout item au-dessus est donc une
  `Ability` née de cette pose, et une `LogicException` le tient : un item d'une autre sorte
  au-dessus d'un Pending serait un état que ce moteur ne sait pas produire.

**Ce que le journal en dit** : `detail.undone` porte les capacités retirées (source, index), pour
que le pas raconte tout ce qu'il a défait.

`RefusalCodeTest` recense le site du code neuf ; la table `REFUSALS` d'`api.js` reçoit sa phrase
(« *Il n'y a rien à reprendre.* » ou mieux) et `session-api.test.js` le compte.

#### Le journal

Une ligne `kind: pay`, `rule: 444.2.a`, `action_id: unplay:{instance}`, `decided_by: null` (un
humain), `alternatives` = ce que l'attente offrait (les `add:*` et lui). `detail` : `cardId`,
`instanceId`, **`origin`** (là où elle est revenue), `returned: {readied: [...], takenBack: [...]}`
(les instances de runes reprises, dans l'ordre), et le pool après (`energy`, `power`). C'est le
premier pas de ce moteur qui **défait** ; le journal le raconte comme un pas, ce qu'il est.

**`.agent/database.md` change d'une phrase** : « *une ligne `kind = pay` est donc toujours un tap
humain* » devient « *un tap humain, ou une reprise (`unplay:`, 444.2.a)* ». `.agent/moteur.md` : le
bullet `pay` (« *le refus de payer a sa propre porte (444.2.a → 358, la reprise de 5.1.5)* ») devient
livré ; `.agent/routing.md` si les `legalActions` de l'attente `pay` y sont énumérées.

#### Le scénario rejouable et le runner

`GameScenarioRunner` gagne deux intents **déclarés** : `pose` (la 354 seule — `begin()` sans
`complete()`, la carte reste Pending) et `unplay` (la reprise). Un scénario neuf : une carte posée
depuis la main puis reprise → même main qu'avant, Chain vide, état Neutral Open, aucune rune
touchée ; et un second (ou le même, en deux temps) depuis la **Champion Zone** → la carte revient
dans sa zone. Les scénarios existants rendent la même suite de pas et le même état final.

#### Ce qui le prouve

| Test | Ce qu'il tient |
|---|---|
| `PlayCardTest` (repris) | `withdraw()` depuis la main : la carte est en main, la Chain vide, l'item parti avec ses `choices` ; depuis la Champion Zone : la carte y est revenue ; sur un item **Finalized** → refusé (358.5, le code neuf) ; d'un autre siège → refusé ; avec une capacité déclenchée posée au-dessus (`[carte Pending, capacité Pending]`) → la carte **et** la capacité quittent la Chain, `detail.undone` la nomme (`#au-dessus`) |
| `AddAbilitiesTest` (rien de neuf attendu) | `readyBack()`/`takeBack()` gardent leurs gardes — la reprise les **appelle**, ne les réécrit pas |
| `RiftboundPaymentActionTest` (neuf ou repris) | pose à pool vide, un `add:exhaust`, un `unplay:` → carte en main, rune **prête**, pool vide, `detail.returned.readied = [cette rune]` ; deux runes épuisées et 1 Energy → une seule revient, la première de la Base ; une rune recyclée flottante → reprise ; une rune épuisée dont l'Energy a servi (payée dans un autre play) → reste épuisée |
| `RiftboundTurnActionsTest` / `RiftboundSeatOfferTest` (repris) | `forPayment()` porte les `add:*` **et** `unplay:{instance}` avec `rule: 444.2.a`, `type: pay` — et 24 → **25** identifiants dans l'offre de paiement, pas un de plus |
| test d'API neuf (`GameSessionUnplayTest`) | `POST /action` : pose (pool vide) → `awaiting.kind = pay`, `legalActions` contient `unplay:` ; tap ; `unplay:` → `awaiting.kind = discretionary`, la carte de nouveau dans `hand`, la rune `exhausted: false`, journal `kind: pay`, `rule: 444.2.a`, `detail.origin = hand`, `detail.returned` ; l'autre siège → `not_your_seat` ; `unplay:` après le play fini → `action_not_offered` |
| `RiftboundSessionProjectionTest`s (repris) | sous `pay`, `legalActions` porte `unplay:` pour le siège attendu, rien pour l'autre |
| `GameScenarioTest` (la famille) | les deux scénarios neufs ; les autres inchangés |
| `RefusalCodeTest` | exactement **un** code ajouté, zéro orphelin |
| `AwaitingKindProducerTest` | vert sans changement — `Pay` a toujours ses producteurs |
| `session-api.test.js` (repris) | la table `REFUSALS` a la phrase du code neuf, et toujours une phrase par code |
| `make stan`, `make cs-check`, `make test`, `make js` | verts ; `phpstan-baseline.neon` ne grossit pas |

**La mesure** : la remesure `#duree-cpu-16` reproduite à l'identique — aucune machine ne reprend,
donc **0 écart** attendu graine par graine, et 0 `unplay:` dans 30 parties. Faite après fusion, sur
l'arbre principal (`.local/measure/duree-cpu.php`, un compteur `unplays` à ajouter).

**Ce que 5.1.5 laisse à 5.3, nommé** : le double clic droit sur la carte Pending grisée (C4), qui
enverra `unplay:{instance}` et rien d'autre ; et l'affichage de « pourquoi elle est grise » (le
`detail` de 5.1.3). **Écarté nommément** : la reprise sous l'attente `target` (355.5) — aucune règle
ne l'offre, la 444.2.a parle de payer ; un joueur qui a posé un sort ciblé finit de le viser (l'offre
n'a listé que des sorts dont les cibles existent), puis peut reprendre au paiement. Si le jeu réel
montre que c'est un clic de trop, ça se rouvre à la tranche 7 avec le producteur `choice`.

#### 5.1.5 — livrée (2026-08-19)

**Ce qui a changé, en une phrase** : l'attente `pay` a une **seconde** sortie — `unplay:{instance}`,
la 444.2.a — qui défait l'acte de jouer la carte (358.5), la rend à la zone d'où elle venait, et
ramène les runes dont le produit est encore dans le pool. La dernière porte de 5.1 est fermée.

##### Ce qui est arrivé, site par site

| Où | Ce qui est écrit |
|---|---|
| `RefusalCode` | **un** code neuf, `nothing_to_withdraw` (358.5), pour les trois façons de n'avoir rien à défaire — la Chain vide, l'item Finalized, l'item d'en face. Le code dit ce qui n'allait pas, la règle dit qui refuse (`#codes`) |
| `PlayCard::withdraw()` | la 358.5 : gardes avant mutation, la carte quitte la Chain **et** sa zone, rentre à `origin`, les `choices` partent avec l'item, deux Cleanups (`ItemRemoved`, `StateChanged`). Aucun événement émis, Priority intacte au-delà de `removeChainItem()` |
| `WithdrawnPlay` | la réponse du moteur — la carte, la zone où elle est rentrée, et ce qui est parti avec elle. Trois faits que les autres méthodes du Process of Play n'avaient pas à rendre |
| `RiftboundTurnActions` | `UNPLAY`, `unplayActionId()`, `parseUnplay()`, et `forPayment()` qui prend l'item Pending. La reprise est **en queue** de l'offre, avec `rule: 444.2.a` et `type: pay` |
| `RiftboundSeatOffer::of()` | une cinquième clef, `pending` — l'item que CE siège doit finir de jouer, et qui est une carte. Calculée là plutôt que chez les trois lecteurs, pour la raison qui a fait naître la classe |
| `RiftboundPlayCardAction::withdraw()` | trois lignes qui délèguent, et la seule méthode de la classe qui ne résolve rien du corpus (`#rien-a-resoudre`) — mais le Process of Play garde **un** propriétaire côté session |
| `RiftboundPaymentAction` | le second temps : `unplay:` dispatché avant les `add:`, puis le retour des runes depuis la vue de Base **relue**, en deux passes (flottantes, puis épuisées), garde posée avant chaque annulation |
| `public/js/session/api.js` | la phrase du code neuf, et **rien d'autre** — le double clic droit est 5.3 |

##### Le ⚖️ appliqué : l'option A, et ce qu'elle coûte

Reviennent les runes dont le produit est **encore dans le pool**, jamais « celles tapées depuis la
pose ». Rien n'est daté sur l'item, aucun état de plus, le schéma reste **1.14**. Les quatre cas que
`RiftboundPaymentActionTest` fixe sont exactement ce que cette règle décide, et deux d'entre eux sont
le prix plutôt que la promesse : une rune tapée *avant* la pose pour rien revient aussi, et une rune
tapée *pour* cette carte dont l'Energy a servi entre-temps ne revient pas. L'option B (dater les
taps) reste nommée.

**La garde est posée AVANT chaque annulation** et jamais en attrapant `AddedResourcesSpent` : un
`try` qui avale un refus de règle est ce que ce dépôt refuse partout. Deux runes épuisées pour une
Energy restante : la première de la Base revient, l'autre non — déterministe et arbitraire, dit dans
le docblock.

##### Trois choses trouvées en l'écrivant

- **L'ORDRE des deux passes de runes est décidé par une règle, pas par le confort.** Les flottantes
  d'abord, les épuisées ensuite — parce qu'une rune recyclée *alors qu'elle était déjà épuisée*
  revient sur la Base **épuisée** (`AddAbilities` `#exhausted`), donc elle n'entre dans `adds`
  qu'après la première passe. L'ordre inverse lui aurait rendu son Power sans jamais lui rendre son
  Energy, et rien n'aurait planté. C'est aussi pourquoi la vue de Base est relue **entre** les deux
  et pas seulement après le retrait — le même piège que 5.1.2, une case plus loin.
- **Le cadrage disait « un `RefusalCode` au plus » ; il en fallait un, et le recensement en a
  demandé un SECOND, ailleurs.** `CleanupTimingTest` est un recensement au même titre que
  `RefusalCodeTest`, et il a rougi sur les deux Cleanups que `withdraw()` pose. C'est le
  comportement voulu — la table est la liste des moments où ce moteur remet le Board en cohérence —
  et ça a forcé à écrire *pourquoi* la reprise en pose **deux** et non trois : la carte quitte la
  Chain (319.5) et l'état a pu rouvrir (319.1), mais elle ne va **pas** sur le plateau, donc aucun
  319.6. Un `BoardChanged` de plus aurait été invisible et faux.
- **`origin` a payé sa tranche d'avance, et le scénario jumeau le montre.** Les deux scénarios neufs
  ne diffèrent que par un mot (`'from' => 'champion_zone'`) et rendent le **même** état final à un
  détail près : la main a six cartes dans les deux cas — là-bas parce que la carte y est rentrée,
  ici parce qu'elle n'en est jamais sortie. Sans le champ de 5.1.4, un Chosen Champion repris serait
  rentré dans la main, donc serait devenu une carte de main deck, sans erreur et sans trace.

##### Ce que les tests tiennent

| Test | Ce qu'il tient |
|---|---|
| `PlayCardTest` (+5) | la reprise depuis la main (carte rendue, Chain vide, Neutral Open) et depuis la Champion Zone ; le refus sur un item **Finalized** et sur celui d'un autre siège (`nothing_to_withdraw`, règle 358.5) ; une capacité déclenchée posée au-dessus part **avec** la carte et `undone` la nomme |
| `RiftboundSeatOfferTest` (+2, 1 repris) | l'offre de paiement passe de **24 à 25** identifiants — pas un de plus —, la reprise portant `444.2.a` / `pay` ; elle n'est offerte ni à l'autre siège (337.1) ni sur une capacité Pending (383.3) |
| `RiftboundPaymentActionTest` (neuf, 4) | les quatre cas de runes de `#option-a`, montés par le **vrai** chemin (poser, taper) et jamais en écrivant un pool à la main |
| `GameSessionUnplayTest` (neuf, 5) | la boucle HTTP entière : l'offre, la reprise qui rend la carte + la rune + la Main Phase, le journal (`kind: pay`, `rule: 444.2.a`, `detail.origin`, `detail.returned`), le refus de l'autre siège (`not_your_seat`) et celui d'un play déjà fini (`action_not_offered`) |
| `ReplayableScenarioTest` (+2 scénarios) | `pose` puis `unplay`, depuis la main et depuis la Champion Zone — l'état final est celui d'un siège qui n'a rien fait |
| `RefusalCodeTest` / `CleanupTimingTest` | exactement un code ajouté et deux Cleanups, zéro orphelin dans les deux sens |
| `AwaitingKindProducerTest` | vert **sans changement** — `Pay` garde ses producteurs, la reprise étant une réponse de plus et non un genre de plus |
| `session-api.test.js` | la table `REFUSALS` compte désormais **vingt-cinq** codes, un par valeur de l'enum |

**Compteurs** : `make test` **1 510 → 1 530** (33 930 → 34 070 assertions), suite `engine` 730 → 750
(3 599 → 3 739), `js-test` **116, inchangé** (la liste des codes s'allonge dans un test qui existait),
`js-check` vert, `make stan` sans une ligne de plus au baseline, `make cs-check` 0 sur 590 fichiers.

**La mesure CPU vs CPU** est à reproduire après fusion : **0 écart attendu graine par graine** et
**0 `unplay:` sur 30 parties**, une machine tapant avant de poser depuis 5.1.1 — donc rien ne
l'amène jamais devant une carte qu'elle ne veut plus.

### Correctif transversal — les refus deviennent des TOASTS (§14.2, section 31 du thème), cadré 2026-08-19

**Le motif, constaté par Raulnet en partie** : la boîte d'erreur de la vue de partie est un
`<div class="alert alert-danger m-3" data-board-error>` posé **dans le flux**, sous le bandeau — elle
ne se superpose à rien, le thème ne lui donne aucun style, et on la confond avec la barre de
navigation. Le design a répondu le même jour : la livraison du 2026-08-19 développe **§14.2
« Notifications (toasts) »** et livre la **section 31 du thème** (`.rb-toasts`, `.rb-toast--{error,
warning,success,info}`) avec deux épreuves, `/design/toast.html` et `/design/toast-variants.html`.
Le composant existe ; ce correctif le **consomme**, il n'invente rien.

**Ce que ça change, en une phrase** : `chrome.notice()` et l'hôte `[data-board-error]` disparaissent,
et un refus s'affiche dans une pile de toasts en bas à droite, **au-dessus de la main**, persistant
jusqu'à ce qu'on le ferme. Une tranche **front seule** — aucune ligne de `src/`, aucune ligne de CSS
(le thème porte tout ; `app.css` ne bouge que sur un manque réel, avec sa raison en commentaire).

#### Ce qui arrive : `public/js/session/toast.js`

Un module de plus sous `session/`, sur le modèle des autres (une partie **pure**, exportée et
testable par `node:test` sans DOM ; une classe qui rend et écoute) :

- **la partie pure** — les quatre niveaux et leurs propriétés (`LEVELS` : mot, durée, `role`,
  `aria-live`), les quatre signes (`ICONS`, un chemin chacun, viewBox 24, `currentColor`), la
  décision de fusion (`niveau + texte identiques → ×n`), la règle du plafond (3, **le plus ancien
  saute**), et le passage d'un résultat d'API à un niveau. **Le vocabulaire est fermé** : un niveau
  inconnu **lève**, il ne retombe pas sur `info` — même principe que `awaiting.kind` ;
- **`Toasts`** — liée à l'hôte `[data-toasts]` du gabarit : construit le balisage **de l'épreuve, à la
  lettre** (`.rb-toast > .rb-toast__band + .rb-toast__head (icône, titre, [count], close) +
  .rb-toast__body (msg, [meta]) + [.rb-toast__timer]`), arme le minuteur pour les niveaux à durée,
  **suspend le décompte au survol et au focus, minuteur JS compris** (sans ça la barre promet une
  pause que le JS ne tient pas), ferme au clic sur `.rb-toast__close`. Le plus récent est en bas —
  c'est le thème (`column-reverse`) qui l'ordonne, le module **ajoute** et ne trie pas.

Le script de l'épreuve `toast.html` est la référence d'implémentation ; le reprendre en module ES,
sans `innerHTML` de chaînes concaténées (le projet construit ses nœuds — voir `mulligan.js`,
`chrome.js`), et sans en changer une classe.

#### Ce qui part, et ce qui le remplace

| Site | Aujourd'hui | Après |
|---|---|---|
| `templates/session/play.html.twig` | `<div class="alert alert-danger m-3" role="alert" data-board-error hidden>` sous le bandeau | **retiré** ; à la place, l'hôte de la pile : `<div class="rb-toasts rb-toasts--game" data-toasts role="region" aria-label="Notifications"></div>` — `--game` remonte la pile au-dessus de la main (`--rb-toast-bottom`), c'est une **variable** du thème et pas une seconde position |
| `chrome.js` | `notice(message, code, rule)` et `this.error` | **retirés** ; le chrome ne connaît plus l'erreur |
| `main.js` | quatre `notice: (result) => chrome.notice(...)`, un `onRefuse`, et `chrome.notice(null)` au rafraîchissement | les mêmes crochets appellent `toasts.error(message, meta)` ; **`notice(null)` disparaît sans remplaçant** — voir `#persistant` |
| `mulligan.js` | son `alert` **dans la modale** | **inchangé**, et c'est une décision : la modale est une décision de forme (117), le refus s'affiche là où on le corrige — le même raisonnement que « validation sur le champ, pas en toast » de §14.2 —, et un toast **derrière** un backdrop de modale ne serait ni lisible ni fermable |
| `templates/session/new.html.twig` | `[data-form-error]` | **inchangé** : c'est un formulaire, §13.2 |
| `api.js` | la table `REFUSALS`, `describe()` | inchangés — la phrase vient toujours de là, le toast ne traduit rien |

**Ce qui va dans le toast** : la phrase (`result.message`) comme `.rb-toast__msg`, et en
`.rb-toast__meta` **le code fermé et la règle** — `[not_in_hand] · 419.1.a` —, parce que le code est
ce qu'on cherche et la règle ce qui a refusé, exactement ce que `chrome.notice()` affichait déjà à
côté de la phrase. La puce `.rb-ruleref` peut y vivre si elle se lit bien dans `.rb-toast__meta` ;
sinon du texte. Aucune classe inventée.

<a id="niveaux"></a>
#### Quels niveaux, pour quoi — et ce qui reste MUET

| Ce qui arrive | Niveau | Pourquoi |
|---|---|---|
| `422` avec `RefusalCode` — le moteur refuse un geste | **error**, persistant | UX §79 / §14.2 : « *le seul cas de jeu qui en mérite un* » — le rejet serveur d'une action |
| `401`, `403`, `404`, `5xx`, réseau — le transport échoue | **error**, persistant | quelque chose a échoué, il y a une décision à prendre (recharger, se reconnecter) |
| **`409` `seq` périmé** | **rien** | déjà silencieux dans les cinq modules (`api.js` `#409`, `loop.js`, `turn.js`, `runes.js`, `drag.js`, `mulligan.js`) — **ne rien ajouter**, et un test le tient : l'écran était en retard, l'état qu'il voit est le bon, lui signaler un problème apprend à ignorer les toasts |
| un événement de jeu (carte jouée, dégât, tour qui passe) | **rien** | c'est le plateau et le journal qui les rendent ; un toast par événement serait un second journal |
| `warning`, `success`, `info` | **écrits, sans producteur** aujourd'hui | le vocabulaire est fermé et complet côté design ; les écrire coûte quatre lignes, et un producteur futur les trouvera. **Aucun n'est branché** dans ce correctif — pas de « Tour suivant » en succès, pas de « la partie est finie » en info |

<a id="persistant"></a>
**Un toast d'erreur reste jusqu'à ce qu'on le ferme, et il survit au rafraîchissement de l'état.**
`chrome.notice(null)` effaçait le message au coup suivant (« il décrivait un état qu'on vient de
remplacer »). §14.2 décide l'inverse pour une erreur — WCAG 2.2.1, « *une erreur qui disparaît toute
seule est une erreur non lue* » —, et c'est la spec qui gagne : le message nomme un **refus**, pas un
état, et rien ne l'invalide parce que le plateau a bougé. La fusion `×n` fait qu'un joueur qui bute
trois fois sur la même règle voit `×3` et non trois lignes.

**Ce que le module ne fait pas** : il ne lit rien du plateau, ne décide d'aucun niveau à partir de la
règle (le niveau vient de la **nature du résultat** — refus, transport —, jamais du `RefusalCode`),
et n'ajoute aucun texte à ce que le serveur a dit.

#### À vérifier à l'écran, et à remonter au design le cas échéant

- `.rb-toasts--game` calcule `--rb-toast-bottom` depuis **`--bd-hand-h`** (repli 150 px). Vérifier
  que la pile passe **au-dessus** de la main réelle du plateau, avec six cartes et à grande main. Si
  la variable n'existe nulle part et que 150 px sont faux, la poser dans `app.css` **avec la mesure
  qui la fonde** est légitime (§14.2 dit que c'est une variable exprès) — mais c'est un relevé pour
  la spec, pas une correction du thème ;
- la surimpression de chaîne garde le haut à droite (§12.13) — les deux ne doivent pas se recouvrir ;
- `prefers-reduced-motion` : l'entrée se coupe, la barre de décompte **reste** (elle est de
  l'information) — c'est le thème qui le fait, constater seulement.

#### Ce qui le prouve

| Test | Ce qu'il tient |
|---|---|
| `tests/js/unit/session-toast.test.js` (neuf, `node:test`, sans DOM) | un niveau inconnu **lève** ; `error`/`warning` sont sans durée et `alert`, `success`/`info` à 5 000 ms et `status` ; la fusion : deux appels de même niveau et même texte donnent un seul toast et `×2` ; le plafond : le quatrième fait sortir le **plus ancien** ; un résultat `409` (`Outcome.Stale`) ne produit **aucun** toast, un `422` (`Outcome.Refused`) un `error` avec `[code] · règle` en meta |
| `session-api.test.js` (repris si besoin) | rien — la table `REFUSALS` ne bouge pas |
| E2E : les **quatre** parcours qui lisaient `[data-board-error]` (`session-turn`, `session-skeleton`, `session-runes`, `session-drag`) | lisent désormais `[data-toasts] .rb-toast--error` (visible avec la phrase et le code) ou son absence ; **au moins un** parcours ferme le toast au clic sur `.rb-toast__close` et constate qu'il part ; le parcours du drag qui provoque un `422` constate que le toast **reste** après le rafraîchissement suivant (`#persistant`) |
| `make js-check`, `make js-test`, `make js-e2e` | verts ; le total E2E se compare parcours par parcours, jamais au total du fichier |
| `make test` | **inchangé** — aucun `src/` ; si un test PHP lit le gabarit (`play.html.twig`) et cherche `data-board-error`, il suit |

**Écarté nommément** : les autres écrans (deck builder, création de partie, fiche) gardent leurs
alertes en flux — ce correctif ne concerne que la vue de partie, où le message se confondait avec la
navigation ; un toast d'info « la partie est finie » ou de succès « tour joué », qui seraient des
événements de jeu ; le compteur `×n` sur des refus **différents** (la fusion est sur niveau + texte,
et deux règles différentes sont deux lignes).


### Correctif transversal — livré (2026-08-19) : un refus est un toast, et il attend qu'on le ferme

**Ce qui a changé, en une phrase** : `chrome.notice()` et l'hôte `[data-board-error]` ont disparu, et
un refus s'affiche dans la pile de toasts de §14.2 — en bas à droite, au-dessus de la main,
**persistant jusqu'à ce qu'on le ferme**. Une tranche front seule : aucune ligne de `src/`, aucun
crochet `data-*` ajouté au gabarit, et le composant est consommé tel que le thème le livre.

#### Ce qui a été trouvé en l'écrivant — et une seule chose n'était pas prévue

- **LA PILE EMPIÉTAIT SUR LA MAIN DE 4 PX, ET LE REPLI DU THÈME EST FAUX.** C'est le seul écart au
  cadrage, et il était nommé d'avance comme « à vérifier à l'écran ». Le thème remonte la pile par
  `--rb-toast-bottom: calc(var(--bd-hand-h, 150px) + var(--rb-sp-6))`, et `--bd-hand-h` **n'existe
  nulle part dans le dépôt** : le repli s'applique, la pile s'arrête à **174 px** du bas de la
  fenêtre, et le haut de la main du bas est à **178 px**. Mesuré en navigateur (1600 × 900, main de
  cinq cartes) : `handCardsTopFromBottom: 178`, `toastBottomFromBottom: 174`, la bande horizontale de
  la pile (x 1208 → 1588) recouvrant celle de la main (x 260 → 1340) sur **132 px**.

  Le nombre se recalcule et n'est pas choisi : le haut de la main vaut
  `--hand-card-height × (--hand-peek + --hand-lift)`, soit 198 × (0,6 + 0,3) = **178,2 px**.
  `app.css` pose donc `.rb-toasts--game { --bd-hand-h: 178px; }` avec cette dérivation en commentaire,
  et `session-drag.spec.js` `#la-pile-degage` la **garde** — c'est le seul endroit de ce dossier où
  une géométrie est éprouvée plutôt que lue. Il est écrit en clair plutôt que dérivé parce que les
  trois réglages vivent sur `.rb-bd-hand--bottom` (`rb-bd-hand.css`) et qu'un `calc()` posé dans un
  autre sous-arbre lirait leurs valeurs **initiales**.

  **À remonter au design, et ce n'est pas une correction du thème** : le repli de 150 px est faux pour
  cette main. Et il reste un cas que 178 px ne couvre pas — une carte **survolée** monte de
  `--hand-hover-lift` (66 px) en grandissant de 40 %, soit un haut à **244 px**. Relever la pile
  jusque-là la ferait flotter au milieu du plateau pour un état transitoire ; le cas est nommé plutôt
  que réglé au jugé.

- **LA FUSION S'EST PRODUITE DÈS LE PREMIER PARCOURS, ET ELLE N'ÉTAIT PAS FABRIQUÉE.** Les deux refus
  du parcours du glissé — une unité lâchée dans l'aire, puis un Battlefield qu'on ne contrôle pas —
  rendent le **même** `action_not_offered` sous la **même** règle `316.5.a`, donc la pile affiche
  `×2` et non deux lignes. C'est exactement ce que §14.2 décrit (« cinq toasts qui disent la même
  chose disent moins qu'un seul qui dit ×5 ») et c'est visible dans `drag-posee.png`. Le parcours
  n'affirme pourtant pas que les deux fusionnent : il lit le premier (`first()`), parce que figer
  lequel des deux codes se produit serait décider à la place du moteur.

- **LE TOAST N'A PAS GÊNÉ LE GLISSÉ**, ce qui n'était pas acquis : la pile est en `z-index: 1090` et
  ses enfants captent le pointeur (`pointer-events: auto`). Le `dragTo()` vers la Base a réussi avec
  un toast persistant à l'écran, parce que la Base du siège du bas est à gauche du cadre et la pile à
  droite. Ça tient à une géométrie, pas à une garantie : c'est le second motif de l'assertion de
  dégagement ci-dessus.

- **QUATRE COMMENTAIRES DÉCRIVAIENT LA BOÎTE ET NON LE COMPOSANT.** `turn.js`, `runes.js`, `drag.js` et
  `main.js` documentaient tous leur crochet `notice` par « le chrome l'affiche, et lui seul possède la
  boîte d'erreur ». Le propriétaire unique reste la règle, seul son nom change. Et `mulligan.js`
  justifiait son alerte interne par le fait que la boîte du gabarit était **derrière** son overlay :
  l'argument tombe (la pile est au-dessus), la décision **ne change pas** — une modale est une
  décision de forme (117) et le refus s'affiche là où on le corrige, le même raisonnement que
  « validation sur le champ, pas en toast » de §14.2. Le commentaire porte désormais la vraie raison
  plutôt que celle qui a cessé d'être vraie.

#### Ce qui a été écrit, et où

| Fichier | Ce qu'il porte |
|---|---|
| `public/js/session/toast.js` (neuf) | la partie **pure** (`LEVELS`, `ICONS`, `levelSpec`, `toastFor`, `ToastStack`) et `Toasts`, la seule classe qui touche au DOM |
| `templates/session/play.html.twig` | `[data-board-error]` **retiré** ; l'hôte `.rb-toasts.rb-toasts--game[data-toasts]` à sa place |
| `public/js/session/chrome.js` | `notice()` et `this.error` **retirés** — le chrome ne connaît plus l'erreur |
| `public/js/session/main.js` | un `Toasts` et **un** crochet `notice` partagé par les quatre appelants ; `chrome.notice(null)` disparaît **sans remplaçant** |
| `public/js/session/turn.js`, `runes.js`, `drag.js` | un commentaire chacun (deux pour les trois) — aucun changement de code |
| `public/js/session/mulligan.js` | deux commentaires : la décision de garder l'alerte **dans** la modale, et pourquoi |
| `public/css/app.css` | **une** règle — `--bd-hand-h: 178px`, la mesure ci-dessus |
| `tests/js/e2e/_game.js` | `ERROR_TOAST`, monté ici parce que quatre parcours le lisent |

**Le vocabulaire est fermé aux deux bouts, et il lève des deux côtés** : un niveau inconnu lève
(`levelSpec`), et un `outcome` que `api.js` n'a pas produit lève aussi (`toastFor`). Le second n'était
pas demandé et il est le pendant du premier : un sixième `outcome` qui passerait sans conduite ferait
disparaître un refus **en silence**, ce qui est le seul défaut que ce composant ne doit jamais avoir.

**Trois niveaux sont écrits et sans producteur** — `warning`, `success`, `info`. Aucun n'est appelé :
pas de « tour joué » en succès, pas de « la partie est finie » en info, ce sont des événements de jeu
et le plateau comme le journal les rendent déjà. Ils coûtent trois méthodes, et un producteur futur
les trouvera — même discipline que les `AwaitingKind` que le moteur ne sert pas encore.

**Le `409` reste muet, et rien n'a été ajouté pour ça** : `toastFor()` rend `null` sur `Outcome.Stale`
comme sur `Accepted` et `Dropped`, et les cinq modules qui filtraient déjà ces conduites n'ont pas
bougé. Un test unitaire le tient nommément.

#### Les tests, et les mesures

Tous mesurés dans cette session, dans les conteneurs.

| Cible | Avant (5.2) | Après |
|---|---|---|
| `make js-check` | vert | vert (1 fichier de plus) |
| `make js-test` | 100 tests, ~103 ms | **116 tests**, ~93 ms |
| `make js-e2e` | 23 tests / 11 min 41 | **23 tests / 11 min 36** — aucun parcours ajouté, quatre repris |
| `make test` | 1 510 tests, 33 928 assertions | **inchangé** — aucun fichier PHP touché, et aucun test ne lisait `data-board-error` |

**Le coût se lit parcours par parcours**, jamais au total de la suite (`CLAUDE.md` le dit) — et il
est **nul** ici, ce qui est le résultat attendu d'un changement de rendu : `session-drag` 37,3 s →
35,7 s, `session-runes` 1,1 min, `session-turn` 54,9 s, tous dans leur dispersion habituelle. Aucun
parcours n'a été ajouté : le correctif change ce que quatre d'entre eux **lisent**, pas ce qu'ils
font.

**Et la partie longue est la MÊME**, ce qui est le contrôle qu'on attend d'un changement de rendu :
`partie CPU/CPU #69 : 45 relances, T46, 451,1 s` — les mêmes 45 relances jusqu'au même T46 qu'avant
le correctif.

Le test unitaire porte sur ce qui n'a pas de DOM — le module ne touche `document` ni à l'import ni
dans sa partie pure, donc `node:test` l'importe tel qu'il est servi, sans jsdom :

| Ce qu'il tient | |
|---|---|
| le vocabulaire fermé | un niveau inconnu lève, `null` lève, `constructor` lève (`Object.hasOwn`, le garde d'`api.js`) |
| les deux comportements | `error`/`warning` sans durée et `alert`/`assertive` ; `success`/`info` à 5 000 ms et `status`/`polite` |
| le mot et le signe | quatre mots non vides, quatre chemins **distincts** (§17 : la couleur ne porte jamais le niveau seule) |
| la fusion | niveau + texte identiques → une ligne et `×2` ; même texte sous deux niveaux → deux lignes ; une fusion ne fait rien sortir |
| le plafond | le quatrième fait sortir le **plus ancien**, nommément |
| le retrait | deux `remove()` d'affilée n'en emportent pas un second — le clic sur la croix et le minuteur peuvent tomber ensemble |
| le passage d'un résultat | `422` → `error` + `[not_in_hand] · 419.1.a` ; `409` → **rien** ; `accepted` et `dropped` → rien ; panne réseau → `error` **sans** meta ; un `outcome` inconnu lève |

Les quatre parcours e2e qui lisaient `[data-board-error]` lisent `[data-toasts] .rb-toast--error`, et
chacun garde une moitié différente du contrat :

1. `session-skeleton` et `session-turn` — l'**absence** : `toHaveCount(0)` après une partie CPU contre
   CPU déroulée en entier, et après une fin de tour acceptée ;
2. `session-runes` — la **présence** et la **fermeture** : le toast porte son titre `Erreur`, la
   phrase, le code fermé dans `.rb-toast__meta`, et **aucune** `.rb-toast__timer` (une erreur ne part
   pas toute seule, WCAG 2.2.1) ; puis le clic sur `.rb-toast__close` le fait partir ;
3. `session-drag` — la **persistance** : la ligne de détail du refus est relevée, les taps de rune qui
   suivent relisent l'état plusieurs fois, et elle est **toujours là** (`#le-toast-reste`). C'est la
   preuve du revirement : `chrome.notice(null)` l'aurait effacée au premier `refresh()`.

#### Ce qui reste à vérifier À L'ÉCRAN

Rien de ce qui suit n'est bloquant, et les trois demandent un œil plutôt qu'une assertion :

- la pile **au-dessus de la main** est mesurée au repos (178 px, gardée par un test) ; ce qui ne l'est
  pas est la main **survolée** (244 px) et une main de dix cartes ou plus, où la carte la plus à
  droite passerait sous la pile ;
- la **surimpression de chaîne** garde le haut à droite (§12.13) et la pile le bas à droite : le
  partage est délibéré, mais la chaîne n'a **aucun rendu avant la tranche 8**, donc les deux n'ont
  jamais été à l'écran ensemble ;
- `prefers-reduced-motion` : l'entrée en translation se coupe, la barre de décompte **reste** (elle
  porte de l'information). C'est le thème qui le fait et il n'y a qu'à le constater — d'autant qu'un
  toast d'erreur, le seul que ce correctif produise, n'a **pas** de barre.


### 5.2 — livrée (2026-08-18) : on prend la carte, on la pose, et la CASE compose l'identifiant

**Ce qui a changé, en une phrase** : les cartes de la main du spectateur sont glissables — **toutes**,
sans exception —, le plateau porte trois sortes de cibles de dépôt, et le lâcher compose l'identifiant
de la 353 depuis la case où la carte tombe. Aucune ligne de `src/`, aucun crochet `data-*` ajouté au
gabarit.

#### La table des cibles — c'est tout ce que la sous-tranche décide

| Où la carte tombe | Hôte du plateau | Ce qui part | Règle |
|---|---|---|---|
| la **Base du spectateur** | le `.rb-bd__slot` qui porte `[data-base="{côté}"]` | `play:{instance}:base` | 353 + 355.2.a |
| un **Battlefield**, quel qu'il soit | `[data-battlefield="{N}"]` | `play:{instance}:battlefield:{N}` | 353 + 355.2.a |
| l'**aire** — tout le reste de l'aire de jeu | `.rb-bd__play` | `play:{instance}` | 353, 359.3 |

**Le front ne sait pas si la carte est une unité ou un sort.** Une unité lâchée dans l'aire, un sort
lâché sur la Base, une unité lâchée sur un Battlefield que personne ne contrôle : le geste **part**,
et le `422` s'affiche dans la boîte du plateau avec son code fermé et sa règle — exactement comme une
rune tapée hors de son tour à la tranche 4. C'est le renversement que `mulligan.js`
`#composer-nest-pas-decider` avait écrit une fois pour tout ce dossier : **chercher, c'est filtrer**,
et un geste qui ne part pas parce qu'il n'a rien trouvé applique la règle par la bande sans jamais
laisser le moteur la dire. L'ancien `session-drag.js` tirait de `legalActions` **et** les cases à
allumer **et** la saisissabilité de chaque carte ; c'est précisément ce que la reprise refuse.

#### La technique : le glissé est NATIF (HTML5), et le dépôt l'avait déjà décidé

Les deux voies ont été pesées — drag natif (`draggable`, `dragstart`/`dragover`/`drop`) ou glissé bâti
sur les Pointer Events. **Le natif est retenu pour trois raisons déjà écrites dans le dépôt**, aucune
n'étant une préférence :

1. **le CSS conservé le désigne.** `rb-bd-drop.css` sélectionne `.rb-bd-hand [draggable='true']` pour
   son curseur (`grab` / `grabbing`), et `rb-bd-hand.css` porte `.rb-bd-hand__card.is-dragging` « posé
   d'avance pour que le glisser-déposer n'ait pas à réécrire la géométrie quand il arrivera ». Un
   glissé maison aurait laissé ces trois règles mortes et en aurait demandé d'autres ;
2. **`cards.js` a déjà payé son prix.** `image()` pose `draggable = false` sur chaque illustration
   (`#draggable-false`) — le correctif du bug trouvé en navigateur le 2026-08-16, reposé à la tranche 1
   *avant* qu'un geste existe. Ce garde n'a de sens que pour le natif ;
3. **la main est un éventail placé par variables CSS** (`--x/--y/--rot/--z`). Un glissé par Pointer
   Events devrait écrire une position dans ces mêmes variables pendant que `layout()` les recalcule :
   deux écrivains pour un `transform`. Le natif prend son fantôme au navigateur et n'en touche aucune.

Ce que ça coûte est nommé : `locator.dragTo()` **ne rend jamais la main** sur cette vue (mesuré trois
fois à la task-17, rien n'a changé côté outillage), donc le parcours dispatche les trois événements
avec un `DataTransfer` réel. Ce qu'il n'éprouve pas — que Chromium veuille bien *démarrer* le glissé —
est gardé autrement, par l'attribut `draggable` lui-même, et c'est le premier test du fichier.

#### Ce qu'il ne fait pas — et c'est le critère de recette

- **il ne lit pas `legalActions`.** Pas une ligne de `public/js` ni de `tests/js` ne le nomme
  autrement que dans un commentaire qui dit de ne pas le lire — `git grep` le vérifie ;
- **il ne filtre rien.** Les six cartes de la main du parcours sont saisissables alors que **cinq**
  portent un `unplayable`. Le rendu de cette raison est un autre chantier
  (`src/Plugin/Riftbound/.agent/plateau.md#pourquoi-pas-jouable`), et il n'a pas à passer par un geste qu'on retire ;
- **il n'applique pas la 355.2.a.** Un Battlefield que personne ne contrôle s'allume comme les
  autres : « ici, un dépôt compose un identifiant » n'est pas « ici, ce dépôt est légal » ;
- **il ne repeint pas le plateau** ; `GET /state` reste le seul chemin ;
- **il n'écrit aucun `keydown`**, et il ne touche ni au clic de rune (tranche 4) ni à la touche `I`.

#### Ce qui a été constaté — et rien n'a été contourné

- **L'AIRE EST `.rb-bd__play`, ET AUCUN ÉLÉMENT N'A ÉTÉ CRÉÉ.** Le candidat évident était
  `[data-battlefields-host]`, la bande centrale « entre les deux moitiés » — il ne convient pas :
  `.rb-bd__bfs` est une grille `repeat(3, 1fr)` (ou 2) dont les cases de Battlefield occupent
  **toute** la surface, donc la seule zone atteignable y serait la gouttière. Le second candidat,
  `.rb-chain`, est un overlay de 280 px ancré en haut à droite, masqué, et c'est l'hôte que la
  tranche 8 remplira. L'hôte retenu est celui que le dépôt appelle déjà « l'aire de jeu » (`app.css`,
  l'ancre de la surimpression de chaîne), et la **spécificité de `closest()`** fait le reste : une
  Base et un Battlefield en sont des descendants, donc ils l'emportent quand le pointeur est dessus,
  sans qu'une ligne n'arbitre. Conséquence assumée et écrite : lâcher une carte sur la défausse d'en
  face compose `play:{instance}` — le front ne connaît pas les zones, et le moteur refuse.
- **LA MAIN RECOUVRE LA RANGÉE DE RUNES DU SIÈGE DU BAS, ET ÇA BLOQUE UN GESTE DE LA TRANCHE 4.**
  Trouvé par le parcours, pas par la lecture : Chromium refuse le clic sur une rune —
  « *`<img …>` from `<div data-hand="p1">` subtree intercepts pointer events* », 562 tentatives avant
  d'abandonner. La main est un overlay `position: fixed` au bas de la fenêtre et la rangée de runes est
  le bord **extérieur** du BoardPlayer du bas : les deux se superposent dès que la main est assez
  grande (six cartes ont suffi). C'est le pendant bas du défaut que la tranche 1 avait nommé pour le
  haut (« une grande main recouvre le bandeau »), et il est **pire** : là-bas on perdait de la
  lisibilité, ici on perd la 164.2 à la souris. Rien ne range la main — c'était la barre d'espace, et
  elle vit toujours dans `keys.js`, non câblée. **Non contourné** : le parcours tape ses runes au
  **clavier**, le chemin que `runes.js` `#le-clavier` écrit déjà et que le parcours des runes garde.
- **UNE CARTE POSÉE À POOL VIDE DISPARAÎT DE L'ÉCRAN.** Depuis 5.1.2, poser sans avoir tapé est
  parfaitement légal : la carte quitte la main, va sur la Chain en **Pending**, et le moteur attend les
  taps. Mais le plateau ne la montre **nulle part** — la Chain n'a aucun rendu avant la tranche 8, et
  la carte grisée est la sous-tranche **5.3**. Le geste est donc complet et sa moitié visible manque :
  c'est exactement ce que 5.3 existe pour rendre, et le parcours contourne en tapant d'abord (la
  séquence du ⚖️ de 5.1 : « le joueur tape ses runes D'ABORD, pose ensuite »).
- **LE PREMIER PERMANENT QUE CE FRONT POSE SUR LA BASE Y EST RENDU COUCHÉ, ET C'EST JUSTE.**
  `PlayCard` fait entrer un permanent **épuisé** (359.2.c), et `cards.js applyState()` pose
  `.rb-bd__rune--exhausted` sur toute carte dont `exhausted` est vrai : le thème la couche donc, ce
  que la 415.1.a décrit pour n'importe quel Game Object. Deux choses valent d'être notées quand même —
  le nom de la classe dit « rune » là où elle sert à tout le plateau (thème, pas nous), et
  l'**animation A1** de l'addendum du 2026-08-18 ne s'y applique pas : elle est bornée à
  `[data-runes]`, donc une unité posée arrive couchée sans rotation animée. Vérifié dans la capture.
- **`.is-dragging` N'A RIEN COÛTÉ.** Le thème l'avait posée d'avance dans `rb-bd-hand.css`, sous un
  commentaire qui l'annonçait ; elle est employée telle quelle, et son `pointer-events: none` est
  nécessaire et pas décoratif — la main étant un overlay **par-dessus** le cadre, sans lui la carte
  qu'on tient masque la case qu'on vise.
- **UN `focus()` PEUT NE PAS PRENDRE, ET LE JOURNAL DE LA PARTIE EST CE QUI L'A PROUVÉ.** Le
  parcours a été vert deux fois seul et **rouge dans le passage complet**, sur la première frappe
  clavier : la rune ne se couchait pas. Les deux hypothèses — « la frappe a été refusée » et « la
  frappe n'a jamais eu lieu » — étaient **indiscernables à l'écran**, parce que la boîte d'erreur
  portait encore le refus du test précédent et que les deux citent le même
  `action_not_offered § 316.5.a`. C'est `session_decisions` qui a tranché : **aucune** ligne `add:`
  pour cette partie, donc la touche n'était jamais devenue une Command. Correctif dans le parcours
  et non dans l'écran — `await expect(rune).toBeFocused()` **avant** la touche (l'assertion que
  `session-runes.spec.js` posait déjà entre les deux) puis `locator.press()`, qui refocalise dans le
  même aller-retour là où `page.keyboard` ne peut rien garantir. Deux passages seuls et un passage
  complet verts depuis. **Le renseignement à garder** est la méthode : sur cet écran, « le geste
  a-t-il eu lieu ? » se lit dans le journal de la partie, jamais dans la boîte d'erreur — un message
  y survit au geste suivant tant qu'aucun état n'est relu.
- **`settle()` SEUL NE SUFFIT TOUJOURS PAS APRÈS UN GESTE**, et le prix a été payé une seconde fois :
  trois taps de rune sur quatre étaient **silencieusement** abandonnés (`Dropped`, muet par contrat,
  UX §22) parce que la boucle de pas n'avait pas encore eu le temps de se marquer `[data-driving]` —
  et le dépôt qui suivait avec. Le parcours attend désormais la **conséquence** de chaque tap.
- **Le gabarit n'a pas eu besoin d'une balise.** Les quatre hôtes existaient : `[data-base]` (tranche
  1), `[data-battlefield]` (posé par `board.js` depuis la tranche 1 avec l'index que `PlayLocation`
  écrit, « il décrit la case, il n'ouvre aucun geste » — il en ouvre un aujourd'hui), `.rb-bd__play`,
  et les deux `[data-hand]`. Seul le commentaire du `<link>` de `rb-bd-drop.css` a été mis à jour,
  parce qu'il énumérait ce que le fichier porte.

#### Le chemin sans souris est NOMMÉ et non écrit — sous-tranche 5.2.x

Un glissé n'est pas atteignable au clavier, et ce module n'écrit **aucun** `keydown` : prendre au
clavier, parcourir les cibles aux flèches et poser à Entrée est un geste à part entière, avec sa
propre question ouverte — *que dit-on de la cible courante, et où ?* (le thème n'a rien pour ça, comme
il n'avait rien pour l'affordance de destination du Move, `.agent/plateau.md`). Ce que 5.2 laisse pour
qu'il puisse s'y accrocher, et qui est déjà utile :

- **les cartes de la main du spectateur sont focalisables** (`tabindex="0"`), **sans `role`** et
  délibérément : `role="button"` promettrait une activation que rien ne fournit, ce dont `runes.js`
  `#le-clavier` se protège déjà. Le gain n'attend pas 5.2.x — la touche `I` désigne par le focus
  autant que par le pointeur (`preview.js`), donc une main se consulte enfin sans souris ;
- **les trois cibles portent `data-drop`** (`base`, `battlefield`, `arena`), posé à **chaque état** et
  non pendant le glissé : c'est un fait de la vue, et un parcours au clavier n'aura qu'à les énumérer.

**Nommé et NON fait : la Champion Zone comme seconde ORIGINE.** Le cadrage la mettait dans 5.2 ; elle
attend **5.1.4**, qui donne à `PlayCard::begin()` sa seconde zone. Le jour où elle sera là, ce module
gagne une case de plus **au départ** (`[data-zone="champion"][data-side="{côté}"]` devient une source
de glissé) et **pas une ligne à l'arrivée** : les trois cibles de dépôt sont celles de la 355.2 et ne
dépendent pas de la zone d'où la carte vient.

#### Ce qui a été écrit, et où

| Fichier | Ce qu'il porte |
|---|---|
| `public/js/session/drag.js` (neuf) | la composition pure (`playActionId`, `playAction`, `targetOf`) et `CardDrag` — le marquage à chaque état, les cinq écoutes, l'envoi |
| `public/js/session/main.js` | le câblage : le **même** canal que la boucle, la modale, la 305 et les runes ; `drag.render()` **après** le plateau |
| `public/css/rb-bd-drop.css` | **deux** règles neuves — `.rb-bd__play.fx-drop` et son `.is-over`. À REMONTER AU DESIGN, avec les deux qui y étaient déjà |
| `templates/session/play.html.twig` | un commentaire, celui du `<link>` de `rb-bd-drop.css` |

**La saisie s'écoute depuis `document`, le dépôt depuis `#board`**, et la dissymétrie a une raison de
mise en page : les deux mains sont des overlays `position: fixed` **hors** du cadre 16/9, donc une
délégation depuis le plateau laisserait muettes exactement les cartes qu'on saisit. C'est la frontière
que `preview.js` avait déjà tracée.

#### Les tests, et les mesures

Tous mesurés dans cette session, dans les conteneurs.

| Cible | Avant (tranche 4 + addendum A1) | Après |
|---|---|---|
| `make js-check` | vert | vert (1 fichier de plus) |
| `make js-test` | 90 tests, ~87 ms | **100 tests**, ~103 ms |
| `make js-e2e` | 18 tests / 11 min 12 | **23 tests / 11 min 41** (+37,0 s pour le fichier) |
| `make test` | 1 490 tests, 33 848 assertions | inchangé (aucun fichier PHP touché) |

**Le coût du fichier est mesuré parcours par parcours**, jamais au total de la suite (le total n'est
pas comparable d'un passage à l'autre, `CLAUDE.md` le dit) : 67 ms, 412 ms, 207 ms, 94 ms et 2,0 s
pour les cinq, le reste des 37,0 s étant le montage partagé — une vraie partie, son Mulligan et deux
Main Phases traversées jusqu'à ce qu'une carte soit offerte. Trois passages du fichier seul (37,6 s /
36,9 s / 37,0 s) et **un passage complet à 23 verts en 11 min 41**, dont la partie CPU contre CPU à
7,8 min pour ses 45 relances — la même partie qu'avant, ce qui est le contrôle qu'on attend d'un
changement de rendu.

Le test unitaire porte sur ce qui n'a pas de DOM : les **trois formes** de l'identifiant, l'aire qui
ne porte **aucune** destination, les deux-points de l'instance qui ne sont jamais échappés (le serveur
découpe par la droite, `RiftboundTurnActions` `#decoupe`), le silence quand aucune carte n'est saisie,
et le **refus bruyant** d'une cible inconnue ou d'un Battlefield sans index.

Le parcours e2e joue **une** partie réelle (graine 1, siège humain en position 0) et l'ordre de ses
cinq tests est porteur — les deux **refus** viennent avant la réussite, parce qu'un `422` ne change
rien à l'état et laisse la carte en main pour le test suivant :

1. aucune illustration n'est une source de glissé (la non-régression du 2026-08-16) ;
2. les six cartes de la main sont saisissables alors que cinq sont `unplayable`, les **quatre** cibles
   s'allument à la SAISIE, `.is-over` est **seule** sur la case survolée, et tout retombe au `dragend` ;
3. une unité lâchée dans l'aire part quand même → `[action_not_offered]` + sa règle dans la boîte ;
4. un Battlefield non contrôlé s'allume, le dépôt part, le moteur refuse (355.2.a) ;
5. on tape ses runes (au clavier, voir plus haut), on pose sur la Base, l'unité entre — un seul pas.

**La graine est choisie sur une mesure et non au hasard** : un balayage de huit graines par l'API a
relevé la première Main Phase de chacune où une carte devient offerte ; la **1** est la plus courte —
un tour passé, `Vanguard Sergeant` (4 Energy) sur cinq runes. Le parcours ne code pourtant aucun de
ces chiffres : il cherche la première carte que la projection dit offerte et lit son coût dans la même
projection. Une autre graine le rendrait plus lent, pas faux.

**Deux captures sont déposées** dans `tests/js/test-results/`, et la première n'affirme rien — elle
sert à l'œil : `drag-en-vol.png` (les quatre cases allumées, le Battlefield 0 en `.is-over`, la carte
`.is-dragging`) et `drag-posee.png` (l'unité sur la Base, couchée parce qu'elle entre épuisée).

**Le rouge est vérifié sur deux défauts construits**, et chacun rougit à l'étage qui doit le voir :

| Défaut | Ce qui rougit |
|---|---|
| l'aire compose `:base` au lieu de rien (`destinationOf`) | `make js-test` (2 tests) **et** `make js-e2e` — le dépôt dans l'aire devient LÉGAL, donc la boîte d'erreur reste masquée et le parcours tombe dessus |
| le front refiltre la main sur `unplayable === null` | `make js-e2e` seul (« 6 attendues, 1 reçue ») — `js-test` reste **vert**, ce qui est exact : la fonction pure n'est pas en cause, et c'est précisément pourquoi le parcours existe |

### Ce que le contrat de 5.1 doit laisser OUVERT — le paiement en runes n'est pas le seul (Raulnet, même soir)

Deux cartes posées par Raulnet bornent la forme du contrat, et il vaut mieux les avoir lues avant
d'écrire une ligne de 5.1 : elles montrent que « poser une carte » n'est pas un seul verbe, et que
ce qui suit un dépôt n'est pas toujours « le pool couvre ou pas ».

**`Chemtech Enforcer` (ogn-003-298) — « *[Assault 2] … When you play me, discard 1.* »** Le coût
est 2 Energy, standard ; le discard n'est **pas** un coût additionnel (356.2 exige « *as an
additional cost* ») mais un **Play effect** (383.4.a) : une capacité déclenchée qui part quand
l'unité est jouée, va sur la Chain comme tout déclenchement (le moteur lui donne sa FEPR depuis la
task-04 — l'adversaire y a une fenêtre avant qu'elle résolve, 337.4, que le Smart Pass lui épargne
s'il n'a rien à y jouer), et dont la **résolution pose une décision** au joueur : *laquelle*
défausser. Trois choses en découlent :

- ce n'est pas l'attente `pay` — le paiement est fini, la carte est sur le Board (337.2). C'est une
  attente `choice` (355.3 pour les modes, et ici le choix d'une carte de sa main), le genre
  d'`AwaitingKind` qui **n'a aucun producteur** aujourd'hui ; et `discard` n'a **aucun handler**
  (422.2.a, cas 1 « vacuité » de `#grain-action`, ce qui rend la carte jouable en la privant de son
  effet — un aveu daté du moteur, à re-mesurer le jour où le handler naît) ;
- le geste qui y répond est un **glisser-déposer de la main vers le Trash** — le même vocabulaire de
  gestes que le reste de la tranche, un identifiant composé (`choice:…`), jamais une modale ;
- **il ne va pas dans 5.1** : c'est une décision de résolution, pas de paiement, et sa place est la
  **tranche 7**, qui devient « Cibler **et choisir** » (355.8, 355.3, et les choix de carte comme
  celui-ci) — le producteur de `choice` et le handler `discard` sont son chantier moteur.

**Ce que ça impose quand même à 5.1** : l'attente `pay` doit être servie comme « **ce qui reste à
payer** » et non comme « les runes » — Energy, Power par domaine aujourd'hui, et demain les coûts
non standard de la 357.2 (« *pay any non-standard Cost … in any order* » : un kill, un discard « *as
an additional cost* », que le compilateur refuse encore, `additional_cost` 50 cartes). Un contrat qui
nommerait la rune dans sa forme serait à réécrire au premier `Cruel Patron`.

**Le Hide (811) — la seconde façon de mettre une carte en jeu, et ce n'est PAS un Play.** La 811.1.b
l'écrit en entier : sur son tour, en Open State, « *you may pay [A] to hide this facedown at a
battlefield you control that doesn't already have a facedown card hidden there* » ; `[A]` est un
Power de n'importe quel domaine (135.2.e.5.a), d'où le recyclage d'une rune (164.2.b) — le joueur
**tape d'abord, pose ensuite**, exactement la séquence de 5.1, et le moteur paie `[A]` depuis le
pool. Mais la 811.1.c.1 (« *Hide is not a subset of Play* ») et la 811.1.c.2 (« *does not open a
chain* ») en font une **Discretionary Action à part** : son verbe est le sien (`hide:{instance}:
{battlefield}`), sa cible de dépôt est la **zone cachée** d'un Battlefield contrôlé, et il ne passe
ni par `PlayCard` ni par la Chain. La suite — la carte gagne `[Reaction]` face cachée (811.6), se
joue en ignorant son coût de base et sous les restrictions de la 811.1.d — est le chantier que
`.agent/moteur.md` nomme depuis la task-03 (rien ne peuple la `FacedownZone`).

- **Ce que 5.2 lui doit** : le vocabulaire des cibles de dépôt est **par verbe** — Base ou
  Battlefield contrôlé pour `play:` d'une unité, l'aire pour `play:` d'un sort, la zone cachée d'un
  Battlefield contrôlé pour `hide:` — et le front compose l'identifiant depuis la case où la carte
  tombe, sans savoir si la carte porte `[Hidden]` : c'est le moteur qui refuse (`422`, 811.1) ;
- **où il va** : une sous-tranche à part, **5.6 — Hide**, après 5.5, avec son chantier moteur
  (`FacedownZone` peuplée, l'action `Hide`, puis jouer depuis la face cachée avec `[Reaction]` et
  la 811.1.d posée sur la `TargetRequirement` de la 355.8). Elle est ici et non en tranche 9 parce
  que c'est le **même geste** que 5.2 avec une case de plus — et le même paiement que 5.1.

### 5.2 — le cadrage (rappel) : poser une carte par glisser-déposer (353 + 355.2)

- **Depuis la main OU la Champion Zone** (décision Raulnet) — le Chosen Champion se joue « *même
  processus, autre zone d'origine* » (`.agent/moteur.md`), et `PlayCard::begin()` n'a que
  `fromHand()` : c'est la seule ligne de `src/` de cette sous-tranche, et elle sert aussi la reprise
  de 5.1. **Pas de modale.**
- Une unité se pose sur sa Base ou un Battlefield qu'elle contrôle (355.2.a) → `play:{instance}:{location}` ;
  un sort se pose dans l'aire → `play:{instance}` tout court (`PlayLocation` : lui donner une
  destination nommerait un choix que la 355.2 ne lui offre pas).
- **Toutes les cartes sont glissables.** Le front ne filtre pas ce qui est jouable — une carte
  déposée qui ne l'est pas revient en `422` dans la boîte du plateau avec son code fermé et sa
  règle, comme une rune tapée hors de son tour à la tranche 4. Le `unplayable` par carte que la
  projection sert déjà (`.agent/routing.md`) est l'affordance servie, jamais une décision.
- `.is-dragging` existe dans le thème (`rb-bd-hand.css`) ; l'e2e sait dispatcher un glissé avec un
  `DataTransfer` réel (task-17), et le drag natif du 2026-08-16 a son test de non-régression.

### 5.3 — cadrée (2026-08-19) : la carte en attente de paiement est RENDUE là où le moteur la met, et le double clic droit la reprend

**Ce qu'elle referme** : la moitié visible de 5.1 et de 5.2. Depuis 5.1.2, poser sans avoir tapé est
légal — la carte quitte la main, va sur la Chain en **Pending** (354.1, 354.2) et le moteur attend les
taps ; depuis 5.1.5 l'attente a sa seconde sortie, `unplay:{instance}`. Mais le plateau ne montre la
carte **nulle part** (5.2, « *une carte posée à pool vide disparaît de l'écran* ») et personne ne peut
la reprendre à la souris. 5.3 rend la carte, rend ce qui reste à payer, et envoie la reprise. **Front
seul** : aucune ligne de `src/`, aucun crochet `data-*` ajouté au gabarit — tout ce qu'elle lit est
servi (`projection.chain`, `awaiting.detail`, `viewerSeat`, `seq`), tout ce qu'elle envoie est composé.

**⚖️ tranchés (Raulnet, 2026-08-19)** — deux questions posées avant d'écrire, parce que la réponse
changeait le travail :

1. **Où la carte se rend : dans l'hôte Chain** (`[data-chain]`, §12.13, section 30 du thème) — la
   carte seule, en face de carte, sans tête, sans ordre, sans voile. C'est là que le moteur la met
   (328 : la Chain est une **Non-Board Zone** ; 108.1.b : publique), la place existe dans le gabarit
   depuis la task-12, et un sort comme une unité y ont un endroit. Le prix est nommé : la carte
   « saute » du point de dépôt vers le coin haut-droit de l'aire. Écartées, et pourquoi : *à la
   Location choisie* (`choices.location`) — ce serait dire qu'elle est sur le Board avant la 359.2, et
   un sort reçoit `base` **du moteur** par défaut et non du joueur, donc il n'aurait pas d'endroit
   honnête ; *dans la main, grisée* — il faudrait recomposer la main (servie + Pending du spectateur),
   mentir sur la zone (elle l'a quittée, 354.1), l'atténuation Closed du thème ne l'atteindrait pas
   (la main est hors de `.rb-bd`), et un Chosen Champion devrait revenir dans sa case et non dans
   l'éventail ;
2. **C4 : les scanlines tant que la carte est Pending, le décalage UNE fois à l'entrée** — voir
   `#c4`. L'effet n'est pas dans le thème, contrairement à ce que le rappel de 5.3 affirmait.

#### Ce qui est servi, et ce qu'on en lit — rien d'autre

| Champ | Ce que 5.3 en fait |
|---|---|
| `projection.chain.items[]` — `instanceId`, `controller`, `kind`, `status`, `rule`, `choices`, `card` (décrite : nom, image, coût, types) | rendre **les items `kind: card` / `status: pending`** — au plus un à la fois, l'offre n'ayant aucun `play:` sous `pay` — dans l'hôte Chain. `choices` n'est pas lu (la Location est un fait du moteur, pas un endroit à dessiner — ⚖️ 1) ; `origin` n'est pas servi et n'a pas à l'être : c'est le moteur qui rend la carte d'où elle vient |
| `projection.awaiting` — `kind: pay`, `seat`, `rule: 444`, **`detail: {energy, power}`** (5.1.3) | la ligne d'attente du bandeau dit ce qui **reste à payer**, mot pour mot — jamais recalculé depuis le coût imprimé |
| `projection.viewerSeat` | marquer la carte Pending **du spectateur** comme reprenable — un rendu, pas une décision, le même que `data-rune-gesture` (« la Base de l'adversaire n'a aucune attente pour le spectateur ») |
| `projection.seq` | part avec la Command (`409` si périmé) |

Un item `kind: ability` Pending (le cas `#au-dessus` de 5.1.5 — une capacité déclenchée posée
au-dessus de la carte) porte `card: null` et **n'est pas rendu** par 5.3 : c'est un item de la liste de
la tranche 8, et la reprise l'emporte côté moteur sans que le front ait à le savoir (`detail.undone`).
Un item **Finalized** (un sort dans sa fenêtre de Reactions) n'est pas rendu non plus — « le seul rendu
de la Chain de cette sous-tranche est la carte Pending elle-même » ; c'est la tranche 8 qui dessine la
Chain. L'hôte redevient `hidden` dès qu'aucune carte Pending n'est servie, et **le voile
(`[data-chain-veil]`) reste masqué** : à `z-index: 29` sur toute l'aire, il prendrait les clics des
runes que le joueur doit précisément taper.

#### Ce qui arrive : la carte Pending dans l'hôte Chain — `public/js/session/chain.js`

Un module neuf, et il porte le nom de l'hôte parce que la tranche 8 l'**étend** (tête, ordre, items,
voile) au lieu d'en écrire un second : ce que 5.3 y met est ce que §12.13 appelle un item Pending,
réduit à la seule chose qu'on ait à montrer.

- **La face** est celle de `cards.js face(card)` — la même fabrique que la main et le plateau, donc
  `data-instance-id`, `data-card-id`, `data-card-name`, et **la touche `I`** (`preview.js`) marche
  sans une ligne. Elle est un `.rb-bd__face` dans `.rb-bd`, donc **l'atténuation Closed du thème s'y
  applique telle quelle** (`.rb-bd[data-state$="closed"] .rb-bd__face:not([data-playable])`) — c'est
  ce que « grisée » veut dire, et c'est la première fois que cette règle du thème s'applique à ce pour
  quoi elle a été écrite. Ce qu'il faut savoir avant de s'en étonner à l'écran : **tout le plateau
  est à 42 % pendant une attente `pay`** depuis la tranche 1 (constaté, non contourné : la marque
  positive `[data-playable]` est une remontée au design) — la carte Pending n'est pas *plus* grise
  que le reste, elle est **ailleurs** (l'hôte) et **marquée** (C4, le mot) ;
- **le mot** (§17 : la forme ne porte pas seule) : sous la face, `.rb-chain__state` du thème —
  « EN ATTENTE » avec la puce `.rb-ruleref` **444** — le vocabulaire que la section 30.2 donne à un
  item Pending ; et l'`aria-label` de la face dit la carte, l'état, et le geste pour qui le tient ;
- **le marquage** : `data-unplay="unplay:{instance}"` sur la face quand `controller === viewerSeat`
  — l'identifiant **composé** dans la grammaire du moteur (`RiftboundTurnActions::unplayActionId()`)
  et jamais cherché dans `legalActions` (`mulligan.js` `#composer-nest-pas-decider`). Le curseur et
  le `tabindex="0"` suivent la marque, comme `[data-rune-gesture]` à la tranche 4 : le curseur ne
  peut pas mentir. Pas de `role="button"` — il promettrait une activation à Entrée/Espace que rien ne
  fournit, la raison que 5.2 a donnée pour les cartes de la main ;
- **la réconciliation** : rendu à **chaque état**, après `BoardView.render()` ; le nœud est gardé par
  instance tant que la même carte est Pending (le focus clavier survit aux taps — la leçon de la
  tranche 4, `BoardView.flow()`), l'hôte vidé et `hidden` sinon.

<a id="c4"></a>
#### Ce qui arrive : C4, transcrit dans `rb-bd-fx.css` — et la correction d'un fait

Le rappel de 5.3 disait « *`.fx-glitch` vit dans `theme-neon-rift.css`, donc aucun CSS custom* ».
**C'est faux, et il fallait le relire avant d'écrire** : le thème n'a que `.rb-fx-glitch` (§16) — au
**survol** seulement, sous `[data-rb-fx="on"]`, que seul `templates/home/index.html.twig` pose, et que
§16 interdit nommément sur le plateau (« *la zone de données ultime* »). Le « *C4 — Glitch +
scanlines, celui du thème, terminé* » de Raulnet est l'entrée du **catalogue** `public/design/card-fx.html`
(§15.10bis) : `.fx-glitch .card::after` — des scanlines **permanentes** en `repeating-linear-gradient`
— et `.fx-glitch:hover .card` — le décalage `fx-glitch-shift`, 260 ms, `steps(4, end)`, une fois. Et
`rb-bd-fx.css` est **exactement** le fichier de transcription de ce catalogue pour le plateau (A6, la
pile, y est déjà, avec ses écarts écrits). C4 y entre de la même façon, et ses écarts au livrable sont
écrits un par un :

1. **le déclencheur n'est pas le survol mais l'ENTRÉE** : la parure au survol est interdite sur le
   plateau (§15.10bis : « Plateau — C : **Aucun** »), et ce que 5.3 marque n'est pas une parure mais
   un **état** — la carte est Pending (329.1, 354.2). Le décalage joue **une fois** quand la face entre
   dans l'hôte (« déclenché et terminé, jamais en boucle ») et plus jamais tant qu'elle y reste ; les
   scanlines portent l'état le temps de l'attente et tombent avec lui. Le test qui range un effet
   dans sa famille (§15.10bis) décide du `reduced-motion` : couper le décalage ne perd rien (le mot et
   l'hôte portent l'état), et les scanlines sont statiques — donc `prefers-reduced-motion` retire le
   décalage et laisse les scanlines ;
2. **le porteur** est la face (`.rb-bd__face`) et non un `.card` de démo ; le `::after` doit tomber
   **sous** le biseau de la carte, donc à l'intérieur du `clip-path` du thème — à vérifier à l'écran ;
3. **aucune couleur littérale** : le `rgba(255,255,255,.05)` du livrable devient un token (`--rb-text`
   à 5 % via `color-mix`, ou ce que `_tokens-extract.css` offre de plus proche).

**À remonter au design, en une ligne** : C4 est employé comme une marque d'**état** de la Chain
(famille A) sur une carte, ce que le catalogue ne prévoit pas — et la spec n'a aucun effet de famille A
pour « Pending » hors de la ligne `.rb-chain__item.is-pending`.

#### Ce qui arrive : le double clic droit — armer, puis confirmer

Le ⚖️ de 5.1 dit « *double clic droit = reprise carte + runes* ». Le navigateur ne connaît pas le
double clic **droit** : `dblclick` ne se déclenche que pour le bouton principal, et `contextmenu`
arrive un par un, sans compte fiable. Deux façons de le composer, une seule retenue :

- **écartée — une fenêtre de temps** (deux `contextmenu` à moins de N ms) : N serait le **seul nombre
  choisi** de ce dossier, et rien ne le mesure — le délai de double clic de l'OS n'est pas lisible du
  navigateur ;
- **retenue — armer puis confirmer** : le premier clic droit sur la carte Pending **l'arme**
  (`data-unplay-armed`, l'`aria-label` et le `title` disent « *clic droit à nouveau pour reprendre* »),
  le second **envoie** `unplay:{instance}`. Tout autre geste la désarme — un clic gauche n'importe où,
  `Échap`, un nouvel état (le `seq` a bougé, la question n'est peut-être plus la même). Aucune
  constante, un état lisible, et le geste reste **délibéré**, ce qui est ce qu'un double clic
  promettait. Le menu contextuel n'est coupé **que** sur la carte Pending, comme sur une rune.

**Au clavier** (`runes.js` `#le-clavier` — la même logique et pas une lettre inventée) : la carte
Pending du spectateur est focalisable, et la **touche Menu contextuel** (ou `Shift+F10`) y est le nom au
clavier du clic droit — une fois pour armer, une seconde pour envoyer. `Échap` désarme.

**Ce que le front fait de la réponse** : `Accepted` → `resume()` (relire l'état, redemander des pas —
la carte réapparaît dans la main ou dans sa case de Champion parce que la projection la sert là, la
rune redressée parce que la projection la sert prête) ; `Refused` → un toast avec le code fermé et sa
règle (`not_your_seat` 312.1.b, `action_not_offered` 444 — la reprise d'un play déjà fini —,
`nothing_to_withdraw` 358.5 pour qui contourne) ; `409` muet ; `Dropped` muet (UX §22). **Le plateau
n'est jamais repeint depuis la réponse** : `GET /state` reste le seul chemin.

#### Ce qui arrive : le reste à payer, dans la ligne d'attente

`Chrome.awaiting()` rend « attend {nom} — pay § 444 » ; sous `kind: pay`, 5.3 y ajoute **ce que
`awaiting.detail` porte** — `energy` et chaque domaine de `power`, avec les symboles que la rangée
des runes emploie déjà (`board.js symbol()`, le sprite inliné ; `colorless` sur son initiale) :
« reste à payer : 2 Energy · 1 Fury ». Une fonction pure de `translate.js` (`remainingCostLine(detail)`)
le compose ; rien n'est déduit : un `detail` à `{energy: 0, power: {}}` est un état que le moteur ne
sert pas (il paie sans insérer de pas) — la fonction l'écrit « reste à payer : rien » plutôt que de le
cacher, pour la raison qui fait afficher un `kind` inconnu.

#### Ce qu'il ne fait pas — et c'est le critère de recette

- **il ne lit pas `legalActions`** — `git grep legalActions public/js tests/js` ne trouve que les
  commentaires qui disent de ne pas le lire ;
- **il ne décide pas QUI peut reprendre** : il marque la carte du spectateur et envoie ; le moteur
  refuse l'autre siège (`not_your_seat`). Ce n'est pas la 337.1 appliquée à l'écran — c'est le même
  rendu que les runes d'en face, non saisissables parce qu'elles n'ont aucune attente pour le
  spectateur ;
- **il ne décide pas si la carte PEUT être reprise** — Pending ou Finalized, la plus ancienne ou non :
  il marque ce que la projection sert `status: pending`, et le moteur dit le reste
  (`nothing_to_withdraw`) ;
- **il ne dessine rien à la Location** (⚖️ 1) et **ne touche pas au dépôt de 5.2** ;
- **il ne rend ni tête, ni ordre, ni item Finalized, ni capacité, ni voile** — tranche 8 ;
- **il ne recalcule aucun coût** — le reste à payer est `awaiting.detail`, lu mot pour mot ;
- **il ne repeint pas le plateau** depuis la réponse d'un geste.

#### Les refus — aucun code neuf

Tous existent depuis 5.1.5 et ont leur phrase dans `REFUSALS` (`api.js`, vingt-cinq codes, un par
valeur de l'enum) : `not_your_seat`, `action_not_offered`, `nothing_to_withdraw`. `RefusalCodeTest` et
`session-api.test.js` restent verts **sans changement** — c'est un critère.

#### Ce qui le prouve

| Test | Ce qu'il tient |
|---|---|
| `session-chain.test.js` (neuf, pur) | `pendingCards(projection)` : les items `card`/`pending` et eux seuls (ni `ability`, ni `finalized`) ; `unplayActionId(instance)` compose `unplay:{instance}` avec les deux-points jamais échappés ; la marque suit `viewerSeat` (nulle en CPU vs CPU) ; l'armement : premier clic → armée, second → envoi, tout autre geste ou un `seq` neuf → désarmée |
| `session-translate.test.js` (repris) | `remainingCostLine()` : energy seule, power seul, les deux, deux domaines, `{0, {}}` écrit et non caché ; `awaitingLine()` inchangée |
| `session-runes.test.js` (repris) | le clic droit sur une rune recycle toujours — les deux écoutes `contextmenu` ne se marchent pas dessus (la rune n'a pas `data-unplay`, la carte Pending n'a pas `data-rune-gesture`) |
| `session-chain.spec.js` (neuf, e2e, même montage que `session-drag.spec.js` — graine 1, siège 0 humain) | 1. poser à pool vide → `awaiting.kind = pay`, l'hôte `[data-chain]` visible, **une** face Pending avec le mot et `444`, le bandeau dit le reste à payer ; 2. un clic droit arme, un clic gauche ailleurs désarme — rien n'est parti (le journal n'a aucune ligne `unplay:`) ; 3. deux clics droits → la carte est de retour dans la main (`handOf()`), l'hôte masqué, `awaiting.kind = discretionary`, le journal porte `kind: pay`, `rule: 444.2.a`, `detail.origin = hand` ; 4. taper une rune, poser (reste à payer > 0), reprendre → la rune est **prête** (`exhausted: false`), `detail.returned.readied` la nomme ; 5. au clavier : focus, Menu, Menu → repris ; 6. `reduced-motion` : le décalage ne joue pas, la face et le mot sont là |
| `make js-check`, `make js-test`, `make js-e2e` | verts ; `make test` **inchangé** (aucun fichier PHP touché) |

**Le rouge à vérifier sur deux défauts construits** : le module filtre sur `controller === viewerSeat`
**avant de rendre** (au lieu de marquer) → un compte sans siège ne verrait plus une Chain publique
(108.1.b), le parcours 1 relu depuis un second compte rougit ; et un `unplay` envoyé dès le premier
clic droit → le parcours 2 rougit sur le journal.

**Les mesures attendues** : `js-test` 116 → ~128, `js-e2e` 23 → 29 (un fichier : ~40 s de montage
partagé plus six parcours courts), `make test` 1 530 inchangé. À relever parcours par parcours, jamais
au total.

**À constater à l'écran, nommé d'avance** : l'hôte `.rb-chain` est ancré en haut à **droite** de l'aire,
à `z-index: 30` — pour un humain assis en **1** (rendu en haut, `sideOf()`), il peut recouvrir un coin
de sa rangée de runes, et les parcours jouent le siège 0. Si c'est le cas, c'est une remontée au design
(la position est du CSS de page, §12.13), pas un contournement. Et la géométrie du `::after` sous le
biseau (point 2 de `#c4`).

**Ce que 5.3 laisse, nommé** : la Chain entière — tête, ordre, items Finalized, capacités, voile et la
transition `is-final` — à la **tranche 8**, qui étend `chain.js` ; la raison d'une carte grise en main
(`unplayable`, `#pourquoi-pas-jouable`) reste un `console.info` ; la marque positive `[data-playable]`
reste une remontée au design, et « tout le plateau à 42 % sous `pay` » avec elle.

#### 5.3 — livrée (2026-08-19)

**Ce qui a changé, en une phrase** : la carte posée à pool vide **se voit** — dans l'hôte Chain, à
la taille d'une carte de plateau, atténuée par le thème et marquée du C4 —, la ligne d'attente dit
ce qu'il **reste à payer**, et deux clics droits la **reprennent** (444.2.a → 358.5). Front seul :
aucune ligne de `src/`, aucun crochet `data-*` ajouté au gabarit.

##### Ce qui est arrivé, site par site

| Où | Ce qu'il porte |
|---|---|
| `public/js/session/chain.js` (neuf) | tout : `pendingCards()` et `unplayActionId()` (purs), la classe `Arming` (l'armement, sans DOM et **sans horloge**), et `ChainView` — le rendu réconcilié de la face + le mot, la marque `data-unplay` du seul contrôleur, les trois écoutes, l'envoi |
| `public/js/session/translate.js` | `remainingCostLine(detail)` — `awaiting.detail` mis en français, `parts` pour l'écran et `text` pour le survol et le lecteur d'écran ; `REMAINING_LABEL` et `NOTHING_DUE` à côté |
| `public/js/session/chrome.js` | la ligne d'attente gagne son `[data-remaining]` **sous `kind: pay` et sous lui seul**, avec les symboles de domaine du sprite |
| `public/js/session/cards.js` | `SYMBOLISED` et `domainSymbol()` ont MONTÉ ici : la rangée des runes disait déjà un domaine, la ligne d'attente doit le dire aussi, et deux copies auraient fini par en dessiner six d'un côté et cinq de l'autre (`#symbolise`) |
| `public/js/session/board.js` | consomme les deux au lieu de les porter — **son repli reste chez lui** (`rb-runes__initial` est une classe de cette rangée-là) |
| `public/js/session/main.js` | le câblage : le **même** canal, la même `actionUrl`, le même `resume`, le même `notice` que les runes et le glissé ; `chain.render()` **après** `BoardView.render()` |
| `public/css/rb-bd-fx.css` | **C4 transcrit** — les scanlines en `::after` tant que la carte est Pending, le décalage `fx-glitch-shift` joué UNE fois à l'entrée, `prefers-reduced-motion` qui retire le décalage et garde les scanlines. Trois écarts au livrable écrits un par un (`#c4`) |
| `public/css/rb-bd-chain.css` | **deux règles** : `align-self` et la hauteur de la face dans l'hôte, la marge du mot. À REMONTER AU DESIGN avec les deux blocs qui y étaient déjà |
| `templates/session/play.html.twig` | un commentaire, celui du `<link>` de `rb-bd-chain.css`, qui énumérait ce que le fichier porte |
| `tests/js/e2e/_game.js` | `handOf()` et `offeredCard()` ont MONTÉ depuis `session-drag.spec.js` (second lecteur), plus `projectionOf()` et `journalOf()` |

##### Les deux ⚖️ appliqués, et ce que l'écran en dit

**⚖️ 1 — l'hôte Chain.** La carte se rend dans `[data-chain]`, la place que la task-12 avait laissée
vide. Mesuré à l'écran : l'hôte est à `x 1203..1483, y 66..244` sur un cadre de 1600×900, la face à
`88×123` (`--bd-card-h`), et le mot dessous. Le prix annoncé est payé — la carte « saute » du point
de dépôt vers le coin haut-droit — et rien d'autre n'a été découvert.

**⚖️ 2 — C4 comme marque d'ÉTAT.** Les scanlines portent l'attente, le décalage joue à l'entrée. Le
rappel de 5.3 disait « *celui du thème, donc aucun CSS custom* » : c'était **faux**, le thème n'a
que `.rb-fx-glitch` au survol sous `[data-rb-fx="on"]`, que §16 interdit sur le plateau. C4 est
l'entrée du **catalogue**, et `rb-bd-fx.css` est le fichier de transcription de ce catalogue — A6 y
était déjà, C4 y entre pareil.

##### Ce qui a été constaté à l'écran, et rien n'a été contourné

- **L'ATTÉNUATION CLOSED DU THÈME S'APPLIQUE, ET C'EST MESURÉ.** `#board` porte
  `data-state="neutral closed"` pendant l'attente, et la face de l'hôte Chain calcule
  `opacity: 0.42` — c'est-à-dire `.rb-bd[data-state$="closed"] .rb-bd__face:not([data-playable])`,
  la règle du thème appliquée pour la première fois à ce pour quoi elle a été écrite. C'est ce que
  « grisée » voulait dire, et il n'a fallu écrire aucune ligne pour l'obtenir : il suffisait de
  poser la face **dans** `.rb-bd`.
- **LE `::after` TOMBE BIEN SOUS LE BISEAU** (point 2 de `#c4`, « à vérifier à l'écran »). La face
  porte `clip-path: polygon(8px 0px, …)` du thème, et un `clip-path` écrête ses propres
  pseudo-éléments : les scanlines s'arrêtent au biseau sans qu'on ait eu à les redécouper. Vérifié
  au style calculé **et** à la capture (`chain-pending.png`).
- **L'HÔTE RECOUVRE LE COIN HAUT-DROIT DE LA MOITIÉ ADVERSE**, et c'est le constat que le cadrage
  demandait de faire. Mesuré : l'hôte (`1203..1483 × 66..244`) chevauche la case des compteurs de
  runes du siège **1** (`1310..1398 × 57..97`). Le cadrage l'annonçait pour un humain assis en 1 —
  qui verrait sa PROPRE rangée recouverte —, et les parcours jouent le siège 0, donc ce qui est
  masqué ici est de l'information publique d'en face. **C'est une remontée au design** (la position
  est du CSS de page, §12.13) et non un contournement : rien n'a été déplacé.
- **LA LIGNE D'ATTENTE PASSE À TROIS LIGNES ET SA DERNIÈRE PASSE SOUS LA BARRE DE DÉBOGAGE.**
  `.rb-bd-turn > p` est borné à `32ch` (`rb-bd-turn.css`, « une narration de pas fait quelques
  mots ») et le bandeau est ancré `bottom: var(--rb-sp-4)` : avec « reste à payer : 4 Energy » en
  plus, la phrase se replie et la troisième ligne tombe dans les ~38 px que la barre de débogage
  Symfony occupe **en dev**. Mesuré : bandeau `y 806..884`, paragraphe `y 815..875`, fenêtre 900. Le
  texte n'est pas **écrêté** (le fond du bandeau continue dessous), il est **couvert**, et il ne
  l'est pas hors du mode dev. Non contourné : ni la borne de 32ch ni l'ancrage ne sont du ressort
  de cette sous-tranche, et raccourcir la phrase serait cacher ce que le moteur sert. À REMONTER AU
  DESIGN avec le reste.
- **LE CLIC DROIT SUR L'HÔTE PASSE**, ce qui n'était pas acquis : la main d'en face est un overlay
  `position: fixed` centré en haut, et la 5.2 avait constaté qu'un overlay de main peut rendre une
  zone du plateau incliquable. Ce n'est pas le cas ici — les six parcours cliquent l'hôte au
  pointeur sans `force`.
- **DEUX ÉCOUTES `contextmenu` COHABITENT SANS SE MARCHER DESSUS.** Celle des runes (164.2.b) et
  celle de la carte Pending (444.2.a) sont posées sur `#board` toutes les deux, chacune gardée par
  **sa** marque (`data-rune-gesture` contre `data-unplay`) : une rune n'en porte jamais deux, et le
  menu contextuel n'est coupé que sur le nœud concerné. Le parcours 4 tape une rune pendant qu'une
  carte attend, ce qui exerce la cohabitation dans le même état.

##### Ce que les tests tiennent

| Test | Ce qu'il tient |
|---|---|
| `session-chain.test.js` (neuf, 13) | `pendingCards()` rend les items **carte** et **pending** et eux seuls (ni `ability` — le cas `#au-dessus` de 5.1.5 —, ni `finalized`), **sans filtrer sur le spectateur** (108.1.b), dans l'ordre servi ; `unplayActionId()` compose la grammaire du moteur avec les deux-points **jamais** échappés ; `Arming` : premier geste → armé, second → envoi, l'armement tombe avec l'envoi, tout autre geste ou une autre carte → désarmé |
| `session-translate.test.js` (+7) | `remainingCostLine()` : Energy seule, Power seul avec son domaine, les deux dans l'ordre du coût, deux domaines, `{0, {}}` **écrit et non caché**, un `detail` tordu qui ne met jamais `NaN` dans une phrase, un domaine à zéro qui ne s'écrit pas |
| `session-runes.test.js` (+1) | les deux grammaires sont **disjointes** — un clic droit de rune reste un `add:recycle:`, et il ne peut pas composer la reprise |
| `session-chain.spec.js` (neuf, e2e, 6) | 1. posée à pool vide → `awaiting.kind = pay`, la carte a quitté la main, l'hôte s'ouvre sur **une** face avec « EN ATTENTE » et sa puce `444`, le voile reste masqué, le C4 est posé, et le bandeau dit le reste à payer **lu dans la projection** ; 2. un clic droit arme, un clic gauche **hors du plateau** désarme, et le **journal** n'a aucune ligne `unplay:` ; 3. deux clics droits → carte en main, hôte masqué, `awaiting.kind = discretionary`, journal `kind: pay` / `rule: 444.2.a` / `decidedBy: null` / `detail.origin = hand` ; 4. une rune tapée puis la carte posée (reste à payer > 0) → la reprise la rend **prête** et `detail.returned.readied` la nomme ; 5. au clavier, `ContextMenu` ×2 ; 6. `reduced-motion` : `animationName: none` et les scanlines toujours là |
| `git grep legalActions public/js tests/js` | **aucune lecture** — que des commentaires qui disent de ne pas le lire |

##### Les mesures — parcours par parcours, jamais au seul total

| Cible | Avant (5.2 + toasts) | Après |
|---|---|---|
| `make js-check` | vert | vert (1 fichier de plus) |
| `make js-test` | 116 tests, ~100 ms | **137 tests**, ~104 ms |
| `make js-e2e` | 23 tests | **29 tests**, 12 min 53 (passage complet, tout vert) |
| `make test` | 1 530 tests, 34 070 assertions | **inchangé** — 1 530 / 34 070, aucun fichier PHP touché |

**Le coût du fichier, parcours par parcours et jamais au seul total** (le total d'un passage n'est
pas comparable d'une fois à l'autre, `CLAUDE.md` le dit) :

| Parcours | Seul (2 passages) | Dans le passage complet |
|---|---|---|
| 1 — posée à pool vide, rendue | 784 ms / 800 ms | 730 ms |
| 2 — un clic droit arme, rien ne part | 228 ms / 248 ms | 186 ms |
| 3 — deux clics droits reprennent | 606 ms / 595 ms | 613 ms |
| 4 — la rune revient prête | 1,4 s / 1,4 s | 1,5 s |
| 5 — au clavier | 798 ms / 826 ms | 815 ms |
| 6 — mouvement réduit | 577 ms / 567 ms | 572 ms |
| **le fichier** | **40,8 s / 39,7 s** | — |

Soit **~4,4 s de gestes** et ~35 s de montage partagé : un vrai Setup Process, un Mulligan, et les
tours traversés jusqu'à ce qu'une carte soit offerte. C'est le même montage que le parcours du
glisser-déposer, à la seconde près — les deux fichiers jouent la même partie de graine 1 et ne
divergent qu'après.

**Le contrôle du passage complet est la partie CPU contre CPU**, et il tombe juste : **45 relances,
jusqu'à T46**, exactement comme avant cette sous-tranche — la même partie, ce qui est ce qu'on
attend d'un changement de rendu. Elle a mis **478,1 s** contre 421 s mesurés seule et 461 s à deux
passages concurrents ; le total du fichier reste dominé par elle (8,8 min sur 12,9).

##### Le rouge vérifié sur deux défauts construits

| Défaut construit | Ce qui rougit |
|---|---|
| `pendingCards()` filtre sur `controller === viewerSeat` **avant de rendre** | `make js-test` — le test « la carte Pending d'EN FACE est rendue : la Chain est publique (108.1.b) ». **`js-e2e` reste vert**, et c'est exact : les six parcours jouent le siège qui contrôle l'item, donc le filtre y est invisible. Le cadrage nommait « le parcours 1 relu depuis un second compte » ; ce compte n'existe pas dans l'outillage e2e (une seule identité, `auth.setup.js`), et le monter pour ce seul contrôle aurait coûté un second montage complet. C'est le test unitaire qui garde la propriété, et il la garde entièrement |
| `press()` envoie **dès le premier** clic droit | `make js-e2e` — le parcours 2, sur l'armement (« element(s) not found » sur `data-unplay-armed`), et le journal derrière. **`js-test` reste vert**, et c'est exact aussi : la classe `Arming` n'est pas en cause, c'est son câblage dans la vue — la même forme que le second défaut de 5.2, et la raison pour laquelle le parcours existe |

##### Écarts au cadrage — deux, tous les deux dits

1. **`pendingCards()` filtre sur `kind` et pas sur un `kind: card`.** Le cadrage écrit « les items
   `kind: card` » ; le vocabulaire du moteur n'a pas cette valeur — `ChainItemKind` vaut `spell`,
   `permanent` ou `ability`. Le module porte donc `CARD_KINDS = {spell, permanent}`, miroir fermé de
   l'enum, et un item de sorte carte que la projection ne **décrirait** pas (`card: null`) est traité
   comme un défaut de payload : rien n'est dessiné et la console crie. Dessiner un dos affirmerait
   le contraire de la 328, qui pose le carton face visible.
2. **Deux règles de CSS de mise en page en plus du C4**, dans `rb-bd-chain.css` et non dans
   `rb-bd-fx.css` : l'hôte est un flex en colonne, donc sans `align-self: start` la face serait
   étirée en largeur et son biseau déformé. Ce n'est pas un effet, c'est la place d'une carte dans un
   composant que le thème n'a écrit que pour des lignes — d'où le fichier de la Chain, et la
   remontée au design avec les deux blocs qui y étaient déjà.

##### Ce que 5.3 laisse, nommé

La **Chain entière** — tête, ordre, items Finalized, capacités, voile et la transition `is-final` —
à la tranche 8, qui **étend** `chain.js` au lieu d'écrire un second module ; la raison d'une carte
grise en main (`unplayable`, `#pourquoi-pas-jouable`) reste un `console.info` ; la marque positive
`[data-playable]` reste une remontée au design, et « tout le plateau à 42 % sous `pay` » avec elle.
Et trois remontées au design sortent de cette sous-tranche : **C4 employé comme marque d'état de la
Chain** (famille A sur une carte, que le catalogue ne prévoit pas), **l'hôte qui recouvre le coin
haut-droit de la moitié adverse**, et **la ligne d'attente à trois lignes** sous une borne de 32ch.

### 5.3 — le cadrage (rappel) : la carte en attente de paiement, et sa reprise

> Le cadrage complet est juste au-dessus (« 5.3 — cadrée (2026-08-19) »). Une affirmation de ce
> rappel était **fausse** et y est corrigée : `.fx-glitch` n'est pas dans le thème.

- **Grisée avec l'effet C4** (décision Raulnet) : « *C4 — Glitch + scanlines, déclenché et terminé,
  jamais en boucle* ». L'effet vit dans le **catalogue** `public/design/card-fx.html` (§15.10bis) et
  non dans `theme-neon-rift.css`, donc il se **transcrit** dans `rb-bd-fx.css` comme A6 — voir `#c4`.
  L'atténuation est celle que le thème applique en Closed (`[data-playable]` négatif), et l'état EST
  Closed (354.1) : c'est la première fois que cette règle du thème s'applique à ce qu'elle a été
  écrite pour dire.
- **Double clic droit** sur la carte grisée → la Command de reprise de 5.1 ; la carte revient à sa
  zone d'origine, ses runes reviennent avec elle. Le front compose l'identifiant et envoie, le
  moteur borne (`AddAbilities` `#undo`).
- Le bandeau dit ce que le pool ne couvre pas — Energy, Power par domaine — parce que c'est **servi**
  par l'attente (`awaiting.detail`), jamais recalculé depuis le coût imprimé.
- Le seul rendu de la Chain de cette sous-tranche est la carte Pending elle-même ; la surimpression
  complète de §12.13 reste à la tranche 8.

### 5.4 — cadrée (2026-08-20) : la fenêtre de Réactions se VOIT, et la passe de Priority s'envoie

**Ce qu'elle referme** : la dernière fenêtre du moteur que cet écran ne rend pas. Depuis la task-04
un sort finalisé *lingers* sur la Chain et la 359.3.c ouvre la fenêtre ; depuis la task-12 elle offre
les **deux** gestes de la 338.1, et le Smart Pass fait qu'un humain **sans** Reaction payable ne la
voit jamais — le moteur passe pour lui, aucun pas d'écran. Quand il la voit donc, c'est qu'il a une
réponse ; or l'écran actuel n'a **ni bandeau, ni bouton, ni le sort visé** : le joueur lit « attend
{lui} — reaction § 309.1.a » et rien d'autre. 5.4 rend les trois et envoie la passe. **Front seul** :
aucune ligne de `src/`, aucun crochet `data-*` ajouté au gabarit.

**⚖️ tranché (Raulnet, 2026-08-20) — le sort finalisé EST rendu dans l'hôte Chain.** Le rappel de
5.4 laissait toute la Chain à la tranche 8 ; à la lettre, le bandeau aurait dit « vous pouvez
réagir » sans montrer **à quoi** — une question sans objet, ce que UX §39 ne peut pas vouloir. C'est
une extension minimale de `chain.js` : les items-cartes **Finalized** se dessinent dans le même hôte
que les Pending de 5.3, avec le mot de leur statut, et la tête, l'ordre, le voile, les capacités et
la transition `is-final` restent à la tranche 8. L'option stricte (sort invisible jusqu'à la
tranche 8) est écartée pour cette raison-là seule.

#### Ce qui est servi, et ce qu'on en lit — rien d'autre

| Champ | Ce que 5.4 en fait |
|---|---|
| `projection.awaiting` — `kind: reaction`, `seat`, `rule: 309.1.a` | le bandeau et le bouton s'allument quand `seat === viewerSeat` ; sinon la ligne d'attente dit déjà qui a Priority, et rien d'autre n'est rendu |
| `projection.chain.items[]` — `status: finalized`, `kind`, `card` | la face du sort dans l'hôte Chain, mot « FINALISÉ » (329.3) — voir ci-dessous |
| `projection.viewerSeat`, `projection.seq` | comme partout : le côté, et le rang qui part avec la Command (`409` si périmé) |

#### Le bouton : le MÊME contrôle que la 305, dont le verbe suit l'attente

UX §41 fixe la place de la zone d'action principale — « toujours au même endroit, pour éviter au
Player de rechercher constamment l'action permettant de continuer ». La 5.4 ne pose donc **pas un
second bouton** : le contrôle de `turn.js` gagne un second verbe, et une fonction pure
(`turnAction(projection)`, l'extension d'`endTurnControl()`) décide lequel :

- `discretionary` + siège du spectateur → **« Fin de tour »**, `pass`, puce `305` — inchangé ;
- `reaction` + siège du spectateur → **« Passer »**, `chain:pass_priority`, puce `339` ;
- tout le reste → éteint, `title` = la ligne d'attente, comme aujourd'hui.

L'identifiant est une **constante composée** (`ChainProcess::PASS_PRIORITY`, sans paramètre), jamais
cherché dans `legalActions`. **Un clic à cheval sur deux états ne peut pas se tromper de passe** :
l'action part avec le `seq` du rendu, et un état intercalé le périme — `409`, muet, `resume()`. C'est
la garde qui rend le contrôle unique sûr, et elle existait avant lui.

**Les trois passes restent trois identifiants**, et le test unitaire de la tranche 3 s'étend au lieu
d'être recopié : `pass` finit une phase (305), `chain:pass_priority` rend la parole sur la Chain
(339), `showdown:pass_focus` fera tourner le Focus (347.2, tranche 6). Les confondre serait une faute
de règle — une passe de Priority pendant un Showdown ne le ferme pas.

#### Le bandeau : « Vous pouvez réagir », et le CSS existe depuis la task-12

`.rb-bd-turn__alert` vit dans `rb-bd-chain.css` depuis la task-12 — l'aplat `--rb-warning`, la puce
qui reprend la couleur du texte, la pleine largeur — et **n'a plus de producteur** depuis la
suppression du JS. 5.4 le rend depuis `turn.js` (il vit dans `[data-turn-actions]`, c'est son hôte)
quand `kind === 'reaction'` et `seat === viewerSeat` : « Vous pouvez réagir » + puce `309.1.a`
(UX §39, RFT-UX-008 — impossible à rater). Il n'est **pas** rendu pour l'adversaire de la fenêtre :
son information est « qui a Priority », et la ligne d'attente la porte déjà.

#### Le sort finalisé dans l'hôte Chain — `chain.js` étendu, pas réécrit

`pendingCards()` devient `cardItems()` : les items-cartes (`CARD_KINDS`, inchangé), **Pending et
Finalized**, dans l'ordre servi. Le mot suit le statut, et rien d'autre ne change :

| Statut | Mot | Puce | C4 | `data-unplay` |
|---|---|---|---|---|
| `pending` | « EN ATTENTE » | `444` | oui | contrôleur seul |
| `finalized` | « FINALISÉ » | `359.3` | **non** | **jamais** |

Le C4 reste aux Pending seuls : il marque « attend TON paiement », et le poser sur un sort qui
résout dirait deux choses avec un seul signe. Aucune marque de reprise sur un Finalized — il n'y a
plus rien à défaire (358.5, le moteur répondrait `nothing_to_withdraw` à qui contournerait). La
réconciliation par instance de 5.3 vaut telle quelle ; deux items-cartes à la fois restent possibles
(`[sort finalisé, Reaction Pending]` — jouer une Reaction pose la seconde au-dessus du premier), et
l'hôte les empile dans l'ordre servi, le plus récent en bas — l'ordre de lecture de la liste, la
flèche « résout du haut » étant la tête de la tranche 8.

#### Jouer une Reaction dans la fenêtre : ZÉRO ligne, et c'est le critère

C'est le glisser-déposer de 5.2 — la 338.1.a.4 dit « *following the steps of playing a card* »,
même `play:` — et le paiement de 5.1 vaut tel quel (444 pose la même attente, 5.3 rend la même carte
Pending, la même reprise s'offre). **Aucun module ne bouge pour ça** ; le parcours e2e le constate,
il ne l'implémente pas.

#### Ce qu'il ne fait pas — et c'est le critère de recette

- **il ne lit pas `legalActions`** — l'identifiant de la passe est une constante ;
- **il ne décide pas si la fenêtre s'ouvre** : le Smart Pass est au moteur, et le front ne regarde
  jamais la main pour ça — le bandeau suit `awaiting`, rien d'autre ;
- **il ne passe jamais tout seul** : pas de « passer automatiquement si rien n'est jouable » — c'est
  précisément ce que le Smart Pass fait déjà côté moteur, là où c'est une règle ;
- **il ne rend ni tête, ni ordre, ni voile, ni capacité, ni la transition `is-final`** — tranche 8 ;
- **il ne repeint pas le plateau** depuis la réponse d'un geste.

#### Les refus — aucun code neuf

`action_not_offered` (une passe hors de toute fenêtre), `not_your_seat` — tous deux existants, leurs
phrases déjà dans `REFUSALS`. `RefusalCodeTest` et `session-api.test.js` restent verts sans
changement.

#### Ce qui le prouve

| Test | Ce qu'il tient |
|---|---|
| `session-turn.test.js` (repris) | `turnAction()` : les trois cas (305 actif, 339 actif, éteint avec la ligne), et **les trois identifiants de passe séparés** — `pass`, `chain:pass_priority`, `showdown:pass_focus` n'est produit par aucun |
| `session-chain.test.js` (repris) | `cardItems()` : Pending et Finalized rendus, `ability` toujours pas ; le mot et la puce suivent le statut ; **aucun** `data-unplay` sur un Finalized, même pour son contrôleur |
| `session-reaction.spec.js` (neuf, e2e) | une partie réelle où le spectateur tient une Reaction payable et où un sort se finalise (le montage — quelle graine, quel deck, qui joue le sort — est à balayer comme 5.2 l'a fait ; si aucune graine raisonnable ne le donne, le dire et monter par l'API) : 1. la fenêtre s'ouvre → bandeau visible avec `309.1.a`, bouton « Passer » actif, le sort **visible** dans l'hôte avec « FINALISÉ » ; 2. la passe part → le journal porte `chain:pass_priority`, la Chain se vide (le CPU passe derrière, `pass_always`), l'hôte se masque, le bandeau tombe ; 3. (si le montage le permet) rejouer la fenêtre et y **glisser** la Reaction — elle part en `play:`, la carte Pending de 5.3 apparaît au-dessus du sort |
| `make js-check`, `make js-test`, `make js-e2e`, `make test` | verts ; `make test` **inchangé** (aucun fichier PHP touché) |

**Le rouge à vérifier sur un défaut construit** : `turnAction()` rend `chain:pass_priority` sous
`discretionary` (les deux passes confondues) → le test unitaire des trois identifiants rougit, et le
parcours de la tranche 3 avec lui (le `pass` du bouton deviendrait illégal en Main Phase).

**À constater à l'écran, nommé d'avance** : le bandeau au-dessus du bouton dans le flux du
`[data-turn-actions]` (l'aplat pleine largeur de la task-12 n'a jamais été rendu — c'est sa première
apparition) ; et l'hôte Chain avec **deux** cartes empilées, que 5.3 n'a jamais montré.

**Ce que 5.4 laisse, nommé** : la surimpression complète (tranche 8) ; `showdown:pass_focus` et
l'emphase Combat/Showdown (tranche 6) ; le mode MANUAL du §46 (un joueur qui veut voir chaque
fenêtre même vide) reste écarté avec le Smart Pass qui l'écarte.

#### 5.4 — livrée (2026-08-20)

**Ce qui a changé, en une phrase** : la fenêtre de Réactions **se voit** — le bandeau « Vous pouvez
réagir » avec sa puce `309.1.a`, le bouton de la 305 qui devient « Passer » (`chain:pass_priority`,
339), et le sort **finalisé** rendu dans l'hôte Chain avec le mot de son statut —, et y jouer une
Reaction n'a coûté **aucune ligne**, comme le cadrage l'annonçait. Front seul : aucune ligne de
`src/`, aucun crochet `data-*` ajouté au gabarit.

##### Ce qui est arrivé, site par site

| Où | Ce qu'il porte |
|---|---|
| `public/js/session/turn.js` | `turnAction()` remplace `endTurnControl()` — même fonction pure, une colonne de plus : elle rend `{enabled, actionId, label, title, alert}` d'après une table de **verbes** fermée (`VERBS`, clefée par `AwaitingKind`). `PASS_PRIORITY` et `ALERT` sont exportés à côté d'`END_TURN` ; `TurnControl.apply()` écrit le libellé et retient l'identifiant, `banner()` pose ou retire `.rb-bd-turn__alert` **avant** le bouton, et `submit()` envoie `this.action` au lieu d'une constante |
| `public/js/session/chain.js` | `pendingCards()` devient `cardItems()` (Pending **et** Finalized, `CARD_KINDS` inchangé) ; `STATES` porte le mot et la puce par statut ; `stateOf()` et `withdrawable()` sont deux fonctions **pures exportées** — c'est ce que `js-test` peut éprouver du rendu ; `draw()` rend **une liste** et `entry()` fabrique un item ; la réconciliation se clefe sur `instanceId|status` (`#la-clef`) ; `mark()` consomme `withdrawable()` |
| `public/js/session/main.js` | le docblock seul — un huitième point à la liste des tranches livrées, et « la Chain entière » devient « le reste de la Chain ». Aucun câblage n'a bougé : `TurnControl` et `ChainView` reçoivent déjà tout ce qu'il leur faut |
| `public/css/rb-bd-chain.css` | **une règle** — `.rb-bd-turn { flex-wrap: wrap }`, la condition que la règle de la task-12 supposait sans l'avoir (voir l'écart nº1) |
| `templates/session/play.html.twig` | un commentaire, celui du `<link>` de `rb-bd-chain.css`, qui énumère ce que le fichier porte. **Aucun crochet `data-*` ajouté** |
| `tests/js/e2e/session-reaction.spec.js` (neuf) | les trois parcours, plus le montage qui ouvre la fenêtre en jouant un sort |
| `.agent/plateau.md` | une phrase datée : « il n'envoie **que** la 305 » a cessé d'être vrai (amendement du 2026-08-20 sous la tranche 3) |

##### Le ⚖️ appliqué, et ce que l'écran en dit

**Le sort finalisé EST rendu dans l'hôte Chain.** La table des deux statuts est celle du cadrage,
tenue mot pour mot : « EN ATTENTE » + `444` + C4 + `data-unplay` pour un Pending du contrôleur,
« FINALISÉ » + `359.3` **sans** C4 et **sans** marque pour un Finalized. Mesuré à l'écran : les deux
faces s'empilent dans la colonne de `.rb-chain`, le plus ancien en haut — donc le sort finalisé
au-dessus de la Reaction qu'on vient de poser par-dessus lui (338.1.a.4), qui est l'inverse de
l'ordre de résolution (340.1) et **c'est voulu** : c'est l'ordre de la liste servie, et la flèche
« résout du haut » est la tête de la tranche 8.

**La réconciliation a été clefée sur `instanceId|status` plutôt que sur l'exemplaire seul**, et le
motif est écrit dans le module : le mot, la puce, le C4 et `data-unplay` changent **tous les quatre**
à l'instant où un item finalise. Garder le nœud demanderait de défaire chacun à la main — dont la
classe `fx-glitch`, qui est précisément ce qui déclenche l'animation d'entrée — pour conserver un
focus clavier qui disparaît de toute façon avec la marque de reprise. Ce que la réconciliation
protégeait reste protégé : tant que la carte **attend**, rien ne bouge.

##### Ce qui a été constaté à l'écran

- **LE BANDEAU DE LA TASK-12 A ÉTÉ RENDU POUR LA PREMIÈRE FOIS, ET IL LUI MANQUAIT UNE LIGNE DE
  CSS.** `.rb-bd-turn__alert` déclare `flex: 1 0 100%` sous le commentaire « sa propre ligne, pleine
  largeur » ; or `.rb-bd-turn` est un `display: flex` **sans `flex-wrap`** (`rb-bd-turn.css`), donc
  un enfant à base 100 % ne descend sur aucune ligne — il s'aligne avec les autres et pousse le
  bouton hors du cadre. Constaté à l'écran, corrigé par la seule règle de CSS de cette sous-tranche
  (voir l'écart nº1). Avec elle, le bandeau occupe bien sa ligne, l'aplat `--rb-warning` va d'un
  bord à l'autre du bandeau et le bouton se place **dessous** — capture `reaction-window.png`.
- **L'HÔTE À DEUX CARTES EXISTE, ET IL TIENT DANS LE CADRE.** Capture `reaction-two-items.png` :
  `Consult the Past` « FINALISÉ §359.3 » puis `Premonition` « EN ATTENTE §444 », les deux à la
  taille d'une carte de plateau, la seconde atténuée par l'état Closed du thème et marquée du C4.
  L'hôte s'allonge vers le bas et reste dans l'aire de jeu ; il recouvre toujours le coin haut-droit
  de la moitié adverse, ce que 5.3 avait déjà remonté au design et que cette sous-tranche **allonge**
  sans le déplacer.
- **LE BANDEAU FAIT MONTER LA ZONE D'ACTION À TROIS LIGNES**, comme le « reste à payer » de 5.3 la
  faisait monter à trois lignes de texte, et avec la même conséquence en **dev** : la dernière ligne
  passe derrière la barre de débogage Symfony. Rien n'est écrêté (le fond du bandeau continue
  dessous) et rien ne l'est hors du mode dev. Même remontée au design que celle de 5.3, pas un
  contournement de plus.
- **LE SORT FINALISÉ EST ATTÉNUÉ COMME LE RESTE** : l'état est Closed (310, une Chain existe), donc
  la règle du thème `[data-playable]` négatif s'y applique — la même que 5.3 avait constatée sur la
  carte Pending. Un Finalized n'est donc pas *moins* gris qu'un Pending ; ce qui les distingue est
  le **mot** et l'absence du C4, ce que §17 demande.

##### Ce que les tests tiennent

| Test | Ce qu'il tient |
|---|---|
| `session-turn.test.js` (repris, 9 → 14) | `turnAction()` : `discretionary` → « Fin de tour » / `pass` / titre `305` / **pas** de bandeau ; `reaction` → « Passer » / `chain:pass_priority` / titre `339` / bandeau dont la puce est la règle **servie** ; tout le reste éteint avec la ligne d'attente en `title` ; le bandeau **absent** pour l'adversaire de la fenêtre ; une fenêtre sans règle servie garde son bandeau sans puce ; et **les trois passes séparées** — un balayage des sept genres ne produit que `pass` et `chain:pass_priority`, jamais `showdown:pass_focus` |
| `session-chain.test.js` (repris, 13 → 16) | `cardItems()` : une carte est rendue dans les **deux** statuts, une capacité dans **aucun**, un statut inconnu dans aucun (la table est fermée comme `ChainItemKind`), l'ordre servi est gardé et le spectateur ne filtre rien ; `stateOf()` : le mot et la puce suivent le **statut** et jamais la sorte ; `withdrawable()` : **faux sur un Finalized même pour son contrôleur**, faux pour l'autre siège, faux pour un compte sans siège ; l'`Arming` de 5.3 est inchangée |
| `session-reaction.spec.js` (neuf, e2e, 3) | 1. la fenêtre s'ouvre → `awaiting.kind = reaction` sur le siège du spectateur, bandeau visible avec la puce servie, **un seul** bouton, actif, libellé « Passer », titre `339`, sans puce ; le sort dans l'hôte avec « FINALISÉ » / `359.3` ; **aucun** `data-unplay` dans l'hôte ; le voile masqué ; 2. on y glisse la Reaction que le serveur **offre** → `awaiting.kind = pay`, **deux** faces empilées, les mots `FINALISÉ` puis `EN ATTENTE`, les puces `359.3` puis `444`, la marque de reprise sur la **seule** Pending, le journal porte `play:{instance}` — puis deux clics droits la reprennent et la fenêtre **rouvre** ; 3. la passe part → journal `chain:pass_priority`, `decidedBy: null`, `outcome: accepted`, **aucune 305 de plus** (le compte d'avant est comparé au compte d'après), la Chain résout, l'hôte se masque, le bandeau tombe, aucun toast d'erreur |
| `git grep legalActions public/js tests/js` | **aucune lecture** — que des commentaires qui disent de ne pas le lire |

##### Le montage de l'e2e, et le balayage qui l'a choisi

**Le balayage a été fait en deux temps, et le premier a été écarté sur une mesure.** Stratégie 1 —
le siège humain se contente de finir ses tours et attend qu'une machine joue un sort : sur
4 decks × 6 graines contre `Lux Proving Grounds`, six montages ouvrent la fenêtre, tous au **tour 23
ou 46**, et toujours sur un `Final Spark` (8 Energy) que la machine ne peut pas payer plus tôt. Dix
autres passages meurent avant, sur un Showdown que ce balayage ne savait pas franchir. Deux cents
pas de moteur pour voir un bandeau : écarté.

Stratégie 2 — **c'est le joueur qui ouvre la fenêtre**. Il tape quatre runes, pose un
`Consult the Past` (4 Energy, `[Reaction]`, exécutable), qui **finalise** et lui rend Priority
(337.4) ; s'il lui reste une Reaction payable sur les runes encore prêtes, le Smart Pass ne
s'applique pas et la fenêtre s'ouvre sur lui. Mesuré sur `Orn Power Nexus 9 Seals` (le deck le plus
riche du corpus en Reactions exécutables : 3 `Consult the Past` + 2 `Premonition`) contre
`Zed Champion Deck` (qui ne joue aucune carte, donc des tours de moteur pur) :

| Graine | Tour d'ouverture | Ce que la fenêtre offre en main |
|---|---|---|
| 1 | 10 | `Premonition`, `Premonition` |
| **2** | **7** | `Premonition` |
| 3 | 12 | *(rien)* |
| 4 | 16 | `Premonition` |

**La graine 2 est retenue** : la plus courte, et sa fenêtre offre une réponse — ce dont le parcours 2
a besoin. Le parcours ne code pourtant **aucun** de ces chiffres : il cherche un `Consult the Past`
que la projection dit offert, compte les runes prêtes dans le DOM, et **constate** `awaiting.kind`
après la pose au lieu de le supposer. Une autre graine le rendrait plus lent, pas faux.

**Une observation non instruite, et elle n'est pas de cette sous-tranche** : la graine 3 ouvre une
fenêtre de Réactions sur le siège humain alors qu'**aucune** carte de sa main ne porte
`unplayable: null`. Les deux réponses viennent pourtant du même passage — `smartPasses()` lit
`plays`, et `handBlocks()` rend `null` pour un `play` dont `isReaction` est vrai. Ce n'est pas
touchable depuis le front (5.4 ne lit ni l'un ni l'autre) et le parcours retenu ne le traverse pas,
mais c'est le genre d'écart qu'un écran finira par montrer : la fenêtre s'ouvrirait sans qu'aucune
carte ne s'y offre.

##### Les mesures — parcours par parcours, jamais au seul total

| Cible | Avant (5.3) | Après |
|---|---|---|
| `make js-check` | vert | vert (1 fichier de plus) |
| `make js-test` | 137 tests, ~104 ms | **145 tests**, ~110 ms |
| `make js-e2e` | 29 tests, 12 min 53 | **32 tests**, 13 min 36 (passage complet, tout vert) |
| `make test` | 1 530 tests | **inchangé** — 1 530 tests, 34 072 assertions, aucun fichier PHP touché |

> `make test` mesure **34 072** assertions et non les 34 070 que la livraison de 5.3 a écrits.
> L'écart est **antérieur** à cette sous-tranche : le même compte sort du dépôt avec les
> modifications remisées (`git stash`, vérifié dans les deux sens le 2026-08-20). Deux assertions
> de plus quelque part, et pas ici — noté plutôt que corrigé en silence.

**Le coût du fichier neuf, parcours par parcours** (le total d'un passage n'est pas comparable d'une
fois à l'autre, `CLAUDE.md` le dit) :

| Parcours | Seul |
|---|---|
| 1 — la fenêtre s'annonce | 435 ms (409 ms dans le passage complet) |
| 2 — on y glisse une Reaction, puis on la reprend | 1,4 s (1,4 s) |
| 3 — la passe part et la Chain résout | 2,9 s (2,9 s) |
| **le fichier** | **~1 min 05**, `auth.setup` compris (« 4 passed (1.1m) ») |

Soit **~4,7 s de gestes** et ~60 s de montage : un Setup Process, un Mulligan, trois tours traversés,
quatre runes tapées et un sort payé à la main. C'est le montage le plus long de la task-19, et c'est
le prix d'une fenêtre que le moteur n'ouvre qu'à un joueur qui a de quoi y répondre.

**Le contrôle du passage complet est la partie CPU contre CPU**, et il tombe juste : **45 relances,
jusqu'à T46**, exactement comme avant cette sous-tranche — la même partie, ce qui est ce qu'on
attend d'un changement de rendu. Elle a mis **462,2 s** (contre 478,1 s au passage de 5.3, 421 s
mesurés seule) et pèse 8,5 min sur les 13,6 du fichier complet.

##### Le rouge vérifié sur le défaut construit

Le cadrage nommait un seul défaut : `turnAction()` rend `chain:pass_priority` sous `discretionary`
(les deux passes confondues). **Les deux étages annoncés rougissent, et un troisième test avec eux** :

| Étage | Ce qui rougit |
|---|---|
| `make js-test` | **2 tests** — « les trois identifiants de passe séparés » (le balayage des genres ne produit plus que `chain:pass_priority`) et « il est OFFERT quand la Main Phase attend ce siège-ci — « Fin de tour » » (l'identifiant n'est plus `pass`) |
| `make js-e2e ARGS=e2e/session-turn.spec.js` | **2 parcours sur 3** — celui de la tranche 3, comme le cadrage l'annonçait : le bouton envoie une passe de Priority en Main Phase, le moteur refuse, et le tour ne tourne pas. Le parcours au clavier tombe avec lui, sur le même refus |

Code remis juste, les deux étages revérifiés verts.

##### Écarts au cadrage — trois, tous les trois dits

1. **Une règle de CSS a été ajoutée, alors que le cadrage disait « le CSS existe déjà ».**
   `.rb-bd-turn { flex-wrap: wrap }`, dans `rb-bd-chain.css` et à côté de l'alerte qui l'exige.
   L'alerte de la task-12 déclare `flex: 1 0 100%` pour prendre « sa propre ligne » ; son conteneur
   n'a jamais eu `flex-wrap`, donc la règle n'était vraie contre aucun bandeau — elle avait été
   écrite contre un JS qui n'existe plus. La consommer telle quelle aurait poussé le bouton hors du
   cadre. Elle est posée dans le fichier de la Chain et non dans `rb-bd-turn.css` parce qu'elle n'a
   qu'une raison d'être ; sans alerte, rien ne se replie, aucun autre enfant n'ayant de base à 100 %.
2. **Deux fonctions pures de plus dans `chain.js` que le cadrage ne nommait pas** — `stateOf()` et
   `withdrawable()`. Le cadrage demande à `session-chain.test.js` de tenir « le mot et la puce
   suivent le statut » et « aucun `data-unplay` sur un Finalized », or les deux sont du **rendu**,
   et `make js-test` ne touche aucun DOM (`CLAUDE.md` : « pas de jsdom ici, et il ne doit pas y en
   avoir »). Les extraire est ce qui rend la propriété éprouvable sans en écrire une seconde
   définition : `entry()` et `mark()` les consomment, elles ne les recopient pas.
3. **Le crochet du bouton garde son nom, `data-end-turn`.** Il désigne désormais un contrôle à deux
   verbes, donc le nom est plus étroit que la chose — mais quatre parcours e2e et `_game.js` le
   nomment, et le renommer aurait touché cinq fichiers pour un nœud qui n'a changé ni de place ni de
   rôle. Le verbe se lit dans le libellé et dans le `title`, tous deux vérifiés par le parcours 1.
   À reprendre le jour où la tranche 6 lui donnera un troisième verbe, si elle le lui donne.

##### Ce que 5.4 laisse, nommé

La **surimpression complète** — tête, ordre affiché, capacités, voile et la transition `is-final` —
à la tranche 8, qui étend `chain.js` ; `showdown:pass_focus` et l'emphase Combat/Showdown à la
tranche 6 ; le mode MANUAL du §46 reste écarté avec le Smart Pass qui l'écarte. Les remontées au
design de 5.3 sont **reconduites et non aggravées** : l'hôte qui recouvre le coin haut-droit de la
moitié adverse (plus haut de deux cartes désormais), la zone d'action qui grandit sous la barre de
débogage en dev, et la marque positive `[data-playable]`. **Une remontée neuve** : `.rb-bd-turn__alert`
suppose un conteneur qui se replie, et la spécification devrait le dire là où elle décrit l'alerte.

### 5.4 — le cadrage (rappel) : la fenêtre de Réactions et la passe de Priority (359.3.c, 338.1.b, 339)

> Le cadrage complet est juste au-dessus (« 5.4 — cadrée (2026-08-20) »). Un point du rappel est
> AMENDÉ par un ⚖️ : le sort finalisé se rend dans l'hôte Chain dès 5.4 — un bandeau « vous pouvez
> réagir » sans montrer à quoi serait une question sans objet (UX §39).

- Un bouton « Passer » = `chain:pass_priority`. C'est la **troisième passe** du moteur, distincte de
  « Fin de tour » (305, tranche 3) et du futur `showdown:pass_focus` (347.2, tranche 6) — un test
  unitaire tient les trois identifiants séparés, comme la tranche 3 tenait déjà les deux premiers.
- Jouer une `[Reaction]` dans la fenêtre **est le glisser-déposer de 5.2** (338.1.a.4 : « *following
  the steps of playing a card* », même `play:`) — aucun geste de plus, et le paiement de 5.1 vaut tel
  quel (444 y pose la même attente).
- **Sous condition, et la condition est au moteur** : le Smart Pass (task-12) fait qu'un humain sans
  Reaction payable ne voit jamais la fenêtre — le front n'a rien à décider, elle ne lui est pas
  servie. Côté adverse, la ligne d'attente dit qui a Priority (309.1.a).

### 5.5 — cadrée (2026-08-20) : la projection cesse de servir `legalActions` — ⚖️ tranché (Raulnet) : retrait TOTAL, attente `target` comprise

> Le stub d'origine (rappel) : « *En dernier, quand un `git grep legalActions public/js tests/js`
> prouve zéro lecteur ; les tests de projection s'ajustent, `unplayable` par carte reste (il est
> l'autre moitié de la réponse), et le chemin CPU ne le lit pas non plus — une politique lit
> `RiftboundSeatOffer`, pas la projection.* »

**La condition d'entrée est remplie, et vérifiée à la lettre** : le grep ne remonte que des
docblocks qui *affirment* ne pas lire le champ — dix-neuf occurrences, toutes des commentaires,
aucune ligne exécutable. Les quatre tranches de front livrées composent leurs identifiants
(`declared:…`, `pass`, `add:exhaust:`/`add:recycle:` et leurs annulations, `play:{instance}` et
`play:{instance}:{location}`, `unplay:{instance}`, `chain:pass_priority`) et lisent leur refus en
toast. Le champ n'a plus un seul lecteur navigateur ; continuer à le servir est une offre que
personne ne consulte — et la tentation permanente d'y revenir, ce que cette task existe pour fermer.

#### Ce qui part

- **la clef `legalActions` de la réponse de `GET /state`** — retirée pour les deux sièges, pas mise
  à `null` ni vidée : l'absence est le contrat, et **un test l'affirme** (le patron de
  `app:deck:position`, qui asserte l'absence de `severity`). Le vocabulaire de l'écran devient ce
  qu'il était déjà en pratique : `awaiting` (quoi demander, avec `detail` pour ce qui reste dû),
  `unplayable` par carte (pourquoi le reste ne l'est pas), et la composition d'identifiants
  canoniques — le serveur ne pré-compose plus jamais un coup, ce que la 5.1.3 avait déjà décidé
  pour les rangs de paiement ;
- **la sérialisation seulement, pas l'énumération.** La méthode privée
  `RiftboundSessionProjection::legalActions()` et ses cinq branches (cibles 355.8, taps 444.2.c,
  Reactions 338.1, Showdown 347, Main Phase 410.1) restent : elles nourrissent `unplayable`
  (`handBlocks()` lit l'offre pour poser `null` sur ce qui est offert) — renommée pour ce qu'elle
  fait désormais si le nom ment une fois le champ parti ;
- **les docblocks qui décrivent le champ comme servi** : `GameSessionPlayInterface`,
  `GameSessionStateController`, `MainPhaseView`, l'en-tête de `RiftboundSessionProjection` — et la
  documentation vivante dans le même commit : `.agent/routing.md` (le couple `awaiting` /
  `legalActions` devient `awaiting` / `unplayable` + composition) et `.agent/moteur.md` (le contrat
  d'état pour le front, même correction).

#### Ce qui reste, et pourquoi

- **`unplayable` par carte** — l'autre moitié de la réponse, intouchée ;
- **`awaiting` et `awaiting.detail`** — désormais la seule voix de l'attente, ce qui est la forme
  que la 5.1.3 avait installée (« l'attente sert ce qui reste, jamais une façon ») ;
- **la validation de `POST /action`** — `RiftboundApplySessionAction` énumère de son côté
  (`#refus-inter-sieges`), donc un identifiant composé reste vérifié contre l'offre du moteur ;
  rien ne devient « accepté parce que bien formé » ;
- **les `alternatives` du journal** (`RiftboundAdvanceSession`) — une décision consignée continue
  de dire parmi quoi elle a été prise ;
- **le chemin CPU, intégralement** — une politique lit `RiftboundSeatOffer`, jamais la projection.

#### Les tests — deux natures de lecture, deux destins

~41 occurrences dans 12 fichiers de `tests/Api/` lisent `projection['legalActions']`, et elles ne
font pas toutes la même chose :

- **la commodité** — piocher un identifiant dans la liste pour le rejouer : elle se remplace par la
  **composition** de l'identifiant canonique, ce qui rend le test le même client que le front — la
  discipline que `tests/js/e2e/_game.js` suit déjà ;
- **l'assertion de contrat** — « Closed n'offre rien » (331.1.a), « la liste porte `move:…` » : elle
  se reformule sur ce que la réponse porte encore quand c'est la même vérité (`unplayable` posé sur
  toute la main en Closed, `awaiting`), ou **descend en test unitaire** de `RiftboundSeatOffer` et
  des vues quand l'objet de l'assertion est l'OFFRE elle-même — l'offre reste un objet de première
  classe du moteur, c'est sa sérialisation qui part. Aucune assertion ne se supprime : chacune
  change d'étage ou de champ, et le cadrage demande que le commit dise laquelle est devenue quoi.

#### Ce que ça engage pour les tranches 6 et 7 — écrit maintenant pour ne pas le redécouvrir

- **tranche 6 (Move)** : `move:{instance}:{location}` se compose, comme `play:` en 5.2, et le refus
  est un toast. Le Move **retenu** (`src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action`, cas 2) n'aura donc plus aucune
  trace à l'écran *avant* le geste — `listener_event_unemitted` en toast devient sa seule voix,
  jusqu'à un `unplayable` des unités du Board que la projection ne porte pas. **Nommé, pas écrit** ;
- **tranche 7 (Target)** : les `target:{rang}:{instance}` ne vivaient QUE dans `legalActions`, et le
  rang n'est pas composable sans connaître l'instruction pendante. La tranche 7 devra servir les
  candidates par **`awaiting.detail`** — pas un retour de la liste globale : le payload d'une
  question posée (l'instruction, son `stepIndex`, ses candidates), la forme exacte que le
  `{energy, power}` de la 5.1.3 a installée. Le front rendra la liste du moteur sans en dériver une
  légalité, comme partout.

**Le ⚖️, posé et tranché (Raulnet, 2026-08-20) : le retrait est TOTAL, attente `target` comprise
(option A).** Le coût est nommé et accepté : entre 5.5 et la tranche 7, un humain qui joue un sort
à cible (possible depuis 5.2) tombe dans une attente à laquelle **rien** ne sait plus répondre —
ni l'écran (qui ne l'a jamais su) ni un curl (qui perdait son énumération). Le rollback la défait,
les sièges CPU sont indemnes (`FirstLegalTargetPolicy` lit le moteur), et l'alternative B — garder
la clef sous la seule attente `target` jusqu'à la 7 — aurait payé un sérialiseur et des tests pour
un champ déclaré mort partout ailleurs. C'est la doctrine de la 5.1.3, appliquée jusqu'au bout.

#### Ce qui le prouve

- le test d'**absence** de la clef, sur les deux sièges d'une même réponse ;
- les tests d'API réécrits, `make test` complet vert — le seul commit de front de cette task dont la
  recette est PHP d'un bout à l'autre : `make js` et `make js-e2e` doivent passer **inchangés**,
  zéro lecteur signifiant zéro ligne JS à toucher ;
- `git grep -l legalActions public/js tests/js` rend la même liste avant et après (des docblocks,
  qui disent désormais un fait définitif et non plus « sera retiré à la tranche 5 » — les mettre à
  jour fait partie de la tranche) ;
- `riftbound:game:init` + 30 parties CPU vs CPU au chemin réel (`POST /advance`) : aucune colonne ne
  bouge — le retrait est une soustraction de sortie, pas un changement de décision.

#### 5.5 — livrée (2026-08-20)

**Ce qui a changé, en une phrase** : `GET /api/sessions/{id}/state` ne sert plus de clef
`legalActions` — **absente**, ni `null` ni `[]` —, et le vocabulaire de l'écran est désormais
`awaiting` (quoi demander, avec `detail` pour ce qui reste dû), `unplayable` par carte (pourquoi le
reste ne l'est pas), et la **composition** d'identifiants canoniques.

##### Ce qui est parti, et ce qui est resté au même endroit

| Site | Ce qui a disparu | Ce qui n'a pas bougé |
|---|---|---|
| `RiftboundSessionProjection::project()` | la clef `'legalActions' => …` du tableau rendu | tout le reste du payload |
| `RiftboundSessionProjection::legalActions()` | **son nom** — `offeredActions()` (`#offered`), parce qu'un nom qui désigne un champ de réponse inexistant est un nom faux | ses cinq branches, dans leur ordre de règle (355.8, 444, 338.1, 347, 410.1), et son unique lecteur restant ici : `handBlocks()`, qui a besoin de savoir ce qui EST offert pour poser `unplayable: null` dessus |
| `RiftboundApplySessionAction` | rien | l'appartenance à l'offre, seule garde de `POST /action` (`#refus-inter-sieges`) |
| `RiftboundAdvanceSession` | rien | les `alternatives` du journal — « parmi quoi ce siège a choisi » reste une question à laquelle une partie doit savoir répondre après coup |
| le chemin CPU | rien | **vérifié plutôt qu'affirmé** : `git grep -n legalActions src/Plugin/Riftbound/Game/Decision/` rend zéro ligne, les politiques lisant des vues (`MainPhaseView`, `TargetView`, `MulliganView`…) que `RiftboundSeatOffer` construit |

**Aucun `RefusalCode` n'a été créé** : rien de neuf n'est refusé, une soustraction de sortie ne
refuse rien.

##### Les tests d'API — la table assertion → destin, fichier par fichier

Deux natures de lecture, deux destins, et **aucune assertion supprimée** : la commodité devient une
composition d'identifiant (le test redevient le même client que le front), l'assertion de contrat
change de champ quand la réponse porte encore la même vérité, ou **descend d'étage** quand son objet
est l'offre elle-même.

| Fichier | Assertion d'avant | Ce qu'elle est devenue |
|---|---|---|
| `GameSessionActionControllerTest` | `assertCount(11, legalActions)` (117.1) | **descendue** → `RiftboundMulliganActionsTest` (neuf), sur quatre tailles de main au lieu d'une ; l'API garde `awaiting.min`/`max` et la taille de la main, ce dont la modale se sert |
| ” | `assertSame([], final['legalActions'])` après la 118 | **reformulée** → aucune carte de la main ne porte `unplayable: null` |
| ” | — | **neuf** : `test_the_projection_no_longer_serves_a_list_of_legal_actions`, l'absence de la clef sur les **deux** sièges d'une même réponse |
| `GameSessionChosenChampionTest` | `assertContains('play:…:base', legalActions)` (419.1.a) | **reformulée** → le `unplayable: null` de la ligne au-dessus est l'affirmation d'offre ; la FORME (`play:` + Location) **descend** dans `RiftboundSeatOfferTest`, et le test suivant poste l'identifiant |
| `GameSessionPaymentTapTest` | les deux `add:` par rune, l'absence de `play:` (331.1.a), l'absence de `pay:{n}`, le `type` et la `rule` d'un tap | **descendues** → `RiftboundSeatOfferTest`, sur la même carte et le même moment de règle. Le test garde l'attente et son `detail` |
| ” | `assertSame([], legalActions)` pour l'autre siège (312.1.b) | **reformulée** → `awaiting.seat` ne le nomme pas, plus l'absence de la clef |
| ” | `assertNoPaymentRankIn(legalActions)` dans la fenêtre | **reformulée** → absence de la clef ; le garde exhaustif garde son **seul appelant restant, le journal** (`alternatives`), ce qui est le renseignement |
| `GameSessionPlayCardTest` | « seule l'unité payable est offerte » (316.5.a, 358.2) | **reformulée** → `unplayable: null` sur l'une, couche `not_payable` sur l'autre — plus riche que l'absence |
| ” | « une unité est offerte une fois par Location valide », `destination` à côté de l'identifiant (355.2.a) | **descendue** → `RiftboundSeatOfferTest` ; l'API **poste** le `battlefield:1` que personne ne contrôle et lit son `422 action_not_offered` |
| ” | « un sort ne porte aucune Location » (355.2) | idem — descendue, et l'API poste `play:{sort}:base` pour lire le refus |
| ” | `add:exhaust:` présent + aucun `pay:` pendant un paiement | **reformulée** → absence de la clef ; les deux taps qui suivent PASSENT, ce qui est la preuve |
| ” | `assertSame([], legalActions)` pour l'adversaire (331.1.a) | **reformulée** → il poste `chain:pass_priority` et lit `not_your_seat` (312.1.b) |
| `GameSessionPlaySpellTest` | `[PASS_PRIORITY]` seul dans la fenêtre | **reformulée** → aucune carte de la main ne porte `unplayable: null` |
| ” | « un seul des deux sorts est offert » | **reformulée** → `null` / couche `not_executable`, par `verdictOn()` |
| ” | `[PASS, play:…:1]` quand une Reaction est payable | **reformulée** → `unplayable: null` sur cette Reaction |
| ” | offerte en Main Phase / plus offerte en Closed | **reformulée** → `null`, puis `not_a_reaction` + couche `not_now` — le refus de MOMENT est nommé là où une absence ne l'était pas |
| `GameSessionRecycleTest` | `add:takeback:` et `add:ready:` présents dans la liste | **reformulées** → les deux identifiants sont composés et **postés** (`act()` échoue sur tout ce qui n'est pas un succès), et l'état d'après les constate |
| `GameSessionShowdownTest` | `['showdown:pass_focus']` + sa règle (347.2) | **descendue** → `RiftboundSeatOfferTest`, où elle gagne son contraste (voir « ce qui a été trouvé ») |
| `GameSessionTargetTest` | les deux cibles du plateau et leur `stepIndex` (355.9) | **descendue** → `RiftboundPlayCardActionTest` `#cibles-descendues` ; l'API compose `target:0:{instance}` |
| ” | « le sort sans cible légale n'est pas offert » (355.8) | **reformulée** → couche `no_legal_choice`, qui dit en plus que ça se rouvrira par le plateau |
| ” | `legalActions[0]['id']` dans `playOutTheChain()` | **composée** → `chain:pass_priority` (338.1.b) |
| `GameSessionTriggerTest` | l'identifiant de `play:` cherché dans la liste (`drive()`) | **composée** → l'appelant dit la Location, comme `drag.js` connaît la case du drop |
| ” | `legalActions !== []` (garde de la boucle) ×2 | **reformulée** → `viewerSeat`, qui dit ce que la garde disait vraiment (voir « ce qui a été trouvé ») |
| ” | `legalActions[0]['id']` pour payer | **composée** → `add:exhaust:{première rune prête}` |
| ” | `[PASS_PRIORITY]` seul après une capacité finalisée | **reformulée** → aucune carte de la main n'est offerte |
| `GameSessionUnplayTest` | l'entrée `unplay:` et sa règle propre (444.2.a) | **descendue** (la forme) → `RiftboundSeatOfferTest`, où elle était déjà ; la **règle du geste** reste tenue par le test (c), qui la lit dans le journal. Le test poste la reprise et constate le retour en Main Phase |
| `GameSessionUnplayableHandTest` | `assertContains('play:…', legalActions)` sur le témoin | **reformulée** → le témoin est **joué** : un `unplayable: null` qui ne serait pas jouable serait un mensonge |
| ” | `assertSame([], legalActions)` hors du tour (316.5.b) | **reformulée** → absence de la clef ; les trois lignes suivantes nommaient déjà le moment |
| `GameSessionWithheldMoveTest` | `assertContains('play:…', legalActions)` | **reformulée** → `unplayable: null` sur la carte de la partie 95 |
| ” | « la retenue n'offre aucun `move:` » (`#grain-action` cas 2) | **descendue** → `RiftboundMoveViewTest` (neuf), et le fichier garde le refus `listener_event_unemitted` plus la contre-épreuve |

##### Quatre choses trouvées en l'écrivant

- **`RiftboundMoveViewTest` était CITÉ et n'existait pas.** `RiftboundPlayableCardsTest` renvoyait à
  « `RiftboundMoveViewTest`, qui tient l'autre bout : ces huit unités n'apparaissent dans aucune
  offre de Move » — une ancre pendante depuis le 2026-08-16. Le renvoi était juste sur le fond, et
  la descente de cette sous-tranche lui a donné sa cible : le fichier existe, et l'assertion qu'il
  était censé porter y est ;
- **`legalActions !== []` ne gardait pas ce qu'il semblait garder** (`GameSessionTriggerTest`
  `#viewer-et-pas-liste`). La boucle testait « la fenêtre est ouverte sur le siège 0 **et** la liste
  n'est pas vide », et la seconde moitié signifiait en réalité « celui qui regarde EST celui qu'on
  attend » — dans les montages sans siège humain, le compte connecté ne tient aucun siège, la liste
  sortait vide, et la boucle passait son tour. Retirée sans être remplacée, elle a fait tomber deux
  tests en `403 NOT_A_PLAYER`. `viewerSeat` lit désormais la question au lieu d'en déduire la
  réponse — plus juste qu'avant le retrait ;
- **« Passer et rien d'autre » n'était pas une propriété du Showdown.** L'assertion de
  `GameSessionShowdownTest` valait de la main que SON plateau tenait : la 813.1 fait d'une
  `[Reaction]` une Action, donc un Showdown offre bel et bien les deux `[Reaction]` du corpus. Le
  test descendu tient les deux moitiés (une main sans permission → la passe seule ; une main avec
  → la passe puis les deux Reactions, sous la **347.1**), ce que la formulation d'API cachait. Ce
  qui manque au corpus est une carte exécutable portant `[Action]` **seul** ;
- **PHPStan a attrapé deux `?array` déréférencés** dans les reformulations de
  `GameSessionPlaySpellTest` : `verdictOn()` rend `null` quand la carte est offerte, et lire
  `['layer']` dessus sans l'avoir écarté est exactement l'erreur que le champ existe pour éviter.
  Corrigé en assertant l'absence de `null` d'abord — ce qui rend le test plus lisible, « elle n'est
  pas offerte » et « voici pourquoi » étant deux constats.

**Une remontée au design, et elle n'est pas corrigée ici** : `docs/getdesign.md` décrit encore
`legalActions` comme le transport des actions (§12.12 et les deux tables de `kind`, « *ils
appartiennent à `legalActions`* »). C'est un **livrable de design**, produit hors du dépôt et
resynchronisé tel quel — le corriger dans le dépôt serait perdu à la resynchronisation suivante, ce
que `.agent/frontend.md` interdit pour le thème et qui vaut identiquement pour sa spécification. La
correction à faire à la source : le vocabulaire de l'écran est `awaiting` (+ `detail`), `unplayable`
par carte, et la composition d'identifiants ; ce que les tables rangent « dans `legalActions` » se
lit désormais « dans l'offre du moteur, que le client ne reçoit pas ».

##### Ce que les tests tiennent

| Test | Ce qu'il constate |
|---|---|
| `GameSessionActionControllerTest::…no_longer_serves_a_list_of_legal_actions` | l'**absence** de la clef sur les deux sièges d'une même réponse — ni `null` ni `[]`, patron de l'assertion d'absence de `severity` d'`app:deck:position` |
| `RiftboundMulliganActionsTest` (neuf, 2 cas) | 117.1 sur quatre tailles de main (0, 1, 4, 7 → 1, 2, 11, 29) et l'ordre canonique des identifiants que le front compose |
| `RiftboundMoveViewTest` (neuf) | 144 : une seule des deux unités du même plateau est offerte au Move, et c'est celle qui n'écoute pas son propre `move_completed` |
| `RiftboundSeatOfferTest` (2 cas neufs, 1 étendu) | la forme `play:{instance}[:{location}]` (355.2.a, 419.1.a), le Showdown et son contraste (347.1/347.2, 813.1), et les deux absences exhaustives sous un paiement (331.1.a, `pay:{n}`) |
| `RiftboundPlayCardActionTest` (1 cas neuf) | 355.9 : les deux unités du Board, ni les runes ni la carte en main (355.10.a), avec leur `stepIndex` |
| les 12 fichiers d'API | verts, chaque lecture remplacée par une composition ou par le champ qui porte la même vérité |

**Compteurs** : `make test` **1 530 → 1 536** tests (34 070 → **34 110** assertions), suite `engine`
750 → **756** ; `test-suites-check` : 1 536 = 756 + 195 + 497 + 88. `make stan` **muet**,
`phpstan-baseline.neon` inchangé, `make cs` sans diff.

**`make js-check` et `make js-test` sont INCHANGÉS** — 145 tests `node:test`, verts —, et c'est le
contrôle que la condition d'entrée était réelle : zéro lecteur signifiait zéro ligne JS à toucher.
`git grep -l legalActions public/js tests/js` rend **la même liste de 17 fichiers** avant et après,
et le diff JS est de **deux fichiers, cinq lignes, toutes en commentaire** (`board.js`, `main.js`) —
les deux qui disaient « le champ est encore servi par le back et sera retiré à la tranche 5 », et
qui disent désormais un fait définitif.

##### La remesure CPU vs CPU

Méthode de la 5.1.1, à une correction près qu'il a fallu voir : un script qui n'appellerait
qu'`advance()` **ne traverserait pas la ligne modifiée** et ne mesurerait rien. Chaque pas appelle
donc aussi `project()`, et compte les réponses qui porteraient encore la clef.

**30 graines, la paire `Lux Proving Grounds` / `Garen Proving Grounds`, base jetable, 390 s.**
Aucune colonne ne bouge — les six agrégats sont ceux publiés par la 5.1.1 puis reproduits par la
5.1.3, au chiffre près :

| | publié (5.1.1 / 5.1.3) | 5.5 |
|---|---|---|
| demi-tours (min / max / moy. / σ) | 19 / 78 / **62,4** / 17,3 | 19 / 78 / **62,4** / 17,3 |
| cartes jouées (pas `play:`) | 657 | **657** |
| choix de cible | 21 | **21** |
| résolutions à effet `kill` | 107 | **107** |
| snapshots | 24 463 | **24 463** |
| victoires | 29 / 1 | **29 / 1** |

**Et la colonne qui n'existait pas avant : `legalActions` servi 0 fois sur 24 433 projections.**
C'est ce que la mesure ajoute au test d'absence — celui-ci constate la clef manquante sur deux
réponses choisies, celle-là sur toutes les réponses de trente parties entières, à chaque état
qu'un écran aurait affiché. Le retrait est bien une soustraction de sortie : rien de ce que le
moteur décide n'a changé.

##### Ce que 5.5 laisse aux tranches 6 et 7

Inchangé par rapport au cadrage, et les deux coûts sont désormais **payés** plutôt qu'annoncés :

- **tranche 6 (Move)** : le Move retenu n'a plus aucune trace à l'écran *avant* le geste
  (`GameSessionWithheldMoveTest` `#compose`), et `listener_event_unemitted` en toast sera sa seule
  voix jusqu'à un `unplayable` des unités du Board que la projection ne porte pas ;
- **tranche 7 (Target)** : l'attente `target` est sans porte humaine (`GameSessionTargetTest`
  `#retrait-total`) — le rollback la défait, les sièges CPU sont indemnes, et la tranche 7 servira
  les candidates par `awaiting.detail`, la forme que le `{energy, power}` de la 5.1.3 a installée.

---

## Tranche 6 — livrée (2026-08-21)

**Ce qui a changé, en une phrase** : une unité que le plateau dessine du côté du spectateur se
**glisse** vers une Location et s'y déplace (144), le même geste existe **sans souris**, et le
bouton unique du bandeau porte son **troisième** verbe — « Passer le Focus » (347.2). Aucune ligne
de `src/`, aucune ligne de CSS, aucun crochet `data-*` ajouté au gabarit.

### Le ⚖️ est tenu à la lettre : `git diff --stat -- src` est VIDE

Le moteur était complet des deux côtés et il l'a prouvé sans qu'on le touche : `move:{instance}:{location}`
était offert et validé depuis la task-06, `showdown:pass_focus` depuis sa tranche 2, et les deux ont
répondu du premier coup au scénario de la tranche. **Aucune lecture `state.*` nouvelle** n'a été
écrite non plus — le module lit `projection.viewerSeat` et le DOM que `board.js` vient de dessiner,
et rien d'autre.

### Le Move — la même table que le PLAY, à une ligne près

| Où l'unité tombe | Ce qui part | Règle |
|---|---|---|
| la **Base du spectateur** | `move:{instance}:base` | 144.4 |
| un **Battlefield**, quel qu'il soit | `move:{instance}:battlefield:{N}` | 144.4 |
| l'**aire** — hors de toute Location nommée | **rien** | `move:` n'a pas de forme sans destination |

**La troisième ligne est la seule différence de grammaire avec la 5.2, et c'est une différence de
RÈGLE.** `RiftboundTurnActions::MOVE` écrit que l'identifiant porte une destination « pour la même
raison que `play:` en porte une » : la 355.2 dit « *For Units* » et laisse un sort sans Location,
la 144.4 fait choisir une Location à une unité qui bouge. Il n'y a donc **rien à composer** pour un
lâcher dans l'aire — et ce n'est pas un filtre : l'aire ne s'allume même pas pendant un Move, parce
que promettre une case où rien ne peut aller serait pire que de ne rien promettre. Les **trois**
Locations dessinées s'allument toutes, y compris un Battlefield que personne ne contrôle et la Base
d'où l'unité part.

Le reste est la 5.2 mot pour mot : « ses unités » est une **identité de rendu** (ce que le plateau
dessine du côté du spectateur, `[data-base]` et `[data-strip]`), jamais un verdict — le front ne
sait pas ce qu'est une unité (140 est une lecture de corpus), donc un Gear posé à la Base est
saisissable lui aussi et se fait refuser.

**Et c'est ici que le Move RETENU se dit enfin.** `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action` cas 2 : huit
capacités du corpus rendent leur carte jouable **en lui retirant son Move**, et le refus
`listener_event_unemitted` n'avait plus aucune voix depuis que `legalActions` n'est plus servi
(5.5, coût nommé et accepté). Le toast est cette voix — code fermé, règle, et la carte nommée.

### Le chemin sans souris — un point du cadrage qui ne s'appliquait pas tel quel

Le cadrage demandait « le panneau de sélection rend **un bouton par destination** », en citant le
précédent de 5.2. **Ce panneau n'existe pas dans le front V2** : c'est un composant de l'écran
supprimé le 2026-08-16, et la sous-tranche 5.2 a explicitement laissé le clavier du glissé à une
5.2.x jamais écrite (« un glissé n'est pas atteignable au clavier, et ce module n'écrit aucun
`keydown` »). Le cadrage décrivait donc un précédent qui n'avait pas été payé.

Ce qui est livré est ce qu'il **demandait** — une commande par destination, aucune pré-choisie,
« sinon une unité à deux destinations en jouerait une en silence » — sans inventer de composant :
**les Locations du plateau deviennent ces commandes**, le temps d'un armement.

| Geste | Ce qui se passe | Marque |
|---|---|---|
| Entrée / Espace sur une unité | elle s'arme, les trois Locations deviennent des commandes, le focus va à la première | `.fx-source` sur l'unité, `.fx-drop` sur les Locations |
| Entrée / Espace / clic sur une Location | `move:{instance}:{cette destination}` part | — |
| Échap | on renonce, le focus revient sur l'unité | tout retombe |

**Les trois marques sont du THÈME et aucune ligne de CSS n'a été écrite.** C'est la découverte de
la tranche : UX §94 demande déjà trois affordances (« la source qui demande, les candidats
éligibles, celui qui est retenu ») et la section 30.4 en portait **deux** sans producteur —
`.fx-source` (« elle n'est pas cliquable, elle explique ») et `.fx-drop` (« emplacement valide »,
RFT-UX-004). Le troisième glissé du dossier est le premier à ne rien coûter en CSS.

### La passe de Focus — le troisième verbe, et le « si elle le lui donne » est tranché

`turnAction()` gagne une entrée dans sa table fermée : sous une attente `showdown` du siège
spectateur, le bouton dit **« Passer le Focus »** et envoie `showdown:pass_focus`, avec la 347.2 au
survol. C'est la doctrine de 5.4 poussée d'un cran — un seul contrôle, dont le **verbe** suit
`awaiting` (UX §41) — et le test unitaire est passé de deux cas à **trois**, par une table lue genre
par genre plutôt que par un troisième test recopié.

**Aucun bandeau**, à la différence de la fenêtre de Réactions : `.rb-bd-turn__alert` annonce « tu as
une réponse » (309.1.a), et le Showdown a déjà ses deux repères **servis** — `data-state="showdown …"`
sur le plateau et la bande du bandeau. En poser un second dirait deux fois la même chose.

### L'emphase — ce qui est servi, et le défaut que ça a mis au jour

Rendu : la ligne d'attente qui nomme le Showdown (`awaitingLine()`, vocabulaire du moteur imprimé et
jamais traduit), le verbe du bouton, et `data-state` sur le plateau — tout cela existait déjà et n'a
demandé aucune ligne.

**Ce que le cadrage attendait de la main n'a pas de producteur, et c'est un constat à remonter.**
Il disait « la main filtrée par `unplayable` — aucune ligne à écrire, vérifie que le surlignage
existant suit ». Vérifié : **il n'existe aucun surlignage**. `[data-playable]` n'est posé nulle part
dans `public/js/` (les quatre occurrences sont des docblocks qui disent de ne pas le poser) — la
marque est partie avec le JS du plateau le 2026-08-16, et 5.5 a retiré le champ dont elle se
nourrissait. Conséquence **visible** dès qu'un Showdown s'ouvre, et elle est à l'envers de ce que le
thème voulait :

```css
.rb-bd[data-state^="showdown"] .rb-bd__face:not([data-playable]) { opacity: .42; }
```

- **tout le plateau s'atténue**, puisque aucune carte ne porte la marque ;
- **la main ne s'atténue pas du tout**, parce qu'elle est un overlay **hors** de `.rb-bd` — le
  défaut que la task-11 avait déjà nommé pour le Closed State, et qui se rejoue ici.

Rien n'a été contourné : poser `[data-playable]` demanderait de décider *ce qui est jouable*, donc
soit une liste servie (retirée par ⚖️), soit une légalité calculée à l'écran (interdit). La donnée
qui la fonderait existe pour la **main** seule (`unplayable === null` par carte) et pas pour le
plateau (les unités du Board n'ont pas d'`unplayable`, nommé par 5.5). C'est donc une **remontée**,
pas une ligne à écrire.

**L'emphase du battlefield PRÉCIS est écartée comme le cadrage le prévoyait** : dire *où* se joue le
Showdown demanderait `state.battlefields[i].contestedBy`, la lecture `state.*` nouvelle que le ⚖️
interdit. Elle attend `projection.battlefields`, avec la dette qu'elle rejoint.

### Les scénarios task-22 — un seul déroulé, deux checkpoints

C'est la première tranche à consommer le mécanisme, et le ⚖️ n°3 de la task-22 (« une partie
pré-jouée porte PLUSIEURS checkpoints ») était le bon arbitrage : les deux états sont **le même
déroulé à deux pas d'intervalle**, et le second est ce que le premier produit.

`tests/js/e2e/scenarios/move-et-showdown.json` — graine 26001, `Lux Proving Grounds` (siège humain
`player`) contre `Garen Proving Grounds`, **100 pas** :

1. le Mulligan gardé, puis **trois tours passés** — le temps que la pioche donne une unité payable ;
2. **sept runes tapées** puis `play:p0:ogn-088-298:0:base` — `Mega-Mech`, 7 Energy, la seule carte
   que la projection OFFRE à ce moment-là (les quatre autres portent `unsupported_node`,
   `unsupported_trigger`, `unsupported_keyword` et `no_legal_target`) ;
3. le tour rendu, un Showdown que le siège d'en face ouvre, un `showdown:pass_focus` pour le
   traverser ;
4. **checkpoint `move-offert`** — Main Phase du siège tenu, `Mega-Mech` **prêt** à la Base ;
5. `move:p0:ogn-088-298:0:battlefield:0` ;
6. **checkpoint `showdown-focus`** — le Move a staged le Battlefield, le Showdown s'ouvre et le
   **Focus est au siège humain** (`grantFocus($contester)`, 345 / 464.2.d).

Les `act` composent les identifiants canoniques exactement comme le front les compose, et les taps
viennent **avant** la pose (la séquence du ⚖️ de 5.1 : sans elle l'attente `pay` s'ouvrirait). Les
identifiants d'instance sont écrits en dur parce qu'ils sont déterministes à graine fixée, et c'est
le **checkpoint** qui garde la dérive : `seats.0.permanents.0.instanceId` est affirmé à la
production, donc un moteur qui déplacerait la partie ferait rougir `make db-e2e` et pas un parcours
une semaine plus tard.

**La paire de decks a été choisie sur la contrainte du cadrage** — que l'unité jouée ne soit pas un
Move retenu (`#grain-action` cas 2) : `Mega-Mech` bouge, ce que la tranche a vérifié en le faisant
bouger vers les **deux** Battlefields (`battlefield:0` et `battlefield:1` acceptés).

### Ce qui a été constaté

- **LE FOCUS ARRIVE AU SIÈGE HUMAIN SANS QU'IL AIT RIEN FAIT, ET C'EST EXACT.** Le premier Showdown
  du déroulé n'est pas celui que le joueur ouvre : le siège CPU a contesté, a passé son Focus, et la
  347.2.b l'a fait tourner. Il a fallu le traverser (`showdown:pass_focus`) pour atteindre la Main
  Phase du checkpoint. C'est la meilleure preuve que le troisième verbe n'est pas un cas de bord —
  **un joueur le rencontre avant de jouer sa première unité**, et jusqu'à cette tranche son bouton
  était éteint devant lui.
- **UN MOVE COUPE LE TOUR, ET C'EST OBSERVABLE.** Après `move:…:battlefield:0`, le moteur ne rend
  pas la Main Phase : il ouvre le Showdown (450 → 323.9 → 335 gèle le tour, 144.1.c interdit la
  suite). Les deux checkpoints sont donc à **deux pas** l'un de l'autre, ce qui rend le second
  gratuit — c'est exactement ce que « plusieurs checkpoints par partie » achète.
- **DEUX GLISSÉS SUR UN MÊME PLATEAU NE SE MARCHENT PAS DESSUS, ET C'EST STRUCTUREL.** Chacun ne
  s'arme que sur sa propre marque (`[data-play-gesture]` / `[data-move-gesture]`), donc un
  `dragstart` n'appartient qu'à l'un des deux et l'autre rend la main immédiatement. Ce qu'ils
  **partagent** est la cible, et elle n'a qu'une définition : `destinationOf()` est devenue
  exportée plutôt que recopiée — la même discipline que `RiftboundTurnActions` applique côté
  serveur (« deux orthographes pour un concept sont deux occasions de traduire de travers »).
- **`board.js` A GAGNÉ UN CROCHET, ET UN SEUL.** `data-strip="{côté}"` sur la garnison d'un
  Battlefield : un module de geste n'a pas à connaître `.rb-bd__strip--p1`, qui est une classe du
  thème. C'est la troisième fois que « tout est atteint par `data-*` » évite une dépendance au
  design.
- **`.fx-source` ET `.fx-drop` ÉTAIENT LÀ, SANS PRODUCTEUR.** Voir plus haut : la tranche n'a écrit
  aucune ligne de CSS, ce qu'aucune des cinq précédentes n'avait réussi.
- **LE SCÉNARIO A COÛTÉ NEUF SONDAGES**, et chacun a répondu par un message d'assertion : le
  mécanisme de la task-22 se prête à la **lecture** aussi bien qu'à l'affirmation — un `expect` dont
  la valeur est impossible imprime ce que la projection porte vraiment. C'est ce qui a permis de
  trouver la seule carte offerte de la main, l'ordre des runes de la Base, et les deux attentes
  successives, sans écrire une ligne de PHP.

### Les tests, et les mesures

Tous mesurés dans cette session, dans les conteneurs, **depuis le worktree**.

| Cible | Avant (5.5 + task-22) | Après |
|---|---|---|
| `make js-check` | vert | vert (1 fichier de plus) |
| `make js-test` | 145 tests, ~98 ms | **154 tests**, ~104 ms |
| `make js-e2e` | 34 tests / 12 fichiers | **37 tests** / 13 fichiers (non joués, voir plus bas) |
| `make test` | 1 540 / 34 134 | **inchangé** — aucun fichier PHP touché |
| `git diff --stat -- src` | — | **vide**, c'est le ⚖️ |

**La production des deux états, sur une base JETABLE** (`black_wall_tcg_stage_t6`, les sept étapes
de `db-e2e` puis `app:e2e:stage`) :

| Mesure | Valeur |
|---|---|
| base reconstruite (7 étapes) | **7,1 s** |
| `move-et-showdown` seul, 100 pas, 2 états affirmés | **0,965 s** |
| les deux scénarios ensemble (120 pas) | **1,22 s** |
| second passage — idempotence | `sauté` / `sauté`, **0,55 s** |

À comparer à ce que les parcours paieraient sinon : 28 à 36 s pour une simple Main Phase avec des
runes (mesuré à la 5.2), et le déroulé de cette tranche en demande **quatre tours de plus, sept taps
et une passe de Focus**.

**Le rouge n'a pas été vérifié sur un défaut construit** pour la partie navigateur, faute de
pouvoir jouer Playwright depuis un worktree (voir ci-dessous) ; il l'est pour la partie pure —
retirer le `null` de l'aire dans `moveAction()` fait rougir deux tests de `session-move.test.js`, et
brancher `showdown` sur `PASS_PRIORITY` en fait rougir deux de `session-turn.test.js`.

### Ce que la tranche n'a pas eu à écrire

- **aucune ligne de `src/`** — le moteur offrait et validait déjà les deux gestes ;
- **aucune ligne de CSS** — les trois marques employées sont du thème (`#le-clavier`) ;
- **aucun `RefusalCode` neuf**, aucun crochet `data-*` de gabarit, aucune route ;
- **aucun second bouton** : le troisième verbe tient dans la table fermée de `turnAction()` ;
- **aucun helper de `_game.js` neuf** : `resumeStaged()`, `projectionOf()` et `journalOf()`
  suffisaient, ce qui est la meilleure nouvelle du dispositif de la task-22 — sa deuxième tranche
  cliente n'a rien eu à y ajouter.

### Ce qui reste à vérifier au merge

- **les trois parcours Playwright** (`tests/js/e2e/session-move.spec.js`) : ils sont écrits, leur
  syntaxe est vérifiée et `npx playwright test --list` les charge (37 tests / 13 fichiers), mais ils
  **ne sont pas jouables depuis un worktree** — le serveur de l'e2e sert `/app`, donc l'arbre
  principal, et le `public/js/` modifié n'y est pas ;
- **un `make db-e2e` réel** avec le scénario neuf : il a été produit à l'identique sur une base
  jetable, deux fois, avec l'idempotence vérifiée ;
- **le parcours long inchangé** : aucune ligne du chemin qu'il emprunte n'a bougé.

### Remontées au design

1. **`[data-playable]` n'a plus aucun producteur**, et le thème l'attend : en Showdown comme en
   Closed State, **tout le plateau s'atténue** et la main — qui est hors du cadre — ne s'atténue
   pas. C'est l'inverse de ce que UX §15 et §17 demandent. Ce qui le débloquerait n'est pas une
   ligne de JS mais une **donnée** : les unités du Board n'ont pas d'`unplayable` (nommé par 5.5),
   et la main en a un que rien ne dessine (nommé par la task-11).
2. **Un armement de destination n'a pas de libellé à l'écran.** Le clavier annonce « Déplacer *X*
   vers Battlefield 2 (144.4) » par `aria-label`, et c'est tout : le thème n'a aucun composant pour
   dire *où* une case enverra la carte, ce que la 5.2 avait déjà noté pour le survol du glissé. Un
   lecteur d'écran l'entend, un œil ne le lit pas.
3. **Le nom d'un Battlefield manque au libellé**, et c'est la dette `projection.battlefields` vue
   depuis un troisième endroit : l'écran n'a que le rang que `PlayLocation` écrit, donc il dit
   « Battlefield 2 » là où le joueur voit une carte de lieu qui porte un nom.

---

## Tranche 6 — le cadrage : Move, Focus, et l'emphase que les données servies permettent (144, 347.2)

Cadrée le 2026-08-20. **⚖️ tranché (Raulnet, même jour) : ZÉRO `src/`.** La tranche est purement
front — le moteur est complet des deux côtés (le Standard Move et son offre depuis la task-06,
l'attente `showdown` et `showdownActions` depuis sa tranche 2) — et les deux dettes qu'elle frôle
restent **nommées, pas payées** : `projection.battlefields` n'existe pas (le front lit
`state.battlefields`, lecture assumée du 2026-08-16, à reprendre « en premier » le jour du
correctif), et les unités du Board n'ont pas d'`unplayable` (le Move retenu n'a que le toast pour
voix, coût accepté par la 5.5). **Si l'écriture bute sur une lecture `state.*` NOUVELLE, elle
s'arrête et remonte** — en ajouter une en passant est exactement ce que la doctrine de
`.agent/moteur.md` interdit.

### Le Move (144) — le geste de 5.2, sur une unité au lieu d'une carte

- **le drag de la 5.2, tel quel** : on prend une de ses unités dessinées (Base ou bande de
  Battlefield), on la pose sur un emplacement dessiné, et le front **compose**
  `move:{instance}:{location}` — le même vocabulaire de Location que `play:` (5.2), le préfixe en
  moins. Aucune légalité calculée : « ses unités » est une identité de rendu (le plateau sait déjà
  quel siège il dessine), jamais un verdict ;
- **l'équivalent clavier suit le précédent de 5.2** : le panneau de sélection rend **un bouton par
  destination**, sinon une unité à deux destinations en jouerait une en silence — c'est le défaut
  que `.agent/plateau.md` avait prévu pour `move:` et que 5.2 a payé pour `play:` ;
- **le refus est un toast**, avec son code fermé et sa règle — y compris `listener_event_unemitted`
  pour le Move retenu (`#grain-action` cas 2), dont c'est la seule voix : payé en 5.5, constaté
  ici ;
- **un drop invalide n'émet aucune requête** quand l'invalidité est *géométrique* (pas une cible de
  drop) — critère hérité de la task-13. Une cible de drop qui existe reçoit toujours le geste : ce
  que le serveur en pense est sa réponse, pas la nôtre.

### La passe de Focus (347.2) — le troisième verbe du bouton, et c'est une décision

Le contrôle unique de la tranche 3, amendé par 5.4, gagne son troisième verbe : sous une attente
`showdown` du siège spectateur, il dit **« Passer le Focus »** et envoie `showdown:pass_focus`,
puce `347.2`. C'est la doctrine de 5.4 poussée d'un cran — UX §41 veut l'action qui permet de
continuer toujours au même endroit, donc c'est le **verbe** qui suit `awaiting`, jamais le nombre
de contrôles — et le « si elle le lui donne » de la tranche 3 est tranché par là : elle le lui
donne. Les **trois passes restent trois identifiants** (`pass` 305, `chain:pass_priority` 339,
`showdown:pass_focus` 347.2) et le test unitaire des verbes s'étend de deux cas à trois au lieu
d'être recopié — les confondre serait une faute de règle, une passe de Priority pendant un
Showdown ne le ferme pas.

**La main pendant un Showdown ne demande AUCUNE ligne** : l'offre filtre par permission côté
serveur (`showdownActions`), `unplayable` porte les verdicts carte par carte, et le surlignage ne
compare que des identifiants — c'est le couple `data-state`/`[data-playable]` que la task-13
annonçait, servi par ce qui existe.

### L'emphase — celle que les données servies permettent, et pas une de plus

`data-state="showdown …"` est déjà porté par le plateau et la bande du bandeau (`translate.js`,
`chrome.js`) : l'état **global** du Showdown est rendu. Ce que la tranche peut y ajouter se borne
à ce que la projection sert — la ligne d'attente qui nomme le Showdown, le verbe du bouton, la
main filtrée. **L'emphase du battlefield PRÉCIS est nommée et non rendue** : dire *où* se joue le
Showdown demanderait `state.battlefields[i].contestedBy`, une lecture `state.*` nouvelle que le ⚖️
interdit — elle attend `projection.battlefields`, avec la dette qu'elle rejoint. Si le thème n'a
pas de composant pour ce que la tranche rend, l'arbitrage par composant des tasks 11-12 s'applique
(CSS custom `rb-bd-*.css` + remontée au design), jamais une retouche du thème.

### Les scénarios task-22 de la tranche — ses états, AVEC elle

C'est la première tranche à consommer le mécanisme, et c'est pour elle qu'il a été écrit. Elle
ajoute ses checkpoints — un scénario peut en porter plusieurs (⚖️ n°3 de la task-22) :

- **`move-offert`** — Main Phase du siège humain avec une de ses unités sur le Board : l'état
  d'où un Move se joue ;
- **`showdown-focus`** — un Showdown ouvert, le Focus au siège humain : l'état d'où la passe se
  joue et où la main se filtre.

Chaque `expect` est affirmé à la production (`awaiting.kind`, le siège, `state.showdown`), et les
parcours e2e neufs **reprennent** ces états (`resumeStaged()`) au lieu de jouer leur mise en
place — c'est le raccourci que la task-22 achète, mesuré à ~1 s la reprise contre des minutes de
déroulé.

### La recette

1. `make js` vert ; les tests unitaires neufs tiennent la composition `move:` et les trois verbes ;
2. `make test` **inchangé** (1 540 / 34 134) et `git diff --stat` **vide sous `src/`** — c'est le ⚖️ ;
3. `make db-e2e` produit les nouveaux checkpoints, affirmés, en secondes ;
4. les parcours neufs (un Move au drag ET au clavier, une passe de Focus qui referme un Showdown)
   verts **deux passages sans reconstruction** ;
5. le parcours long inchangé ; `make js-e2e` complet vert au merge.

### Écarté nommément

- **l'emphase du battlefield précis** et **`projection.battlefields`** — la dette est écrite dans
  `.agent/moteur.md`, cette tranche ne la paie ni ne l'aggrave ;
- **un `unplayable` des unités du Board** — même statut, nommé par 5.5 ;
- **le Move multiple** (144.3) — écarté par le moteur lui-même ;
- **le Smart Pass du Showdown** — attend la première `[Action]` pure exécutable
  (`.agent/moteur.md`), pas un choix de cette tranche ;
- **la surimpression complète de la Chain** — tranche 8, comme 5.4 l'a laissée.

---

## 7a — livrée (2026-08-22)

**Ce qui a changé, en une phrase** : l'attente `target` sert enfin sa **question** — quelle carte
demande, à quelle instruction, et parmi quels objets on choisit — et un clic sur une candidate
compose `target:{stepIndex}:{instance}` et l'envoie. La porte humaine que la sous-tranche 5.5 avait
fermée en la nommant est rouverte, par la forme que la 5.5 avait elle-même prescrite.

### Le ⚖️ n°1 est tenu à la lettre, et c'est la forme PLEINE

`awaiting.detail` porte trois clefs sous `kind: target`, et un test les verrouille **dans les deux
sens** (`GameSessionTargetTest` `#detail-verrouille`) :

```json
"detail": {
    "stepIndex": 0,
    "source": {"instanceId": "p0:ogn-085-298:2", "cardId": "ogn-085-298", "name": "Falling Comet"},
    "candidates": [
        {"instanceId": "p1:ogn-219-298:2", "cardId": "ogn-219-298", "name": "Vanguard Sergeant", "location": "battlefield:0"},
        {"instanceId": "p0:ogn-088-298:0", "cardId": "ogn-088-298", "name": "Mega-Mech", "location": "battlefield:0"}
    ]
}
```

**Aucune clef `id` dans une candidate**, et c'est la moitié qui compte : le front **compose**, ici
comme pour `play:`, `move:` et `add:`. `type` et `rule` tombent avec elle (l'attente les porte
déjà), et `stepIndex` remonte d'un cran — il est le même pour toutes, une vue valant un **pas
d'instruction** (`TargetView` `#un-pas`), donc le porter par ligne aurait été une seconde vérité à
tenir d'accord.

**La donnée sort de la MÊME énumération que l'offre**, et c'est la seule chose à ne pas défaire :
`RiftboundPlayCardAction::pendingTargetDetail()` appelle le `RiftboundTargetChoice::outstanding()`
qui construit déjà l'offre, et `RiftboundTargetActions::candidatesOf()` n'en est qu'une
**projection** — les candidates servies sont exactement celles contre lesquelles `POST /action`
vérifiera l'identifiant composé. Une seconde énumération aurait fini par offrir à l'écran des
cibles que le serveur refuse, et le refus se serait lu comme une règle du jeu.

**La tension avec la doctrine du `detail` est résolue par la règle, pas par la forme.** 5.1.3 écrit
« le `detail` porte ce que l'attente doit dire, et jamais une façon d'y répondre » ; l'argument qui
tranche vivait déjà en docblock — une cible **est** un objet que le joueur désigne (355.8), donc
l'énumérer ne décide rien à sa place, là où un rang de paiement était une combinaison de runes que
le serveur composait POUR lui. C'est écrit à l'endroit où quelqu'un le rouvrira
(`RiftboundSessionProjection` `#detail-de-cible`).

### Le geste — un clic, et il n'a pas d'armement

| Geste | Ce qui part | Règle |
|---|---|---|
| clic sur une candidate | `target:{stepIndex}:{instanceId}` | 355.5 |
| Entrée / Espace sur une candidate | le même | 355.5 |

Pas d'armement, à la différence du Move : une cible est un objet **unique**, donc il n'y a pas de
seconde question à poser une fois la carte désignée. Le Move en avait une parce que la 144.4 fait
choisir une *destination* après avoir choisi l'unité.

`target.js` ne filtre rien : une unité **amie** est marquée comme une ennemie, parce que le moteur
les a énumérées toutes les deux (355.9) et que `first_legal_target` vise volontiers une amie. Et il
ne vérifie pas l'appartenance en composant — c'est `POST /action` qui confronte, et le refaire ici
aurait été une seconde implémentation de la 355.9.

### Deux modules promettaient une activation sur le MÊME nœud — la découverte de la tranche

Une unité que le spectateur contrôle est saisissable par `move.js` (144) **et** peut être une
candidate. Les deux écoutent `keydown` sur `#board` : `Entrée` serait parti deux fois, le Move
s'armant pendant que la cible s'envoie. Ce n'est pas théorique — l'état pré-monté de la tranche
offre exactement ça (`Mega-Mech`, à la fois déplaçable et visable).

La règle appliquée est **la question ouverte gagne le nœud** : en marquant une candidate,
`target.js` retire `data-move-gesture`, la porte que `move.js` se donne, et `move.js` la repose à
l'état suivant puisqu'il rend avant (l'ordre de `main.js` est porteur, comme il l'était déjà pour
`data-drop`). Rien n'est décidé pour autant — ce n'est pas une légalité calculée, c'est `awaiting`
rendu sous forme d'affordance, ce que `turn.js` `#eteindre-nest-pas-decider` fait depuis la tranche 3.

**Le glissé, lui, n'est pas retiré** : une candidate qu'on tire vers une Location envoie un `move:`
que le serveur refuse (l'état est Closed, 354.1), et c'est le bon endroit pour le refuser — la même
stance que « toutes les cartes du côté du spectateur sont saisissables et se font refuser ».

Un piège symétrique est écrit là où il se relira (`target.js`, `release()`) : les deux modules
posent `role`, `tabindex`, `title` et `aria-label` sur les mêmes nœuds, donc celui qui **relâche**
ne doit pas effacer la promesse de l'autre. Le défaut ne se serait vu qu'au clavier.

### L'affordance était DANS LE THÈME, et le cadrage se trompait

Le cadrage annonçait « le thème n'a rien pour elle : CSS custom + remontée ». Il avait tort, et
c'est la seconde fois d'affilée (la tranche 6 avait trouvé `.fx-source` et `.fx-drop` de la même
façon) : **`.fx-target` existe en section 30.4**, avec son contour, son curseur, son clignotement et
son repli `prefers-reduced-motion`. UX §94 en demande trois — « la source qui demande, les candidats
éligibles, celui qui est retenu » — et c'est exactement la deuxième.

**Il a fallu UNE propriété quand même**, et elle vient d'un défaut connu. La section 29 atténue
`.rb-bd__face:not([data-playable])` en Closed State ; une attente `target` **est** un Closed State
(354.1) et `[data-playable]` n'a plus aucun producteur depuis le 2026-08-16 (constat de la tranche 6,
remontée n°1). Toutes les cartes sont donc à `opacity: .42` au moment précis où le moteur demande
d'en désigner une — le contour reste visible, la carte non. `public/css/rb-bd-target.css` rend son
opacité à la seule candidate, et rien d'autre :

```css
.rb-bd[data-state] .rb-bd__face.fx-target { opacity: 1; }
```

Spécificité égale à celle du thème, fichier chargé après, donc aucun `!important`. `[data-emphasis]`
n'a **pas** été réemployé bien qu'il neutralise déjà cette atténuation : il annonce un Combat ou un
Showdown (UX §52-54), et le poser ici dirait quelque chose de faux.

### La ligne d'attente dit QUI demande

`« Falling Comet » vise — instruction 1, 2 cibles`, composée par `targetLine()` (`translate.js`,
pure et éprouvée sans navigateur) et rendue par `chrome.js` à côté du reste-à-payer, dont c'est le
pendant exact. Trois choses y sont voulues :

- **le rang est écrit +1 parce qu'il se LIT**, là où l'identifiant composé porte le rang brut du
  moteur — le même choix que `destinationLabel()` fait pour un Battlefield ;
- **le rang n'est pas décoratif** : `Icathian Rain` pose six choix d'affilée sous le même libellé,
  et un écran qui le tairait poserait six fois la même question ;
- **rien de ce que la cible va SUBIR** — l'action ne le porte pas, délibérément
  (`RiftboundTargetActions` `#pas-la-carte`), et c'est la surimpression de la Chain qui le dira
  (tranche 8). Un test unitaire l'affirme par une absence.

### Le scénario task-22, et ce qu'il a fallu pour l'atteindre

`tests/js/e2e/scenarios/cible-attendue.json` — graine 26001, `Lux Proving Grounds` (siège humain
`player`) contre `Garen Proving Grounds`, **160 pas**, un checkpoint : `cible-attendue`.

**Il a fallu DEUX unités à un Battlefield, et le corpus ne les donne pas tout seul.** La sonde l'a
montré en trois passages : le siège CPU en tient **une** et n'en amène jamais une seconde, donc
jouer le sort ne posait aucune question — la 355.10.d.2 tranchait sans insérer de pas et l'attente
tombait directement sur `pay`. Le déroulé fait donc jouer la seconde au siège humain :

1. le Mulligan gardé, puis **six tours passés**, dont un `showdown:pass_focus` — le siège CPU
   conteste un Battlefield avant que le joueur n'ait rien fait, exactement ce que la tranche 6 avait
   constaté ;
2. sept runes tapées puis `play:p0:ogn-088-298:0:base` — `Mega-Mech`, 7 Energy ;
3. le tour rendu, puis **cinq runes tapées AVANT le Move** et `move:…:battlefield:0` — le
   Battlefield que l'adversaire occupe déjà ;
4. le Move ouvre un Showdown dont le Focus revient au joueur, et c'est **là** que le sort se joue :
   `Falling Comet` porte `[Action]`, donc la 347.1 l'autorise (308.1.a).

**L'ordre des taps est ce qui a coûté une sonde**, et il est instructif : les runes ne peuvent pas
être tapées **pendant** un Showdown (l'offre y est filtrée aux `[Action]`/`[Reaction]` et au
`pass_focus`), donc le pool doit être rempli dans la Main Phase qui précède le Move. La 316.3 ne le
vide qu'à l'**entrée** en Main Phase, donc il traverse le Showdown du même tour.

Le checkpoint affirme **seize** chemins, dont les quatre clefs de la source et les quatre de chaque
candidate. Il est donc le second garde du contrat servi, après le test PHP — et le seul qui le tienne
sur une partie que le moteur a réellement jouée.

**Les deux candidates sont un ennemi et un ami**, ce qui n'était pas cherché et fait la valeur de
l'état : le parcours peut viser l'unité adverse (le geste qu'un joueur ferait) tout en constatant que
l'écran offre aussi l'amie (le front ne filtre pas ce que le moteur énumère).

### Ce qui a été constaté

- **LE PIÈGE DU WORKTREE A UNE TROISIÈME FORME, ET ELLE REND VERT LE MAUVAIS CODE.** La recette
  connue dit de **copier** `vendor/composer`, `bin`, `phpstan` et `friendsofphp` et de symlinker le
  reste. `vendor/autoload.php` n'est pas un paquet : c'est un **fichier**, donc il tombait dans « le
  reste » et devenait un lien vers `/app/vendor/autoload.php` — dont le `__DIR__` résout vers l'arbre
  PRINCIPAL. Résultat : `Kernel::getProjectDir()` rendait `/app`, `App\` chargeait `/app/src`, et la
  suite entière tournait contre le code que je n'avais pas modifié, **en vert**. Trouvé parce qu'un
  test neuf lisait `null` là où le champ venait d'être écrit ; sans lui, la tranche aurait été
  livrée sans qu'une ligne de `src/` ait jamais été exécutée. `vendor/autoload.php` et
  `vendor/autoload_runtime.php` sont à COPIER, comme les quatre dossiers ;
- **`Final Spark` ne restreint pas la zone, `Falling Comet` si**, et c'est ce qui décide du montage :
  « Deal 8 to **a unit** » vise tout le Board (355.9.a.1, Bases comprises), « Deal 6 to a unit **at a
  battlefield** » ne vise que les Locations de la 355.10.b. Le second est à 3 exemplaires et 5
  Energy, le premier à 2 et 8 — la sonde a montré le second en main et pas le premier, donc le
  déroulé paie deux unités à un Battlefield plutôt qu'une pioche ;
- **`awaiting.detail` est servi À TOUT LE MONDE, et rien ne fuit** : les cibles de la 355.9 sont des
  objets du Board (107.1.d, zone publique) et l'item qui les demande attend sur la Chain, où la 328
  pose le carton **face visible** précisément pour qu'on puisse y répondre. Aucune garde par
  spectateur n'a été écrite, et il n'y en avait pas à écrire ;
- **`source` est décrite par la projection et pas par le moteur**, et la frontière tient : `pendingTargetDetail()`
  rend un `sourceInstanceId`, la projection le traduit avec `RiftboundHandView` — la même répartition
  que le Chosen Champion de la 5.1.4. Elle désigne **toujours** une carte de la zone de la Chain, et
  ce n'est pas une chance : `requirementsOf()` rend `[]` quand l'item n'y a pas de carton, donc une
  capacité déclenchée n'atteint jamais cette méthode (le compilateur lui refuse d'ailleurs de cibler) ;
- **trois clefs et pas la carte entière** : `projection.chain` sert déjà l'item décrit avec son coût
  et son illustration, donc redécrire le carton ici aurait fait deux vérités pour un même objet.
  L'écran **nomme** la source, il ne la redessine pas.

### Les tests, et les mesures

Tous mesurés dans cette session, dans les conteneurs, **depuis le worktree** — et **après** le
correctif d'autoload ci-dessus, sans quoi aucun n'aurait porté sur ce code.

| Cible | Avant (tranche 6) | Après |
|---|---|---|
| `make js-check` | vert | vert (1 fichier de plus) |
| `make js-test` | 154 tests, ~104 ms | **164 tests**, ~104 ms |
| `make js-e2e` | 37 tests / 13 fichiers | **40 tests** / 13 fichiers (non joués, voir plus bas) |
| `make test` | 1 540 / 34 134 | **1 541 / 34 152** |
| `make test-suites-check` | 1 540 = 760+195+497+88 | **1 541 = 761+195+497+88** |
| `make stan` | muet | **muet**, baseline inchangée |
| `make cs-check` | 0/599 | **0/599** |

**La production de l'état, sur une base JETABLE** (`black_wall_tcg_stage_7a`, les sept étapes de
`db-e2e` puis `app:e2e:stage`) :

| Mesure | Valeur |
|---|---|
| `cible-attendue` seul, 160 pas, 1 état affirmé | **1,29 s** |
| les trois scénarios ensemble (280 pas) | **2,14 s** |
| second passage — idempotence | `sauté` ×3, **0,39 s** |

La reconstruction de la base a mis **3 min** ici et n'est **pas comparable** aux 7,1 s publiées :
elle a tourné dans un worktree à cache froide, sur des `migrate`/`import` qui n'avaient jamais été
joués depuis cet arbre. Le chiffre à comparer est celui du scénario, qui ne dépend d'aucun cache.

À comparer à ce que le parcours paierait sinon : le déroulé demande six tours, douze runes tapées,
une unité jouée puis déplacée, et un sort — là où une simple Main Phase avec des runes coûtait déjà
28 à 36 s à la sous-tranche 5.2.

**Le rouge a été vérifié sur la partie pure** — retirer la garde `Number.isInteger(step)` de
`targetAction()` fait rougir deux tests de `session-target.test.js`, et servir `id` dans une
candidate fait rougir `GameSessionTargetTest` `#detail-verrouille`. La partie navigateur ne l'est
pas, faute de pouvoir jouer Playwright depuis un worktree (voir ci-dessous).

### Ce que la tranche n'a pas eu à écrire

- **aucun `RefusalCode` neuf** : `action_not_offered` couvre déjà une cible hors de l'offre, et sa
  phrase française existe dans `api.js` depuis la tranche 1 ;
- **aucun crochet `data-*` de gabarit** : `board.js` n'a pas bougé d'une ligne — les candidates sont
  des `.rb-bd__face[data-instance-id]`, ce que le plateau dessine déjà des deux côtés ;
- **aucune route, aucun champ de plus** : `awaiting` existait, son `detail` aussi ;
- **aucun helper de `_game.js` neuf** — `resumeStaged()`, `projectionOf()` et `journalOf()`
  suffisaient. Troisième tranche cliente du dispositif de la task-22, troisième fois qu'il n'a rien
  fallu y ajouter ;
- **aucun changement au chemin CPU** : `FirstLegalTargetPolicy` lit `TargetView`, que la tranche n'a
  pas touchée.

### Ce qui reste à vérifier au merge

- **les trois parcours Playwright** (`tests/js/e2e/session-target.spec.js`) : écrits, syntaxe
  vérifiée, et `npx playwright test --list` les charge (40 tests / 13 fichiers) — mais ils **ne sont
  pas jouables depuis un worktree**, le serveur de l'e2e servant `/app`, donc l'arbre principal ;
- **un `make db-e2e` réel** avec le scénario neuf : il a été produit à l'identique sur une base
  jetable, deux fois, avec l'idempotence vérifiée ;
- **`make js-e2e-full`**, le signal depuis l'amendement du 2026-08-21.

### Remontées au design

1. **`.fx-target` avait un producteur qui manquait, et elle en a un** — rien à corriger, mais à
   relever : c'est la deuxième des trois affordances de UX §94, et la troisième
   (`.fx-target.is-chosen`, « celui qui est retenu ») reste **sans producteur**. Elle en aura un le
   jour où une désignation ne refermera pas la question dans le même pas — aujourd'hui le choix est
   envoyé, l'état change, et il n'y a plus rien à marquer.
2. **L'atténuation de Closed State frappe la carte qu'on demande de désigner** (section 29). La
   surcharge d'une propriété est un pansement local ; le correctif de fond est un producteur pour
   `[data-playable]`, qui n'est pas une ligne de JS mais une **donnée** — les unités du Board n'ont
   pas d'`unplayable` (nommé par la 5.5), et la main en a un que rien ne dessine (nommé par la
   task-11). C'est la remontée n°1 de la tranche 6, vue depuis un troisième endroit.
3. **Rien ne dit ce que la cible va subir.** L'écran nomme la carte qui vise et le rang de son
   instruction ; « Deal 6 » n'est écrit nulle part, parce que ce serait lire le texte de la carte.
   C'est la surimpression de §12.13 qu'il faut relier au surlignage (tranche 8), et le thème n'a
   aucun lien entre les deux composants aujourd'hui.

---

## Tranche 7 — le cadrage : cibler et choisir (355.8, 355.3), et la porte humaine que la 5.5 a fermée

Cadrée le 2026-08-21. **Les deux ⚖️ sont TRANCHÉS le même jour (Raulnet)** — la forme **pleine**
du `detail` (⚖️ n°1) et le **découpage 7a / 7b, 7a livrée d'abord** (⚖️ n°2) ; le raisonnement de
chaque décision reste écrit dans sa section, parce qu'un arbitrage sans ses motifs ne se relit
pas. Cette tranche est la première depuis la 5.1 à toucher `src/` : le contraire exact du ⚖️ de la
tranche 6, et c'est nommé d'entrée pour qu'on ne l'aborde pas avec le même réflexe.

**D'où elle vient, en trois phrases.** L'attente `target` (355.8) a un producteur complet depuis la
task-16 — l'énumération (`TargetView`), la politique CPU (`first_legal_target`), la validation de
`POST /action` — mais ses identifiants `target:{rang}:{instance}` ne vivaient QUE dans
`legalActions`, et la 5.5 a retiré ce champ en **nommant ce coût** : depuis le 2026-08-20, un
humain qui joue un sort à cible tombe dans une attente à laquelle rien ne sait plus répondre (le
rollback la défait, les sièges CPU sont indemnes). La tranche 7 rouvre la porte par la forme que la
5.5 a elle-même prescrite : les candidates par **`awaiting.detail`** — « le payload d'une question
posée (l'instruction, son `stepIndex`, ses candidates) », jamais un retour de la liste globale.

### ⚖️ n°1 — la forme d'`awaiting.detail` pour `target`

La proposition, calquée sur le `{energy, power}` de 5.1.3 et sur ce que
`RiftboundTargetActions::forCandidates()` construit déjà :

```json
"detail": {
    "stepIndex": 0,
    "source": {"instanceId": "…", "cardId": "…", "name": "…"},
    "candidates": [
        {"instanceId": "…", "cardId": "…", "name": "…", "location": "battlefield:0"}
    ]
}
```

- **`source` est l'instruction pendante** — quelle carte demande. Sans elle, `Icathian Rain`
  (six choix d'affilée) poserait six fois la même question sans que l'écran puisse dire laquelle ;
  le `stepIndex` est le rang que l'identifiant composera, et `source` ce que l'écran affiche ;
- **les candidates sont des DESCRIPTIONS, pas des actions** : aucune clef `id`. Le front compose
  `target:{stepIndex}:{instanceId}` depuis le `stepIndex` du détail et l'instance qu'il dessine —
  la grammaire de `RiftboundTargetActions::actionId()`, mot pour mot, comme `move:` et `play:`
  avant elle. C'est ce qui distingue « servir la question » de « rendre la liste globale » ;
- **la tension avec la doctrine du `detail` est réelle et elle se résout par la règle.** 5.1.3
  écrit « le `detail` porte ce que l'attente doit dire, et jamais une façon d'y répondre » — or
  ici les candidates SONT des façons d'y répondre. L'argument qui tranche est celui que
  `RiftboundTargetActions` porte déjà en docblock : une cible **est** un objet que le joueur
  désigne (355.8), donc l'énumérer ne décide rien à sa place — là où un rang de paiement était une
  combinaison de runes que le serveur composait POUR lui. Énumérer des objets n'est pas pré-choisir ;
- **rien ne fuit** : les cibles de la 355.9 sont des objets du Board, zone publique (107.1.d), et
  la Chain qui porte l'instruction est publique aussi (328). Le détail se sert avec l'attente,
  comme celui de la 444 — pas de garde par spectateur à inventer ;
- **`location` reste dans la candidate** pour la raison du docblock existant : « à un
  battlefield » (355.10.b) se voit sur la carte visée, et l'écran n'a pas d'autre moyen de rendre
  la restriction lisible.

**Ce que le ⚖️ tranche** : cette forme exacte (les cinq clefs, `source` compris), ou une forme plus
maigre — `{stepIndex, candidates: [instanceId, …]}` — au motif que l'écran dessine déjà les unités
et la Chain. La maigre économise des octets et perd `source` (l'écran devrait relier le
`stepIndex` à `projection.chain` lui-même) ; la pleine suit le précédent de `seats[i].champion` —
décrire ce que l'action nommera. **Recommandation : la pleine. TRANCHÉ (Raulnet, 2026-08-21) : la
forme pleine** — les cinq clefs, `source` compris, et aucune clef `id` dans les candidates.

### ⚖️ n°2 — le périmètre : découper 7a / 7b, comme la 5 l'a été

La ligne du tableau porte deux chantiers qui n'ont ni la même taille ni la même couche, et le
précédent est celui de la tranche 5 (« elle fait trop de choses ») :

| | Moteur | Front | Taille |
|---|---|---|---|
| **7a — cibler** (355.8) | servir le `detail` ci-dessus — le producteur, l'énumération et la validation existent | le clic sur une candidate, l'affordance de cible, le `stepIndex` affiché | une sous-tranche |
| **7b — choisir** (355.3, `discard 1`) | le producteur `choice` ET le handler `discard` (422.2.a) — un chantier d'exécution entier | le glissé main → Trash, `choice:…` composé | une tranche pleine |

**7b est un chantier moteur avant d'être un geste**, et il a une conséquence mesurée d'avance : la
naissance du handler `discard` fait REVENIR au refus les cartes que la vacuité du cas 1 de
`#grain-action` avait rendues jouables — c'est le seul chiffre du dépôt dont une remontée est une
bonne nouvelle, et il faudra le re-mesurer dans le commit qui le fait bouger. `Chemtech Enforcer`
y ajoute sa FEPR de Play effect (383.4.a — l'adversaire a une fenêtre avant que le discard
résolve, que le Smart Pass lui épargne s'il n'a rien). Rien de tout ça n'est un prérequis du
ciblage, qui est complet côté moteur depuis la task-16.

**Ce que le ⚖️ tranche** : livrer 7a seule d'abord (recommandé — elle referme le seul coût encore
ouvert de la 5.5, et elle est petite), ou tenir les deux ensemble parce que « cibler et choisir »
partagent leur vocabulaire de geste. **TRANCHÉ (Raulnet, 2026-08-21) : découper, livrer 7a
d'abord** — 7b arrive ensuite avec son chantier moteur et sa re-mesure, jamais dans le même commit.

### Ce que 7a rend, et avec quoi

- **le clic sur une candidate compose et envoie** `target:{stepIndex}:{instance}` — le canal
  d'`api.js`, le `422` en toast, `resume()` sur accepté : le squelette de tout geste de ce dossier ;
- **l'affordance de cible est DISTINCTE de `[data-playable]`** (`.agent/plateau.md`
  `#cibler-au-clic` : « marquer "on peut jouer ceci" et "on peut viser ceci" du même trait ferait
  lire une désignation comme un coup »). Le thème n'a rien pour elle : l'arbitrage par composant
  des tasks 11-12 s'applique — CSS custom `rb-bd-*.css` + remontée au design, jamais une retouche
  du thème. Le surlignage ne compare que des `instanceId`, quatrième fois que la discipline sert ;
- **`source` et `stepIndex` se rendent en texte** (la ligne d'attente dit déjà qui attend quoi) —
  « `Icathian Rain` vise (3/6) » est une composition de ce que le détail sert, pas une traduction ;
- **une attente `target` a toujours AU MOINS deux candidates**, et l'écran peut compter dessus :
  la 355.10.d.2 fait poser une cible unique par le moteur sans insérer de pas, et une liste vide
  rend la carte injouable en amont (355.8). Une question à réponse unique n'atteint jamais l'écran ;
- **le scénario task-22 de la tranche, AVEC elle** : un checkpoint `cible-attendue` — le siège
  humain a posé un sort ciblé, l'attente est `target` avec deux candidates ou plus. `Lux Proving
  Grounds` porte les sorts (`Incinerate`, `Falling Comet`, `Final Spark`) et la 355.10.b demande
  des unités à un battlefield : le déroulé montera dessus, à la graine près.

### La recette (de 7a)

1. `make js` vert ; les tests unitaires neufs tiennent la composition `target:` et la lecture du
   détail ;
2. `make test` **monte** (le détail et ses tests — `GameSessionTargetTest` récupère la moitié API
   que la 5.5 lui a retirée, et un test verrouille les clefs du `detail` exactement, comme celui
   de la 444) ; stan muet, baseline inchangée ;
3. `make db-e2e` produit le checkpoint `cible-attendue`, affirmé ;
4. le parcours neuf (viser au clic, la ligne de journal le prouve) vert **deux passages sans
   reconstruction** ;
5. `make js-e2e-full` vert au merge — le signal, depuis l'amendement du 2026-08-21.

### Écarté nommément

- **les modes à puces de la 355.3** — aucune carte exécutable du corpus n'en porte, et une valeur
  sans producteur **lève** (`AwaitingKindProducerTest`). Le producteur `choice` de 7b ne s'écrira
  que pour le choix de carte ;
- **ce que la cible va subir** — c'est la surimpression de la Chain (§12.13), tranche 8, comme 5.4
  et 6 l'ont laissée ;
- **la reprise sous l'attente `target`** — la 444.2.a parle de payer, pas de viser (écarté par
  5.1.5, « rouvrable si le jeu réel montre que c'est un clic de trop ») : aucune mesure de jeu réel
  ne l'a montré, il reste écarté ;
- **une seconde politique de cible** — comparer `first_legal_target` à autre chose demande un
  `CardScorer`, pas cette tranche ;
- **les restrictions de ciblage du Hidden** (811.1.d.2) — le chantier de la 5.6, nommé dans
  `.agent/moteur.md`.

---

## Tranche 7b — le cadrage : choisir (355.3, 422.2.a), et la PREMIÈRE résolution qui s'arrête pour demander

Cadrée le 2026-08-22. **Les trois ⚖️ sont TRANCHÉS le même jour (Raulnet)** — le `detail` **absent
pour l'autre siège** (n°1), la suspension **minimale** (n°2), l'émetteur **avec** le handler et la
re-mesure dans le même commit (n°3) ; les motifs de chaque décision restent écrits dans leur
section. La 7b est le chantier moteur que le ⚖️ n°2 de la tranche 7 a détaché de la 7a, et le
cadrer a montré qu'il est plus profond que « un producteur et un handler » : le choix d'un discard
arrive **à la résolution** d'une capacité, et ce moteur n'a jamais suspendu une résolution.

**Le cas canonique, relu dans l'artefact.** `Chemtech Enforcer` (ogn-003-298) porte un Play effect
(383.4.a) : `card_played` / sujet `self` → `discard 1`, cible « exactly 1 », filtre vide —
n'importe quelle carte de sa main. L'artefact est **complet** ; ce qui manque est tout du moteur.
Aujourd'hui la carte est **jouable avec un effet inerte** — `discard` n'a aucun handler, cas 1
« vacuité » de `#grain-action`, l'aveu daté que cette tranche vient périmer. Le corpus compte
**14 cartes** à effet `discard` et **5 capacités** qui écoutent `card_discarded`
(`UnemittedEvent::CardDiscarded`).

### Ce que la 7b contient — trois chantiers, un ordre

1. **La résolution suspendable** (⚖️ n°2) — `EffectExecutor` exécute « *in their entirety* »
   (340.1) et ne rend jamais la main ; un discard au milieu d'une résolution est une Decision
   Request qui l'ARRÊTE. C'est le mécanisme que la note 419.3 de `.agent/moteur.md` demande de
   connaître **avant** d'étendre l'exécuteur (« une résolution devra pouvoir suspendre »), et la
   7b est son premier producteur réel. L'état de la suspension vit sur le plateau (l'item, son
   rang d'instruction, ce qui est déjà résolu) — donc une montée de `SCHEMA_VERSION`, avec la
   discipline de lecture des payloads anciens ;
2. **Le handler `discard` (422.2.a) ET son émetteur `card_discarded`** (⚖️ n°3) — la carte choisie
   va de la main au Trash, et le fait est crié. Les deux vont ensemble ou le moteur ment : un
   discard silencieux ferait du cas 1 un cas 3 sans que personne ne re-classe ;
3. **Le producteur `choice` et son geste** — l'attente `AwaitingKind::Choice` gagne son premier
   producteur (le choix d'une carte), le chemin humain est un **glisser-déposer de la main vers le
   Trash** (le cadrage de 5.1 l'a écrit : « le même vocabulaire de gestes, un identifiant composé,
   jamais une modale »), l'identifiant est `choice:{stepIndex}:{instanceId}` sur la grammaire de
   `target:`, et la politique CPU arrive dans le même commit (contrat des deux moitiés), nommée
   pour ce qu'elle fait — la première carte offerte, un aveu et pas une stratégie.

**Une règle à corriger en passant, prescrite et non arbitrée** : `AwaitingKind::Choice->rule()`
rend `355.3` — les modes à puces, qui n'ont aucun producteur. Un choix de discard est posé par la
**422.2.a** ; l'attente doit citer la règle de l'instruction qui pose la question, comme `play:`
cite 353 ou 338.1.a selon la fenêtre. La forme (un `rule()` contextuel, ou la règle servie par le
producteur) appartient à l'implémentation.

### ⚖️ n°1 — le `detail` sous `choice` est le PREMIER à devoir se taire devant un siège

La forme suit la 7a — `{stepIndex, source, candidates}`, candidates sans `id`, le front compose —
mais les candidates d'un discard sont la **main du choisissant** (108.7, 128), pas le Board. Servir
le détail à l'autre spectateur lui donnerait les noms d'une main masquée.

**Proposé, et TRANCHÉ (Raulnet, 2026-08-22)** : le détail est **posé pour le siège attendu et
ABSENT pour l'autre** — le précédent
exact de `seats[i].champion.unplayable` (trois formes, trois sens : absente = « pas ta question »).
Ce que l'adversaire garde est l'attente elle-même (`kind`, `seat`, `rule`) : « il doit défausser »
est public — la capacité résout sur la Chain (328) —, *ce qu'il tient* ne l'est pas. Un test
l'affirme sur les deux sièges d'une même réponse, comme celui du retrait de `legalActions`.

**L'alternative** — servir les candidates aux deux (l'écran d'en face ne dessine pas ces cartes de
toute façon) — est refusable d'avance : `state` brut fuit déjà, mais la **projection** ne fuit
jamais (le masque tient par la structure), et ce serait sa première exception.

### ⚖️ n°2 — la suspension : le mécanisme MINIMAL, ou la machinerie de la 419.3

- **Option A (recommandée, et TRANCHÉE — Raulnet, 2026-08-22) : le mécanisme minimal.** Une résolution qui rencontre une instruction
  à décision pose l'attente et s'arrête ; l'état suspendu porte l'item et le rang de l'instruction ;
  la réponse (`choice:…`) reprend l'exécution où elle s'était arrêtée. Rien de plus — pas de
  paiement en cours de résolution, pas de rejeu depuis une zone (les deux autres moitiés de la
  419.3, `Death from Below`), qui restent nommées et non payées. C'est la première brique de la
  419.3, pas sa machinerie ;
- **Option B : la machinerie générique** (résolution ré-entrante, pile de continuations). Elle
  couvrirait `Death from Below` d'avance — et fabriquerait de la généralité qu'aucune carte
  exécutable ne consomme encore, ce que ce dépôt refuse partout (« une valeur sans producteur
  lève »).

**Ce que l'option A doit quand même tenir** : la 340.1 reste vraie du point de vue des règles — la
suspension est un état interne du pas, jamais une fenêtre (personne ne reçoit Priority pendant
qu'une résolution attend son choix, 312.1.b par analogie avec la finalisation — à vérifier contre
le règlement pendant l'implémentation, et à documenter avec le numéro exact).

### ⚖️ n°3 — l'émetteur `card_discarded` dans la MÊME tranche, et la re-mesure avec

**Proposé : oui — et TRANCHÉ ainsi (Raulnet, 2026-08-22).** Un handler sans émetteur produirait le
fait de la 422.2.a sans le crier — les
5 capacités qui l'écoutent resteraient « inertes » alors que le fait se produit, c'est-à-dire le
mensonge exact que `#grain-action` classe au cas 3. Conséquence mesurée d'avance, et c'est la
seule ligne du dépôt dont une remontée est une bonne nouvelle : des cartes du cas 1 **reviennent
au refus** (leur déclencheur cesse d'être inerte, et rien ne sait encore exécuter ce qu'elles
feraient), la liste jouable **raccourcit**, et `riftbound:effects:coverage` se re-mesure dans le
commit qui fait bouger les chiffres — jamais après.

**L'alternative** — le handler seul, l'émetteur « plus tard » — laisserait le moteur produire un
fait inaudible, et il faudrait se souvenir de re-classer 5 cartes à la main. Refusable d'avance,
mais posée parce qu'elle réduirait la tranche.

### La recette (esquisse — à affiner au tranchage)

1. `make js` vert (la composition `choice:` et la lecture du détail masqué en unitaire) ;
2. `make test` monte, stan muet, baseline inchangée ; le schéma monte avec sa discipline de
   lecture ancienne documentée sur la constante ;
3. `riftbound:effects:coverage` re-mesuré dans le commit : le compte des déclencheurs neutralisés
   BOUGE et c'est le but — chaque mouvement nommé ;
4. le scénario task-22 `defausse-attendue` (le siège humain joue `Chemtech Enforcer`, la fenêtre
   de Reactions passe, la capacité résout, l'attente `choice` s'ouvre) et son parcours, deux
   passages sans reconstruction ;
5. `make js-e2e-full` vert au merge ;
6. la remesure CPU vs CPU (30 parties, mêmes graines) : la politique de choix fait bouger les
   parties où un deck porte les 14 cartes — l'écart est le résultat, publié tel quel.

### Écarté nommément

- **les modes à puces de la 355.3** — toujours aucune carte exécutable ; le producteur `choice`
  ne s'écrit que pour le choix de carte, la valeur lève sinon ;
- **le discard comme COÛT** (356.2, « *as an additional cost* ») — c'est `additional_cost`
  (50 cartes), un chantier de paiement (357.2) et pas de résolution ;
- **les deux autres moitiés de la 419.3** (paiement en résolution, rejeu depuis une zone) — si
  l'option A est retenue, elles restent nommées dans `.agent/moteur.md`, où elles sont déjà ;
- **`Traveling Merchant`** — son discard est un coût de Move, pas un Play effect : il attend le
  chantier des coûts non standard, et son Move reste retenu (cas 2) ;
- **une politique de choix qui juge** — choisir *quelle* carte défausser intelligemment demande
  `CardScorer` ; le nom de la politique avoue, comme les cinq autres.

---

## Tranche 7b — livrée (2026-08-24)

Les trois ⚖️ sont tenus à la lettre. **Et le cadrage avait FAUX sur son cas canonique**, ce que
l'implémentation a mesuré le premier jour : la section « Ce qui a été trouvé » ci-dessous est la
partie de cette tranche qu'il ne faut pas reperdre.

### Ce qui est livré, chantier par chantier

**1. La résolution suspendable (⚖️ n°2 — le mécanisme minimal, option A).**
`EffectExecutor::execute()` prend un `$fromStep` et rend **le rang de l'instruction qui a demandé**,
ou `null` quand tout a été exécuté (`#suspendre`). `PlayCard::resolveTopItem()` en fait un état du
plateau — `SuspendedResolution` : l'item, le siège, le rang, et combien de désignations restent dues
—, `discard()` répond une carte à la fois, `resumeResolution()` reprend au rang **suivant**. Schéma
**1.14 → 1.15**, avec sa discipline : un payload 1.14 se lit `null`, et c'est la lecture *exacte*
plutôt qu'un défaut — la seule instruction qui suspende est un Discard, et le handler n'existait pas.

**La 340.1 reste vraie, et le numéro qui le dit a été vérifié contre le règlement** : elle interdit
qu'*autre chose* se produise dans une résolution, pas qu'une résolution pose une question à celui
qui l'exécute — ce que la 422.1.a fait explicitement (« *The player who is performing the action
chooses which cards to send to their Trash* »). Personne ne reçoit Priority (**312.1.b**, la lecture
d'une finalisation, hypothèse du cadrage confirmée), aucun Cleanup ne court (**321** : « *A cleanup
cannot occur during a Resolution* »), la Chain garde son item et le tour reste gelé (336).

**2. Le handler `discard` (422) ET l'émetteur `card_discarded` (⚖️ n°3, même commit).**
`Game/Action/Discard::fromHand()` — la carte va de la main au Trash de son **propriétaire** (127.1),
et le fait est crié **APRÈS** le déplacement. Ce dernier point est l'inverse exact du Kill et c'est
le règlement qui le dit deux fois : la 422.1.b (« *executed **after** discarding has occurred* »)
contre la 808.1.d.2 (annoncer **avant**). `GameEvent::CardDiscarded` ne regarde donc pas en arrière —
la capacité d'une carte de main n'est active dans aucune zone qui écoute (383.2.c.1).

**La 422.4 est appliquée à un seul endroit** : au moment où la résolution se suspend, le nombre de
désignations dues est borné par la taille de la main, et une instruction que la main ne peut pas
honorer du tout **n'arrête rien** (`PlayCard` `#quatre-vingt-deux-quatre`). C'est ce qui rend vrai
l'invariant dont les deux couches au-dessus dépendent : une attente `choice` a **toujours** au moins
une candidate.

**3. Le producteur `choice`, sa politique et son geste.** `AwaitingKind::Choice` gagne son premier
producteur et cite désormais la **422.1.a** au lieu de la 355.3 (dont les modes n'ont toujours aucun
producteur). Le `detail` suit la forme de la 7a plus une clef que la 422.5 impose — `{stepIndex,
remaining, source, candidates}` —, aucune candidate ne porte d'`id`, et **la clef est absente pour
l'autre siège** (⚖️ n°1). La politique CPU est `first_card_in_hand`, dont le nom avoue. Le geste est
un glissé main → Trash (`public/js/session/discard.js`), avec le clic et le clavier, **zéro ligne de
CSS** : `.fx-target` et `.fx-drop` sont du thème.

### Ce qui a été trouvé, et qui périme le cadrage

<a id="7b-le-cas-canonique-etait-faux"></a>
**`Chemtech Enforcer` n'est PAS jouable aujourd'hui, et ne le devient pas.** Le cadrage écrivait « la
carte est aujourd'hui jouable avec un effet inerte, l'aveu daté que la tranche vient périmer » ; la
mesure dit `unsupported_keyword: assault`. Son `[Assault 2]` est un modificateur de Might (802), pas
un mot-clef purement permissif, donc le compilateur refuse la carte **avant** d'atteindre son
déclencheur. Le cadrage avait relu l'artefact de la capacité sans relire celui du mot-clef.

**Aucune des quatorze cartes à effet `discard` ne devient exécutable**, et chacune dit pourquoi :

| Carte(s) | Refus APRÈS la 7b |
|---|---|
| `Chemtech Enforcer`, `ogn-030`, `ogn-030a`, `ven-168` | `unsupported_keyword` (`assault`, `accelerate`) |
| `Get Excited!` (ogn-008-298) | `unsupported_node: stat_ref` — **son pas de défausse compile**, le second non |
| `ogn-201-298` | `unsupported_field: discard.target:none` (`source: each_player`) |
| `unl-121`, `unl-135` | `unsupported_node: choose` |
| `unl-199`, `unl-235`, `unl-235-star` | `unsupported_trigger: logic` |
| `sfd-123`, `ven-111` | `unemitted_event: move_completed` |
| `unl-080-219` | exécutable, mais par **inertie** de son `move_completed` — son texte n'est jamais lu |

Le producteur `choice` est donc **écrit et inatteignable depuis le corpus**, exactement comme
`deal_damage`, `exhaust`, `ready` et `heal` l'ont été entre la task-05 et la task-16. `Get Excited!`
en est la plus proche : une seule instruction l'en sépare, un `amount` dérivé (`stat_ref`).

**Conséquence sur la recette** : le scénario task-22 `defausse-attendue` et son parcours Playwright
**n'ont pas été écrits**. Aucune suite de gestes réels ne les produit, et un parcours qui mettrait en
scène une carte que le moteur refuse serait rouge pour toujours. Ce qui les remplace est nommé :
le cycle complet au niveau du moteur (`PlayCardTest`) et l'attente entière sur le chemin HTTP depuis
un plateau monté à la main (`GameSessionChoiceTest`, qui dit l'écart dans son propre docblock). **La
reprise (`advance()`) n'est donc éprouvée qu'au niveau du moteur** — sur HTTP, elle recompilerait un
effet que le corpus n'a pas.

> **✅ PAYÉ LE 2026-08-25 — task-23, tranche 1.** Le tableau ci-dessus se lisait déjà comme un
> pronostic : « un modificateur de Might (donc un `LayersResolver`) pour la première ligne ». Le
> résolveur applique `[Assault X]` (807) et `[Shield X]` (814) depuis ce jour-là, donc
> `Chemtech Enforcer` (ogn-003-298) est **jouable**, son Play Effect pose la question, et le
> producteur `choice` est atteint depuis le corpus pour la première fois.
>
> Les deux pièces écartées sont livrées telles qu'elles étaient décrites : le plateau pré-monté
> `tests/js/e2e/scenarios/defausse-attendue.json` (graine 2, `Jinx Champion Deck Origin`, **15 pas**
> — deux runes tapées et la carte posée au premier tour) et `tests/js/e2e/session-discard.spec.js`,
> quatre tests. Le scénario porte **deux** checkpoints, et le second vérifie le ⚖️ n°1 de cette
> tranche à la production : `awaiting.detail` est **absent** pour le siège 1 pendant que `kind`,
> `seat` et `rule` y sont servis.
>
> **Et la reprise sur HTTP a trouvé DEUX défauts que le plateau monté à la main ne pouvait pas
> voir** — ils se produisaient dès qu'un client bouclait sur `POST /advance` pendant qu'une question
> était ouverte : la Chain repartait résoudre l'item suspendu (`readyToResolve()` ne regardait pas la
> suspension) et le **Smart Pass** prenait la suspension pour une fenêtre de la 359.3.c. Les deux
> sont corrigés dans la tranche 1, avec la règle qui les fonde
> (`docs/tasks/task-23-layers-resolver-la-might-derivee.md#7b-atteint`).

### Mesuré

`riftbound:effects:coverage`, dans le commit qui déplace les chiffres :

| | avant | après |
|---|---|---|
| jouables avec effet | 12 | **12** |
| exécutables sans effet | 61 | **57** |
| refusées | 1 107 | **1 111** |
| déclencheurs neutralisés | 26 | **22** (`no_producer` 18 → **14**) |
| `unsupported_effect` | 77 | **75** (`discard` devient exécutable) |
| `unsupported_field` | 7 | **8** (`discard.target:none ×1`) |
| `unsupported_node` | 181 | **184** (`cost_gated` 20 → 22) |
| `targeting_effect` | 21 | **23** (`ready:determiner:self ×2`) |
| effets du dictionnaire sans handler | 34 | **33** |

Les quatre cartes qui retournent au refus sont `Flame Chompers` (ogn-006-298), `Mask Mother`
(ven-094-166) et les deux impressions de `Jinx, Rebel` (ogn-202-298, ogn-202a-298) : elles écoutaient
`card_discarded`, l'événement a un émetteur, leur déclencheur n'est plus inerte, et leur effet n'est
pas exécutable. **Les listes jouables passent de 24 / 27 à 22 / 25**, et le compte de Chosen
Champions exécutables de **8 cartes / 4 noms à 6 / 3**.

Suites : `make test` **1 541 → 1 565** (34 165 → **34 275** assertions), `js-test` **164 → 172**,
`make stan` muet et baseline inchangée, `make cs-check` 0/610.

**La remesure CPU vs CPU n'a PAS été faite, et c'est chiffré plutôt que sauté** : la paire de
référence (`Lux Proving Grounds` / `Garen Proving Grounds`) ne porte **aucune** des quatre cartes
reclassées ni **aucune** des quatorze cartes à effet `discard` — pas plus que `Zed Champion Deck`.
Sur les 36 listes du corpus, **3** portent une carte reclassée (`endless_jinx`,
`endless_riches_jinx`, `jinx_champion_deck_origin`) et **6** une carte à discard. Les deux paires
mesurées jouent donc exactement les mêmes parties, et les dérouler 30 fois ne mesurerait que
l'égalité. `riftbound:deck-analyse:remeasure` : 429 valeurs, **0 écart** ; `playbook:derive
--dry-run` : aucun fichier déplacé.

### Écarté nommément

- **les modes à puces de la 355.3** — toujours aucun producteur, et `choice` cite désormais la
  422.1.a. Le jour où une seconde instruction fera choisir, c'est le **producteur** qui devra servir
  la règle plutôt que l'enum, comme `play:` le fait déjà ;
- **les deux autres moitiés de la 419.3** — le paiement en résolution et le rejeu depuis une zone
  (`Death from Below`), qui restent nommés dans `.agent/moteur.md` ;
- **le discard comme COÛT** (356.2 / 357.2) et **`Traveling Merchant`**, dont le discard en est un ;
- **une politique de choix qui juge** — `first_card_in_hand` avoue, comme les six autres.

### À vérifier au merge

- `make db-e2e` réel et `make js-e2e-full` — injouables depuis un worktree (le serveur sert l'arbre
  principal). **Aucun parcours neuf n'a été écrit**, donc le signal attendu est « inchangé » ;
- les 15 échecs de `DeckChainsControllerTest` rencontrés au montage de ce worktree **n'étaient pas
  les nôtres** : `InteractionIndex.json` est généré et gitignoré, comme les artefacts, et
  `make db-test` ne le construit pas. Un `riftbound:index:build` les referme. À relire si la même
  chose se produit ailleurs.

---

## Tranche 8 — le cadrage : lire la partie, et y revenir (journal, Trash, surimpression de la Chain, retour arrière)

Cadrée le 2026-08-24. **Les trois ⚖️ sont TRANCHÉS le même jour (Raulnet)** — la projection sert
le plan du siège (n°1), la vue de Chain sert la suspension (n°2), le lecteur de `?sequence=`
reste dehors, nommé (n°3) ; les motifs restent écrits dans leur section. C'est la dernière tranche de la reprise du
plateau, et elle a une propriété qu'aucune autre n'a eue : **tout existe déjà côté serveur et côté
gabarit**. Les deux routes datent des tasks 08 et 09 (`GET /journal`, `GET`/`POST /rollback`),
`projection.seats[].trash` et `projection.chain` sont servis, et les quatre hôtes HTML sont
conservés depuis la suppression du 2026-08-16 — le tiroir de journal branché sur sa route, le
tiroir du Trash, la colonne d'outils avec ses deux URL de reprise, et la modale de confirmation.
Ce qui manque est **quatre lecteurs et un seul geste d'écriture**.

Elle touche `src/` par les ⚖️ n°1 et n°2 — deux champs de
projection, nommés d'entrée comme la 7a l'avait fait, et pour la même famille de raison : une
donnée que le front ne peut pas composer.

### Ce que la tranche contient — quatre morceaux

1. **Le tiroir de journal** — le lecteur de `GET /api/sessions/{id}/journal`. Chaque ligne rend ce
   que la route sert : `sequence`, `seat`, `controller`, `kind`, `rule`, `actionId`, `decidedBy`,
   `outcome`/`refusedCode`/`refusedReason`, `at`, et le `detail` — les cartes d'un mulligan, le
   `paysFor` d'un tap, l'`origin`/`returned`/`undone` d'une reprise, et le `plan {slug, version}`
   que la task-15 a écrit pour le temps 3 du cycle du plan, qui gagne ici son **premier lecteur**
   (⚖️ n°1). Une ligne refusée se distingue (`outcome`), parce que c'est exactement ce que le
   journal existe pour montrer — « un siège qui butte trois fois sur la même règle est un défaut
   d'interface ». Le tiroir se charge à l'**ouverture** (et à chaque réouverture), jamais dans la
   boucle d'état : un journal n'est pas un état, et §12.12 n'a pas à le rafraîchir.
2. **Le tiroir du Trash** — la 108.2.d le rend public, UX §67 en fait une exigence, et le contenu
   est **déjà servi** (`projection.seats[].trash`, cartes décrites). La case cliquée dit le siège ;
   un seul tiroir pour les deux. Zéro `src/` pour ce morceau.
3. **La surimpression de la Chain** — §12.13 et la section 30 du thème, enfin consommées.
   `chain.js` (5.3) rend aujourd'hui la seule carte **Pending** ; la tranche rend la **pile
   entière** depuis `projection.chain` : items du plus ancien au plus récent affichés à l'envers,
   « résout du haut » **en toutes lettres** (§12.13 refuse la flèche seule), statuts **servis**
   (354.2, jamais déduits — UX §38), le voile qui ne couvre que l'aire de jeu, et l'ancre de
   positionnement dans `app.css` (la section 30.1 ne déclare aucun bloc conteneur, et §12.13 dit
   que les positions sont légitimement du CSS de page). C'est ici que la remontée laissée ouverte
   par la 7a se referme : **« ce que la cible va subir »** se lit sur la carte résolvante, que la
   projection sert décrite. L'état « résolution suspendue » de la 7b est le ⚖️ n°2.
4. **Le retour arrière** — le seul geste d'écriture. `GET /rollback` rend les points de reprise
   (le premier état de chaque tour — des rangs et des numéros, jamais une carte) ; le bouton de la
   colonne d'outils s'active quand la liste est non vide ; la modale conservée confirme ; `POST
   {seq, target}` reprend. Les refus passent par le circuit d'erreur existant (`409
   ALREADY_AT_TARGET`, `404 NO_SNAPSHOT`, `409` de séquence → toast). Après la reprise, l'écran
   **recharge** `GET /state` : un retour n'a rien à animer, c'est un état de plus — la décision de
   la task-08 (« il n'efface rien, il ajoute ») rendue littéralement.

### ⚖️ n°1 — la dérive de version du plan : le tiroir la signale-t-il, et qui sert la version courante ?

`.agent/plan-de-deck.md` exige le lecteur du temps 3 mot pour mot : une ligne de mulligan doit
pouvoir lire « a écarté 2, sous le plan *X* version *V* » — **et signaler une version qui n'est
plus celle du fichier**. Or comparer exige la version **courante**, et le journal est Core : il ne
traverse aucun plugin et ne peut pas la servir.

- **Option A (recommandée, et TRANCHÉE — Raulnet, 2026-08-24)** : la **projection** la sert — `seats[i].plan = {slug, version}` pour
  un siège CPU dont le `behaviour` résout un plan (le plugin lit `DeckPlaybookLoader`, qu'il a
  déjà). Le tiroir compare l'**égalité de deux chaînes servies** — une composition, pas une
  dérivation, le précédent du surlignage (« ne comparer que des identifiants ») appliqué une fois
  de plus. Absente pour un siège humain ou sans plan — l'absence est l'information, comme partout ;
- **Option B** : imprimer sans comparer — le temps 3 attend son lecteur ailleurs (une requête, un
  écran d'analyse). Coût : la boucle du plan reste sans lecteur alors que la vue de partie est le
  seul écran qui montre déjà `detail`, et `plan-de-deck.md` nomme ce tiroir depuis la task-15.

### ⚖️ n°2 — l'état « résolution suspendue » dans la surimpression : servi, ou composé depuis `awaiting` ?

Depuis la 7b, un item **Finalized** peut être en résolution **arrêtée** (419.3, 422.1.a) — un état
que la surimpression doit dire, sans quoi elle affiche « finalisé » sur un item qui attend une
désignation. `projection.chain` ne le porte pas.

- **Option A (recommandée, et TRANCHÉE — Raulnet, 2026-08-24)** : la **vue de Chain le sert** — l'item dont l'`instanceId` est celui
  de `Boardgame::suspendedResolution()` porte sa marque (la forme appartient à l'implémentation —
  **attention** : pas un troisième `ChainItemStatus` moteur, la 329 n'en connaît que deux ; c'est
  un fait de la *vue*, dérivé côté serveur). « Il résout et attend une désignation » est public —
  la Chain (328), et le ⚖️ n°1 de la 7b l'a déjà tranché ainsi : « il doit défausser » est public,
  *ce qu'il tient* ne l'est pas. Le `remaining` est public au même titre (le « Discard X » est
  imprimé sur la carte, face visible) ;
- **Option B** : composer depuis `awaiting` (`kind: choice` + le `source.instanceId` du `detail`).
  **Refusable d'avance, et c'est le ⚖️ n°1 de la 7b qui la refuse** : le `detail` est ABSENT pour
  le siège qui n'est pas attendu, donc l'adversaire ne saurait pas *quel* item est suspendu — la
  surimpression mentirait par siège. Posée parce qu'elle éviterait de toucher `src/`.

### ⚖️ n°3 — « regarder plus tôt » (`?sequence=`) : dans la 8, ou nommé dehors ?

La task-22 a constaté que la vue n'a **aucun lecteur** de `?sequence=`, et `.agent/plateau.md`
demande de le relire avec cette tranche — « reprendre plus tôt commence par pouvoir *voir* plus
tôt ».

- **Option A (recommandée, et TRANCHÉE — Raulnet, 2026-08-24)** : **dehors, nommé**. Le retour arrière n'en a pas besoin — les cibles
  sont des tours, la modale confirme, et l'état repris s'affiche à la reprise. Un mode lecture
  seule est un chantier de rendu entier : tout l'écran doit accepter un état non courant, gestes
  éteints, attente d'époque — précisément ce que le précédent « elle fait trop de choses »
  découpe. Il reste nommé dans `.agent/plateau.md`, où il est déjà, et viendra seul ou avec le
  replay (phase 4) ;
- **Option B** : dedans — la modale gagne un « voir ce tour » avant de confirmer. Le coût réel est
  le mode lecture seule complet, pour un gain que la liste des tours donne déjà à moitié.

### Prescrit sans arbitrage

- **le journal IMPRIME les identifiants** (`kind`, `rule`, `decidedBy`, `refusedCode`) — la
  doctrine d'`unplayable` : le client ne traduit pas un vocabulaire fermé, et un outil de mise au
  point doit montrer le mot que `session_decisions` porte. `refusedReason` est déjà une phrase,
  servie telle quelle ;
- **deux gestes vivent sur la case Trash** — ouvrir le tiroir (clic) et recevoir un glissé de
  défausse (7b). La discipline de la 7a s'applique : **la question ouverte gagne le nœud** —
  pendant une attente `choice` du spectateur, la case est d'abord la destination du geste ;
- **la surimpression s'affiche dès qu'un item existe** et disparaît avec la Chain (330.1) — pas de
  seuil : une Chain d'un item est une Chain, et le C4 de `chain.js` (la carte Pending, la reprise
  au clic droit) garde sa place dans le même hôte ;
- **le piège des opacités de §12.13 est connu d'avance** : l'atténuation Closed (`.42`) et
  l'emphase (`.5`) se multiplient — l'épreuve `/design/board-kit.html` documente la neutralisation,
  et la confrontation de la structure dérivée à cette épreuve (la relecture nommée par
  `.agent/plateau.md`, jamais faite) se fait **dans cette tranche**, pour les composants qu'elle
  consomme ;
- **aucune lecture `state.*` nouvelle** — la dette `projection.battlefields` n'est pas cette
  tranche ;
- **le POST de reprise suit sa route** : compte + siège, avec l'exception de la partie sans siège
  humain, mot pour mot ce que `.agent/routing.md` écrit déjà ;
- **pas de nouveau scénario task-22** : les checkpoints existants suffisent — `cible-attendue`
  tient un item sur la Chain pour la surimpression, toute partie jouée a un journal, toute partie
  de deux tours a des points de reprise. Un checkpoint de plus ne s'écrirait qu'avec le parcours
  qui en manque.

### La recette (esquisse — à affiner au tranchage)

1. `make js` vert — les lignes du journal, la comparaison de version (deux chaînes servies),
   l'inversion d'affichage de la pile, en unitaire ;
2. `make test` monte si `src/` bouge (⚖️ n°1/n°2 en option A), stan muet, baseline inchangée, cs
   propre ; le test du masquage de la 7b ne bouge pas d'une assertion ;
3. les parcours Playwright : le tiroir de journal sur une partie jouée, le tiroir du Trash, la
   surimpression sur `cible-attendue`, et **un retour arrière suivi d'un re-déroulé** — les mêmes
   tirages reviennent (`randomizerFor()` le garantit, le parcours le constate) ;
4. deux passages sans reconstruction ; `make js-e2e-full` au merge ;
5. la confrontation à `/design/board-kit.html` pour les composants consommés ;
6. le grep des lectures `state.*` : aucun site nouveau.

### Écarté nommément

- **`.rb-order` et l'attente `order_triggers` (382)** — aucun producteur (`AwaitingKind::
  OrderTriggers`, aucune paire de déclenchements d'un même siège au corpus) : la valeur lève,
  le composant attend ;
- **le mode lecture seule de `?sequence=`** si le ⚖️ n°3 retient A — nommé dans
  `.agent/plateau.md`, il y reste ;
- **le what-if et le `ReplayEngine`** (phase 4) — un retour arrière n'est pas un replay ;
- **`projection.battlefields`** — la dette reste vue de ses trois endroits, aucun n'est ici ;
- **un flux `events[]`** — le `meta.events: null` du journal le dit déjà, et §12.12 l'interdit ;
- **toute traduction des identifiants du journal en phrases** — un outil de mise au point imprime
  le vocabulaire fermé, et c'est ce qui le garde d'accord avec `riftbound:effects:coverage`, la
  roadmap et l'écran.

---

## Tranche 8 — livrée (2026-08-24) : lire la partie, et y revenir

Dernière tranche de la reprise du plateau. Le cadrage annonçait « tout existe déjà côté serveur et
côté gabarit, ce qui manque est quatre lecteurs et un seul geste d'écriture » ; c'est ce qui a été
écrit, plus **deux champs de projection** (les ⚖️ n°1 et n°2, option A tous les deux) et **quatre
propriétés de CSS** dont aucune n'est un composant.

**Aucun hôte du gabarit n'est plus inerte.** Les quatre que la suppression du 2026-08-16 avait
gardés vides — le tiroir de journal, le tiroir du Trash, la colonne d'outils, la surimpression de la
Chain — ont tous leur producteur.

### Ce qui est livré

**1. `seats[i].plan` — le plan que ce siège suit AUJOURD'HUI** (⚖️ n°1).
`RiftboundSeatPlanView` sert `{slug, version}` pour un siège CPU dont le `behaviour` résout le plan
dérivé de son deck, et **la clef est absente** sinon — un humain (il décide lui-même), un
`behaviour` nommé (`keep`, `unplayable_first_turn` : on lui a donné un ordre), un deck sans playbook
(10 listes sur 36). Il lit le **loader** et non le résolveur, et le docblock dit pourquoi : « que
dérive le dépôt aujourd'hui » et « qui a décidé » sont deux questions, et le journal répond déjà à
la seconde.

**2. `chain.items[].suspended` — l'item qui résout ET qui attend** (⚖️ n°2).
`null` pour tous les items sauf celui que `Boardgame::suspendedResolution()` nomme, `{remaining}`
pour lui. **Pas un troisième `ChainItemStatus`** : la 329 n'en connaît que deux, c'est un fait de la
**vue**. Servi aux deux sièges — « il doit défausser » est public (la Chain, 328), *ce qu'il tient*
ne l'est pas —, et sans le `stepIndex`, qui ne répond à aucune question d'affichage et vit déjà dans
`awaiting.detail`.

**3. Le tiroir de journal** (`public/js/session/journal.js`).
Il **imprime** `kind`, `rule`, `actionId`, `decidedBy`, `refusedCode` sans en traduire aucun — la
doctrine d'`unplayable` —, distingue une ligne refusée (`.rb-diag--error`, du thème §15.8), rend le
`detail` (mulligan, `paysFor`, `origin`/`returned`/`undone`) et **compte** les `alternatives` sans
les dérouler. Il se charge à `show.bs.offcanvas` et **jamais dans la boucle d'état** : un journal
n'est pas un état, et le rafraîchir par pas ferait ~600 requêtes sur une partie complète.

**Le temps 3 du cycle du plan a son lecteur.** `.agent/plan-de-deck.md` le réclamait depuis la
task-15 mot pour mot : le tiroir rapproche `detail.plan.version` (ce qui a décidé) de
`seats[i].plan.version` (ce que le dépôt dérive) et signale la dérive. **Il compare deux chaînes
servies** — aucun `.playbook.json` lu, aucune empreinte recalculée. Trois issues et pas deux :
`Aligned`, `Drifted` (versions différentes, plans différents, **ou** siège qui ne suit plus aucun
plan — le cas des quatre decks que le bornage du ⚖️ n°1 de la task-14 a déplacés), et `Unknown`
quand une version manque (un playbook antérieur à la task-15 n'a pas d'empreinte).

**4. Le tiroir du Trash** (`trash.js`). Un tiroir pour deux sièges, la case cliquée disant lequel,
le contenu venant de `projection.seats[i].trash` (décrit par le serveur depuis la task-11) et la
carte du dessus en tête. **Zéro `src/`.** La discipline de la 7a s'applique une troisième fois :
pendant une attente `choice` du spectateur, la case porte `[data-discard-drop]` et **ce module
cède** — la question ouverte gagne le nœud. La garde est dans `trash.js` parce que c'est lui qui
cède, et `discard.js` ne sait rien de ce tiroir.

**5. La surimpression de la Chain, entière** (`chain.js` `#la-surimpression-entiere`). La tête et
« résout du haut » **en toutes lettres** (§12.13 refuse la flèche seule), l'ordre affiché **inversé**
(la 340.1 résout du plus récent) avec l'**ordinal de l'ordre servi**, les **capacités** (400, sans
face — aucune carte ne quitte sa zone pour elles), le **voile**, et une **seconde ligne d'état** sur
l'item suspendu. Le C4 de la 5.3 et la reprise au clic droit gardent leur place.

**6. Le retour arrière** (`rollback.js`). `GET /rollback` pour les points, la modale conservée pour
confirmer (SELECT / COMMIT, UX §95), `POST {seq, target}`, puis **rechargement de `GET /state`** :
rien de la réponse n'est lu, un retour n'a rien à animer. Le bouton s'allume **une fois** et ne
s'éteint plus — un point de reprise ne disparaît jamais, puisque rien n'élague les snapshots.

### Ce qui a été trouvé en écrivant

**a. La surimpression MENTAIT sur la hauteur de la pile, et personne ne pouvait le voir.** L'état
pré-monté `cible-attendue` tient **deux** items — le sort `Falling Comet` et une capacité déclenchée
(`ogs-021-024`) posée par-dessus. `cardItems()` filtrait par sorte, donc l'écran en montrait **un** :
deux items, une carte affichée, et rien pour dire qu'il en manquait une. Le défaut était invisible
parce que rien ne l'affichait, et il est tombé au premier passage du parcours neuf.

**b. Un `409` ne dit plus une seule chose, et deux refus disparaissaient en silence.**
`api.js classify()` traitait **tout** `409` en `stale` (« relire sans rien annoncer »), ce qui était
exact tant que les trois premières routes du module n'en rendaient qu'un — `STALE_SEQUENCE`. La
route de reprise en rend deux autres (`ALREADY_AT_TARGET`, `LIFECYCLE_REFUSED`), et le bouton
n'aurait rien fait, sans un mot. C'est le **code** qui veut dire « votre écran est en retard », et
le statut ne le disait que par coïncidence. Corrigé, avec un `409` sans code qui reste `stale` — la
lecture prudente est celle qui ne montre rien.

**Un troisième refus en profitait déjà sans qu'on le sache** : `POST /advance` rend
`409 NO_STATE`, avalé de la même façon. La table `TRANSPORT` portait pourtant sa phrase **depuis la
tranche 1**, écrite pour un affichage qui ne pouvait pas avoir lieu.

**c. Le voile de §12.13 volait les clics de tout le plateau.** La section 30.1 le pose en
`position: absolute; inset: 0; z-index: 29` sans rien dire de ses événements de pointeur ; la 5.3
l'avait donc laissé masqué, en écrivant pourquoi — un paiement (444) demande de **taper des runes
qui sont dessous**. Le correctif n'est pas un `if` mais `pointer-events: none` : `aria-hidden="true"`
dit déjà que c'est une teinte, et une teinte qui vole les clics **est** la modale que UX §54 refuse.

**d. La surimpression était la chose la moins lisible de l'écran.** Une Chain non vide **ferme**
l'état (354.1, 331.1), donc la section 29 atténue le plateau à 42 % au moment même où la
surimpression apparaît — et le voile assombrit tout ce qui est derrière. C'est le piège des opacités
que l'épreuve `/design/board-kit.html` documente pour l'**emphase** (« .5 × .42 = .21, sous le seuil
de lisibilité »), et il se neutralise dans les mêmes mots : ce qui est plus **local** gagne. Même
règle que `rb-bd-target.css`, même correctif de fond attendu (un producteur pour `[data-playable]`,
qui est une **donnée**).

**e. La recette du worktree, une découverte de plus après celle de la 7a.** Le `vendor/` était bien
copié, mais `Resources/Knowledge/CardAst` **et** `InteractionIndex.json` étaient des **liens
symboliques** vers l'arbre principal : ils se résolvent sur l'hôte et sont **cassés dans le
conteneur**, qui ne monte que le worktree. Symptôme : 75 échecs dans `tests/Api` sous
`no_artifact`, plus les 15 de `DeckChainsControllerTest` que la 7b avait déjà rencontrés. Les deux
se **copient**, comme `vendor/` et `composer/`.

### Mesuré

| | avant | après |
|---|---|---|
| `make js-test` | 172 | **201** |
| `make test` | 1 565 / 34 275 | **1 578 / 34 294** |
| `make js-e2e` (hors `@long`, `[setup]` compris) | 39 | **43** |
| `make js-e2e-full` | 40 | **44**, en 14 min 54 (dont `@long` 7 min 51) |
| `make stan` | muet | **muet** |
| `phpstan-baseline.neon` | — | **inchangé** |
| `make cs` | 0 / 614 | **0 / 614** |
| lectures `state.*` dans `public/js/` | 1 (`state.battlefields`) | **1**, aucun site neuf |

Les treize tests PHP neufs se répartissent en trois fichiers : `RiftboundSeatPlanViewTest` (7 —
la décision, sur un répertoire de playbooks temporaire), `RiftboundChainViewSuspendedTest` (4 — la
forme servie, et l'absence de paramètre de siège), `RiftboundSessionProjectionSeatPlanTest` (2 — le
trajet, contre les playbooks réellement dérivés du dépôt). **Aucune assertion sur la VALEUR d'une
version** : elle bouge dès qu'une re-dérivation déplace un plan, ce qui est exactement le mouvement
que cette tranche existe pour rendre visible.

**Le test de masquage de la 7b n'a pas bougé d'une assertion**, ce que la recette demandait.

### Écarté nommément

- **le mode lecture seule de `?sequence=`** (⚖️ n°3, option A) — il reste nommé dans
  `.agent/plateau.md`. Le retour arrière n'en a pas besoin : les cibles sont des tours, la modale
  confirme, et l'état repris s'affiche à la reprise ;
- **la transition `is-final` de la section 30.2** — elle n'a rien à poser : la 5.4 a déjà décidé
  qu'un changement de statut **redessine** le nœud (`chain.js` `#la-clef`), donc l'animation du
  thème part d'elle-même à l'insertion ;
- **le repli des gestes de rune dans le journal** — `app.css` porte encore la règle `.rb-diag-fold`
  écrite pour `session-journal.js`, module supprimé le 2026-08-16. Elle est donc **orpheline**, et
  la tranche 8 ne l'a pas ressuscitée : replier des lignes est un filtre d'affichage que le cadrage
  ne demande pas. **Tranché (Raulnet, 2026-08-25) : retirée.** La règle et son commentaire ont
  quitté `app.css` — un `git grep rb-diag-fold` ne rend plus que cette puce. Le jour où un tiroir
  repliera à nouveau des lignes, le composant se demande au design (§15.8), il ne se ressuscite
  pas depuis un commentaire ;
- ~~**le nom d'une capacité dans la surimpression**~~ — §12.13 lui donne un `.rb-chain__name`
  (« Écho de faille ») que rien ne pouvait remplir : la projection ne décrivait pas la **source**
  d'une capacité, seulement son `instanceId` et son `sourceAbilityIndex`, donc la ligne disait sa
  **sorte**. **PAYÉ le 2026-08-25 (décision Raulnet), hors tranche et en une petite tranche à
  part** — `projection.chain.items[].source` sert la carte qui porte la capacité, `null` quand
  l'item EST une carte (`card` la décrit déjà, et deux champs pour une même carte seraient deux
  vérités).

  **La forme est celle de la 7a et pas une troisième** : `{instanceId, cardId, name, location}`,
  les quatre clefs de `RiftboundTargetActions::candidatesOf()`, sans `id` — le navigateur ne
  compose aucun geste depuis une source, il n'y a rien à envoyer. Un test compare les deux jeux de
  clefs au lieu de le promettre.

  **Ce que la tranche a trouvé, et qui ne se devinait pas** : la question se pose **à l'envers** de
  tout le reste de `Service/GameSetup/`. `RiftboundTargetView` et `RiftboundBaseView` énumèrent en
  avant (« que contient cette zone ? ») ; un item-capacité ne porte qu'un `instanceId` dont la
  source **ne bouge pas** (`ChainItem` `#zone`), donc elle n'est nulle part dans la Chain et il faut
  la **retrouver**. D'où `RiftboundCardLocator`, seul service de ce dossier à chercher par
  identifiant — et d'où sa garde : il ne visite que des zones dont `ZoneId::isPubliclyVisible()`
  répond `true`, donc il n'y a **pas de masque à oublier**, il n'y a rien à masquer. Le Trash en
  fait partie et il le fallait (808.1.d.3 : un Deathknell part d'une carte déjà morte) ;
- **`location` sur une source, alors que `card` n'en a pas** — et ce n'est pas une asymétrie : un
  item-carte est sur la Chain **par définition** (354), une source est *quelque part*. La grammaire
  `{zone}:{index}` gagne quatre formes que la 7a n'avait pas (`legend_zone:`, `trash:`,
  `champion_zone:`, `battlefield_zone:`, plus `chain` **sans index** — 330.1 n'en fait exister
  qu'une), toutes dérivées de `ZoneId` et jamais d'un littéral. `RiftboundTargetView` compose
  désormais les siennes par le même `at()` : une grammaire, un producteur ;
- **un nouveau scénario task-22** — les checkpoints existants suffisent, comme le cadrage l'annonçait
  (et `cible-attendue` s'est révélé plus riche que prévu, voir le point **a**) ;
- **`projection.battlefields`** — la dette reste vue de ses trois endroits, aucun n'est ici.

### Remontées au design

1. **`.rb-chain-veil { pointer-events: none }`** appartient à la section 30.1 — point **c**
   ci-dessus. `rb-bd-chain.css` 4.a le porte en attendant, et doit disparaître à la resynchro ;
2. **la neutralisation de l'atténuation Closed sous la surimpression** — point **d**. Le thème le
   fait déjà pour l'emphase (section 30.3) ; il lui manque le même geste pour la Chain, et
   `rb-bd-target.css` attend le même correctif depuis la 7a ;
3. **un item de chaîne doit pouvoir porter une CARTE** — §12.13 le décrit comme une liste de lignes,
   et le ⚖️ de la 5.3 y a mis une face. `rb-bd-chain.css` 4.c empile les deux à la main ;
4. ~~**un `.rb-chain__name` pour une capacité**~~ — **PAYÉE le 2026-08-25**, et ce n'était pas une
   remontée au design : le composant existait, c'est la **donnée** qui manquait. Voir « écarté
   nommément ». Ce qui reste du côté du design est ce que la 7a avait déjà noté — dire ce que la
   cible va **subir** —, et la surimpression le dit maintenant par le nom de la source ;
5. **la confrontation à `/design/board-kit.html` est FAITE pour les composants consommés**, et
   c'est la relecture que `.agent/plateau.md` réclamait sans qu'elle ait jamais eu lieu. Les cinq
   sélecteurs employés (`.rb-chain__head`, `__order`, `__item`, `__ord`, `__name`/`__by`, `__state`,
   `.is-next`, `.is-pending`/`.is-final`) sont ceux de l'épreuve, dans la même imbrication, et
   elle a **corrigé** deux choses plutôt que de les valider : `.rb-chain__state` va **dans** l'item
   et en `<span>` (la 5.3 en faisait un `<p>` direct de `.rb-chain`, ce qui obligeait à défaire une
   marge de Bootstrap — la règle a disparu avec le correctif), et l'item porte bien son ordinal.
   **Un seul écart subsiste** : l'épreuve met le nom et le contrôleur dans un `<span>` avec un
   `<br>` là où nous employons un bloc, parce que la 5.3 y a ajouté une **carte** (point 3).

### À vérifier au merge

- `make js-e2e-full` **a tourné dans le worktree, et il est VERT** — contrairement aux 7a et 7b,
  qui l'annonçaient injouable. La pile docker d'un worktree est complète : sa propre base `_e2e`,
  son propre `e2e-server` sur le réseau compose, son propre volume `node_modules`. Mesuré :
  **44 verts en 14 min 54**, dont le parcours `@long` seul en **7 min 51** — la partie CPU contre
  CPU s'est rendue en **45 relances jusqu'à T46, 457,1 s**, exactement le même compte que les
  mesures de la task-17 (45 relances, T46). C'est la deuxième moitié de la recette de la 7a qui
  tombe, et il faut le savoir avant de re-déclarer un parcours injouable ;
- **deux passages sans reconstruction sont verts** : `make js-e2e-full` (44) puis `make js-e2e`
  (43 en 7 min 06), sans `make db-e2e` entre les deux. C'est ce qui garde les parcours sur plateau
  pré-monté honnêtes — le premier laisse la partie plus loin, le second y revient ;
- **une seule instabilité observée**, et elle n'a pas été reproduite : un passage du fichier neuf a
  vu `projectionOf()` échouer sur le parcours de reprise, puis trois passages consécutifs sont
  verts. À surveiller ;
- les deux assertions RETOURNÉES par la tranche, à relire en diff plutôt qu'à croire sur parole :
  `[data-chain-veil]` passe de `toBeHidden()` à `toBeVisible()` (deux parcours), et
  `[data-rollback-open]` de `toBeDisabled()` à `toBeEnabled()` (`session-skeleton.spec.js`). Les
  deux disaient « rien ne l'allume », ce qui était vrai et ne l'est plus ;
- l'ordre d'affichage de la Chain est **inversé** dans `session-reaction.spec.js` : l'assertion
  disait « le plus ancien en haut » et dit maintenant l'inverse, avec les ordinaux à côté.

### Trouvé en partie réelle après la tranche 8 (2026-08-24) — le Showdown ne se refermait pas

Raulnet, session 2 de la base de dev, le soir de la livraison : une unité déplacée sur un
Battlefield contesté ouvre son Showdown (323.13), le siège humain passe le Focus (347.2), le siège
CPU passe à son tour — **et l'écran s'arrête**. La 348.2 n'est jamais jouée : ni le contrôle établi,
ni le Conquer, ni le point.

Le moteur était juste. `POST /advance` aurait fermé la fenêtre — `CombatProcess::outstanding()` rend
`CombatTaskId::Close` dès que tout le monde a passé sur un Showdown sans Step, et
`RiftboundAdvanceSession::advance()` la lit **avant** les tâches du tour. Ce qui mentait est
`projection.advance`, le seul champ que la boucle consulte (`loop.js` : « elle ne décide pas s'il
reste un pas ») : `advanceable()` **recopiait** la liste des sondes de `advance()` sans celle du
Combat, et les deux questions qui lui restaient ne pouvaient rien dire ici — `outstanding()` se tait
tant qu'un Showdown existe (335), `awaitedSeat()` rend `null` puisque la dernière passe retire Focus
et Priority (348).

**La duplication était le défaut de fond, et c'était la seconde occurrence** : les deux pas de Chain
manquaient déjà à `advanceable()`, et le correctif de l'époque avait été de les y **recopier** — le
docblock de la méthode le raconte encore. La contrainte de `.agent/conventions.md` interdisait
d'injecter `CombatProcess` en onzième dépendance de `RiftboundSessionProjection`, ce qui a poussé
vers la bonne forme plutôt que vers une troisième copie : `RiftboundAdvanceSession` — déjà injecté
comme `$steps` — expose ce que le moteur ferait seul sur ce plateau, et la projection le **demande**.

- `engineStepIsOutstanding()` `#un-seul-lecteur` — les cinq sondes, toutes **pures**, publique pour
  ce seul appelant ;
- `performEngineStep()` — la même liste, dans l'ordre du règlement (ce qui a le sol passe avant ce
  qui l'attend), et un `throw` final : un désaccord entre les deux **lève** au lieu de retomber en
  silence dans la branche des sièges ;
- `advanceable()` ne garde que ce qui se lit dans la **session** et pas dans le plateau — la 117 d'un
  siège CPU, et « le siège attendu répondra-t-il tout seul ? ».

**Pourquoi trois recettes vertes ne l'ont pas vu**, et c'est le renseignement le plus cher de la
journée :

- **les deux tests d'API du Showdown appelaient `POST /advance` en rafale**, sans jamais consulter
  le champ que le navigateur consulte. Les quatre pas revenaient, donc tout était vert. Ils lisent
  désormais `projection.advance` avant chaque pas (`GameSessionShowdownTest`
  `#la-boucle-du-navigateur` et `#advance-annonce-la-fermeture`), et les deux rougissent sans le
  correctif ;
- **le parcours Playwright de la tranche 6 s'arrêtait au clic** : il vérifiait que la passe de Focus
  était *consignée*, jamais que la fenêtre se *refermait*. Il attend maintenant que `data-state`
  repasse à `neutral` (`session-move.spec.js`), et il rougit sans le correctif ;
- **le parcours `@long` ÉTAIT VERT SUR UNE PARTIE GELÉE**, et c'est la découverte la plus chère de
  la journée. Il boucle « tant qu'un bouton *Tour suivant* est offert » et conclut sur « plus de
  bouton, `awaiting` dit `none`, aucune règle citée » — or un Showdown gelé dit **exactement** ça,
  personne ne tenant plus le Focus. Le « 45 relances, jusqu'à T46 » que la task-17 a mesuré et que
  le `CLAUDE.md` publie depuis le 2026-08-16 n'était pas la fin d'une partie mais son **point de
  gel**. Mesuré à un commit d'écart, même graine 4212 :

  | Graine 4212, CPU vs CPU | relances | tour | snapshots | durée de boucle | `status` en base |
  |---|---|---|---|---|---|
  | avant le correctif | 45 | T46 | 474 | 466 s | **`in_progress`** — jamais conclue |
  | après | **70** | **T71** | **953** | **1 106 s** | **`finished`**, `winner_index = 0` |

  Le parcours demande désormais `lifecycle === 'finished'` à la projection : c'est l'assertion qui
  aurait fait rougir la task-17 le jour même, et la seule des quatre qu'un gel ne satisfasse pas.
  Son plafond suit la mesure — quinze minutes → **quarante**, le même ratio « un peu plus du double
  du mesuré » — et `make js-e2e-full` passe de ~15 min à **~27 min**, tout l'écart étant ce
  parcours. `make js-e2e` n'est pas touché d'une seconde : il exclut `@long`.

**Recette** (worktree, pile docker propre) : `make test` **1 578 tests / ~34 300 assertions** (contre
1 578 / 34 294 — aucun test de plus, les deux ajouts tombant dans des tests existants ; le compte
d'assertions oscille de deux unités d'un passage à l'autre, ce qui **précède** ce commit et n'a pas
été instruit ici), `SUITE=engine` 798 verts, `make test-suites-check` OK, `make stan` muet, baseline
**inchangée**, `make cs` 0/614, `make js-check` OK, `make js-test` 201, `make js-e2e` **43 verts en
6,9 min**, `make js-e2e-full` **44 verts** (le `@long` seul en 18,7 min).

**Ce qui N'A PAS été refait, et qui est nommé** : la mesure CPU vs CPU de
`.agent/mesures.md#duree-cpu-16` (30 parties par paire). Elle déroule le **vrai** chemin
(`POST /advance` en boucle) sans jamais consulter `advanceable()`, donc ses longueurs et ses issues
sont indemnes du défaut — ce que le correctif déplace est ce qu'un **écran** en voit, et c'est
justement ce qu'aucune de ces 30 parties ne mesurait.

---

### Une petite tranche après la 8 (2026-08-24) — l'aide, et une seconde modale sans fondu

Demande de Raulnet, le même jour : **un bouton « info » dans la colonne d'outils, qui ouvre une
modale listant toutes les touches utilisables**. Ce n'est pas une tranche du plan — la 8 l'a fermé —
mais c'est le même dossier, et elle a trouvé quelque chose.

**Ce qui est livré** : un second bouton `?` sous ↺ (`[data-help-open]`, **toujours actif** : l'aide
n'a aucune condition, là où ↺ attend qu'un tour ait été joué), une modale `#help-modal` dont le
contenu est **statique dans le gabarit**, et `public/js/session/help.js` — trente lignes utiles, le
plus petit module du dossier et le seul qui n'apparaisse pas dans `refresh()`.

`?` et non `i` parce que la touche `I` est déjà prise, par la chose la plus proche : le détail de la
carte survolée. Le paragraphe d'en-tête de la modale dit d'ailleurs pourquoi cette touche existe —
**sur cet écran un clic sur une carte est un geste de jeu** (décision du 2026-08-16, tranche 4).

**Le contenu est statique, et c'est le seul choix de conception de la tranche.** Une liste de
raccourcis ne décrit pas la partie : elle ne dépend ni d'un siège, ni d'un tour, ni de ce que le
moteur attend. La composer en JavaScript en ferait une **seconde vérité** à côté des modules qui
lient réellement les touches — celle qui se trompe le jour où l'un d'eux change de geste, en silence
et dans le seul endroit censé l'expliquer.

**Le garde est donc ailleurs, et il est le vrai livrable** :
`SessionPlayPageTest::test_every_documented_key_is_bound_by_a_board_module()` rend la page, relève
chaque `<kbd>` de la modale et le confronte aux littéraux de touche de `public/js/session/*.js` —
`'KeyI'`, `'F10'`, `'Enter'`, `'Spacebar'`, `'ContextMenu'`, `event.shiftKey`, `'Escape'`. Les deux
sens sont tenus : une touche annoncée sans entrée dans la table du test fait échouer la comparaison
d'ensembles, et une entrée dont le littéral a disparu des modules fait échouer la recherche. Vérifié
en cassant chacun des deux (`<kbd>Menu</kbd>` → `<kbd>Ctrl</kbd>`, puis `'ContextMenu'` →
`'ContextMenuGone'`) : les deux rougissent.

`Tab` est la seule ligne sans littéral, et ce n'est pas une exception tolérée : personne ne la lie et
personne ne doit la lier — c'est l'ordre de tabulation du navigateur. Ce qui la rend vraie est que la
page reste atteignable au clavier, donc c'est ça qui est asséré à sa place
(`#board [role="button"][tabindex]`, que `_slot_pile.html.twig` sert).

**Il lit la source des modules, et ce fichier avait abandonné cet idiome le 2026-08-16.** La
différence est écrite dans son docblock : les quatre méthodes retirées ce jour-là prétendaient
prouver un **comportement** en cherchant une chaîne dans un fichier, ce qui ne constate rien du
navigateur. Celui-ci ne prouve aucun comportement — les gestes sont éprouvés par `make js-test` et
`make js-e2e`, l'aide elle-même par `session-skeleton.spec.js`. Il vérifie la **cohérence de deux
artefacts du dépôt**, ce qu'aucune exécution ne peut voir : un tableau qui décrit des touches, et les
touches liées. C'est un renvoi croisé, pas une preuve d'exécution.

<a id="la-seconde-modale-sans-fondu"></a>
**CE QUE LA TRANCHE A TROUVÉ, ET QUI VALAIT LE PARCOURS : la remontée de la tranche 4 touche une
seconde modale.** L'aide a d'abord été écrite avec `fade`, comme sa voisine du retour arrière, et le
premier passage Playwright a échoué sur `Échap` — `#help-modal` restait `visible` pendant les vingt
secondes du plafond. C'est le symptôme exact que `preview.js` `#louverture-doit-finir` avait mesuré
en tranche 4 : Bootstrap attend la fin de la transition d'ouverture avant de se déclarer ouvert
(`_isTransitioning`), cet instant **n'arrive jamais sur cette page**, et `hide()` — donc `Échap` et
tout `data-bs-dismiss` — sort sans rien fermer.

Le correctif est plus petit ici que là-bas, et la différence est le **réparateur** et non la cause :
l'aperçu est la modale **partagée** des écrans de carte et de deck, donc son module retire la classe
au chargement pour ne pas priver les autres écrans du fondu ; `#help-modal` n'existe que dans ce
gabarit, donc elle s'écrit simplement sans `fade` — pas une ligne de JS.

**Et `#rollback-modal` a le même défaut, MESURÉ** (sonde Playwright écrite pour la question, lue,
puis jetée) : ouverte, elle rend `{isTransitioning: true, isShown: true, animated: true}`, et elle
est **toujours visible deux secondes après `Échap`**. Son parcours e2e ne l'avait jamais vu parce
qu'il la referme au bouton **Reprendre ici**, jamais au clavier. **Ce n'est pas corrigé ici** — la
tranche 8 est livrée, son geste marche par son bouton, et retirer un `fade` dans le même commit
qu'une petite tranche d'aide mélangerait deux sujets. Ce qui est acquis est que la remontée au design
porte désormais sur **trois modales sur trois** et que la cause du blocage n'est toujours pas
établie.

**CORRIGÉE LE LENDEMAIN, DANS SON PROPRE COMMIT (2026-08-25, décision de Raulnet)** — c'est-à-dire
exactement de la façon que le paragraphe ci-dessus réservait : un sujet, un commit. `#rollback-modal`
s'écrit sans `fade`, même contournement que `#help-modal` et pour la même raison qu'elle (elle
n'existe que dans ce gabarit, donc pas une ligne de JS, à la différence de l'aperçu qui est
partagé) ; `rollback.js` n'a pas bougé et n'avait pas à bouger — il écoute `show.bs.modal`, qui part
**avant** la transition, et referme par `hide()`, donc rien de son geste ne dépendait du fondu. Le
parcours 4 de `tests/js/e2e/session-read.spec.js` reçoit les deux assertions qui manquaient — ouvrir,
`Échap`, refermé, puis **rouvrir** et confirmer comme avant, la liste se relisant à chaque ouverture
—, et il rougit si la classe revient.

**Ce qui n'a PAS changé est la remontée**, et c'est la seule chose à retenir de ces trois
paragraphes : les trois modales sont contournées **une à une**, aucune ne l'est **à la source**, et
la cause du blocage reste inconnue. La quatrième modale de cette page naîtra avec le même défaut.

**Recette** (worktree, pile docker propre, ports 8010/5442) : `make js-check` OK, `make js-test`
**201** (inchangé — le module est trop mince pour une logique pure à éprouver, et son geste est un
clic), `make test` **1 581 tests / 34 321 assertions** (1 578 → 1 581, les trois méthodes ajoutées à
`SessionPlayPageTest`), `SUITE=engine` **801** (798 → 801 : ce fichier est rangé dans `engine` par le
préfixe `Session` de `tests/Controller`, pas dans `core`), `SUITE=core` 88 inchangé,
`make test-suites-check` OK (1 581 = 801+195+497+88), `make stan` muet, baseline **inchangée**,
`make cs` 0/614, `make db-e2e` OK, `make js-e2e ARGS=e2e/session-skeleton.spec.js` **5 verts en
44,9 s** dont le parcours neuf en **10,1 s**. La suite entière passe donc de 43 à **44** parcours
(`js-e2e-full` 44 → 45).

**Ce qui n'a PAS été fait, et qui est nommé** : `make js-e2e` complet et `make js-e2e-full` n'ont pas
été rejoués — seul le fichier touché l'a été. Aucun autre parcours ne lit `#help-modal` ni la colonne
d'outils au clavier, et le `@long` coûte vingt minutes pour une tranche qui n'ajoute ni un geste de
jeu ni une lecture d'état (`grep state.` : **aucun site nouveau**).

### Une seconde petite tranche après la 8 (2026-08-25) — `F9` range le plateau, et la rangée devient une règle

**Demande de Raulnet**, et elle a été corrigée deux fois pendant l'écriture : d'abord `H`, puis
**`F9`**, puis la logique complète **F9 → F10 → F11**. Ce que le geste fait n'a pas bougé d'une
ligne entre les trois — `is-hidden` sur `[data-hand="p1"]`, `[data-hand="p2"]` et
`[data-turn-actions]`, un appui range, un autre rend.

**Le geste a existé, et le CSS l'attendait depuis neuf jours.** Il vivait dans `session-play.js` sur
la **barre d'espace** (`git show c0a05e5^:public/js/session-play.js`, ligne ~206) et il est parti
avec tout le JS du plateau le 2026-08-16. Les règles qui le dessinent, elles, ont survécu —
`.rb-bd-hand.is-hidden` et ses deux variantes de bord, `.rb-bd-turn.is-hidden` — **sans producteur**,
et personne ne l'avait vu. `public/js/session/hands-toggle.js` leur en rend un ; c'est le même motif
que la tranche 6, qui avait trouvé `.fx-source` et `.fx-drop` dans le thème en cherchant à les
écrire.

**`Espace` → `F9` n'est pas un changement de goût.** `Espace` est une touche d'**activation**
(`ACTIVATION_KEYS` de `keys.js`) : elle tape une rune, confirme un armement de Move, désigne une
cible. Lui laisser en plus un rôle global la ferait faire deux choses selon ce qui a le focus, ce qui
est le genre de raccourci dont on n'ose plus se servir. `guardTyping: false` suit, comme F10 — une
touche de fonction n'est jamais imprimable.

**LA RANGÉE EST LE VRAI LIVRABLE, et c'est une GUIDELINE** (`src/Plugin/Riftbound/.agent/plateau.md#touches`, demande de
Raulnet dans le même échange) : `F9` range les overlays **posés sur** le cadre, `F10` replie le
chrome **autour**, `F11` passe en plein écran — trois crans contigus du plus petit au plus grand,
pour un seul besoin. Le troisième n'est lié nulle part : c'est le navigateur, et c'est ce qui rend
l'ordre lisible plutôt qu'inventé. La règle qu'elle pose pour les tranches à venir tient en quatre
points — les touches de fonction aux bascules d'affichage (la prochaine prend `F8` ou `F12`, jamais
une lettre), les lettres à un geste sur la carte désignée (`I`), `Entrée`/`Espace`/`Menu`/`Échap`
à leur sens natif, et toute touche neuve dans `#help-modal` **dans le même commit**, liée par
`bindKey()` et jamais par un écouteur écrit à la main.

**Le garde de la tranche d'aide a donc dû grandir, et pas par une échappoire.** `F11` rejoint `Tab`
parmi les lignes **sans littéral** — celles que le navigateur lie —, ce qui aurait pu devenir la
porte de sortie de tout ce qui est pénible à confronter. Il ne l'est pas :
`assertBrowserBoundKeyStillMeansSomething()` donne à chacune l'assertion qui rend sa promesse vraie
— la page reste atteignable au clavier pour `Tab`, **aucun module ne lie `'F11'`** pour `F11`, la
seule assertion **inverse** du fichier — et le `default` du `match` **échoue** sur une troisième
ligne qu'on ajouterait sans écrire la sienne.

**Vérifié dans les deux sens** (sondes écrites puis jetées) : `bindKey('F9'` → `bindKey('F9gone'`
fait rougir « la modale annonce « F9 », qu'aucun module du plateau ne lie plus » ; un commentaire
contenant `'F11'` ajouté à un module du dossier fait rougir « un module du plateau qui la lierait
volerait le plein écran ». Et le parcours e2e rougit sans le module : `bindHandsToggle()` commenté
dans `main.js` → `toHaveCount(1)` reçoit `0` sur la première main.

<a id="une-main-rangee-captait-encore"></a>
**CE QUE LA TRANCHE A TROUVÉ, et c'est la seule ligne de CSS écrite : une main rangée gardait des
cartes CLIQUABLES.** Le cadrage annonçait « `pointer-events: none` est déjà dans le CSS — confirme » ;
la confirmation a échoué, **mesurée au navigateur** — la propriété calculée d'une carte sous
`.rb-bd-hand.is-hidden` vaut `auto`. Le `none` de la règle `.is-hidden` porte sur le **conteneur**,
or `.rb-bd-hand` est **déjà** à `pointer-events: none` au repos (« le cadre ne capte rien : entre
deux cartes, c'est le plateau qu'on vise ») et ce sont les **cartes** qui le remettent à `auto` plus
bas. Le `none` de `.is-hidden` était donc un no-op depuis toujours, et un glissé pouvait partir d'une
carte invisible.

Une propriété, dans un fichier existant, avec son commentaire :
`.rb-bd-hand.is-hidden .rb-bd-hand__card { pointer-events: none; }`. Le parcours la lit sur la
**carte** et pas sur l'éventail — c'est là et là seulement que la question se pose — et il a rougi
avant elle, ce qui est la façon dont ce défaut a été trouvé plutôt que supposé.

**Recette** (worktree, pile docker propre, ports 8010/5442) : `make js-check` OK, `make js-test`
**201 inchangé** — le module n'a aucune logique pure à éprouver hors DOM (il lit une `classList` et
la repose), et le dire vaut mieux que fabriquer un test de `document.querySelectorAll` ; `make test
SUITE=engine` **801 verts / inchangé** (le garde a grandi, aucune méthode de test n'a été ajoutée),
`make stan` muet, baseline **inchangée**, `make cs` 0/614, `make db-e2e` OK, `make js-e2e
ARGS=e2e/session-skeleton.spec.js` **6 verts en 47,3 s** dont le parcours neuf en **2,4 s** — la
suite passe de 44 à **45** parcours (`js-e2e-full` 45 → 46).

**Ce qui n'a PAS été fait, et qui est nommé** : `make js-e2e` complet et `make js-e2e-full` n'ont pas
été rejoués — seul le fichier touché l'a été. La ligne de CSS ajoutée ne s'applique qu'à une main
**rangée**, état qu'aucun autre parcours ne produit, et le `@long` coûte vingt minutes pour une
tranche sans geste de jeu. `make test` complet non rejoué non plus : `SUITE=engine` porte
`SessionPlayPageTest`, et rien d'autre du dépôt PHP n'a été touché. Zéro couleur littérale, zéro
`style=""`, zéro lecture `state.*` nouvelle.

## Mesures

Blocs déménagés depuis `.agent/mesures.md` le 2026-09-04 (task-62), mot pour
mot, ancres conservées.

<a id="7b-remesure"></a>
**ET C'EST ARRIVÉ POUR LA PREMIÈRE FOIS — tranche 7b de la task-19, 2026-08-24.** Le handler
`discard` (422) et son émetteur `card_discarded` sont écrits, donc l'événement a quitté
`UnemittedEvent` pour `GameEvent` (3 émetteurs → **4**, 31 verdicts → **30**) et les **quatre**
capacités qui l'écoutaient ont cessé d'être inertes. Leurs cartes sont **retournées au refus**, sous
un motif plus profond que celui qu'elles n'avaient plus :

| Carte | Ce qui la refuse maintenant |
|---|---|
| `Flame Chompers` (ogn-006-298) | `unsupported_node: cost_gated` |
| `Mask Mother` (ven-094-166) | `unsupported_node: cost_gated` |
| `Jinx, Rebel` (ogn-202-298 et ogn-202a-298) | `targeting_effect: ready:determiner:self` |

Mesuré, dans le commit qui déplace les chiffres :

| | avant | après |
|---|---|---|
| exécutables sans effet | 61 | **57** |
| refusées | 1 107 | **1 111** |
| déclencheurs neutralisés | 26 | **22** (`no_producer` 18 → **14**) |
| liste jouable, plateau vide | 24 | **22** |
| liste jouable, une unité au Battlefield | 27 | **25** |
| Chosen Champions exécutables | 8 cartes / 4 noms | **6 / 3** |

**Aucune carte n'est entrée en échange**, et c'est l'écart au cadrage de la tranche : le handler
`discard` est écrit et **inatteignable depuis le corpus** (`#7b-sans-carte`). Le seul mouvement
positif est un refus plus **précis** — `Get Excited!` (ogn-008-298) passe de
`unsupported_effect: discard` à `unsupported_node: stat_ref`, c'est-à-dire que son pas de défausse
compile désormais et que seule la seconde instruction la retient.

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### L'attente `pay` (444) — le récit des sous-tranches 5.1.x, déménagé de `.agent/moteur.md`

**Le critère était « une seule façon de payer » jusqu'au 2026-08-18**, et c'en était un
mauvais : une carte à 1 Energy devant une seule rune prête était jouée **en épuisant cette
rune**, sans que le joueur l'ait cliquée. C'est un choix pré-fait par le serveur, exactement
ce que le ⚖️ de 5.1 refuse — la sous-tranche 5.1.3 l'a aligné sur celui du tap, « le pool
couvre » (`RiftboundPlayCardAction` `#pool-et-pas-le-nombre`). Ce que ça coûte est **un pas de
plus pour un joueur qui pose sans avoir tapé**, et rien pour une machine, qui tape avant de
poser depuis 5.1.1.

> **Le chemin HUMAIN répond désormais par les runes, et pas seulement par un rang
> (2026-08-17, sous-tranche 5.1.2 de la task-19).** La 444.2.c le dit mot pour mot — « *Players
> may activate abilities that Add resources with the Reaction keyword at any time that they are
> instructed to Pay resources* » — et les deux capacités de la 164.2 portent `[Reaction]`, donc
> la règle les vise nommément (357.1.a le redit du côté de l'étape 4). Un joueur qui a posé
> trop tôt **tape ses runes**, comme un siège CPU depuis 5.1.1 ; l'attente `pay` offre donc les
> `add:*` du contrôleur de l'item — **et à lui seul**, la 312.1.b n'accordant Priority à
> personne pendant une finalisation.
>
> **Le play s'achève dans le pas du tap** dès que le Rune Pool couvre le coût : le joueur a
> déclaré en posant, payer est l'achèvement, et le refus de payer a sa propre porte (444.2.a
> → 358). Le critère est « le pool couvre » et jamais « il ne reste qu'une
> façon » — dépenser une rune que le joueur n'a pas cliquée serait le contraire de la séquence
> décidée.
>
> **`pay:{n}` A DISPARU (2026-08-18, sous-tranche 5.1.3)**, et l'attente sert à la place **ce
> qui reste à payer** : `awaiting.detail` porte `{energy, power}` — le Total Cost moins le
> pool, borné à 0, les domaines à 0 absents — et **jamais** une façon de le payer. Un rang
> était une combinaison de runes que le serveur composait pour que le navigateur en rejoue
> une ; il n'y a donc plus qu'une porte, ce qui est ce que le contrôle des deux issues sur un
> **sort** avait vérifié avant de disparaître avec l'une d'elles.
>
> **La forme du `detail` est fermée aujourd'hui et ouverte demain** : elle ne nomme ni rune ni
> option, donc la 357.2 (« *any non-standard Cost … in any order* ») posera un `discard` ou un
> `kill` de coût additionnel **à côté** de ces deux clefs, sans réécrire ce qui est servi. Un
> test verrouille les deux clefs exactement, et `Brazen Buccaneer` (ogn-002-298) borne la
> forme par un test **daté** : elle reste refusée sous `additional_cost`, et le refus dit ce
> que sa jouabilité demandera — décider le coût additionnel (356.2) **avant** de servir le
> reste-à-payer, la 356 étant l'étape 3 et la 357 l'étape 4.
>
> **ET L'ATTENTE A DÉSORMAIS DEUX SORTIES (2026-08-19, sous-tranche 5.1.5)** : payer, ou
> **reprendre**. La 444.2 dit « *may* », donc y renoncer est un droit, et la 444.2.a en fait
> une reprise de l'acte de jouer — « *will cause the act of playing the card … to be undone* »,
> que la 358.5 achève : « *the actions taken in this process are undone* ». La Command
> `unplay:{instance}` la porte, offerte au seul contrôleur de l'item Pending (337.1, 312.1.b),
> avec sa règle propre — la 444.2.a autorise à renoncer, la 444.2.c à taper, et les confondre
> ferait de renoncer une façon de payer.
>
> **La carte revient à `origin`** (la main ou la Champion Zone — c'est ce pour quoi 5.1.4 avait
> écrit le champ), les `choices` partent avec l'item, et **ce qui a été posé au-dessus part
> avec elle** : un déclenchement né de cette pose (419.1) ne peut pas rester, sans quoi
> reposer et reprendre en boucle piocherait à l'infini. Aucun événement n'est émis — la carte
> *a été* jouée puis l'acte défait, et c'est le journal qui le raconte. **Le GESTE qui
> l'emprunte existe depuis la sous-tranche 5.3** (2026-08-19) : la carte Pending est rendue
> dans l'hôte Chain, et deux clics droits — armer, puis confirmer — envoient la Command.
>
>
> **Une machine ne l'emprunte jamais** : elle tape avant de poser depuis 5.1.1, donc rien ne
> l'amène devant une carte qu'elle ne veut plus. **Écarté nommément** : la reprise sous
> l'attente `target` (355.5) — aucune règle ne l'offre, la 444.2.a parle de payer.
>
> **ET LA TASK-29 NE LUI REND PAS DE PRODUCTEUR CPU, ce qui vaut d'être écrit** : la 404
> renvoie à la 357 pour payer, donc une activation pose exactement la même attente `pay` qu'une
> carte — mais un siège CPU **n'active jamais** (`FirstPlayThenFirstMovePolicy`
> `#never-activates`), donc rien ne l'y amène. Une ligne `kind = pay` reste ce qu'elle est
> depuis la 5.1.3 : un tap humain, ou une reprise. Ce qui a changé est ce que l'attente peut
> **décrire** — son `detail` sert désormais le reste-à-payer d'une **capacité** (403.1.a, lu du
> texte) aussi bien que celui d'une carte (lu des colonnes du corpus), et c'est la seule
> branche que le ⚖️ n°1 ait coûtée sur ce chemin
> (`RiftboundPlayableCards` `#le-cout-d-une-activation`).
>
> <a id="le-cpu-paie-de-nouveau"></a>
> **⚠️ ET LA TASK-42 LUI EN REND UN LE 2026-08-29, sur une carte et non sur une capacité.** La
> phrase ci-dessus — « *une ligne `kind = pay` reste un tap humain, ou une reprise* » — a cessé
> d'être vraie, et pas parce qu'un siège CPU se serait mis à activer : la 356.2.a.2 fait
> dépendre le Total Cost d'une **cible** (809.1.c), choisie à l'étape 2 alors que le paiement
> est l'étape 4. Un siège qui tape avant d'annoncer ne peut donc pas le prévoir, et il achève
> son paiement comme un humain depuis la 5.1.2 — même politique, même liste, même exécuteur
> (`RiftboundAdvanceSession` `#il-tape-apres-aussi`).
>
> **Ce qui ne revient PAS est le rang** : la réponse d'une machine reste une rune activée
> (`add:exhaust:`, `add:recycle:`), donc `pay:{n}` n'a toujours aucun producteur et la 5.1.3
> n'est pas défaite. Ce qui change est **qui** répond, jamais **par quoi**.

### La 7b, l'offre, le Chosen Champion et le Showdown qui ne se refermait pas — déménagé de `.agent/moteur.md`

      **Elle a changé de règle en gagnant son producteur.** `AwaitingKind::Choice->rule()` rendait
      `355.3` — les modes à puces —, qui n'ont toujours **aucun** producteur et restent écartés :
      aucune carte exécutable du corpus n'en porte. Ce qui la produit est la 422.1.a, « *The player
      who is performing the action chooses which cards to send to their **Trash**, and may use
      **Private Information** to do so* ». Une attente cite la règle de l'**instruction qui pose la
      question**, comme `play:` cite 353 ou 338.1.a selon la fenêtre.

      **La 340.1 n'est pas entamée**, et c'est ce qu'il faut lire une fois : elle interdit qu'*autre
      chose* se produise dans une résolution, pas qu'une résolution pose une question à celui qui
      l'exécute. Personne ne reçoit Priority (312.1.b, la lecture d'une finalisation), aucun Cleanup
      ne court (321 : « *A cleanup cannot occur during a Resolution* »), la Chain garde son item et
      le tour reste gelé (336). L'arrêt est un **état interne du pas**, que le snapshot porte
      désormais — schéma **1.15**, `SuspendedResolution` : l'item, le siège, le rang de
      l'instruction, et combien de désignations restent dues.

      Les deux moitiés dans le même commit : le chemin humain (`choice:{rang}:{instance}`, la
      grammaire de `target:` mot pour mot, composé par l'écran depuis `awaiting.detail`) et la
      politique CPU **`first_card_in_hand`**, dont le nom est un aveu et non une stratégie
      (`FirstCardInHandPolicy` `#aveu` — elle jette la tête de la main, c'est-à-dire souvent la plus
      ancienne).

      **Le `detail` de cette attente est le PREMIER à se taire devant un siège** (⚖️ n°1, Raulnet
      2026-08-22). Forme `{stepIndex, remaining, source, candidates}`, candidates sans `id` comme
      pour une cible — mais elles sont la **main du choisissant** (108.7, 128), pas le Board de la
      355.9. La clef est donc **posée** pour le siège attendu et **absente** pour l'autre, le
      précédent exact de `seats[i].champion.unplayable` : « il doit défausser » est public (la
      Chain, 328), *ce qu'il tient* ne l'est pas. `remaining` est la quatrième clef que la 355.8 n'a
      pas, et la 422.5 l'impose — « *Discard X* » pose X questions successives.

      <a id="7b-sans-carte"></a>
      **⚠️ AUCUNE CARTE DU CORPUS N'ATTEINT CE PRODUCTEUR AUJOURD'HUI, et c'est un écart au cadrage
      mesuré le 2026-08-24.** Le cadrage désignait `Chemtech Enforcer` (ogn-003-298) comme cas
      canonique — « la carte est aujourd'hui jouable avec un effet inerte » — et c'était **faux** :
      elle est refusée sous `unsupported_keyword: assault`, son `[Assault 2]` étant un modificateur
      de Might (802) et non un mot-clef permissif. Les **quatorze** cartes à effet `discard` sont
      toutes refusées pour une autre raison :

      | Carte | Ce qui la refuse APRÈS la 7b |
      |---|---|
      | `Chemtech Enforcer`, `ogn-030`, `ogn-030a`, `ven-168` | `unsupported_keyword` (`assault`, `accelerate`) |
      | `Get Excited!` (ogn-008-298) | `unsupported_node: stat_ref` — **son pas de défausse compile désormais**, le second non |
      | `ogn-201-298` | `unsupported_field: discard.target:none` (`source: each_player`) |
      | `unl-121`, `unl-135` | `unsupported_node: choose` |
      | `unl-199`, `unl-235`, `unl-235-star` | `unsupported_trigger: logic` |
      | `sfd-123`, `ven-111` | `unemitted_event: move_completed` |
      | `unl-080-219` | exécutable, mais par **inertie** de son `move_completed` (cas 2) — son texte n'est jamais lu |

      Le producteur est donc **écrit et inatteignable depuis le corpus**, exactement comme
      `deal_damage`, `exhaust`, `ready` et `heal` l'ont été entre la task-05 et la task-16. Ce qui
      le débloquerait est nommé et se lit dans la table : un modificateur de Might (donc un
      `LayersResolver`) pour la première ligne, un `amount` dérivé (`stat_ref`) pour `Get Excited!`,
      qui est la plus proche — une seule instruction l'en sépare.

      **Conséquence sur la recette de la tranche** : le scénario task-22 `defausse-attendue` et son
      parcours Playwright **n'ont pas été écrits**, parce qu'aucune suite de gestes réels ne les
      produit. Ce que la tranche éprouve à la place est le cycle complet au niveau du moteur
      (`PlayCardTest`) et l'attente entière sur le chemin HTTP, depuis un plateau monté à la main
      (`GameSessionChoiceTest`, qui dit l'écart dans son propre docblock).

- [ ] **L'OFFRE** au-delà de la 117, de la 305, de la 164.2 et de la **353** — cette entrée
      s'intitulait `legalActions` du nom du champ qui la sérialisait, et il a été retiré le
      2026-08-20 (`#plus-de-legalactions`) sans que ce qu'elle décrit ne bouge d'une carte. Ce que la 353 offre
      est borné par ce que le moteur sait **exécuter** (340.1, `RiftboundEffectCompiler`) et non plus
      par « la carte n'a aucune capacité » : **douze cartes compilent un effet** sur 1 180, dont neuf
      sorts depuis la task-16 — sept qui **ciblent** (`Falling Comet`, `Falling Star`, `Final Spark`,
      `Hextech Ray`, `Icathian Rain`, `Incinerate`, `Void Seeker`), deux qui **tuent** (`Vengeance`,
      `Blast of Power`), plus les trois qui piochent (`Progress Day`, `Premonition`,
      `Consult the Past`). À côté, **61 cartes sont exécutables sans rien exécuter** — 35 avant le
      2026-08-16, et **26 de plus** depuis que le grain d'un refus est l'action (`#grain-action`) :
      les unités jouables (`Shipyard Skulker`, `Vanguard Sergeant`, `Playful Phantom`, `Mega-Mech`,
      `Mountain Drake`, `Pakaa Cub`, `Cloud Drake`, `Yordle Explorer`, `Watchful Sentry`,
      `Traveling Merchant` et les onze autres) et le reste du plateau.

      **Ces deux nombres valent 12 et 57 depuis le 2026-08-24** : quatre cartes ont quitté la
      seconde colonne en retournant au refus, et aucune n'est entrée dans la première — le handler
      `discard` de la tranche 7b n'ouvre aucune carte du corpus (`#7b-sans-carte`, `#7b-remesure`).

      > Remesure : [.agent/mesures.md#assault-shield-remesure](../.agent/mesures.md#assault-shield-remesure)
      > — et les vingt et une remesures de couverture qui la suivent, jusqu'à
      > `#duree-cpu-43-3` (déménagées le 2026-09-02).

        de la 355.8 les a rendus atteignables d'un coup — voir la mesure à jour plus bas ;
      - ~~**le Chosen Champion depuis la Champion Zone**~~ — **écrit (sous-tranche 5.1.4 de la
        task-19, 2026-08-19)**, et l'entrée disait vrai : c'était bien « même processus, autre zone
        d'origine », et rien d'autre ne manquait. `PlayCard::begin()` cherche la carte dans la main
        **puis** dans la Champion Zone (419.1.a, deux zones nommées et jamais une boucle sur toutes),
        l'offre balaie les deux dans le même ordre, et `ChainItem::$origin` porte la zone de départ
        (schéma **1.14**) — le champ que la reprise **relit** depuis la sous-tranche 5.1.5 pour
        rendre la carte d'où elle vient (358.5).

        **`RefusalCode::NotInHand` garde son nom et sa valeur** — vocabulaire fermé, miroité par le
        front — et cite désormais la 419.1.a. **Aucune des deux listes de corpus ne bouge** (24 et
        27) : elles mettent le corpus en main et la Champion Zone y est vide, ce qui est ce qui rend
        la mesure comparable. Mesuré : **295 unités Champion** au corpus, **8 cartes / 4 noms**
        exécutables (`Aphelios, Exalted` ×3, `Fiora, Worthy` ×2, `Hwei, Brooding Painter`,
        `Jinx, Rebel` ×2),
        et **2 decks sur 36** dont le Chosen Champion en fait partie — ni `Lux Proving Grounds` ni
        `Garen Proving Grounds`, d'où une remesure CPU vs CPU attendue à l'identique.

        **Le compte est de 6 cartes / 3 noms depuis le 2026-08-24** : les deux `Jinx, Rebel` sont
        sorties en retournant au refus (`#7b-remesure`), et les tests qui les nommaient prennent
        `Hwei, Brooding Painter` à leur place. Les deux listes de corpus, elles, ne bougent toujours
        pas **pour cette raison-là** — la Champion Zone y est vide.

        **Et de 7 cartes / 4 noms depuis le 2026-08-25** : `Garen, Rugged` (ogs-007-024) entre avec
        Assault et Shield (`#assault-shield-remesure`). Il est le premier Chosen Champion exécutable
        d'un deck de la paire de mesure, et c'est une des causes de ce que la remesure CPU vs CPU
        montre (`#duree-cpu-23`).

        **Puis de 5 cartes / 3 noms le même soir** (task-25) : les deux `Fiora, Worthy` sortent avec
        l'émetteur `became_mighty` (`#became-mighty-remesure`). C'est la seconde fois que ce compte
        **baisse**, et pour la même raison que la première — un déclencheur qui cesse d'être inerte
        rend sa carte au refus.

        **L'ORDRE est un aveu de plus et non une stratégie** : la main d'abord, donc
        `FirstPlayThenFirstMovePolicy` vide sa main avant de jouer son champion. Le nom en portait
        déjà trois, il en porte quatre.

        Restent dehors, et pour la raison du « *By default* » de la règle : le Trash d'`Immortal
        Phoenix` et la Facedown Zone d'une carte `[Hidden]` (811.1.d), qui ne s'ouvrent que par un
        texte de carte et avec leurs restrictions propres — `fromOrigin()` doit rester une liste de
        **deux** zones ;
      <a id="showdown-ne-se-refermait-pas"></a>
      **⚠️ CETTE FENÊTRE NE SE REFERMAIT PAS À L'ÉCRAN — défaut trouvé en partie réelle par Raulnet
      le 2026-08-24 (session 2 de la base de dev), corrigé le même jour.** Un humain déplace une
      unité sur un Battlefield contesté, le Showdown s'ouvre (323.13), il passe le Focus (347.2), le
      siège CPU passe à son tour (`pass_focus_always`) — et l'écran s'arrêtait là. La 348.2 n'était
      jamais jouée : ni le contrôle établi, ni le Conquer, ni le point.

      **Le moteur était juste, et la PROJECTION mentait.** `POST /advance` aurait fermé la fenêtre —
      `CombatProcess::outstanding()` rend `CombatTaskId::Close` dès que tout le monde a passé sur un
      Showdown sans Step, et `RiftboundAdvanceSession::advance()` la lit **avant** les tâches du
      tour. Mais `projection.advance` valait `false`, et le navigateur ne redemande un pas que si ce
      champ le dit (`loop.js` : « elle ne décide pas s'il reste un pas »). Il valait `false` parce
      que `advanceable()` **recopiait** la liste des sondes de `advance()` **sans celle du Combat**,
      et que les deux questions qui restaient ne pouvaient rien dire ici : `outstanding()` se tait
      tant qu'un Showdown existe (335), et `awaitedSeat()` rend `null` puisque la dernière passe a
      retiré Focus et Priority (348).

      **La duplication était le défaut de fond, et c'était la SECONDE fois** : les deux pas de Chain
      manquaient déjà à `advanceable()`, et le correctif de l'époque avait été de les y **recopier**
      — le docblock de la méthode le raconte encore. Il n'y a donc plus deux listes :
      `RiftboundAdvanceSession::engineStepIsOutstanding()` `#un-seul-lecteur` est la source unique
      (« reste-t-il un pas que le moteur ferait seul sur ce plateau ? »), `performEngineStep()`
      dispatche la même liste dans l'ordre du règlement, un désaccord entre les deux **lève**, et la
      projection n'ajoute que ce qui lui est propre — la 117 d'un siège CPU et « le siège attendu
      répondra-t-il tout seul ? », deux questions de `game_session_seats` et non de plateau.

      **Pourquoi rien ne l'avait attrapé, et c'est la leçon de recette** : les deux tests d'API de ce
      Showdown appelaient `POST /advance` **en rafale**, sans jamais consulter le champ que le
      navigateur consulte — les quatre pas revenaient, donc tout était vert. Le parcours Playwright,
      lui, s'arrêtait au clic : il vérifiait que la passe était **consignée**, pas que la fenêtre se
      **refermait**. Les deux sont corrigés dans le même commit — le test d'API lit désormais
      `projection.advance` avant chaque pas (`GameSessionShowdownTest`
      `#la-boucle-du-navigateur`), et le parcours attend que `data-state` repasse à `neutral`
      (`session-move.spec.js`).

      <a id="long-etait-vert-sur-un-gel"></a>
      **ET LE PARCOURS `@long` ÉTAIT VERT SUR UNE PARTIE GELÉE DEPUIS LE PREMIER JOUR — c'est la
      découverte la plus chère de la journée, et elle est MESURÉE.** Il boucle « tant qu'un bouton
      *Tour suivant* est offert » et conclut sur trois choses : le bouton a disparu, `awaiting` dit
      `none`, aucune règle citée. Or un Showdown gelé dit **exactement** ça — `awaitedSeat()` rend
      `null` puisque plus personne ne tient le Focus, donc la ligne d'attente affiche `none` sans
      règle et le bouton s'éteint. Une partie **arrêtée au milieu** se lit comme une partie
      **finie**, et la seule chose qui les distinguait était le `console.log` du nombre de relances,
      qu'un humain relit et qu'aucune assertion ne lit.

      Le « **45 relances, jusqu'à T46** » que la task-17 mesure et que le `CLAUDE.md` publie depuis
      le 2026-08-16 n'était donc **pas la fin d'une partie** : c'était le **point de gel**. Les deux
      moitiés de la mesure, prises le 2026-08-24 sur la même graine 4212, à un commit d'écart :

      | Graine 4212, CPU vs CPU | relances | tour | snapshots | `game_sessions.status` |
      |---|---|---|---|---|
      | avant le correctif | 45 | T46 | 474 | **`in_progress`** — jamais conclue |
      | après | **70** | **T71** | **953** | **`finished`**, `winner_index = 0` |
      | 2026-08-25, task-23 tranche 1 | **45** | **T46** | — | **`finished`** |

      **La troisième ligne RESSEMBLE à la première et n'a rien de commun avec elle**, et c'est
      exactement pourquoi l'assertion valait la peine : Assault et Shield font jouer sept cartes de
      plus au camp qui subissait, donc les parties CPU vs CPU sont deux fois plus courtes
      (`#duree-cpu-23`) et celle-ci se **termine** à T46 au lieu d'y geler. Sans
      `lifecycle === 'finished'`, ce retour au même nombre se serait lu comme une régression du
      correctif — ou pire, ne se serait pas lu du tout. Mesuré : 559,5 s pour ce parcours,
      `js-e2e-full` en 16 min 50 (52 verts). Le plafond du parcours garde ses quarante minutes : il
      protège d'un moteur qui tourne en rond, pas d'une partie qui dure.

      **C'est le seul chiffre de ce dépôt à avoir été publié faux**, et il l'a été parce que le
      parcours ne demandait jamais à la partie si elle était finie. Il le demande depuis :
      `lifecycle === 'finished'`, l'assertion qui aurait fait rougir la task-17 le jour même
      (`session-skeleton.spec.js`). Une partie CPU contre CPU s'arrête pour **deux** raisons — elle
      est gagnée, ou le moteur a perdu le fil — et un parcours qui ne les sépare pas ne prouve pas
      ce que son titre annonce.

      **Ce que le correctif coûte à la recette, mesuré et assumé** : la partie qui s'arrêtait après
      466 s en demande **1 106**, donc le plafond de ce parcours passe de quinze à quarante minutes
      (il garde son ratio, « un peu plus du double du mesuré ») et `make js-e2e-full` de ~15 min à
      **~27 min**. `make js-e2e` n'est pas touché d'une seconde : il exclut `@long`. Ce n'est pas
      une régression de performance — c'est le prix d'une partie qu'on joue enfin jusqu'au bout.

      **Et la mesure CPU vs CPU de `#duree-cpu-16` est à REPRENDRE**, ce qui n'est pas fait ici : les
      30 parties par paire ont été déroulées par le **vrai** chemin (`POST /advance` en boucle), donc
      sans jamais consulter `advanceable()` — leurs chiffres de longueur et d'issue sont indemnes du
      défaut. Mais elles n'ont jamais rien dit de ce qu'un **écran** en voyait, et c'est cet écart-là
      qui vient d'être payé.

### Le plateau v2, tranche par tranche — déménagé de `.agent/plateau.md`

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
(`src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action` cas 2) a enfin sa **voix**, un toast, ce que la 5.5 avait laissé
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

### Poser une carte, déplacer une unité, cliquer une cible — déménagé de `.agent/plateau.md`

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

### Le paiement a changé de LIGNE dans `session_decisions`, pas de nom — déménagé de `.agent/database.md`

**Le paiement a changé de LIGNE le 2026-08-17, pas de nom** (sous-tranche 5.1.1 de la task-19). La
politique de paiement — `most_runes_ready` pour le profil par défaut — répondait à la 444 sur un
item Pending, donc `kind = pay` ; un siège CPU **tape désormais ses runes avant de poser sa carte**
(444.2.c, 164.2), donc elle répond en Main Phase et ses lignes portent `kind = discretionary` avec
la règle du geste (429.2 pour un épuisement, 164.2.b pour un recyclage). Trois choses à ne pas lire
de travers :

- **la colonne dit toujours la même chose** — quelle politique a répondu — et `most_runes_ready`
  reste le nom de celle qui choisit *quelles runes*. Une mesure qui compte les décisions de paiement
  d'un siège doit désormais les chercher sur `decided_by` et non sur `kind` ;
- **`detail.paysFor` porte l'action de jeu que le tap paie**, ce qui est ce qui distingue une rune
  épuisée pour préparer un coup d'une rune épuisée pour rien (aucune politique ne fait la seconde,
  `FirstPlayThenFirstMovePolicy` `#sans-add`) ;
- **`kind = pay` n'a plus de producteur CPU**, et il en garde un humain : le genre
  `AwaitingKind::Pay` reste, la 444 attend toujours quelqu'un. La sous-tranche 5.1.3 (2026-08-18)
  l'a confirmé plutôt que fermé — elle a retiré les rangs `pay:{n}`, pas l'attente : les seules
  réponses sont désormais les `add:*` du contrôleur, et une ligne `kind = pay` est donc **toujours**
  un tap humain, ou une **reprise** (`unplay:`, 444.2.a) depuis la sous-tranche 5.1.5 (2026-08-19) —
  avec la règle du geste (429.2 / 164.2.b pour un tap, 444.2.a pour une reprise) et `decided_by` nul
  dans les deux cas. La reprise se lit à son `action_id` et à sa règle, jamais à son genre : c'est
  une réponse de plus à la même attente, pas une attente de plus. Son `detail` porte ce qu'aucun
  snapshot ne dirait — **d'où** la carte est revenue (`origin`, 419.1.a), **quelles runes** avec elle
  (`returned.readied` / `returned.takenBack`) et ce qui est parti avec (`undone`, 358.5) : l'état
  d'après une reprise est exactement l'état d'avant la pose, donc sans cette ligne rien ne dirait
  qu'une carte a été posée puis reprise ;
- **⚠️ ET LA PUCE CI-DESSUS A CESSÉ D'ÊTRE VRAIE LE 2026-08-29** (task-42, tranche 2) : `kind = pay`
  a **de nouveau** un producteur CPU, et pas parce qu'un siège se serait mis à activer. Le surcoût
  de `[Deflect]` (809.1.c) dépend d'une **cible** choisie à l'étape 2 du Process of Play alors que
  le paiement est l'étape 4, donc un siège qui tape avant d'annoncer ne peut **pas** le prévoir —
  et il achève son paiement par la 444.2.c, comme un humain depuis la 5.1.2.

  **Ce qui distingue une ligne CPU d'une ligne humaine reste `decided_by`**, et rien d'autre :
  `most_runes_ready` pour une machine, `null` pour un joueur. `action_id` est un `add:` des deux
  côtés, `rule` est celle du geste (429.2 / 164.2.b) des deux côtés, et le rang `pay:{n}` que la
  5.1.3 a retiré **n'est pas revenu** — la 5.1.3 n'est donc pas défaite : ce qui change est *qui*
  répond, jamais *par quoi*. `RiftboundAdvanceSession` `#il-tape-apres-aussi` ;

Une quatrième ligne s'y ajoute depuis la task-15, et elle répond à ce que les trois autres ne
peuvent pas :

| Table | Ce qu'elle dit |
|---|---|
| `session_decisions.detail.plan` | **quel** plan, et **quelle version** de ce plan (`{slug, version}`) |

`decided_by` nomme le critère, jamais le fichier ni sa version. Les deux sont nécessaires pour la
même raison que `controller` et `user_id` le sont : un critère se compare au playbook *courant*, ce
qui cesse d'être juste dès qu'une re-dérivation le déplace — et le bornage du ⚖️ n°1 en a déplacé
quatre sous des listes inchangées.

### Le contrat de projection, côté routing — déménagé de `.agent/routing.md`

**Il y avait un troisième champ, `legalActions`, et il a été RETIRÉ le 2026-08-20** (⚖️ Raulnet,
sous-tranche 5.5 de la task-19). La clef est **absente** de la réponse — ni `null`, ni `[]` : un `[]`
se lirait « rien n'est ouvert », ce qui est une réponse, et une réponse fausse la plupart du temps.
Un test l'affirme par son absence sur les deux sièges d'une même réponse.

**Le contrat qu'il portait n'a pas bougé d'un pouce**, seul son trajet a disparu :

- **le front n'a jamais dérivé aucune légalité, et il en dérive toujours zéro.** Il **compose**
  l'identifiant canonique du geste qu'il envoie — `declared:0,2` (117.1), `pass` (305),
  `add:exhaust:`/`add:recycle:` et leurs annulations (164.2), `play:{instance}[:{location}]`
  (353, 355.2.a), `unplay:{instance}` (444.2.a), `chain:pass_priority` (338.1.b) — à partir de ce
  qu'il dessine déjà. Il ne réimplémente aucune règle pour ça : une instance et une case ne sont
  pas une légalité ;
- **`POST /action` vérifie l'appartenance à l'offre**, exactement comme avant. Rien ne devient
  « accepté parce que bien formé », et le refus reste un `422` au code fermé (`action_not_offered`) ;
- **l'offre existe toujours côté moteur**, avec trois lecteurs : `unplayable` (qui a besoin de
  savoir ce qui EST offert pour poser son `null`), la validation ci-dessus, et les `alternatives`
  du journal — « parmi quoi ce siège a choisi » reste une question qu'une partie doit savoir
  répondre après coup.

**Le coût est nommé et accepté** : l'attente `target` (355.8) est la seule dont les identifiants ne
vivaient QUE dans ce champ — le rang d'une instruction n'est pas composable sans connaître
l'instruction pendante. Entre ce retrait et la tranche 7, un humain qui joue un sort à cible tombe
donc dans une attente à laquelle rien ne sait plus répondre ; le rollback la défait, les sièges CPU
sont indemnes, et la tranche 7 servira les candidates par **`awaiting.detail`**, la forme que le
`{energy, power}` du paiement a installée — jamais un retour de la liste globale.

**PAYÉ le 2026-08-22 (tranche 7a de la task-19, ⚖️ n°1 tranché par Raulnet la veille).** L'attente
`target` sert `detail` = `{stepIndex, source: {instanceId, cardId, name}, candidates: [{instanceId,
cardId, name, location}, …]}` — la carte qui demande, le rang de son instruction, et les objets
qu'on peut désigner. Quatre choses à ne pas défaire, et un test tient chacune :

- **aucune candidate ne porte d'`id`.** Le navigateur compose `target:{stepIndex}:{instance}` comme
  il compose `play:` et `move:`, et servir l'identifiant tout fait ramènerait la liste globale sous
  un autre nom, pour un seul genre d'attente ;
- **c'est une PROJECTION de l'offre, jamais une seconde énumération** : les candidates servies sont
  exactement celles contre lesquelles `POST /action` vérifie ;
- **rien ne fuit, et sans garde à écrire** : les cibles de la 355.9 sont des objets du Board (zone
  publique, 107.1.d) et l'item qui les demande attend sur la Chain, où le carton est posé face
  visible (328) ;
- **la doctrine du `detail` tient** — « ce que l'attente doit dire, jamais une façon d'y répondre » —
  parce qu'une cible **est** un objet que le joueur désigne (355.8) : l'énumérer ne décide rien à sa
  place, là où un rang de paiement était une combinaison de runes composée POUR lui.

**ET DEPUIS LE 2026-08-24, UNE TROISIÈME ATTENTE PORTE UN `detail` — la première qui se TAISE devant
un siège** (tranche 7b de la task-19, ⚖️ n°1 tranché par Raulnet le 2026-08-22). L'attente `choice`
(422.1.a — le contrôleur d'une résolution désigne une carte de sa main à défausser) sert
`detail` = `{stepIndex, remaining, source: {instanceId, cardId, name}, candidates: [{instanceId,
cardId, name}, …]}`. Quatre choses, et un test tient chacune :

- **la clef `detail` est ABSENTE pour le siège qui n'est pas attendu** — ni `null`, ni un objet
  vide. Les candidates sont la **main** du choisissant (108.7, 128) là où celles d'une cible sont
  des objets du Board, et la 422.1.a le dit mot pour mot : « *may use **Private Information** to do
  so* ». C'est le précédent exact de `seats[i].champion.unplayable` — trois formes, trois sens ;
- **ce que l'adversaire garde est l'attente elle-même** (`kind`, `seat`, `rule`), et c'est ce qu'il
  a le droit de savoir : « il doit défausser » est public, l'item résolvant sur la Chain où le
  carton est posé face visible (328) ;
- **`remaining` est la quatrième clef que la 355.8 n'a pas**, et la 422.5 l'impose — « *Discard X* »
  pose X questions successives, donc un écran qui ne le dirait pas ferait croire à la dernière à
  chaque fois. À l'inverse, une candidate **ne porte pas de `location`** : elles sont toutes dans la
  même zone, et une clef qui répéterait « hand » sur chaque ligne serait une seconde vérité ;
- **aucune candidate ne porte d'`id`**, comme pour une cible : le navigateur compose
  `choice:{stepIndex}:{instanceId}`, et `POST /action` vérifie l'appartenance à l'offre.

**ET DEUX CHAMPS DE PLUS DEPUIS LA TRANCHE 8 (2026-08-24), tous deux servis pour un LECTEUR qui
existe enfin.** Aucun des deux n'ajoute une attente ni un geste ; ce sont des faits que le front ne
pouvait pas composer.

**`seats[i].plan = {slug, version}`** (⚖️ n°1) — le plan que ce siège suit **aujourd'hui**, c'est-à-
dire ce que le dépôt dérive maintenant pour son deck. La clef est **ABSENTE** pour un siège humain
(il décide lui-même), pour un `behaviour` nommé (`keep`, `unplayable_first_turn` : on lui a donné un
ordre) et pour un deck sans playbook (10 listes du corpus sur 36). Un `plan: null` se lirait « ce
siège suit un plan qui n'a pas de nom », ce qui est faux dans les trois cas — même précédent que
`champion.unplayable`.

**Son unique lecteur est le tiroir de journal**, et c'est le premier que `detail.plan` ait jamais eu
(`.agent/plan-de-deck.md`, temps 3 du cycle du plan). Il rapproche la version qu'une décision a
**consignée** de celle que le dépôt **dérive**, et signale l'écart. Deux points à ne pas défaire :
il compare **l'égalité de deux chaînes servies** — aucun `.playbook.json` n'est lu par cette route,
aucune empreinte n'est recalculée —, et « le siège ne suit plus aucun plan » compte comme une
**dérive** et non comme une absence de question : c'est arrivé à quatre decks du corpus quand le
bornage du ⚖️ n°1 de la task-14 leur a retiré leur chaîne.

**`chain.items[].suspended`** (⚖️ n°2) — `null`, ou `{remaining}` pour l'item dont la résolution
s'est **arrêtée pour demander** (419.3, 422.1.a). Quatre choses, et un test tient chacune :

- **ce n'est pas un troisième statut.** La 329 n'en connaît que deux, et l'item concerné reste
  `finalized` : c'est un fait de la **vue**, dérivé de `Boardgame::suspendedResolution()`. Une
  surimpression qui n'afficherait que le statut dirait « finalisé » d'un item qui attend quelqu'un ;
- **la clef est TOUJOURS présente**, `null` compris — ici « il n'attend rien » et « la question ne se
  pose pas » sont la même chose, à l'inverse du `detail` de la 422.1.a, qui se **tait** par siège ;
- **il est servi aux DEUX sièges**, et c'est le ⚖️ n°1 de la 7b lu dans l'autre sens : « il doit
  défausser » est public (l'item résout sur la Chain, où le carton est posé face visible, 328),
  *ce qu'il tient* ne l'est pas. `remaining` l'est au même titre — le « *Discard X* » de la 422.5
  est imprimé sur la carte que tout le monde voit ;
- **il ne porte PAS le `stepIndex`.** C'est un numéro de pas interne, il ne répond à aucune question
  d'affichage, et il vit déjà dans `awaiting.detail`, servi au seul siège qui doit répondre.

**Et depuis le 2026-08-16, la MAIN du spectateur dit pourquoi le reste n'y est pas** (demande de
Raulnet, née de sa session 20 : « je ne peux pas jouer `Overzealous Fan` et rien ne me dit
pourquoi »). Chaque carte de `seats[i].hand` porte un `unplayable` : `null` quand le moteur l'offre,
sinon `{layer, reason, rule, detail}`. C'est la contrepartie exacte de la puce ci-dessus — une
**liste** ne dit jamais pourquoi quelque chose n'y figure pas, et le navigateur ne pouvait pas le
déduire sans relire le coût, l'artefact et la phase, c'est-à-dire sans réimplémenter les règles.

Quatre choses à ne pas défaire :

- **le vocabulaire est fermé et vient du moteur** (`UnplayableLayer`, `UnplayableReason`, et
  `EffectCompilationRefusal` pour la couche `not_executable`). Le client imprime l'identifiant, il
  ne le traduit pas et n'en compose aucune phrase. `unemitted_event (gains_defender_designation)`
  est le mot exact de `riftbound:effects:coverage` : un joueur qui le lit peut le chercher ;
- **la COUCHE dit ce qu'il faudrait pour débloquer**, et c'est l'autre moitié de la réponse :
  `not_executable` ne s'ouvrira pas pendant la partie, `not_payable` s'ouvre en préparant une rune,
  `no_legal_choice` dès qu'une unité arrive, `not_now` au pas suivant, et `restricted` quand
  l'**état de la source** change — jamais de lui-même (377.2.b, task-41). Les confondre enverrait
  attendre un tour qui ne changera rien ;
- **rien ne fuit, par construction** : les raisons sont attachées aux cartes décrites, et la
  projection ne décrit que la main du spectateur (108.7, 128). La main d'en face reste `null`, donc
  elle ne porte aucune raison — le masque tient par la structure, pas par une garde ;
- **le coût est celui de la main** : les raisons sortent du **même** passage que `legalActions`
  (l'offre est construite une fois par requête), et `RiftboundCardAstReader` mémorise par carte.
  Mesuré : 3 artefacts ouverts pour 3 cartes en main, 1 pour 1 hors du tour du spectateur.

**Et `seats[i].champion` est une carte DÉCRITE depuis le 2026-08-19** (⚖️ Raulnet, sous-tranche
5.1.4 de la task-19), là où il servait un identifiant de corpus nu. Le Chosen Champion se joue
depuis sa zone (419.1.a, 108.3.d), donc l'écran a besoin de ce qu'il a pour n'importe quelle carte
jouable — l'**instance** que l'action nommera, le nom, l'illustration, le coût. Il est servi pour
les **deux** sièges (108.3.e en fait de l'information publique) et vaut `null` quand la zone est
vide.

`unplayable` y suit une règle qui n'a pas d'équivalent ailleurs, et elle vaut d'être lue : la clef
est **posée** pour le siège qui regarde et **absente** pour l'autre. Trois formes, trois sens —
absente = « pas ta question », `null` = « le moteur l'offre », objet = « refusé, et voici pourquoi ».
Servir `unplayable: null` sur le champion d'en face affirmerait qu'on peut le jouer, alors que les
verdicts ne sont calculés que pour le spectateur. `legend`, lui, reste un identifiant de corpus :
une Legend ne se joue pas, et l'asymétrie est celle de la règle.

Son seul lecteur aujourd'hui est un `console.info` de la vue de jeu, au clic sur une carte non
offerte. C'est **assumé comme un outil de mise au point** : aucun pixel, aucune classe CSS. Le thème
n'a rien pour dire « voici pourquoi celle-ci est grise », et l'inventer dans `app.css` est ce que
`.agent/frontend.md` interdit — l'affichage est nommé et remontera au design.

`POST /api/sessions/{id}/action` prend `{seq, actionId}` et **rien d'autre** : le siège se déduit
de l'utilisateur authentifié — un siège que le client nommerait serait un siège dont il pourrait
mentir — et l'action est un identifiant que `state` a listé. `seq` périmé → `409`, ce qui tue le

### Le lecteur du temps 3 du cycle du plan — déménagé de `.agent/plan-de-deck.md`

et quelle **version** de ce plan — l'a fait décider, à côté des cartes qu'elle a écartées.
L'écart entre le plan dérivé et ce qui a été joué est donc observable ; ce qui manquait était
**le lecteur**, c'est-à-dire la requête ou l'écran qui rapproche `detail.plan` du playbook
courant et chiffre la dérive. Un écart documenté **rouvre l'étude** ; on ne retouche jamais
un résultat pour qu'il colle.

**LE LECTEUR EXISTE DEPUIS LE 2026-08-24** — tranche 8 de la task-19, ⚖️ n°1. C'est bien le
tiroir de journal de la vue de partie, celui que le paragraphe suivant nommait « nommé et non
rendu », et il lit exactement ce qui était demandé : « a écarté 2, sous le plan *X* version
*V* », plus un avertissement quand cette version n'est plus celle du dépôt.

**Ce qui manquait n'était pas l'écran mais la SECONDE moitié de la comparaison.** `detail.plan`
dit ce qui a décidé ; il fallait ce que le dépôt **dérive aujourd'hui**, et le journal ne
pouvait pas le fournir — il est Core, il ne traverse aucun plugin, et « quelle version ce deck
dérive maintenant » demande de lire un fichier que seul le plugin connaît. C'est la
**projection** qui le sert désormais (`seats[i].plan = {slug, version}`,
`RiftboundSeatPlanView`), et le tiroir compare **l'égalité de deux chaînes servies** : une
composition, jamais une dérivation. Il ne lit aucun `.playbook.json` et ne recalcule aucune
empreinte.

**Trois issues et non deux**, parce que deux mentiraient : `aligned`, `drifted` — versions
différentes, plans différents, **ou** siège qui ne suit plus aucun plan (le cas des quatre
decks que le bornage du ⚖️ n°1 a déplacés sous des listes inchangées) — et `unknown`, quand
une version manque : un playbook antérieur à la task-15 n'a pas d'empreinte, et affirmer un
écart entre une absence et une chaîne serait inventer une mesure.

**Ce qui reste à faire de cette entrée**, et qui n'est plus un écran : la boucle en
**simulation** pour le reste du plan à mesure que le moteur sait jouer plus de cartes, et une
mesure agrégée de la dérive sur le corpus — le tiroir montre une partie à la fois, ce qui est
ce qu'un outil de mise au point doit faire et pas ce qu'une étude demande.

**Le champ `RiftboundSeatPlanView` répond à « que dérive le dépôt » et jamais à « qui a
décidé »**, et la nuance est écrite dans son docblock : les deux réponses peuvent différer —
un playbook dont le critère ne se construit plus laisse le siège se replier (`decided_by` le
dit) alors que le fichier existe toujours. Les confondre ferait de la dérive du plan une
question qu'on ne pourrait plus poser.

### Les têtes d'attente `pay` et `choice`, et `events[]` résolu en n'existant pas — déménagé de `.agent/moteur.md`

- [x] `pay` (444) — **producteur écrit par la task-03.** Quand le Rune Pool ne couvre pas le Total
      Cost, la carte reste un **Pending Chain Item**, l'état est Closed (354.1) et son contrôleur
      doit le payer. C'est une Decision Request et **pas** une fenêtre : personne d'autre ne peut
      agir, et le siège attendu l'est par un DEVOIR (337.1) et non par Priority, que personne ne
      détient pendant une finalisation (312.1.b). Quand le pool couvre, le moteur paie **sans
      insérer de pas** — il n'y a rien à demander.

- [x] `choice` (**422.1.a**, la 383.3.b et la 355.3 — trois questions sous un genre, séparées par
      l'identifiant) — **producteur écrit par la tranche 7b de la
      task-19** (2026-08-24), et c'est la première attente de ce moteur posée **pendant** une
      résolution plutôt qu'avant.

- [x] `events[]` dans la réponse d'action — **résolu en n'existant pas.** `POST /advance` fait un
      pas et un seul, et chaque pas écrit son propre snapshot : la suite des états d'une partie
      *est* le flux que l'écran anime et que le replay rejouera. Il n'y a donc pas de seconde
      structure à écrire, ce qui était exactement la crainte. Le client redemande un pas tant qu'il
      en revient un — il donne le rythme, jamais la décision.

      Battlefield, qui n'étaient rendues nulle part (`docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md#poser-une-carte`). Rien
      d'autre ne pouvait les servir — `projection` **ne décrit pas les battlefields du tout** —, et

### Pourquoi une carte est grise, la colonne d'outils, la modale sans fondu et la rangée des runes — déménagé de `.agent/plateau.md`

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

### Les deux champs que la projection sert, tels que `.agent/routing.md` les énonçait — déménagé

  task-40, tranche 2b), chaque attente citant sa règle.
  Un `kind` inconnu du front est une erreur bruyante, jamais un repli sur « lecture seule ». Son
  `detail` porte ce que l'attente doit dire — le reste-à-payer de la 444 (`{energy, power}`), et
  depuis la tranche 7a la question de la 355.8 (`{stepIndex, source, candidates}`) — et jamais une
  façon d'y répondre : voir plus bas pourquoi énumérer des objets à **désigner** n'en est pas une ;
- **`unplayable`** par carte de la main — `null` quand le moteur l'offre, sinon `{layer, reason,
  rule, detail}` : voir la section qui suit, qui n'est plus une contrepartie mais **l'autre
  moitié** de la réponse.

### Depuis `.agent/routing.md` (task-152, 2026-09-24) — ce que l'ADR 0036 ne touche pas

**Décision Raulnet du 2026-08-16**, et c'est un revirement daté :
[ADR 0036](../docs/adr/0036-tout-le-bloc-session-demande-un-compte.md). Ce qu'elle ne touche pas —
et c'est ce qui la garde petite :
- **le masquage par siège est inchangé.** Un compte connecté qui ne tient aucun siège voit
  exactement ce qu'un spectateur voyait — le siège seul donne une main (108.7, 128) ;
- **`state` reste servi brut à côté de `projection`**
  ([ADR 0012](../docs/adr/0012-state-reste-servi-tel-quel.md)) ;
- **`/sessions` liste TOUT**, y compris les parties des autres comptes et celles de
  `{jeu}:game:init` qui n'ont pas de joueur. Le filtre `?user=` est un **critère**, jamais une
  garde — les cacher ferait de la liste une vue partielle sans le dire ;
- **les règles de siège des écritures ne bougent pas.** La frontière entre lire et écrire a changé
  de place : elle n'est plus dans l'authentification, elle est dans le **siège** ;
- **`/rules`, `/decks`, `/cards` et `/api/rules/…` restent publics.**

**La création demandait déjà un compte, et sa raison n'a jamais été la protection d'une écriture** :
un siège humain *est* un compte (`game_session_seats.user_id`), donc une partie créée par un anonyme
aurait un joueur que rien ne nomme. Elle a maintenant de la compagnie, et le refus garde ses **deux
formes** — c'est la seule chose à retenir en ajoutant une route ici :
