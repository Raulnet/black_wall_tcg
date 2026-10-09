# Task 200 — VEN, rangs 134 à 156 : de Kayle, Justified à Lightning Rush

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 27 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-10-07 (plan 30, septième task)**, part au merge de la 199. Règles du plan
inchangées : ordre de collection, code générique (écrit pour X, jamais pour la carte imprimée),
numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée refait au lancement, une
carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de
JS, `riftbound:playbook:derive` rejoué en T5.

Cette task est **celle des Legends et des Signatures de VEN** : cinq Legends (toutes à `[Empower]`
ou à Empower en coût) et quatre sorts Signature, plus Kayle — la seule carte du corpus Empowered
**plusieurs fois**, ce que la 441.1.b interdit par défaut (426.1.b.2 en est l'analogue pour le Buff).

## Le fait — RELEVÉ (main `44cbdbe1` ; à refaire au lancement)

| Carte | Rang | Type | Refus | Détail | Listes |
|---|---|---|---|---|---|
| Kayle, Justified (×2, dont 185) | 134 | unité Champion | `unsupported_ability` | `static:granted_permission:be_empowered_again` | Ambessa Fox And Wolf |
| Shady Spectacles | 137 | gear (Equipment) | `unsupported_ability` | `static:choose` | — |
| Rogue Assassin (×3, dont 189 et 189★) | 139 | Legend | `unsupported_node` | `conditional:named:is_your_turn` | — |
| Dominus | 142 | sort Signature | `unsupported_node` | `grant_ability:activated` | Renekton Nexus, Renekton Draft |
| Master of Shadows (×3, dont 191 et 191★) | 143 | Legend | `unsupported_trigger` | `filter.ownedBy` | Zed Champion Deck, Zed Lex 1, Zed Look At The Moves |
| Curator of the Sands (×3, dont 192 et 192★) | 145 | Legend | `unsupported_trigger` | `filter:none` | — |
| Shadow Dash | 148 | sort Signature | `unsupported_effect` | `move:to:battlefield:chosen` | Shen Champion Deck |
| Defender of Tomorrow (×3, dont 194 et 194★) | 149 | Legend | `unsupported_ability` | `static:empowered:activated` | Jayce Aurora Blue 1 |
| Rebuttal | 152 | sort Signature | `targeting_effect` | `choose:unrecorded_restriction` | — |
| Lightning Rush | 156 | sort Signature | `targeting_effect` | `optional:choose:filter:no_type` | Kennen Draft, Kennen Miracle Yt |

Dix textes, vingt impressions ; sept listes de référence en jouent.

## 1. Kayle, Justified — « *[Empower] [3]. I can be [Empowered] up to three times. I have +2 [M] for each time I'm [Empowered]. While I'm [Empowered] three times, I have [Deflect 3] and [Ganking].* » (441.1.a, 441.1.b, 441.1.c, 426.1.b.2, 827.1.c.1)

Empowered est un état **binaire** (441.1.a) et un objet Empowered ne peut plus l'être (441.1.b) ;
la carte accorde une **permission** de l'être jusqu'à trois fois — la 426.1.b.2 est l'analogue pour
le Buff (« permission to be Buffed multiple times », que le schéma 1.58 a écrit : `buffs: int`). Un
**compte d'Empower** par instance, borné par la permission (schéma : `empowered: int` à la place du
booléen, ou un compte à côté — le modèle 1.58), un `[Empower]` activable tant que le compte est
sous la borne (827.1.c.1 : « play only if not Empowered » devient « only if under the permission »),
une passive de Might comptée, et deux mots-clefs sous condition « three times ». Deux impressions,
une liste.

## 2. Shady Spectacles — « *[Equip] [1][Order]. As this is attached to a unit, choose another friendly unit. The equipped unit becomes a copy of that unit for as long as this is attached to it.* » (718, 477.1.b, 136.2.d)

