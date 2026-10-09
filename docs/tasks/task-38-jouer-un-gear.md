# Task 38 — jouer un Gear depuis la main (149, 359.2.d)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 5 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-08-25, sur `main` à `2ae73a4`, sur un trou trouvé par la task-32.** Moteur, **une
tranche**, zéro schéma (un Gear est une `CardInstance` sur le Board comme une autre), zéro CSS,
zéro JS (le glissé main → Base de la 5.2 et le menu de la 32 composent `play:{instance}:{location}`
sans rien savoir du type). Insérée **après la 37**, avant la 33.

## Le fait

```
149.1.  Gear enter play Ready.
149.2.  Gear can only be played to a player's Base unless an effect specifies otherwise.
149.3.  An unattached non-Unit Gear at a Battlefield during a cleanup is recalled to its
        controller's Base as a corrective action (454).
359.2.c. If it is a Unit, it enters the Board exhausted at the Location that was chosen.
359.2.d. If it is a Non-Unit Gear, it enters the Board Ready at the player's Base.
337.2.   (un Unit OU un Gear résout dès sa finalisation — déjà écrit)
```

`RiftboundPlayableCards::kindOf()` ne classe que `unit` (→ `Permanent`) et `spell` (→ `Spell`) ;
un **Gear** rend `null` et n'est jamais offert depuis la main. Conséquence mesurée par la 32 :
**équiper est impossible en partie réelle** — les 25 Equipment que la task-30 a fait entrer dans la
couverture (« exécutables sans effet ») ne peuvent pas atteindre le Board autrement que par un
montage à la main. `riftbound:effects:coverage` compte des **compilations**, pas des poses : ce
chiffre était vrai et trompeur, ce qui est le piège que `#liste-jouable-plateau` décrit.

**Corpus** : 115 Gear, dont 40 Equipment. Ce qui change avec le Move (task-06) et le Cleanup
(task-05) : la 149.3 est une sous-étape de la 323.7 (`recallMisplaced()`) qui existe déjà — à
vérifier qu'elle recalle un Gear et pas seulement une unité.

## Références

