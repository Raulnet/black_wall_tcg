# Task 105 — le DÉTERMINANT d'une cible dans `ChainLink` (383.4.a) : un `kill` de soi-même ne déclenche personne d'autre — et les playbooks qui bougent (micro-task d'index)

**Cadrée le 2026-09-08, plan 15 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Deux ⚖️, recommandations = options A, À CONFIRMER par Raulnet
avant le lancement.** Zéro `src/Plugin/Riftbound/Game/`, zéro JS/CSS, **aucun schéma** : c'est une
lecture de plus dans l'index d'interactions, et ce qu'elle déplace est des **fichiers suivis**
(`Resources/Decks/*.playbook.json`) — ce qui est exactement ce que leur suivi existe pour montrer.

## Le fait — trouvé par l'intégration du 37e deck (2026-09-07, `8a44cd69`)

`Ornn Fire Below The Mountain` a reçu le 27e playbook du corpus, `chain_distance:event:
permanent_killed:d0`, lien `practical` (4 couples pratiques / 0 indéterminé / 2 nominaux) — **et ce
playbook est FAUX** (`document/deck-analyse/limits.md#derivation-contre-guide-ornn-faux`) :

| Rôle | Carte | Ce qu'elle fait | Copies au main deck |
|---|---|---|---|
| fournisseur | `Poro Snax` (sfd-046-221) | coût d'activation `kill` dont la cible est `{determiner: self, reference: {role: self}}` — il ne tue que **lui-même** | 3 |
| fournisseurs | `Disarming Rake` (sfd-032-221), `Pickpocket` (sfd-074-221) | `kill` d'« *a gear* » | **0** — au sideboard |
| écouteurs | `Scuttle Crab` (unl-053-219), `Sprite Fountain` (unl-078-219) | `triggered` sur `permanent_killed`, `subject.object: self` — chacune écoute **sa propre** mort (383.4.a) | 3 + 3 |

Poro Snax mourant ne fait mourir ni Scuttle Crab ni Sprite Fountain : le couple est **nominal** par
construction, et `ChainLink::onItself()` le dit `practical` parce qu'il ne lit que le **type** et le
**côté** de la cible du nœud producteur (`ChainLink.php:250-261`), tous deux vides ici. Le
**déterminant** (`self`) est dans l'artefact — `ChainYield` le lit déjà (`ChainYield.php:378-383`,
`SINGULAR_DETERMINERS`) — et `ChainLink` ne le regarde pas. Lu juste, il ne reste que les deux
couples du sideboard, à 0 exemplaire tirable : ce deck serait refusé `out_of_hand`, comme Azir.

```
383.4.a. If an ability's trigger condition refers to "I", "me", or "my", it refers to the object
         the ability is on. (le sujet `self` d'un écouteur)
```

**Pourquoi ça compte** : `deck_plan` est le comportement CPU par défaut, et un playbook faux fait
mulliganer un siège CPU vers une chaîne qui n'existe pas — la boucle « dérivation → confrontation →
l'écart corrige l'ÉTUDE » (`.agent/plan-de-deck.md`) a trouvé son premier écart dans l'index lui-même.

## Mesure d'entrée (à rejouer)

**8 des 27 playbooks** retiennent une chaîne `event:permanent_killed` (`grep -l permanent_killed
Resources/Decks/*.playbook.json`) ; `riftbound:playbook:derive --candidates` sur les 37 decks ;
`GET /api/decks/{id}/chains` de `Ornn Fire Below The Mountain` (le `link` servi) ; **Ornn Fire Below
The Mountain / Zed Champion Deck** (22-8, 15 116 pas — le siège Ornn suit aujourd'hui le plan faux ;
`session_decisions.decided_by` porte `keeps_for:…`, il portera `unplayable_first_turn`).

## Ce qui existe, `fichier:ligne`

- `Ast/Index/ChainLink.php` — `between()` :103 (par nœud producteur × sujet écouteur, résumé par
  `strongest()`), `confront()` :190, **`onItself()` :250-261** (le site), `onFiltered()` :273,
  `filterTypes()`/`controller()` :294-315 — les deux seules dimensions lues ;
- `Ast/Index/ChainCeiling.php` — `producingNodes()`, le repérage UNIQUE des nœuds producteurs
  (`ChainLink` `#une-derivation`) ; `Ast/Index/ChainYield.php:378-383` — la lecture du `determiner` ;
