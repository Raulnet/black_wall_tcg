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
make start && make test && make stan   # 825 tests, PHPStan propre, baseline à 771
make ast-report LIMIT=5     # unresolved 0, unparsed 0, gaps : 2 sites SILENT_DISCARD connus
git log --oneline -8

# L'index n'est pas versionné et dérive des artefacts : le reconstruire APRÈS tout
# `riftbound:ast:generate`, sinon les appariements décrivent un corpus qui n'existe plus.
php bin/console riftbound:index:build          # 1 180 cartes, 53 clefs provides, 49 requires
php bin/console riftbound:deck:interactions    # 34 decks : trigger 55, cost 67, le reste à 0
php bin/console riftbound:deck:interactions --deck="Zed Lex 1" --detail   # + ce que ça rend
```

| # | Tâche | État |
|---|---|---|
| [0](#t0) | Ce qui est déjà là, et le seul chaînon manquant | **fait** (2026-08-08) |
| [1](#t1) | Les tables de correspondance, à commencer par **effet → événement** | **fait** (2026-08-08) |
| [1b](#t1b) | L'**index** lui-même : une passe O(n) sur le pool | **fait** (2026-08-08) |
| [2](#t2) | Dériver les interactions d'un deck **par lookup**, et **compter** | **fait** (2026-08-08) |
| [3](#t3) | Le **multiplicateur**, et pourquoi c'est un plafond | **fait** (2026-08-08) |
| [4](#t4) | Ce que la chaîne **rend**, en unités comptables | **fait** (2026-08-09) |
| [5](#t5) | Les gardes, et la remesure | **fait** (2026-08-09) |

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
## 1b. L'index lui-même — **fait** (2026-08-08)

**Livré** : `riftbound:index:build` produit `Resources/Knowledge/InteractionIndex.json`
(gitignoré) en une passe sur les 1 180 artefacts — **53 clefs `provides`, 43 clefs `requires`**.
Le cas de référence de la [tâche 0](#t0-cas) se résout par lookup : `Ride the Wind` est sur
`provides:event:move_completed`, `Traveling Merchant` sur `requires:event:move_completed`, et
aucune des deux n'a été comparée à l'autre.

Il a fallu une **seconde table** pour y arriver : `EffectZoneMap.json`, quelle zone un effet
remplit, laquelle il vide, et de qui — 41 entrées, mêmes règles de citation que la première.
Sans elle l'index aurait lu les `toZone` des artefacts et compté **6** remplissages de trash au
lieu de 65 : la destination d'un `kill` est une conséquence du règlement (428.1, 108.2.b), pas
une propriété écrite carte par carte.

<a id="t1b-cout"></a>
### Un coût est un verbe de jeu, et l'oublier coûtait deux tiers d'un producteur

Première version de l'index : `discard` remplissait la trash pour **14** cartes. La roadmap en
annonçait 39. L'écart n'était pas une erreur de la roadmap — c'était l'index qui ne lisait que
les nœuds d'action, alors qu'un coût porte son verbe dans `kind` et non dans `effectId`.

| Producteur | comme effet | comme coût | total indexé |
|---|---|---|---|
| `discard` | 14 | 12 | **39** |
| `burn` | 8 | 1 | **9** |
| `kill` | 41 | 8 | **65 clefs** (39 `either`, 16 `self`, 10 `opponent`) |

Les deux premiers retombent exactement sur les chiffres de la roadmap. **Le troisième non**, et
c'est un enseignement sur la mesure elle-même : la roadmap disait `kill` 41, ce qui est le compte
des seuls effets, tandis que ses 39 `discard` étaient un compte effets **+** coûts. Les trois
producteurs y avaient été mesurés de deux façons différentes — dans la section qui explique
justement qu'ils ne sont pas interchangeables.

<a id="t1b-cote"></a>
### `either` est une réponse, et c'est le cas majoritaire

Le côté d'une zone se dérive du filtre de contrôleur de la cible. Il n'existe que sur **11 des
42 nœuds `kill`** : 10 `enemy`, 1 `friendly`. Les 31 autres sortent en `either`.

C'est exactement ce que 056.2 rend dangereux : les faire basculer vers `self` par défaut aurait
produit un « moteur de trash personnelle » sur 39 cartes dont la majorité peut viser l'un ou
l'autre siège. Le défaut n'est pas une commodité ici, c'est une affirmation fausse — et elle
aurait été invisible, puisque la clef existe et se remplit.

<a id="t1b-perte"></a>
### Ce que l'index a révélé et qu'aucun rapport ne voyait : **la zone d'origine d'un coût est perdue**

`Vi, Destructive` est l'exemple que la roadmap donne de l'axe Cost-enabling. Son texte imprimé
est *« Recycle 1 from your trash: Give me +1 Might this turn. »* Son artefact porte bien un coût
`recycle` — avec `target.zone: null`, et **le mot `trash` n'apparaît nulle part dans le
fichier**. Zéro diagnostic, zéro `_unparsedContext`.

Mesuré sur tout le corpus : **0 des 76 nœuds de coût porte sa zone d'origine** (19 `discard`,
17 `kill`, 12 `disempower`, 9 `banish`, 9 `spend_buff`, 8 `recycle`, 1 `burn`, 1 `recall`).

Conséquence directe : **l'axe Cost-enabling n'est pas dérivable aujourd'hui côté demande.** Vi
n'a aucune clef `requires:zone:self:trash`, donc rien ne la relie aux 39 cartes qui alimentent
cette pile — le couple que l'étape 12 cite en exemple depuis son cadrage. L'index est complet
pour ce qu'il peut lire ; c'est la lecture qui manque, une couche plus bas.

Ce n'est pas un `SILENT_DISCARD` à instrumenter : rien n'est consommé volontairement, la clause
n'est simplement jamais construite.

<a id="t1b-reparation"></a>
### La réparation, et les 20 cartes qu'elle a failli emporter — **faite** (2026-08-08)

Le trou n'était pas où on l'attendait. `TargetPhraseParser` connaissait déjà trois formes de
complément de zone — `in your/the ZONE`, `from opponents' ZONE`, `from their ZONE` — et **pas**
`from your ZONE`, c'est-à-dire le propriétaire le plus courant des trois.

