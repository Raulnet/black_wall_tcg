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
| 2 | Le **Mulligan** (117) — l'hôte `[data-mulligan]` et sa décision | |
| 3 | **Passer / finir le tour** — un seul geste (305) | |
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