- `RiftboundPlayableCards::kindOf()` (`UNIT_TYPE`, `SPELL_TYPE`, `TOKEN_TYPE`),
  `RiftboundPlayableCard::location()` (355.2.a — une unité choisit ; un Gear ne choisit pas),
  `PlayLocation`, `PlayCard::complete()` / la catégorie de Play (359.2), `ChainProcess::finalize()`
  (337.2), `Cleanup::recallMisplaced()` (323.7 / 149.3), `RiftboundTargetActions` (355.9 : un
  Gear est-il une cible légale ? la 355.9.a énumère — vérifier), `RiftboundSeatGestures` (task-32 :
  les gestes d'une carte de main selon sa nature).
- `docs/tasks/task-30-…` (les 25 Equipment, `[Equip]`), `task-32-…` tranche 2 (« le mur de la 7b
  avant `Chemtech Enforcer` »), `src/Plugin/Riftbound/.agent/moteur/06-sieges-cpu-et-offre.md#liste-jouable-plateau`.

## Spécification — une tranche

1. `kindOf()` : `gear` → `ChainItemKind::Permanent` (337.2, 359.2.d) ; `location()` : la **Base
   seule** pour un Gear (149.2), donc `play:{instance}:base:{seat}` — pas de choix, pas d'attente
   (même arbitrage que la 444 à solution unique) ; entre **Ready** (149.1, 359.2.d) là où une unité
   entre épuisée (359.2.c).
2. Les mots-clefs d'un Gear : `[Equip]` est une capacité activée (task-29/30, déjà lue) ;
   `[Quick-Draw]` (819) reste refusé par son nom ; un Gear à `[Reaction]` entre dans les fenêtres
   par le même énumérateur (813.3.a) — un test.
3. La 149.3 vérifiée : un Gear non attaché à un Battlefield (par un effet — aucun n'existe ;
   monté à la main dans le test) est recallé au Cleanup.
4. **Le compte des Gear jouables** : `effects:coverage` ne bouge pas (il compte des compilations) ;
   `RiftboundPlayableCardsTest` mesure la liste de bout de plateau — elle **gagne** les Gear
   payables du balayage (nommés). Un test daté par famille de Gear refusée.
5. **Le plateau pré-monté `equipement-offert`** que la 32 n'a pas pu monter : un deck qui porte un
   Equipment payable (la task-30 en nomme 25), le siège humain le tient en main, une unité amie sur
   le Board ; parcours Playwright : glissé main → Base (ou menu) → le Gear entre Ready → clic droit
   → `[Equip]` → viser → `attachments`. C'est la moitié « équiper » de la recette de la 32, tenue ici.
6. Politique CPU : `first_play_then_first_move` jouera des Gear — Lux/Garen à remesurer (les deux
   decks en portent-ils ? à dire), une paire choisie pour un Equipment ; l'issue peut bouger et
   c'est le résultat.

## Décisions ⚖️

Aucun : la règle est écrite à la lettre (149.1, 149.2, 359.2.d). Un point à **vérifier** : un Gear
peut-il être ciblé par les sorts qui « kill a unit » — non (355.9, `unit`) ; par « kill a gear »
(les `kill` du corpus le disent) — la `TargetRequirement` doit lire le type, ce qu'elle fait déjà
pour `unit` : à confirmer sur une carte réelle.

## Mesure de fin

Liste jouable de bout de plateau : +N Gear nommés ; un plateau pré-monté et un parcours de plus ;
`make test` +N ; Lux/Garen publié ; `db-e2e` six → sept plateaux ; `effects:coverage` inchangée
(et le dossier dit pourquoi c'est exact).

## Hors périmètre — nommé

`[Quick-Draw]` (819), un effet qui pose un Gear à un Battlefield (149.2 « *unless an effect
specifies otherwise* »), les Gear-Units (149.3 dit « *non-Unit Gear* » — vérifier si le corpus en a).

---

## Tranche 1 — livrée (2026-08-26)

### Livré

**Quatre lignes de moteur, et c'est tout ce que la règle demandait.**

1. **`RiftboundPlayableCards::kindOf()`** classe le `gear` en `ChainItemKind::Permanent` — la 337.2
   le met dans la **même phrase** que l'unité (« *a **Unit, Gear,** or an ability that Adds …
   resolves immediately* »), donc c'est le même `case` et pour la même raison : pas de fenêtre de
   Reactions, un seul pas. `ChainItemKind` `#permanent` avait annoncé cette entrée dès la task-03 ;
2. **`locationsFor()`** rend `[PlayLocation::base()]` pour un Gear non-Unit (149.2, 359.2.d), et
   c'est le point de forme de la tranche : **le Gear était rangé du côté du SORT et c'était faux.**
   La liste dit *où la carte entre*, jamais *ce que le joueur choisit* — un sort n'entre nulle part
   (359.3.d), un Gear entre à la Base. `RiftboundTurnActions::playActionId()` écrivait déjà la
   distinction mot pour mot (« *« cette carte n'entre nulle part » et « elle entre à la Base » sont
   deux choses différentes* ») et `locationsFor()` la contredisait ;
3. **`PlayCard::enterTheBoard()`** fait entrer un Gear **prêt** (149.1, 359.2.d) là où une unité
   entre épuisée (359.2.c), et ne lui fait **jamais** appliquer Contested (190.3.a.1 parle des
   « *Units moving to or being played to a battlefield* ») ;
4. **`PlayCard::assertLocation()`** gagne un **troisième garde** qui cite la 149.2 et se pose
   **avant** celui de la 355.2.a — les deux ne refusent pas la même chose, et la 355.2.a laisserait
   entrer un Gear à un Battlefield que ce siège contrôle.

**Le fait voyage en ARGUMENT et ne monte aucun schéma.** `RiftboundPlayableCard::$isNonUnitGear`
est porté par l'offre comme `cost`, `isReaction` et `carriesAmbush` avant lui : `Game/` est une
fonction pure d'un plateau et ne lit aucun corpus. Aucune montée de `Boardgame::SCHEMA_VERSION`, et
c'est **structurel** — la 337.2 fait résoudre un permanent dès sa finalisation, donc `complete()` et
l'entrée sur le plateau se produisent dans le **même pas** : le fait n'a jamais à survivre à un
snapshot.

**Le nom a changé en cours de route, et c'est une mesure** : `entersReady` était le premier choix, et
`entersReady` est **déjà** un champ du CardAst et du KPI (`ActionEffectParser`, `RiftboundBoardKpi`,
110 artefacts) où il désigne un effet de remplacement « *I enter ready/exhausted* ». Deux sens pour
un mot à deux couches d'écart. Le nom retenu est celui que les **deux** règles impriment en toutes
lettres — `isNonUnitGear` (359.2.d, 149.3) —, et il porte un fait plutôt qu'une conséquence : la
même valeur sert la 149.2 (où il entre) et la 359.2.d (comment il entre).

**Zéro ligne de JS, zéro ligne de CSS.** Le glissé main → Base compose `play:{instance}:{location}`
sans rien savoir du type, et `RiftboundSeatGestures` recopie la `destination` que l'offre porte.

### Trouvé

**⚠️ LA 323.7 PROMETTAIT UN CONSTAT QU'ELLE N'ÉCRIVAIT PAS, et le docblock voisin le disait déjà.**
`Cleanup::detachFromAbsentTopMost()` (719.5) écrit depuis la task-30 : « *c'est la 323.7 qui décidera
plus tard de le rappeler à sa Base, puisqu'il est devenu un « unattached non-Unit Gear at a
Battlefield »* ». **Rien ne le faisait** — `recallMisplaced()` n'écrivait que deux des trois constats
de la 323.7, sous le motif « rien ne s'y range (task-06) », exact tant qu'un Gear ne pouvait pas
atteindre le Board.

Il le peut : gear équipé (task-30), porteur qui marche (719.3.a — `StandardMove` emmène les
attachés), porteur qui meurt (719.5 — le lien est coupé, « *remaining in their current zones* »). Le
constat est écrit, et l'**ordre** des deux sous-étapes le rend gratuit : détacher à la 3, rappeler à
la 5, dans la même passe.

**⚠️ ET LE PRÉDICAT ÉVIDENT ÉTAIT FAUX — onze tests l'ont dit.** La première rédaction lisait
`UnitMight::of() === null` pour dire « non-Unit », en s'appuyant sur le `#null` de cette interface
(« *`null` veut dire « ce n'est pas une Unit », jamais « je ne sais pas »* »). Ce `null` est exact du
**corpus**, et la moitié du dépôt monte ses plateaux sur des identifiants que
`DeclaredCharacteristics` ne décrit pas : **une garnison entière est partie à la Base**.

Ce que ça apprend n'était écrit nulle part : **un aveu est sûr là où il est lu, et pas en soi.** La
323.5 tire du même `null` une **inaction** (« ne la tue pas »), donc un défaut d'information y est
inoffensif ; la 323.7 en aurait tiré une **action**. Le prédicat retenu ne demande rien au corpus —
`detachFromAbsentTopMost()` **rend** ce qu'elle vient de détacher, et c'est exactement la population
de la 149.3.

**⚠️ UNE SEULE CIBLE LÉGALE N'EST PAS UNE QUESTION, et c'est le parcours navigateur qui l'a trouvé.**
Il attendait une attente `target` entre l'activation du `[Equip]` et son coût ; il a reçu `pay`. La
355.10.d.2 dit qu'une cible unique reste une cible mais n'est pas un choix, donc le moteur la pose
sans insérer de pas. `GameSessionEquipTest` déroule le cycle en **quatre** pas parce que son plateau
monté à la main porte deux unités ; le parcours en fait **trois** parce que le sien en porte une.
**Aucun des deux ne le dirait seul**, et c'est ce que la recette à deux étages achète.

**⚠️ LA MAIN RECOUVRE LA RANGÉE DE RUNES DU SIÈGE DU BAS**, mesuré par Chromium qui a refusé le clic
droit pendant cinq minutes en nommant l'intercepteur. Ce n'est pas un défaut (`.rb-bd-hand` est à
`pointer-events: none` au repos, ce sont les **cartes** qui le remettent à `auto`) et **`F9` est la
réponse écrite** — mais c'est la première fois qu'un parcours s'en sert pour **atteindre** un geste
plutôt que pour l'éprouver. Ce que F9 vaut se dit alors autrement : sans lui, un joueur dont la main
est pleine ne peut pas recycler la rune que son propre coût lui demande (164.2.b).

**Le point à VÉRIFIER du cadrage est vérifié, positivement et sans une ligne de code.** Un Gear
n'est pas ciblé par « kill a unit » et l'est par « kill a gear » : `TargetRequirement::$cardTypeIds`
existe depuis la task-16 et `RiftboundTargetView::admits()` le lit depuis le même jour, mais **aucun
Gear ne pouvait être sur le Board**, donc la branche n'avait jamais été exercée par autre chose
qu'une unité. Le corpus distingue réellement — **9** `kill` à `["gear"]`, **22** à `["unit"]`, **une**
carte les deux (`Decree of Unity`, ven-131-166).

**Le Gear-Unit du corpus est UN, mesuré** : `Patched Porobot` (ven-058-166), 1 sur 1 180. Les deux
règles disent « *Non-Unit Gear* », donc les deux lecteurs demandent `unit` **d'abord** — l'ordre du
règlement et pas une préférence. Elle est refusée par son texte, et un test daté vérifie qu'elle
tombe à la couche du **texte** et non à celle de la sorte de Chain Item.

### Mesuré

| | task-39 | task-38 |
|---|---|---|
| `riftbound:effects:coverage` | 18 / 89 / 1 073 | **18 / 89 / 1 073** — inchangée au chiffre près |
| liste jouable, plateau vide | 24 | **48** |
| liste jouable, une unité au Battlefield | 30 | **54** |
| ÉCART entre les deux | 6 | **6** |
| `make test` | 1 931 | **1 940** (36 109 assertions) |
| `test-suites-check` | 1 931 = 1141+205+497+88 | **1 940 = 1150+205+497+88** |
| `js-test` | 215 | **215** |
| `js-e2e` | 61 | **64** verts en 7,6 min |
| `make db-e2e` | six plateaux | **sept** — 20/117/15/**118**/17/46/111 |

**La couverture ne bouge pas et c'est EXACT** : elle compte des **compilations**, qui ne dépendent
d'aucun plateau. Les 27 Gear qui compilent y étaient déjà — 25 entrés avec le handler `attach` de la
task-30, deux avec la 39 — et ce que cette tranche change est qu'un siège peut enfin les **jouer**.
C'est la distinction que `#liste-jouable-plateau` énonce depuis la task-16, et c'est la seconde fois
qu'une tranche la rend spectaculaire après `#activees-couts-remesure`, **dans l'autre sens** : là,
huit cartes entraient dans la couverture sans toucher aux listes *parce que* c'étaient des Legends
et des Gear ; ici, vingt-quatre entrent dans les listes sans toucher à la couverture, et ce sont
**les mêmes Gear**.

**Vingt-quatre sur 27** : les trois absentes le sont pour le **paiement** et jamais pour le type —
`Poro Snax`, `Heart of Dark Ice` et `Sacred Shears` demandent un Power d'un domaine que les runes
Mind du balayage ne produisent pas. Les 88 autres Gear restent refusés par leur **texte**
(`unsupported_ability` 24, `unsupported_effect` 21, `unsupported_keyword` 11, `unsupported_node` 10,
`unsupported_trigger` 9, `unemitted_event` 8, `trigger_subject_unknown` 3, `targeting_effect` 2).

`make stan` muet, baseline inchangée, `cs` sans diff, `js-check` OK. Les trois rapports CardAst sont
inchangés (6 diagnostics tous en `section: effect_text`, 0 `_unparsedContext`, `report-gaps` à ses
4 sites) — cette tranche ne touche pas la grammaire.

**Les six plateaux pré-montés existants remontent aux MÊMES comptes** (20/117/15/17/46/111) et aucun
checkpoint n'a rougi. C'était la surveillance qui comptait : la task-23 tranche 1 avait déplacé deux
scénarios en changeant ce qu'un siège CPU peut jouer, et une classification de plus aurait pu faire
pareil. Elle ne le fait pas — `Lux`, `Garen`, `Jinx` et `Lee Sin` ne portent aucun Gear jouable dans
les tours que ces scénarios traversent.

#### CPU vs CPU

**Paire de référence IDENTIQUE GRAINE PAR GRAINE** — `Lux Proving Grounds` / `Garen Proving
Grounds` : 17/50/32,1/σ9,5, 20-10, 427 cartes, 2 047 taps, 26 cibles, 276 résolutions, 13 630 pas,
0 Burn Out, `draw` 138 / `deal_damage` 84 / `kill` 54. **Ni l'une ni l'autre de ces deux listes ne
porte un seul Gear** (mesuré, 0 sur 15 entrées de main deck chacune), donc c'est une preuve de
non-régression et rien d'autre.

**Seconde paire CHOISIE POUR LES CARTES** — `Fiora Champion Deck` (3 `B.F. Sword`, 3 `Doran's
Blade`, 3 `Warmog's Armor`, 1 `Sacred Shears`) contre le même `Garen`, avant/après sur le même
commit (`git stash push -- src/`) :

| | demi-tours | victoires | **cartes** | taps | pas | cibles | résolutions |
|---|---|---|---|---|---|---|---|
| avant | 17 / 43 / **22,9** / σ6,7 | 2 / 28 | **162** | 664 | 7 894 | 19 | 35 |
| après | 17 / 43 / **23,7** / σ7,1 | **2 / 28** | **298** | 989 | 8 608 | 19 | 37 |

**CENT TRENTE-SIX cartes jouées de plus — le plus gros écart de cartes de ce dossier**, devant les
60 du marchand (task-37) et les 29 d'Ambush. Et pourtant **deux graines sur trente seulement**
changent de longueur (la 6 : 18 → 38, la 26 : 17 → 23), les vingt-huit autres sont identiques, et
**aucune ne change de gagnant**.

C'est la première remesure du dossier où « beaucoup de cartes jouées » et « rien ne bouge » se lisent
ensemble, et c'est ce qu'une **classification** doit faire : elle ouvre une porte, elle ne décide de
rien derrière. Un Gear posé à la Base ne conteste aucun Battlefield (190.3.a.1), ne se bat pas, et ne
fait rien tant que son `[Equip]` n'est pas activé — or un siège CPU n'active **jamais**
(`FirstPlayThenFirstMovePolicy` `#never-activates`). Le jour où un `CardScorer` fera activer un
`[Equip]`, ces 136 poses deviendront 136 `mightBonus`, et cette ligne sera à relire.

Base de mesure supprimée.

### Écarté nommément

- **`[Quick-Draw]` (819)** reste refusé **par son nom**, hors périmètre comme le cadrage le disait :
  la 819.1 en fait un mot-clef Permissive **et** un Triggered Ability keyword, donc il ajoute quelque
  chose à la résolution — c'est le contre-exemple qui fixe le critère de `#permissifs`. Quatre Gear
  le portent, tous refusés, et un test **daté** le verrouille ;
- **un Gear à `[Reaction]` dans les fenêtres** (813.3.a) : la mécanique est écrite et **partagée** —
  un seul énumérateur pour les trois fenêtres (`RiftboundTurnActions` `#un-seul-emetteur`) —, mais
  **aucun Gear du corpus n'est exécutable ET à `[Reaction]`**. Mesuré : **24** en impriment un (les
  douze « Seals » et douze autres), les 24 sont refusées ailleurs. Le test est daté et affirme que
  ce n'est **pas** la permission qui les retient ;
- **un effet qui pose un Gear ailleurs qu'à la Base** (149.2, « *unless an effect specifies
  otherwise* ») : aucun producteur. C'est ce qui borne la couverture de la 149.3 écrite ici — elle
  couvre la seule raison qui existe (un porteur qui part), et le jour où un effet en ajoute une, la
  population devra s'élargir ;
