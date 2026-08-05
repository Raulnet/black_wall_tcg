# Les KPI de permission — `RiftboundPermissionKpi`

> Famille de KPI de l'analyse de deck Riftbound. Voir
> [`README.md`](README.md) pour le modèle de jeu et les paramètres,
> [`../../../../../docs/DECK_ANALYSE.md`](../../../../../docs/DECK_ANALYSE.md) pour la couche générique.

Les KPI qui lisent une **permission** plutôt qu'une pile. Toutes les autres familles
posent la même question sous des formes différentes : qu'est-ce que j'aurai pioché, et
puis-je le payer. Celles-ci posent une question que les règles tranchent **avant** qu'une
carte soit tirée.

| # | Méthode | Ce qu'elle répond |
|---|---|---|
| 20 | `interactionSpeed` | **Quand** puis-je agir — et notamment pendant le tour adverse |
| 22 | `legendProfile` | Ce que le deck a le **droit** de contenir, et ce qu'il a **toujours** |
| 25 | `legality` | Ce que le deck **n'a pas le droit** de jouer |

**Le lien n'est pas une commodité de rangement, il est dans le règlement.** Les règles 806.1.a
et 813.1.a énumèrent toutes deux « Cards, Rune Abilities, **Legend Abilities** or Permanent
Abilities » comme les endroits où vit un mot-clé permissif — et le Legend de Shen dans le
corpus est littéralement une ability `[Action]`. Les deux sujets sont dans la même phrase.

Une famille à part plutôt que deux méthodes de plus sur `RiftboundResourceKpi` : cette
classe est au plafond de `.agent/conventions.md`, la même raison qui avait fait sortir
[`kpi-board.md`](kpi-board.md). Les mots-clés permissifs restants du corpus — Quick-Draw
(819), Ambush (822) — atterriront ici quand ils seront modélisés.

<a id="kpi-20"></a>
## KPI 20 — le tour adverse existe

