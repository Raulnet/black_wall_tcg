# Task 114 — la DÉFAUSSE comme coût d'activation (357.2, 422, 416.3 lue pour une main) : « *Discard a spell*, *Discard a gear, [1], [Exhaust]:* »

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 11 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-14, plan 16 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS par Raulnet le 2026-09-14
(options A, les recommandations — « on suit les recommandations en A et on peut les enchaîner »).** Zéro JS/CSS, **aucun schéma attendu** : l'arrêt existe (`SuspensionStage::
ActivationCost`, 1.44, task-102), l'énumérateur d'une main existe (`RiftboundDiscardChoice`,
422.1.a, task-19), et ce qui reste à décider — quel énumérateur répond — se DÉRIVE de la
composante impayée du coût recompilé.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `3cc7b4ce`, 2026-09-14)

`unsupported_ability:activated_cost:discard` — **6 cartes, toutes à obstacle unique**, quatre textes :

| Carte | Le coût | Sa forme |
|---|---|---|
| `Mel, Defiant Soul` (ven-110-166, -a, ven-188-166) | `[Empower] — Discard a spell` | le coût d'un `[Empower]` (827), filtré par TYPE |
| `Punching Poro` (ven-007-166) | `[Empower] — Discard 1` | le coût d'un `[Empower]`, une carte quelconque |
| `Sky Cruiser` (ven-060-166) | `Discard a gear, [1], [Exhaust]: Deal 4 to a unit at a battlefield` | un coût COMPOSÉ — défausse filtrée + Energy + exhaust |
| `Unlicensed Armory` (ogn-023-298) | `Discard 1, [Exhaust]: Choose a friendly unit. The next time it dies this turn…` | défausse + exhaust, puis un effet retardé (390) — **à mesurer : le retardé est-il le second obstacle ?** |

**Le refus est nommé au site, et ce qu'il faudrait aussi** — `RiftboundEffectCompiler.php:4259-4290`
`#cout-non-standard` : « *une famille écrite, mais qui vise ailleurs — `activated_cost:discard:not_self`
— une **Decision Request au milieu de l'étape 4** … le geste existe (`Discard` est écrite depuis la
7b), et ce qui manque est de demander QUOI* ». La task-102 a écrit exactement cette Decision
Request pour le Trash (« *Recycle N from your trash* », 416.3 → `ActivationCost`, 1.44) ; celle-ci
est la même question posée à la MAIN — et une main se MASQUE (108.7, 422.1.a).

```
357.2.   (les coûts non standard d'une capacité)
422.1.a. The player performing the discard chooses which card(s)… may use Private Information.
422.5.   "Discard X" — X questions successives (remaining)
827.     [Empower] — the cost, then "Empower me"
```

## Ce qui existe, `fichier:ligne`

- `Game/Play/ActivationCosts.php:88-141` — `resources`, `nonStandard` (:101, l'énumération fermée
  « *la source paie avec elle-même* »), `xp` :102, **`recycle: ?ActivationRecycle` :107 — le
  modèle : un CHAMP et non un `case`, parce qu'il porte un montant et pose une question** ;
  `paidWith()` :141 (`recycle:{n}`) ; `Game/Play/ActivationCost.php:79-96` — `exhaust`, `kill`,
  `spend_buff`, `disempower` ;
