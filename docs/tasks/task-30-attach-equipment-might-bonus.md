# Task 30 — Attach, Equipment et Might Bonus (434, 716-719, 137, 150.2, 818)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 17 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée d'avance le 2026-08-25, sur `main` à `54ffb97`.** Moteur, **trois tranches**, un schéma
(l'attache — voir ci-dessous ce qui existe déjà), un champ de projection (`attachments`), zéro CSS
tant que le thème ne dessine pas un gear attaché (remontée au design). Septième des huit suites,
après la task-29 parce que `[Equip]` (818) est une **capacité activée** du gear. C'est le chantier
que la confrontation Azir a ouvert (`.agent/plan-de-deck.md`, ⚖️ resté ouvert depuis le 2026-08-17).

## Le fait

```
150.2.  An Equipment is a Gear with Effect Text and a Might Bonus.
150.3.  Equipment can have the Equip or Quick-Draw keywords (818, 819).
137.3.  The Might Bonus modulates the Might of the Top-Most Card while attached (137.3.a) ; ignored
        on an object without Might (137.3.b).
718.2.  Attached: its Rules Text is inactive.
718.3.  Its Effect Text abilities are added to the Top-Most Card.
718.4.  Its Might Bonus applies to the Top-Most Card.
719.3.  Top-Most and attached cards are at the same Location (719.3.a : a Move carries them).
719.5.  Leaving the Board detaches.
434.    Attach is a Limited Action (434.2 ; 434.2.a : by a game effect).
818.    Equip.
```
*(À citer mot pour mot au démarrage.)*

Mesuré à la task-20 : **40 Equipment** au corpus, **15 decks sur 36**, et sur le deck Azir la seule
chaîne `event:move_completed` passe par `Eye of the Herald` (« *When I move, play a Recruit
token* »), écouteur en **Effect Text**.

## Références

- Task-20 : `effectTextAbilities` et `mightBonus` dans l'artefact (schéma CardAst 2.151) et
  l'entité ; `document/deck-analyse/limits.md#derivation-contre-guide-azir-task20` (les deux ⚖️
  ouverts : le `nominal` douteux de `ChainLink`, le bout garanti).
- `Game/CardInstance.php` — **`$attachedToInstanceId` EXISTE DÉJÀ** (constructeur, `attachTo()`,
  `attachedToInstanceId()`, sérialisé) : la tranche 1 est plus petite que le plan ne le croyait.
  À vérifier au démarrage : qui l'écrit (probablement personne), et s'il est dans le schéma.
- `Game/Layers/LayersResolver.php` — `buffIncrease()` est le précédent d'une **source lue sur
  l'objet** ; `#snapshotting`.
- `Game/Trigger/UnemittedEvent.php` `Attach` (cas 1, ×3 écoutantes).
- `RiftboundTriggerDetector` — l'écoute par zone ; `#ou`.
- `.agent/plan-de-deck.md` (Azir), `src/Plugin/Riftbound/.agent/plateau.md#unite-blessee` (la remontée au design).

## Spécification

### Tranche 1 — l'état et le Might Bonus

1. `Boardgame` sait le Top-Most d'un objet et ses attachés (`attachedToInstanceId` relu) ; la
   719.3.a (un Move emporte les attachés) ; la 719.5 dans `moveTo()` (à côté des dégâts et du Buff :
   quitter le Board détache — et détache **ce qui était attaché à lui**).
2. Le Might Bonus comme **source de l'Arithmetic** lue sur l'objet (⚖️ n°1), 137.3.b (ignoré sans
   Might), point fixe de la 476 tel quel.
3. `projection.battlefields[].units[].attachments` : les gears attachés, **décrits** (la forme de
   la 7a). Servi aux deux sièges (Board, 107.1.d).
4. Scénario task-08 déclaratif : un +3 attaché, la Might monte ; l'unité meurt, le gear reste sur
   le Board détaché (719.5) ; un Move emporte le gear.

### Tranche 2 — le geste

Le handler `attach` (434) et son émetteur `attached` **dans le même commit** ; `[Equip]` (818) lu
comme une capacité activée du gear (coût, moment, cible « *a friendly unit* ») via le Process de la
task-29. Le compilateur cesse de refuser les Equipment dont l'Effect Text est vide ou compilable.
Les trois écoutantes d'`attach` retournent au refus ou entrent — nommées.

### Tranche 3 — l'Effect Text actif

Les `effectTextAbilities` deviennent des écouteurs **sous condition d'attachement** (718.3),
« *I* » désignant le porteur (136.2.d) : le détecteur lit la source **et** son Top-Most.
`Eye of the Herald` demande en plus `create_token` (×14, `unsupported_node`) — nommé, pas promis.
La mesure de lien de l'étape 14.1 (`ChainLink`) relue avec « *I* = porteur » : le `nominal(2/2)`
d'Azir devient `practical`, ce qui rouvre son playbook — et ferme le ⚖️ du 2026-08-17.

## Décisions ⚖️

### ⚖️ n°1 — le Might Bonus : une couche, un effet, ou une source ?

Il n'est ni un mot-clef (477.2) ni un effet à durée (477.3) : il vaut tant que l'attache tient
(137.3.a), comme un Buff tant que le compteur est posé. **Recommandation : une source de
l'Arithmetic lue sur l'objet** (les attachés du Top-Most, leur `mightBonus` du corpus), à côté du
Buff. L'alternative — un `ActiveEffect` posé à l'attache et retiré au détachement — écrirait deux
fois la même vérité (l'attache **et** l'effet), le défaut que la 1.16 refusait.

**Tranché (Raulnet, 2026-08-25) : A.**

### ⚖️ n°2 — un Equipment posé et jamais attaché

Il entre sur le Board comme Gear (359.2.c) et ne vaut rien tant qu'il n'est pas attaché. L'offrir à
la pose même sans cible d'attache possible ? **Recommandation : l'offrir** — c'est la règle (la
355.8 ne s'applique pas, rien ne cible à la pose), et le moteur offre déjà des unités sans capacité.

**Tranché (Raulnet, 2026-08-25) : A.**

### ⚖️ n°3 — le rendu d'un gear attaché

Rien dans le thème. La donnée est servie (`attachments`) ; le pixel est une **remontée au design**,
à la suite de `#unite-blessee` (blessée, renforcée, buffée — et maintenant équipée). Confirmer
qu'aucune ligne de CSS n'est écrite dans cette task.

**Tranché (Raulnet, 2026-08-25) : A — zéro CSS.**

## Mesure de fin

40 Equipment changent de motif ou entrent (nommés), `riftbound:deck:interactions` sur Azir,
`riftbound:playbook:derive --deck=azir…` produit un playbook ou refuse sous un motif **différent**
de `practically_inert`, une paire CPU vs CPU choisie **pour** un deck à Equipment, Lux/Garen
remesurée à chaque tranche.

## Hors périmètre — nommé

`create_token` (×14), `[Quick-Draw]` (819), `[Weaponmaster]` (725, 821), le rendu (⚖️ n°3), la
correction de `ChainLink` **avant** la tranche 3 (elle déplacerait la mesure de lien de tout le
corpus dans un commit qui fait autre chose).

---

## La mesure d'entrée — prise le 2026-08-25, sur `main` à `790c2d8`, AVANT la première ligne

Elle est publiée ici parce que trois chiffres du cadrage étaient approximatifs et qu'un
quatrième était **faux**. Tout est mesuré sur les artefacts et le corpus normalisé, jamais lu
d'un document.

### Les 40 Equipment, et les trois signaux qui coïncident exactement

