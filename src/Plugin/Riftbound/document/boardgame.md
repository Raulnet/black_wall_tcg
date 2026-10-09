# Plateau Riftbound — 1v1 Duel

Le plateau est **symétrique par rotation de 180°** : le côté du joueur 2 est exactement
celui du joueur 1 retourné, donc l'ordre des zones s'inverse aussi de gauche à droite.

Un joueur occupe un **BoardPlayer** de **deux niveaux**, et cette structure à deux étages
est la contrainte de base — elle ne se replie pas en une rangée :

- **niveau 1** — `TRASH` · `RUNES` · `DECK RUNES`
- **niveau 2** — `MAIN DECK` · `BASE` · `LEGEND` · `CHAMPION`

Entre les deux BoardPlayer, la bande partagée des champs de bataille. `BATTLEFIELD 3` est
**optionnel** (tracé en pointillés) : masqué par défaut, affiché seulement quand la partie
en compte un troisième.

## Deux gabarits, et rien d'autre

Toute case du plateau est de l'un des deux types suivants. C'est cette dichotomie qui rend
le cadre 16/9 tenable : les cases `5/7` sont pilotées par la **hauteur**, les cases `*`
absorbent la **largeur** qui reste. Aucune case n'a de largeur écrite en dur, donc rien
n'est jamais en boîte à lettres.

| Marque | Type | Comportement |
|---|---|---|
| `5/7` | **porte-carte** | Conteneur au ratio d'une carte (5 de large pour 7 de haut). Il porte le ratio, la carte le remplit. Une pile n'affiche que sa carte du dessus. |
| `*` | **zone extensible** | Prend l'espace restant sur sa rangée. Contenu variable, disposé en flux. |

Le plateau entier est au ratio **16/9**.

## Piste de score : un seul `8`, au centre

Les deux `8` n'en font plus qu'un. Une seule case terminale, à mi-hauteur exacte du
plateau, au niveau de la bande des champs de bataille : atteindre cette case est la
condition de fin de partie, elle n'appartient donc à personne.

Trois précisions que le règlement impose et que le dessin doit supporter :

- **La case vaut « ≥ Victory Score », pas « = 8 ».** Les points peuvent dépasser le seuil
  (194.2 : `points greater than or equal to`, et 432.3.a décrit un joueur qu'on fait
  dépasser). La case est donc un plafond d'affichage, pas une valeur.
- **Elle peut être atteinte par les deux joueurs à la fois.** 194.2 exige d'avoir le seuil
  **et plus de points que tout adversaire** ; 194.2.a prévoit nommément le cas où plusieurs
  joueurs dépassent le seuil et départage par le nombre de points ; **194.2.b** conclut que, à
  égalité, « *play continues until one player has more points in a cleanup* ». Deux joueurs à 8
  ne gagnent donc ni l'un ni l'autre et la partie continue. Une case terminale qui ne saurait
  décrire qu'un vainqueur serait un contresens de règle.
- **8 est un défaut, pas une constante.** 194.3 le pose, 194.3.a le laisse altérer, et
  chaque mode le redéclare (487.3, 488.3, 489.3, 490.3 — tous à 8). La longueur de la piste
  est un paramètre du mode.

**Écart avec le thème livré, à ne pas résoudre en silence.** `docs/getdesign.md` §12.9 et la
section 27 de `public/css/theme-neon-rift.css` décrivent désormais une case terminale
**mono-couleur** — `.is-won-p1` / `.is-won-p2`, exclusifs, plus le mot « FIN » — au motif que
« le second ne l'atteindra jamais ». 194.2.b dit le contraire, et c'est la règle qui tranche :
il manque un **troisième état, contesté**, que le vocabulaire livré ne porte pas. Le thème ne
s'édite pas pour l'occasion (`.agent/frontend.md` : il est resynchronisé tel quel depuis la
source hors dépôt, toute retouche y serait perdue sans trace) ; l'état manquant se traite à
l'étape 13qui du plan §18, et d'ici là le manque est écrit des deux côtés plutôt que masqué.

## Schéma

