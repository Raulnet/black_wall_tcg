# Task 39 — le coût de base d'une capacité DÉCLENCHÉE (383.3.b) : `Traveling Merchant` joue enfin

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 3 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-08-25, sur `main` à `9dd7e60` (task-37 livrée), à la suite directe de la demande
de Raulnet.** Moteur, **une tranche**, zéro CSS, zéro JS ; un schéma si l'item déclenché doit porter
son coût pendant (1.22 → 1.23 — à mesurer, pas promis). Insérée **avant la 38** : la 37 a rendu son
Move au marchand et lui a **retiré sa jouabilité**, et c'est le contraire de ce qui était demandé.

## Le fait

```
383.3.b.   If a Triggered Ability contains a cost within instructions at the beginning of the
           effect or immediately following the "you may"/"they may" that appears as the first part
           of the effect, that cost is treated as the BASE COST of the Triggered Ability.
           Example: Ekko, Recurrent — "[Deathknell] Recycle me to ready your runes": "recycle me"
           is the base cost.
383.3.b.1. The cost must be paid in order to finalize the Triggered Ability to the Chain.
383.3.a.   "you may" → the controller chooses whether to perform it during finalization.
422.1.a.   (discard : the performing player chooses, may use Private Information)
```

`Traveling Merchant` : « *When I move, discard 1, then draw 1.* » L'artefact écrit
`cost_gated{cost: discard 1, then: draw 1}` — et **la grammaire a raison** : par la 383.3.b, le
`discard 1` est le coût de base de la capacité déclenchée, payé pour la **finaliser** (383.3.b.1) ;
le `draw 1` est son effet. Le cadrage de la 37 se trompait en y lisant une `sequence`.

Ce que la 37 a mesuré : les 44 écoutantes de `move_completed` sont toutes refusées, le marchand par
**deux murs** — `unsupported_trigger: role:none` (le compilateur lit `trigger.reference.role`,
l'artefact niche le rôle sous `trigger.reference.reference.role` : **363 plats / 179 nichés** au
corpus, uniformes ; sonde jetable : `role:none` 43 → 15, 28 cartes plus profond, une gagnée) et
`unsupported_node: cost_gated` (123 artefacts ; coûts : `resource` 47 cartes, `exhaust` 31,
`discard` 13, `kill` 8, `banish` 8, `recycle` 3, `spend_buff` 3, `disempower` 1, `burn` 1).

**Ce qui existe** : la task-29 (tranche 2) paie les coûts non standard d'une capacité **activée**
avec sa source (`exhaust`, `kill`, `spend_buff`, `paidWith`) ; la 7b pose la question d'un
`discard` et suspend ; `Buff::spend()` existe. Ce qui manque est le **même paiement au moment de
la finalisation d'une capacité déclenchée** — et un coût `discard`, qui est une **question** au
contrôleur (422.1.a) et non un geste de la source.

## Références