Le discriminant est `classification.tags ∋ "Equipment"` dans `cards.normalized.json` — il n'existe
aucun `cardType` `equipment`, les 40 sont des `gear` (sur 115 au corpus). Deux autres signaux
donnent **la même population, 40/40, sans une exception dans un sens ni dans l'autre** : un
`mightBonus` non nul, et un artefact portant `abilities[].fromKeywordId = "equip"`. La 150.2 et la
150.3 sont donc vraies du corpus à la carte près.

### `mightBonus` — 40 cartes, et AUCUN négatif

| Valeur | Cartes |
|---|---|
| `0` | **6** (`Serrated Dirk`, `Recurve Bow`, `Svellsongur`, `Cloth Armor`, `Eye of the Herald`, `Shady Spectacles`) |
| `+1` | 12 |
| `+2` | 14 |
| `+3` | 6 |
| `+4` | 2 (`Blade of the Ruined King`, `Blighted Battleaxe`) |
| absent | 1 140 (aucune carte non-Equipment n'en porte) |

**Les six `0` sont des zéros ÉCRITS**, ce qui confirme la 137.2 (« *A card's Might Bonus can be
+0.* ») sur des cartes réelles — d'où la distinction `null` / `0` que
`PrintedCharacteristics::mightBonusOf()` `#bonus` tient, et qui n'aurait rien changé à une somme.
**Aucun négatif** : le rangement par signe de la 477.3.e est écrit quand même (`LayersResolver`
`#bonus-signe`), la 137.1 disant « *an operator plus an integer* ».

### `effectTextAbilities` — 30 Equipment sur 40

| | Cartes |
|---|---|
| Equipment avec ≥ 1 capacité d'Effect Text | **30** |
| Equipment avec `[]` | **10** — les 9 sans `effectText`, **plus `ven-137` Shady Spectacles** |
| Non-Equipment avec ≥ 1 | **0** |

`Shady Spectacles` est le seul écart : elle porte un `effectText` (un rappel entre parenthèses,
« *(I am a copy of the chosen unit.)* ») et produit **zéro** ability avec **zéro** diagnostic.

Par forme du nœud racine : **`triggered` 15**, **`keyword` 6**, **`static` 4**, **`unresolved` 5**.
Sur les 15 déclenchées, **quatre** portent un effet dont le handler est **déjà écrit** —
`deal_damage` (`Recurve Bow`, `Forgefire Cape`), `draw` (`Sacred Shears`), `buff` (`Warmog's
Armor`), `channel` (`Boneshiver`) — et les onze autres tombent sur `create_token`, `repeat`,
`cost_gated`, `optional`, `conditional`, `banish`, `gain_point`.

⚠️ **`create_token` n'est PAS ×14**, contrairement à ce que la spécification de cette task écrit
plus haut : le nœud apparaît sur **deux** capacités d'Effect Text (`Cull`, `Eye of the Herald`).
Le ×14 est un compte d'une autre population et il n'a pas été retrouvé ; la phrase du hors-périmètre
est corrigée par ce paragraphe et gardée telle quelle au-dessus, selon la discipline qui garde
l'erreur comme renseignement.

### `[Equip]` (818) — une forme UNIQUE sur les 40

Le littéral `"equip"` n'apparaît qu'à un chemin dans tout le corpus : `abilities[N].fromKeywordId`.
Jamais dans `keywordId`, jamais dans `permissiveKeywordIds`. C'est une capacité **activée**
(`kind: activated`) dont l'effet est `effectId: "attach"`, `target: {determiner: self}` et
`attachTo: {determiner: "a", filter: {cardTypeIds: ["unit"], controller: "friendly"}}` —
**identique sur les 40, sans une variation**. La 818.1.c.2 est donc représentée mot pour mot
(« *[Cost]: Attach this gear to a unit you control* ») et la 818.1.b.1 aussi (« *Equip's choice is
a Target* »).

| Forme du coût | n |
|---|---|
| 1 Power d'un domaine nommé | 25 |
| 1 Power `domain: null` (arc-en-ciel, 163.2.b) | 4 |
| 1 Energy + 1 Power | 6 |
| 3 Energy + 1 Power `null` | 1 (`Hextech Gauntlets`) |
| 1 Power + `recycle` 2 depuis le Trash | 1 (`Last Rites`) |
| 1 Power + `kill` une unité amie | 1 (`Blade of the Ruined King`) |
| 1 **XP** | 1 (`Shepherd's Heirloom`) |

`[Quick-Draw]` (819) : **6 cartes**, dont 4 imprimées (toutes Equipment) et 2 accordées
(`Jax, Unmatched`, « *Each Equipment in your hand has [Quick-Draw]* »).

### Les écoutantes d'`attach` — 5 artefacts, **DEUX noms** et non trois

⚠️ Le cadrage écrit « ×3 écoutantes » et `UnemittedEvent::Attach` aussi. La mesure donne **5
artefacts pour 2 noms de carte** :

| Artefacts | Carte | Ce que le déclencheur fait | Où elle est aujourd'hui |
|---|---|---|---|
| `sfd-049-221`, `sfd-224-221`, `sfd-224-star-221` | **Aphelios, Exalted** | `choice` à 3 modes | **exécutable** par inertie (`no_producer`) |
| `sfd-119-221`, `sfd-119a-221` | **Jax, Unrelenting** | `cost_gated` 1 Energy → `draw` 1 | refusée (`unsupported_keyword: weaponmaster`) |

Le « ×3 » est donc un compte d'**artefacts d'une seule des deux cartes**. **Conséquence à retenir
pour la tranche 2** : les trois `Aphelios, Exalted` **retourneront au refus** le jour où `attach`
gagne son émetteur — c'est le cas 1 de `#grain-action`, et il fera descendre les exécutables de 71.

Les cartes portant un **effet** `attach` sont **48** : les 40 Equipment plus 8 non-Equipment
(`Angle Shot`, `Rell, Magnetic`, `Azir, Ascendant` ×2, `Akshan, Mischievous`, `Relentless Pursuit`,
`Grandmaster at Arms`, `Forge of the Fluft`).

### Ce qui refuse les 40 Equipment aujourd'hui

**0 jouable avec effet, 0 exécutable sans effet, 40 refusées.**

| Motif | Détail | n |
|---|---|---|
| `unsupported_effect` | **`attach`** | **28** |
| `unsupported_effect` | `gain_xp` | 1 (`Shepherd's Heirloom`) |
| `unsupported_keyword` | `quick_draw` | 4 |
| `unsupported_keyword` | `unique` | 3 |
| `unsupported_ability` | `activated_cost:recycle` | 1 (`Last Rites`) |
| `unsupported_ability` | `activated_cost:kill:not_self` | 1 (`Blade of the Ruined King`) |
| `unsupported_ability` | `activated:cost_modifier` | 1 (`Hextech Gauntlets`) |
| `trigger_subject_unknown` | `unrecorded/any` | 1 (`Edge of Night`) |

**29 des 40 sont bloquées par leur `[Equip]` lui-même** ; les 11 autres le sont ailleurs, et aucune
n'attend la tranche 2. `attach` est la **tête** du motif `unsupported_effect` sur tout le corpus —
29 cartes, devant `add_resource` 23, `return` 21, `move` 12 — la 29ᵉ étant `Grandmaster at Arms`,
une Legend.

### Les trois chiffres globaux, avant la première ligne

**18 jouables avec effet / 71 exécutables sans effet / 1 091 refusées**, 17 déclencheurs
neutralisés (`no_producer` 9, `own_standard_move` 8).

---

## Tranche 1 — livrée (2026-08-25)

### Livré

- **`Boardgame::attachedTo()`** — les cartes attachées à un objet, **dérivées** de leur propre lien
  et jamais stockées sur le porteur : la 718.5.d (« *A card may be Attached only to a single
  Top-Most card at a time* ») borne le lien du côté de l'attaché, donc un `?string` sur lui **est**
  la règle là où une liste sur le porteur aurait laissé écrire une carte attachée deux fois. La
  434.1.f (« *Attaching a card to a new Top-Most Card will cause it to Detach* ») en devient
  gratuite : réécrire le champ **est** le détachement.
- **La 719.5 en deux endroits**, le partage de la 124.1 mot pour mot — `CardInstance::moveTo()`
  pour l'objet lui-même, `Cleanup::detachFromAbsentTopMost()` pour les autres, parce qu'une
  `CardInstance` ne connaît pas le plateau (§7.3). Le second est le **jumeau exact** de
  `dropEffectsOnAbsentObjects()`, jusqu'à sa forme (collecter les absents, puis couper) et à sa
  place (juste après le Kill de la 3b). Il est posé **avant la 323.7**, et l'ordre décide : un gear
  orphelin devient un « *Unattached non-Unit Gear at a Battlefield* » et rentre à sa Base **dans la
  même passe** au lieu d'attendre l'itération suivante du point fixe de la 322.
- **La 719.3.a dans `StandardMove::relocate()`** — un Move emporte les attachés, à la Location du
  **porteur** (718.5.e autorise un contrôleur différent, et la 719.3 parle de location, pas de
  contrôle). Le pas rendu ne nomme que l'unité : la 718.5.c dit « *cannot be moved separately* » et
  la 434.4.a que ce changement de location « *is not a Move* ».
- **Le Might Bonus comme QUATRIÈME source de l'Arithmetic** (⚖️ n°1, option A) —
  `PrintedCharacteristics::mightBonusOf()` à la couche 0, lu par `LayersResolver::mightBonus()`.
  Première source du résolveur qui ne se lise pas sur l'objet dont on calcule la Might, donc la
  seule qui ait besoin du plateau ; rangée par **signe** entre les deux sous-couches de la 477.3.e.
  Le point fixe de la 476 n'a pas bougé d'une ligne.
- **`attachments` dans la projection**, sur la garnison d'un Battlefield **et** sur la Base — un
  attaché est retiré de la liste plate et niché sous son porteur (434.1.b, 719.3), avec son
  `mightBonus`, son `controller` et son `exhausted` propres.
- **Trois scénarios rejouables déclaratifs** et un fait de plus dans le runner (`attachedTo`).

### Trouvé

- **`CardInstance::$attachedToInstanceId` existait, sérialisé, sans aucun écrivain** — le grep que
  le docblock d'`UnemittedEvent::Attach` promettait. **Aucun schéma ne monte** : la version dit ce
  qu'un payload peut *porter*, et un 1.21 le pouvait déjà. La tranche est plus petite que le plan ne
  le croyait, exactement là où le cadrage l'avait prévu.
- **La 719.5 ne dit RIEN du cas qu'on croyait qu'elle disait.** Elle parle du **Top-Most** qui s'en
  va (« *all Attached cards Detach from it, remaining in their current zones* ») ; l'**attaché** qui
  s'en va n'a aucune règle en propre. Le fondement écrit dans `moveTo()` est donc la **719.3** lue
  par l'absurde — les deux cartes sont « *at the same location* », et une carte au Trash n'est à la
  location de personne. Écart au cadrage, qui disait « la 719.5 dans `moveTo()` ».
- **La moitié « détacher les autres » ne PEUT pas vivre dans `moveTo()`** (§7.3), donc le cadrage
  demandait quelque chose de structurellement impossible. Le partage retenu est celui que la 124.1
  avait déjà écrit, et il a l'avantage de nommer le mot qui les distingue : la 124.1 **efface**, la
  719.5 ne fait que **couper le lien**.
- **Le `+0` de la 137.2 existe sur six cartes réelles**, donc la distinction `null` / `0` n'est pas
  théorique — même si elle ne change aucune somme aujourd'hui.
- **`RiftboundBaseView` avait le même défaut que la garnison**, et personne ne l'avait vu parce que
  rien n'attachait : une unité peut entrer à sa Base (355.2.a.1) et y être équipée, donc le gear s'y
  serait dessiné comme une carte de plus.

### Mesuré

| | avant (`790c2d8`) | après |
|---|---|---|
| `make test` | 1 824 | **1 840** (35 499 assertions) |
| `test-suites-check` | 1 824 = 1 043+196+497+88 | **1 840 = 1 059+196+497+88** |
| scénarios rejouables | 56 | **59** |
| `effects:coverage` | 18 / 71 / 1 091 | **18 / 71 / 1 091** (inchangé, chaque motif tête pour tête) |
| déclencheurs neutralisés | 17 | **17** |
| `make stan` | `[OK] No errors` | **`[OK] No errors`**, baseline inchangée |
| `make cs` | — | **0 fichier réaligné** |
| `deck-analyse:remeasure` | — | **429 valeurs, 0 écart** |
| `make db-e2e` | 117/15/20/111 | **117/15/20/111** |

**CPU vs CPU — IDENTIQUE au chiffre près**, `Lux Proving Grounds` / `Garen Proving Grounds` :
17/50/**32,1**/σ9,5, **20-10**, 30/30 terminées, 427 cartes, 2 047 taps, 26 cibles, 276 résolutions
(`draw` 138, `deal_damage` 84, `kill` 54), 0 Burn Out, 13 630 pas en 100,7 s, et la suite des
demi-tours identique **graine par graine**. Aucune seconde paire n'est mesurable et la raison est
la plus forte du dossier : **aucune carte du corpus ne peut attacher**, le handler arrivant à la
tranche 2 — un plateau CPU ne peut donc par construction rien porter de ce que cette tranche lit.
Base de mesure supprimée.

### Écarté nommément

- **La 719.5.a** — « *The player that controls the Top-Most Card … decides the order these cards
  Detach in* ». Elle ne devient observable qu'avec **deux** attachés **et** un déclenchement sur le
  détachement : aucun `effectId` de détachement n'a de handler et aucune carte du corpus n'écoute
  ce fait, donc l'ordre ne décide de rien. Le jour où l'un des deux arrive, c'est une Decision
  Request et pas une boucle à réordonner.
- **`Boardgame::isTopMost()`**, écrite puis **retirée** dans la même tranche : aucun appelant, et un
  prédicat qui n'aurait qu'à comparer `attachedTo()` à `[]` est une seconde façon de poser la même
  question. La dérivation est documentée, la méthode non.
- **Le handler `attach` et l'émetteur `attached`** — tranche 2, et par contrat ils arriveront dans
  le même commit (`#grain-action`).
- **Les `effectTextAbilities`** — tranche 3. `RiftboundPrintedCharacteristics::readKeywords()` les
  écarte toujours **exprès** (136.2.b), et son docblock le disait déjà : un `[Shield 2]` d'Effect
  Text protégerait le gear et non le porteur.
- **Zéro ligne de CSS, zéro ligne de JS** (⚖️ n°3) : la donnée est servie, le pixel est une
  remontée au design (`src/Plugin/Riftbound/.agent/plateau.md#unite-blessee`, quatrième état).

### À vérifier au merge

- **`js-e2e` et le parcours `@long` n'ont pas été rejoués.** `make db-e2e` remonte les quatre
  plateaux au pas près (117/15/20/111), la paire CPU vs CPU est identique graine par graine et la
  tranche n'ajoute aucun geste d'écran — le parcours long est donc attendu à l'identique. **C'est
  une prédiction, pas une mesure.**
- **Personne n'a vu un gear attaché dans un navigateur**, et personne ne le peut : aucune carte du
  corpus n'attache. Ce que les tests tiennent est la **forme** du champ plus un plateau monté à la
  main.

---

## Tranche 2 — livrée (2026-08-25)

### Livré

- **`Game/Action/Attach`** — la Game Action de la 434, avec son émetteur `attached` **dans le même
  commit** (`#grain-action`). Elle rend un **booléen** : la 434.1.g et la 434.1.h disent deux fois
  qu'attacher une carte à son porteur **courant** « *will not have any effect* » / « *nothing
  additional happens* », donc le cri suit le geste. C'est le **troisième** geste de ce moteur dont
  le fait ne se produit pas à chaque appel, après `Buff::place()` et `Buff::spend()`.
- **La 434.4 sans passer par `StandardMove`** — « *its location becomes the same as the new
  Top-Most Card* », suivi de « *This is not a Move* » (434.4.a). Aucun `move_completed` (453), aucun
  Contested (450), aucun coût de la 144.2. Et la **Base du porteur** (719.3) et jamais celle de
  l'attaché : la 718.5.e autorise deux contrôleurs différents, la 719.3 parle de **location**, et la
  718.5.f garantit que le contrôle ne bouge pas.
- **`GameEvent::Attached`**, huitième émetteur, avec le docblock de `UnemittedEvent::Attach`
  **déménagé** plutôt qu'effacé — le précédent de `CardDiscarded`, `UnitBuffed` et `BuffSpent`. Il
  s'appelle `attach` et non `equipped` : la 818.2 fait d'« *Equipped* » un fait plus étroit (un
  Top-Most attaché par une carte **Equipment**), et le corpus n'écoute que `attach`.
- **`ExecutableEffect::Attach`** et le second sélecteur — un nœud `attach` porte `target`
  (`determiner: self`) **et** `attachTo` (la Target de la 818.1.b.1). `targetField()` dit lequel des
  deux la 355.8 met en question ; le compilateur vérifie que `target` est bien `self` (818.1.b) et
  consomme les deux champs.
- **`[Equip]` par le Process de la task-29, sans une ligne de plus** (`#equip-zero-ligne`), et un
  test d'API qui déroule le cycle entier sur le chemin HTTP.
- **La Might servie à la BASE**, corrigée — voir « Trouvé ».

### Trouvé

- **`[Equip]` n'a demandé AUCUNE ligne au chemin d'activation.** `fromKeywordId` n'est lu nulle part
  dans `src/` : la task-29 offrait déjà ces quarante capacités comme n'importe quelle
  `kind: activated`, et seul leur **effet** les refusait. La 818.1.c.2 dit exactement ça — « *Equip
  is functionally short for "[Cost]: Attach this gear to a unit you control"* » —, donc c'est un
  raccourci d'écriture et pas un mécanisme. Le ⚖️ n°1 de la task-29 (un seul Process of Play) est
  vérifié une fois de plus, par une tranche qui aurait pu avoir à l'étendre.
- **⚠️ LA MIGHT SERVIE À LA BASE ÉTAIT L'IMPRIMÉE, et le défaut est plus vieux que la task.**
  `RiftboundBaseView` décrivait ses cartes par le corpus et n'écrasait jamais `might`, là où
  `RiftboundBattlefieldView` `#might` le fait depuis la task-23. Un `+2 [M] this turn` (477.3,
  tranche 2 de la task-23) ou un compteur de Buff (703, tranche 3) sur une unité **à sa Base**
  donnaient donc déjà un écran qui affiche 3 pendant que le Cleanup compare 5.

  Ce que cette task change est la **fréquence** — une unité s'équipe le plus souvent chez elle avant
  de marcher —, et c'est le **test d'API** qui l'a trouvé, pas une lecture : l'assertion « la Might
  monte » a rendu 3 au lieu de 6 sur une attache pourtant réussie. Corrigé dans la même tranche.
- **`ExecutableEffect` a son premier effet à DEUX sélecteurs**, et les confondre aurait été faux des
  deux côtés : lire `target` demanderait au joueur de désigner le gear qu'il vient d'activer, et
  **ignorer** `attachTo` attacherait à n'importe quoi — le « structurellement valide, sémantiquement
  faux » de `docs/CARDAST.md` dans sa forme la plus coûteuse, puisque le champ n'était dans aucune
  liste de refus.
- **`Attach` est le premier appelant d'`$sourceInstanceId` par une Game Action.** Le docblock
  d'`EffectExecutor::execute()` disait « *les sept Game Actions ne le regardent jamais* » ; la
  huitième le regarde, parce que la carte attachée **est** la source (818.1.b).

### Mesuré

| | tranche 1 | tranche 2 |
|---|---|---|
| `make test` | 1 840 | **1 852** (35 562 assertions) |
| `test-suites-check` | 1 840 = 1 059+196+497+88 | **1 852 = 1 071+196+497+88** |
| `effects:coverage` | 18 / 71 / 1 091 | **18 / 93 / 1 069** |
| déclencheurs neutralisés | 17 | **14** |
| émetteurs / verdicts | 7 / 27 | **8 / 26** |
| `make stan` | `[OK]` | **`[OK]`**, baseline inchangée |
| `make cs` | 0 | **0 fichier réaligné** |
| `deck-analyse:remeasure` | 429 / 0 écart | **429 / 0 écart** |
| `app:deck:baseline` | — | **aucune distribution ne bouge** (seul `generatedAt` change, fichier rendu à `git`) |
| `make db-e2e` | 117/15/20/111 | **117/15/20/111** |

**25 Equipment entrent, 3 cartes reviennent au refus** — le +22 net, et la première fois qu'un même
commit déplace les deux colonnes dans les deux sens. Les 15 Equipment qui restent dehors le sont
pour autre chose que leur `[Equip]` : `quick_draw` ×4, `unique` ×3, trois coûts non standard,
`gain_xp` ×1, `trigger_subject_unknown` ×1, plus trois refusées plus profond sur leur capacité.

**CPU vs CPU — IDENTIQUE au chiffre près** (`#duree-cpu-30`), et **trois** causes indépendantes
l'expliquent, chacune suffisante : un siège CPU n'active jamais (`#never-activates`), un Gear n'est
pas classé jouable depuis une main (351.1), et la tranche 1 ne pose rien du tout. Base de mesure
supprimée.

### Écarté nommément

- **Les huit cartes NON-Equipment qui attachent** (`Angle Shot`, `Rell, Magnetic`,
  `Azir, Ascendant` ×2, `Akshan, Mischievous`, `Relentless Pursuit`, `Grandmaster at Arms`,
  `Forge of the Fluft`) : elles attachent une carte **qu'elles ne sont pas**, donc deux objets à
  désigner là où la 355.8 n'en pose qu'un. Refusées par `assertAttachesSelf()` sous
  `unsupported_field`, nommément.
- **`[Quick-Draw]` (819)** — 6 cartes, dont 4 Equipment. La 819.1.d en fait « *[Reaction]* » plus
  « *When you play this, attach it to a Unit you control* », donc un déclenchement **et** une
  permission conditionnelle : c'est le pendant d'Ambush (822) côté attache, et une task à soi.
- **La 719.5.a** (le contrôleur décide l'ordre des détachements) et **`[Weaponmaster]` (821)**,
  reconduits de la tranche 1.
- **`unique`** (3 cartes) — une règle de construction de deck, pas un mécanisme de partie.
- **Aucun scénario rejouable neuf** : `[Equip]` se lit dans le **corpus**, et la famille court sans
  base de données (`GameScenarioRunner` `#cout-declare`). Les trois scénarios de la tranche 1
  couvrent l'attache **déclarée** ; le geste est couvert par `AttachTest` et par le chemin HTTP.
- **Zéro ligne de CSS, zéro ligne de JS** (⚖️ n°3), inchangé.

### À vérifier au merge

- **`js-e2e` et le parcours `@long` n'ont pas été rejoués.** `make db-e2e` remonte les quatre
  plateaux au pas près, la paire CPU vs CPU est identique graine par graine, et la tranche n'ajoute
  aucun geste d'écran — le parcours long est attendu à l'identique. **Prédiction, pas mesure.**
- **Personne n'a équipé une unité dans un NAVIGATEUR.** Le cycle est éprouvé de bout en bout sur le
  chemin HTTP (`GameSessionEquipTest`, 5 tests) depuis un plateau monté à la main ; aucun plateau
  pré-monté ne le porte, parce qu'un Gear n'est pas jouable depuis une main et qu'un siège CPU
  n'active jamais — les deux gestes qu'il faudrait pour y arriver par une partie réelle.

---

## Tranche 3 — livrée (2026-08-25)

### Livré

- **`RiftboundEffectCompiler::effectTextListeners()`** — la section 136 écoute, **pour le compte du
  porteur** (718.3). C'est la seconde porte du compilateur vers les capacités d'une carte, et la
  première qui lise la seconde liste de l'artefact.
- **`effectTextIsHonoured()` et le refus d'`[Equip]`** — le `#grain-action` appliqué à l'attache, et
  c'est la moitié qui répare la tranche 2 (voir « Trouvé »). Critère : **chaque** capacité de la
  section est un écouteur valide ; une section vide est honorée (136.2.a).
- **`AbilitySection` et le schéma 1.22** — `ChainItem::$sourceAbilitySection` dit de laquelle des
  deux listes un `sourceAbilityIndex` parle.
- **Le détecteur lit la source ET son Top-Most** : `selfInstanceId` porte l'identité que « *me* »
  désigne (136.2.d), le contrôleur comparé par la 383 est celui du porteur (718.3, 718.5.e), et une
  carte attachée **échange** sa liste plutôt que d'en gagner une seconde (135.4).
- **`ChainLink` relu avec « *I* = porteur »** — la fermeture des deux ⚖️ que la task-20 avait
  laissés ouverts, et le motif pour lequel toute cette task a été ouverte.

### Trouvé

- **⚠️ LA TRANCHE 2 AVAIT TRANSFORMÉ UN SILENCE EXACT EN PERTE SILENCIEUSE**, et c'est la trouvaille
  qui a décidé du contenu de cette tranche. Tant que rien ne pouvait attacher, ignorer la section 136
  n'était pas une perte : la 136.2.b la rend **inactive**, donc il n'y avait rien à honorer — et
  `EffectTextIsNotCompiledTest` le tenait sur le fichier du compilateur, avec sa règle. L'attache a
  un producteur depuis la tranche 2 : équiper un `Doran's Shield` **réveille** son `[Tank]`, que
  rien n'applique, et le moteur affirmerait donc une unité qui ne l'a pas.

  Le refus se pose sur la plus petite action qui mentirait, et ce n'est **pas** la carte : poser le
  gear sur le Board ne ment sur rien (359.2.c). C'est l'**activation d'`[Equip]`** — le cas 2 de
  `#grain-action`, transposé mot pour mot.
- **Le fichier `EffectTextIsNotCompiledTest` a changé de NOM**, et son propre docblock l'avait
  annoncé (« *Le jour où l'attachement sera écrit (716-721), c'est justement cette section-là que le
  compilateur activera sur le porteur* »). Il tenait une propriété plus forte que la règle — « le
  moteur ne lit **jamais** `effectTextAbilities` », vérifiée par un `assertStringNotContainsString`
  sur le fichier — qui cesse d'être vraie ici. Renommé
  `EffectTextIsInactiveUnlessAttachedTest` et **rétréci à ce qui reste vrai** : la section n'entre
  pas par le Rules Text.
- **Une carte attachée écoutait DEUX fois** dans la première rédaction — par sa section 136 **et**
  par son Rules Text. La 135.4 l'interdit (« *A card's printed Rules Text is **Inactive** while that
  card is Attached* »), donc l'attache **échange** une liste contre l'autre. Trouvé par le test qui
  l'affirmait, pas par relecture.
- **⚠️ UNE SEULE CARTE DU CORPUS ÉCOUTE par sa section 136** — `Sacred Shears` (sfd-172-221),
  `permanent_killed` → `draw` — et c'était mesuré **avant** d'écrire. Les quatorze autres
  `triggered` d'Effect Text sont bloquées par leur événement (`conquered` ×4, `move_completed` ×2,
  `gains_*_designation` ×2, `cleanup_started`), par leur effet (`create_token` ×2, `repeat`,
  `optional`, `conditional` ×2, `banish`, `gain_point`, `cost_gated`, `modifier`), ou par les deux.
