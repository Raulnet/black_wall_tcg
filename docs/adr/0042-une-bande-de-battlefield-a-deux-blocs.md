# ADR 0042 — Une bande de Battlefield a DEUX blocs — « Garnison » et « BF + HiddingZone »

**Date** : 2026-08-29
**Statut** : acceptée
**Décideur** : Raulnet
**Task** : `aucun dossier de task — décision de plateau`

## Contexte

La 107.3.a associe à CHAQUE Battlefield une Facedown Zone, et il n'existait aucun endroit où la poser.

## Décision

La carte du lieu devient la tête d'une COLONNE qui traverse les deux rangées, avec la HiddingZone empilée dessous.

## Conséquences

- C'est un HÔTE : la zone est servie vide et rien ne peut la remplir — ni la 811.1.c (aucun handler), ni la projection (aucun champ).
- La règle d'affichage est tranchée d'avance : une HZ occupée montre le dos OFFICIEL par une `<img>`, jamais l'art (107.3.f) et jamais le dos CSS des pioches.
- Aucun identifiant ne bouge, et le gabarit non plus à une balise près.
- ⚠️ Le thème CONTREDIT trois de ses propres déclarations une fois la HZ nichée — dont un placement par sélecteurs descendants dont le défaut ne se voyait que d'un seul côté.

## Corps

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

## Origine

`.agent/plateau.md` (lignes 615–686), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