```
                                     ── JOUEUR 2 ──
┌───┐ ┌────────────┬──────────────────────────────────┬────────────┐
│   │ │            │                                  │    DECK    │
│   │ │   TRASH    │              RUNES               │   RUNES    │
│   │ │    5/7     │                *                 │    5/7     │
│ 0 │ └────────────┴──────────────────────────────────┴────────────┘
│ 1 │ ┌────────────┬─────────────────────┬────────────┬────────────┐
│ 2 │ │            │                     │            │            │
│ 3 │ │ MAIN DECK  │    BASE JOUEUR 2    │   LEGEND   │  CHAMPION  │
│ 4 │ │    5/7     │          *          │    5/7     │    5/7     │
│ 5 │ └────────────┴─────────────────────┴────────────┴────────────┘
│ 6 │ ┌────────────────────┬┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┬────────────────────┐
│ 7 │ │                    ┆   (optionnel)    ┆                    │
╞═══╡ │      Units J2      ┆     Units J2     ┆      Units J2      │
║ 8 ║ │   BATTLEFIELD 1    ┆  BATTLEFIELD 3   ┆   BATTLEFIELD 2    │
╞═══╡ │      Units J1      ┆     Units J1     ┆      Units J1      │
│ 7 │ │         *          ┆        *         ┆         *          │
│ 6 │ └────────────────────┴┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┄┴────────────────────┘
│ 5 │ ┌────────────┬────────────┬─────────────────────┬────────────┐
│ 4 │ │            │            │                     │            │
│ 3 │ │  CHAMPION  │   LEGEND   │    BASE JOUEUR 1    │ MAIN DECK  │
│ 2 │ │    5/7     │    5/7     │          *          │    5/7     │
│ 1 │ └────────────┴────────────┴─────────────────────┴────────────┘
│ 0 │ ┌────────────┬──────────────────────────────────┬────────────┐
│   │ │    DECK    │                                  │            │
│   │ │   RUNES    │              RUNES               │   TRASH    │
│   │ │    5/7     │                *                 │    5/7     │
└───┘ └────────────┴──────────────────────────────────┴────────────┘
                                     ── JOUEUR 1 ──
   ▲
   piste de score commune : 0 → 7 par joueur, puis la case ║ 8 ║ partagée
```

La case `║ 8 ║` tombe sur la ligne du libellé `BATTLEFIELD`, et ce n'est pas un
ajustement : le centre de la piste et le centre de la bande partagée sont le même point,
par symétrie. C'est le contrôle visuel qui dit que le plateau est bien monté.

## Grille

Le seul paramètre libre est la hauteur de carte `Hc`. Tout le reste en découle.

- **Rangées** : `Hc Hc 1fr 1fr Hc Hc` — les deux niveaux de chaque BoardPlayer sont au
  gabarit carte, les deux bandes d'unités se partagent ce qui reste.
- **Niveau 1** : `Hc·5/7 · 1fr · Hc·5/7`
- **Niveau 2** : `Hc·5/7 · 1fr · Hc·5/7 · Hc·5/7`
- **Champs de bataille** : `1fr 1fr 1fr`, la troisième colonne retirée quand elle n'est pas
  en jeu — les deux autres se réétalent seules, aucune largeur à recalculer.

Valeurs à la référence 900 de haut (gouttière 8, marge 8, rail 56) :

| Élément | Largeur | Hauteur |
|---|---|---|
| Plateau | 1600 | 900 |
| Rail de score | 56 | 884 (17 cases de ~50) |
| Aire de jeu | 1520 | 884 |
| Porte-carte `5/7` | **100** | **140** |
| Carte Battlefield `7/5` | **140** | **100** |
| Bande haute (amputée par la carte) | 353 (3 en jeu) · 608 (2) | 142 |
| Bande basse (largeur entière) | 483 (3 en jeu) · 738 (2) | 142 |
| `RUNES` | 1304 | 140 |
| `BASE` | 1196 | 140 |
| `BATTLEFIELD` (3 en jeu) | 501 | 284 |
| `BATTLEFIELD` (2 en jeu) | 756 | 284 |

Une bande d'unités fait 142 pour une carte de 140 : les unités sont au **même gabarit que
les piles**, il n'y a qu'une taille de carte sur tout le plateau.

**Conséquence à trancher avant de coder** : à 108 de pas (carte + gouttière), une gouttière
de retrait de chaque côté de la bande — sans elle une unité se lirait comme débordant sur le
champ de bataille voisin — et la carte Battlefield qui prend 140 en haut, un champ de
bataille tient **3 unités en bande haute et 4 en bande basse** avec trois champs en jeu,
**5 et 6** avec deux. `BASE` en tient 11. Si un côté doit en montrer davantage, c'est `Hc`
qui baisse, ou les unités qui se chevauchent en éventail — pas la grille qui change.