- **Un rang seul avait cessé d'être une adresse**, et `Sacred Shears` est le cas qui le montre :
  son `abilities[0]` est son `[Equip]`, son `effectTextAbilities[0]` est le déclenchement qui
  pioche. **La couche de diagnostic avait payé cette leçon à la task-20** (`DiagnosticNode::$section`)
  et le moteur ne l'apprend qu'ici — c'est le seul champ du payload dont la justification vienne
  d'un **autre** schéma.
- **Les deux ⚖️ d'Azir étaient tous les deux justes, et le refus tient quand même.** Le `nominal`
  était douteux (il devient `practical`) **et** le bout garanti était réel (`0/3` copies, le motif
  devient `out_of_hand`). Le refus a donc changé de nature une troisième fois, et il ne décrit plus
  une limite du dépôt mais le deck : un plan de mulligan ne peut pas viser une Legend que le montage
  pose (107.4.d).

### Mesuré

| | tranche 2 | tranche 3 |
|---|---|---|
| `make test` | 1 852 | **1 858** (35 578 assertions) |
| `test-suites-check` | 1 852 = 1 071+… | **1 858 = 1 077+196+497+88** |
| `effects:coverage` | 18 / 93 / 1 069 | **18 / 93 / 1 069** (inchangé) |
| déclencheurs neutralisés | 14 | **14** |
| `SCHEMA_VERSION` | 1.21 | **1.22** |
| `make stan` | `[OK]` | **`[OK]`**, baseline inchangée |
| `make cs` | 0 | **1 fichier réaligné**, puis `cs-check` à 0 |
| `deck-analyse:remeasure` | 429 / 0 écart | **429 / 0 écart** |
| `playbook:derive` | — | **0 écrit, 26 inchangé, 10 sans chaîne** |
| `make db-e2e` | 117/15/20/111 | **117/15/20/111** |