- **les Runes non-Unit de la 323.7** : rien n'en pose à un Battlefield (164 à la Base, 416.1.b au
  fond du Rune Deck) et rien n'en attache, donc la condition est **fausse faute de producteur** ;
- **le scénario rejouable** (task-08), pour la raison de la task-07, de la 37 et de la 39 : la
  famille court **sans base de données** et une politique de Main Phase lit
  `RiftboundPlayableCards`, donc le corpus. Ce qui la remplace est nommé — cinq tests d'offre, deux
  de moteur (`PlayCardTest`), deux de Cleanup, un de gestes, un de ciblage, et **trois parcours dans
  un NAVIGATEUR** ;
- **`GameSessionEquipTest` n'est PAS remplacé** par le parcours, et c'est un partage plutôt qu'un
  doublon : il éprouve le chemin HTTP depuis un état arbitraire (deux unités, donc une vraie question
  de cible), le parcours éprouve la **suite de gestes** qui y mène (une unité, donc la 355.10.d.2).
  Le précédent est `defausse-attendue` à l'identique.

### À vérifier au merge

- **`make js-e2e-full` n'a pas été rejoué.** Le parcours `@long` déroule `Lux` contre `Garen`, dont
  la remesure est identique graine par graine et dont aucune des deux listes ne porte de Gear : il
  est attendu à l'identique. **C'est une prédiction, pas une mesure** ;