### La carte Battlefield est en 7/5, et c'est la même échelle

Un Battlefield est une carte, en format **paysage natif** — les visuels du corpus sont en
488 × 349, soit 7/5 à 0,1 % près. Ce n'est donc pas une carte portrait couchée, et le
porte-carte 5/7 ne lui convient pas.

Elle est dimensionnée par son **petit** côté à la largeur d'une carte portrait, ce qui met
son grand côté à la hauteur d'une carte portrait : **135,5 × 96,8 contre 96,8 × 135,5** pour
une carte ordinaire, mesuré. Une seule échelle de carte sur tout le plateau, quelle que soit
l'orientation — c'est ce qui permet à une rune couchée (416.1.a) et à un Battlefield d'avoir
exactement la même empreinte sans qu'on ait rien à accorder.

Elle occupe le bout extérieur de sa moitié de plateau — **première carte pour
`BATTLEFIELD 1`, dernière pour `BATTLEFIELD 2`** — de sorte que les deux soient symétriques
par rapport au centre. `BATTLEFIELD 3` est au milieu, aucun de ses bouts n'y est
« l'extérieur » : il prend la sienne **en premier** comme BF1, par convention et non par
déduction.

Elle remplace la pastille de libellé sur les trois : la carte nomme le lieu, un numéro
inventé n'y ajoutait rien.

#### Alignée en haut, pas centrée sur la médiane

Le centrage disait mieux ce qu'est un Battlefield — une **Location partagée** (107.2.b) qui
n'appartient à aucun des deux joueurs — mais il réservait toute la hauteur de la case pour
une carte qui n'en traversait que le tiers : la bande basse restait amputée sans rien y
gagner. Rangée en haut, la carte ne coûte plus qu'à la bande haute et **la bande basse
récupère la largeur entière** : 353 contre 483, mesuré.

Le prix est une **asymétrie**, et c'est le seul endroit du plateau où les deux moitiés ne
sont plus l'image l'une de l'autre : sur un même champ de bataille, le siège du haut a
**3 places** et celui du bas **4**. C'est toujours le même siège qui paie. La recentrer les
remettrait à 3 chacun — l'arbitrage est place contre symétrie, et il a été tranché en faveur
de la place.

**Une rune est une carte, et se dessine comme telle** — même porte-carte 5/7 que le reste.
La réduire à une pastille de domaine était une invention de maquette : rien dans le jeu ne
fait d'une rune un jeton. `RUNES` en tient donc **12**, au même pas de 108 que partout.

Son état, lui, coûte de la place. Une rune peut arriver **exhausted** (431.2), et *ready* est
défini comme « rotate the card 90 degrees opposite of Exhausting » (416.1.a) : une rune
épuisée est **couchée**, pas grisée. Elle occupe alors 140 de large au lieu de 100 — soit 40
de plus, et une place perdue toutes les trois runes couchées. C'est la seule zone du plateau
dont la capacité dépend de l'état de son contenu, et c'est une conséquence de règle, pas un
choix de rendu.

**Au-delà de la capacité, les cartes se chevauchent** — chacune par-dessus la précédente, le
pas devenant négatif juste assez pour que la ligne tienne. Le chevauchement est borné à 60 %
de la carte : en deçà, une ligne ne dit plus ce qu'elle contient. C'est la seule réponse au
débordement qui ne redimensionne rien d'autre : réduire `Hc` pour caser une carte de plus
déplacerait tout le plateau, et un défilement dans une zone de jeu cacherait de
l'information publique (107.1.d).

**`RUNES` et `BASE` ont le même problème, donc le même mécanisme.** Ni l'une ni l'autre n'a
de plafond — rien ne limite les permanents qu'un joueur contrôle — et les 11 ou 12 places du
tableau ci-dessus ne sont pas des capacités mais le point où le chevauchement commence. Deux
calculs séparés auraient divergé au premier ajustement.

### Les cartes partent du côté extérieur de leur joueur

La rotation de 180° ne s'arrête pas aux cases : elle vaut aussi pour ce qu'elles contiennent.
Dans une zone `*`, les cartes s'alignent du côté **extérieur** du joueur — J2 depuis la
gauche, J1 depuis la droite — et l'étiquette de zone comme le compteur vont au bout opposé,
celui qui reste vide le plus longtemps. Deux zones `*` remplies depuis le même bord
donneraient deux moitiés qui ne sont plus l'image l'une de l'autre, et l'étiquette d'une des
deux se ferait recouvrir dès la première carte.

