# Task 19 — Plateau V2 : le JS rend et envoie un geste, il ne décide rien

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
> lecture de `legalActions` — le champ est encore servi par le back, il sera retiré à la tranche 5,
> et le nouveau front **ne le lit pas, jamais**. Toute question vient du back
> (`projection.awaiting`), toute erreur vient du back (`422` + `RefusalCode` + règle), et le front
> l'affiche.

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
| 4 | **Taper une rune** (164.2) — épuiser, recycler, reprendre | |
| 5 | **PLAY** — poser une carte en Main Phase et dans la fenêtre de Réactions, passer la Priority. **Chantier moteur + contrat, ⚖️ à poser AVANT** : `legalActions` retiré, `pay:N` supprimé, l'attente `pay` devient « tape tes runes ». | |
| 6 | **Move / Combat / Showdown** (144, 341-348, 461-466) | |
| 7 | **Cibler** (355.8) | |
| 8 | **Journal, Trash, retour arrière, Chain** | |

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
  `.agent/roadmap.md` porte déjà, et la poser ici demanderait de lire `legalActions`. Les deux
  mains n'en souffrent pas — elles sont hors de `.rb-bd`, ce que la roadmap nomme aussi.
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