- **la partie réelle n'a pas été jouée à la main** — mais, comme pour la 39, **le geste A ÉTÉ VU
  dans un navigateur** : un Gear lâché à la Base, son `[Equip]` ouvert au clic droit, la cible posée
  sans question (355.10.d.2), une rune recyclée pour le payer, et la Might qui passe de 3 à 6.

## Mesures

Blocs déménagés depuis `.agent/mesures.md` le 2026-09-04 (task-62), mot pour
mot, ancres conservées.

<a id="duree-cpu-38"></a>
#### Ce que les Gear y ont changé — remesuré le 2026-08-26 (task-38)

**La paire de référence ne bouge pas d'un chiffre**, et la raison est la plus nette de toutes celles
que ce dossier ait écrites : **ni `Lux Proving Grounds` ni `Garen Proving Grounds` ne porte un seul
Gear** — mesuré sur les deux listes, zéro sur 15 entrées de main deck chacune.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-39 | 17 / 50 / **32,1** / σ9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |
| task-38 | 17 / 50 / **32,1** / σ9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |

Suite identique **graine par graine** (`22,50,30,26,45,45,35,37,24,19,19,21,29,34,31,43,23,49,40,
30,39,17,23,34,44,32,36,41,24,22`), mêmes effets résolus (`draw` 138, `deal_damage` 84, `kill` 54),
0 Burn Out.