- `Service/GameSetup/RiftboundEffectCompiler.php:4278` `nonStandardCost()` — le refus ;
  `RiftboundActivations` (`#ciblable`, la 402.3 lue à l'offre : un coût impayable n'est pas offert —
  **une main sans carte du type demandé rend l'activation absente**) ;
- `Game/SuspensionStage.php:319` `ActivationCost` — « *c'est lui qui décide de l'énumérateur* »
  (`asksForACardInHand()`) ; `Service/GameSetup/RiftboundTrashChoice.php` (102) et
  `RiftboundDiscardChoice.php` (422.1.a, masqué par siège) ; `RiftboundPaymentAction::
  completeActivationCost()` — refermer l'arrêt est un pas du moteur ;
- `.agent/routing.md` — la ligne `choice` (416.6) du tableau d'`awaiting.detail` : « *la seule à
  candidates de CARTES qui ne se masque pas* » ; celle-ci en sera une qui SE masque, la forme de la
  422.1.a mot pour mot ;
- `[Empower]` (827, task-41/102) — le coût d'un Empower passe par le même `ActivationCosts`
  (`disempower`, `Spinning Axe` — à vérifier sur `KeywordAbilityResolver` : le coût de Mel est-il
  compilé comme un coût d'activation ?) ;
- `session_decisions` — `kind = choice`, `decided_by = first_card_in_hand` (la politique du genre).

## Spécification — deux tranches, un commit chacune

### T1 — le coût et l'arrêt

1. **⚖️ n°1 — l'arrêt réemployé, l'énumérateur DÉRIVÉ** : **option A (recommandée)** —
   `ActivationCosts` gagne `discard: ?ActivationDiscard` (montant, filtre de type fermé : `spell`,
   `gear`, `unit`, aucun), à côté de `recycle` et pour la même raison de structure ;
   `SuspensionStage::ActivationCost` est **réemployé** — aucun schéma —, et ce qui décide de
   l'énumérateur n'est plus « le stage » mais **la composante impayée du coût recompilé** : un
   `discard` non encore payé → l'énumérateur de MAIN (masqué, 422.1.a), un `recycle` → le Trash
   (public). La compilation reste une fonction pure de (`cardId`, choix figés), donc « quelle
   composante reste » se relit sans rien stocker. **Option B** — un dixième stage
   `ActivationDiscard` (schéma 1.46) : une valeur de plus pour dire ce que le coût dit déjà.
2. **L'ordre des composantes** : quand un coût porte défausse ET recyclage (zéro occupant au
   corpus, à mesurer), les questions se posent dans l'ordre du texte (359.3.d par analogie), une à la
   fois — la stance « un pas peut poser deux questions, l'une après l'autre » de la 88.
3. **⚖️ n°2 — la 402.3 et la MAIN** : **option A (recommandée)** — l'offre ne porte l'activation que
   si la main tient au moins une carte qui satisfait le filtre (« *the action must be able to be
   completed for the cost to be paid* », 416.3 lue pour la 422) ; une main vide de sorts rend
   `[Empower] — Discard a spell` **absent**, pas grisé — la stance de la 102 pour un Trash trop
   court. **La 422.4 (« *discard as many as possible* ») ne s'applique PAS à un coût** : un coût
   impayable n'est pas payé, il n'est pas payé « autant que possible ». **Option B** — offrir et
   refuser à l'exécution : une offre fausse.
4. **`[Empower]`** : le coût de Mel et de Punching Poro entre par le même champ ; « *Use only if not
   Empowered* » est déjà lu (441, 102). **Le masquage** : `awaiting.detail` de cette attente est
   ABSENT pour l'autre siège (108.7), la forme de la 422.1.a ; `remaining` = le montant (422.5).
5. **La politique CPU** est `first_card_in_hand` (le genre `choice`) — un aveu : un siège CPU
   défausse la première carte qui satisfait le filtre, et la mesure le publie.
6. Tests : Sky Cruiser — pas de gear en main → absent ; un gear en main → offert, la question
   posée au seul contrôleur, le gear part au Trash, l'Energy et l'exhaust payés, l'effet résout ;
   Mel — un sort défaussé puis Empowered, la déclenchée `became_empowered` part ; `remaining` ;
   l'autre siège ne voit pas les candidates ; un coût défausse + recycle (monté à la main) pose
   deux questions dans l'ordre.

### T2 — la mesure

7. `make effects-coverage` avant/après (référence **77/446/657**), la somme close des six (Unlicensed
   Armory : si le retardé bloque, le dire sous son nom), le backlog ; **deux paires CPU**, 30 parties :
   Lux/Garen (**14-16, 17 270 pas**) et une paire qui porte Sky Cruiser, Mel ou Punching Poro (à
   mesurer sur les 37 listes), avec le compte de défausses-coût dans `session_decisions`. 0 gel.
8. Documentation : ce dossier ; `.agent/moteur.md` — « *IL Y A SIX FORMES DE COÛT NON STANDARD (357.2)
   … DEUX NE SONT PAS DANS L'ÉNUMÉRATION* » devient sept et trois, au présent ; `.agent/routing.md` —
   la ligne `choice` du tableau gagne la source (une HUITIÈME source du genre, masquée) ;
   `make measures-index`.

## Hors périmètre — nommé

- **le retardé d'Unlicensed Armory** (« *The next time it dies this turn, you may pay [Fury] to
  recall it instead* », 390 + 370) : un Replacement retardé, nommé par la task-90 ;
