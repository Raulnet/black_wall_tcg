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

<a id="livree-218"></a>
## Livrée (2026-10-10)

**Quatre textes sur cinq entrent — cinq impressions sur six** : RAD **24 · 100 · 53 → 25 · 104 · 48**, couverture globale
257 / 1 057 / 53 → **258 / 1 061 / 48**, les cinq autres Sets toujours à 0 refusée. `Chronobreak` garde son refus nommé
([écart n°1](#ecarts-218)). **Schéma d'état 1.98** (la clef de fait `act_size`), **CardAst 2.185**,
[ADR 0143](../adr/0143-schema-1-98-et-cardast-2-185-ce-qu-un-pas-note-pour-plus-tard.md). Zéro ligne de JS.

| Carte | Ce qui l'a fait entrer |
|---|---|
| `Last Caress` rad-154-167 | `GrantedPermission::PlayToAnyBattlefield` porté par une entrée retardée (`DelayedInstruction::$grantsPermission`, 355.2.b / 391.4), lu par `PlayPermissions` `#trois-origines` et consommé au jeu ; `$evenFromFacedown` lève la Location forcée de la 811.1.d.1 (`liftsFacedownLocation()`, lu par l'offre et par `PlayCard`) ; « *When you play it, [Buff] it* » est une seconde retardée `first` sur la même population, la forme de `Nami, Headstrong` |
| `Boy Who Shattered Time` rad-139-167, rad-168-167 | « *Reduce the cost of the next unit … by [2][A]* » est la remise retardée de `Raging Firebrand` (356.4) ; « *and give it "Kill me at end of turn."* » une retardée `first` qui ACCORDE la déclenchée (479.3.a) — l'effet retardé porte le rang de son inscription (`EffectAddress::$delayedStep`) et l'accord s'adresse par un entier (`GrantedAbilityIndex` `#deux-adresses`) ; « *at end of turn* » sans propriétaire est la fin de chaque tour (317.1, `each_player` lu `any_player` comme pour la Beginning Phase) |
| `Transpositionist` rad-115-167 | « *with less Might than that unit had* » est la comparaison de `Public Execution` ; sur une carte en ZONE elle devient la quatrième forme de `MightBound` (`$ofNotedStep`, `#la-might-notee`) : la Might imprimée de la candidate (711) contre celle que l'objet rendu avait, notée avant son départ (`EffectExecutor` `#la-might-notee-avant-le-depart`) |
| `Zero Point Inflection` rad-069-167 | la pioche crie toujours par carte, et le DERNIER cri d'un acte porte sa taille (`EventFact::ActSize`, 414.1, schéma 1.98) ; la restriction de sujet `act` devient `DrawActOfAtLeast`, « *9 or more OTHER cards* » une `HandSizeIs` comptée hors de l'acte (383.2.a.1), toutes deux sur l'oreille ; « *, and choose an opponent* » redevient la phrase que la carte aurait pu imprimer (`splitTrailingChoose()`), donc « *They score 1 point* » vise l'adversaire choisi (194.1.c) |

**La lecture « *la prochaine carte jouée* » est UNE** (`Game/Delayed/NextPlayedCard`) : `CostResolver` y lit l'`[Accelerate]`
et le `[Repeat]` accordés, `PlayPermissions` le droit de Location, et la consommation au jeu les retire par le même balayage.

<a id="ecarts-218"></a>
### Écarts au cadrage, nommés

1. **`Chronobreak` n'entre pas** — refus inchangé `unsupported_node` · `unresolved` (« *pay any amount of Power* » n'est
   pas lu comme un coût additionnel). Son coût, relu : (a) un coût additionnel à montant LIBRE (204.2) décidé à l'étape 2 et
   payé à l'étape 4, porté par l'item — la porte « *pay any amount* » n'existe qu'en RÉSOLUTION (`RiftboundEffectCompiler`
   `#pay-any-amount`, `CostGatedInstruction::$chosenAmount`), et la payer là ferait d'un sort contré un sort gratuit ;
   (b) « *Banish that many units you control* » : une désignation dont le compte EST ce X (355.16 borne le X par ce qui
   est bannissable) ; (c) un `ForEachInstruction` ORDONNÉ par le contrôleur ; (d) un jeu par le PROPRIÉTAIRE (412.1,
   `LimitedPlay::$byOwner`) vers DEUX destinations au choix — `LimitedPlayDestination::BoundOrigin` (« *the same
   location* ») ou sa Base. Quatre morceaux dont deux écrivent l'état, et un aveu CPU pour X. **Au reliquat, pour la 219**
   — son X est une forme de l'OFFRE, le thème de cette task-là.
2. **Le schéma 1.98 ne porte que `act_size`** (le cadrage annonçait aussi le X de Chronobreak, qui n'entre pas). La
   permission retardée se recompile depuis l'adresse de l'entrée ; l'accord depuis une retardée tient dans un ENTIER
   (`GrantedAbilityIndex`), si bien qu'`ActiveEffect` et l'adresse d'un item gardent leur forme.
3. **« *When you play it, [Buff] it* » n'est pas lié à l'unité qui a consommé le droit** : c'est une seconde retardée `first`
   sur la même population, qui part au premier `card_played` d'une unité amie. Les deux désignent la même unité tant
   qu'elle est JOUÉE par `PlayCard` (le droit se consomme au paiement) ; une unité « *played* » sans paiement (un jeton créé
   par effet) ferait partir le Buff en laissant le droit. Aucune carte du corpus ne joue un jeton entre les deux.
4. **« *Kill me at end of turn* » est accordée sans durée** (le texte n'en écrit pas) et part à l'Ending Step de CHAQUE tour
   (317.1) : une unité qui survivrait à la première mourrait à la suivante. L'accord est porté comme celui de `Relentless
   Pursuit`, relu par le détecteur ; la retardée qui l'accorde est consommée par la première unité amie jouée.
5. **La main de `Zero Point Inflection` se compte à la DÉTECTION** et non à l'instant du dernier cri (383.2.a.1) : une carte
   défaussée ou jouée entre la fin de l'acte et la détection change le compte. Les cris d'un acte partent désormais une fois
   l'acte fini — rien ne détecte entre deux cris, donc aucun écouteur ne lit autre chose.
6. **`Zero Point Inflection` sort de la liste des cartes qui marquent** (`RiftboundRecursionProfilerTest`, KPI 26) : son
   point allait au joueur du fait (`event_param`), lu `symmetric` ; il va désormais à l'adversaire CHOISI
   (`target_binding`), le cas de `Draven, Audacious` — une correction de signe, pas une perte. `kpi-board.md` ne la citait
   pas.
7. **Une perte TROUVÉE et non réparée** : `AstAssembler` reconstruit les `filters` d'un déclencheur sans lire ceux que
   `TriggerClauseParser` a posés, donc « *When my Might becomes 10 or more* » (`Renekton, Brute` ven-092-166, ven-092a-166,
   ven-177-166) perd son seuil dans l'artefact. Le rendre fait refuser les trois (`unsupported_trigger` ·
   `filters:comparison`) : hors périmètre, nommé pour une task VEN. Les filtres de l'acte voyagent sous leur propre clef
   (`_actFilters`), si bien que le diff de corpus est les cinq artefacts visés, rien d'autre.
8. **« *had* » n'a pas de champ** : la note est lue pour toute carte en ZONE comparée à un objet désigné (`$ofNotedStep`),
   la stance de `Death from Below` (le « *had* » implicite de la 186). La note est prise avant le pas, qu'il fasse partir
   l'objet ou non.
9. **Trois numéros du cadrage sont relus autrement.** « *391.2* » pour « *Kill me at end of turn* » : la capacité accordée
   n'est pas retardée — c'est une déclenchée de l'unité (479.3.a) dont le moment est la 317.1 ; la retardée de la 391.2 est
   l'ACCORD. « *366.2* » pour la remise de Boy : c'est la 356.4 (366.2 dit qu'une passive PEUT altérer un coût).
   « *355.16* » et « *204.2.a* » ne sont pas exercés (Chronobreak). Relus : 194.1.c, 204.2, 317.1, 355.2.b, 355.9.a, 356.4,
   383.2.a.1, 391.2, 391.4, 412.1, 414.1, 420, 427, 429, 479.3.a, 711, 808.1.d.3, 811.1.d.1.
10. **Le « avant » CPU est mesuré sur le worktree à `43f8cda0`**, avant tout changement de code, et non sur un worktree de
    base détaché : le même code, une copie de moins.
11. **Les témoins changent** : `RiftboundPlayableCardsTest` (+3 aux deux listes ; la somme du « *you may* » nu 1 → 0),
    `RiftboundUseRestrictionTest` (+`Boy` ×2), `RadianceRanks111To144Test` et `RadianceRanks145To181Test` (les quatre
    sortent des refus attendus), `TriggerSubjectTest` (la restriction `act` au vocabulaire ; ZPI n'est plus `unrecorded`),
    `RiftboundRecursionProfilerTest` (n°6).
12. **Aucune liste de référence ni aucun plateau pré-monté ne joue l'une des six impressions** (`grep` vide sur
    `Resources/Decks/*.txt` et `tests/js/e2e/scenarios/`) : Lux / Garen identique graine par graine.

<a id="mesures"></a>
## Mesures

<a id="releve-dentree-218"></a>
### Le relevé d'entrée (main `43f8cda0`)

Couverture 257 / 1 057 / 53 ; RAD 24 · 100 · 53 ; cinq Sets à zéro refusée ; `make ast-report` 36 diagnostics / 7
`_unparsedContext` ; `report-gaps` 49 cas. Les six impressions avaient le refus que le tableau du fait leur donne, mot pour
mot.

<a id="couverture-218"></a>
### La couverture — `riftbound:effects:coverage` et `var/set-coverage.php`

| | avant | après |
|---|---|---|
| Global (avec effet / sans effet / refusées) | 257 / 1 057 / 53 | **258 / 1 061 / 48** |
| RAD | 24 · 100 · 53 | **25 · 104 · 48** |
| OGN · OGS · SFD · UNL · VEN | 0 refusée | **0 refusée** (inchangés : 84·269, 9·15, 45·243, 54·234, 41·196) |

| Carte | avant | après |
|---|---|---|
| `Zero Point Inflection` rad-069-167 | refusée — `trigger_subject_unknown` · `unrecorded/any` | sans effet (une capacité) |
| `Transpositionist` rad-115-167 | refusée — `unparsed_context` · `optional:play` | sans effet (une activée) |
| `Boy Who Shattered Time` rad-139-167, rad-168-167 | refusées — `unsupported_node` · `delayed:applied:unresolved` | sans effet (une légende) |
| `Last Caress` rad-154-167 | refusée — `unsupported_node` · `unresolved` | **avec effet** |
| `Chronobreak` rad-140-167 | refusée — `unsupported_node` · `unresolved` | inchangée |

Rien d'autre ne bouge. Les motifs : `trigger_subject_unknown` 1 → 0, `unparsed_context` 2 → 1, `unsupported_node` 13 → 10.

<a id="ast-218"></a>
### La grammaire — `make ast-report` et le diff de corpus

`report-unresolved` **36 → 32** diagnostics, `report-unparsed` **7 → 5** nœuds, `report-gaps` **49 → 42** cas. Le diff de
corpus (identifiants de liaison canonisés) est **cinq artefacts**, exactement les visés (rad-069, rad-115, rad-139, rad-154,
rad-168) ; deux passes intermédiaires en avaient touché six de plus (`splitTrailingChoose()` trop large, les `filters` de
Renekton), bornées avant le commit ([écart n°7](#ecarts-218)).

<a id="cpu-218"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

| Paire | avant (V / D, pas, cartes jouées) | après | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` |

**L'écart est nul** : taps, choix de cible, choix 423.1.a et résolutions identiques (5 441 / 506 / 0 / 1 037), table des
effets résolus identique ligne pour ligne. **0 gel sur 60 parties** (« Terminées 30/30 », « sans gagnant : 0 »).
`riftbound:playbook:derive` : 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne, 0 refusé.

<a id="gardes-218"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 429 tests, OK** (3 notices PHPUnit, les mêmes qu'à la base) — +6 (`RadianceRemainderDelayedTest`) |
| `make stan` / `make cs` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check` | vert (4 429 = somme des suites) |
| `make db-e2e` | vert (`js-e2e` laissé au merge) |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make check-anchors` | verts |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |

<a id="reliquat-218"></a>
## Le reliquat à jour — 7 noms, 10 impressions

| Carte(s) | Refus | Coût (où il est écrit) | Task |
|---|---|---|---|
| `Orianna, Mechanical Marvel` rad-068, rad-068a | `static:cost_modifier:optional` | une forme remisée de l'offre, l'usage au registre du tour, un aveu CPU ([211, écart n°1](task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md#ecarts-211)) | 219 |
| `Starry-Eyed Songstress` rad-151, rad-174 | `unresolved` | un coût additionnel optionnel sur d'autres cartes ([214, écart n°3](task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md#ecarts-214)) | 219 |
| `Blade of the Exile` rad-150 | `activated_cost:cost_choice:not_resources` | une activée à deux formes ([214, écart n°2](task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md#ecarts-214)) | 219 |
| `Mechanical Bandit` rad-111 | `reveal.target:zone:owner:target_binding` | un Reveal par joueur, la comparaison dans le lot ([213, écart n°4](task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md#ecarts-213)) | 219 |
| `Chronobreak` rad-140 | `unresolved` | un coût additionnel à montant libre porté par l'item, un Banish de X, un `ForEach` ordonné, deux destinations ([écart n°1](#ecarts-218)) | 219 |
| `Lady of Clockwork` rad-145, rad-171 | `unresolved` | « *becomes a unit gear* », un type posé, une durée liée au choix suivant ([214, écart n°1](task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md#ecarts-214)) | 220 |
| `Neeko, Blending In` rad-167 | `static:condition:unresolved` | trois légendes déclarées à la construction — le format de liste ([214, écart n°5](task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md#ecarts-214)) | 220, sous son ⚖️ |

Les 38 autres refus de RAD sont les 30 noms à mot-clef neuf de la 217.

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md` — `#une-permission-retardee`,
  `#une-capacite-accordee-par-une-retardee`.
- `src/Plugin/Riftbound/.agent/moteur/13-permissions.md` — `#un-droit-de-location-retarde`.
- `src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md` — `#lacte-de-pioche`.
- `src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md` — `#une-borne-sur-la-might-notee`.
- `src/Plugin/Riftbound/.agent/database.md` — la ligne 1.98.
- `MOTEUR_INDEX.md`, `.agent/mesures.md`, `docs/adr/README.md` et `docs/rules-citations.md` régénérés.