**La SECONDE paire est CHOISIE POUR LES CARTES**, et c'est la sixième fois que ce dossier le fait :
`Fiora Champion Deck` porte **dix Gear** — 3 `B.F. Sword`, 3 `Doran's Blade`, 3 `Warmog's Armor`,
1 `Sacred Shears` —, l'adversaire reste `Garen Proving Grounds` pour ne faire varier qu'une chose.
Le « avant » est pris sur le même commit, `src/` remisé.

| `Fiora Champion Deck` / `Garen Proving Grounds` | demi-tours | victoires | **cartes** | taps | pas | cibles | résolutions |
|---|---|---|---|---|---|---|---|
| avant | 17 / 43 / **22,9** / σ6,7 | 2 / 28 | **162** | 664 | 7 894 | 19 | 35 |
| après | 17 / 43 / **23,7** / σ7,1 | **2 / 28** | **298** | 989 | 8 608 | 19 | 37 |

**CENT TRENTE-SIX CARTES JOUÉES DE PLUS, et c'est le plus gros écart de cartes jamais mesuré ici** —
plus gros que les 60 du marchand (`#duree-cpu-37`) et que les 29 d'Ambush. Ce sont les Gear, et rien
d'autre : dix exemplaires par liste, à 1, 2 et 4 Energy, qu'un siège CPU n'avait jamais pu poser.

