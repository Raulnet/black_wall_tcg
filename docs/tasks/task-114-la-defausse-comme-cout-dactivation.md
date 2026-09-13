# Task 114 — la DÉFAUSSE comme coût d'activation (357.2, 422, 416.3 lue pour une main) : « *Discard a spell*, *Discard a gear, [1], [Exhaust]:* »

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
