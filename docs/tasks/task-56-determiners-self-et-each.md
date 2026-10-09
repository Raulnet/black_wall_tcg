# Task 56 — les determiners `self` et `each` : agir sans DÉSIGNER

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 3 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-02, PREMIÈRE task du plan 5 — affectée à OPUS** (décision du 2026-08-31 :
toutes les tranches moteur vont à Opus). **Discipline de contexte** : jamais un fichier
>400 lignes ni une sortie volumineuse en entier ; `grep`/`sed -n` ; coverage par
`--format=json --output=fichier` + python filtré ; `make test` par `tail -5`. **Règle
transverse** : rejoue la mesure d'entrée ; contradiction de périmètre → arrêt et rapport.

## Le fait

Deux formes de cible que le Process of Play n'a **pas à demander** :

- **`determiner: self`** — l'instruction agit sur sa propre SOURCE (« *ready me* », « *buff
  me* », « *I get +2 [M]* »). Rien à désigner : l'objet est connu avant que la question ne se
  pose. Le mécanisme existe depuis la task-41 — `EffectStep` `#la-quatrieme` (`onSource`), écrit
  pour les 64 nœuds `empower` dont la 827.1.b.1 déclare que « this » n'est **pas** une cible.
- **`determiner: each`** — l'instruction s'applique à TOUS les objets qui satisfont le filtre
  (« *deal 1 to each enemy unit* »). La **355.10.d** dit que « each » n'est pas un ciblage,
  donc pas d'attente, pas de candidates à l'annonce, pas de mistargeting (359.3.e sans objet).

## Mesure d'entrée (2026-09-02, `main` vert 2 281/41 466/0, coverage 23/165/992, inert 7 — à REJOUER)

En PREMIER obstacle (`targeting_effect`), **35 cartes** :

- `determiner:self` = **16** : `modifier` 8, `ready` 4, `buff` 3, `grant_keyword` 1
- `determiner:each` = **19** : `deal_damage` 6, `modifier` 4, `return` 2, `ready` 2, `kill` 2,
  `grant_keyword` 2, `heal` 1

Hors périmètre mesurés à côté : `up_to` ~8 (355.13, un choix 0..N), `any` ~6, `exactly` 1, les
`filter:*` (excludes/tags/statComparisons/…) chacun sa ligne. D'autres cartes tomberont PLUS
PROFOND en entrant — la somme close le dira.

## Références

