# Task 132 — deux FORMES de ciblage (355.9.b, 355.13) : « *another unit* » et « *up to three units* » — huit cartes, deux champs de `TargetRequirement`

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 5 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-15, plan 20 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS d'avance par Raulnet
(2026-09-15, « ok cadre le plan 20, on suit les recommandations en A »).** Zéro JS/CSS, **aucun
schéma** : une restriction de cible est un champ de plus sur `TargetRequirement` (la table de
`RiftboundEffectCompiler:10067-10068` le nomme depuis la 40), et « zéro à N » est une réponse de
plus dans la même offre — la stance de `predict:{rang}:keep` (436.1.a).

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `76300779`, 2026-09-15)

### `targeting_effect:modifier:filter:excludes` — 4 cartes à obstacle unique

| Carte | Le texte | Le nœud (`target.filter.excludes`) |
|---|---|---|
| `Ribbon Dancer` (sfd-038-221) | *When I move to a battlefield, give **another** friendly unit +1 [M] this turn.* | `{a, unit, friendly, excludes {role: self}}` — la SOURCE est exclue |
| `Undertitan` (sfd-175-221) | *When you play me, give your **other** units +2 [M] this turn.* | `{each, unit, friendly, excludes {role: self}}` — un `each` qui exclut la source |
| `Yuumi, Magical Cat` (unl-056-219) | *When I attack or defend, give one of your **other** units here +3 [M] and [Tank] this turn.* | `{a, unit, friendly, is_at_my_battlefield, excludes {role: self}}` — deux pas, même cible |
| `Defiant Dance` (sfd-196-221) | *[Reaction] Give a unit +2 [M] this turn and **another** unit −2 [M] this turn.* | `{a, unit, excludes {role: target_binding, compound_grant_first}}` — la cible du PAS PRÉCÉDENT est exclue |