- `Service/DeckAnalyse/RiftboundDeckInteractions.php` — `linkFor()`, `byProvider`/`byConsumer`, le
  résumé « jamais une moyenne » (`.agent/routing.md`, `/api/decks/{id}/chains`) ;
- `Command/RiftboundDerivePlaybookCommand.php` — les quatre motifs de refus (`practically_inert`,
  `out_of_hand`, `degenerate`, nature) et « *il retire ce qu'il ne dérive plus* » ;
- `document/deck-analyse/limits.md#derivation-contre-guide-ornn-faux` — le constat, et les deux
  précédentes confrontations ;
- `tests/Plugin/Riftbound/Ast/Index/ChainLinkTest.php`, `tests/.../DeckChainsControllerTest.php`
  (15 tests qui lisent `InteractionIndex.json` — l'artefact d'un worktree neuf).

## Spécification — deux tranches, un commit chacune

### T1 — la lecture

1. **⚖️ n°1 — ce que le déterminant démontre** : **option A (recommandée)** — dans `confront()`, quand
   le sujet de l'écouteur est `self` (383.4.a) et que la cible du nœud producteur porte
   `determiner: self` (le producteur agit sur **lui-même**), le couple est **`nominal`** dès que
   fournisseur et écouteur sont deux cartes distinctes — c'est une démonstration au sens de
   `#trois-issues` (« *une restriction démontre que non* »), pas un doute. Un `determiner` **absent**
   ne réfute rien (« *un côté muet ne réfute rien* », la doctrine d'`onFiltered()`), et un
   `reference.role: self` sans déterminant reste ce qu'il est aujourd'hui ; **option B** — lire aussi
   les déterminants singuliers non-`self` (`a`, `target`) comme compatibles : ils le sont déjà par
   défaut, rien à écrire.
2. **Le même déterminant sert `onFiltered()`** : un producteur qui agit sur lui-même ne déclenche un
   écouteur `filtered` que si le producteur **lui-même** satisfait le filtre (types, côté) — c'est
   la lecture que `ChainCeiling` fait déjà de ses propres types, à réemployer et non à recopier.
3. Tests : `ChainLinkTest` — Poro Snax → Scuttle Crab est `nominal`, Disarming Rake → Sprite
   Fountain reste `practical`, un producteur sans déterminant reste ce qu'il était (le test existant
   ne bouge pas), et **un producteur `self` qui est aussi l'écouteur** (une carte qui écoute sa
   propre mort et se tue) est `degenerate` chez le dériveur avant d'atteindre ce site.

### T2 — ce qui bouge, publié

4. `riftbound:index:build`, puis `riftbound:playbook:derive` sur les 37 decks : **⚖️ n°2 — les
   playbooks qui bougent** : **option A (recommandée)** — ils sont **republiés tels quels** dans le
   même commit (un playbook refusé est retiré, « *il retire ce qu'il ne dérive plus* »), et le
   dossier liste chaque deck dont le plan, le lien ou le refus a changé, avec la cause ; **option B**
   — geler les playbooks et ne publier que la mesure : un fichier suivi qui ne bouge pas quand
   l'étude bouge ment sur ce qu'il est.
5. `app:deck:baseline` : les chaînes n'y sont pas, le fichier ne doit **pas** bouger — le vérifier
   est la mesure ; `make deck-remeasure` ; `make kpi-coverage`.
6. **Ornn Fire Below The Mountain / Zed Champion Deck** avant/après, 30 parties : le siège Ornn passe
   de `keeps_for:…` à `unplayable_first_turn` dans `session_decisions.decided_by`, et l'issue est
   publiée telle quelle ; Lux/Garen identique (ni Lux ni Garen n'a de chaîne `permanent_killed` —
   à vérifier, pas à supposer).
7. Documentation : ce dossier ; `limits.md#derivation-contre-guide-ornn-faux` gagne UNE ligne au
   présent qui renvoie ici (le récit reste) ; `.agent/plan-de-deck.md` : le compte « 27 sur 37 »
   remplacé par le compte du jour, et le motif `out_of_hand` gagne Ornn comme second occupant ;
   `CLAUDE.md` et `.agent/database.md` pour le même compte ; `make measures-index`.

### Mesures de fin

Le nombre de couples dont le niveau change sur les 37 decks (par deck, par clef), les playbooks
retirés / modifiés / inchangés, la baseline immobile, Ornn/Zed avant/après.

## Hors périmètre — nommé

- **`event:card_played` sans fournisseur dans le deck d'Ornn** (Pit Crew) : ce n'est pas un défaut
  de lien mais d'**inventaire** — un gear joué EST un `card_played`, or l'index ne range comme
  fournisseur que ce qui *déclenche* l'événement par un effet, jamais l'acte de jouer une carte
  (`limits.md#derivation-contre-guide-ornn-card-played`). Un chantier de l'étape 12, à part ;
- **`event:conquered` sans fournisseur au corpus entier** (Seat of Power, Veiled Temple) : même
  nature — conquérir est un acte, pas un effet ;
- **`cost_modifier` sans rôle d'index** (Ornn's Forge) et **`useRestriction` non typée** (la
  Legend) : deux chantiers d'index nommés par la confrontation, chacun à part ;