`EffectStep` `#la-quatrieme` (le pas `onSource` — RÉUTILISER, jamais un second),
`RiftboundEffectCompiler::requirement()` (le refus actuel par la forme),
`RiftboundTargetView::admits()`/`legalFor()` (l'évaluateur d'éligibilité — le MÊME pour `each`,
`#jamais-deux-listes`), `EffectExecutor` (l'application à un ensemble lu à la résolution),
`LayersResolver` (un `modifier:self` sur une passive est DÉJÀ ailleurs — ne pas confondre avec
la portée `self` des passives, refusée par la task-43 `#pas-la-portee-self`). Règles : 355.9,
355.10.d, 355.15, 359.3.e, 136.2.d.

## Spécification

1. **⚖️ n°1 (tranché) — `self` compile en pas `onSource`**, la forme de la task-41, jamais une
   `requirement`. La règle qui fonde « me = la source » se RELIT au règlement avant d'écrire
   (la 827.1.b.1 le dit pour Empower ; trouver la forme générale — 355.9 dit ce qu'est cibler,
   « me » n'en est pas). Un `self` accompagné d'une `reference` qui n'est ni nulle ni `role:
   self` reste refusé (la liaison de la 359.3.e.14 — le resserrement `namesItsSource()` de la
   task-53, à ne pas défaire).
2. **⚖️ n°2 (tranché) — `each` se lit à la RÉSOLUTION** : l'ensemble des objets satisfaisant le
   filtre est énuméré au moment où l'instruction s'exécute, par le MÊME évaluateur que les
   candidates d'une cible (355.9.b pour `enemy`/`friendly`, les filtres existants), jamais un
   second. Ensemble vide = l'instruction ne fait rien, sans erreur (rien n'est « ignoré » au
   sens de la 359.3.e — il n'y a pas de cible). Ordre d'application : l'ordre du plateau,
   déterministe ; si une règle impose un ordre, la citer, sinon le dire en docblock.
3. **Refus par leur nom, chacun mesuré** : `up_to` (355.13 — une attente multi-désignation, task
   à part), `any` (MESURER ce que la grammaire entend par ce determiner — si la forme est
   ambiguë ou plurielle, refus par son nom avec le constat), `exactly`, chaque `filter:*` non
   lu. Un `each` dont le filtre porte une forme non servie par l'évaluateur reste refusé sur le
   FILTRE (`targeting_effect: {effet}:filter:{forme}`), jamais accepté à moitié.
4. **Attention aux faux frères** : un `modifier:determiner:self` dans une capacité STATIC est la
   portée `self` des passives — refusée par la task-43 (`#pas-la-portee-self`, quatorze montants
   dérivés + `Crimson Pigeons`) et ce refus est DATÉ par un test : ne pas le rouvrir ici. Le
   périmètre de cette task est l'instruction EXÉCUTÉE (spell effect, triggered, activated),
   jamais la passive.
5. **`grant_keyword:self`/`:each`** passent par `GrantableKeywords` : un mot-clef inconnu de la
   famille reste refusé par son nom (le mouvement de la task-43 T3).

### Mesures de fin

Coverage avant/après (somme close : 35 = entrantes + refus nommés + plus profond, au chiffre
près), les deux listes de corpus, les neutralisés, `game:measure` Lux/Garen graine par graine +
une paire choisie sur ce que le deck JOUE (vérifier les 36 listes AVANT — densité de plateau,
pas de liste). Avant par WIP-commit (`git checkout HEAD~1 -- src/`), jamais `git stash` nu.
`make test`/`test-suites-check`/`stan` (baseline inchangée)/`cs`/`rules-check` après
régénération du census. **`make db-e2e`** — la task-55 a montré qu'une capacité qui se met à
crier déplace un plateau pré-monté par le MONTAGE : vérifier, re-dériver si besoin (précédent
task-23/40 T3). Documentation : dossier (« livrée », écarts mesurés), `.agent/moteur.md`
(`#duree-cpu-56`), bloc `effects:coverage` du `CLAUDE.md` racine, vocabulaire.

## Hors périmètre — nommé

`up_to` (355.13), `any`/`exactly` (mesurés puis refusés par leur nom), les `filter:*` non lus
(chacun sa ligne), la portée `self` des passives (task-43, refus daté), `replacement`/`[Flow]`/
`[Repeat]`/`choose` (le plan 5 et sa réserve), tout JS/CSS (un `each` ne pose aucune question —
vérifier que rien de servi ne change de forme, et nommer ce qui manquerait sans l'écrire).

## Tranche LIVRÉE (2026-09-02)

`riftbound:effects:coverage` rend **23 / 165 / 992 → 29 / 177 / 974**, déclencheurs neutralisés
**7 INCHANGÉ** (`unit_stunned` ×6, `card_seen_while_looking` ×1), listes de corpus
**86 / 95 → 91 / 100**, l'ÉCART restant à **9**. Le vocabulaire du rapport ne bouge d'**AUCUNE
ligne** : cette task n'écrit aucun handler — elle apprend au compilateur à désigner l'objet
autrement.

**LA SOMME SE REFERME AU CHIFFRE PRÈS — 35 = 18 + 3 + 14** :

| Ce qui arrive aux 35 | Combien | Détail |
|---|---|---|
| **entrent** | **18** | 6 jouables (`ogn-022-298` Thermo Beam, `ogn-233-298` Grand Strategem, `ogs-024-024` Decisive Strike, `sfd-147-221` Downwell, `sfd-204-221` On the Hunt, `unl-180-219` The Ruination) et 12 exécutables (`ogn-148-298`, `ogn-190-298`, `ogn-197-298`/`a`, `ogn-202-298`/`a`, `ogs-006-024`, `sfd-020-221`/`a`, `sfd-047-221`, `sfd-210-221`, `ven-009-166`) |
| refusées **par leur nom** | **3** | `deal_damage:each:zone:battlefield` — la 355.10.b et la 355.10.d ne se distinguent pas dans l'artefact (voir ci-dessous) |
| refusées **plus profond** | **14** | 8 changent de catégorie, 6 restent sous `targeting_effect` **sur leur FILTRE** |

Les huit qui changent de catégorie : `ogn-078-298`/`a` (Lee Sin, Ascetic) → `unsupported_ability`,
`ogn-223-298` (Peak Guardian) → `unsupported_node`, `sfd-053-221` (Janna, Savior) →
`unsupported_effect`, `ven-092-166`/`a` et `ven-177-166` (Renekton, Brute) →
`unsupported_keyword`, `ven-125-166` (Hungry Wolf) → `unsupported_node`. Le croisement se
referme : `targeting_effect` compte **69 → 43** cartes, soit **−26 = 18 entrantes + 8 déplacées**,
les six dernières restant dans la même catégorie sous un détail plus précis.

### Ce que la task N'A PAS assoupli — les refus par leur nom, chacun mesuré

| Forme | Cartes | Ce qu'il faudrait |
|---|---|---|
| `determiner:up_to` | **7** (`buff` 2, `return` 2, `deal_damage`/`move`/`ready` 1) | 355.13 — une attente **multi-désignation**, une task à part |
| `determiner:any` | **6** (`deal_damage` 2, `move` 2, `kill`/`return` 1) | la grammaire n'y dit pas combien d'objets — refusé par son nom |
| `determiner:exactly` | **1** (`modifier`) | idem |
| `filter:*` non lus | **25** (`excludes` 10, `statComparisons` 8, `namedConditions:*` 3, `tags` 2, `domainIds` 1, `hasKeywordIds` 1) | chacun sa ligne, chacun son travail |
| `grant_keyword:{mot}` | **15** (`deflect` 6, `weaponmaster`/`temporary`/`quick_draw`/`accelerate` 2, `vision` 1) | `GrantableKeywords` ne connaît pas le mot — le mouvement de la task-43 T3 |
| **la portée `self` des PASSIVES** | **4** (`static:target:self`) | **le refus DATÉ de la task-43 n'est pas rouvert** (`#pas-la-portee-self`), et les cinq `static:target:each:any` non plus |

### ⚠️ `each:zone:battlefield` est refusé par son nom, et le motif est une AMBIGUÏTÉ de l'artefact

La **355.10.b** dit qu'« *all units at **a** battlefield* » **cible** le battlefield ; la
**355.10.d** dit qu'« *all units at battlefields* » ne cible rien. L'artefact écrit la **même**
forme (`determiner: each`, `zone: battlefield`) dans les deux cas, donc l'accepter ferait résoudre
sans désignation une instruction que la règle fait désigner. Trois cartes le portent, toutes en
`deal_damage` (`Flurry of Blades`, `Unchecked Power` au pluriel ; `Firestorm`, `Bullet Time` au
singulier) — c'est-à-dire que le corpus **écrit les deux sens sous une seule forme**, et que le
travail qui l'ouvrira est une **grammaire**, pas un moteur.

### ⚠️ ÉCARTS AU CADRAGE, nommés

1. **`all` est refusé par son NOM et non traité comme un `each`.** Mesuré avant d'écrire :
   le corpus écrit **3** nœuds `all` contre **161** `each`, donc l'assimiler aurait ouvert trois
   cartes sur une forme que la grammaire distingue — la mesure décide, pas l'analogie.
2. **`ExecutableEffect::mayNameItsSource()` gagne DEUX effets et non un.** Le cadrage ne nommait
   que le `modifier` ; la mesure rend **`ready`** (55 nœuds) et **`buff`** (18) dans la même forme.
   `deal_damage` (2 nœuds), `kill` (10) et `heal` (0) butent tous **plus tôt** et n'ont donc pas
   de branche — la stance « aucune machinerie sans entrée ».
3. **Le `self` d'une `ModifierInstruction` est fondé sur la 355.10.d et non sur la 827.1.b.1.**
   Le cadrage citait la règle d'Empower ; elle dit « *this* n'est pas une cible » **pour ce
   mot-clef-là**. La règle générale est la 355.10.d — « *programmatically selected … rather than
   chosen* » —, et c'est elle que le docblock cite.
4. **Le motif de `Peak Guardian` n'est pas celui d'une première rédaction** : sa carte dit
   « *buff me. Then, if I am at a battlefield, buff all other friendly units there* », donc son
   `buff:determiner:self` compile et c'est son `conditional:named:is_at_battlefield` qui la
   retient (`unsupported_node`), jamais le `each` de sa seconde phrase.
5. **Les deux listes de corpus bougent de CINQ chacune et l'écart ne bouge pas** (86/95 → 91/100,
   **9** pour la seconde fois) : les cinq entrantes des deux côtés (`ogn-197-298`/`a` Teemo Scout,
   `ogs-006-024` Lux Illuminated, `sfd-020-221`/`a` Draven Vanquisher) ne **ciblent** pas depuis
   une main — leur `self` désigne leur propre source. Les treize autres sont dehors pour le
   **paiement** (un Power Fury / Order / Body / Chaos / Calm que les runes Mind du balayage ne
   produisent pas), sauf `sfd-210-221` (Hall of Legends), qui est un **Battlefield**.
6. **Les auditeurs de désignation passent de 4 à 8** — `ogn-148-298`, `sfd-020-221`,
   `sfd-020a-221`, `ven-009-166` écoutent `gains_attacker_designation` et compilent désormais.
   Le test daté `#designations-sans-auditeur` de la task-40 en tenait le zéro ; il est repris pour
   ce qu'il mesure réellement (les écoutantes qui compilent), et non affaibli.

### ⚠️ UN PLATEAU PRÉ-MONTÉ A DÛ ÊTRE RE-DÉRIVÉ, et deux autres ont bougé sans le dire

`make db-e2e` a refusé `attaque-cible` au pas 81 : **les deux listes de la paire de référence
portent une entrante** (`Lux, Illuminated` ×2 et `Decisive Strike` ×2), donc la partie CPU dont ce
plateau était dérivé n'existe plus. C'est le précédent de la task-23 tranche 1, à la lettre.

La re-dérivation est celle de la task-40 mot pour mot — trente parties `Garen` / `Lux`,
`session_decisions` interrogée pour le seul choix de cible d'une **capacité** du siège 0 : la
graine 14 n'en pose plus aucun, **cinq autres** en posent un (4, 5, 15, 22 — toutes sur
`Crackshot Corsair`), et la **15** est retenue parce qu'elle est la plus courte. **462 pas → 158**,
et le parcours n'a pas eu une ligne à réécrire : il relit la question servie plutôt que de la
supposer.