Aucun autre KPI ne sait qu'un tour appartient à quelqu'un. Le [KPI 10](kpi-resources.md#kpi-10)
demande si une carte est payable au tour T, la famille pioche si elle a été vue : les deux
répondent pour un joueur qui agit **à son tour**, et c'était le seul mode du modèle. Or
**146 cartes du corpus impriment** un mot-clé permissif (80 `[Action]`, 66 `[Reaction]`) et
**55 de plus le portent sur une ability**, et un deck qui n'en tient aucun ne peut répondre à
un sort, jamais, à aucun prix.

Trois comptes, et la séparation compte :

| Champ | Fenêtre |
|---|---|
| `reactionCopies` | `[Reaction]` — jouable pendant tout **Closed State**, sur le tour de n'importe qui (813.1.c.1) |
| `actionCopies` | `[Action]` seul — jouable pendant les **Showdowns** uniquement (806.1.c.1) |
| `abilityOpenCopies` | La permission est sur **l'ability**, pas sur la carte (806.1.a) |

La règle 813.1.b fait de Reaction un sur-ensemble d'Action : une carte portant les deux est
comptée **une fois**, sous la permission la plus large. `abilityOpenCopies` est à part parce
que ce n'est pas de l'interaction en main — il faut que le permanent soit déjà sur le plateau.

### `payable` est une borne haute, et c'est assumé

Répondre au tour adverse demande que les runes soient encore **prêtes**. Un joueur qui a
dépensé son propre tour n'a plus rien pour répondre. Garder des runes ouvertes est une
décision, et cette couche n'en prend jamais — la même ligne que trace le
[KPI 18](kpi-board.md#kpi-18) quand il refuse de choisir un plateau. `payable` se lit donc
« le deck *aurait pu* répondre », pas « il a répondu ».

La couleur est laissée de côté pour la raison qui la laisse de côté au [KPI 9](kpi-draw.md#kpi-9) :
c'est une question sur un **ensemble** de cartes, et un ensemble n'a pas un domaine unique à
confronter au rune deck. Le [KPI 10](kpi-resources.md#kpi-10) répond couleur par carte ; les deux
se lisent ensemble.

### Ce que ça donne sur le corpus

<!-- remeasure: interactionSpeed | deck=0 | openCopies=1 | openShare=2 | reactionCopies=3 | cheapestCost=4 | meanCost=5 | byTurn.1.inHand=6 | byTurn.1.payable=7 -->
| Deck | Copies ouvertes | Part | `[Reaction]` | Coût min | Coût moyen | T1 en main | T1 payable |
|---|---|---|---|---|---|---|---|
| Lux Infinite Combo | 12 | 0,308 | 11 | 1 | 1,25 | 0,860 | **0,860** |
| Annie Proving Grounds | 14 | 0,359 | 5 | 1 | 2,21 | 0,908 | 0,829 |
| **Lux Proving Grounds** | 14 | 0,359 | 6 | 1 | **4,36** | 0,908 | **0,345** |
| Garen Proving Grounds | 11 | 0,282 | 3 | 2 | 3,91 | 0,829 | 0,345 |
| Viktor Champion Deck | 13 | 0,333 | 8 | 1 | 2,77 | 0,886 | 0,588 |
| Shen Champion Deck | 5 | 0,128 | 5 | 2 | 2,20 | 0,517 | 0,436 |
| **Zed Champion Deck** | 4 | 0,103 | **0** | **3** | 3,00 | 0,436 | **0,000** |
| Vi Champion Deck | 3 | 0,077 | 1 | 1 | 1,33 | 0,345 | 0,345 |

**Les deux colonnes de droite sont le résultat qui justifie la séparation des lectures.** Le
classement change complètement entre elles :

- **Lux Proving Grounds** tient autant d'interaction qu'Annie — 14 copies, 0,908 d'en avoir une
  au T1 — et n'en paie qu'un tiers, parce que son coût moyen est de **4,36 runes** pour les
  2 du premier tour. Le plus gros écart du corpus, et il est invisible à une lecture « en
  main » ;
- **Zed** est le cas extrême : 4 copies ouvertes et **aucune payable au T1**, la moins chère
  coûtant 3 runes. Une lecture « en main » seule aurait annoncé 0,436, soit une fois sur deux,
  pour un deck qui ne peut structurellement rien faire ;
- à l'inverse **Lux Infinite Combo** ne perd rien du tout : 12 copies à 1,25 de coût moyen,
  toutes payables dès le T1. Les deux courbes sont confondues sur toute la fenêtre.

Zed est aussi le seul deck du corpus à n'avoir **aucune** copie `[Reaction]` : ses 4 copies
ouvertes sont des `[Action]`, donc suspendues à l'ouverture d'un Showdown.

**Et c'est là que le KPI 22 répond au KPI 20 sur le même deck** : le Legend de Zed
(`Master of Shadows`) porte `[Action][>] Disempower me, exhaust: Discard 1, then draw 1` —
zéro rune, disponible dès le tour 1. Le deck n'a pas d'interaction en main au T1 ; il en a
une en Legend Zone. Aucun des deux KPI ne le voit seul.

<a id="kpi-22"></a>
## KPI 22 — le Legend, plafond de tout le reste

Le Champion Legend était la dernière chose que `RiftboundDeckComposition` transportait sans
qu'aucun KPI la lise. Ce n'est pas un oubli d'échelle — il y en a exactement un par deck —
mais de **nature** : il n'est jamais mélangé au deck (174.2), jamais joué (174.2.a), ne peut
être tué ni déplacé (174.3, 174.4) et reste en Legend Zone toute la partie (174.2.b). Chaque
famille ici échantillonne une pile, et le Legend n'est dans aucune pile.

### L'identité

Ses domaines sont la **Domain Identity** du deck (103.1.b.2), c'est-à-dire l'ensemble fermé
auquel toute autre carte doit se conformer (103.1.b.1) et duquel le rune deck est tiré
(103.3.a.1). Les [KPI 4](kpi-resources.md#kpi-4), [10](kpi-resources.md#kpi-10) et
[15](kpi-resources.md#kpi-15) mesurent tous de la couleur contre le rune split sans jamais
nommer le plafond dont ce split est tiré. C'est ici qu'il est nommé.

Une carte mono-domaine est légale dans l'identité correspondante (103.1.b.3) ; une carte
multi-domaines seulement si l'identité contient **tous** ses domaines (103.1.b.4) — le test
est donc une inclusion, pas une intersection. Une carte sans domaine est dans toutes les
identités, la même lecture que le `colourlessCopies` du KPI 15.

**`unusedDomains` est la lecture qui mord** : un domaine de l'identité dont le rune deck ne
stocke **aucune** rune. Toute carte exigeant du Power de cette couleur est alors impayable
pour la partie entière — pas improbable, impayable — et aucune probabilité de cette analyse
ne le montrerait : le KPI 10 rapporterait un terme `colour` à 0 sur chacune, séparément, sans
jamais dire qu'elles partagent une cause.

`offIdentityCopies` est **rapporté, pas appliqué**. Cette couche n'applique aucune règle de
construction ([le sideboard](README.md#sideboard) le dit déjà), et la règle 103.1.b.5 autorise
des effets de jeu à ajouter des cartes hors identité. Un compte non nul est un fait sur la
liste, à charge du lecteur de le juger.

**`championTagMatch` obéit à la même règle, et ça a coûté un deck illégal déclaré légal.**
C'est une lecture — « les tags correspondent-ils » — et le verdict de construction vit dans
`RiftboundDeckLegality`, qui est le seul endroit à répondre « ce deck est-il jouable ». Les
deux ne coïncidaient pas : jusqu'au 2026-08-05 aucun `LegalityCheck` ne portait 103.2.a.2, si
bien qu'un Legend Kennen avec `Nocturne, Horrifying` comme Chosen Champion passait les neuf
contrôles en étant illégal, l'unique indice étant ce `championTagMatch: false` enfoui dans une
charge utile que `deckLegal` ne lit pas.

Le contrôle existe désormais, et il teste **plus** que ce champ : 103.2.a.2 exige une *unité
champion* **et** un tag partagé, et le règlement donne lui-même l'exemple qui sépare les deux
(Tibbers porte le tag *Annie* et reste interdit, étant une unité signature). `championTagMatch`
ne répond qu'à la seconde moitié, ce qui est correct pour une lecture et insuffisant pour un
verdict — la raison pour laquelle le contrôle ne se contente pas de le relire.

### Le moteur

Un Legend peut porter des abilities passives, déclenchées et activées (174.6 à 174.8), et une
activée est un coup **répétable disponible dès le premier tour où son coût est couvert** — le
même accès garanti que le Chosen Champion depuis la Champion Zone ([KPI 6](kpi-combo.md#kpi-6),
[KPI 8](kpi-resources.md#kpi-8)), sauf que le Legend, lui, ne quitte jamais sa zone.

`availableFromTurn` n'est calculé que pour les abilities **activées** : une déclenchée ou une
passive n'a pas de coût que le joueur choisit de payer, « à partir de quel tour » n'est donc
pas une question à son sujet, et le champ reste `null` plutôt que de deviner le tour 1.

Le coût est `max(énergie, power)` pour la raison développée sur `getConvertedCost()` : la même
rune paie les deux moitiés ([le coût en runes](kpi-resources.md#cout-en-runes)).

### Ce que ça donne sur le corpus

**Les 16 Legends sont bi-domaine**, sans exception, ce qui fixe l'identité à deux couleurs
partout. Et sur les 15 decks complets :

- `offIdentityCopies` vaut **0 partout** ;
- `unusedDomains` est **vide partout**.

Le corpus respecte donc intégralement 103.1.b et 103.3.a.1 — ce qui est la vérification que le
mécanisme ne produit pas de faux positif, pas un résultat décevant.

**Le seizième deck est l'exception, et elle est instructive.** `Yi Proving Grounds` ressort à
`runesInIdentity: 0` et `offIdentityCopies: 36`, parce qu'il **n'a pas de Legend** : 4 lignes
de sa liste ne correspondent à aucune carte importée, dont le Legend, et l'import le signale
depuis toujours. Le KPI retrouve cette lacune par un chemin entièrement différent — il ne lit
pas le rapport d'import, il constate qu'aucune carte n'est dans l'identité.

Côté moteur, **8 Legends sur 22 portent une ability activée**, et toutes les huit sont
payables **dès le tour 1** :

<!-- remeasure: legendProfile | deck=0 | engineFromTurn=2 | openAbilities=3 -->
| Deck | Legend | `engineFromTurn` | `openAbilities` |
|---|---|---|---|
| Shen Champion Deck | Eye of Twilight | 1 | **1** |
| Zed Champion Deck | Master of Shadows | 1 | **1** |
| Orn Power Nexus 9 Seals | Fire Below the Mountain | 1 | **1** |
| Viktor Champion Deck | Herald of the Arcane | 1 | 0 |
| Lee Sin Champion Deck | Blind Monk | 1 | 0 |
| Jayce Aurora Blue 1 | Defender of Tomorrow | 1 | 0 |
| Baron Do Mf Things | Bounty Hunter | 1 | 0 |
| Kai Sa Daughter Of The Void By Prohell | Daughter of the Void | 1 | **1** |

Les 13 autres n'ont que du déclenché ou du passif. Trois Legends — Shen, Zed et Orn —
portent en plus un mot-clé permissif sur cette ability : c'est de l'interaction que le deck
tient **sans piocher**, et c'est le seul endroit de l'analyse où une telle chose apparaît.

> Ce tableau tenait 5 lignes sur les 16 premières listes ; les quatre listes importées
> depuis en ont apporté deux de plus, dont la troisième ability permissive du corpus. Que
> « toutes payables dès le tour 1 » ait survécu à cet élargissement est un vrai résultat —
> ce n'était pas un artefact des seize.

## Ce que les deux KPI ne disent pas

- **Ce que fait l'ability — sauf le mot-clé qu'elle accorde.** Le KPI 22 rapporte le coût et le
  moment, et depuis le 2026-08-05 `grantedKeywordIds` : *quel* mot-clé une ability distribue se
  lit dans l'artefact (`grantedKeywordId`), au même titre que son coût et son moment. Savoir si
  l'activer vaut un tour reste une décision, et n'est toujours pas ici — c'est la frontière, et
  elle n'a pas bougé. Le reste de l'effet non plus.

  Ce champ existe parce que l'octroi d'un Legend est la seule instance de la mécanique **sans
  aucune variance de pioche** : le Legend est en jeu dès le tour 1 de chaque partie (174.2.b).
  `grantingCopies` du [KPI 21](kpi-board.md#grantingcopies) compte le main deck et ne peut donc
  par construction pas le voir — un Legend n'est pas une carte du deck qu'il contraint.
- **À quelle fréquence elle est payée.** La plupart des abilities de Legend coûtent un exhaust,
  ce qui les limite à une fois par tour ; combien de tours elle est réellement activée est une
  hypothèse stratégique, au même titre qu'`extraDrawsByTurn`.
- **Si l'adversaire ouvre un Showdown.** `actionCopies` dépend d'une fenêtre que l'adversaire
  contrôle en partie — le KPI compte la permission, pas les occasions de s'en servir.
- **Les mots-clés permissifs conditionnels.** Les règles 806.4 et 813.4 laissent une passive
  accorder Action ou Reaction sous condition ; la carte **n'a pas** le mot-clé tant que la
  condition n'est pas vraie, et c'est de l'état de jeu. Seul le permissif imprimé est compté.

<a id="kpi-25"></a>
## KPI 25 — les copies interdites

`Card::$banned` était la dernière colonne de la table `cards` qu'aucun KPI ne lisait — et
c'est aussi la seule qu'**aucun importeur n'écrit**. `.agent/database.md` l'explique : la
donnée source des cartes ne porte aucune information de légalité, donc le champ est saisi à la
main et survit aux imports qui réécrivent tout le reste. Un champ maintenu à la main et lu par
rien est un champ qui pourrit en silence.

Il a sa place ici et non ailleurs parce qu'il répond à la même question que la Domain Identity
du [KPI 22](#kpi-22) : **qu'est-ce que ce deck a le droit de contenir.** La 103.1.b.1 en donne
une moitié — les domaines —, la banlist donne l'autre.

**Rapporté, jamais appliqué**, exactement comme `offIdentityCopies`. Cette couche n'applique
aucune règle de construction ; refuser d'analyser un deck qui tient une carte interdite
répondrait à une autre question que celle posée, et un deck joué en privé est une chose
parfaitement légitime à vouloir mesurer.

**Toutes les sections sont comptées, sideboard inclus** : une carte interdite en réserve l'est
tout autant en jeu sanctionné, et la [substitution](README.md#sideboard) la ferait entrer dans
le main deck sans broncher. Une même carte présente dans deux sections est rapportée sous les
deux.

`format` **peut désormais nommer le format**, et `source` dit lequel des deux a répondu.
103.2.e rend un deck « subject to card legality of the **Format** being played » : le format
fait donc partie de la question, et le booléen `Card::$banned` ne pouvait pas le porter. La
table `card_legality` clefée `(carte, format)` existe depuis
[l'étape 1](roadmap.md#etape-1) ; tant qu'aucune ligne n'y décrit le format demandé, la
réponse retombe sur le drapeau et `format` revient à `null` — l'aveu, pas l'oubli.

**Le KPI ne va pas chercher la banlist, il la reçoit.** C'est ce qui le garde fonction pure de
ce qu'on lui donne : un KPI qui interrogerait la base aurait un résultat dépendant du câblage
plutôt que du deck, et deux appelants pourraient le faire répondre sur deux formats sans que
rien ne le dise.

### La checklist de construction, à côté du compte

Le KPI ne compte que les copies interdites. La charge utile `legality` en porte aussi la
**checklist des onze contraintes de construction** — tailles, copies par nom, Signature,
identité de domaine, `Unique`, noms de battlefields — chacune avec son numéro de règle et son
statut `pass` / `fail` / `open`. Le détail des onze est dans [la roadmap](roadmap.md#etape-1).

Deux points de doctrine y sont visibles :

- **`deckLegal` est dérivé et ne bloque rien.** Les 27 KPI sont calculés avant qu'il ne soit
  connu, délibérément : refuser d'analyser un deck illégal répondrait à une autre question que
  celle posée, et un deck joué en privé est légitime à mesurer.
- **`open` n'est pas une sévérité.** Le sideboard est la seule ligne qui le porte, parce que
  le règlement de base n'en parle nulle part — sa taille n'est ni bonne ni mauvaise, elle
  n'est adossée à rien. Son `expected` est `null` : il n'y a rien à comparer.

### Ce que ça donne sur le corpus

**`bannedCopies` vaut 0 sur les 22 listes**, et `source` vaut `card_flag` partout : rien n'a
jamais été marqué interdit et aucun format n'a été saisi. C'est le résultat attendu, et la
vérification que le mécanisme ne signale pas quelque chose tout seul — du même genre que
l'`offIdentityCopies` à zéro du [KPI 22](#kpi-22).

Côté checklist, **21 listes sur 22 sortent légales**. La seule qui échoue, `Yi Proving Grounds`,
échoue sur `legend` et `mainDeck` parce que 4 lignes de sa liste ne correspondent à aucune
carte importée — la liste est bonne, l'import est incomplet
([la roadmap](roadmap.md#etape-1) détaille l'écart). 6 listes portent un sideboard, toutes en
`open`.