**L'offre d'`[Equip]`, elle, se mesure à part** — aucune colonne de couverture ne la compte : **11
Equipment sur 40** gardent leur `[Equip]` (les dix à section vide plus `Sacred Shears`), **29** le
perdent ; sur les **25 exécutables**, il en reste **trois** d'équipables (`B.F. Sword`,
`Doran's Blade`, `Sacred Shears`).

**`ChainLink` sur les 36 decks** : un **seul** couple bouge — nominal 42 → **41**, practical
280 → **281**, indeterminate inchangé à 50 ; les totaux par chaîne ne bougent pas. Azir passe de
`nominal(2/2)` à **`practical(1/2)`**, et son second couple (`ogn-043-298`) reste `nominal`, ce qui
est juste — il ne bouge aucune unité amie.

**CPU vs CPU — IDENTIQUE au chiffre près** aux trois tranches (`#duree-cpu-30`). Base de mesure
supprimée.

### Écarté nommément

- **Les quatorze `triggered` d'Effect Text qui n'écoutent pas**, chacune sous sa cause mesurée
  ci-dessus. `Eye of the Herald` — la carte qui a ouvert ce chantier côté deck-analyse — reste
  dehors **par son effet et non par sa section** : `create_token` n'a pas de handler. C'est le
  « nommé, pas promis » du cadrage, vérifié.