**⚠️ HUIT décisions du relevé CPU ne sont PAS rejouables par un humain**, et c'est le
renseignement de la re-dérivation : ce sont des `chain:pass_priority` (338.1.b) et des
`showdown:pass_focus` (347.2) que le **Smart Pass** accomplit pour un siège humain sans rien lui
demander. Un siège CPU les consigne, un joueur ne les voit jamais — donc « recopier les décisions
du siège 0 » n'est pas une transcription, c'est une transcription **moins ce qu'un humain n'a
jamais à répondre**.

**ET DEUX AUTRES PLATEAUX ONT BOUGÉ SANS ROUGIR** — `cible-attendue` 123 → **131** et
`move-et-showdown` 117 → **125**, les deux de la graine 26001 sur la même paire. Tous leurs
checkpoints tiennent : ce qu'un checkpoint affirme est un **état**, jamais un compte de pas — la
leçon de la task-40 tranche 3, vérifiée une seconde fois.

### Les gardes

`make test` **2 292 / 41 509 / 0 échec** (`main` : 2 281 / 41 466 / 0), `make test-suites-check`
vert (2 292 = 1 472 + 218 + 499 + 103), `make stan` sans erreur et
**`phpstan-baseline.neon` inchangé**, `make cs` 0 fichier sur 783, `make rules-index` +
`make rules-check` verts (19 288 citations, 1 209 règles, **97** numéros inexistants — inchangé),
`make db-e2e` vert sur les huit plateaux, `make js-check` vert.