**Et pourtant DEUX graines sur trente seulement changent de longueur** (la 6 : 18 → 38, la 26 :
17 → 23), les vingt-huit autres sont identiques, et **aucune ne change de gagnant** (2-28 avant comme
après). C'est ce qu'on attend de cartes que rien n'attache : un Gear posé à la Base ne conteste
aucun Battlefield (190.3.a.1), ne se bat pas, et ne fait rien tant que son `[Equip]` n'est pas
activé — or **un siège CPU n'active jamais** (`FirstPlayThenFirstMovePolicy` `#never-activates`).
Les 136 poses sont donc 136 cartes qui sortent d'une main et n'y font plus rien.

**C'est la première remesure de ce dossier où « beaucoup de cartes jouées » et « rien ne bouge » se
lisent ensemble**, et c'est exactement ce qu'une classification doit faire : elle ouvre une porte,
elle ne décide de rien derrière. Le jour où un `CardScorer` fera activer un `[Equip]`, ce sont ces
136 poses qui deviendront 136 `mightBonus` — et cette ligne-là sera à relire.

**Ce que ça ne dit PAS**, et c'est la phrase des douze remesures précédentes : rien ici ne juge
`first_play_then_first_move`. Ce qui est mesuré est le **nombre de cartes jouables**, jamais une
stratégie.

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### Le Gear entre, le type décide, et le gear orphelin de la 323.7 — déménagé de `.agent/moteur.md`

      <a id="le-gear-entre"></a>
      **⚠️ ET LA PLUS GROSSE ENTRÉE JAMAIS MESURÉE ICI EST CELLE DU 2026-08-26 — les GEAR
      (task-38), de 24 à 48.** Ce n'est ni un émetteur, ni un applicateur, ni un artefact réparé :
      c'est une **classification**. `RiftboundPlayableCards::kindOf()` ne connaissait que `unit` et
      `spell`, donc **aucun des 115 Gear du corpus** n'était offert depuis une main, alors que la
      337.2 les met dans la même phrase que l'unité (« *a **Unit, Gear,** or an ability that Adds…
      resolves immediately* ») et que la 359.2.d dit où ils arrivent.

      | | task-39 | task-38 |
      |---|---|---|
      | liste jouable, plateau vide | 24 | **48** |
      | liste jouable, une unité au Battlefield | 30 | **54** |
      | ÉCART entre les deux | 6 | **6** |
      | `riftbound:effects:coverage` | 18 / 89 / 1 073 | **18 / 89 / 1 073** |

      **VINGT-QUATRE Gear entrent, sur les 27 qui compilent.** Les trois absentes le sont pour le
      motif du **paiement** et jamais du type — `Poro Snax` (1 Energy + 1 Power **Calm**),
      `Heart of Dark Ice` (3 + 1 Calm) et `Sacred Shears` (2 + 1 **Order**) demandent un Power d'un
      domaine que les runes **Mind** du balayage ne produisent pas (164.2.b). C'est le motif des six
      sorts ciblés absents (`#trois-et-pas-sept`), pour la sixième fois.

      **`riftbound:effects:coverage` NE BOUGE PAS D'UN CHIFFRE, et c'est exact plutôt qu'étonnant** :
      elle compte des **compilations**, qui ne dépendent d'aucun plateau ni d'aucune main. Les 27
      Gear qui compilent y étaient déjà — 25 sont entrés avec le handler `attach` de la task-30
      (`#attach-remesure`), deux avec la task-39 —, et ce que la task-38 change est qu'un siège peut
      enfin les **jouer**. C'est la distinction que ce bloc énonce depuis la task-16, et c'est la
      seconde fois qu'une tranche la rend spectaculaire après `#activees-couts-remesure`, dans
      l'autre sens : là, huit cartes entraient dans la couverture sans toucher aux listes **parce
      que** c'étaient des Legends et des Gear ; ici, vingt-quatre entrent dans les listes sans
      toucher à la couverture, et ce sont **les mêmes Gear**.

      **Les 88 autres Gear restent refusés par leur TEXTE**, groupés par motif :
      `unsupported_ability` 24, `unsupported_effect` 21, `unsupported_keyword` 11 (dont les quatre
      `[Quick-Draw]` de la 819, `MightKeyword` ne l'appliquant pas), `unsupported_node` 10,
      `unsupported_trigger` 9, `unemitted_event` 8, `trigger_subject_unknown` 3,
      `targeting_effect` 2. Un Gear n'entre donc pas « parce que c'est un Gear » — il entre par la
      porte de tout le monde, la 340.1.

      <a id="le-type-decide-enfin"></a>
      **ET LE POINT QUE LE CADRAGE DEMANDAIT DE VÉRIFIER EST VÉRIFIÉ, positivement** : « *un Gear
      peut-il être ciblé par les sorts qui « kill a unit » ?* ». Non — et par « kill a gear », oui.
      `TargetRequirement::$cardTypeIds` existe depuis la task-16 et `RiftboundTargetView::admits()`
      le lit depuis le même jour, mais **aucun Gear ne pouvait être sur le Board**, donc la branche
      n'avait jamais été exercée par autre chose qu'une unité. Elle l'est depuis, et le corpus
      distingue réellement : **9** cartes portent un `kill` à `["gear"]` (`Thermo Beam`,
      `Acceptable Losses`, `Salvage`…), **22** à `["unit"]`, et **une** les deux (`Decree of Unity`,
      ven-131-166). Aucune ligne n'a été écrite pour ça — c'est une vérification, pas un travail.

<a id="le-gear-orphelin"></a>
**✅ ET LE TROISIÈME CONSTAT DE LA 323.7 EST ÉCRIT DEPUIS LE 2026-08-26 (task-38)** — « *Recall all
Unattached non-Unit Gear … at Battlefields* », c'est-à-dire la 149.3. Il était nommé et non écrit
sous le motif « *rien ne s'y range (task-06)* », exact tant qu'un Gear ne pouvait pas atteindre le
Board ; il le peut, et il y a **deux** façons d'en trouver un à un Battlefield alors même que la
149.2 ne l'y laisse pas poser : son porteur y a marché (719.3.a, `StandardMove` emmène les
attachés), puis son porteur est mort (719.5, `detachFromAbsentTopMost()` coupe le lien deux
sous-étapes plus haut).