- **Les `keyword` d'Effect Text** (6 cartes : `assault`, `shield`, `tank`, `deflect`, `ganking`,
  `hunt`). Les honorer demanderait que `PrintedCharacteristics` lise la section — ce qu'elle écarte
  **exprès** (136.2.b) — donc un applicateur avant un lecteur. En attendant, leur `[Equip]` est
  refusé, ce qui est le côté sûr.
- **Les `static` (4) et les `unresolved` (5)** — la 479 n'a aucun producteur, et cinq des six
  diagnostics du corpus vivent dans cette section.
- **Les unités À UN BATTLEFIELD n'écoutent toujours pas**, ni par leur Rules Text ni par une attache.
  C'est une limite **héritée** de `RiftboundTriggerDetector` `#ou` et non introduite ici :
  `attachedEars()` balaie exactement les mêmes zones que la boucle du Rules Text, pour ne pas créer
  une seconde moitié de la même lacune.
- **La 719.5.a**, **`[Quick-Draw]`** et **`[Weaponmaster]`**, reconduits des deux tranches
  précédentes.
- **Zéro ligne de CSS, zéro ligne de JS** (⚖️ n°3), sur les trois tranches.

### À vérifier au merge

- **`js-e2e` et le parcours `@long` n'ont pas été rejoués** sur les trois tranches. `make db-e2e`
  remonte les quatre plateaux au pas près, la paire CPU vs CPU est identique graine par graine, et
  aucune des trois n'ajoute de geste d'écran — le parcours long est attendu à l'identique.
  **Prédiction, pas mesure.**
