# Task 228 — Les refus de Radiance (2/3) : des sources et des comptes

**Cadrée le 2026-10-12** au merge de la [227](task-227-les-refus-de-radiance-1-cinq-grammaires-et-this-battlefield-vu-de-la-source.md),
deuxième du **plan 33** ([227 `#plan-33`](task-227-les-refus-de-radiance-1-cinq-grammaires-et-this-battlefield-vu-de-la-source.md#plan-33) :
les treize refus RAD hors Neeko, groupés par ce qu'ils partagent). Part de `main` `7f31785c` (263 / 1110 / 9, **RAD 30 · 153 · 9**,
cinq Sets publiés à 0 refusée), sur le [relevé que la task-227 a rendu](task-227-les-refus-de-radiance-1-cinq-grammaires-et-this-battlefield-vu-de-la-source.md#releve-des-refus-rad-227).
Numérotation **RUP5** partout (relue au `grep -nE "^NNN\."` dans `document/sections/`). Les numéros libres : **ADR 0151, schéma
d'état 1.104, CardAst 2.190** — cette task attend un **CardAst 2.190** (une troisième source de Bonus Damage, un nommage de
type, un compte noté sous une retardée) et un **schéma d'état 1.104** (une valeur de plus dans `NamingVocabulary`, et le compte
que la retardée de `Hexplosive Minefield` porte si rien ne le porte déjà — `#schema-228`) ; l'ADR 0151 les porte.