**⚠️ DEUX ÉCARTS D'ENVIRONNEMENT, ni l'un ni l'autre imputable à la task :**

1. **`tests/Api/DeckChainsControllerTest` — 15 échecs dans un worktree frais**, vérifié avec le
   `src/` de `main` (`git checkout HEAD~1 -- src/`). La cause est un **dérivé gitignoré** que seul
   un clone complet porte : `Resources/Knowledge/InteractionIndex.json`, que
   `riftbound:index:build` reconstruit — le cas de `var/e2e-stage.json` que le `CLAUDE.md` racine
   nomme déjà. Rien à commiter.
2. **Trois `PHPUnit Notices`** sur `App\Tests\Core\Rule\Import\RulebookVersionTest` (des mocks sans
   attente) — un test du **Core**, sans rapport avec cette task et antérieur à elle.

## Mesures

Blocs déménagés depuis `.agent/mesures.md` le 2026-09-04 (task-62), mot pour
mot, ancres conservées.

<a id="determiners-remesure"></a>
#### ET 29 ET 177 DEPUIS LE 2026-09-02 — task-56, les determiners `self` (355.10.d) et `each` (355.10.d.1)

**C'est la NEUVIÈME façon de bouger ces chiffres, et c'est la première qui n'ajoute AUCUN
handler** : les huit précédentes écrivaient un émetteur, un applicateur, un artefact réparé, une
classification, un prédicat de plateau, un coût, une passive ou un objet sans carte. Celle-ci
n'apprend au compilateur qu'une chose — **désigner l'objet autrement**. Le vocabulaire du rapport
ne bouge donc d'**aucune ligne**, et c'est le contrôle qui le dit : la clef `effects` du
`--format=json` est identique au byte.

