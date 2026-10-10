# Task 218 — Le reliquat de RAD (1/3) : ce qu'un pas note pour plus tard

**Cadrée le 2026-10-10**, sur le cadrage d'entrée que la 215 a publié
([`#entree-reliquat`](task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md#entree-reliquat),
`main` `4131bf36` : 257 / 1057 / 53, **RAD 24 · 100 · 53**, les cinq Sets publiés à 0 refusée). Première des **trois
tasks de reliquat de Radiance**, regroupées par mécanique et non par rang (la décision Raulnet du 2026-10-06, celle des
191 → 193 pour UNL) ; part au merge de la 215. Numérotation **RUP5** partout (relue au `grep -nE "^NNN\."`). Règles
inchangées : code générique (écrit pour X), relevé d'entrée refait au lancement, une carte qui n'entre pas garde un
refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de JS, `riftbound:playbook:derive` rejoué en T5. Les
30 noms à mot-clef neuf (38 impressions) restent à la 217 ; aucun n'entre ici.

Le reliquat de RAD compte 11 noms, 15 impressions
([`#reliquat-215`](task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md#reliquat-215)),
en six groupes. Les trois tasks :

| Task | Groupes de la 215 | Cartes (impressions) | Ce qui les réunit |
|---|---|---|---|
| **218** | 2 et 3 | `Last Caress` (1), `Boy Who Shattered Time` (2), `Transpositionist` (1), `Chronobreak` (1), `Zero Point Inflection` (1) | **un pas note quelque chose qu'un pas ou un fait ultérieur lit** : une permission ou une remise retardée sur la prochaine unité jouée, une Might notée au départ, un X décidé au paiement, la taille d'un acte |
| 219 | 1 et 4 | `Orianna` (2), `Starry-Eyed Songstress` (2), `Blade of the Exile` (1), `Mechanical Bandit` (1) — et `Dragon Roost` (VEN 157) | **l'offre** : une seconde forme à prix choisi, un lot par joueur |
| 220 | 5 et 6 | `Lady of Clockwork` (2), `Neeko, Blending In` (1) | **un type ou une légende posés par un effet** ; Neeko sous son ⚖️ (le format des listes, 103.1) |

Cette task prend les deux groupes que la 215 donne comme les plus courts (groupe 2) et les plus proches d'un site
déjà écrit (groupe 3) : `Last Caress` réemploie la lecture à l'offre d'une retardée « *prochaine unité* » que
`Firelights' Hideout` vient d'écrire ; `Boy Who Shattered Time` la remise retardée de `Raging Firebrand` ;
`Transpositionist` la Might notée de `StepBinding::notedMight()`. La raison et le coût de chaque carte sont ceux que la
task qui l'a laissée a nommés ; ils sont **relus** ici, pas réécrits.

## Le fait — RELEVÉ (main `4131bf36` ; à refaire au lancement)

| Carte | Rang | Refus | Laissée par | Coût nommé |
|---|---|---|---|---|
| Last Caress | 154 | `unsupported_node` · `unresolved` (deux phrases) | [214, écart n°4](task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md#ecarts-214) | une passive retardée de PLACEMENT (391.4) lue par `PlayPermissions`, consommée au jeu, face cachée comprise (811) ; « *When you play it, [Buff] it* » = la retardée de `Rally the Troops` |
| Boy Who Shattered Time ×2 | 139, 168 | `unsupported_node` · `delayed:applied:unresolved` | [213, écart n°2](task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md#ecarts-213) | la remise retardée de `Raging Firebrand` posée par une ACTIVÉE ; une déclenchée ACCORDÉE à l'objet d'une retardée (`grant_ability:in_ability`) |
| Transpositionist | 115 | `unparsed_context` · `optional:play` | [213, écart n°3](task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md#ecarts-213) | une quatrième forme de `MightBound` (la Might NOTÉE au départ, 711) ; la grammaire de « *with less Might than that unit had* » |
| Chronobreak | 140 | `unsupported_node` · `unresolved` | [213, écart n°1](task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md#ecarts-213) | un coût additionnel à montant LIBRE (204.2) porté par l'item ; un Banish de X unités ; un `ForEach` ordonné dont chaque tour joue par le propriétaire (412.1, 420) |
| Zero Point Inflection | 69 | `trigger_subject_unknown` · `unrecorded/any` | [211, écart n°2](task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md#ecarts-211) | la taille de l'ACTE de pioche sur le cri ; « *other cards* » hors de l'acte (383.2.a.1) ; l'adversaire choisi qui marque (194.1.c) |

Cinq textes, six impressions. Aucune liste de référence n'en joue une (le relevé de la 215 : `grep -l` vide sur les
listes et les scénarios e2e) — à confirmer au lancement ; les paires CPU sont attendues identiques.

## 1. Les retardées sur la prochaine unité jouée (groupe 2) — 391.2, 391.4, 811.1.d, 366.2, 427

**Une forme, deux cartes, et le site écrit par la 215** : « *the next unit you play this turn …* » est une entrée
retardée (`DelayedInstruction`, `#un-accelerate-retarde` dans
[`07-etat-dentree-replacement-retardees.md`](../../src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md#un-accelerate-retarde))
lue à l'OFFRE et consommée par la première unité jouée. `Firelights' Hideout` y porte un accord de mot-clef
(`$grantsAccelerate`) ; ici la charge utile change, la lecture ne change pas.

- **Last Caress** (rad-154) — « *The next unit you play this turn (even from face down) can be played to any
  battlefield. When you play it, [Buff] it.* » (391.4, 811.1.d, 427). Deux moitiés : (a) une **permission de
  placement** retardée — un droit de `GrantedPermission` de plus (« *play to any battlefield* », le voisin de
  `PlayToOpenBattlefield` et `PlayToOccupiedEnemyBattlefield`) que `PlayPermissions::permissionsFor()` lit depuis les
  entrées retardées du siège, pas seulement depuis les passives du Board, et que le jeu CONSOMME (la première unité,
  d'où qu'elle vienne — 811.1.d : jouée depuis la Facedown Zone, elle garde ce droit, qui lève la borne « *restricted to
  the battlefield where it was hidden* ») ; (b) « *When you play it, [Buff] it* » — la retardée de `Rally the Troops`
  (`DelayedAbilityShape`), bornée à CETTE unité et non à toute unité amie jouée ce tour : l'objet de la retardée est
  l'unité qui a consommé (a). Écrire pour X : une entrée retardée « *the next unit you play this turn* » dont la charge
  utile est une permission, un mot-clef (215) ou une remise (ci-dessous), et dont l'objet, une fois consommé, peut
  porter une seconde clause.
- **Boy Who Shattered Time** (rad-139, rad-168) — « *Disempower me, [exhaust]: Reduce the cost of the next unit you
  play this turn by [2][rune] and give it "Kill me at end of turn."* » (377, 391.2, 356.4, 429). Une ACTIVÉE (le coût
  « *Disempower me* » : relever ce que l'offre sait de Disempower comme coût — `[Empower]` est lu depuis la 199) qui
  pose deux retardées sur le même objet : la **remise** de `Raging Firebrand` (déjà lue, mais posée par un sort ;
  ici par une capacité — `DelayedAbilityShape` doit accepter l'adresse d'une capacité comme source), puis une
  **déclenchée accordée** à l'unité jouée (« *Kill me at end of turn* », 391.2 : une retardée de fin de tour). Le refus
  `grant_ability:in_ability` dit que l'adresse d'une capacité accordée est aujourd'hui le rang d'un pas de SORT ; écrire
  l'adresse pour X (sort ou capacité, `RiftboundEffectCompiler` ligne du refus), et l'accord se recompile depuis
  l'entrée retardée au moment où l'unité est jouée. La grammaire : « *and give it "…"* » coupé comme un délai (le
  `delayed:applied` du refus) — relire l'artefact, c'est une citation (CardAst 2.185 si la phrase citée demande un
  nœud).

**Ce que le groupe laisse à la 219** : rien ; mais la lecture à l'offre d'une retardée « *prochaine unité* » doit
rester UNE, à trois charges utiles (mot-clef, permission, remise) — si la 215 en a écrit une forme spéciale pour
Accelerate, la généraliser ici plutôt que d'en écrire une seconde.

## 2. Un nombre noté au départ (groupe 3) — 711, 204.2, 204.2.a, 355.16, 412.1, 414.1, 383.2.a.1, 194.1.c

Trois cartes dont le refus est **le même manque** : une valeur connue à un instant que le pas qui la lit a perdue.

- **Transpositionist** (rad-115) — « *[Chaos], [exhaust]: Return a friendly unit to its owner's hand. You may play a
  unit with less Might than that unit had, ignoring its cost.* » (711, 420). La Might de l'unité rendue est NOTÉE au
  départ du rang 1 (`ChainItem::notedMight()` / `StepBinding::notedMight()`, la 186 l'a écrit pour Death from Below) ;
  le rang 2 joue depuis la main une unité dont la **Might imprimée** (711 : hors du Board, la Might imprimée) est
  strictement inférieure — une quatrième forme de `MightBound` (`#trois-bornes`), bornée par une valeur notée et non
  par une cible ou une stat du Board. La grammaire : « *with less Might than that unit had* » sur un `play` optionnel
  (`optional:play`) — le « *had* » dit la note. « *ignoring its cost* » existe (Chronobreak le partage).
- **Chronobreak** (rad-140) — « *As an additional cost to play this, pay any amount of Power. Banish that many units
  you control, then for each, its owner plays that unit back to the same location or to their base, ignoring its cost.
  (You choose the order.)* » (204.2, 204.2.a, 355.16, 428, 412.1, 420). Quatre morceaux : (a) un coût additionnel à
  **montant libre** — X choisi au paiement (le contraire de `CardAdditionalCost`, qui porte un coût fixé par le texte)
  et **porté par l'item** sur la Chain (un payload neuf : **schéma 1.98**), la 355.16 interdisant un X qui rendrait
  le Banish impossible ; (b) `Banish` de X unités désignées à la résolution (428) ; (c) un `ForEachInstruction`
  ORDONNÉ par le contrôleur (« *You choose the order* ») ; (d) chaque tour joue l'unité depuis le Bannissement par
  son **propriétaire** (412.1 : la responsabilité du geste ; 420 : jouer, « *ignoring its cost* »), avec un choix de
  destination (même lieu ou Base) — `CardInstance::$playableFromBanishmentBy` (212) est le site. Le CPU : X dans
  `Game/Decision/` (ADR 0065) — un aveu nommé suffit (`X = 0` ou le plus grand payable), jamais une stratégie.
- **Zero Point Inflection** (rad-069) — « *When you play a card, draw 2. When you draw 1 or more cards with 9 or more
  other cards in your hand, discard your hand, kill this, and choose an opponent. They score 1 point.* » (414.1,
  383.2.a.1, 423, 429, 194.1.c). Trois manques relevés par la 211 : (a) la pioche crie par CARTE (`GameEvent::Draw`,
  `#un-cri-par-carte`) et « *1 or more cards* » est un fait par ACTE — porter **la taille de l'acte** sur le cri
  (**schéma 1.98** si le fait est persisté, sinon un `EventFact` dérivé comme `At`), et ne partir qu'une fois par
  acte ; (b) « *other cards* » (383.2.a.1 : la condition fait partie du déclencheur) se compte hors des cartes de cet
  acte ; (c) la grammaire perd « *and choose an opponent* » et lie « *They score* » au pioché — `gain_point` (211) sur
  l'adversaire choisi par le contrôleur (une question de joueur, le site de `Cull the Weak` / 412.1 si un choix de
  joueur existe déjà, sinon à écrire). L'ordre des trois instructions est le texte : défausse, Kill de la source,
  choix et point.

## Ce qui existe (fichiers)

- `DelayedInstruction` (`$grantsAccelerate`, `$applies`, 215), `DelayedAbilityShape` (`Raging Firebrand`,
  `Rally the Troops`), `CostResolver` (805.1.b : la lecture à l'offre) ;
- `GrantedPermission` (dix droits), `PlayPermissions` (`#un-seul-lecteur`, `#deux-origines`, `#trois-predicats`),
  `RiftboundPlayableCards`, `UnplayableReason` ;
- `MightBound` (`#trois-bornes`, `#un-referent-absent`), `MightBoundShape`, `SubjectNotedMightIs`,
  `ChainItem::notedMight()`, `StepBinding::notedMight()` ;
- `CardAdditionalCost`, `ActivationCosts`, `ForEachInstruction` (ordonné ?), `CardInstance::$playableFromBanishmentBy`
  (212), `Banish` ;
- `GameEvent::Draw` (`#un-cri-par-carte`), `EventFact` (`At`, `BaseEnergyCost`, `was_uncontrolled`), `gain_point` ;
- `RiftboundEffectCompiler` : le refus `grant_ability:in_ability` et l'adresse d'une capacité accordée.

## Tranches

- **T0** — le relevé d'entrée ; Lux / Garen « avant » graine par graine (worktree de base détaché) ; les listes et
  scénarios qui portent l'une des six impressions.
- **T1** — les retardées sur la prochaine unité jouée : Last Caress, Boy Who Shattered Time (n°1) — la lecture à
  l'offre UNE, trois charges utiles.
- **T2** — Transpositionist, puis Chronobreak (n°2) — la Might notée, le X porté par l'item (1.98), le `ForEach` ordonné
  par le propriétaire.
- **T3** — Zero Point Inflection (n°2) — la taille de l'acte, « *other cards* », l'adversaire choisi.
- **T4** — la mesure : couverture globale ET par Set ; Lux / Garen (**identique attendu**) ; 0 gel ; `make db-e2e` ;
  pas de `js-e2e`.
- **T5** — la documentation : Livrée (écarts nommés), Mesures, Journal des .agent, `riftbound:playbook:derive` ; le
  reliquat à jour (ce qui reste pour la 219 et la 220, avec les coûts relus) ; ligne 1.98 de `database.md` si le schéma
  monte.

## Sortie attendue

−5 textes RAD (6 impressions) : **RAD 24 · 100 · 53 → ~27 · 103 · 47** si tout entre (Last Caress, Chronobreak et
Transpositionist sont des sorts ou activées « avec effet » ; Boy ×2 et ZPI ont un effet). Schéma d'état **1.98** (le X
d'un coût libre sur l'item ; la taille d'un acte de pioche sur le fait, si persistée) — un ADR (**0143**) ; CardAst
**2.185** si la grammaire gagne une forme (courant 2.184). Aucun ⚖️ : chaque carte suit une règle lue. Une carte dont un
morceau coûte plus que la task reste au reliquat avec son refus nommé et son coût relu pour la 219 ou la 220.
