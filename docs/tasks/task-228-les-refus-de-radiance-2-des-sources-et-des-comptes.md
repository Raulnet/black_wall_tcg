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

<a id="livree"></a>
## Livrée

**Livrée le 2026-10-12**, sur `e43c84a0` (le cadrage et ses ⚖️, tous en A). Les cinq impressions entrent ; **CardAst
2.190**, **schéma d'état 1.104** (une clef, [écart n°1](#ecarts-228)),
[ADR 0151](../adr/0151-schema-1-104-et-cardast-2-190-des-sources-et-des-comptes.md).

- **T1 — Ziggs, la troisième source de Bonus Damage.** « *Abilities of friendly gear deal N Bonus Damage* » écrit
  `bonus_damage_modifier` à `sources: abilities` et un `sourceFilter` `{cardTypeIds: [gear], controller: friendly}`
  (`StaticAbilityParser::tryParseBonusDamageModifier()`) ; `BonusDamageShape` lit le troisième squelette
  (`#deux-cartes-deux-squelettes`, `#la-source-de-litem`) et refuse par leur nom un autre camp, deux types, un filtre sans
  « *abilities* » seules ; `BonusDamageModifier::$abilitySourceType` est lu au Deal sur la SOURCE de l'item
  (`BonusDamage` `#la-source-de-litem`) : une capacité — un sort est dans la zone de la Chain pendant qu'il résout (328) —
  dont l'objet, retrouvé par `findCard()` (un token mort par `ceasedTokens`, 186.1 / 808.1.d.3), porte le type et est
  contrôlé par le contrôleur de la passive (⚖️ n°1 en A). Tests : le Deathknell d'un Bomb mort blesse de 3 avec Ziggs, de 2
  sans ; un sort ami et la capacité d'un gear ennemi n'ajoutent rien ; Ziggs au Trash, 2 (363) ; deux Ziggs, 4 (714).