**`detachFromAbsentTopMost()` le PROMETTAIT déjà** — « *c'est la 323.7 qui décidera plus tard de le
rappeler à sa Base, puisqu'il est devenu un « unattached non-Unit Gear at a Battlefield »* » — et
rien ne le faisait. C'est un docblock qui décrivait une règle voisine plutôt que le code voisin, et
c'est le genre d'écart qu'aucun test ne trouve : la promesse était vraie de la 323.7, fausse de son
implémentation.

<a id="pas-la-might"></a>
**⚠️ LA PREMIÈRE RÉDACTION LISAIT LA MIGHT, ET ELLE A FAIT ROUGIR ONZE TESTS.** Le prédicat évident
était `UnitMight::of() === null`, en s'appuyant sur le `#null` de cette interface — « *`null` veut
dire « ce n'est pas une Unit », jamais « je ne sais pas »* ». Ce `null` est exact du **corpus**, et
la moitié du dépôt monte ses plateaux sur des identifiants que `DeclaredCharacteristics` ne décrit
pas : une garnison entière est partie à la Base.

**Ce que ça apprend vaut plus que la ligne, et ce n'est écrit nulle part ailleurs** : un aveu est
sûr **là où il est lu**, et pas en soi. La 323.5 tire du même `null` une **inaction** (« ne la tue
pas »), donc un défaut d'information y est inoffensif ; la 323.7 en aurait tiré une **action**. Un
aveu ne se recycle pas d'un appelant à l'autre sans relire ce qu'il fait faire.

**Le prédicat retenu ne demande rien au corpus** : `detachFromAbsentTopMost()` **rend** ce qu'elle
vient de détacher, et c'est exactement la population de la 149.3 — un objet qui était attaché n'est
pas l'unité que la 141.1.a.1 met là. La 149.3 dit « *for any reason* » et ce moteur n'en a qu'une ;
l'autre que la règle prévoit (« *unless an effect specifies otherwise* », 149.2) n'a **aucun
producteur**, et le geste direct est refusé par `PlayCard::assertLocation()`.

### Un Gear se joue et s'équipe, vu dans un navigateur — déménagé de `.agent/plateau.md`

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