- **Personne n'a vu un Effect Text se déclencher.** `Sacred Shears` peut le faire — elle est
  exécutable, son `[Equip]` est offert, et sa section écoute — mais y arriver demande qu'un humain
  l'équipe puis que le porteur meure, ce qu'aucun plateau pré-monté ne produit et qu'aucun siège CPU
  ne fera (`#never-activates`). Le cycle est éprouvé par cinq tests de détecteur sur un plateau monté
  à la main.
- **`app:deck:baseline` n'a pas été recommitée** : elle ne déplace aucune distribution, seul son
  `generatedAt` change, et le fichier suivi a été rendu à `git` pour ne pas churner.

## Mesures

Blocs déménagés depuis `.agent/mesures.md` le 2026-09-04 (task-62), mot pour
mot, ancres conservées.

<a id="attach-remesure"></a>
**ET 18 ET 93 DEPUIS LE 2026-08-25 — task-30, tranche 2, le handler `attach` (434) et son
émetteur `attached`.** C'est le plus gros mouvement de la SECONDE colonne depuis Assault et
Shield, et le premier du dépôt où un handler et un émetteur écrits dans le même commit
déplacent les chiffres dans les **deux** sens en même temps.

| | task-29 | task-30 tranche 2 |
|---|---|---|
| jouables avec effet | 18 | **18** |
| exécutables sans effet | 71 | **93** |
| refusées | 1 091 | **1 069** |
| déclencheurs neutralisés | 17 | **14** |

**VINGT-CINQ Equipment entrent, TROIS cartes reviennent au refus** — d'où le +22 net. Les
entrantes sont exactement celles dont le `[Equip]` était le seul obstacle
(`unsupported_effect: attach` ×28, moins trois refusées plus profond) : `Serrated Dirk`,
`Recurve Bow`, `Skyfall of Areion`, `Doran's Shield`, `Brutalizer`, `Guardian Angel`,
`Experimental Hexplate`, `World Atlas`, `Doran's Blade`, `Hexdrinker`, `Warmog's Armor`,
`Trinity Force`, `Boneshiver`, `Doran's Ring`, `Boots of Swiftness`, `Cull`,
`Eye of the Herald`, `B.F. Sword`, `Sacred Shears`, `Blighted Battleaxe`, `Soul Sword`,
`Hunter's Machete`, `Pendulum Blade`, `Hand Hammer`, `Jagged Cutlass`.

**AUCUNE n'entre dans la première colonne**, et c'est exact : un `[Equip]` est une capacité
**activée** (818.1), pas un effet de Play — la carte est donc « exécutable sans rien
exécuter » au sens de cette colonne, comme les porteuses d'`[Assault X]` de la task-23.

**Les QUINZE Equipment qui restent dehors** le sont pour autre chose que leur `[Equip]`, et
chaque ligne dit son travail : `unsupported_keyword` ×7 (`quick_draw` sur `Long Sword`,
`Sterak's Gage`, `Cloth Armor`, `Spinning Axe` ; `unique` sur `Forgefire Cape`,
`Rabadon's Deathcrown`, `Shurelya's Requiem`), `unsupported_ability` ×6 (`Svellsongur`,
`The Zero Drive`, `Last Rites`, `Blade of the Ruined King`, `Hextech Gauntlets`,
`Shady Spectacles`), `unsupported_effect: gain_xp` ×1 (`Shepherd's Heirloom`) et
`trigger_subject_unknown` ×1 (`Edge of Night`).

<a id="attach-emetteur"></a>
**ET TROIS CARTES RETOURNENT AU REFUS — le cas 1 de `#grain-action` pour la QUATRIÈME fois.**
`attach` quitte `UnemittedEvent` pour `GameEvent` (7 émetteurs → **8**, 27 verdicts → **26**),
donc la capacité qui l'écoutait cesse d'être inerte :

| Carte | Ce qui la refuse maintenant |
|---|---|
| `Aphelios, Exalted` (sfd-049-221, sfd-224-221, sfd-224-star-221) | `unsupported_trigger` — son sujet est `unrecorded/any` |

**Les écoutantes sont DEUX noms et non trois**, et le cadrage se trompait : `UnemittedEvent`
écrivait « ×3 écoutantes » en comptant les **artefacts** d'une seule des deux cartes.
`Jax, Unrelenting` (sfd-119-221, sfd-119a-221) est la seconde, et elle était déjà refusée
ailleurs (`unsupported_keyword: weaponmaster`) — le cas de `Fae Dragon` avec `buff_spent`
(`#fae-dragon-ne-bouge-pas`), reproduit à l'identique.

<a id="equip-zero-ligne"></a>
**⚠️ ET `[Equip]` N'A DEMANDÉ AUCUNE LIGNE AU CHEMIN D'ACTIVATION**, ce qui est la trouvaille
de forme de la tranche. `fromKeywordId` n'est lu **nulle part** dans `src/` — un grep le dit —
donc la task-29 offrait déjà ces quarante capacités comme n'importe quelle `kind: activated` ;
seul leur **effet** les refusait. Le handler écrit, elles entrent sans qu'une ligne de
`RiftboundActivations` ni de `PlayCard::activate()` change. C'est exactement ce que la
818.1.c.2 dit — « *Equip is functionally short for "[Cost]: Attach this gear to a unit you
control"* » : un raccourci d'écriture, pas un mécanisme.