- **le critère de mulligan qui cherche le bout TIRABLE** d'une chaîne dont l'autre est garanti
  (`.agent/plan-de-deck.md`, « Ce qui reste à écrire ») ;
- tout JS/CSS (le graphe de `/decks/{id}/analyse` lit `link` et se recolore seul).

---

## Livrée — 2026-09-13, deux commits

**T1 — la lecture** (`d357d02c`). `ChainLink::between()` reçoit l'identifiant du fournisseur,
`confront()` reçoit ses types imprimés et « les deux cartes diffèrent », et `actsOnItself()` répond
à « ce nœud agit-il sur la carte qui le porte ? ». Le ⚖️ n°1 est appliqué **option A** : sujet
`self` de l'écouteur (383.4.a) + nœud qui n'agit que sur lui-même + deux cartes distinctes =
`nominal`, une démonstration au sens de `#trois-issues`.

**LE DÉTERMINANT NE SUFFIT PAS, ET C'EST UN TEST QUI L'A DIT** — le seul écart de conception au
cadrage, et il le **resserre** : `determiner: self` se lit « *ce* » et c'est la `reference` qui
nomme QUOI. `Temporal Breach` écrit `determiner: self` avec `reference.role: target_binding`
(« *puis joue-**la*** », l'unité qu'on vient de bannir, qui n'est pas la source). `actsOnItself()`
exige donc **les deux** ; démontrer sur le seul déterminant aurait rendu `nominal` un lien réel.

Deux bornes de plus, toutes deux dans le sens « on ne ferme que ce qu'on démontre » :

- **la démonstration ne vaut qu'au Rules Text.** Dans un Effect Text (136.2.d) « moi » est le
  PORTEUR et non la carte qui écoute, donc le fournisseur pourrait être ce porteur — la comparaison
  de types répond seule ;
- **le point 2 du cadrage est écrit** : un écouteur **filtré** ne part que si le fournisseur
  lui-même satisfait le filtre, d'où ses types imprimés en types produits et `friendly` en côté.

**T2 — ce qui bouge, publié.** Index reconstruit (aucun diff : l'index porte des clefs, le niveau
de lien se dérive à l'analyse), 37 decks re-dérivés, playbooks republiés tels quels (⚖️ n°2 option
A), documentation au présent.

## Mesures

**Commandes à rejouer** (env chargé, dans le conteneur) :

```bash
php bin/console riftbound:index:build
php bin/console riftbound:deck:interactions --detail      # les couples, par deck et par clef
php bin/console riftbound:playbook:derive --candidates
php bin/console riftbound:playbook:derive
php bin/console app:deck:baseline --game=riftbound        # doit ne bouger que son `generatedAt`
make deck-remeasure && make kpi-coverage
php bin/console riftbound:game:measure --deck1="Ornn Fire Below The Mountain" --deck2="Zed Champion Deck" --runs=30
php bin/console riftbound:game:measure --deck1="Lux Proving Grounds" --deck2="Garen Proving Grounds" --runs=30
```

### Les couples dont le niveau change — 58 sur 378, 17 lignes, 13 decks

| Totaux, 37 decks | avant | après |
|---|---|---|
| couples `practical` | 292 | **234** |
| couples `nominal` | 45 | **103** |
| couples `indeterminate` | 41 | 41 |
| chaînes `practical` | 51 | **47** |
| chaînes `nominal` | 4 | **8** |

Le numérateur est le compte de couples **au niveau résumé** de la ligne, sur le total des couples :

| Deck | Clef | Avant | Après | Couples basculés |
|---|---|---|---|---|
| Annie Proving Grounds | `event:card_played` | practical 6/6 | **nominal** 6/6 | 6 |
| Baron Do Mf Things | `event:move_completed` | practical 2/2 | practical 1/2 | 1 |
| Fiora Champion Deck | `event:card_played` | practical 2/2 | **nominal** 2/2 | 2 |
| Jinx Champion Deck Origin | `event:card_played` | practical 4/4 | **nominal** 4/4 | 4 |
| Kennen Draft | `event:became_empowered` | practical 2/2 | practical 1/2 | 1 |
| Kennen Draft | `event:card_played` | practical 16/30 | practical 8/30 | 8 |
| Kennen Miracle Yt | `event:became_empowered` | practical 2/2 | practical 1/2 | 1 |
| Kennen Miracle Yt | `event:card_played` | practical 11/20 | practical 7/20 | 4 |
| Lux Infinite 1 | `event:permanent_killed` | practical 8/8 | practical 6/8 | 2 |
| Lux Infinite Combo | `event:permanent_killed` | practical 12/12 | practical 9/12 | 3 |
| Ornn Fire Below The Mountain | `event:permanent_killed` | practical 4/6 | practical 2/6 | 2 |
| Ornn Poro Attack Force | `event:permanent_killed` | practical 1/1 | **nominal** 1/1 | 1 |
| Renekton Nexus | `event:unit_readied` | practical 4/4 | practical 2/4 | 2 |
| Teemo Turbo Tempo | `event:card_played` | practical 28/32 | practical 14/32 | 14 |
| Teemo Turbo Tempo | `event:permanent_killed` | practical 2/4 | practical 1/4 | 1 |
| Vi Champion Deck | `event:permanent_killed` | practical 4/4 | practical 2/4 | 2 |
| Zed Champion Deck | `event:became_empowered` | practical 5/5 | practical 1/5 | 4 |

**Quatre chaînes deviennent INERTES** (toutes leurs paires `nominal`) et sont donc écartées du
plan : `Annie Proving Grounds` / `event:card_played`, `Fiora Champion Deck` / `event:card_played`,
`Jinx Champion Deck Origin` / `event:card_played`, `Ornn Poro Attack Force` /
`event:permanent_killed`. `--candidates` passe de « 10 sans, 14 à une seule, 13 à plusieurs,
115 écartées » à « **11 sans, 15 à une seule, 11 à plusieurs, 119 écartées** ».

### Les playbooks — 1 retiré, 10 réécrits, 16 inchangés (27 → 26)

| Deck | Ce qui change | Cause |
|---|---|---|
| `ornn_poro_attack_force` | **RETIRÉ** | sa seule chaîne (`event:permanent_killed`, `Poro Snax` → `Rumbleroot`) devient inerte : plus aucune chaîne à dériver |
| `annie_proving_grounds` | **le PLAN change** — `event:card_played` → `event:move_completed` | sa chaîne retenue devient inerte, la suivante prend la place (plafond ≤2, `contestedBy` 2 → 1) |
| `fiora_champion_deck` | **le PLAN change** — `event:card_played` → `event:permanent_killed` | idem (assemblage 0,0579 → 0,0447) |
| `jinx_champion_deck_origin` | plan inchangé, `contestedBy` 3 → **2** | une concurrente (`event:card_played`) est écartée |
| `kennen_draft` | plan inchangé, paires 8/16 → **16/8** | 8 couples basculent |
| `lux_infinite_1` | plan inchangé, paires 0/8 → **2/6** | 2 couples |
| `lux_infinite_combo` | plan inchangé, paires 0/12 → **3/9** | 3 couples |
| `ornn_fire_below_the_mountain` | plan inchangé, paires 2/4 → **4/2** | 2 couples — voir l'écart ci-dessous |
| `renekton_nexus` | plan inchangé, paires 0/4 → **2/2** | 2 couples |
| `teemo_turbo_tempo` | plan inchangé, paires 0/28 → **14/14** | 14 couples |
| `vi_champion_deck` | plan inchangé, paires 0/4 → **2/2** | 2 couples |

### ⚠️ L'ÉCART AU CADRAGE : le playbook d'Ornn N'EST PAS RETIRÉ

Le cadrage annonçait « *lu juste, il ne reste que les deux couples du sideboard, à 0 exemplaire
tirable : ce deck serait refusé `out_of_hand`, comme Azir* ». **Mesuré, il ne l'est pas**, et la
lecture du déterminant n'y est pour rien — elle fait exactement ce qu'elle promettait (les deux
couples de `Poro Snax` passent `nominal`, 4 pratiques → 2).

Ce qui manque est un **croisement qu'aucun des quatre motifs ne fait** :

- le **niveau de lien** se mesure sur TOUS les appariements de la clef, `Disarming Rake` et
  `Pickpocket` compris — donc la chaîne reste `practical` et `practically_inert` ne s'applique pas ;
- les **copies** (`providerCopies: 3`, `bottleneckCopies: 3`) ne comptent que le **main deck** —
  donc l'extrémité fournisseur en a trois (les trois `Poro Snax`, c'est-à-dire exactement la carte
  qui ne déclenche rien) et `out_of_hand`, qui demande **zéro** exemplaire tirable, ne s'applique
  pas davantage.

