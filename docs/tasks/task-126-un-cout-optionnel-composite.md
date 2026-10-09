# Task 126 — un coût optionnel COMPOSITE (383.3.a.3, 357.2) : « *you may pay [1] and exhaust this to ready it* » — plusieurs composantes, une seule question

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 3 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-15, plan 19 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS d'avance par Raulnet (2026-09-15,
« on cadre sur cette base »).** Zéro JS/CSS, **aucun schéma** : l'arrêt `ResolutionCost` (1.37)
porte déjà un coût ; ce qui change est ce que ce coût peut ÊTRE.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `a0087442`, 2026-09-15)

`unsupported_node:cost_gated:optional:composite` — **5 cartes à obstacle unique**, en réserve depuis
le plan 14 :

| Carte | Le coût composé | Les composantes | Le « then » |
|---|---|---|---|
| `Mistfall` (ogn-152-298) | *pay [Body] and exhaust this* | un Power + `exhaust` de la source | `ready` — écrit |
| `Spirit Wheel` (sfd-144-221) | *pay [1] and exhaust this* | une Energy + `exhaust` | `draw` — écrit |
| `Power Nexus` (sfd-214-221) | *pay [A][A][A][A]* | QUATRE Power universels — **payables depuis la 112** (163.2.b) | `score` — écrit |
| `Emperor's Dais` (sfd-207-221) | *pay [1] and return a unit you control here to its owner's hand* | une Energy + un `return` qui DÉSIGNE (117) | `create_token` Sand Soldier (123) |
| `Immortal Phoenix` (ogn-037-298) | *pay [1][Fury] to play me from your trash* | Energy + Power | un `play` depuis le Trash (65/88) — **elle-même**, un permanent : la 88 le sait |

Le refus vient d'`optionalCostOf()` (`RiftboundEffectCompiler` `#composite-optionnel`, 81) :
« *Un coût composite est refusé même quand ses parts sont TOUTES des ressources* » — parce qu'à
l'époque quatre `power` sans domaine ne pouvaient pas s'additionner. La 112 a donné un pool au
Power universel ; la 102 a donné à `ActivationCosts` des composantes non standard (`exhaust`,
`kill`, `recycle`, `discard` à la 114) ; la 117 a lu un coût qui DÉSIGNE comme une cible. Il ne
reste qu'à laisser un `cost_gated:optional` porter un `ActivationCosts` COMPLET.

## Ce qui existe, `fichier:ligne`

- `RiftboundEffectCompiler` — `optionalCostOf()`, `#composite-optionnel`, `paysWithItself()` ;
  `CostGatedInstruction` (81) `cost` / `designates` (117) ; `ActivationCosts` (`resources`,
  `nonStandard`, `xp`, `recycle`, `discard`) ; `SuspensionStage::ResolutionCost` ;
  `rescost:accept/decline` et le `detail {cost{energy, power, paidWith?}}` (`.agent/routing.md`) ;
- `Player::$powerPool['universal']` (112), `PaymentSolver` (le universel en dernier) ;
- `Game/Action/Return` (le retour en main), `LimitedPlay` (88, un permanent depuis le Trash), la
  `CardInstance` de la source pour « *this* ».

## Spécification — deux tranches, un commit chacune

### T1 — le coût composite

1. **⚖️ n°1 — le coût d'un `cost_gated:optional` est un `ActivationCosts` entier** : **option A** —
   `optionalCostOf()` construit un `ActivationCosts` avec TOUTES ses composantes (Energy, Power par
   domaine, Power universel, `exhaust` de la source, une composante qui désigne — le `return` d'Emperor's
   Dais devient une cible au rang, 117) ; `rescost:accept:` n'est offert que si les trois colonnes de
   la 356.7 ET les composantes non standard sont payables MAINTENANT (la source non exhausted,
   la cible présente), le `detail` sert `paidWith: ['exhaust']` comme la 357.2 le fait pour une
   activée ; le paiement traverse le même site que l'activation (`RiftboundPaymentAction`). **Option
   B** — un coût composite refusé sauf « ressources seules » : laisserait Mistfall et Spirit Wheel,
   les deux formes les plus courantes.