## Zones, par joueur

| Zone | `ZoneId` | Gabarit | Rôle |
|---|---|---|---|
| `MAIN DECK` | `main_deck` | `5/7` | Pioche principale, face cachée (108.4) |
| `DECK RUNES` | `rune_deck` | `5/7` | Pioche de runes, distincte du deck principal (108.5) |
| `RUNES` | `base` | `*` | Runes en jeu — **voir l'avertissement ci-dessous** |
| `BASE` | `base` | `*` | Permanents contrôlés par le joueur (107.1) |
| `CHAMPION` | `champion_zone` | `5/7` | Le champion choisi au départ (108.3) |
| `LEGEND` | `legend_zone` | `5/7` | La légende champion (107.4) |
| `TRASH` | `trash` | `5/7` | Défausse (108.2) |

### `RUNES` et `BASE` sont une seule zone dessinée en deux

Rule 107.1.c : « **Permanents and Runes** controlled by a player reside in that player's
**Base.** » Il n'y a donc pas de zone « runes en jeu » dans le règlement, et pas de valeur
correspondante dans `ZoneId` — les deux cases `*` d'un BoardPlayer sont **deux aires de
rendu de la même zone `base`**, séparées parce que ressources et permanents ne se lisent
pas ensemble, pas parce que le jeu les sépare.

À tenir : le template ne doit pas inventer un `ZoneId::Runes`, et un effet qui déplace une
carte « vers la Base » peut atterrir visuellement dans l'une ou l'autre aire selon qu'il
s'agit d'une rune. C'est une règle de rendu, pas une règle de jeu.

## Zones partagées

| Zone | `ZoneId` | Gabarit | Rôle |
|---|---|---|---|
| `BATTLEFIELD 1` / `BATTLEFIELD 2` | `battlefield` | `*` + une carte `7/5` | Champs de bataille contestés, unités des deux joueurs de part et d'autre, la carte du lieu au bout extérieur |
| `BATTLEFIELD 3` | `battlefield` | `*` + une carte `7/5` | **Optionnel**, masqué tant qu'il n'est pas en jeu ; sa carte est en premier comme BF1 |
| (le conteneur) | `battlefield_zone` | — | Héberge les champs de bataille (107.2.a) |
| Piste de score | — | fixe | Commune, 0 → 7 par joueur, case terminale partagée |

## Ce que ce plateau ne montre pas

Quatre valeurs de `ZoneId` n'ont **aucune case** ici, et l'omission doit rester visible tant
qu'elle n'est pas décidée :

| `ZoneId` | Pourquoi rien n'est tracé |
|---|---|
| `hand` | La main est privée (108.7, 128) : elle appartient à l'interface du joueur, pas au plateau partagé. Le shell actuel la rend déjà à part. |
| `chain` | Zone hors plateau (108.1), transitoire pendant la résolution — demande un traitement en surimpression, pas une case. |
| `facedown_zone` | Une sous-zone **par champ de bataille** (107.3.a), occupation maximale 1 : c'est un emplacement dans la case `BATTLEFIELD`, pas une case du plateau. La carte du lieu occupe désormais le bout extérieur, donc ce qui reste à lui donner, c'est de la place prise aux unités. |
| `banishment` | Zone hors plateau (108.6), rarement consultée — candidate à un tiroir plutôt qu'à une case permanente. |

`board` n'est pas une zone où une carte se trouve : c'est l'agrégat « sur le plateau »
(rule 107), et il n'a par construction rien à dessiner.

**Les bandes d'unités n'ont pas le mécanisme de chevauchement** des zones `*`, alors qu'elles
ont exactement le même problème — et la carte Battlefield vient de leur retirer une place. Il
leur manque aussi le sens de remplissage : rien ne dit encore de quel bout une unité arrive
sur un champ de bataille, là où les zones `*` l'ont tranché.

**Le Rune Pool n'a pas de case non plus, et celui-là manque vraiment.** Ce n'est pas une
zone (rien n'y « réside »), c'est le réservoir d'Energy et de Power qu'un joueur dépense
(166.2) et qui se vide à chaque Cleanup (316.3). Il n'apparaît nulle part sur ce plateau,
alors qu'un joueur doit le lire pour savoir ce qu'il peut jouer — et les runes couchées de
la zone `RUNES` n'en sont que la trace, pas la valeur. Il lui faudra un afficheur, à côté
du BoardPlayer plutôt que dedans : ce n'est pas une case de carte.