| | task-55 | task-56 |
|---|---|---|
| jouables avec effet | 23 | **29** |
| exécutables sans effet | 165 | **177** |
| refusées | 992 | **974** |
| déclencheurs neutralisés | 7 | **7** |
| `targeting_effect` | 69 | **43** |
| `unsupported_ability` | 314 | **316** |
| `unsupported_keyword` | 80 | **83** |
| `unsupported_node` | 243 | **245** |
| `unsupported_effect` | 93 | **94** |
| listes de corpus | 86 / 95 | **91 / 100** (écart **9**) |

**LA SOMME SE REFERME AU CHIFFRE PRÈS — 35 = 18 + 3 + 14** : **dix-huit** entrent (six jouables —
`Thermo Beam`, `Grand Strategem`, `Decisive Strike`, `Downwell`, `On the Hunt`, `The Ruination` —
et douze exécutables), **trois** sont refusées **par leur nom** (`deal_damage:each:zone:battlefield`)
et **quatorze** plus profond, dont huit qui changent de catégorie et six qui restent sous
`targeting_effect` **sur leur FILTRE**. Le croisement se referme aussi : `targeting_effect` perd
**26** cartes = 18 entrantes + 8 déplacées.

<a id="self-nest-pas-une-cible"></a>
**`self` COMPILE EN PAS `onSource`, ET C'EST LA FORME DE LA TASK-41 RÉUTILISÉE TELLE QUELLE**
(⚖️ n°1) : « *me* » n'est pas une cible, donc il n'y a **aucune** `requirement`, aucune attente,
aucun mistargeting — la 355.10.d dit qu'un objet « *programmatically selected … rather than
chosen* » n'en est pas une. `EffectStep` ne gagne **pas** un champ : c'est la **quatrième** façon
de désigner un objet, écrite pour Empower et qui accueille ici deux effets de plus.

**⚠️ ET LA RÈGLE CITÉE N'EST PAS CELLE DU CADRAGE.** Il nommait la **827.1.b.1**, qui dit
« *this n'est pas une cible* » **pour `[Empower]`** ; la règle générale est la **355.10.d**, et
c'est elle que `ModifierInstruction::mayNameItsSource()` cite. Le resserrement
`namesItsSource()` de la task-53 n'est **pas** défait : un `self` accompagné d'une `reference`
qui n'est ni nulle ni `role: self` reste refusé (359.3.e.14, la liaison).

**⚠️ ET DEUX EFFETS ENTRENT, LÀ OÙ LE CADRAGE EN NOMMAIT UN**, mesuré avant d'écrire :
`ready` (55 nœuds) et `buff` (18) portent la même forme que le `modifier` (103 `increase` + 49
`grant_keyword`). `deal_damage` (2 nœuds), `kill` (10) et `heal` (0) butent **plus tôt** et n'ont
donc aucune branche — la stance « aucune machinerie sans entrée » que la task-04 a payée une fois.

<a id="le-meme-evaluateur"></a>
**`each` SE LIT À LA RÉSOLUTION, PAR LE MÊME ÉVALUATEUR QUE LES CANDIDATES** (⚖️ n°2) —
`AffectedObjects`, une interface de `Game/` dont l'unique implémentation de production est
**`RiftboundTargetView`**, celle qui énumère déjà les candidates de la 355.8. C'est
`#jamais-deux-listes` appliqué à un **ensemble** plutôt qu'à une offre : la collecte des zones
(141.1.a.1), le filtre de Location (359.3.f.1) et le prédicat d'admission (355.9.b) sont
**partagés**, et deux façons de dire « quelles unités ennemies sont ici » auraient fini par ne plus
coïncider — le désaccord se lisant comme « l'instruction n'a rien fait ».