2. `Immortal Phoenix` : le `then` est un `play` de la source depuis le Trash (un PERMANENT — la 88 le
   fait en un pas) ; si son refus est ailleurs (« *when you kill a unit with a spell* », `cause_kind`
   98 — lu ; `trigger_subject_unknown` — la 65 la nomme depuis le Trash), le dire par son nom.
3. Tests : Mistfall — accepter tape le Body et exhauste la source, l'unité buffée est readied ;
   source déjà exhausted → `accept` non offert ; Power Nexus — quatre universels au pool → offert,
   trois → non ; Emperor's Dais — la cible est désignée à la finalisation, le retour puis le
   token ; un CPU décline.

### T2 — la mesure

4. `make effects-coverage` avant/après (référence **93/505/582**), la somme close des cinq, le
   backlog ; **deux paires CPU**, 30 parties, graines 1..30, `php -d memory_limit=4G` : Lux/Garen
   (**14-16, 17 226 pas**) et une paire qui porte Power Nexus, Mistfall ou Spirit Wheel (`Orn Power
   Nexus 9 Seals` en porte). 0 gel. Le compte de `rescost:` offerts / déclinés.
5. Documentation : ce dossier ; `src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md#le-cout-en-resolution` (le composite entre,
   au présent) ; `make measures-index`.

## Hors périmètre — nommé

- **`cost_gated:optional:kill:several`** (Bottled Constellation, 117) — N objets, une cardinalité ;
- **une politique CPU qui paie** — ADR 0065.

## Mesures

Livrée le 2026-09-15 sur `worktree-agent-task-126`, base `f2f1521d`. T1 `dde282f8`.

<a id="mesures"></a>

### Couverture — `make effects-coverage`

| | jouables avec effet | exécutables sans effet | refusées | déclencheurs inertes |
|---|---|---|---|---|
| avant | 93 | 509 | **578** | 4 |
| après | 93 | **513** | **574** | 4 |

**QUATRE entrantes, ZÉRO sortante** — diff des identifiants, pas une soustraction de totaux :

| Carte | Le coût composé | Ce qui la débloque |
|---|---|---|
| `Spirit Wheel` (sfd-144-221) | *pay [1] and exhaust this* | une Energy plus une composante de la 357.2 |
| `Power Nexus` (sfd-214-221) | *pay [A][A][A][A]* | quatre `[A]` sommés dans `CardCost::$anyPower` (135.2.e.5), et **deux lecteurs de couverture** qui passent enfin par `coveredBy()` |
| `Emperor's Dais` (sfd-207-221) | *pay [1] and return a unit you control here to its owner's hand* | `cost` et `designates` cohabitent sur le même pas (355.12) |
| `Immortal Phoenix` (ogn-037-298) | *pay [1][Fury] to play me from your trash* | deux colonnes de la 357.1 dans un seul coût ; le `play` était lisible depuis la 88 et l'origine depuis la 65 |

**La somme close des CINQ du cadrage** : quatre entrent, **`Mistfall` (ogn-152-298) reste dehors** —
et son refus a **changé de couche**, ce qui est le mouvement que ce dépôt veut voir. Il était
`unsupported_node:cost_gated:optional:composite` (l'ENVELOPPE du coût) ; il est
`targeting_effect:ready:determiner:self` (le `then`), motif dont le compte passe de **3 à 4**. Son
coût composé **compile** ; ce qui la retient est que la grammaire écrit « *ready **it*** » en
`determiner: self` plus une référence `event_param: unit`, et que `Ready` n'a pas le droit de nommer
sa propre source (355.10.d, `ExecutableEffect::mayNameItsSource()`). **Ce qui la débloquerait est la
charge utile d'un `unit_buffed`** — la famille F de la task-71, une clef de plus du vocabulaire de la
1.42 —, pas un coût composé.

**`cost_gated:optional:composite` quitte `var/mechanics-backlog-riftbound.md`** : cinq cartes au
premier refus avant, **aucune ligne** après.

### Ce qui reste refusé porte son nom — cinq motifs, ZÉRO occupant

| Motif | Ce qu'il refuse | Règle |
|---|---|---|
| `composite:two_domains` | deux couleurs de Power dans un coût | 163.2.a — `CardCost` `#domaine` ne dit pas la répartition |
| `composite:twice:{id}` | la même composante non standard deux fois | 414.4 — on n'épuise pas une source deux fois |
| `composite:twice:xp` | deux montants d'XP | 730.2 |
| `composite:two_designations` | deux objets désignés par une seule porte | 355.15 — une cible par RANG |
| `composite:empty` | une liste vide, donc un coût de zéro | une question dont les deux réponses sont la même |

Et **`power_without_domain` change de sens plutôt que de disparaître** : ce n'est plus le `[A]` (lu
depuis cette task) mais un domaine écrit **VIDE**, `cost_gated:{optional,resolution}:power_domain_empty`,
zéro occupant — la couleur qu'une grammaire aurait perdue, et qu'on refuse plutôt que de rendre le
coût plus facile que la carte.