**Le seul effet de ce moteur dont la cible ne se lise pas dans `target`** : un nœud `attach`
porte **deux** sélecteurs, `target` (`determiner: self` sur les 40 — la 818.1.b attache « *the
card with Equip* ») et `attachTo` (la Target de la 818.1.b.1). `ExecutableEffect::targetField()`
dit lequel des deux la 355.8 met en question, et le compilateur refuse tout `attach` dont le
`target` n'est pas `self` — c'est ce qui écarte les huit cartes non-Equipment qui attachent
**autre chose qu'elles-mêmes** (`Angle Shot`, `Grandmaster at Arms`…), lesquelles demanderaient
de désigner deux objets là où la 355.8 n'en pose qu'un.

<a id="might-a-la-base"></a>
**⚠️ ET LA TRANCHE A TROUVÉ UN DÉFAUT PLUS VIEUX QU'ELLE — la Might servie à la BASE était
l'IMPRIMÉE.** `RiftboundBaseView` décrivait ses cartes par le corpus et n'écrasait jamais
`might`, là où `RiftboundBattlefieldView` `#might` le fait depuis la task-23. Un `+2 [M] this
turn` (477.3) ou un compteur de Buff (703) posés sur une unité **à sa Base** produisaient donc
déjà un écran qui affiche 3 pendant que le Cleanup compare 5 — le défaut date de la task-23 et
personne ne l'avait vu, parce qu'il fallait pour s'en apercevoir une unité de Base dont la
Might courante diffère de l'imprimée.

Ce que la task-30 change est la **fréquence** : une unité s'équipe le plus souvent chez elle
avant de marcher, donc le cas cesse d'être rare. Corrigé dans la même tranche — la Base sert
`UnitMight::of()` comme le Battlefield —, et c'est le test d'API de l'équipement qui l'a
trouvé, pas une lecture.

<a id="effect-text-actif"></a>
**ET L'EFFECT TEXT DEVIENT ACTIF SOUS ATTACHEMENT — task-30, tranche 3 (2026-08-25), et la
tranche 2 avait besoin d'elle.** Les trois colonnes ne bougent pas (18 / 93 / 1 069, 14
déclencheurs neutralisés, les deux listes de corpus à 29 et 35), et ce qui bouge est une
**offre** que ces colonnes ne comptent pas.

**La tranche 2 avait transformé un silence EXACT en perte silencieuse**, et c'est la trouvaille
de celle-ci. Tant que rien ne pouvait attacher, ignorer la section 136 était exact — la 136.2.b
la rend inactive, donc il n'y avait rien à honorer, et `EffectTextIsNotCompiledTest` le tenait
sur le fichier du compilateur. L'attache a un producteur depuis la tranche 2 : équiper un
`Doran's Shield` **réveille** son `[Tank]` (136.2.b), que rien n'applique.

**Le refus se pose donc sur `[Equip]` et pas sur la carte**, ce qui est le cas 2 de
`#grain-action` transposé — « la carte est jouable et son Move est refusé » devient « la carte
est jouable et son `[Equip]` est refusé ». Poser le gear sur le Board ne ment sur rien
(359.2.c) ; c'est l'attache qui mentirait.

**Le critère est « chaque capacité de la section ÉCOUTE »**, et il n'y a aucun jugement à
porter : une capacité de la section 136 n'a qu'une façon d'agir dans ce moteur (718.3,
écouter), donc un `keyword`, un `static` ou un `unresolved` n'est pas honoré — et un
`triggered` dont l'événement n'a pas d'émetteur est **inerte**, donc pas un écouteur non plus.
Une section **vide** est honorée : les dix Equipment sans Effect Text n'ont rien à honorer
(136.2.a).

Mesuré : **11 Equipment sur 40 gardent leur `[Equip]`** — les dix à section vide plus
`Sacred Shears` —, **29 le perdent**. Sur les 25 Equipment **exécutables**, il en reste
**trois** d'équipables : `B.F. Sword`, `Doran's Blade` et `Sacred Shears`.

<a id="une-seule-ecoute"></a>
**⚠️ ET UNE SEULE CARTE DU CORPUS ÉCOUTE PAR SA SECTION 136**, mesuré avant d'écrire :
`Sacred Shears` (sfd-172-221), `permanent_killed` → `draw`. Les quatorze autres `triggered`
d'Effect Text sont bloquées par leur événement (`conquered` ×4, `move_completed` ×2,
`gains_*_designation` ×2, `cleanup_started` ×1 — tous sans émetteur) ou par leur effet
(`create_token` ×2, `repeat`, `optional`, `conditional` ×2, `banish`, `gain_point`,
`cost_gated`, `modifier`), le plus souvent par les deux.

`Eye of the Herald` — la carte qui a ouvert tout ce chantier côté deck-analyse — reste dehors
**par son effet et non par sa section** : son `create_token` n'a pas de handler. C'est le
« nommé, pas promis » du cadrage, vérifié.

**Le rang seul avait cessé d'être une adresse**, et c'est le schéma **1.22** :
`ChainItem::$sourceAbilitySection` dit de laquelle des deux listes un `sourceAbilityIndex`
parle. `Sacred Shears` est le cas réel — son `abilities[0]` est son `[Equip]`, son
`effectTextAbilities[0]` est le déclenchement qui pioche, et résoudre l'un pour l'autre
attacherait un gear là où il faut piocher. **La couche de diagnostic avait payé cette leçon à
la task-20** (`DiagnosticNode::$section`) ; le moteur ne l'apprend qu'ici, parce qu'il
n'atteignait pas la seconde liste avant.

**Une carte attachée ÉCHANGE une liste contre l'autre**, elle n'en gagne pas une seconde : la
135.4 rend son Rules Text **Inactive** pendant ce temps. C'est la moitié qu'un test tient à
part (`RiftboundTriggerDetectorTest`), et elle n'était pas gratuite — la première rédaction
laissait le gear écouter deux fois.

**Et « *me* » désigne le PORTEUR** (136.2.d, 718.3), ce qui est la seule chose que le détecteur
ne pouvait pas deviner : `selfInstanceId` porte cette identité à côté de l'`instanceId` du gear,
et le contrôleur comparé par la 383 est celui du porteur — la 718.5.e rend le cas observable, un
gear adverse attaché à une unité amie écoutant pour l'ami.

<a id="duree-cpu-30"></a>
#### Ce que l'attache y a changé — remesuré le 2026-08-25 (task-30, tranches 1 et 2)

**RIEN, aux deux tranches, et il n'y a qu'UNE paire** — le cas de la task-29 tranche 3, avec une
raison de plus.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-29 tranche 3 | 17 / 50 / **32,1** / 9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |
| task-30 tranche 1 | 17 / 50 / **32,1** / 9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |
| task-30 tranche 2 | 17 / 50 / **32,1** / 9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |
| task-30 tranche 3 | 17 / 50 / **32,1** / 9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |

Suite identique **graine par graine** (`22,50,30,26,45,45,35,37,24,19,19,21,29,34,31,43,23,49,40,
30,39,17,23,34,44,32,36,41,24,22`) et mêmes effets résolus (`draw` 138, `deal_damage` 84,
`kill` 54).

**Aucune seconde paire n'est mesurable, et TROIS causes indépendantes l'empêchent** — chacune
suffirait :

1. **un siège CPU n'active jamais** (`FirstPlayThenFirstMovePolicy` `#never-activates`), or
   `[Equip]` est une capacité **activée** (818.1) : rien ne peut donc l'emprunter ;
2. **un Gear n'est pas classé jouable** depuis une main (351.1, `RiftboundPlayableCards::kindOf()`),
   donc les 25 entrantes n'arrivent sur le Board que si un montage les y pose ;