- **une défausse comme coût de BASE d'une déclenchée** (383.3.b, `Traveling Merchant`, task-39) —
  déjà écrite, un autre site ;
- **une défausse comme coût ADDITIONNEL d'une carte** (`additional_cost:repeat:discard`, task-82) —
  nommé là.

---

## Livrée — 2026-09-14

**T1** — le coût, l'arrêt, l'offre, le masquage, les tests. **T2** — la mesure et la documentation.

Les deux ⚖️ ont été suivis en **option A** et n'ont pas eu à être rouverts.

### ⚖️ n°1 — l'arrêt réemployé, et **aucun schéma ne monte**

`ActivationCosts` gagne `discard: ?ActivationDiscard`, le **jumeau** d'`ActivationRecycle` à la ZONE
près : il ne paie pas avec la source (`ActivationCost` `#self`), il porte un montant, il porte une
population. `SuspensionStage::ActivationCost` (1.44) est **réemployé tel quel**.

**Ce qui décide de l'énumérateur se DÉRIVE**, et la dérivation tient en deux lignes :

```
remaining = discard.amount + recycle.amount   (ce que l'arrêt porte déjà, schéma 1.15)
remaining > recycle.amount  →  la DÉFAUSSE (la main, 422.1.a)
sinon                       →  le RECYCLAGE (le Trash, 416.6)
```

C'est la réponse à la question que le cadrage posait comme condition d'arrêt : **oui**, « quelle
composante reste impayée » se redérive d'un `ChainItem` Pending — le coût se recompile (fonction
pure de `cardId` + rang de capacité) et le `remaining` de l'arrêt dit où l'on en est. Un dixième
`SuspensionStage`, ou un champ de plus sur `SuspendedResolution`, n'auraient fait que **redire ce
nombre**.

La dérivation vit sur le COÛT (`ActivationCosts::componentDueAt()`) et non chez l'énumérateur : trois
sites en dépendent — la zone énumérée, le masquage, le geste qui paie — et un prédicat écrit trois
fois finit par diverger. Le vocabulaire est fermé (`ActivationCostComponent`, deux `case`), parce
qu'un booléen `isRecycle` aurait rendu ces trois sites illisibles.

### ⚖️ n°2 — la 402.3 lue à l'OFFRE

`RiftboundActivations::nonStandardCostsPayable()` gagne le jumeau exact de la garde du recyclage :
une main qui ne porte aucune carte admise par le filtre rend l'activation **ABSENTE**, jamais
grisée. Le refus cite la **402.3** et non la 416.3 — le règlement n'écrit « *the action must be able
to be completed for the cost to be paid* » que pour le recyclage, donc une défausse impayable tombe
sous la règle générale. **La 422.4 ne s'applique pas** : elle borne une INSTRUCTION, pas un coût.

### Le MASQUAGE ne se lit plus sur le `case`, et c'est le premier arrêt dans ce cas

Un recyclage désigne dans le Trash (108.2.d) et son `detail` voyage aux **deux** sièges ; une
défausse désigne dans la MAIN (108.7) et le sien est **ABSENT** pour l'autre siège — la forme de la
422.1.a mot pour mot. Les sept autres arrêts se masquent ou non par leur seul `case` ; celui-ci pose
la question au COÛT (`RiftboundPlayCardAction::activationCostIsPublic()`).

### Deux renommages, et ce qu'ils corrigent

| Avant | Après | Pourquoi |
|---|---|---|
| `RiftboundTrashChoice` | `RiftboundActivationCostChoice` | il sert deux zones ; « Trash » serait un nom faux |
| `SuspensionStage::asksForACardInTheTrash()` | `paysAnActivationCost()` | ce que le `stage` peut encore dire s'arrête à « un coût attend » |