Règles des plans 29 à 33 inchangées : code générique (écrit pour X, jamais pour la carte imprimée), relevé d'entrée refait au
lancement, une carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de JS (une
remontée d'écran va dans `plateau.md`), `riftbound:game:measure` rejoué et l'écart Lux / Garen publié graine par graine,
`riftbound:playbook:derive` rejoué en T6. **Aucun schéma au-delà de ce que `#schema-228` nomme sans le dire d'abord** — la task-227
en a écrit un que son cadrage n'attendait pas ([écart n°1](task-227-les-refus-de-radiance-1-cinq-grammaires-et-this-battlefield-vu-de-la-source.md#ecarts-227)),
justifié ; ici les deux clefs attendues sont nommées d'avance, et une troisième se dit avant de s'écrire.

## La règle (ce que les cinq cartes demandent, par numéro)

```
713.         Bonus Damage is an intrinsic property that can be granted to Deal actions that influence the amount of
             Damage that the action is distributing.
714.         If more than one instance of Bonus Damage is applied or granted to a Deal action, all instances are
             summed and applied once.
715.         Bonus Damage applies to the total damage Dealt by one instance of the action.
363.         Passive Abilities are Abilities that apply as long as their source is on the board.
187.12.      A Bomb gear token is a domainless gear token with "[Deploy]" and "[Deathknell][>] Deal 2 to an enemy
             unit here and kill all other Bombs you control here."
808.1.d.3.   Before the card is moved to the Trash, note its location, its attributes, and any other details related
             to the effect of its triggered ability to process the trigger after it has been […]
383.3.b.     If a Triggered Ability contains a cost within instructions at the beginning of the effect […], that cost […]
383.3.b.1.   The cost must be paid in order to finalize the Triggered Ability to the Chain.
396.         In order for a set of Abilities to be Linked, they must be present in the printed Effect or Rules Text
             of the same Game Object […]
398.         A component Linked Ability that references a Game Object affected by another Ability in the set may only
             interact with Game Objects affected by the Abilities it is Linked with.
428.3.       Cards and effects can refer to cards that were banished by the same object.
428.3.a.     Separate instances of an object or effect banishing cards do not reference other banished cards […]
420.3.       Game effects may result in cards being Played as part of their resolution.
420.3.b.1.   Such game effects may specify choices or effects such as alternate costs, ignored costs, play locations […]
391.2.       Delayed Triggers are Triggered Abilities that can be recognized by describing a specific time of the turn […]
393.         Delayed Abilities are not associated with Units or Gear; they are created by other Abilities or Spells.
359.3.e.11.  Instructions that can be partially followed are followed as much as possible and negated otherwise.
760.         Some Game Effects may instruct a player to name or guess a card, type, or tag.
103.3.       A Main Deck of at least 40 cards: A Chosen Champion Unit, as well as Units, Gear, and Spells
```

## Le fait, relu (main `7f31785c`)

Les cinq artefacts, ce que la grammaire en fait aujourd'hui, ce qui existe déjà dans le moteur, et ce qui manque.

<a id="ziggs"></a>
**`Ziggs, Short-Fused` (rad-023-167, rad-023a-167)** — `unsupported_ability` · `unresolved`. « *When you play me, play a Bomb
gear token to a battlefield. / Abilities of friendly gear deal 1 Bonus Damage.* » La première capacité compile (`create_token`
Bomb, destination Battlefield — le jeton de la 187.12 est compilé une fois depuis `RuleTokens.json`, task-222). La seconde
est `unresolved` : « *static ability subject did not match a recognized target phrase* ». **Existe** :
`StaticAbilityParser::tryParseBonusDamageModifier()` n'écrit le nœud `bonus_damage_modifier` que pour DEUX phrases (`Annie,
Fiery` « *Your spells and abilities* », `Void Gate` « *Spells and abilities affecting units here* ») ; `BonusDamageShape`
(`#deux-cartes-deux-squelettes`, `SOURCES = 'spells_and_abilities'`) refuse tout autre champ par le nom ;
`BonusDamageModifier` porte deux clauses (`$friendlySource` : le contrôleur de l'item, 740.1.a ; `$atSourceLocation` : la
Location de la cible) ; `BonusDamage` `#trois-sources-une-somme` relit le Board à chaque Deal (714), rien n'est stocké. **Manque** :
une source de la TROISIÈME forme — les CAPACITÉS seules (pas les sorts) dont la SOURCE est un gear ami : un `sources:
abilities` et un filtre de source (`{cardTypeIds: [gear], controller: friendly}`) lus sur l'item qui résout le Deal — sa
nature (capacité, 383 / 415, jamais un sort) et sa source (types, contrôleur). Le cas qui compte : le `[Deathknell]` du Bomb
résout APRÈS la mort du jeton — le moteur le garde trouvable (`ceasedTokens`, 186.1 / 808.1.d.3, schéma 1.100) exactement pour
ce déclencheur, et « *note its attributes* » (808.1.d.3) est la lecture d'un gear ami mort ([⚖️ n°1](#arbitrages-228)).

<a id="dockside-lock-up"></a>
**`Dockside Lock-Up` (rad-136-167)** — `unsupported_node` · `cost_gated:kill`. « *[Deploy] / When you play this, banish a unit
here. / When you hold here, kill this to play the banished card, ignoring its cost. (Tokens aren't cards.)* » `[Deploy]`
compile (830, task-222). Le premier déclencheur compile (`banish`, `is_at_my_battlefield`). Le second est lu `held` · `here`
(le « *here* » d'un gear posé est lu depuis la task-227, `#note-ici`), puis un `cost_gated` dont le coût est `kill` de `self`, et
dont le `then` est un `play` SANS cible, le résidu « *the banished card ignoring its cost* » en `_unparsedContext`. **Existe** :
le coût de TÊTE d'une déclenchée (383.3.b / 383.3.b.1) chez `RiftboundEffectCompiler` — `#exhaust-me` (`Titanic Shrine`),
`#recycle-me` (`Ekko, Recurrent`), le coût qui désigne (`Gust Monk`), la défausse (`Undercover Agent`) ; tout autre genre
refuse `cost_gated:{kind}`. La marque `banishedBy` (`CardInstance` `#banni-par`, schéma 1.74 : l'objet qui a banni, 428.3 /
396 / 398), posée par `Banish::byInstruction($game, $card, $sourceInstanceId)` — **trois appelants sur quatre** chez
`EffectExecutor` passent la source, un ne la passe pas (ligne ~4489) : à relire, le premier déclencheur de cette carte doit
marquer. `PlayCard::limitedPlayEachBanished()` joue « *all units banished with this* » (`The Zero Drive`, 420.3) ; la
levée de coût (`ignoresCost`, 420.3.b.1 ; le chemin de la 811.1.b). **Manque** : la grammaire — « *play the banished
card* » = la carte bannie PAR LA SOURCE (`banishedBySource`, zone Bannissement, tout type de carte — un jeton banni a cessé
d'exister, 186.1, le rappel le redit), « *ignoring its cost* » = `ignoresCost: all` ; le compilateur — « *kill this to* » en
coût de base d'une déclenchée (`#tuer-la-source`, la forme de `#exhaust-me` : payé à la finalisation, 383.3.b.1, impayable
si la source a quitté le Board → capacité retirée comme un « *Recycle me* » impayable) ; le moteur — jouer UNE carte bannie
par la source, de tout type, sans coût, avec ses pas de jeu normaux (420.3.b : la destination d'une unité se choisit). Deux
points à relire et à nommer : la carte bannie est l'unité de l'ADVERSAIRE (« *a unit here* » n'est pas « *friendly* ») —
jouée par le contrôleur de Dockside, possédée par l'autre ; `The Zero Drive` joue déjà des unités bannies des deux camps ou
non ; et le cas où RIEN n'a été banni ([⚖️ n°2](#arbitrages-228)).

<a id="hexplosive-minefield"></a>
**`Hexplosive Minefield` (rad-142-167)** — `unparsed_context` · `kill`. « *[Action] / Kill any number of friendly Bomb
tokens. At end of turn, play that many Bomb tokens to a single battlefield.* » Le `kill` compile avec `determiner: any`,
tag `Bomb`, `controller: friendly`, et laisse « *tokens* » en résidu — c'est le refus. Le second pas est `unresolved`
(« *unrecognized leaf effect* »). **Existe** : « *that many* » (`ChosenAmountShape`, 204.2 / 355.5 / 355.15 : le X de
l'étape 2 devient le nombre, X = 0 retire le groupe) ; la retardée dont le sujet est une PHASE (`DelayedAbilityShape`
`#le-declencheur`, 391.2 / 393, `Targon's Peak`) sur `GameEvent::EndingStepStarted` ; `create_token` Bomb vers un
Battlefield (Ziggs, T1) ; la retardée se REJOUE depuis l'artefact (`RiftboundDelayedAbilityReader`, ⚖️ n°1 de la 86).
**Manque** : la grammaire — « *friendly Bomb tokens* » consomme « *tokens* » comme qualificatif (un jeton, 186) et non
comme résidu ; « *At end of turn, play that many Bomb tokens to a single battlefield* » = un nœud `delayed` (événement
`ending_step_started`, aucun sujet) dont l'effet est un `create_token` Bomb d'un montant « *that many* » (le compte du pas
précédent, [⚖️ n°3](#arbitrages-228)) vers UNE case (« *a single battlefield* » : une destination pour les N jetons, choisie
à la fin du tour par le contrôleur) ; le moteur — une retardée rejouée depuis l'artefact ne connaît pas un compte pris à la
résolution : la `DelayedInstruction` doit le porter (`#schema-228`). Les Deathknells des Bombs tués (187.12 : « *deal 2 to an
enemy unit here and kill all other Bombs you control here* ») partent comme la task-222 les a écrits ; avec Ziggs sur le Board,
chacun blesse de 3 (T1 × T3).

<a id="scrutinizing-scope"></a>
**`Scrutinizing Scope` (rad-064-167)** — `unsupported_node` · `unresolved`. « *[1], [Exhaust]: Choose an opponent. They guess
a card type. Reveal the top card of your Main Deck. If it has that type, recycle it. Otherwise, draw it. (Unit, gear, and
spell are types.)* » Le `choose` d'un adversaire compile (`playerRole: opponent`, la 487 n'en met qu'un en face) ; « *guess a
card type* » est `unresolved` ; le `reveal` du dessus compile ; « *If it has that type* » est `unresolved` (« *did not match
… type-check …* ») ; `recycle it` / `draw it` sont lus avec une référence de liaison à `null`. **Existe** : le nommage
(`NameShape`, nœud `name_tag`, 762 / 763, task-204 ; `NamingVocabulary` : `spell_name`, `tag`, `other_friendly_unit` ;
`RiftboundNamingChoice` `#trois-enumerateurs` : l'offre, la question, la vue CPU, la validation — rien n'est saisi librement ;
`hasNamedTag` sur un filtre, « *a unit with the named tag* », `The List`) ; la question posée à l'AUTRE siège (`ModeQuestion`
`#a-un-autre-siege`, task-148) ; « *reveal the top card … If it's a gear, draw it. Otherwise, recycle it* » (`Apprentice
Smith` sfd-041, `Pakaa Protector` ven-033) — le type-check FIXE après un reveal, avec ses deux branches. **Manque** : un
QUATRIÈME vocabulaire, `card_type` (760 : « *name or guess a […] type* » ; 141.1 ; l'offre = les types qu'une carte du Main
Deck porte, [⚖️ n°4](#arbitrages-228)), déclaré par l'ADVERSAIRE choisi et non par le contrôleur ; le type-check contre la
valeur NOMMÉE (`hasNamedType`, la forme de `hasNamedTag`) sur la carte révélée ; la référence « *it* » des deux branches
relue vers la carte révélée (le modèle des deux cartes ci-dessus dit si la liaison à `null` est déjà résolue par le
compilateur ou un trou). La valeur est une entrée de plus dans `NamingVocabulary::from()`, qui LÈVE sur une valeur inconnue :
**schéma 1.104** (la stance de la 1.51 : une valeur de plus dans un champ existant monte la version).

<a id="ce-qui-est-partage-228"></a>
**Ce qui est partagé.** Deux fils, et non un noyau unique comme la task-227 :

- **le jeton Bomb** (187.12) traverse `Ziggs` et `Hexplosive Minefield` : l'un le crée et bonifie son Deathknell, l'autre le
  tue et le recrée à la fin du tour. Un seul test les enchaîne — N Bombs tués, N Deathknells à 3, N Bombs recréés à une case ;
- **l'item est la mémoire** : `Dockside Lock-Up` relit une carte bannie par SA source (398 / 428.3, la marque `banishedBy`),
  `Scrutinizing Scope` relit un type que l'autre siège a déclaré (760, le choix `name:{étape}`), `Hexplosive Minefield` relit
  un compte pris au pas précédent (355.15). Trois lectures d'une note, aucune ne se redérive du plateau.

<a id="schema-228"></a>
**Le schéma 1.104, nommé d'avance.** Deux clefs, et pas une de plus sans le dire : (1) la valeur `card_type` de
`NamingVocabulary` (une valeur de plus dans un champ existant, lecture EXACTE d'un payload 1.103 : « *aucun nommage ne portait
un type* ») ; (2) le compte que la retardée de `Hexplosive Minefield` porte entre la résolution et la fin du tour, **si**
aucun champ de `DelayedInstruction` ne le porte déjà (`ActiveEffect::$amount` est la stance de la 479.4.b pour les couches,
pas pour une retardée) — l'agent relit `DelayedInstruction::jsonSerialize()` au relevé d'entrée et dit ce qu'il trouve.

## Tranches

- **T1 — Ziggs : la troisième source de Bonus Damage.** Grammaire : « *Abilities of friendly gear deal N Bonus Damage* »
  → `bonus_damage_modifier` à `sources: abilities` et un filtre de SOURCE `{cardTypeIds: [gear], controller: friendly}`
  (CardAst 2.190) ; `BonusDamageShape` lit la forme (troisième squelette, `#deux-cartes-deux-squelettes` → trois) ;
  `BonusDamageModifier` gagne la clause « *la source de l'item* » lue au Deal : l'item est une capacité (jamais un sort),
  sa source porte le type et le contrôleur demandés — un Bomb mort lu par `ceasedTokens` (⚖️ n°1). Tests : le Deathknell
  d'un Bomb ami blesse de 3 avec Ziggs sur le Board, de 2 sans ; un sort ami blesse de son montant imprimé ; la capacité
  d'un gear ENNEMI aussi ; Ziggs mort, 2 (363) ; deux Ziggs, 4 (714).
- **T2 — Dockside Lock-Up : tuer la source pour jouer la carte bannie.** Compilateur : « *kill this to* » en coût de BASE
  d'une déclenchée (`#tuer-la-source`, 383.3.b / 383.3.b.1, la forme de `#exhaust-me`) — payé à la finalisation, impayable si
  la source a quitté le Board (la capacité est retirée). Grammaire : « *play the banished card, ignoring its cost* » → un
  `play` dont la cible est la carte bannie par la SOURCE (`banishedBySource`, Bannissement, tout type), `ignoresCost: all`.
  Moteur : la forme de `limitedPlayEachBanished()` (`The Zero Drive`) pour UNE carte, de tout type, sans coût (420.3.b.1),
  avec ses pas de jeu (420.3.b : la destination se choisit). Relire que « *banish a unit here* » MARQUE `banishedBy` (le
  quatrième appelant). Tests : play → une unité ici bannie et marquée ; hold → Dockside tué, la carte jouée sans coût à la
  case choisie, contrôlée par le joueur de Dockside ; l'adversaire tient → `[Deploy]` tue Dockside, rien ne se joue ; un
  second Dockside ne joue pas la carte du premier (428.3.a) ; rien de banni (⚖️ n°2).
- **T3 — Hexplosive Minefield : un compte noté, une retardée de fin de tour.** Grammaire : « *any number of friendly Bomb
  tokens* » sans résidu ; « *At end of turn, play that many Bomb tokens to a single battlefield* » → `delayed` (événement
  `ending_step_started`, aucun sujet, 391.2 / 393) sur un `create_token` Bomb de montant « *that many* » (⚖️ n°3) vers UNE
  case (CardAst 2.190). Moteur : `DelayedAbilityShape::trigger()` lit l'effet ; la `DelayedInstruction` porte le compte
  (`#schema-228`) ; à la fin du tour, UNE question de destination pour les N jetons (son contrôleur, 393). Tests : 2 Bombs
  tués sur 3 → 2 Deathknells (2 chacun), puis 2 Bombs à la case choisie à la fin du tour ; 0 tué → rien (X = 0) ; avec Ziggs
  → 3 chacun (T1 × T3) ; le compte survit à un snapshot entre la résolution et la fin du tour (relu 1.104).
- **T4 — Scrutinizing Scope : un type deviné par l'autre siège.** Grammaire : « *They guess a card type* » → un nœud de
  nommage (760) de vocabulaire `card_type`, déclaré par le joueur choisi (CardAst 2.190) ; « *If it has that type* » → un
  type-check contre la valeur nommée (`hasNamedType`, la forme de `hasNamedTag`) sur la carte révélée. Moteur :
  `NamingVocabulary::CardType` (schéma 1.104), l'énumérateur (⚖️ n°4), la question servie au siège ADVERSE (`ModeQuestion`
  `#a-un-autre-siege`), la vue CPU de la 204 y répond ; `recycle it` / `draw it` relus vers la carte révélée. Tests : l'autre
  siège reçoit la question, pas le contrôleur ; devine `unit`, dessus une unité → recyclée ; devine `spell`, dessus une
  unité → piochée ; une valeur hors vocabulaire refusée en `422` ; le choix survit à un snapshot (relu 1.104).
- **T5 — docblocks et écran.** `BonusDamageShape` `#deux-cartes-deux-squelettes` récrit à trois ; `RiftboundNamingChoice`
  `#trois-enumerateurs` à quatre ; `plateau.md` reçoit ce que l'écran ne dessine pas encore (une question de nommage servie
  à l'autre siège ; N jetons vers une case en une question). Zéro ligne de JS.
- **T6 — mesure et documentation** : `make test`, `make stan`, `make cs-check`, `make docs-check`, `make rules-check`
  (recensement en dernier), couverture `var/set-coverage.php` attendue **266 / 1112 / 4** et **RAD 33 · 155 · 4** si les cinq
  entrent (Ziggs ×2 et Hexplosive « avec effet », Dockside et Scope « exécutables sans effet », la colonne des gears à
  capacités — [227 écart n°2](task-227-les-refus-de-radiance-1-cinq-grammaires-et-this-battlefield-vu-de-la-source.md#ecarts-227) ;
  chaque impression qui n'entre pas garde son refus et son coût relu), Lux / Garen graine par graine, `riftbound:playbook:derive`,
  CardAst 2.190 (`docs/CARDAST.md`), schéma 1.104 (ligne de `database.md`, `Boardgame::SCHEMA_VERSION`), ADR 0151, ancres
  moteur, `make moteur-index`, `make measures-index` ; le relevé des **trois refus restants** (229) refait sur l'arbre livré.

<a id="arbitrages-228"></a>
## ⚖️ à trancher au lancement

**⚖️ n°1 — le Deathknell d'un Bomb mort est-il « une capacité d'un gear ami » (Ziggs) ?** **A** — oui : la source se lit par
ses dernières caractéristiques (808.1.d.3 « *note its attributes* » ; `ceasedTokens`, 186.1), le jeton était un gear ami à
l'instant de sa mort, son Deal blesse de 3 ; **B** — non : seule une source encore sur le Board compte (363 parle de la
PASSIVE de Ziggs, pas de la source du Deal). **Recommandation A** : la carte est conçue autour de ses Bombs, dont la seule
capacité qui blesse est un Deathknell ; lire B rendrait la passive sans objet dans son propre deck.

**⚖️ n°2 — « the banished card » quand rien n'a été banni (Dockside Lock-Up).** **A** — la tenue fait partir la capacité,
le coût « *kill this* » est payé à la finalisation (383.3.b.1, il n'est pas optionnel), et le `play` est NIÉ faute d'objet
(359.3.e.11) : le gear est perdu pour rien ; **B** — sans carte bannie par la source, la capacité n'a pas d'objet et n'est
pas finalisée, le gear reste. **Recommandation A** : la 383.3.b.1 ne conditionne le paiement à rien, et la 359.3.e.11 dit ce
que devient une instruction sans objet ; B inventerait une condition que le texte n'écrit pas.

**⚖️ n°3 — « that many » (Hexplosive Minefield).** **A** — le nombre de Bombs effectivement TUÉS par l'instruction (le fait,
359.3.e.11) ; **B** — le nombre de Bombs DÉSIGNÉS à l'étape 2 (355.5), tués ou non. **Recommandation A** : « *that many* »
renvoie à ce que le pas a fait ; les deux ne diffèrent que si un Bomb désigné ne meurt pas, et c'est alors le fait qui compte.

**⚖️ n°4 — le vocabulaire du type deviné (Scrutinizing Scope).** **A** — les types qu'une carte du Main Deck porte (103.3 :
unité, gear, sort — le rappel de la carte les nomme tous trois) ; **B** — tous les types de carte du jeu (141.1 : rune,
Battlefield, légende compris). **Recommandation A** : la devinette porte sur le dessus du Main Deck, et une offre que le fait
ne peut jamais satisfaire serait une entrée inerte ; la 762 borne de même le nom d'un sort à ce qui est légal.

## Sortie attendue

Les cinq impressions nommées avec leur test ; la troisième source de Bonus Damage nommée dans le moteur ; le coût de base
« *kill this* » écrit une fois pour toute déclenchée ; un nœud `delayed` qui porte un compte ; le quatrième vocabulaire de
nommage servi à l'autre siège ; CardAst 2.190, schéma 1.104, ADR 0151 ; couverture et Lux / Garen publiés ; le relevé des
**trois refus restants** (229 : Mordekaiser ×2, Gravity Field) refait sur l'arbre livré, chacun avec son refus courant.
**Les quatre ⚖️ sont TRANCHÉS par Raulnet le 2026-10-12, au lancement, tous en A** (« *Tout en A* ») : n°1 le
Deathknell d'un Bomb mort est une capacité d'un gear ami (808.1.d.3, le Deal blesse de 3) ; n°2 sans carte bannie, « *kill this* »
est payé et le `play` nié (383.3.b.1, 359.3.e.11) ; n°3 « *that many* » = les Bombs effectivement TUÉS ; n°4 le vocabulaire du
type deviné = les types qu'une carte du Main Deck porte (103.3 : unité, gear, sort).

## Hors périmètre

- L'ACTE d'un discard, d'un recycle, d'un stun ou d'une mort — « *one or more* » part toujours une fois par fait
  ([227 écart n°5](task-227-les-refus-de-radiance-1-cinq-grammaires-et-this-battlefield-vu-de-la-source.md#ecarts-227)) : à
  cadrer quand une carte le demande, aucune des cinq ici ne le fait.
- `Mordekaiser, Twice Slain` ×2 et `Gravity Field` (229) ; `Neeko, Blending In` (221).