Le sujet d'un DÉCLENCHEMENT lit déjà `excludes {role: self}` depuis la 80 (« *another friendly
unit* » du sujet, `RiftboundEffectCompiler:3857` `excludesTheSource()`) ; ce qui manque est la même
lecture sur une CIBLE — la 355.9.b (« *restrictions on targets* »). Deux formes : la source (740.1.a
lue à l'envers) et une liaison antérieure (359.3.e.14, un RANG).

### `targeting_effect:deal_damage:determiner:up_to` — 4 cartes à obstacle unique

| Carte | Le texte | Le nœud (`target.determiner: up_to, quantity`) |
|---|---|---|
| `Singularity` (ogn-105-298) | *Deal 6 to each of up to two units.* | `up_to 2`, `{unit}` |
| `Bellows Breath` (sfd-080-221) | *[Repeat] … Deal 1 to up to three units at the same location.* | `up_to 3`, `{unit, is_at_same_location}` — une contrainte de GROUPE (355.11) |
| `Shuriken Flip` (ven-140-166) | *Deal 2 to up to one enemy unit at a battlefield, then move a friendly unit.* | `up_to 1`, `{unit, enemy}` |
| `Piercing Light` (sfd-023-221) | *[Repeat] Deal 2 to a unit at a battlefield, then deal 2 to up to one **other** unit.* | `up_to 1`, `{unit, excludes {role: self}}` — la 355.13 ET la première famille (ici « other » devrait exclure la cible du pas précédent : **vérifier la grammaire**, un `role: self` sur un sort n'a pas de référent) |

```
355.13. If a card specifies that a player chooses "any number" or "up to" some number of Game
        Objects to be affected, they may choose any number of available targets, including zero.
        If they choose zero, the spell or ability can be played without any targets.
```

## Ce qui existe, `fichier:ligne`

- `Game/Play/TargetRequirement.php:98-397` — huit champs, `describe()`, `admits*()` ;
  `RiftboundTargetView::admits()` (le lecteur unique d'une candidate, `#jamais-deux-listes`) ;
  `RiftboundTargetChoice` (355.5, 355.8 `satisfiable()`, 355.10.d.2 la réponse unique) ;
  `RiftboundTargetActions` (`target:{rang}:{instance}`) ; `ChainItem::$choices['target:{rang}']`
  (355.15) ;
- `RiftboundEffectCompiler:3857` `excludesTheSource()` (le sujet, 80), `:7338` `referencedBinding()`
  (`excludes` par liaison dans une EXISTENCE, 84 `#deux-formes-dans-lartefact`), `:10067-10068` (la
  table « nommé, non écrit » : `determiner:up_to` / `:any` = 355.13 / 355.11, « *un choix multiple,
  donc un min/max sur l'attente* » ; `filter:excludes` = « *un champ de plus, mesuré* ») ;
- `RiftboundPredictChoice:25,121` — `predict:{rang}:keep`, « *la sortie : `remaining` tombe à zéro,
  ça OU keep* » (436.1.a, zéro est une réponse) ; `awaiting.detail {remaining}` (422.5) ;
- la politique `first_legal_target` (ADR 0065) ; `EffectExecutor` `each` (un pas sur N objets,
  `#lu-par-cible`).

## Spécification — deux tranches, un commit chacune

### T1 — les deux champs

1. **⚖️ n°1 — « *another* » est une EXCLUSION sur la contrainte, par source ou par rang** :
   **option A** — `TargetRequirement` gagne `excludes: ?TargetExclusion` (le NEUVIÈME champ), un
   vocabulaire fermé de deux formes : `source` (740.1.a lue à l'envers — la candidate n'est pas
   l'instance source, ce que `excludesTheSource()` lit déjà pour un sujet) et `step(rang)` (359.3.e.14
   — la candidate n'est pas l'objet figé dans `choices['target:{rang}']` du pas cité) ; lu par
   `RiftboundTargetView::admits()` en dernier, comme `state`. Un `each` qui exclut (Undertitan)
   est la population moins la source. **Aucun schéma** : rien n'est stocké, la contrainte se
   recompile. **Option B** — deux champs (`excludesSource`, `excludesStep`) : une exclusion est
   une, et un troisième cas demain (« *another Dragon* ») ne doit pas ajouter un champ.
2. **⚖️ n°2 — « *up to N* » est une réponse de plus dans la MÊME offre** : **option A** — la
   contrainte gagne `maximum: ?int` (355.13, « *any number* » = sans borne — `null` — et
   `up_to N` = N) ; l'attente `target` pose jusqu'à N questions successives (`remaining`, la forme
   de la 422.5 servie dans `detail`), et l'offre porte **`target:{rang}:done`** dès la première
   question — zéro est une réponse (355.13, « *including zero* »), exactement `predict:{rang}:keep`
   (436.1.a) ; `done` referme le rang avec les cibles déjà désignées, et un sort à `up_to` est
   JOUABLE sans cible légale (355.13, dernière phrase — la 355.8 ne s'applique pas). La contrainte
   de GROUPE de Bellows Breath (« *at the same location* », 355.11) se lit comme un filtre relatif
   à la PREMIÈRE désignée (les suivantes doivent partager sa Location), sans quoi refus par son nom
   (`up_to:group:same_location`). L'exécution est celle d'un `each` sur les N désignées. **La
   politique CPU désigne les premières candidates jusqu'à N puis `done`** — un aveu nommé, jamais
   « zéro » (une politique qui dirait non à un sort qu'elle a payé) — ADR 0065, publié par la
   mesure. **Option B** — un dixième `AwaitingKind` « multi-cible » : une source de plus n'est pas
   un genre de plus.
3. Piercing Light : si son « *other* » est écrit `excludes {role: self}` par la grammaire sur un
   SORT (aucune source sur le Board), le lire comme `step(rang précédent)` est une SUPPOSITION —
   refuser par son nom (`excludes:self:on_spell`) et le nommer comme trou de grammaire, sauf si
   `compound_grant_first` (Defiant Dance) montre que la grammaire sait écrire la liaison et qu'ici
   elle l'a perdue : mesurer sur l'artefact.
4. Tests : Ribbon Dancer n'offre jamais la source ; Undertitan +2 sur toutes les amies SAUF
   elle-même ; Defiant Dance — la seconde cible ne peut pas être la première (les deux offres
   servies, la seconde sans la première) ; Singularity — 0, 1 ou 2 cibles, `done` à chaque rang,
   6 dégâts à chacune, jouable sur un plateau vide ; Bellows Breath — trois cibles au même lieu,
   une candidate d'un autre lieu retirée après la première ; Shuriken Flip — 0 cible puis le move
   s'exécute quand même (359.3.d) ; un CPU désigne N puis `done`.

### T2 — la mesure

5. `make effects-coverage` avant/après (référence **96/517/567**), la somme close des huit, le
   backlog ; **deux paires CPU**, 30 parties, graines 1..30, `php -d memory_limit=4G` : Lux/Garen
   (**14-16, 17 226 pas**) et une paire qui porte Singularity, Undertitan ou Yuumi. 0 gel. Le compte
   de `target:…:done` et de cibles désignées par rang. **`make db-e2e` dans la batterie.**
6. Documentation : ce dossier ; `.agent/routing.md` (la ligne `target` du tableau `awaiting.detail`
   gagne `remaining` et la réponse `done`, et la liste des identifiants composés) ;
   `.agent/moteur.md` (le genre `target`, `#plus-de-legalactions`) ; `.agent/plateau.md` — **la
   porte navigateur d'un `done` n'existe pas** (zéro JS), nommée sur le modèle de
   `#predire-au-navigateur` ; `make measures-index`.

## Hors périmètre — nommé

- **`determiner:any` / « *any number* »** avec une contrainte de groupe à somme (355.11, `Fox-Fire`,
  « *total Might 4 or less* ») — un `maximum` sans borne se lit, la somme non ;
- **`choose:determiner:up_to`** (un `choose` de zone hors Board, `:5936`) — même champ, autre
  énumérateur, hors périmètre sauf gratuité mesurée ;
- **une politique CPU qui juge combien** — ADR 0065.

---

<a id="mesures"></a>
## Mesures — T2 (2026-09-16, worktree `worktree-agent-task-132`, base `278ac3de`)

### La couverture — 99/528/553 → **106/541/533**

`make effects-coverage`, tout le corpus, avant et après, sur la MÊME génération d'artefacts :

| | jouables avec effet | exécutables sans effet | refusées | inertes |
|---|---|---|---|---|
| avant (`278ac3de`) | 99 | 528 | **553** | 4 |
| après | **106** | **541** | **533** | 4 |

**VINGT entrantes et ZÉRO nouvelle refusée**, le diff carte par carte des deux rapports JSON. Le
cadrage en annonçait huit : les douze autres portaient l'une des deux formes **sans** être comptées
sous elle, parce que la couverture ne compte que le PREMIER refus de chaque carte et qu'un `each`
ou une capacité déclenchée bute ailleurs dans la liste.

| Carte | Ce qu'elle écrit | La forme qui la débloque |
|---|---|---|
| `Singularity` (ogn-105-298) | *Deal 6 to each of up to two units* | `up_to 2` |
| `Bellows Breath` (sfd-080-221) | *Deal 1 to up to three units at the same location* | `up_to 3` + groupe (355.11) |
| `Shuriken Flip` (ven-140-166) | *Deal 2 to up to one enemy unit at a battlefield, then move…* | `up_to 1` |
| `Fae Dragon` (sfd-101-221) | *Buff up to 4 friendly units* | `up_to 4` |
| `Kinkou Monk` (ogn-141-298) | idem | `up_to` |
| `Clash of Giants` (unl-110-219), `Acceleration Gate` (ven-150-166), `Flash` (ogs-011-024), `Twilight Reveler` (ven-020-166), `Hextech Formula` (ven-062-166) | un `up_to` sur `ready`, `move` ou `return` | `up_to` |
| `Ribbon Dancer` (sfd-038-221) | *give **another** friendly unit +1 [M]* | `excludes` SOURCE |
| `Undertitan` (sfd-175-221) | *give your **other** units +2 [M]* | `excludes` SOURCE, sur un `each` |
| `Yuumi, Magical Cat` (unl-056-219) | *give one of your **other** units here +3 [M] and [Tank]* | `excludes` SOURCE, deux pas |
| `Defiant Dance` (sfd-196-221) | *Give a unit +2 and **another** unit −2* | `excludes` RANG (359.3.e.14) |
| `First Mate` (ogn-132-298), `Pit Rookie` (ogn-136-298), `Windsinger` (sfd-138-221), `Lord Broadmane` (unl-012-219), `Chakram Dancer` (unl-071-219), `Zaunite Bouncer` (ogn-188-298) | un « *another* » sur `ready`, `buff`, `empower` ou `grant_keyword` | `excludes` SOURCE |

**La somme close des refus par détail** — ce qui a disparu, et ce qui a **changé de motif** plutôt
que de disparaître (un refus plus profond est un refus plus juste) :

| Détail | avant | après |
|---|---|---|
| `deal_damage:determiner:up_to` | 4 | **0** |
| `buff:determiner:up_to` | 2 | **0** |
| `ready:determiner:up_to` | 2 | **0** |
| `move:determiner:up_to` | 1 | **0** |
| `return:determiner:up_to` | 1 | **0** |
| `modifier:filter:excludes` | 4 | **0** |
| `buff:filter:excludes` | 2 | **0** |
| `ready:filter:excludes` | 2 | **0** |
| `grant_keyword:filter:excludes` | 2 | **0** |
| `return:filter:excludes` | 2 | **0** |
| `optional:ready:filter:excludes` | 2 | **0** |
| `empower:filter:excludes` | 1 | **0** |
| `choose:filter:excludes` | 1 | **0** |
| `optional:return:filter:excludes` | 1 | **0** |
| **`excludes:self:on_spell`** *(le trou de GRAMMAIRE, `Piercing Light`)* | 0 | **1** |
| `optional:ready:filter:no_type` *(les deux `ready` d'au-dessus, refusés plus profond)* | 0 | **2** |
| `return:filter:hasKeywordIds` | 1 | **2** |
| `conditional:then:ready` | 0 | **1** |
| `unsupported_node: conditional:then:buff` | 0 | **1** |
| `unsupported_effect: return:to:hand:owner:foreign_binding` | 1 | **2** |

`targeting_effect` passe de **103 à 81** cartes, et le total détaillé de 553 à 533 — les deux
colonnes se lisent ensemble : rien n'a été retiré d'une ligne sans réapparaître dans une autre ou
dans la liste jouable.

### `Piercing Light` reste dehors, et c'est la GRAMMAIRE qui la retient

Le cadrage demandait de **mesurer sur l'artefact** plutôt que de supposer, et la mesure tranche :
son premier pas ne porte **aucun `bindingId`**, là où `Defiant Dance` en pose un
(`compound_grant_first`) pour dire exactement la liaison qui manque ici. Son « *other* » est donc un
`{role: self}` sur un **SORT**, qui n'a aucune source sur le Board — l'exclusion n'écarterait
personne et la clause offrirait la même unité deux fois. Refus par son nom :
**`excludes:self:on_spell`**, une carte.

### Le backlog des mécaniques

`make mechanics-backlog GAME=riftbound` : `determiner:up_to` et `filter:excludes` ont **quitté la
tête du tableau** dans toutes leurs déclinaisons. Ce qui la tient désormais est
`choose:unrecorded_restriction` (7 cartes) et `unsupported_trigger_restriction:origin` (7).

<a id="cpu-132"></a>
### Les deux paires CPU contre CPU — 30 parties, graines 1..30, `deck_plan` des deux côtés

| Paire | | victoires | pas | terminées | gels | choix de cible |
|---|---|---|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | avant *(cadrage)* | 14-16 | 17 226 | — | 0 | — |
| | **après** | **11-19** | **18 369** | 30/30 | **0** | 263 (262 désignations + **1** arrêt) |
| `Kai Sa Daughter Of The Void By Prohell` / `Jayce Aurora Blue 1` | avant | 29-0 *(1 partie sans gagnant)* | 19 263 | — | 0 | 367 |
| | **après** | **30-0** | **21 393** | **30/30** | **0** | 457 (433 désignations + **24** arrêts) |

**L'issue de la paire de référence BOUGE, et c'est attendu** : `Lux Proving Grounds` porte
`Singularity`, que le moteur ne savait pas jouer. Une mesure CPU contre CPU est d'abord une mesure
de ce que le corpus laisse jouer (`.agent/moteur.md`), donc une carte de plus dans une liste est un
déplacement du résultat et non un défaut.

**Les 25 arrêts sont l'AVEU, publié tel quel** : `first_legal_target` désigne les premières
candidates jusqu'à N et ne répond `done` que lorsque **plus aucune candidate n'est offerte** —
toutes les lignes `target:0:done` du journal portent `alternatives` à **une** entrée. Un siège CPU
ne renonce donc jamais à une cible qu'il pourrait prendre, et il n'en choisit jamais *moins* que le
maximum quand il le peut. C'est ce que l'ADR 0065 demande : le mécanisme est livré, la décision ne
l'est pas.

<a id="le-play-en-resolution-offrait-une-case-refusee"></a>
### ⚠️ UN DÉFAUT LATENT LEVÉ PAR LA MESURE — la 054.1 et le `play` de la 419.3

La seconde paire a **LEVÉ** au premier passage : `Rule 054.1: a card on the board forbids playing
"ogn-013-298" to "battlefield:0"`. Le défaut est **antérieur** à cette task, et la mesure l'établit
— la même paire jouée sur `278ac3de` déroule ses 30 parties sans une erreur.

`RiftboundPlayableCards::allowed()` filtre les Locations d'une carte de la MAIN par
`PlayPermissions` depuis la task-100, et `PlayCard::assertLocation()` pose le refus pour qui
contourne la liste ; **`PlayDestinations::forCard()` ne le filtrait pas**. Une carte que la 419.3
fait jouer (task-88) ou qu'un `banish` rend (task-94) se voyait donc offrir une case que
l'exécution refusait — et la 419.3.c n'a aucun chemin pour un refus, elle dit « *nothing happens
and resolution continues* », pas « une exception ».

Ce qu'il fallait pour l'atteindre est exactement ce que cette task a produit : une carte portant une
restriction de la 054 **et** un `play` en résolution sur le même plateau. Le correctif est le filtre
manquant, par le **même** lecteur (`#jamais-deux-listes`) ;
{@see \App\Plugin\Riftbound\Game\Play\PlayDestinations} `#can-t-beats-can` porte le raisonnement.
**`forToken()` ne le lit pas**, et c'est nommé : un token est CRÉÉ (439) et ne traverse jamais
`assertLocation()`, donc il n'y a aucun désaccord à empêcher.

### Le plateau pré-monté `attaque-cible` a été REJOUÉ, et sa ligne a changé

`make db-e2e` a rougi au premier passage — le scénario n'est pas une donnée, c'est une **partie**,
et `Lux Proving Grounds` (siège CPU) y joue désormais `Singularity`. Deux gestes ont suffi, **graine
inchangée (4)**, et le troisième changement est celui que la mesure imposait :

1. **un `showdown:pass_focus` de plus** au rang 86 — le CPU ouvre un Showdown que la ligne d'avant
   n'ouvrait pas ;
2. **le Corsair `p0:ogn-130-298:1` RESTE à la Base au tour 14** au lieu d'entrer seul au
   Battlefield 0, où l'adversaire le tuait. Les deux `showdown:pass_focus` que son entrée ouvrait
   sont retirés avec elle ;
3. **c'est LUI qu'on engage au tour 18**, et non `Vi` : le Battlefield 0 porte alors **trois** unités
   adverses, donc la question de la 355.8 se pose avec trois candidates.

**Ce que l'état prouve n'a pas bougé d'un mot** — `awaiting.kind: target`, `rule: 355.8`, une source
à une Location du Board, plus d'une candidate, toutes au même Battlefield, `state.closed` et
`state.showdown` — donc `session-attack-target.spec.js` passe sans qu'une ligne de parcours change.
Ce qui a bougé est le **contenu mesuré** : `Crackshot Corsair` `p0:ogn-130-298:1` (et non `:2`), et
`Lecturing Yordle` / `Mega-Mech` / `Daring Poro` au lieu des cinq candidates d'avant. Le checkpoint
les affirme **toutes**, donc un moteur qui redéplacerait la partie fait rougir `make db-e2e` avant
le parcours.

`make js-e2e-full` : **69 parcours verts**, `@long` compris.

### Ce qui reste hors périmètre, nommé

- **`determiner:any`** (355.11) — son unique occupant (`Fox-Fire`) borne le groupe par une **SOMME**
  de Might que rien ne lit, donc un `maximum` sans borne n'aurait aucun autre occupant. C'est aussi
  pourquoi `maximum: null` veut dire « **une** cible » et non « sans borne » : l'écart au ⚖️ n°2 est
  nommé sur le champ lui-même ({@see \App\Plugin\Riftbound\Game\Play\TargetRequirement}
  `#le-sans-borne-na-aucun-occupant`) ;
- **`choose:determiner:up_to`** — même champ, autre énumérateur, et **aucune gratuité mesurée** :
  le `choose` d'une zone hors Board passe par un arrêt (`SuspensionStage`) que ce rang-ci n'ouvre
  pas ;
- **la porte navigateur du `done`** — zéro ligne de JS, consignée dans
  `src/Plugin/Riftbound/.agent/plateau.md#sarreter-de-designer` avec les trois questions qu'une spécification doit
  trancher.

### Le journal des `.agent`

- **`.agent/routing.md`** — la ligne `target` du tableau `awaiting.detail` gagne `remaining` (absent
  sur une clause à cible unique) et la réponse `target:{stepIndex}:done` ; la liste des identifiants
  composés la porte ;
- **`.agent/moteur.md`** — deux sections neuves, `#jusqu-a-n-objets` (355.13/355.11) et
  `#another-est-une-exclusion` (355.9.b) ; la ligne `target` du tableau des attentes nomme la
  nouvelle source et ce que la politique CPU en fait ; `#plus-de-legalactions` nomme les **deux**
  identifiants qui referment une question sans rien désigner ;
- **`.agent/plateau.md`** — `#sarreter-de-designer`, la porte navigateur nommée et non écrite.
