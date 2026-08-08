# Étape 12 — journal de chantier

> **L'état officiel de l'étape est dans [`roadmap.md`](roadmap.md#etape-12)**, qui reste le seul
> endroit du dossier disant ce qui n'existe pas encore. Ce fichier porte le **chemin** — le
> découpage en tâches, ce que chacune vérifie et ce qu'elle a trouvé — et disparaît quand l'étape
> est livrée. Même contrat que [le journal de l'étape 6](etape-6-journal.md), et que celui de
> l'étape 11, replié dans la roadmap le 2026-08-07.
>
> Les cinq interdits de l'étape sont dans [`roadmap.md`](roadmap.md#etape-12) et ne sont pas
> recopiés ici.

**Objet : un index inversé `provides` / `requires` sur tout le pool**, pour relier les cartes par
lookup au lieu de les comparer. C'est l'inventaire que l'[étape 10](roadmap.md#etape-10-pause)
attendait sans le savoir, et c'est ce que `PROJECT_GUIDELINES.md` §5.3 spécifie depuis le début.

> **Le cadrage a été corrigé le jour même.** Sa première version ne retenait qu'**une** des cinq
> natures d'interaction de §5.2 — l'appariement effet/événement — et concluait à tort qu'une
> synergie de ressource (`Vi, Destructive` et la trash) était invisible à un index de cartes. Elle
> a sa ligne, *Cost-enabling*, et le coût de Vi est modélisé. Seul le remplissage **passif** par
> les règles reste hors de portée. Détail : [roadmap](roadmap.md#etape-12-specifie).

<a id="reprise"></a>
## Reprise — mesurer, pas se souvenir

```bash
make start && make test && make stan
make ast-report LIMIT=5     # unresolved 0, unparsed 0, gaps : 2 sites SILENT_DISCARD connus
git log --oneline -8
```

| # | Tâche | État |
|---|---|---|
| [0](#t0) | Ce qui est déjà là, et le seul chaînon manquant | **fait** (2026-08-08) |
| [1](#t1) | Les tables de correspondance, à commencer par **effet → événement** | **fait** (2026-08-08) |
| [1b](#t1b) | L'**index** lui-même : une passe O(n) sur le pool | à faire |
| [2](#t2) | Dériver les interactions d'un deck **par lookup**, et **compter** | à faire |
| [3](#t3) | Le **multiplicateur**, et pourquoi c'est un plafond | à faire |
| [4](#t4) | Ce que la chaîne **rend**, en unités comptables | à faire |
| [5](#t5) | Les gardes, et la remesure | à faire |

---

<a id="t0"></a>
## 0. Ce qui est déjà là — **fait** (2026-08-08)

Rien de ce qui suit n'est à re-dériver.

| Fait | Où |
|---|---|
| les cinq natures d'interaction | `PROJECT_GUIDELINES.md` §5.2 — elles n'ont pas à être inventées |
| la forme de l'index | §5.3 : `provides`/`requires` → cartes, **une passe**, puis lookups |
| l'événement qu'une capacité surveille | `TriggerNode.events`, vocabulaire fermé `EventId` |
| l'effet qu'une carte produit | `effectId`, vocabulaire fermé de l'`EffectDictionary` |
| le coût qu'une capacité consomme | `costs` — `resource`, `exhaust`, `recycle` ; les 242 en sont pourvues |
| le mot-clé qu'une carte **accorde** | `grantedKeywordId`, lu depuis l'[étape 8](roadmap.md#etape-8) |
| **l'identité de la cible entre deux étapes** | `bindingId` / `targetBindingId` — c'est ce qui prouve un `ready` sur *la carte qu'on vient de bouger* |
| la méthode d'appariement | l'[étape 3](roadmap.md#etape-3) l'applique déjà sur l'axe **zone** : 50 combos `recursion` |
| ce qu'une chaîne ne pourra pas rendre | le Might — l'[étape 8](roadmap.md#etape-8) compte des copies, jamais des points |

<a id="t0-cas"></a>
### Le cas de référence, vérifié artefact en main

`Traveling Merchant` (ogn-185-298) est `triggered` sur `move_completed`, effet `cost_gated` :
coût `discard 1`, puis `draw 1`.
`Ride the Wind` (ogn-173-298) fait deux étapes : `move` sur `binding_208`, puis `ready` sur
`targetBindingId: binding_208` — **la même carte**.

D'où trois mouvements pour deux cartes, donc **3 pioches et 3 défausses**. Attendu de l'étape sur
ce couple, et le premier chiffre qu'un garde devra tenir.

<a id="t0-manquant"></a>
### Le seul chaînon manquant

**Aucune table ne relie un effet à l'événement qu'il produit.** Le dictionnaire d'événements a
pourtant déjà remarqué le couple : la description de `unit_readied` dit *« Distinct from the
existing 'ready' EffectDictionary entry »*. Il note la distinction et n'établit pas le lien.

---

<a id="t1"></a>
## 1. Les tables de correspondance — **faite** (2026-08-08)

**Livrée** : `Resources/Knowledge/EffectEventMap.json`, 41 liens couvrant les 41 entrées de
l'`EffectDictionary` — 24 `produces`, 2 `suppresses`, 15 `none` — sur **75 numéros de règle
distincts**, chacun vérifié à la lecture du document. Garde : `EffectEventMapTest`, 6 tests.

| Ce que la table dit | Combien | Exemple |
|---|---|---|
| `produces` | 24 | `kill` → `permanent_killed` (428.1.a.1.b) |
| `suppresses` | 2 | `counter` supprime `card_played` (425.1.b) |
| `none`, cité | 15 | `skip` → ∅ parce que 443.2.a **interdit** le déclenchement |

Six d'entre eux mènent à un événement déclaré `triggerable: false` (`detach`, `banish`,
`channel`, `burn_out`, et les deux faces de `control_changed`) : le lien est réel, aucune
capacité du corpus ne s'y accroche. C'est une information pour la 1b, pas une anomalie.

Chaque nature de §5.2 demande de dire **ce qui répond à quoi**. Commencer par celle dont l'absence
est la plus nette — effet → événement — et n'ouvrir les suivantes qu'une fois celle-là mesurée.

- [x] Un lien par **numéro de règle**, jamais par ressemblance de nom : `move` → `move_completed`
      (**453**), `discard` → `card_discarded` (422), `draw` → `draw` (413), `ready` → `unit_readied`
      (415). Une entrée sans règle citée est une supposition, et le dossier en refuse le principe.
- [x] **Un effet peut ne produire aucun événement déclenchable**, et c'est une réponse : la table
      dit ce qu'elle sait, elle ne complète pas les trous.
- [x] Vocabulaire **fermé** des deux côtés, donc un garde qui balaie : tout `effectId` inconnu de
      l'`EffectDictionary`, tout `eventId` inconnu de l'`EventDictionary`, est une erreur bruyante.
- [x] **Chaque lien porte sa condition**, citée et non exécutable : `stun` → `unit_stunned` *sauf
      sur une unité déjà Stun* (423.1.a.1). C'est la moitié négative du règlement, et elle est la
      plus utile — voir [ce que la vérification a trouvé](#t1-448).

<a id="t1-448"></a>
### La première vérification a démenti l'énoncé, et quatre citations avec lui

Le `(448)` ci-dessus était faux et vient d'être corrigé. 448 dit que *les joueurs peuvent* utiliser
le Standard Move ; l'action est **420**, sa définition **446**, et son achèvement — le seul moment
où un `move_completed` a un sens — est **453**. La même erreur avait déjà essaimé dans les
dictionnaires, tous corrigés le 2026-08-08 :

| Entrée | Citait | Dit en réalité |
|---|---|---|
| `move_completed`, description | 448 | **453** — « When a Move action is complete, perform a Cleanup » |
| `move_completed`, condition | 441.2 | **446.2** — 441 est *Empower* |
| `returned`, description | 449-453 | **454-458** — 449-453 sont les règles du **Move** |
| `recall` (EffectDictionary) | 449–453 | **454–458**, dans l'entrée dont tout l'intérêt est qu'un Recall n'est *pas* un Move |
| `recalled`, description | « to its owner's **hand** » | **455** : vers sa **Base**. La main, c'est `returned` |
| `control_changed`, description | 187 | **188** (section *Control*) / **189**. 187 décrit les caractéristiques d'un token |

<a id="t1-garde"></a>
### Et le garde qu'on croyait tenir ne tient pas

Le réflexe, en découvrant six citations fausses, est d'écrire un balayage qui vérifie que chaque
numéro cité **existe** dans le document. **Il n'aurait attrapé aucune des six.** 448, 441.2,
449-453, 187 existent tous — ils parlent simplement d'autre chose. `467` et `188` sont même des
**titres de section** et non des règles, donc les citer est légitime : un balayage naïf les aurait
signalés à tort, ce qui est la deuxième façon de rendre un garde inutile.

Ce qui est automatisable est donc **l'identifiant** (`effectId` inconnu de l'`EffectDictionary`,
`eventId` inconnu de l'`EventDictionary`), et rien d'autre. La citation, elle, se vérifie à la
lecture — c'est le travail fait ci-dessus, pas une passe de code. Le dire ici évite qu'un garde
vert soit pris pour une table vérifiée : les trois rapports CardAst ont déjà appris cette leçon,
un artefact structurellement valide pouvant être sémantiquement faux.

<a id="t1-fuite"></a>
### La fuite que ce garde-là, lui, a trouvée : `lose_control`

Écrire la table oblige à énumérer le vocabulaire, et l'énumération a rendu **38 `effectId`
employés par le corpus pour 40 déclarés — dont un employé qui n'était déclaré nulle part**.

`EffectVerbMap` produit `lose_control` sur `Hostile Takeover` (sfd-202-221, « Take control of an
enemy unit at a battlefield »), avec un canonical de Lexicon distinct de `lose` — lequel vaut
« dépenser un buff » (702.2.b) — précisément pour ne pas entrer en collision avec lui. Le
commentaire du parseur cite même la règle 189. **Seule l'entrée de dictionnaire manquait.**

Aucun des trois rapports ne pouvait le voir, et la raison mérite d'être retenue : ils lisent tous
ce que la grammaire a **perdu**, jamais ce qu'elle a **inventé**. Un identifiant hors vocabulaire
ne produit ni `UNRESOLVED_NODE`, ni `_unparsedContext`, ni `SILENT_DISCARD` — il produit un
artefact impeccable qui nomme une mécanique qu'aucun dictionnaire ne définit, donc qu'aucune table
ne pourra jamais apparier. C'est le trou exact que `PROJECT_GUIDELINES.md` interdit en principe 3
et que rien ne surveillait.

Corrigé en **étendant le dictionnaire** (`EffectDictionary` 1.9 → 1.10, entrée `lose_control`
placée à côté de `gain_control` dont elle est le versant), jamais en tordant la table. Et le
balayage manquant est désormais écrit : `EffectEventMapTest::test_no_artifact_names_an_effect_the_dictionary_does_not_declare`,
qui lit les 1 180 artefacts, y voit 38 identifiants distincts, et se saute explicitement si les
artefacts sont absents plutôt que de passer au vert sur zéro fichier.

### Ce que le règlement dit action par action, et qu'il fallait lire pour le savoir

Les liens **positifs** sont énoncés là où on les attend (419.4.a pour `play`, 422.1.b pour
`discard`, 440.1.a pour `burn`, 428.1.a.1.b pour `kill`). La moitié **négative** ne l'est pas, et
c'est elle qui décide de la forme de la table :

| Règle | Ce qu'elle interdit |
|---|---|
| **456.1** | un `recall` ne déclenche **aucune** capacité déclenchée par un Move → `recall` = ∅ *écrit*, pas déduit d'un silence |
| **425.1.b** | une carte contrée n'est pas considérée comme jouée : `counter` **supprime** `card_played` |
| **423.1.a.1** | `stun` sur une unité déjà Stun : l'action a lieu, l'événement non |
| **426.1.c** | idem pour `buff` sur une unité déjà buff |
| **424.2.b** | montrer une information privée n'est pas `reveal` |
| **417.1.e.1** | des dégâts entièrement prévenus ne déclenchent rien |
| **443.2.a** | ce qui est `skip` ne déclenche rien |

---

<a id="t1b"></a>
## 1b. L'index lui-même — à faire

- [ ] **Une passe sur le pool, O(n)**, produisant `provides` → cartes et `requires` → cartes. C'est
      la lettre de §5.3, et le principe 6 en fait un non-négociable.
- [ ] **Un artefact généré**, jamais écrit à la main, et régénérable — même statut que
      `Resources/Knowledge/CardAst/`, qui est gitignoré pour cette raison exacte.
- [ ] Il **dérive** de l'AST et n'ajoute aucune connaissance : tout ce qu'il contient doit être
      retrouvable dans un artefact. Un index qui saurait quelque chose que l'AST ignore serait une
      seconde source de vérité.
- [ ] Les clefs sont les vocabulaires fermés existants — pas un troisième dictionnaire.
- [ ] **Une clef de zone porte son propriétaire.** `provides: trash` ne veut rien dire : `kill` sur
      une unité adverse remplit la trash **adverse** (056.2), et c'est le plus gros des trois
      producteurs — 41 cartes. Perdre le propriétaire relierait des producteurs à des consommateurs
      à travers les sièges. `ZoneRefNode.owner` le porte déjà dans l'AST ; le reperdre à
      l'indexation serait l'erreur que l'[étape 11](roadmap.md#etape-11-nom) a payée sur le filtre
      de nom.
- [ ] **Trois producteurs ne sont pas un producteur.** `discard` (39 cartes) coûte une carte en
      main, `burn` (9) coûte une pioche future, `kill` (41) coûte une présence. Les additionner
      dirait qu'un deck alimente sa trash sans dire ce qu'il paie pour ça.

---

<a id="t2"></a>
## 2. Dériver les interactions d'un deck, et compter — à faire

- [ ] **Par lookup dans l'index**, jamais en croisant les cartes du deck deux à deux : ça
      marcherait sur 40 cartes et serait le mauvais code au mauvais endroit (principe 6).
- [ ] **Mesurer le corpus avant de se réjouir.** L'[étape 3](roadmap.md#etape-3) s'est démentie
      exactement là : elle supposait que dériver les groupes comblerait le silence du KPI 6, et le
      corpus a répondu que l'axe tribal est étroit — 62 cartes sur 1 180. Le nombre de chaînes
      réellement portées par les 34 decks est le résultat de cette tâche, pas son décor.
- [ ] Une chaîne dont les deux cartes sont dans le même deck n'est pas une chaîne **jouable** : la
      distinguer d'un appariement de corpus.

---

<a id="t3"></a>
## 3. Le multiplicateur, et pourquoi c'est un plafond — à faire

- [ ] Le `ready` sur **le même binding** est ce qui multiplie ; sans lui la chaîne vaut un coup.
- [ ] Le nombre rendu est une **borne haute**, assumée comme telle : trois mouvements supposent
      qu'il y ait où aller. Même discipline que `payable`, `maxUses` et le plancher de coût.
- [ ] Un plafond publié sans être nommé comme tel est le mode d'échec de toute cette famille — il
      se lirait comme une promesse.

---

<a id="t4"></a>
## 4. Ce que la chaîne rend — à faire

- [ ] En **unités comptables** : pioches, défausses, coût réduit, exécutions supplémentaires.
- [ ] **Pas de Might**, et pas d'agrégat de natures différentes : trois pioches et trois défausses
      sont deux chiffres, jamais une note.
- [ ] Une défausse est un **coût** ici (`cost_gated`), donc un rendement net se dit en deux
      colonnes, pas en une soustraction — une carte défaussée n'est pas une carte piochée en moins,
      elle atterrit dans une zone que trois autres cartes du même deck exploitent.

---

<a id="t5"></a>
## 5. Les gardes, et la remesure — à faire

- [ ] Le couple `Traveling Merchant` × `Ride the Wind` rend 3, et un garde le dit en valeur.
- [ ] Un balayage, pas une liste : toute chaîne dérivée passe le garde, donc la suivante est
      couverte dès que le corpus l'apporte.
- [ ] Vérification **par mutation** — la discipline que l'étape 11 a payée six fois.
- [ ] `make deck-remeasure` puis `make deck-baseline`. Un diff qui n'est que `generatedAt` se jette
      ([la règle](corpus-baseline.md#diff-horodatage)).

---

<a id="hors-perimetre"></a>
## Hors périmètre, et pourquoi

- **La synergie de ressource** (`Vi, Destructive` convertissant la trash en Might). Ses producteurs
  ne sont pas des cartes mais des règles — un sort qui se résout va au trash (425.1.a.1), une unité
  qui meurt aussi (428.1) — donc aucun appariement de cartes ne la voit. Détail et raison :
  [roadmap](roadmap.md#etape-12-deux-natures).
- **L'ordre d'exécution d'une chaîne.** Savoir que A doit précéder B demande d'évaluer un plateau.
  Cette étape rend l'ensemble et le plafond, pas la séquence.
- **Le playbook lui-même**, qui est l'[étape 10](roadmap.md#etape-10) et reprend après celle-ci.