Un Equipment dont l'attache **choisit** une autre unité amie (`static:choose` : une désignation au
moment de l'attache, 355.12-like) et rend le porteur une **copie** de la choisie tant que l'attache
dure — la copie de la 181 (`CopyOf`, « l'instance porte l'id de la carte copiée ») appliquée à une
unité **existante** et **révocable** (détachée, le porteur redevient lui-même : la copie dérivée,
jamais stockée — Svellsongur, 190, pour « tant que c'est attaché »). Mirror Image / Deceiver
(reliquat d'UNL) copient **une autre** unité aussi : si ce chemin s'écrit ici, les relever.

## 3. Rogue Assassin — « *[Empower] [3][A]. [Action][>] [E]: If it's your turn, move a friendly unit in a showdown to base and if I'm [Empowered], ready it.* » (174.8, 377.2.b, 308.1, 455)

Une activée de Legend conditionnée par « it's your turn » (`conditional:named:is_your_turn` : le
Turn Player au registre — une condition triviale d'écrire) avec un Move vers la base d'une unité
amie **en Showdown** (308.1 : l'état de Showdown et ses participants) et un Ready sous `[Empowered]`.
Trois impressions.

## 4. Dominus — « *This turn, double a unit's Might and give it "[A][A]: Ready me."* » (432.1, 432.1.a, 477.2.a, 174.8)

Le **doublement** (432 — Lotus Trap, 179, l'a nommé comme un Replacement de dégâts ; ici c'est bien
la 432 : doubler la Might courante, 432.1.a, un modificateur au montant snapshotté à l'application,
477.3.b) et l'**octroi d'une activée** à une unité pour le tour (`grant_ability:activated` : Gardens
of Becoming, 187, l'accorde par une passive de lieu ; ici par un sort, pour le tour — la 171 l'a
écrit accordé à un Legend). Deux listes.

## 5. Master of Shadows — « *When you banish a card you own, empower me. [Action][>] Disempower me, [E]: Discard 1, then draw 1.* » (427, 127.1, 441.1, 442, 174.7, 174.8)

Un déclencheur de Legend sur « *you banish a card you own* » (`filter.ownedBy` : le propriétaire de
la carte bannie, 127.1, au registre — le Banish crie-t-il son propriétaire ?), un Empower de la
source, et une activée au coût **Disempower + exhaust** (le `disempower` en coût existe, 102). Trois
impressions, trois listes.

## 6. Curator of the Sands — « *When you play a unit, gear, or activated ability with Energy cost [7] or more, you may exhaust me to ready up to 2 runes.* » (377.2.a, 419.4.a, 206, 206.1)

Un déclencheur sur le jeu d'une **carte ou d'une capacité activée** (377.2.a : « playing an
activated ability » se remplit à sa résolution — `ability_activated` de la 171) filtré par **coût en
Energy** (206 pour une carte, 206.1 pour une capacité : son coût de base) — `filter:none` : le
sujet à trois natures n'est pas lu. Puis un coût optionnel en résolution (exhaust de la source) et
un Ready. Trois impressions.

## 7. Shadow Dash — « *Move an enemy unit to a battlefield where you have units. If you have exactly two units there, they each get +1 [M] this turn. [Flow] [5][A][A].* » (420.1, 449.1, 355.5)

Un Move d'une unité ennemie vers un lieu **choisi sous contrainte** (« where you have units » — la
contrainte de lieu de Moonfall, 186, et de Call to Battle, reliquat), puis une population exacte au
lieu (199) et un modificateur collectif ; `[Flow]` (829). Une liste.

## 8. Defender of Tomorrow — « *[Empower] [2][A][A]. [1], [E]: Ready a gear. [Empowered][>] [1], [E]: Ready 2 gear.* » (827, 828, 174.8)

Deux activées de Legend dont la seconde est une Dependent Ability d'`[Empowered]` (l'enveloppe de la
195 sur une **activée** — `static:empowered:activated`) ; les deux partagent l'exhaust de la source
(Honeyfruit, 180 : une seule offerte à la fois, le moteur offre moins que la règle, jamais plus — à
relire ici : sous Empowered, la seconde domine-t-elle la première ?). Trois impressions, une liste.

## 9. Rebuttal — « *[Reaction]. Choose a spell with Energy cost no more than [4]. You may pay [A]. If you do, gain control of it and you may make new choices for it. Otherwise, counter it.* » (355.5, 206, 425, 751, 753, 753.2)

Une cible **item de Chain** filtrée par coût imprimé (206 — l'aveu 355.5), un coût optionnel en
résolution (117), puis **prendre le contrôle d'un item de Chain** et refaire ses choix (751-753 :
`ChainItem::transferControl()` + `NewChoicesInstruction` existent, 162 — 753.2 : pas de nouveaux
choix s'il n'y en a aucun de légal) ; sinon le `counter` (165). Jamais jouée en liste : une partie
scénarisée.

## 10. Lightning Rush — « *Look at the top 3 cards of your Main Deck. You may choose a card from among them and draw it. Put the rest into your trash. [Flow] [2][A].* » (436, 424, 829)

Le lot regardé (136) avec un choix **sans filtre de type** (`filter:no_type` — Ashe, 185, l'a écrit
pour une main révélée ; ici pour un lot), le reste **au Trash** (pas recyclé : une destination de
lot neuve — `PoolRest` vers le Trash), et `[Flow]`. Deux listes.

## Ce qui existe (fichiers)

- Empower / Empowered (102, 195, 196, 197), `buffs: int` (schéma 1.58, ADR 0081) ;
- `CopyOf` (181), `TextCopies` (190), le handler `attach` / `detach` (164) ;
- le Showdown (308), `PlaceInZone` / Recall (129, 455), l'activée de Legend (174.8) ;
- le doublement 432 (si la 179 l'a laissé ouvert), `GrantedActivationShape` (171, 187), le snapshot d'un montant (92) ;
- `Banish` et ses faits (170, 427), `paidWith: disempower` (102) ;
- `ability_activated` (171), le coût imprimé (206) ;
- la contrainte de lieu (186), la population exacte (199), `[Flow]` (829) ;
- `ChainItem::transferControl()`, `NewChoicesInstruction` (162), le `counter` (165) ;
- `PoolSelection` / `PoolRest` (136), le choix sans type (185).

## Tranches

- **T1 — Empower** : Kayle (n°1, le compte d'Empower — schéma), Defender of Tomorrow (n°8), Master
  of Shadows (n°5), Rogue Assassin (n°3).
- **T2 — les Signatures** : Dominus (n°4), Shadow Dash (n°7), Lightning Rush (n°10), Rebuttal (n°9).
- **T3** — Curator of the Sands (n°6), Shady Spectacles (n°2).
- **T4 — la mesure** : couverture globale ET par Set ; paires CPU 30 parties, « avant » rejoué
  graine par graine : Lux Proving Grounds / Garen Proving Grounds (identique attendu), `Zed Champion
  Deck` / Garen et `Zed Lex 1` / Garen (Master of Shadows), `Ambessa Fox And Wolf` / Garen (Kayle),
  `Renekton Nexus` / Garen (Dominus), `Jayce Aurora Blue 1` / Garen (Defender), `Kennen Draft` /
  Garen (Lightning Rush), `Shen Champion Deck` / Garen (Shadow Dash) ; 0 gel ; chaque déplacement
  **expliqué par la carte** ; `make db-e2e`, `make js-e2e-full`.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent,
  `riftbound:playbook:derive` ; le relevé de VEN restant, par rang, pour la 201 — il ne doit plus
  contenir que les battlefields (157-166) et les refusées nommées des tasks précédentes.

## Sortie attendue

−10 textes VEN (20 impressions). Schéma attendu (le compte d'Empower de Kayle ; le sort nommé si la
199 ne l'a pas fait) — un numéro, un ADR. Aucun ⚖️ : chaque carte suit une règle lue.

## Livrée

Worktree `agent-af66c42ed8baa0eb3` (branche `worktree-agent-af66c42ed8baa0eb3`), **opus-moteur**, 2026-10-08, sur `main`
`23eee9e5` (le worktree était créé sur `258e9c64`, une base de la task-100 : remis à `23eee9e5` avant toute chose).
**Huit des dix textes entrent (quatorze impressions) : VEN refusées 34 → 20** ; couverture 229 / 963 / 146 → **232 / 974 /
132** ([`#couverture-200`](#couverture-200)). **Schéma d'état 1.88 et CardAst 2.175 sous l'[ADR 0126](../adr/0126-schema-1-88-plusieurs-empowerments.md)**
(le prochain ADR est **0127**). `Shadow Dash` était déjà entrée ; `Curator of the Sands` et `Shady Spectacles` gardent leur
refus ([`#ecarts-200`](#ecarts-200), écarts n°1 à 3).

- **T1-T3 — le code** (`b7195776`, un commit, écart n°4).
  - **`Kayle, Justified`** ×2 : « *I can be [Empowered] up to three times* » est une permission BORNÉE (441.1.c.1) —
    `GrantedPermission::MultipleEmpowerments`, sa borne sur `PassiveGrant::$times`, lue par `PermissionGrants::
    empowermentBound()` pour la Game Action `Empower` et pour la restriction `not_empowered` de `[Empower]` (827.1.c.1),
    au même compte. L'instance COMPTE ses Empower (`CardInstance` `#un-compte-sous-permission`, **schéma 1.88** : clef
    `empowerments` au-delà de un) ; « *+2 [M] for each time* » est un facteur sur ce compte (`PlayerStat::Empowerments`,
    aucune couche ne le calcule) ; « *While I'm [Empowered] three times* » était lu `is_empowered` — la grammaire l'écrit
    en comparaison sur le compte (CardAst 2.175), lue par `SourceEmpowermentsAre`. Disempower (442.1) retire le statut entier.
  - **`Defender of Tomorrow`** ×3 : l'activée sous `[Empowered]` (828.1.b.1) — `EmpoweredAbility::activatedIn()`,
    `RiftboundEffectCompiler::empoweredActivations()` (le rang de sa Dependent Ability), offerte seulement sur une source
    Empowered (828.1.c), ni grisée autrement.
  - **`Master of Shadows`** ×3 : « *a card you own* » sur un déclencheur — `TriggerListener::$ownedByController` (127.1),
    relu au look-back.
  - **`Rogue Assassin`** ×3 : « *If it's your turn* » (304, `ItIsYourTurn`) garde une SUITE qui désigne
    (`RiftboundEffectCompiler` `#une-suite-sous-le-tour`, la forme de `Tomb-Raider Barbara` étendue à une suite sous un fait
    du tour) ; « *a friendly unit in a showdown* » (308.1) — `TargetRequirement::$inShowdown`.
  - **`Dominus`** : l'activée accordée « *"[A][A]: Ready me."* » pour le tour (477.2.a) — l'effet actif `grant_ability`
    (schéma 1.73) l'adresse, l'offre la propose à l'objet désigné comme une capacité empruntée au texte du sort
    (`RiftboundActivations::grantedByEffects()`), l'item de Chain la relit dans la liste `granted`
    (`RiftboundActivation::$section`). Le doublement (432.1) était déjà lu.
  - **`Lightning Rush`** : « *You may choose a card from among them and draw it. Put the rest into your trash.* » — la prise
    du lot en deux nœuds frères (`#choisir-puis-piocher`), le reste au Trash (`PoolRest::Trash`, par `PlaceInZone`).
  - **`Rebuttal`** : « *with Energy cost no more than [4]* » relevé par la grammaire (206, CardAst 2.175 — l'aveu
    `unrecordedRestriction` disparaît) ; « *Otherwise, counter it* » — la branche d'une porte DÉCLINÉE
    (`CostGatedInstruction::$otherwise`, `EffectExecutor::performDeclinedGate()`, 383.3.a.3). Prendre le contrôle et refaire
    les choix (751-753) étaient lus (task-162).
- **T4 — la mesure** ([`#cpu-200`](#cpu-200)). **T5 — la documentation** (`0a60bf9b` pour l'ADR et les sections moteur),
  [le relevé de VEN restant](#releve-ven-200) pour la 201 et la 202.

<a id="ecarts-200"></a>
### Écarts au cadrage, nommés

1. **`Shadow Dash` (rang 148) était entrée** au relevé d'entrée (exécutable avec effet, `main` `23eee9e5`) : aucun code ici,
   et la paire `Shen Champion Deck` / Garen n'est pas remesurée (aucune carte de la task n'y bouge). Il restait **neuf**
   textes (dix-neuf impressions).
2. **`Curator of the Sands` (rang 145, ×3) garde son refus `unsupported_trigger: filter:none`.** La grammaire PERD le sujet
   « *a unit, gear, or activated ability with Energy cost [7] or more* » (`subject.filter: null`), et l'écrire demande trois
   pièces : le sujet à deux natures (une carte jouée bornée par son coût IMPRIMÉ, 206 ; une capacité activée bornée par son
   coût de BASE, 206.1) dans la grammaire ; un fait `ability_activated` qui porte le coût de base de la capacité (une valeur
   d'`EventFact`, donc un schéma d'état — le registre du tour sérialise les faits) ; un filtre d'écoute qui lit l'un ou
   l'autre selon le fait. Puis un coût optionnel en résolution (épuiser la source) et un Ready de runes. Une tranche à elle ;
   aucune liste ne joue la carte.
3. **`Shady Spectacles` (rang 137) garde son refus `unsupported_ability: static:choose`.** « *As this is attached to a unit,
   choose another friendly unit* » est un CHOIX posé au moment de l'attache (718) : il y faudrait un arrêt de plus
   (`SuspensionStage`, schéma d'état), la valeur mémorisée sur l'instance attachée (un champ d'état), puis la copie
   RÉVOCABLE (477.1.b, la copie de `CopyOf` dérivée tant que c'est attaché, jamais stockée) et une politique CPU. C'est le
   chantier de `Fallen Feline` / `The List` (un choix en résolution mémorisé sur l'instance) appliqué à l'attache ; aucune
   liste ne la joue. `Mirror Image` / `Deceiver` (reliquat d'UNL) ne sont donc pas relevées ici.
4. **T1, T2 et T3 en UN commit de code** (`b7195776`) : `RiftboundEffectCompiler`, `RiftboundActivation(s)` et les
   recensements de tests sont touchés par les trois tranches à la fois — l'écart n°4 de la task-199.
5. **Le schéma garde la clef `empowered`** (le booléen de la 441.1.a, que les vues et le JS servent) et AJOUTE
   `empowerments` au-delà de un, plutôt que de la remplacer comme la 1.58 a remplacé `buffed` : un payload 1.87 reste lu tel
   quel, aucune ligne de JS ne bouge. L'écran n'affiche donc pas le compte (remontée `plateau.md` `#un-compte-dempower-a-lecran`).
6. **« *three times* » se lit « au moins trois »** (`greater_than_or_equal`) : sous la borne de la carte (« *up to three
   times* ») c'est aussi le compte exact ; un accord sans borne n'existe pas au corpus.
7. **`Rogue Assassin` : la garde par le Turn Player est relue à chaque pas** (`EffectStep::withActiveWhile()`), ce qui ne
   vaut que parce que le Turn Player ne change pas pendant une résolution (306) ; la forme n'est ouverte qu'à `is_your_turn`.
   « *move … to base* » est un Move (420, 449) et non un Recall (455 du cadrage, 456 : « *Recalls are not Moves* »).
8. **`Rebuttal` n'a pas de partie scénarisée qui décline la porte** : la compilation (`otherwise` = `counter`) et la
   reprise de `PlayCard::declineResolutionCost()` sont tenues, l'exécution d'un `counter` est celle de la 165 ; une porte
   qui DÉSIGNE avec un « sinon » garde un refus (`cost_gated:resolution:designates:else`, zéro occupant).
9. **Les numéros relus, et ceux du cadrage corrigés.** Relus : 441.1.a, 441.1.b, 441.1.c, 441.1.c.1, 442.1, 827.1.c.1,
   828.1.b.1, 828.1.c, 364.3.a, 127.1, 304, 306, 308.1, 344.1, 420, 449, 455, 456, 432.1, 477.2.a, 413.1, 424.1, 124.1,
   206, 206.1, 383.3.a.3, 425.1, 751, 753, 753.2, 718, 829.1.b. **Corrigés** : la permission d'être Empowered plusieurs fois
   est la **441.1.c.1**, pas la 441.1.b (qui est l'interdiction qu'elle lève) ; « *move … to base* » est un Move (420),
   pas un Recall (455) ; 102, 162, 165, 171, 179, 181, 185, 186, 187, 190, 195, 196, 197, 198, 199 sont des numéros de TASK.
10. **Les paires CPU du cadrage, relevées sur les listes** (MainDeck) : `Ambessa Fox And Wolf` (`Kayle` ×3), `Renekton
    Nexus` (`Dominus` ×3), `Zed Champion Deck` et `Zed Lex 1` (`Zed, Master of Shadows`), `Jayce Aurora Blue 1` (`Jayce,
    Defender of Tomorrow`), `Kennen Draft` (`Lightning Rush` ×3) ; `Renekton Draft`, `Kennen Miracle Yt` et `Zed Look At The
    Moves` jouent les mêmes cartes et ne sont pas remesurées (une paire par carte).
11. **`make db-e2e` / `make js-e2e*` non joués** (consigne de la session : l'e2e se joue sur `main` au merge).

<a id="mesures"></a>
## Mesures

<a id="releve-200"></a>
### Le relevé d'entrée — `main` `23eee9e5`, avant toute ligne de code

`make effects-coverage` : **229 / 963 / 146** (4 exécutables par déclencheur inerte). `var/set-coverage.php` : OGN 84 /
269 / 0, OGS 9 / 15 / 0, RAD 7 / 43 / 98, SFD 45 / 243 / 0, UNL 49 / 225 / 14, **VEN 35 / 168 / 34**. Des dix textes du
cadrage, **`Shadow Dash` (148) est exécutable avec effet** ; les neuf autres sont refusés sous les noms du cadrage.

<a id="couverture-200"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avec effet | sans effet | refusées |
|---|---|---|---|
| avant (`23eee9e5`) | 229 | 963 | 146 |
| après | **232** | **974** | **132** |

| Set | avant | après |
|---|---|---|
| OGN | 84 / 269 / 0 | 84 / 269 / 0 |
| OGS | 9 / 15 / 0 | 9 / 15 / 0 |
| RAD | 7 / 43 / 98 | 7 / 43 / 98 (non touché) |
| SFD | 45 / 243 / 0 | 45 / 243 / 0 |
| UNL | 49 / 225 / 14 | 49 / 225 / 14 |
| VEN | 35 / 168 / 34 | **38 / 179 / 20** |

Comparaison carte à carte des deux `var/set-coverage.json` : **14 lignes changent, toutes VEN, toutes entrantes** — avec
effet `Dominus`, `Lightning Rush`, `Rebuttal` ; sans effet de résolution `Kayle, Justified` ×2, `Defender of Tomorrow` ×3,
`Master of Shadows` ×3, `Rogue Assassin` ×3. Artefacts CardAst : **3 diffèrent** au-delà du numéro de schéma (ADR 0126 :
`ven-134-166`, `ven-185-166`, `ven-152-166`) ; `report-unresolved` 83 (inchangé), `report-unparsed` identique (22 cartes,
22 nœuds), `SILENT_DISCARD` `chooseObjectQualifier` 1 carte (`Rebuttal` en sort).

<a id="cpu-200"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Après » sur le code de `b7195776`, « avant » REJOUÉ dans le worktree sur le code de `23eee9e5` (`git checkout 23eee9e5 --
src/Plugin/Riftbound/Game src/Plugin/Riftbound/Service src/Plugin/Riftbound/Ast src/Plugin/Riftbound/Resources/Schema`,
artefacts et index régénérés, `cache:clear --no-debug`, 229 / 963 / 146 relu, puis `git checkout HEAD -- …`, régénérés,
232 / 974 / 132 relu), tout commité, base de dev de la stack du worktree. Les graines déplacées sont celles dont le gagnant,
le nombre de décisions ou le nombre de snapshots diffère ; les gestes relus dans `session_decisions` des parties « après »
(siège 0, `accepted`).

| Paire (contre Garen Proving Grounds) | avant (V / D, pas, cartes jouées) | après | Graines déplacées | Ce qui l'explique |
|---|---|---|---|---|
| Lux Proving Grounds | 12-18, 21 614, 1 284 (la référence) | **12-18, 21 614, 1 284** | aucune — série `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` identique | aucune carte de la task |
| Ambessa Fox And Wolf | 10-20, 18 869, 920 | **19-11, 19 500, 950** | 26 : 1-5, 7-14, 16, 18-29 | `Kayle` jouée aux 26 (42 fois), Empowered 38 fois (le compte sous la permission) |
| Renekton Nexus | 1-29, 15 170, 796 | **2-28, 15 951, 825** | 21 : 1-3, 5, 7-9, 11, 13, 14, 16, 19-26, 28, 29 | `Dominus` jouée aux 21 (30 fois), son activée accordée utilisée 57 fois |
| Kennen Draft | 4-26, 19 019, 1 103 | **4-26, 20 084, 1 186** | 25 : 1-10, 12-16, 18, 20, 21, 23-26, 28-30 | `Lightning Rush` jouée aux 25 (88 fois) |
| Zed Champion Deck | 7-23, 17 009, 980 | **7-23, 17 038, 981** | 1 : 4 | l'activée de `Master of Shadows` (Disempower + [E]) utilisée une fois, à la graine 4 |
| Zed Lex 1 | 7-23, 19 800, 1 085 | **7-23, 19 800, 1 085** | aucune | `Master of Shadows` jamais Empowered par un Bannissement à soi, donc jamais activée |
| Jayce Aurora Blue 1 | 22-8, 27 036, 1 304 | **22-8, 27 036, 1 304** | aucune | `Defender of Tomorrow` : ses deux capacités IMPRIMÉES (Empower, 21 fois ; « *Ready a gear* », 54 fois) étaient déjà offertes avant — l'offre lit les activées d'une carte refusée qu'elle sait faire ; l'activée sous `[Empowered]` n'a jamais été jouée |

**Toute graine déplacée a joué une carte de la task** (73 sur 73, aucune exception). Séries de demi-tours « avant » /
« après » : dans `var/measure-before/` et `var/measure-after/` du worktree (non suivis). **0 gel sur 210 parties retenues**
(« Terminées 30/30 » et « sans gagnant : 0 » partout).

<a id="gardes-200"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 263 tests, OK** (3 notices PHPUnit, les mêmes qu'à la base) — 4 254 à l'entrée, +9 (`VendettaRanksOneHundredThirtyFourToOneHundredFiftySixTest`) ; recensements tenus (`RiftboundPlayableCardsTest` : +3 / +5 dans les deux listes, `Dominus` parmi les sorts ciblants, 10 → 9 lignes « *you may* », le témoin de cascade devient `Decree of Focus` ; `RiftboundEmpoweredAbilityTest` : 45 → 43 Dependent Abilities, l'activée sous l'enveloppe hors des accords ; `RiftboundPassiveAbilityTest` : 14/15 → 12/17 ; `RiftboundPassiveGrantTest` : le dernier droit sans lecteur est lu, avec sa borne ; `RiftboundActivationWindowsTest` : +6 ; `RiftboundUseRestrictionTest` : +9) |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check` | vert (4 263) |
| `make js-check` / `make js-test` | verts ; aucun JS touché |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make adr-index` | verts ; `MOTEUR_INDEX` régénéré, l'index des ADR à 127 (ADR 0126) |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |
| `make db-e2e` + `make js-e2e*` | **non joués** (l'e2e se joue sur `main` au merge) |
| `riftbound:playbook:derive` | 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne à dériver — aucun playbook ne bouge |

Rejouer : `make effects-coverage`, `docker compose exec -T php php var/set-coverage.php`, puis pour chaque paire
`riftbound:game:measure --no-debug --deck1=… --deck2="Garen Proving Grounds" --runs=30` (`-d memory_limit=2G`) sur la
base de dev (`make db`, `cache:clear --no-debug`).

<a id="releve-ven-200"></a>
## Le relevé de VEN restant — ce sur quoi la 201 et la 202 se cadrent (`main` + task-200)

Le rang 22 (`Endless Riches`) a sa task dédiée (la 202, task-194 `#endless-riches-194`) ; `Crumbling Sands` (39) et `Decree
of Focus` (40) attendent chacune une tranche avec sa grammaire (task-195) ; `Mel` (69) une tranche moteur (task-196, écart
n°3 de la 199) ; `Wild Claw` (89) et `Stargazer` (98) une tranche de grammaire chacune (task-197) ; `Fallen Feline` (132) la
task du NOM (task-199, écart n°2) ; `Shady Spectacles` (137) et `Curator of the Sands` (145) leurs tranches nommées ici
(écarts n°2 et 3). Restent les battlefields (157-166).

**20 impressions VEN refusées (17 noms)**, par motif : `unsupported_ability` 10, `unsupported_node` 3, `unsupported_trigger` 3,
`targeting_effect` 3, `unsupported_field` 1.

Par tranche de rang : 1–50 : 3, 51–100 : 4, 101–150 : 3, 151–200 : 10.

| Rang | Carte | Refus | Détail | Texte |
|---|---|---|---|---|
| 22 | `ven-022-166` Endless Riches | `targeting_effect` | `banish:determiner:all` | When you play this, banish your hand and trash, then [Burn 7]. Skip your Draw Phase. You may play cards from your trash. If a card would go to your trash from a… |
| 39 | `ven-039-166` Crumbling Sands | `unsupported_node` | `conditional:event_occurred:card_played` | [Reaction] (Play any time, even before spells and abilities resolve.) Counter a spell if an opponent has played another spell this turn. |
| 40 | `ven-040-166` Decree of Focus | `targeting_effect` | `choose:unrecorded_restriction` | [Reaction] (Play any time, even before spells and abilities resolve.) Choose a friendly unit that's in combat with an enemy Fury (:rb_rune_fury:) unit or that's… |
| 69 | `ven-069-166` Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` | When you play me, draw 1. [Empower] :rb_energy_3: (:rb_energy_3:: Empower me. Use only if not Empowered.) [Empowered][>] Your spells and abilities can't be coun… |
| 69 | `ven-069a-166` Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` | When you play me, draw 1. [Empower] :rb_energy_3: [Empowered][>] Your spells and abilities can't be countered. If a spell or ability you control would give -:rb… |
| 89 | `ven-089-166` Wild Claw | `targeting_effect` | `empower:determiner:self` | Look at the top 5 cards of your Main Deck. You may banish a unit or gear from among them and play it, reducing its Energy cost by :rb_energy_5:. Recycle the res… |
| 98 | `ven-098-166` Stargazer | `unsupported_ability` | `static:cost_modifier:filter:hasKeywordIds` | Spells with [Flow] you play from your trash cost :rb_energy_2: less, to a minimum of :rb_energy_1:. |
| 132 | `ven-132-166` Fallen Feline | `unsupported_node` | `name_tag` | When you play me, name a spell. While I'm at a battlefield, opponents can't play spells with that name. |
| 137 | `ven-137-166` Shady Spectacles | `unsupported_ability` | `static:choose` | [Equip] :rb_energy_1::rb_rune_order: (:rb_energy_1::rb_rune_order:: Attach this to a unit you control.) As this is attached to a unit, choose another friendly u… |
| 145 | `ven-145-166` Curator of the Sands | `unsupported_trigger` | `filter:none` | When you play a unit, gear, or activated ability with Energy cost :rb_energy_7: or more, you may exhaust me to ready up to 2 runes. |
| 157 | `ven-157-166` Dragon Roost | `unsupported_ability` | `additional_cost:applies_to_other` | Any player may pay :rb_rune_rainbow::rb_rune_rainbow: as an additional cost to play a Dragon. If they do, they play it to this battlefield. |
| 158 | `ven-158-166` Heisho, Shell of the World | `unsupported_ability` | `static:operation:ignore_keyword` | Players ignore [Deflect] while paying for spells and abilities choosing something here. |
| 160 | `ven-160-166` Mystic Vortex | `unsupported_ability` | `static:cost_modifier:filter:hasKeywordIds` | During showdowns here, cards with [Reaction] cost :rb_rune_rainbow: more to play. (Hidden cards have [Reaction].) |
| 161 | `ven-161-166` Piltovan Forge | `unsupported_ability` | `static:cost_modifier:appliesTo:ability_activation_cost` | While you control this battlefield, the first friendly gear activated ability played each turn costs :rb_energy_1: less. |
| 162 | `ven-162-166` Protective Sands | `unsupported_node` | `conditional:branch:cost_gated:suspends` | When you conquer here, if you control 4 or fewer runes, you may pay :rb_energy_1: to draw 1. |
| 163 | `ven-163-166` Risen Altar | `unsupported_ability` | `static:cost_modifier:appliesTo:ability_activation_cost` | [Empower] costs of your units here cost :rb_energy_1: or :rb_rune_rainbow: less. |
| 164 | `ven-164-166` Sandswept Tomb | `unsupported_ability` | `static:cost_modifier:filter:targetsFilter` | Each spell that chooses one or more units here that are friendly to it costs :rb_rune_rainbow: less. |
| 166 | `ven-166-166` Threshold of the Gray | `unsupported_field` | `add_resource.source` | When combat starts here, the attacker and defender each [Add] :rb_energy_1:. |
| 192 | `ven-192-166` Curator of the Sands | `unsupported_trigger` | `filter:none` | When you play a unit, gear, or activated ability with Energy cost :rb_energy_7: or more, you may exhaust me to ready up to 2 runes. |
| 192 | `ven-192-star-166` Curator of the Sands | `unsupported_trigger` | `filter:none` | When you play a unit, gear, or activated ability with Energy cost :rb_energy_7: or more, you may exhaust me to ready up to 2 runes. |

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/13-permissions.md` — `#plusieurs-empowerments`.
- `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md` — `#une-activee-sous-lenveloppe`.
- `src/Plugin/Riftbound/.agent/moteur/10-ciblage.md` — `#en-showdown`.
- `src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md` — `#que-tu-possedes`.
- `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md` — `#le-reste-au-trash`.
- `src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md` — `#sinon`.
- `src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md` — `#accordee-par-un-effet` ; `MOTEUR_INDEX.md` régénéré.
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.88** de la table des versions d'état (ADR 0126).
- `src/Plugin/Riftbound/.agent/plateau.md` — `#un-compte-dempower-a-lecran` (l'écran n'affiche pas le compte d'Empower).
  `.agent/mesures.md`, `docs/adr/README.md` et `docs/rules-citations.md` régénérés.