La correction évidente était d'ajouter `from` à la branche `your/the`. Elle a été essayée, et le
diff corpus l'a démentie : **25 artefacts changeaient au lieu de 5**. Sur 20 cartes d'effet —
`Cemetery Attendant`, `Morbid Return`, `Rift Herald`, `Fizz, Trickster`… — la phrase de cible se
mettait à avaler « from your trash », et la zone quittait `ActionEffectNode.fromZone`, où elle
était correctement rangée, pour atterrir sur `target.zone`. Rien n'était perdu et tout avait
bougé : un lecteur qui interroge `fromZone` aurait lu `null` sur 20 cartes d'un coup.

**Les trois rapports étaient à zéro dans les deux versions.** Seule la comparaison artefact par
artefact contre une copie prise avant la modification l'a montré — la discipline que
`docs/CARDAST.md` impose justement parce que les artefacts ne sont pas versionnés.

La réparation retenue est donc étroite : `matchOwnZoneTrailer()` est extraite et publique, elle
n'accepte `from` **que si l'appelant l'ouvre explicitement**, et seul `CostClauseParser` le fait
— un `CostNode` n'a pas de `fromZone` où ranger la zone, ce qui est la raison même de la perte.
Diff final : **les 5 cartes visées, aucune autre**.

| Carte | Forme | Ce qu'elle porte maintenant |
|---|---|---|
| `Vi, Destructive` (×2 impressions) | `Recycle 1 from your trash` | nombre nu |
| `Garbage Grabber` | `Recycle 3 from your trash` | nombre nu |
| `Last Rites` | `Recycle 2 **cards** from your trash` | nombre + nom |
| `Assembly Rig` | `Recycle **a unit** from your trash` | groupe nominal |

`Ekko, Recurrent` (« Recycle **me** ») reste sans zone, et un test l'affirme : lui en prêter une
ferait compter un demandeur de plus sur une pile qui n'y est pour rien.