**La garde de ZONE est le RETRAIT lui-même** : `PlayCard::discardForCost()` refuse une carte qui
n'est pas dans la main (422.1), `recycleForCost()` refuse l'inverse (416.6). `Game/` n'a donc pas à
relire le corpus pour savoir quelle composante est due (§7.3), et une réponse mal aiguillée est
refusée plutôt que défaussée en silence.

### Ce que l'ÉNUMÉRATEUR recompile — la contrainte qui a déplacé un test

`RiftboundActivationCostChoice` recompile le coût depuis l'**artefact**, donc un `ActivationCosts`
monté à la main ne l'atteint jamais. Or **aucune carte du corpus n'écrit les deux composantes**, ni
un montant de défausse supérieur à 1 : la convention d'ordre et la multiplicité de la 422.5 seraient
restées non éprouvées si elles avaient été testées à travers le moteur. Elles le sont donc sur la
**fonction pure** (`componentDueAt()`), là où elles vivent — sept cas, dont trois sans occupant au
corpus, nommés comme tels.

<a id="mesures"></a>
## Mesures

### `make effects-coverage` — avant / après

| | jouables avec effet | exécutables sans effet | refusées |
|---|---|---|---|
| avant (`87b7b569`) | 77 | 462 | 641 |
| **après** | **77** | **467** | **636** |

Les cinq entrantes sont **exécutables sans effet** : leur capacité activée compile, et leur carte
n'a pas d'effet de sort à exécuter.

### La somme CLOSE des six — `unsupported_ability:activated_cost:discard`

| Carte | Le coût | Issue |
|---|---|---|
| `Mel, Defiant Soul` (ven-110-166) | `[Empower] — Discard a spell` | **ENTRE** |
| `Mel, Defiant Soul` (ven-110a-166) | idem | **ENTRE** |
| `Mel, Defiant Soul` (ven-188-166) | idem | **ENTRE** |
| `Punching Poro` (ven-007-166) | `[Empower] — Discard 1` | **ENTRE** |
| `Sky Cruiser` (ven-060-166) | `Discard a gear, [1], [Exhaust]:` | **ENTRE** |
| `Unlicensed Armory` (ogn-023-298) | `Discard 1, [Exhaust]:` | **reste refusée** |

**Le cadrage demandait de mesurer si le retardé d'`Unlicensed Armory` est son second obstacle : il
l'est.** Son artefact porte, après le `choose`, un nœud `delayed` à `replacesEvent: true` — le
**Replacement retardé** de la 390.3 + 370, que la task-90 nomme hors périmètre et que cette task
laissait dehors. Elle est donc refusée sous `unsupported_node: delayed:replacement`, un motif qui
n'a rien à voir avec son coût : sa défausse compile, et c'est ce qui la fait descendre d'un cran
dans la liste des refus plutôt que d'en sortir.

**Le refus de la famille ne disparaît pas, il change de forme** : `activated_cost:discard` est
remplacé par `activated_cost:discard:amount:{forme}` (un montant que le plateau dérive) et
`activated_cost:discard:twice` (une seconde défausse sur la même capacité). **Zéro occupant chacun.**

### `make test` — avant / après

| | tests | assertions |
|---|---|---|
| avant (`87b7b569`) | 3 126 | 59 232 |
| **après** | **3 141** | **59 262** |

`make stan` propre, `make cs` sans diff, `make test-suites-check` vert (3 141 = 2 259 + 241 + 507 + 134).

### Deux paires CPU contre CPU — 30 parties, graines 1..30

| Paire | Avant | Après | Gels |
|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 14-16, 17 270 pas | **14-16, 17 270 pas** | **0** |
| `Zed Champion Deck` / `Endless Riches Jinx` | 18-12, 15 149 pas | **19-11, 15 547 pas** | **0** |

**La paire de référence est identique graine par graine** (17,21,21,22,20,25,25,29,18,23,23,19,20,
18,18,19,27,22,19,22,19,23,21,24,23,21,27,21,20,21) : aucune de ses deux listes ne porte d'entrante,
donc rien ne devait bouger et rien n'a bougé. 30/30 terminées de part et d'autre.