Les deux nombres sont justes séparément ; ce qu'aucun ne dit est « *les seuls couples vivants de
cette chaîne sont portés par des cartes qu'aucune main ne peut tirer* ». C'est un **cinquième
motif** possible (un niveau de lien restreint aux cartes `counted`), hors périmètre de cette task
et nommé plutôt que bricolé ici : il déplacerait un playbook sur une mesure que le cadrage n'a pas
arrêtée, et `Ornn Fire Below The Mountain` en est le seul occupant du corpus.

Conséquence directe : **`decided_by` ne change pas** non plus (voir ci-dessous).

### La ligne de base est IMMOBILE

`app:deck:baseline --game=riftbound` ne déplace qu'une ligne, `generatedAt` — la distribution est
identique au caractère près. Le fichier est donc **restauré** et n'entre pas dans le commit :
committer un horodatage ferait bouger un fichier suivi sans qu'une réponse de KPI ait bougé, ce que
son suivi existe précisément pour signaler. `make deck-remeasure` : **429 valeurs, 0 écart**.
`make kpi-coverage` : 116 mécaniques, 85 écartées — inchangé.

### CPU contre CPU — deux paires, 30 parties chacune, graines 1..30

| Paire | Avant | Après |
|---|---|---|
| `Ornn Fire Below The Mountain` / `Zed Champion Deck` | **22-8**, 15 116 pas, 30/30 terminées | **22-8**, 15 116 pas, 30/30 — identique, y compris par graine |
| `Lux Proving Grounds` / `Garen Proving Grounds` | **14-16**, 17 040 pas, 30/30 | identique au caractère près (hors durée) |