3. **la tranche 1 ne pose rien du tout** — elle apprend au résolveur à lire un état qu'aucun geste
   ne produisait encore ; et la tranche 3 **retire** une offre (`[Equip]` sur 29 Equipment) qu'aucun
   siège CPU n'aurait prise de toute façon.

C'est la même phrase qu'aux huit remesures précédentes — « une mesure CPU vs CPU est d'abord une
mesure de ce que le corpus laisse jouer » — arrivée à son cas limite pour la seconde fois : ici ce
n'est ni le corpus ni la politique seuls, c'est **les deux plus la classification des Gear**. Le
premier chiffre qui bougera demandera un `CardScorer` **et** un Gear jouable.

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### `units[].attachments` et la Might servie à la Base — déménagé de `.agent/routing.md`

**ET UNE CLEF DE PLUS DEPUIS LE 2026-08-25 — `units[].attachments`** (task-30, tranche 1). C'est
la liste des cartes **attachées** à cette unité (718, 719), décrites, servie aux deux sièges comme
le reste du champ. La **même clef** est servie sur chaque carte de `seats[i].base` — une unité peut
entrer à sa Base (355.2.a.1) et y être équipée, donc la question s'y pose à l'identique.

Six choses, et un test tient chacune :

- **un attaché n'est PAS une ligne de la garnison.** La 719.3 le met « *at the same location* » que
  son porteur, donc il est réellement dans la zone du Battlefield — et la 434.1.b le décrit posé
  **sous** lui (« *nothing else from the card or cards Attached* » n'est visible). La projection le
  **retire** donc de `units` et le niche ici : trois cartes dans la zone, deux unités servies. Sans
  ce démêlage l'écran dessinerait un gear en garnison, avec un `might` et un `damage` à `null`
  qu'aucun composant ne sait rendre ;
- **la clef est TOUJOURS présente**, `[]` compris — ici « rien n'est attaché » et « la question ne
  se pose pas » sont la même chose, comme pour `chain.items[].suspended` ;
- **il porte `mightBonus` et pas seulement une `might`** (137). Un Equipment est un Gear (150.4),
  donc sa `might` à lui vaut `null` ; ce qu'il **donne** est un nombre déjà compté dans la `might`
  du porteur, servi pour dire d'où vient l'écart et jamais pour être additionné par l'écran. C'est
  le précédent de `buffed`, mot pour mot — « le compteur vaut déjà +1 dans la `might`, donc le champ
  dit qu'un objet est posé » ;
- **`controller` et `exhausted` sont les SIENS.** La 718.5.e autorise un attaché dont le contrôleur
  diffère de celui du porteur, la 718.5.f garantit qu'un changement de contrôle de l'un ne touche
  pas l'autre, et la 719.4 fait des deux états d'épuisement deux états distincts. Les déduire du
  porteur serait faux dans le seul cas où la question se pose ;
- **rien ne fuit, et sans garde à écrire** : 107.1.d met les Battlefields sur le Board et la 434.1.b
  pose l'attache face visible, donc il n'y a pas de branche par siège à oublier ;
- **une carte du corpus en produit depuis la tranche 2** : `[Equip]` (818) attache pour de bon, et
  `GameSessionEquipTest` déroule le cycle entier sur le chemin HTTP — offrir, désigner (818.1.b.1),
  payer, résoudre, et lire l'attache dans la projection avec la Might qui monte.

**ET LA MIGHT SERVIE À LA BASE A ÉTÉ CORRIGÉE AVEC** (task-30, tranche 2) : `seats[i].permanents`
portait la Might **imprimée**, lue du corpus, là où `battlefields[].units[]` sert la **courante**
depuis la task-23. Le défaut datait de cette task-là — un `+2 [M] this turn` ou un compteur de Buff
sur une unité de Base donnaient déjà un écran faux — et l'attache l'a rendu fréquent, une unité
s'équipant le plus souvent chez elle. Les deux Locations du Board servent donc désormais la même
réponse, celle que le Cleanup compare aux dégâts (142.4.b) ; `null` reste `null` pour ce qui n'est
pas une Unit.

### Les deux ⚖️ d'Azir, fermés par des réponses OPPOSÉES — déménagé de `.agent/plan-de-deck.md`

**La chaîne du guide apparaît, et c'est le seul mouvement du corpus** :
`riftbound:deck:interactions` ne déplace **qu'Azir** sur les 36 decks (trigger 0 → 1), et
`--detail` publie `event:move_completed`, `sfd-177-221 → sfd-153-221`. Trois playbooks sur 26
bougent, tous par une seule carte (`Last Rites`), **aucun ne change de plan**. Le corpus reste
à **26 playbooks sur 36**.

**Et la dérivation refuse encore, sous `practically_inert`** : le lien de l'étape 14.1 mesure
`nominal(2/2)`. Deux choses sont **instruites et non tranchées**, avec leurs règles, dans
`document/deck-analyse/limits.md#derivation-contre-guide-azir-task20` — ce sont deux ⚖️ pour
Raulnet :

- **ce `nominal` est douteux.** `ChainLink` confronte les types de la **carte** ; or dans une
  section d'Effect Text « *I* » désigne le **porteur** (136.2.d, et 718.3/719.1 depuis
  l'autre bout), donc l'unité sur laquelle le gear est équipé — jamais le gear, qui « *cannot
  be moved separately from the Top-Most Card* » (718.5.c). Corrigé, le lien serait
  `practical`. Le faire en passant aurait déplacé la mesure de lien de tout le corpus dans le
  commit qui fait entrer la donnée ;
- **la chaîne a 0 exemplaire fournisseur au main deck** (`Azir, Sovereign` est la Legend),
  donc elle retomberait de toute façon sur le cas à **bout garanti** que l'instruction du
  matin nommait comme la chose à ne pas reperdre le jour où cette chaîne existerait
  (`#derivation-contre-guide-azir-garanti`). Ce jour est arrivé.

Aucune confrontation en simulation n'a été faite, et c'est une conséquence : `mulligan:measure`
en croisé demande un `keeps_for:…`, donc un playbook. Ce qui a changé est qu'il existe
désormais une clef à passer à `--chain1`, ce que l'instruction du matin donnait comme
impossible.

**✅ LES DEUX ⚖️ SONT FERMÉS — task-30, tranche 3 (2026-08-25), et par des réponses
OPPOSÉES.** Le premier disait vrai, le second aussi, et leur conjonction laisse le refus
debout sous un **troisième** motif.

Le `nominal` **était** douteux : `ChainLink` sait désormais de quelle section vient un sujet,
et confronte un sujet de la section 136 aux types du **porteur** (136.2.d, 718.3) lus sur le
filtre `attachTo` de l'`[Equip]` (818.1.b.2). La chaîne d'Azir passe à `practical(1/2)`, et
**un seul couple du corpus bouge** — 42 → 41 nominal, 280 → 281 practical.

Le bout garanti **était** réel, et c'est lui qui refuse maintenant : `Azir, Sovereign` est la
**Legend**, donc `0/3` copies fournisseur au main deck et le motif devient **`out_of_hand`**.
L'instruction de la task-20 l'avait prédit mot pour mot.

**Ce que ça laisse à instruire est nommé et n'est plus une limite du dépôt** : un critère qui
ne cherche que le bout **tirable** d'une chaîne dont l'autre est garanti. Aucun playbook ne
bouge (0 écrit, 26 inchangé, 10 sans chaîne), `remeasure` 429 / 0 écart, et Azir reste dans
les dix sans plan. Détail :
`document/deck-analyse/limits.md#derivation-contre-guide-azir-task30`.