### Les deux paires CPU — 30 parties, graines 1..30, `php -d memory_limit=4G`

| Paire | Score | Pas | Cartes jouées | Résolutions | Terminées | Gels |
|---|---|---|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` — avant **et** après | 14-16 | 17 226 | 1 000 | 668 | 30/30 | **0** |
| `Orn Power Nexus 9 Seals` / `Teemo Turbo Tempo` — avant | 30-0 | **19 155** | 601 | 1 669 | 30/30 | **0** |
| la même — après | 30-0 | **19 321** | 601 | 1 669 | 30/30 | **0** |

**La paire de référence ne bouge d'aucun pas** — aucune de ses deux listes ne porte l'une des quatre
entrantes —, et elle rend exactement la valeur publiée par la task-125.

**La seconde la JOUE, et rien de ce qui SE PASSE ne bouge** : même score, même nombre de cartes
jouées, même nombre de résolutions, et la table des effets résolus est **identique ligne pour ligne**
(`diff` vide). Ce qui bouge est **+166 pas** : le coût de `Power Nexus` s'ouvre, et se referme.

### L'AVEU, et il est complet

`session_decisions`, les deux runs confondus :

| Ce qui répond | Sur quelle carte | Avant | Après |
|---|---|---|---|
| `declines_optional_costs` (`basecost:decline:p0:sfd-214-221:0`) | `Power Nexus` | **0** | **77 déclins, 0 accept** |
| `declines_optional_costs` (`basecost:`) | `Ornn, Forge God`, `Overzealous Fan` ×2 | 26 | 26 |
| `declines_optional_costs` (`rescost:`) | `Startipped Peak` | 90 | 90 |

**77 questions ouvertes, 77 déclinées.** C'est le mécanisme éprouvé dans une vraie partie, et l'aveu
mesuré à côté : un siège CPU ne fait jamais un « you may »
([ADR 0065](../adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)), donc
`gain_point` ne monte pas d'un point et la table des effets ne bouge pas. Ce qu'un siège DÉCIDE est
un produit du plan de jeu et des simulations ; cette task livre le MÉCANISME.

**AUCUN `rescost:` N'EST VENU D'`Emperor's Dais`**, et c'est mesuré plutôt que supposé : sa capacité
est une déclenchée sur `conquered` **ici**, et la 485.4 ne place que deux Battlefields en Duel — la
carte n'a été tirée au sort dans aucune des 30 parties. Le chemin est éprouvé au moteur
(`PlayCardTest`, accepter paie l'Energy PUIS renvoie l'objet désigné) et par la compilation ; ce
qu'aucune partie n'a montré est nommé ici.

### `make db-e2e` — les huit plateaux pré-montés sont INCHANGÉS

Montés avant et après, **identiques** : mêmes graines, mêmes comptes de pas (431, 186, 146, 19, 126,
17, 58, 140), mêmes états nommés. Aucun geste de réparation n'a été nécessaire.