- `Game/Chain/ChainProcess.php` (la finalisation d'une capacité déclenchée, task-04), `PlayCard`
  (l'activation et ses coûts non standard, task-29 tranche 2 — `paidWith`, la 358), `Game/Action/
  Discard.php` + la suspension 7b (`SuspendedResolution`, `AwaitingKind::Choice`),
  `RiftboundEffectCompiler` (le refus `cost_gated`, la lecture de `trigger.reference.role`),
  `RiftboundTriggerDetector` (le pas qui pose l'item), `docs/tasks/task-37-…` « livrée » (la
  sonde du rôle niché, les 44 écoutantes), `task-29-…` tranche 2, `task-25-…` (`Grand Duelist`
  — `you may exhaust me to channel 1` : le même mécanisme avec `you may`, 383.3.a).

## Spécification — une tranche

1. **Le rôle niché** : le compilateur lit `trigger.reference.reference.role` comme `role` —
   la sonde de la 37 l'a chiffré (28 cartes plus profond, une gagnée) ; c'est une lecture de forme,
   pas une exception par nom. Test daté sur les deux formes.
2. **Le coût de base d'une déclenchée (383.3.b)** : `cost_gated` en tête d'un effet déclenché =
   coût de la capacité, payé **à la finalisation** (383.3.b.1) par le contrôleur de la source ; les
   coûts que la 29 sait déjà payer (`exhaust`/`kill`/`spend_buff` de la source) s'appliquent tels
   quels ; **`discard N`** pose la question de la 422.1.a (l'attente `choice`, `detail` servi au
   seul siège attendu, `remaining`) — donc l'item déclenché est **Pending** jusqu'à la réponse et
   le snapshot doit le dire (schéma si un champ manque). Coût impayable (main vide) → la capacité
   n'est pas finalisée et quitte la Chain (383.3.b.1) ; `you may` (383.3.a) → une réponse « non »
   est un `choice` de plus, à composer (⚖️ n°1).
3. **L'effet** (`then`) s'exécute à la résolution, par `EffectExecutor` comme aujourd'hui.
4. Les `cost_gated` à `resource` (47 cartes — « *pay [rune] to* ») : le paiement de la 444 sur un
   item déclenché Pending — même attente `pay`, même `unplay:`-like refus ; **à mesurer** si c'est
   naturel, sinon nommé hors périmètre. `banish`, `disempower`, `burn`, `recycle` : refusés par
   leur nom (`cost_gated:{kind}`), comptés.
5. **Le cycle du marchand de bout en bout** — c'est la recette : test d'API (`move:` → Cleanup 453
   → capacité Pending → `awaiting.kind: choice` → `choice:` par glissé OU menu → finalisation →
   fenêtre → `draw 1` → journal), scénario rejouable si possible, **plateau pré-monté
   `marchand-bouge`** (`Zed Champion Deck` ou `Jinx Champion Deck Origin`) et **parcours Playwright**
   `session-merchant.spec.js` (deux chemins de réponse : glissé main → Trash, menu contextuel).
6. Cartes entrantes NOMMÉES (coverage avant/après : 18/85/1 077, 6 inertes) ; Lux/Garen ;
   `Zed Champion Deck`/`Garen` avant/après (la 37 a mesuré 157 → 97 cartes en le rendant injouable —
   cette task doit le faire remonter).

## Décisions ⚖️

### ⚖️ n°1 — « *you may* » : comment un contrôleur refuse de payer ?

`Grand Duelist` (« *you may exhaust me to channel 1* ») et les autres `you may` (383.3.a) demandent
une réponse « non ». **Option A** : une action `decline:{instance}` offerte au seul contrôleur pendant
la finalisation, consignée comme une décision (alternatives : payer / décliner) ; politique CPU
`never_pays_optional` (aveu). **Option B** : hors périmètre — seules les déclenchées à coût
**obligatoire** (le marchand) entrent, les `you may` restent refusées sous `cost_gated:optional`.
**Recommandation : B** — la question de Raulnet est le marchand ; « décliner » est une attente de
plus avec sa politique, à cadrer avec son compte de cartes.

**Tranché (Raulnet, 2026-08-25) : B.**

## Mesure de fin

`Traveling Merchant` **jouable et mobile**, son cycle vu dans un navigateur ; `role:none` 43 → ~15 ;
`cost_gated` scindé par forme de coût ; cartes entrantes nommées ; `make test` +N ; stan, cs ;
`db-e2e` +1 plateau ; `js-e2e` +2 parcours ; les deux paires CPU publiées.

## Hors périmètre — nommé

Les `you may` (⚖️ n°1 si B), `banish` / `disempower` / `burn` / `recycle` comme coûts, la 358 pour
une déclenchée annulée (rien à rendre : pas de carte), le handler d'effet `move`.

---

## Tranche 1 — livrée (2026-08-26)

**`Traveling Merchant` joue.** Jouable depuis la main, mobile, et son cycle entier — Move, cri,
coût de base, défausse, finalisation, fenêtre, pioche — **a été vu dans un navigateur**. C'est la
troisième fois qu'un « écrit et inatteignable » de ce dépôt trouve son entrée, après `discard`
(7b → `Chemtech Enforcer`) et `attach` (task-30).

### Livré

| Ce qui entre | Où |
|---|---|
| le **rôle niché** lu comme un rôle (383) | `RiftboundEffectCompiler::triggerRole()` `#role-niche` |
| le **coût de base** d'une déclenchée (383.3.b) | `RiftboundEffectCompiler::triggeredBaseCost()` `#cout-de-base` |
| son paiement à la **finalisation** (383.3.b.1) | `PlayCard::openBaseCost()` `#cout-de-base`, `RiftboundPlayCardAction::baseCostStep()` |
| l'arrêt qui le porte (schéma **1.23**) | `SuspensionStage::BaseCost`, `SuspendedResolution::$stage` |
| le « *you may* » enfin écrit (CardAst **2.152**) | `CostGatedEffectNode.optional` |
| la **garnison** d'un Battlefield qui écoute | `RiftboundTriggerDetector` `#la-garnison-ecoute` |

**Le coût de base est SÉPARÉ de l'effet et non son premier pas**, et c'est la décision de forme :
le coût se paie à la finalisation (337.1), l'effet s'exécute à la résolution (340.1), et la fenêtre
de la 359.3.c s'ouvre **entre les deux**. Les réunir en une liste de pas ferait payer le coût après
que l'adversaire a eu son opportunité — et surtout ferait exécuter l'effet d'une capacité dont le
coût est impayable, que la 383.3.b.1 retire de la Chain.

**Aucun nouveau geste, aucune ligne de JS, aucune ligne de CSS.** La question du coût de base est
la question de la 422.1.a, posée au même siège et répondue par la même action `choice:` — donc le
glissé main → Trash (7b) et le menu contextuel (task-32) y répondent **sans une ligne de plus**.
C'est ce que le discriminant `stage` achète : un état de plus, pas une seconde liste
(`SuspensionStage` `#pourquoi-un-champ`).

### Trouvé — ce que le cadrage ne prévoyait pas

**⚠️ LE ⚖️ n°1 N'ÉTAIT PAS IMPLÉMENTABLE TEL QU'ÉCRIT, et c'est pourquoi cette task a touché la
GRAMMAIRE alors que le cadrage la disait juste.** L'option B dit « *les `you may` restent refusées
sous `cost_gated:optional`* » — elle suppose donc que l'artefact sache dire lequel est optionnel.
**Il ne le savait pas.** `EffectWrapperParser` consommait le « you may » et le **jetait**, sous un
commentaire qui donnait sa raison : « *A cost-gated effect is inherently optional (paying the cost
is the "may")* ». Ce raisonnement est vrai d'un coût de jeu et d'une capacité **activée**, où
décliner est toujours possible ; il est **faux** d'une déclenchée, où la 383.3.b.1 rend le coût
obligatoire sauf si la 383.3.a dit le contraire.

Conséquence mesurée : `Grand Duelist` (« *you may exhaust me to channel 1* ») et `Traveling
Merchant` (« *discard 1, then draw 1* ») produisaient **le même nœud, au byte près**. Les
confondre aurait épuisé une unité que son contrôleur n'a jamais accepté d'épuiser — ou fait
décliner une défausse obligatoire. Le champ `optional` est ce qui les sépare, et il est **requis**
plutôt que défauté : 71 des 80 `cost_gated` en tête d'une déclenchée sont optionnels, donc une
absence lue « obligatoire » mentirait sur la majorité.

**Le cadrage disait « la grammaire a raison » et il avait raison sur ce qu'il visait** — le
`cost_gated` du marchand *est* bien un coût de base, la 383.3.b le dit et donne `Ekko, Recurrent`
en exemple de la même forme. Ce que le cadrage n'avait pas vu est que la grammaire avait raison
**sur la forme et muette sur la règle** : elle rangeait au bon endroit un fait dont elle taisait la
moitié qui décide.

**La discipline de schéma est tenue** (`docs/CARDAST.md#discipline-schema`) : `AstAssembler::SCHEMA_VERSION`
**et** l'`enum` de `CardAst.schema.json` passent ensemble à **2.152** — la seconde
moitié avait déjà divergé par le passé et c'est nommément ce que la discipline surveille. Les
**six** sites de construction du nœud sont synchronisés (`EffectWrapperParser` ×3,
`SequenceEffectParser` ×1, `ReplacementAbilityParser` ×2), ce qu'un champ requis impose. Le corpus
est **régénéré** et les trois rapports sont inchangés : **6** diagnostics `UNRESOLVED_NODE`, tous
en `section: effect_text` (l'arriéré nommé de la task-20), **0** `_unparsedContext`, `report-gaps`
à **11 cas sur 3 catégories**.

**⚠️ ET LE DÉTECTEUR N'A JAMAIS ÉCOUTÉ LA GARNISON D'UN BATTLEFIELD — un défaut plus vieux que
cette task, et personne ne pouvait le voir.** `RiftboundTriggerDetector::sources()` balayait la
Base, la Legend Zone et « les battlefields » — mais des battlefields il ne prenait que le **carton
du lieu**, jamais les unités qui s'y trouvent. Une unité qui marche sur un Battlefield quitte donc
`$player->base` et **cesse d'écouter**, alors que la 141.1.a.1 en fait l'une des deux Locations
d'une unité sur le Board.

Il est resté invisible pour une raison exacte : les cinq écoutantes du corpus écoutaient
`card_played`, `held` et `permanent_killed` — trois faits qu'aucune ne pouvait recevoir *depuis* un
Battlefield. `move_completed` (453, task-37) est le **premier** événement dont l'objet est par
définition une unité qui vient d'arriver là, et le marchand la première carte à l'écouter. Le
compilateur était juste, l'émetteur était juste, et la capacité ne partait pas.

**La garnison est lue par SON contrôleur et non par celui du lieu** : la 141.1.a.1 met les unités
des deux joueurs au même endroit et la 189 fait du contrôle une propriété de l'objet. Lire la
garnison sous le siège qui contrôle le Battlefield ferait écouter une unité pour le compte de son
adversaire — et **taire** celles d'un lieu que personne ne contrôle (190.2.b), qui est le cas le
plus fréquent.

**Un troisième site voulait la même séparation, et l'oublier était silencieux** : `listenersIn()`
aplatissait l'effet **brut** pour vérifier qu'il ne cible pas (355.5.b). Sans le retrait du coût,
le `cost_gated` y faisait lever `flatten()` et la capacité n'était **jamais inscrite** — donc la
carte jouable (`fromAbilities()` accepte) et son déclenchement muet, exactement le silence que
`#tout-ou-rien` refuse. Les trois lecteurs passent désormais par `triggeredBaseCost()`.

**Une correction de fait, datée** : la task-37 écrivait que le `cost_gated` du marchand est « *un
trou de grammaire* » — « *sa carte imprime « discard 1, then draw 1 » (une séquence) et la
grammaire l'écrit comme un coût* ». C'est faux : la 383.3.b fait d'un coût écrit au début de
l'effet d'une capacité déclenchée son **coût de base**, et son propre exemple (`Ekko, Recurrent`,
« *Recycle me to ready your runes* ») est la même forme. L'artefact d'`Ekko` porte d'ailleurs
`optional: false` après régénération, c'est-à-dire que la grammaire retrouve seule l'exemple du
règlement.

### Mesuré

| | task-37 | task-39 |
|---|---|---|
| jouables avec effet | 18 | **18** |
| exécutables sans effet | 85 | **89** |
| refusées | 1 077 | **1 073** |
| déclencheurs neutralisés | 6 | **6** |
| `unsupported_trigger` | 112 | **84** (`role:none` 43 → **15**) |
| `unsupported_node` | 182 | **190** (`cost_gated` 26 → **12** + `cost_gated:optional` **8**) |
| liste jouable, plateau vide | 21 | **24** |
| liste jouable, une unité au Battlefield | 27 | **30** |

**QUATRE cartes entrent**, et aucune ne sort : `Traveling Merchant` (ogn-185-298),
`Undercover Agent` (ogn-178-298, « *discard 2, then draw 2* »), `Evershade Stalker` (unl-123-219)
et `Doran's Ring` (sfd-124-221, une section 136). **Trois** d'entre elles entrent aussi dans les
deux listes de corpus, plus `Stellacorn Herder` (sfd-048-221), que le **rôle niché** seul ouvre —
`Undercover Agent` et `Doran's Ring` n'y sont pas pour le motif habituel du balayage (coût et zone).

**L'écart entre les deux listes reste à 6** : les trois entrantes ne ciblent rien, donc elles sont
offertes des deux côtés.

**Le corpus a NEUF `cost_gated` obligatoires et huit sont un `discard`** — le neuvième est le
`recycle` d'`Ekko, Recurrent`, refusé par son nom faute de handler. Les coûts qu'`ActivationCost`
sait payer (`exhaust`, `kill`, `spend_buff`) n'apparaissent **que** sur des capacités optionnelles :
les câbler serait du code sans entrée, ce que la task-04 a déjà payé une fois.

**Tests** : `make test` 1 909 → **1 931** (36 070 assertions), `test-suites-check`
**1 931 = 1141+205+497+88**, `js-test` inchangé à **215**, `js-e2e` 58 → **61** verts (9,9 min),
`make stan` muet, baseline **inchangée**, `make cs` sans diff. `make db-e2e` remonte **six**
plateaux — les cinq existants aux mêmes comptes (**20/117/15/17/111**, aucun checkpoint n'a rougi)
et le neuf à **46** pas.

**CPU vs CPU.** La paire de référence est **identique au chiffre près** (`Lux Proving Grounds` /
`Garen Proving Grounds`) : 17/50/**32,1**/σ9,5, **20-10**, 427 cartes, 2 047 taps, 26 cibles, 276
résolutions, 13 630 pas, `draw` 138 / `deal_damage` 84 / `kill` 54, 0 Burn Out, suite identique
graine par graine. Ni l'un ni l'autre ne porte le marchand — preuve de non-régression.

Une **seconde paire choisie pour la carte**, `Zed Champion Deck` (2 × `Traveling Merchant`) contre
le même `Garen`, avant et après sur le même commit (`git stash` sur `src/`) :

| | demi-tours | victoires | cartes | taps | pas | choix 422.1.a | résolutions |
|---|---|---|---|---|---|---|---|
| avant | 17 / 39 / **20,9** / σ5,7 | 0 / 30 | **97** | 395 | 6 734 | **0** | **0** |
| après | 17 / 39 / **22,3** / σ6,8 | 0 / 30 | **128** | 483 | 7 661 | **40** | **40** (`draw` 40) |

**Le compte de cartes REMONTE — 97 → 128 —, ce que la task-39 devait obtenir** : la 37 l'avait fait
tomber de 157 à 97 en retirant sa jouabilité au marchand. Il ne revient pas à 157 et ce n'est pas un
manque : le marchand **bouge** désormais et sa capacité **part**, donc les parties divergent au
lieu de rejouer les mêmes.

**Quarante cycles complets sur trente parties**, et c'est la mesure qui compte : un siège CPU paie
le coût de base par `first_card_in_hand` et le `then` résout — 40 réponses `choice`, 40 `draw`. Six
graines sur trente changent de longueur, vingt-quatre sont identiques, **aucune ne change de
gagnant** (0-30 avant comme après, un déséquilibre antérieur à la tranche qui rend la comparaison
lisible). Base de mesure **supprimée**.

### Écarté nommément

- **les « *you may* » de la 383.3.a** — ⚖️ n°1, option B tranchée par Raulnet. **71 nœuds sur 80**,
  refusés sous `cost_gated:optional` et **comptés** (8 cartes atteignent ce refus, les autres étant
  refusées plus haut). Ce qu'il faudra pour les ouvrir est nommé : une attente de plus (décliner à
  la finalisation, 383.3.a.2) avec sa politique CPU, donc sa propre tranche ;
- **les coûts de base autres que `discard`**, refusés par leur nom et chacun avec un cas de test
  daté : `recycle`, `resource`, `exhaust`, `kill`, `spend_buff`, `banish`, `disempower`, `burn`.
  Le jour où le ⚖️ n°1 s'ouvre, `exhaust`/`kill`/`spend_buff` deviennent des branches — la 29 sait
  déjà les payer, il leur manque une capacité **obligatoire** qui les porte ;
- **le `cost_gated` à coût COMPOSITE** (356.7, « *pay [E]1 AND exhaust me* ») et la branche
  **`else`** (« *Otherwise, …* ») : aucun coût obligatoire du corpus n'en est un, et les deux ont
  leur refus nommé plutôt qu'un silence ;
- **la 444 sur un item déclenché Pending** (point 4 du cadrage, les `cost_gated` à `resource`) —
  **mesuré et hors périmètre** : les 30 nœuds `resource` en tête d'une déclenchée sont **tous
  optionnels**, donc le ⚖️ n°1 les écarte déjà. La question « le paiement de la 444 est-il naturel
  sur un item déclenché ? » n'a donc **aucun cas** aujourd'hui, et l'instruire sans carte serait la
  généralité sans entrée que ce dépôt refuse ;
- **le scénario rejouable** (`tests/Plugin/Riftbound/Scenario/`), pour la raison de la task-07 et
  de la 37 : la famille court **sans base de données** et appelle `StandardMove` directement, donc
  elle ne traverse ni l'offre, ni le détecteur, ni la boucle de `POST /advance` — or c'est
  précisément la boucle qui est éprouvée ici. Ce qui la remplace est nommé : cinq tests d'API
  (`GameSessionBaseCostTest`), quatorze tests de compilation, et **trois parcours dans un
  navigateur** ;
- **`AwaitingKind::OrderTriggers`** (383.3.d) reconduit : deux capacités d'un même siège
  simultanées restent sans paire au corpus ;
- **aucune ligne de CSS, aucune ligne de JS**, et c'est ce que le partage de l'action `choice:`
  achète.

### À vérifier au merge

- **`make js-e2e-full` n'a pas été rejoué** : le parcours `@long` déroule `Lux` contre `Garen`, dont
  la remesure est **identique graine par graine**, donc il est attendu à l'identique. **C'est une
  prédiction, pas une mesure** ;
- **la partie réelle n'a pas été jouée à la main** — mais, à la différence des deux tasks
  précédentes, le geste **a été vu dans un navigateur** : `session-merchant.spec.js` fait le Move,
  reçoit la question, y répond par les deux portes et constate la pioche ;
- **`compose.yaml` est restauré** (ports 8000/5432) et n'entre pas dans le commit ; les artefacts
  CardAst sont gitignorés et régénérés par `riftbound:ast:generate`, le scénario pré-monté
  `marchand-bouge.json` est **suivi**.

## Mesures

Blocs déménagés depuis `.agent/mesures.md` le 2026-09-04 (task-62), mot pour
mot, ancres conservées.

<a id="cout-de-base-remesure"></a>
**ET 18 / 89 / 1 073 DEPUIS LE 2026-08-26** — task-39, le coût de base d'une capacité déclenchée
(383.3.b) et le rôle **niché** du déclencheur. **Quatre cartes entrent, aucune ne sort**, et c'est
la lecture à l'envers de la table ci-dessus : ce que la 37 avait retiré, la 39 le rend.

| | task-37 | task-39 |
|---|---|---|
| jouables avec effet | 18 | **18** |
| exécutables sans effet | 85 | **89** |
| refusées | 1 077 | **1 073** |
| déclencheurs neutralisés | 6 | **6** |
| `unsupported_trigger` | 112 | **84** (`role:none` 43 → **15**) |
| `unsupported_node` | 182 | **190** (`cost_gated` 26 → **12**, plus `cost_gated:optional` **8**) |
| liste jouable, plateau vide | 21 | **24** |
| liste jouable, une unité au Battlefield | 27 | **30** |

| Ce qui entre | Ce qu'elle imprime | Ce qui la refusait |
|---|---|---|
| `Traveling Merchant` (ogn-185-298) | « *When I move, discard 1, then draw 1* » | `role:none`, **puis** `cost_gated` |
| `Undercover Agent` (ogn-178-298) | « *[Deathknell] — Discard 2, then draw 2* » | `cost_gated` |
| `Evershade Stalker` (unl-123-219) | « *When you play me, discard 1, then draw 1* » | `cost_gated` |
| `Doran's Ring` (sfd-124-221) | la même chose, en **section 136** (`effectTextAbilities`) | `cost_gated` |
| `Stellacorn Herder` (sfd-048-221) | — | `role:none` **seul** — elle n'entre que dans les deux listes de corpus |

**`unsupported_node` MONTE et c'est le comportement voulu** : les 28 cartes que le rôle niché
débloque se font refuser **plus profond**, ce qu'un refus plus juste doit faire. Et le `cost_gated`
se **scinde** — 12 qui ne sont pas en tête d'une déclenchée (donc `flatten()` les refuse comme
avant), 8 qui le sont et portent un « *you may* » (383.3.a, hors périmètre par le ⚖️ n°1 de la
task-39, option B).
| Chosen Champions exécutables | 3 cartes / 3 noms | **2 / 2** |

**Les deux listes perdent les MÊMES huit cartes**, donc leur écart reste à **6** : les huit sont des
unités qui ne ciblent rien, donc elles étaient offertes des deux côtés et sortent des deux côtés.

<a id="move-completed-sans-auditeur"></a>
> **✅ FERMÉ LE 2026-08-26 (task-39) : l'émetteur a ses auditeurs.** Le paragraphe ci-dessous reste
> écrit parce qu'il a chiffré les deux murs et que la sonde qu'il décrit est ce qui a rendu la
> task-39 cadrable. Ce qui a changé : le **rôle niché** est lu (`role:none` 43 → **15**), et le
> `cost_gated` du marchand est lu comme le **coût de base** de la 383.3.b — donc `Traveling
> Merchant` compile, écoute, et son cycle a été vu dans un navigateur (`#le-cout-de-base`).
>
> **Un TROISIÈME mur est tombé avec eux, et il n'était dans aucun cadrage** : le détecteur
> n'écoutait pas la **garnison** d'un Battlefield (`RiftboundTriggerDetector`
> `#la-garnison-ecoute`). Une unité qui vient de marcher sur un lieu quittait `base` et cessait
> d'écouter — invisible tant qu'aucun événement n'avait pour objet une unité qui vient d'arriver là.

**⚠️ AUCUNE DES 44 ÉCOUTANTES NE COMPILE, et c'est un émetteur écrit et SANS AUDITEUR** — le cas de
`became_mighty` (task-25) reproduit à l'identique. Le cadrage de la task annonçait « 47 écoutantes »
et prévoyait que les huit deviennent « jouables ET mobiles » ; les deux moitiés sont fausses, et
c'est mesuré :

- **elles sont 44 et non 47** (42 en `abilities`, 2 en `effectTextAbilities`), sur 44 cartes ;
- **41 sont refusées sur `role:none`**, 2 sur `role:opponent` (`ogn-158-298` et son tirage), et
  **une seule** passe le contrôle de rôle pour se faire refuser par son effet (`unl-133-219`,
  `cost_gated`).

<a id="le-role-est-niche"></a>
**LA CAUSE DES 41 EST UNE FORME D'ARTEFACT, pas une propriété de ces cartes**, et elle dément une
phrase du dossier. La task-25 écrivait que le compilateur refuse `Fiora, Worthy` « *sur le
`reference.role` du déclenchement, **absent de l'artefact*** ». Il n'est pas absent : il est
**niché**. Le compilateur lit `trigger.reference.role`, et l'artefact écrit souvent
`trigger.reference.reference.role` — une `TargetPhrase` complète (`bindingId: trigger_subject`,
`determiner: self`, `filter: {}`, `zone: null`) dont le rôle est au second étage.

Mesuré sur tout le corpus : **363 déclenchements portent la forme plate, 179 la forme nichée**, et
les 179 sont **uniformes** (`determiner: self`, `quantity: null`, `filter` vide, `zone: null`,
`innerRole: self`). Ce n'est donc pas une particularité de `move_completed` — 39 de ses 44
écoutantes la portent, mais 140 autres déclenchements du corpus aussi, sur d'autres événements.

**Une sonde jetable a chiffré ce que l'accepter coûterait**, plutôt que de le supposer : `role:none`
tomberait de 43 à **15**, 28 cartes iraient vers un refus **plus profond** (`unsupported_node`
182 → 196, `conditional` 27 → 32, `cost_gated` 24 → 26, `create_token` 17 → 19) — et **une seule
carte entrerait** (exécutables 85 → 86, jouables inchangées à 18). La sonde a été **retirée** : elle
déplace 28 cartes pour en ouvrir une, et surtout elle **n'ouvre pas le marchand**, qui reste refusé
sous `cost_gated`. C'est une tranche à elle seule, avec sa propre mesure.

> **ÉCRITE LE 2026-08-26 (task-39), et la sonde avait raison au chiffre près** : `role:none` 43 →
> **15**, `unsupported_node` 182 → 196 par le seul rôle niché, **une** carte gagnée
> (`Stellacorn Herder`, sfd-048-221). La forme nichée est aplatie **seulement si l'enveloppe ne
> restreint rien** — `determiner: self`, filtre vide, `zone: null` —, sans quoi l'aplatir jetterait
> une restriction en silence ; une enveloppe qui porterait autre chose retombe sur `role:none`, son
> refus d'avant. Un test daté tient les deux formes et le refus
> (`RiftboundEffectCompilerTest` `#role-niche`).

<a id="duree-cpu-39"></a>
#### Ce que le coût de base y a changé — remesuré le 2026-08-26 (task-39)

**La paire de référence ne bouge pas d'un chiffre**, et c'est la preuve de non-régression attendue :
ni `Lux Proving Grounds` ni `Garen Proving Grounds` ne porte l'une des quatre cartes que la tranche
ouvre.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-37 | 17 / 50 / **32,1** / σ9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |
| task-39 | 17 / 50 / **32,1** / σ9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |

Suite identique **graine par graine**, mêmes effets résolus (`draw` 138, `deal_damage` 84, `kill`
54), 0 Burn Out.

**La seconde paire est celle de la task-37, reprise pour la lire à l'envers** : `Zed Champion Deck`
(2 × `Traveling Merchant`) contre le même `Garen`, avant et après sur le même commit
(`git stash` sur `src/`).

| | demi-tours | victoires | cartes | taps | pas | choix 422.1.a | résolutions |
|---|---|---|---|---|---|---|---|
| avant | 17 / 39 / **20,9** / σ5,7 | 0 / 30 | **97** | 395 | 6 734 | **0** | **0** |
| après | 17 / 39 / **22,3** / σ6,8 | 0 / 30 | **128** | 483 | 7 661 | **40** | **40** (`draw` 40) |

**LE COMPTE DE CARTES REMONTE, et c'est la première fois de ce dossier.** La task-37 avait mesuré
157 → 97 en **retirant** sa jouabilité au marchand (`#duree-cpu-37`), et écrivait que c'était « le
contraire de ce qui était demandé » ; il repasse à 128. Il ne revient pas à 157, et ce n'est pas un
manque : le marchand **bouge** désormais et sa capacité **part**, donc les parties divergent au lieu
de rejouer les mêmes — six graines sur trente changent de longueur, vingt-quatre sont identiques.

**Les 40 réponses `choice` sont la mesure qui compte** : c'est un siège **CPU** qui paie le coût de
base, par `first_card_in_hand`, et les 40 `draw` disent que le `then` a résolu derrière. Le cycle
complet de la 383.3.b tourne donc quarante fois sans qu'aucun humain n'intervienne.

**Ce que ça ne dit PAS**, et c'est la phrase des onze remesures précédentes : rien ici ne juge
`first_card_in_hand`, qui jette la tête de la main. Les 40 réponses disent qu'il s'en produit,
jamais qu'elles soient bonnes — et **aucune graine ne change de gagnant** (0-30 avant comme après,
un déséquilibre antérieur à la tranche, ce qui rend justement la comparaison lisible).

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### Le coût de base d'une capacité déclenchée — déménagé de `.agent/moteur.md`

<a id="le-cout-de-base"></a>
**ET ELLE A UN SECOND PRODUCTEUR DEPUIS LE 2026-08-26 — le COÛT DE BASE d'une capacité
déclenchée** (383.3.b, task-39), qui est le premier à poser la question **avant** qu'une
résolution ait commencé.

```
383.3.b.   If a Triggered Ability contains a cost within instructions at the beginning of the
           effect …, that cost is treated as the base cost of the Triggered Ability.
383.3.b.1. The cost must be paid in order to finalize the Triggered Ability to the Chain.
```

`Traveling Merchant` (« *When I move, discard 1, then draw 1* ») en est la carte : son
`discard 1` n'est pas la première instruction de son effet, c'est le **coût** qu'il faut payer
pour que sa capacité existe sur la Chain. L'item reste donc **Pending** pendant la question,
là où une résolution suspendue laisse le sien **Finalized** — et c'est la seule chose que les
deux arrêts ne partagent pas.

**Rien d'autre n'a bougé, et c'est le résultat de forme** : même règle citée (422.1.a), même
siège attendu (le contrôleur), même `detail` masqué (108.7), même action `choice:` — donc le
glissé main → Trash de la 7b et le menu de la task-32 y répondent **sans une ligne de JS**.

Quatre choses, et chacune est une façon de se tromper :

- **la 422.4 et la 383.3.b.1 ne disent PAS la même chose sur une main trop petite**, et c'est
  l'écart à ne pas perdre : la 422.4 fait *ignorer* une instruction de défausse qu'une main ne
  peut pas honorer — donc la suite s'exécute —, la 383.3.b.1 fait **échouer la finalisation**.
  Un marchand qui bouge la main vide ne pioche pas : sa capacité quitte la Chain sans avoir
  résolu. La borne est un `min()` là-bas et une **comparaison** ici ;
- **le plateau porte LEQUEL des deux arrêts est ouvert** — schéma **1.23**, `SuspensionStage`.
  Sans lui, une partie reprise sur un coût de base reprendrait une résolution qui n'a jamais
  commencé, c'est-à-dire ferait piocher le marchand **sans que sa capacité soit finalisée** ;
- **un coût de base ne se compte pas dans `awaitsController`**, et c'est pour ça que
  `ChainItem` n'a pas bougé : le champ dit qu'un joueur a des **étapes de jeu** à accomplir
  (404, une activation qu'il a déclarée et qu'il peut reprendre par la 358.5) ; personne n'a
  « joué » une capacité déclenchée, donc il n'y a rien à défaire. Ce qui fait attendre le
  siège est la **suspension**, que `awaitedSeat()` lit déjà en premier ;
- **le Smart Pass ne répond pas à sa place** : `smartPasses()` refuse toute suspension **et**
  tout item Pending, donc les deux gardes de `#ni-la-419-3` couvrent ce cas sans ligne neuve.

**Mesuré** : quatre cartes entrent (`Traveling Merchant`, `Undercover Agent`,
`Evershade Stalker`, `Doran's Ring`), et un siège CPU paie le coût **40 fois sur 30 parties**
avec `first_card_in_hand` (`#duree-cpu-39`). Les autres genres de coût sont refusés par leur
nom, et les « *you may* » de la 383.3.a restent **hors périmètre** (⚖️ n°1, option B) sous
`cost_gated:optional` — 71 nœuds sur 80.

### Le parcours du marchand, annoncé impossible puis livré — déménagé de `.agent/plateau.md`

<a id="marchand-impossible"></a>
<a id="marchand-impossible"></a>
> **✅ IL EXISTE DEPUIS LE 2026-08-26 (task-39) — `session-merchant.spec.js`, trois parcours, et le
> plateau pré-monté `marchand-bouge` (46 pas).** Le paragraphe ci-dessous est gardé parce qu'il a
> **nommé ses deux murs avant de renoncer**, et que les deux sont tombés dans le même commit : le
> rôle **niché** du déclencheur, et le `cost_gated` lu comme le **coût de base** de la 383.3.b.
>
> Un **troisième** mur est tombé avec eux, et il n'était dans aucun cadrage : le détecteur
> n'écoutait pas la **garnison** d'un Battlefield, donc une unité qui vient d'y marcher cessait
> d'écouter (`.agent/mesures.md#move-completed-sans-auditeur`).
>
> **Le geste a été vu dans un navigateur** : le glissé du marchand vers un Battlefield ouvre une
> question de défausse — le premier Move de ce dossier à en poser une —, on y répond par le glissé
> main → Trash **et** par le menu contextuel, et la pioche se constate. Zéro ligne de JS, zéro ligne
> de CSS : la question du coût de base est celle de la 422.1.a, donc `discard.js` et
> `context-menu.js` y répondent tels quels.
>
> **Une chose a dû être apprise du navigateur et pas du serveur** : le pas qui **ouvre** la question
> est un pas du moteur (383.3.b.1), donc il arrive **après** le `POST /action` du Move. Entre les
> deux, la projection dit `awaiting: none` et `advance: true` — un état légal que `settle()` ne
> distingue pas d'un repos, et sur lequel le premier passage a lu trop tôt
> (`session-merchant.spec.js` `#un-pas-de-moteur-separe`).

**⚠️ ET LE PARCOURS DEMANDÉ EST IMPOSSIBLE, mesuré avant d'écrire une ligne de spec.** Le cadrage
demandait un plateau pré-monté `marchand-bouge` et un `session-merchant.spec.js` : le marchand
bouge, sa capacité pose la question de la 422.1.a, on y répond par le glissé **et** par le menu, et
la pioche se constate.

Rien de tout ça n'est montable, et **pour deux raisons dont une seule aurait suffi** :

1. **le marchand n'est plus jouable depuis une main** (`role:none`), donc aucune suite de gestes
   réels ne le pose sur le Board — et `app:e2e:stage` monte par `GameSessionService` et déroule par
   le vrai moteur, exactement comme la vue de partie ;
2. **sa capacité ne compile pas**, donc même posé à la main il ne poserait aucune question :
   l'émetteur n'a **aucun auditeur** au corpus (`.agent/mesures.md#move-completed-sans-auditeur`).

**C'est le mur de la tranche 2 de la task-32 (`equipement-offert`) et celui de la 7b avant
`Chemtech Enforcer`**, pour la troisième fois — et il se raconte de la même façon : le geste est
écrit, éprouvé au moteur (`StandardMoveTest`, quatre tests neufs) et sur le chemin HTTP de bout en
bout (`GameSessionMoveCompletedTest`, cinq tests), et **personne ne l'a vu dans un navigateur**. Le
montage à la main a été écarté plutôt que choisi : il aurait éprouvé un plateau que personne ne
joue, ce que la famille des scénarios pré-montés existe pour éviter.

Ce qui le débloquerait est nommé et n'est pas une ligne de code de cette task : la forme **nichée**
du `reference.role` (179 déclenchements du corpus, `#le-role-est-niche`), puis le `cost_gated` de la
grammaire sur « *discard 1, then draw 1* ».

### La seconde source de `choice` — déménagé de `.agent/routing.md`

**ET CETTE ATTENTE A UNE SECONDE SOURCE DEPUIS LE 2026-08-26, sans qu'un seul champ change**
(task-39) : le **coût de base** d'une capacité déclenchée (383.3.b, 383.3.b.1). La forme servie est
la **même** — `{stepIndex, remaining, source, candidates}`, masquée de la même façon — parce que
c'est la même question, posée au même siège, par la même règle 422.1.a. Ce qui diffère est
invisible du client et le reste : l'item est **Pending** au lieu de `finalized`, et sa résolution
n'a pas commencé. Le navigateur n'a donc **rien à distinguer**, et c'est ce qui a permis à cette
tranche de ne pas écrire une ligne de JS.

**Le `stepIndex` y vaut 0**, le rang du nœud de coût : la 383.3.b ne parle que du coût « *at the
beginning of the effect* », et le corpus n'en écrit qu'un par capacité.

**Le vocabulaire d'`unplayable` gagne un motif avec elle** : `awaiting_choice` (422.1.a), distinct
d'`awaiting_target` alors que les deux disent « une question est ouverte ». Le client **imprime
l'identifiant** — c'est la doctrine de cette section —, donc un joueur qui le cherche doit tomber
sur la règle qui le concerne.