Gardes : `SemanticCompletenessTest` (les quatre formes + le cas négatif) et
`InteractionIndexTest` (l'axe se referme). Le baseline PHPStan **passe de 772 à 771** — une
occurrence de moins d'un accès à un offset potentiellement absent, l'extraction ayant supprimé
une lecture directe.

**L'axe Cost-enabling est ouvert** : `zone:self:trash` compte désormais **5 demandeurs face à
102 fournisseurs**, et `Vi, Destructive` est enfin en face des cartes qui alimentent sa pile.

### Les cases de la tâche

- [x] **Une passe sur le pool, O(n)**, produisant `provides` → cartes et `requires` → cartes. C'est
      la lettre de §5.3, et le principe 6 en fait un non-négociable.
- [x] **Un artefact généré**, jamais écrit à la main, et régénérable — même statut que
      `Resources/Knowledge/CardAst/`, qui est gitignoré pour cette raison exacte.
- [x] Il **dérive** de l'AST et n'ajoute aucune connaissance : tout ce qu'il contient doit être
      retrouvable dans un artefact. Un index qui saurait quelque chose que l'AST ignore serait une
      seconde source de vérité.
- [x] Les clefs sont les vocabulaires fermés existants — pas un troisième dictionnaire.
- [x] **Une clef de zone porte son propriétaire.** `provides: trash` ne veut rien dire : `kill` sur
      une unité adverse remplit la trash **adverse** (056.2), et c'est le plus gros des trois
      producteurs — 41 cartes. Perdre le propriétaire relierait des producteurs à des consommateurs
      à travers les sièges. `ZoneRefNode.owner` le porte déjà dans l'AST ; le reperdre à
      l'indexation serait l'erreur que l'[étape 11](roadmap.md#etape-11-nom) a payée sur le filtre
      de nom.
- [x] **Trois producteurs ne sont pas un producteur.** `discard` (39 cartes) coûte une carte en
      main, `burn` (9) coûte une pioche future, `kill` (41) coûte une présence. Les additionner
      dirait qu'un deck alimente sa trash sans dire ce qu'il paie pour ça.

---

<a id="t2"></a>
## 2. Dériver les interactions d'un deck, et compter — **fait** (2026-08-08)

**Livré** : `riftbound:deck:interactions`, qui dérive par lookup et mesure les 34 listes.
`RiftboundDeckInteractions` intersecte, clef par clef, les demandeurs et les fournisseurs avec
les cartes du deck — le coût suit le nombre de clefs, jamais le carré du nombre de cartes.

- [x] **Par lookup dans l'index**, jamais en croisant les cartes du deck deux à deux.
- [x] **Mesurer le corpus avant de se réjouir** — et la mesure a effectivement tempéré
      l'enthousiasme, voir [ce que portent vraiment les 122 appariements](#t2-mesure).
- [x] Une chaîne dont les deux cartes sont dans le même deck n'est pas une chaîne **jouable** :
      le vocabulaire dit `pairings`, jamais `combos`, et la commande répète que ce sont des
      **plafonds** à chaque exécution.

<a id="t2-mesure"></a>
### La mesure, et ce qu'elle tempère

**122 appariements sur 34 decks** — trigger 55, cost 67, target 0, condition 0, keyword 0 — plus
36 auto-appariements comptés à part. Le cas de référence de la [tâche 0](#t0-cas) apparaît dans
un vrai deck : `Zed Lex 1` porte `event:move_completed` avec `Ride the Wind` et `ogn-199-298` en
fournisseurs, `Traveling Merchant` en demandeur.

Mais **plus de la moitié du compte tient à deux clefs quasi universelles** :

| Clef | Appariements | Ce qu'elle apparie |
|---|---|---|
| `zone:self:main_deck` | 36 | quelqu'un recycle, quelqu'un pioche |
| `zone:self:hand` | 31 | quelqu'un remplit la main, quelqu'un la vide |
| `event:card_played` | 22 | |
| `event:permanent_killed` | 14 | |
| `event:move_completed` | 13 | |
| `resource:energy` / `resource:power` | 18 | |
| `zone:self:trash` | 6 | l'axe que la réparation de grammaire vient d'ouvrir |
| 8 autres clefs | 17 | |

Les deux premières sont vraies et presque vides de sens : à peu près tout deck pioche et joue
des cartes de sa main. **Hors ces deux-là, 30 decks sur 34 portent au moins un appariement
spécifique, pour 79 au total.** C'est ce chiffre-là qui décrit le corpus, et il est plus
honnête que les 122.

C'est exactement le démenti que l'[étape 3](roadmap.md#etape-3) avait connu sur l'axe tribal, et
la raison pour laquelle la tâche demandait de mesurer d'abord. Aucune correction n'est apportée
au compte : écarter une clef parce qu'elle est fréquente serait un seuil choisi, ce que le
dossier interdit. La distribution est publiée à la place.

<a id="t2-colonnes"></a>
### Trois colonnes vides, pour deux raisons différentes

`target_enabling` et `condition_enabling` n'ont **aucune clef** : rien ne les indexe encore.
`keyword_composition` en a — `grantedKeywordId` alimente `provides:keyword:*` — mais **rien du
côté demande** : aucune carte ne déclare exiger un mot-clé, donc la colonne ne peut pas
s'apparier. Les trois restent affichées, parce qu'une colonne vide est un chantier nommé et une
colonne absente un oubli invisible.

Deux decks n'apparient rien du tout (`Garen Proving Grounds`, `Yi Proving Grounds`) : ce sont
des decks d'initiation, et c'est un résultat, pas un bug.

---

<a id="t3"></a>
## 3. Le multiplicateur, et pourquoi c'est un plafond — **fait** (2026-08-08)

**Livré** : `ChainCeiling`, trois termes et chacun sa règle.

| Terme | D'où il vient | Règle |
|---|---|---|
| `direct` | les nœuds de la carte qui produisent l'événement | `EffectEventMap` |
| `inherent` | l'unité bougée avait déjà son Standard Move | 420.3, 144 |
| `refunded` | un `ready` sur le binding bougé **rend** ce coût | 415.1 + 420.3.a |

`Ride the Wind` : 1 + 1 + 1 = **3**, le chiffre que le cadrage annonçait avant qu'une ligne de
code existe. Le nom de la classe porte le mot `Ceiling`, l'affichage écrit `≤3`, et la commande
répète à chaque exécution que ce sont des plafonds.

- [x] Le `ready` sur **le même binding** est ce qui multiplie.
- [x] Le nombre rendu est une **borne haute**, assumée comme telle.
- [x] Un plafond publié sans être nommé comme tel se lirait comme une promesse — il est nommé
      dans la classe, dans le champ, dans l'affichage et dans le message de fin.

<a id="t3-inherent"></a>
### Le terme qu'il ne faut surtout pas accorder à tout le monde

Première version : `inherent` valait 1 dès qu'un mouvement existait. Le Standard Move d'une
unité existe pourtant qu'une carte intervienne ou non — l'attribuer à tout déplacement gonflait
le plafond de chaque carte du corpus qui bouge quoi que ce soit, et `ogn-199-298` (deux
mouvements, aucun `ready`) passait de 2 à 3 sans qu'un seul mouvement de plus soit possible.

`inherent` ne compte donc **que s'il y a remboursement**. C'est le `ready` qui rattache le
Standard Move préexistant à la chaîne, en « transformant un coup unique en multiplicateur » —
les mots du cadrage, appliqués à la lettre.

<a id="t3-motif"></a>
### Le motif existe trois fois, pas une

Première mesure : **une** carte sur 1 180. Elle était fausse — le rapprochement se faisait au
niveau d'une `sequence`, et `Rogue Assassin` (deux impressions) place son `ready` sous une
condition, donc dans un autre nœud. Rapproché au niveau de la **capacité**, le motif se trouve
sur **3 cartes** : `Ride the Wind`, `Rogue Assassin` ×2, toutes à un plafond de 3.

Un plafond compte une branche conditionnelle : elle est atteignable, et c'est tout ce qu'un
plafond affirme.

<a id="t3-zero"></a>
### Deux appariements « ≤0 », et ce qu'ils ont révélé

La distribution des plafonds sur le corpus a sorti **deux appariements à zéro** — c'est-à-dire
deux appariements que la mesure elle-même déclarait impossibles. Cause : l'index compte les
verbes payés en **coût** (`Poro Snax` tue pour payer, `Gust Monk` bannit pour payer), le plafond
ne lisait que les effets joués. Deux dérivations du même fait, divergentes en silence.

Corrigé en partageant la règle, et **verrouillé par un garde de corpus** : tout fournisseur
d'un événement doit avoir un plafond ≥ 1 (`InteractionIndexTest`, 1 869 vérifications). La
distribution est désormais :

| Plafond | ≤1 | ≤2 | ≤3 | ≤4 | ≤5 | ≤6 | ≤7 | ≤8 |
|---|---|---|---|---|---|---|---|---|
| Appariements | 17 | 10 | 10 | 6 | 5 | 3 | 3 | 1 |

`Zed Lex 1` porte `event:move_completed ≤5` — `Ride the Wind` (3) et `ogn-199-298` (2) — avec
`Traveling Merchant` en demandeur. La somme porte sur les fournisseurs d'**une même clef** :
additionner deux clefs produirait le score de synergie que le dossier interdit, et la méthode
n'en offre pas le moyen.

---

<a id="t4"></a>
## 4. Ce que la chaîne rend — **fait** (2026-08-09)

**Livré** : `ChainYield`, branché dans `RiftboundDeckInteractions` et affiché par
`riftbound:deck:interactions --detail`. Le cas de référence rend **3 pioches et 3 défausses**,
le chiffre que le cadrage annonçait — et deux nombres, jamais un.

```
event:move_completed  ≤5  ogn-173-298, ogn-199-298  →  ogn-185-298, sfd-130-221, ven-095-166
                          ↳ gagne create_object 5 draw 5 · paie burn 5 discard 5
                            · non chiffré modifier:increase
```

Sur les 34 listes : **55 appariements d'événement, et tous les 55 rendent au moins une unité**
(383 unités gagnées, 88 payées). **17** en rendent des deux côtés à la fois, et **21** portent au
moins une raison non chiffrée.

| Colonne | Total | Ce qui la remplit |
|---|---|---|
| gagné | 383 | `draw` 83, `create_object` 56, `deal_damage` 40, `move` 30, `ready` 26, `channel` 25 |
| payé | 88 | `discard` 21, `recycle` 15, `banish` 14, `burn` 14, `resource:power` 11, `resource:energy` 9 |
| non chiffré | 31 | `modifier:*` 26 (Might, mots-clés), `determiner:each` 3, `factor:for_each` 1, `activate_triggers` 1 |

Sur le corpus entier, **550 cartes surveillent un événement** : 453 rendent au moins une unité
chiffrée, 95 ne rendent que des raisons nommées, et **2 ne rendent rien du tout** — `The List` et
`Fallen Feline`, dont la capacité déclenchée *nomme* un tag ou un sort. Nommer n'est pas une unité
comptable, et ce qui dépend du nom vit dans une capacité statique. C'est une réponse, pas un trou.

- [x] En **unités comptables** : pioches, défausses, coût écarté, exécutions.
- [x] **Pas de Might**, et pas d'agrégat de natures différentes : trois pioches et trois défausses
      sont deux chiffres, jamais une note. Le payload n'a **aucun champ scalaire** où un score
      pourrait se loger, et un test l'affirme structurellement — le même garde que l'absence de
      `severity` dans la ligne de base de corpus.
- [x] Une défausse est un **coût** ici (`cost_gated`), donc un rendement net se dit en deux
      colonnes, pas en une soustraction — une carte défaussée n'est pas une carte piochée en moins,
      elle atterrit dans une zone que trois autres cartes du même deck exploitent.

<a id="t4-un"></a>
### Ce qui n'est pas chiffrable ne vaut surtout pas 1

C'est la décision qui structure toute la classe. Un facteur inconnu — `for_each` (un compte de
plateau), un `repeat` borné par une **condition** et non par un compte, un montant `stat_ref` —
rend **tout son sous-arbre** non chiffré, et la raison est comptée dans `unpriced`.

`Dazzling Aurora` en est le cas net : « reveal cards from the top of your Main Deck **until you
reveal a unit**. Play it, ignoring its cost ». Le `play` et le coût écarté sont chiffrés, `reveal`
n'apparaît nulle part, et `factor:repeat` est nommé. Lui donner 1 publierait un nombre qui ne
serait **ni un plancher ni un plafond** — c'est-à-dire rien du tout, mais qui se lirait.

C'est le même aveu que les deux sites `SILENT_DISCARD` de `report-gaps`, et il obéit à la même
règle : le nombre de raisons non chiffrées doit **baisser**, et une raison ne se supprime jamais
pour faire propre.

<a id="t4-cout"></a>
### Un coût écarté se compte en écarts, jamais en points

Quinze cartes du corpus jouent une autre carte « ignoring its cost ». La tentation est de chiffrer
l'économie en Energy — et ce serait chiffrer le **coût imprimé d'une autre carte**, ce que
l'[étape 11](roadmap.md#etape-11) a précisément démonté. L'unité est donc `cost_waived:{all|energy}`,
comptée en écarts.

Un `cost_modifier` (« your next card costs 2 less ») n'est pas chiffré non plus, pour une raison
supplémentaire qui vaut d'être écrite : sa `direction` peut valoir `increase`. Sur les 3 du corpus,
`unl-219-219` **augmente** le coût de l'adversaire — le chiffrer en gain compterait une taxe
imposée à l'autre siège comme un cadeau fait à soi-même.

<a id="t4-branche"></a>
### La branche qui manquait, trouvée par une carte et non par une lecture de code

`Hwei, Brooding Painter` : « draw 1, then discard 1. Then, based on the discarded card's type:
Spell — Draw 1. Gear — Ready up to 2 runes. Unit — Give me +3 Might. »

Il rendait **2 unités au lieu de 4**. Les branches d'un `type_branch` sont des enveloppes
`{cardTypeId, effect}` et non des effets : passées telles quelles à la descente, elles étaient
**silencieusement perdues**. Zéro diagnostic, zéro erreur — la forme de perte exacte contre
laquelle `docs/CARDAST.md` met en garde, et que seule la lecture du résultat d'une carte réelle
montre.

Corrigé, la carte rend `draw 2`, `discard 1`, `ready 2` (le `up to 2` compte pour 2 : un plafond
prend la borne haute d'un choix), et le Might sort en `modifier:increase`. **Toutes les branches
comptent, chacune dans sa colonne** — c'est la règle de la [tâche 3](#t3) appliquée telle quelle,
et « pioche 1 ou tue 1 » sort à `draw 1` **et** `kill 1`, deux plafonds de colonne exacts qu'aucune
partie ne réalisera ensemble.

<a id="t4-defaut"></a>
### Le `default` a servi avant d'être un garde

La descente ne traite que les formes que le corpus montre : tout autre `kind` sort en
`node:{kind}` dans `unpriced`, plutôt que d'être deviné. Écrit comme un filet, il a trouvé deux
formes que le recensement préalable avait manquées — `domain_branch` (`Twisted Fate, Gambler`) et
`action_exemption` (`Safety Inspector`) — et il est désormais **un test de corpus** : le relevé
`node:` doit rester vide sur les 1 180 artefacts, donc un genre de nœud apporté par une extension
échoue ici au lieu de disparaître d'un compte.

Un second balayage tient les **unités** contre leurs vocabulaires fermés — l'`EffectDictionary`
pour ce qui est joué, les `kind` de `CostNode` **lus dans le schéma** pour ce qui est payé. Sans
lui, un `draws` au pluriel ouvrirait une colonne de plus que personne ne remarquerait : deux
colonnes voisines sont indiscernables d'une seule bien remplie.

<a id="t4-divergence"></a>
### Deux dérivations du même fait, encore — et la même correction

La [tâche 3](#t3-zero) avait trouvé deux appariements « ≤0 » parce que l'index comptait les verbes
payés en coût et que le plafond ne lisait que les effets joués. **Le même défaut s'est reproduit au
nœud suivant**, sous une autre forme : `ChainYield` ne lisait que les capacités déclenchées de
**premier niveau**, alors que l'index balaie tout l'artefact et déclare consommateur quiconque
porte `trigger.events`.

Conséquence mesurée : 2 appariements affichaient un plafond de 2 ou 5 pour un rendement **vide** —
`Baccai Witherclaw` et `Noxian Emissary`, dont le `[Deathknell]` vit sous une capacité `static`
conditionnée par `[Empowered]`. La règle de balayage est maintenant la même des deux côtés, et
c'est écrit dans le docblock des deux classes : `Baccai Witherclaw` rend `channel 4` sur un plafond
de 2.

La leçon générale, deux fois payée : **deux lectures du même artefact doivent partager leur
règle, ou elles divergeront en silence.** Aucun rapport ne voit ce défaut-là — les trois de
`ast-report` lisent ce que la grammaire a perdu, pas ce que deux lecteurs en tirent
différemment.

---

<a id="t5"></a>
## 5. Les gardes, et la remesure — **fait** (2026-08-09)

**Livré** : `RiftboundChainDerivationTest` (le couple de bout en bout) et deux balayages de corpus
dans `InteractionIndexTest`. `make test` passe de 810 à **825 tests**, PHPStan reste propre.

- [x] Le couple `Traveling Merchant` × `Ride the Wind` rend 3, et un garde le dit **en valeur** :
      plafond 3, `draw 3`, `discard 3`, chacun vérifié séparément.
- [x] Un balayage, pas une liste — **617 couples (carte, événement)** vérifiés, voir
      [ci-dessous](#t5-balayage).
- [x] Vérification **par mutation**, [trois pour la tâche 4](#t5-mutation) et trois pour celle-ci.
- [x] `make deck-remeasure` : **384 valeurs, 0 écart**. `make deck-baseline` : le diff n'était que
      `generatedAt`, donc jeté ([la règle](corpus-baseline.md#diff-horodatage)). Attendu — cette
      étape ne touche aucun champ de KPI, et c'est justement ce qu'il fallait vérifier plutôt que
      supposer.

<a id="t5-bout-en-bout"></a>
### Ce que les tests unitaires ne pouvaient pas voir

Chaque maillon avait son test : l'index apparie, le plafond compte, le rendement chiffre, la
dérivation de deck intersecte sur fixture. **Aucun ne vérifiait que les quatre s'accordent** — et
c'est exactement là que l'étape s'est trompée deux fois, aux tâches 3 et 4, sans qu'un seul test
unitaire rougisse.

`RiftboundChainDerivationTest` part donc de deux identifiants de cartes et ne demande que le
résultat final. Il reconstruit l'index **en mémoire** plutôt que de lire
`Resources/Knowledge/InteractionIndex.json` : ce fichier est un artefact généré, donc possiblement
périmé, et un garde vert sur un index d'hier ne garde rien.

Un second cas y tient la règle de composition : ajouter `Tideturner` (deux mouvements, aucun
`ready`) porte le plafond à 5 et les deux nombres avec — la somme porte sur les fournisseurs
d'**une même clef**, et additionner deux clefs reste impossible par construction.

<a id="t5-balayage"></a>
### Le balayage, et l'ensemble muet qu'il a fallu nommer

Deux invariants sur les **617 couples (carte, événement)** que l'index déclare côté demande :

| Invariant | Résultat | Ce qu'il attrape |
|---|---|---|
| tout consommateur est **vu** par le rendement (`watchers ≥ 1`) | 617/617 | la divergence de la [tâche 4](#t4-divergence) |
| tout consommateur rend une unité **ou** nomme une raison | 615/617 | un rendement vide qui ne dit pas pourquoi |

Le second a demandé une décision. Deux cartes ne rendent rien **et** ne nomment rien : `The List`
et `Fallen Feline`, dont la capacité déclenchée *nomme* un tag ou un sort. C'est une réponse juste
— nommer n'est pas une unité comptable, et ce qui dépend du nom vit dans une capacité statique.

L'ensemble est donc écrit **en valeur** dans le test, pas sauté par une règle : un troisième
consommateur muet fera rougir le garde et quelqu'un décidera s'il est du même genre ou s'il est
une perte. Même contrat que `report-gaps`, qui vaut 2 et non 0 pour cette raison exacte.

**Le balayage compare les deux dérivations par leur résultat**, jamais en refaisant le repérage :
c'est pour ça que `ChainYield` publie `watchers`. Un test qui redérive la règle qu'il vérifie ne
vérifie que lui-même — et la règle en question est précisément celle qui avait divergé.

<a id="t5-mutation"></a>
### Les six mutations, et ce que chacune devait faire rougir

| Mutation | Attendu | Obtenu |
|---|---|---|
| une unité renommée (`create_object` → `create_objects`) | vocabulaire fermé rouge | 1 échec |
| `domain_branch` retiré du dispatch | relevé `node:` rouge | 1 échec |
| un facteur inconnu remplacé par 1 | `Dazzling Aurora` rouge | 1 échec |
| le repérage redevient « premier niveau seulement » | balayage + bout-en-bout rouges | 2 échecs |
| le rendement cesse de suivre le plafond | bout-en-bout rouge | 2 échecs |
| nommer un tag devient une unité | ensemble muet rouge | 1 échec |

Les trois dernières valident les gardes de cette tâche-ci ; les trois premières avaient validé
ceux de la tâche 4. Aucune n'a été écrite après coup pour confirmer un test déjà vert : la
quatrième rejoue exactement le défaut que la tâche 4 avait trouvé à la main, et elle rougit.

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