`make js-e2e-full` rend **65 passés / 2 rouges**, exactement l'état que la task-128 a publié — les
deux mêmes parcours (`session-equip.spec.js:142`, `session-reaction.spec.js:126`), nommés et non
corrigés par elle
([task-128](task-128-les-plateaux-pre-montes-perimes.md#rouges-restants-128)). Cette task ne les
déplace ni ne les aggrave.

### Tests, et les gardes

| | avant | après |
|---|---|---|
| `make test` | 3 340 | **3 354** |
| `make stan` | propre | propre |
| `make cs-check` | propre | propre |
| `make test-suites-check` | vert | vert (3 354 = 2 440 + 273 + 507 + 134) |
| `make check-anchors` | 0 cassée | 0 cassée (1 322 références) |

Quatorze tests entrent : **dix au compilateur** (`RiftboundEffectCompilerTest` — quatre formes de
somme mesurées sur les quatre entrantes, la composante qui désigne à côté d'une part de ressources,
et les cinq collisions refusées par leur nom) et **quatre au moteur** (`PlayCardTest` — accepter paie
le pool ET épuise la source, une source déjà épuisée refuse, quatre `[A]` payés de n'importe quelle
couleur et refusés à trois, et le composite qui désigne).

**Deux gardes existants ont dû être corrigés, et chacun est un résultat** :

- `PlayEffectShapeTest` — `Immortal Phoenix` quitte `selfPlaysFromTrash` (TROIS → **DEUX**) et
  rejoint `playsAPermanent` (DIX → **ONZE**). C'est la **quatrième** fois que son motif change de
  camp — sujet de déclenchement (71), qualificatif d'événement, charge utile (98), coût composé —
  et la première où elle devient exécutable ;
- `RiftboundPlayableCardsTest` — **une ligne** dans les DEUX listes, `Spirit Wheel`, donc **l'écart
  ne bouge pas** : la treizième fois que seul le ciblage le déplace. Les trois autres entrantes n'y
  sont pas et chacune pour un motif déjà nommé — `Power Nexus` et `Emperor's Dais` sont des
  **Battlefields** qu'aucune main ne tient, `Immortal Phoenix` imprime un Power **Fury** que douze
  runes Mind ne paient pas (164.2.b, `src/Plugin/Riftbound/.agent/moteur/06-sieges-cpu-et-offre.md#liste-jouable-plateau`).

### Écarts au cadrage — nommés

- **`Mistfall` n'entre pas**, là où le point 3 de la spécification attendait un test « accepter tape
  le Body et exhauste la source ». Son coût composé compile ; ce qui la retient est son `then`
  (ci-dessus). Le comportement que le cadrage décrivait est **éprouvé au moteur** sur la forme exacte
  de sa phrase (un Power de domaine plus un `exhaust`), sur un artefact monté à la main ;
- **le nœud `recall` d'`Emperor's Dais` est exécuté comme un `Return`**, et son nom MENT sur sa règle.
  La 455 fait d'un Recall un retour à la **Base** ; le seul nœud que la grammaire écrive sous ce
  `kind` est gardé par « *to its owner's hand* » (`CostClauseParser`) et le `$comment` de
  `RecallCostNode` au schéma le définit ainsi. Le contrat du SCHÉMA décide, pas le mot — et le
  **renommer est un travail de GRAMMAIRE**, nommé plutôt que corrigé en passant : tant qu'il ne l'est
  pas, un vrai Recall de coût (455) arriverait sous le même `kind` et serait renvoyé en main ;
- **`sfd-249-221` reste refusée** sous `unsupported_trigger`, et ce n'est pas la seconde impression
  d'`Emperor's Dais` au sens de cette task : son obstacle est son déclencheur, une couche au-dessus
  du coût.

### Ce qui reste hors périmètre — inchangé

`cost_gated:optional:kill:several` (`Bottled Constellation`, 355.15) et **une politique CPU qui
paie** (ADR 0065).

## Journal des .agent

`.agent/moteur.md` — `#le-cout-en-resolution` passe de TROIS à **QUATRE** formes du même arrêt et
gagne `#un-cout-composite` (la somme, la cohabitation des deux colonnes, le lecteur unique de
couverture, le nom qui ment, les cinq refus) ; `#luniversel-du-pool` est réécrit au présent — le
`[A]` d'un coût optionnel **se lit**, et ce qui reste refusé est un domaine écrit vide.