**`session_decisions.decided_by` du siège Ornn reste `keeps_for:chain_distance:event:permanent_killed:d0`**
— il ne passe pas à `unplayable_first_turn`, parce que le plan n'a pas été retiré (l'écart
ci-dessus). Les deux parties sont donc **strictement** les mêmes qu'avant : le plan cité est le
même, et seules les colonnes `link.pairs` du fichier ont bougé.

**Lux/Garen était prévisible et a été VÉRIFIÉ plutôt que supposé** : ni `Lux Proving Grounds` (une
seule clef, `resource:energy`, `cost_enabling`) ni `Garen Proving Grounds` (aucune clef) n'a de
chaîne d'événement, donc aucun des deux n'a de playbook et aucun des deux ne pouvait bouger.
Les deux sièges y décident par `unplayable_first_turn`, avant comme après.

### Tests, stan, cs

`make test` : **3 026 tests, 56 575 assertions, OK** (3 PHPUnit Notices préexistantes), contre
3 022 avant la task — les **4** tests ajoutés par la T1. `make stan` : *No errors*. `make cs` :
0 fichier sur 973.

## Journal des .agent

- `.agent/plan-de-deck.md` — le compte du jour (**26 sur 37**, 11 sans), et un paragraphe nommant
  le croisement qu'aucun des quatre motifs ne fait, avec son unique occupant ;
- `.agent/database.md` (deux emplacements) et `CLAUDE.md` — le même compte ;
- `document/deck-analyse/limits.md#derivation-contre-guide-ornn-faux` — une ligne au présent :
  la lecture est écrite, le plan n'est pas retiré, et pourquoi.