- **T2 — Dockside Lock-Up.** « *kill this to* » en tête d'une déclenchée est son coût de BASE
  (`RiftboundEffectCompiler` `#tuer-la-source`, la forme de `#exhaust-me`) : payé à la finalisation par la Kill
  Instruction (`PlayCard::payKilledSourceBaseCost()` `#tuer-la-source`, `RiftboundPlayCardAction`), impayable hors du Board
  → capacité retirée (`chain:base_cost_unpaid`). « *the banished card* » est une cible `the` à `is_banished_with_me`
  sans type (`TargetPhraseParser`), lue par le pas de `The Zero Drive` (`#jouer-ce-quelle-a-banni`,
  `eachBanishedWithTheSource`, [écart n°3](#ecarts-228)), `ignoresCost: all`. Le `banish` du premier déclencheur passe
  par `EffectExecutor::banish()` et MARQUE `banishedBy` — le quatrième appelant sans source est `banishForPlay()`, le lot
  de `Reinforce`, que cette carte n'emprunte pas. Tests : play → l'unité ennemie ici bannie et marquée ; tenue → Dockside
  tué, la carte jouée sans coût à la case choisie, contrôlée par le joueur de Dockside, possédée par l'autre ; l'adversaire
  tient → seul `[Deploy]` part, rien ne se joue ; un second Dockside ne joue pas la carte du premier (428.3.a) ; rien de
  banni → le kill est payé et le `play` nié (⚖️ n°2 en A).
- **T3 — Hexplosive Minefield.** « *friendly Bomb tokens* » lit `is_token` sans résidu (`TargetPhraseParser`) ; « *At end
  of turn, X* » en tête d'une phrase de séquence est un `delayed_ability` sur `ending_step_started`
  (`SequenceEffectParser::stripLeadingEndOfTurn()`) ; « *play that many Bomb tokens to a single battlefield* » est un
  `repeat` compté sur la liaison du `kill` (l'antécédent la résout) autour d'un `create_token` Bomb gear — le type lu dans
  `RuleTokens.json` (`ActionEffectParser::$ruleTokenTypes`, 187.12), « *a single* » consommé. Le moteur réécrit le
  `repeat` (`RiftboundEffectCompiler` `#le-compte-note`) : `DelayedInstruction::$countsKilledAt` dit le rang dont les tués
  sont comptés à l'inscription (`EffectExecutor::killedAt()` — rejoints un Trash, ⚖️ n°3 en A), zéro n'inscrit rien, le
  compte voyage dans les `choices` de l'adresse (`DelayedAbility::countKey()`, [écart n°1](#ecarts-228)) et `compileAt()` le
  rejoue en N créations au même rang ; la case d'un token se demande à un item retardé (l'arrêt clefé par
  `ChainItem::waitingKey()`, [écart n°5](#ecarts-228)). Tests : 2 Bombs tués sur 3 → deux Deathknells (2 chacun), le compte
  relu après un snapshot, deux Bombs à la case choisie à la fin du tour ; 0 tué → rien ; avec Ziggs → 3 chacun.
- **T4 — Scrutinizing Scope.** « *They guess a card type* » écrit `name_tag` à `names: card_type` et `source` (le joueur
  désigné, `EffectWrapperParser`, `SequenceEffectParser`) ; « *If it has that type* » un `matches_filter` à `hasNamedType`
  (`InEffectConditionParser`) ; les « *it* » étaient une liaison à `null` — un trou, le modèle d'`Apprentice Smith` ne
  s'appliquant que quand le reveal ouvre la phrase — et sont relus vers `reveal_target_1` quand le seul `choose` désigne
  un joueur (`SequenceEffectParser::revealsOneTopCard()`). Le moteur : `NamingVocabulary::CardType` (schéma 1.104),
  `MAIN_DECK_TYPES` unité, gear, sort (⚖️ n°4 en A, `RiftboundNamingChoice` `#trois-enumerateurs`), la question au siège
  que le pas désigne (`PlayCard::openNaming()` par `EffectStep::actingSeat()`, `RiftboundEffectCompiler`
  `#lautre-siege-nomme`), une lecture CPU par les Trashs adverses, le type-check `BoundObjectHasNamedType` (760, couche 0).
  Tests : l'autre siège reçoit la question et sa vue CPU, pas le contrôleur (refusé) ; devine `unit`, dessus une unité →
  recyclée ; devine `spell` → piochée ; une valeur hors vocabulaire refusée (`SessionActionRefusedException`, le `422` de
  l'API) ; le type deviné relu après un snapshot.
- **T5 — docblocks et écran.** `BonusDamageShape` `#deux-cartes-deux-squelettes` à trois, `BonusDamageModifier` et
  `BonusDamage` `#trois-sources-une-somme` ; `RiftboundNamingChoice` `#trois-enumerateurs` à quatre, `NamingVocabulary`
  `#trois-vocabulaires` ; `plateau.md` `#nommer-a-lautre-siege` et `#n-jetons-une-case`. Zéro ligne de JS.
- **T6** — ci-dessous ([Mesures](#mesures)).

<a id="ecarts-228"></a>
### Écarts au cadrage, nommés

1. **Le schéma 1.104 porte UNE clef, pas deux.** `DelayedInstruction` n'a pas de `jsonSerialize()` (elle se recompile) :
   ce qui se sérialise est `DelayedAbility::jsonSerialize()` — `id`, `controllerIndex`, `cardId`, `section`,
   `abilityIndex`, `choices`, `stepIndex`, `window`, `quantifier`, `boundToInstanceId`, et ABSENTES quand vides
   `targetInstanceId` (1.52), `notedLocation` (1.94), `remaining` (1.96). Aucune ne porte un compte (`remaining` compte
   des départs), mais `choices` — la table 355.15 de l'adresse, opaque — voyage déjà de l'entrée à sa capacité en attente
   (`delayedChoices`) et à son Chain Item : le compte y entre sous `noted_count:{rang}`, la stance de `ChainItem::$choices`
   (`BonusDamage::GRANTED_CHOICE`, le `[Repeat]` déclaré de la task-82). Un champ dédié en aurait demandé deux (l'entrée,
   puis l'item). Seule la valeur `card_type` monte la version.
2. **La couverture se lit 264 / 1 114 / 4 et RAD 31 · 157 · 4, et non 266 / 1 112 / 4 et 33 · 155 · 4** : les cinq entrent,
   mais les deux `Ziggs` sont « *exécutables sans effet* » — une unité dont le texte est fait de capacités, la colonne
   d'`Annie, Fiery` et d'`Amateur Demolitionist` (la lecture de [227 écart n°2](task-227-les-refus-de-radiance-1-cinq-grammaires-et-this-battlefield-vu-de-la-source.md#ecarts-227)).
   Seul `Hexplosive Minefield` entre « avec effet ». Les refusées tombent de 9 à 4.
3. **« *the banished card* » passe par le pas de `The Zero Drive`**, pas par un pas « une carte » neuf : la population
   est ce que CETTE source a banni (`banishedBy`), et Dockside n'en bannit qu'une — la jouer « chacune » est exact. « *Tout
   type* » est écrit par la grammaire (aucun `cardTypeIds`) mais le moteur garde le filtre d'unité de
   `limitedPlayEachBanished()` : la seule chose que « *banish a unit here* » peut bannir est une unité (un jeton cesse
   d'exister, 186.1). Une carte d'un autre type bannie par la source ne serait pas jouée — moins que la carte, jamais plus.
4. **« *That many* » se compte comme les désignées du rang qui ont rejoint un Trash** (le fait, ⚖️ n°3) : une mort remplacée
   (370) ne compte pas ; zéro tué n'inscrit aucune retardée plutôt que d'en inscrire une qui jouerait zéro jeton.
5. **Une retardée demande la case d'un token** : `RiftboundEffectCompiler::delayedPayload()` lève son refus
   `delayed:applied:suspends:` pour la seule case d'un `create_object` ; les deux arrêts de case (`openChosenLocation()`,
   `createTokenLocation()`) se clefent par `ChainItem::waitingKey()`, et `RiftboundLocationChoice::outstanding()` accepte
   une source nulle — la stance des arrêts 1.94 d'un item retardé.
6. **Trois champs de CardAst 2.190 que le cadrage ne nommait pas** : `NameTagEffectNode.source` (le joueur qui devine),
   `SelectorFilterNode.hasNamedType`, et le `delayed_ability` d'un « *At end of turn, X* » en TÊTE de phrase (seule la
   forme en queue était lue). Tous optionnels, émis seulement là ; le diff de corpus ne bouge que pour les cinq.
7. **Le type des « *Bomb tokens* » est lu dans `RuleTokens.json`** (le dictionnaire des jetons du règlement, passé par
   `AstAssemblerFactory`), pas écrit dans le parseur : la carte n'imprime pas « *gear* ».
8. **Le `422` d'une valeur hors vocabulaire est testé au service** (`RiftboundPlayCardAction::chooseName()` lève
   `SessionActionRefusedException`, que `GameSessionActionController` sert en `422`), pas par une requête HTTP.
9. **Les Deathknells des tests sont résolus par exécution directe** (la forme du test de la task-222), pas par la Chain
   avec leur désignation : ce qui est éprouvé est le montant et la Location notée.
10. **Plus aucun sort du corpus n'est refusé** : les témoins de la couche `not_executable` (`GameSessionPlaySpellTest`,
    `GameSessionUnplayableHandTest`, `RiftboundPlayableCardsTest` ×2, `RiftboundPlayCardActionTest`) passent à `Neeko,
    Blending In` (rad-167-167, une unité, `static:condition:unresolved`), le seul refus que les tasks 228 et 229 laissent.
    `RiftboundPlayableCardsTest` gagne `rad-064` dans ses deux listes jouables ; `CleanupTimingTest` gagne le 319.6 de
    `#tuer-la-source`.
11. **La grammaire de Ziggs lit aussi « *Abilities of friendly units* »** (écrit pour X) ; aucune carte ne l'imprime, et le
    moteur la lirait par le même champ.

<a id="mesures"></a>
## Mesures

<a id="releve-dentree-228"></a>
### Le relevé d'entrée (`e43c84a0`)

Couverture **263 / 1 110 / 9**, **RAD 30 · 153 · 9**, cinq Sets publiés à 0 refusée. Les cinq impressions, refus mot pour
mot : `rad-023-167` et `rad-023a-167` Ziggs, Short-Fused `unsupported_ability` · `unresolved` ; `rad-136-167` Dockside
Lock-Up `unsupported_node` · `cost_gated:kill` ; `rad-142-167` Hexplosive Minefield `unparsed_context` · `kill` ;
`rad-064-167` Scrutinizing Scope `unsupported_node` · `unresolved`. `DelayedAbility::jsonSerialize()` porte les dix clefs
et les trois ABSENTES de l'[écart n°1](#ecarts-228). Aucune liste de `Resources/Decks/*.txt` ni scénario de
`tests/js/e2e/scenarios/` ne porte l'une d'elles.

<a id="couverture-228"></a>
### La couverture — `riftbound:effects:coverage` et `var/set-coverage.php`

| | avant (`e43c84a0`) | après |
|---|---|---|
| Global (avec effet / sans effet / refusées) | 263 / 1 110 / 9 | **264 / 1 114 / 4** |
| RAD | 30 · 153 · 9 | **31 · 157 · 4** |
| OGN · OGS · SFD · UNL · VEN | 0 refusée | **0 refusée** (inchangés : 84·269, 9·15, 45·243, 54·234, 41·196) |

Carte par carte, **cinq** lignes changent et ce sont les cinq : Hexplosive Minefield entre avec effet, Ziggs ×2, Dockside
et Scope sans ([écart n°2](#ecarts-228)).

<a id="ast-228"></a>
### La grammaire — `make ast-report` et le diff de corpus

`report-unresolved` **15 → 10** (Ziggs ×2, Hexplosive, Scope ×2), `report-unparsed` **2 → 0** (Dockside, Hexplosive),
`report-gaps` **21 → 13** cas (5 → 4 catégories) : `DIAGNOSTIC` 15 → 10, `UNPARSED_CONTEXT` 2 → 0, `DANGLING_REFERENCE` 2 → 1
(Scope). Le diff de corpus contre `e43c84a0` (liaisons canonisées, schéma ignoré) est **5 artefacts**, les cinq.

<a id="cpu-228"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

L'« avant » est REJOUÉ sur une copie détachée de `e43c84a0` (`var/base` : `git archive`, son autoload, ses artefacts et
son index régénérés), sur la même base de données, en même temps que l'« après » (code de T4 commité, `6d6a0853`).

| Paire | avant `e43c84a0` (V / D, pas, cartes jouées) | après | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` |

**L'écart est nul**, graine par graine, et la sortie entière est identique ligne à ligne hors durée (322,7 s avant, 321,6 s
après). **0 gel** (« Terminées 30/30 », « sans gagnant : 0 »). Aucune des deux listes ne porte l'une des cinq impressions ;
la lecture de la source d'un Deal (`#la-source-de-litem`), les deux arrêts de case clefés par `waitingKey()` et la
question de nommage au siège désigné ne déplacent rien.

<a id="gardes-228"></a>
### Les gardes d'avant de rendre

`make test` **4 540 tests** (4 516 sur `e43c84a0`, +24 : `RadianceZiggsBonusDamageTest` 4, `BonusDamageShapeTest` +5,
`RadianceDocksideLockUpTest` 6, `RadianceHexplosiveMinefieldTest` 4, `RadianceScrutinizingScopeTest` 5), vert — 3 *PHPUnit
Notices*, celles de `e43c84a0` ; `make test-suites-check` ; `make stan` sans erreur, `phpstan-baseline.neon` inchangé ;
`make cs` ; `make docs-check` ; `make rules-check` (recensement régénéré en dernier commit). `riftbound:playbook:derive` :
37 decks, 0 écrit, 25 inchangés, 12 sans chaîne, 0 refusé.

<a id="releve-des-refus-rad-228"></a>
## Le relevé des trois refus restants (plan 33), sur l'arbre livré

`var/set-coverage.php` : **RAD 31 · 157 · 4** — `Neeko, Blending In` (rad-167-167, `unsupported_ability` ·
`static:condition:unresolved`, [task-221](task-221-neeko-blending-in-trois-legendes-declarees-a-la-construction.md)) et les
trois de la task-229, refus mot pour mot, inchangés depuis `e43c84a0` :

| Task | Impression | Nom | Refus courant |
|---|---|---|---|
| 229 | rad-020-167 | Mordekaiser, Twice Slain | `unsupported_ability` · `unresolved` |
| 229 | rad-020a-167 | Mordekaiser, Twice Slain | `unsupported_ability` · `unresolved` |
| 229 | rad-062-167 | Gravity Field | `unsupported_ability` · `unresolved` |

Un point pour la task-229 : les témoins de la couche `not_executable` sont désormais `Neeko` ([écart n°10](#ecarts-228)) ;
ils restent valides tant que la 221 n'est pas livrée.

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md` — `#tuer-la-source`.
- `src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md` — `#deviner-un-type`.
- `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md` — `#le-compte-note`.
- `src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md` — `#la-source-de-litem`.
- `src/Plugin/Riftbound/.agent/plateau.md` — `#nommer-a-lautre-siege`, `#n-jetons-une-case` (zéro JS).
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.104** de la table des versions.
- `docs/CARDAST.md` — `#des-sources-et-des-comptes` (2.190).
- `docs/adr/0151-schema-1-104-et-cardast-2-190-des-sources-et-des-comptes.md`, et les index régénérés (`make
  adr-index`, `make moteur-index`, `make measures-index`).