**La seconde paire JOUE les entrantes**, et c'est elle qui mesure : `Zed Champion Deck` porte
`Punching Poro` ×3 et `Mel, Defiant Soul` ×1, `Endless Riches Jinx` porte `Punching Poro` ×3.

<a id="les-defausses-cout"></a>
### Les DÉFAUSSES-COÛT dans `session_decisions`

Une défausse de coût est une ligne `kind = choice` / `decided_by = first_card_in_hand`, exactement
comme une défausse de résolution (422.1.a) : **c'est la même question, au même genre, avec la même
politique**, et c'est `detail.instanceId` qui dit laquelle — il porte la SOURCE de la capacité.

| | avant | après |
|---|---|---|
| lignes `choice` / `first_card_in_hand` | 177 | **247** |
| dont défausses de **coût** (357.2) | **0** | **101** |
| dont défausses de **résolution** (422.1.a) | 177 | 146 |

Les 101 se répartissent par SOURCE : `Punching Poro` (ven-007-166) **95**, `Mel, Defiant Soul`
(ven-110-166) **6**. `Sky Cruiser` n'est dans aucune des 37 listes, donc son coût composé — le seul
du corpus — n'est exercé que par les tests.

**Les 31 défausses de résolution en moins ne sont pas une perte** : les deux parties ne sont plus les
mêmes dès le premier `[Empower]` payé, donc les tirages et les coups divergent. C'est ce que 398 pas
de plus et une victoire déplacée disent déjà.

**La carte défaussée par `first_card_in_hand` est la PREMIÈRE de la main**, et l'aveu se voit dans la
dispersion : **25 cartes distinctes** sur 101 défausses, en tête `ven-095-166` ×17, `ogn-201-298`
×12, `ven-112-166` ×8, `sfd-029-221` ×8. Aucune n'est choisie pour ce qu'elle vaut — c'est le
contrat d'une politique d'aveu (ADR 0065), et ce qu'un plan de jeu remplacera.

**Ce que la mesure NE dit pas** : aucun siège CPU ne refuse jamais d'activer pour garder une carte,
et aucun ne choisit *quoi* défausser. Les deux questions appartiennent à la décision, pas à la
mécanique.

<a id="journal-des-agent"></a>
## Journal des .agent

- **`.agent/moteur.md`** — « *IL Y A SIX FORMES DE COÛT NON STANDARD (357.2), ET DEUX NE SONT PAS
  DANS L'ÉNUMÉRATION* » devient **SEPT et TROIS** : la défausse (422) rejoint le recyclage (416.6)
  et l'XP (730.2) dans les champs d'`ActivationCosts`. Le paragraphe « *Le RECYCLAGE est le seul des
  six qui pose une QUESTION* » devient « *DEUX des sept posent une QUESTION, et elles partagent
  l'ARRÊT* », avec ce qui les sépare — la zone, donc le masquage — et la dérivation qui décide ;
- **`.agent/routing.md`** — la ligne `choice` du tableau d'`awaiting.detail` gagne la **HUITIÈME**
  source du genre (422 lue pour la 357.2), **masquée** ; la phrase « *`choice` en a sept* » devient
  « *huit* », et la ligne du recyclage cesse d'être « *la seule à candidates de CARTES qui ne se
  masque pas* » — elle reste la seule qui ne se masque pas, mais ce n'est plus l'ARRÊT qui le
  décide ;
- **`.agent/plateau.md`** — inchangé : cette attente se sert par le module qui répond déjà aux
  `choice:` d'une main, et la remontée `#refonte-chaine-et-trash` la nommait déjà pour le Trash.

## Hors périmètre — tenu

- le **Replacement retardé** d'`Unlicensed Armory` (390.3 + 370) : mesuré comme second obstacle,
  laissé dehors sous son nom ;
- une défausse comme coût de **BASE** d'une déclenchée (383.3.b) et comme coût **ADDITIONNEL** d'une
  carte (`additional_cost:repeat:discard`, task-82) : deux autres sites, intouchés ;
- **zéro JS, zéro CSS, zéro `src/Core/`, zéro `Game/Decision/`** — la politique du genre
  (`first_card_in_hand`) existait et n'a pas bougé d'une ligne.