**LA SEULE DIFFÉRENCE EST UNE RÈGLE, jamais une commodité** : le budget de `[Deflect]` n'est
**pas** appliqué (`RiftboundTargetView` `#pas-taxe`), parce que la 809.1.c taxe un **ciblage** et
qu'un `each` n'en est pas un. `EffectStep` gagne donc sa **CINQUIÈME** façon de porter l'objet
affecté (`$eachRequirement`), comptée dans la somme d'exclusivité d'`assertCoherent()`.

**UN ENSEMBLE VIDE N'EST NI UN REFUS NI UNE INSTRUCTION IGNORÉE** : la 359.3.e décrit ce qui
arrive à une instruction dont les **cibles** sont devenues invalides, et un `each` n'en a aucune.
« *Deal 1 to each enemy unit* » sur un plateau sans unité ennemie fait donc **ce que le texte
dit** — rien, à personne, sans erreur. L'ordre d'application est celui du **plateau** (aucune
règle n'en impose un), et l'ensemble est **matérialisé avant d'être appliqué** : « *Kill all
gear* » retire ce qu'il vient d'énumérer.

<a id="each-zone-battlefield"></a>
**⚠️ `each:zone:battlefield` EST REFUSÉ PAR SON NOM, ET LE MOTIF EST UNE AMBIGUÏTÉ DE
L'ARTEFACT.** La **355.10.b** fait de « *all units at **a** battlefield* » un ciblage **du
battlefield** ; la 355.10.d dit qu'« *all units at battlefields* » ne cible rien. La grammaire
écrit la **même** forme dans les deux cas, donc l'accepter ferait résoudre sans désignation une
instruction que la règle fait désigner. Trois cartes, toutes en `deal_damage` — deux au pluriel
(`Flurry of Blades`, `Unchecked Power`), deux au singulier (`Firestorm`, `Bullet Time`) : le
corpus écrit les deux sens sous une seule forme, et ce qui l'ouvrira est une **grammaire**.

**ET `all` RESTE REFUSÉ PAR SON NOM**, mesuré plutôt que déduit : le corpus écrit **3** nœuds
`all` contre **161** `each`. L'assimiler aurait ouvert trois cartes sur une forme que la grammaire
distingue — la mesure décide, pas l'analogie.

<a id="les-refus-nommes-tiennent"></a>
**CE QUI RESTE REFUSÉ EST NOMMÉ ET MESURÉ, chacun avec son travail** : `determiner:up_to` **7**
cartes (355.13, une attente multi-désignation), `determiner:any` **6**, `determiner:exactly` **1**,
les `filter:*` non lus **25** (`excludes` 10, `statComparisons` 8, `namedConditions:*` 3, `tags` 2,
`domainIds` 1, `hasKeywordIds` 1), et **15** `grant_keyword:{mot}` qu'aucune famille de
`GrantableKeywords` ne connaît (`deflect` 6, `weaponmaster`/`temporary`/`quick_draw`/`accelerate`
2, `vision` 1) — le mouvement de la task-43 tranche 3.

**⚠️ ET LA PORTÉE `self` DES PASSIVES N'EST PAS ROUVERTE** : `static:target:self` compte **4**
cartes et `static:target:each:any` **5**, tête pour tête. Le refus daté de la task-43
(`#pas-la-portee-self`) tient, et c'est la borne du périmètre — cette task lit l'instruction
**EXÉCUTÉE**, jamais la passive, dont le montant dérivé serait refusé de toute façon par la
dépendance de la 478-479.

<a id="quatre-oreilles-de-plus"></a>
**ET LES AUDITEURS DE DÉSIGNATION PASSENT DE QUATRE À HUIT**, ce que le cadrage n'avait pas
prévu : `ogn-148-298` (Anivia, Primal), `sfd-020-221`/`a` (Draven, Vanquisher) et `ven-009-166`
(Baccai Reaper) écoutent `gains_attacker_designation` et **compilent** désormais. Le test daté
`#designations-sans-auditeur` de la task-40 tenait le zéro des 65 écoutantes ; il est repris pour
ce qu'il mesure réellement — combien d'entre elles compilent — et non affaibli.

<a id="duree-cpu-56"></a>
#### Ce que les determiners y ont changé — remesuré le 2026-09-02 (task-56)

**LA PAIRE DE RÉFÉRENCE BOUGE, et c'est la QUATRIÈME fois de ce dossier** — et pour un motif
neuf : **les DEUX listes portent une entrante**, vérifié AVANT de mesurer. `Lux Proving Grounds`
porte 2 `Lux, Illuminated` (`ogs-006-024`) et `Garen Proving Grounds` 2 `Decisive Strike`
(`ogs-024-024`), donc l'écart mesuré n'est imputable à aucun des deux sièges seul.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-55 (publié, **reproduit**) | 17 / 34 / **24,5** / σ5,2 | 20 / 10 | 497 | 2 326 | 57 | 335 | 12 443 |
| task-56 | 17 / 34 / **23,5** / σ4,5 | **21 / 9** | **506** | **2 433** | **55** | **349** | 12 378 |

`draw` 190 → **186**, `deal_damage` 93 → **91**, `kill` 52 → **50**, et une **quatrième ligne
apparaît** — `modifier:might:increase:this_turn` **0 → 22**, c'est-à-dire `Decisive Strike`, la
seule des deux entrantes qui exécute quelque chose. 0 Burn Out des deux côtés.

`22,31,19,28,25,34,29,27,28,30,19,19,19,27,23,28,21,20,26,28,34,17,26,17,19,34,17,23,24,22`
→ `22,18,19,28,25,21,29,27,28,19,19,19,19,27,23,28,23,20,26,28,34,17,26,17,25,32,17,23,24,22`

**SIX graines sur trente changent de longueur** (2, 6, 10, 17, 25, 26), vingt-quatre sont
identiques, et **une partie change de gagnant**. La ligne « avant » est la valeur **PUBLIÉE** de la
task-55 et elle a été **reproduite au chiffre près** — c'est ce qui rend le contrôle utile.

<a id="la-seconde-paire-est-choisie-sur-ce-quun-deck-joue-56"></a>
**LA SECONDE PAIRE EST CHOISIE SUR CE QUE LE DECK JOUE**, et les **36 listes** ont été balayées
**avant** de choisir — la leçon de `#la-densite-de-liste-nest-pas-une-densite-de-plateau`
appliquée d'entrée. Six listes seulement portent une entrante au MainDeck, et
`Teemo Turbo Tempo` en est la plus dense avec **trois `Teemo, Scout`** (`ogn-197-298`, un
`modifier:determiner:self` déclenché). L'adversaire est `Zed Champion Deck`, qui n'en porte
**aucune**. Le « avant » est pris par **WIP-commit temporaire** (`git checkout HEAD~1 -- src/
config/services.yaml`, mesure, retour) et jamais par un `git stash` nu.

| `Teemo Turbo Tempo` / `Zed Champion Deck` | demi-tours | victoires | cartes | taps | résolutions | `modifier` | choix 422.1.a |
|---|---|---|---|---|---|---|---|
| avant | 17 / 40 / **23,8** / σ6,7 | **15 / 15** | 183 | 696 | 174 | **0** | 92 |
| après | 17 / 40 / **21,5** / σ5,6 | **16 / 14** | **218** | **742** | **215** | **47** | 87 |

**QUARANTE-SEPT résolutions de `modifier:might:increase:this_turn` là où il n'y en avait aucune**,
et **onze graines sur trente** changent de longueur (1, 2, 4, 10, 11, 13, 17, 20, 22, 28, 30).
C'est un `self` qui s'exécute : `Teemo, Scout` se donne sa propre Might, donc l'unité survit à ce
qui la tuait et le deck cesse de subir — les parties raccourcissent (23,8 → 21,5) et l'écart-type
descend, ce qui est le sens attendu d'un camp qui développe.

**⚠️ ET LES DEUX MOITIÉS SONT SÉPARABLES ICI, ce qui est rare** : `Teemo, Scout` entre dans la
**seconde** colonne (elle n'exécute rien à la pose) et ce qu'elle résout est un `self` **déclenché**
— aucune cible n'est désignée de toute la mesure (`Choix de cible` reste à **0** des deux côtés).
C'est la première remesure de ce dossier où un `determiner` déplace une partie **sans qu'aucune
désignation n'ait lieu**.

**Ce que ça ne dit PAS**, et c'est la phrase des vingt-neuf remesures précédentes : rien ici ne
juge une politique. Ce qui est mesuré est le **nombre de cartes jouables** et ce qu'un `self`
applique — et **personne ne CHOISIT** un `self` ni un `each` : ils viennent avec l'instruction, ce
qui rend ces deux relevés indépendants de toute politique pour la seconde fois après la task-55.
