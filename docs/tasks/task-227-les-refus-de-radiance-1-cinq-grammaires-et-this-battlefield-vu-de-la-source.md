# Task 227 — Les refus de Radiance (1/3) : cinq grammaires, et « this battlefield » vu de la source

**Cadrée le 2026-10-11** au merge de la [226](task-226-les-nouveaux-choix-se-refont-tous.md), première du **plan 33** —
le plan qui dépile les **quatorze refus RAD** que la [224](task-224-show-off-le-choix-de-finalisation-qui-note.md#releve-des-refus-rad)
a relevés une fois les trois mots-clefs de RUP5 entrés (222 / 223 / 224) et les huit ancres « textes changés » de la
217 relues (225 / 226). Part de `main` `b6df6795` (261 / 1107 / 14, **RAD 28 · 150 · 14**, cinq Sets publiés à 0
refusée). Numérotation **RUP5** partout (relue au `grep -nE "^NNN\."` dans `document/sections/`). Les numéros libres :
**ADR 0150, schéma d'état 1.103, CardAst 2.189** — cette task attend un **CardAst 2.189** (une option de mode
conditionnelle, une condition nommée sur la source) et **aucun schéma d'état** ; l'ADR 0150 seulement si une lecture
que le code porte change.

Règles des plans 29 à 32 inchangées : code générique (écrit pour X, jamais pour la carte imprimée), relevé d'entrée refait
au lancement, une carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de JS
(une remontée d'écran va dans `plateau.md`), `riftbound:game:measure` rejoué et l'écart Lux / Garen publié graine par
graine, `riftbound:playbook:derive` rejoué en T6.

<a id="plan-33"></a>
## Le plan 33 — les quatorze refus, en trois tasks et une déjà cadrée

Relevé sur `main` `b6df6795` (`var/set-coverage.php`, corpus 1 382) : **RAD 28 · 150 · 14**. Les 14 impressions sont
12 noms ; Neeko a sa task ([221](task-221-neeko-blending-in-trois-legendes-declarees-a-la-construction.md), cadrée non
planifiée, trois ⚖️ à poser). Les 13 autres se groupent par **ce qu'elles partagent**, et non par rang : trois d'entre
elles ont la même condition à écrire, deux le même lecteur à élargir — les dépiler par rang écrirait chaque pièce deux
fois. Aucune n'est écartée ; l'ordre va du moins cher au plus cher.

| Task | Impressions | Noms | Noyau | Règles |
|---|---|---|---|---|
| **227** (celle-ci) | 5 | Hush, Demon Shade, Demacian Standard, Resource Extractor, Bushwhack Trap | cinq grammaires, et UNE condition partagée : le contrôleur de la source contrôle le Battlefield de la source | 131.3, 355.3, 355.5, 383.4.e, 190.4-190.6, 811.1.b |
| **228** | 5 | Ziggs ×2, Dockside Lock-Up, Hexplosive Minefield, Scrutinizing Scope | des sources et des comptes : un Bonus Damage dont la source est une capacité de gear ami, la carte bannie par une capacité liée, un compte noté passé à une retardée de fin de tour qui crée N jetons à UNE case, un type deviné par l'adversaire | 713-715, 396-398, 420.3.b.1, 391.2, 760 |
| **229** | 3 | Mordekaiser ×2, Gravity Field | deux COÛTS : un Replacement de mort optionnel payé d'un Kill et limité une fois par tour, une taxe appliquée au Standard Move adverse | 369-371, 204.4, 144 |

Chaque dossier suivant s'écrit au merge du précédent, sur le relevé qu'il rend — le modèle du plan 32.

## La règle (ce que les cinq cartes demandent, par numéro)

```
131.3.   Power cost
190.4.   Control is established by having Units at a Battlefield at the end of a Showdown or Combat after applying
         the contested status.
190.4.a. If a player controls Units at a Battlefield, outside of Combat, they maintain Control of that Battlefield
         for as long as they have Units at that Battlefield.
190.5.   Control is a constant state.
190.6.d. "You" in a battlefield's abilities refers to the battlefield's Controller […]
355.3.   For Spells and Abilities with a bulleted list of modes to choose from, make the appropriate choices now.
383.4.e. Attack Triggers are Triggered Abilities that trigger when a Unit or Player gains the Attacker designation
         for the first time during a combat.
383.4.e.2.a. These triggers will only have their condition checked once per combat […]
811.1.b. […] you may pay [A] to hide this facedown at a battlefield you control that doesn't already have a
         facedown card hidden there for as long as you control that battlefield. […]
```

## Le fait, relu (main `b6df6795`)

Les cinq artefacts, ce que la grammaire en fait aujourd'hui, ce qui existe déjà dans le moteur, et ce qui manque.

<a id="hush"></a>
**`Hush` (rad-041-167)** — `unparsed_context` · `counter`. « *Counter a spell with Power cost [A][A] or more* » : le
`counter` cible « a spell », et la borne reste en `_unparsedContext` (`with Power cost :rb_rune_rainbow:
:rb_rune_rainbow: or more`). **Existe** : `ActionEffectParser::matchCostLimit()` lit « *with Energy cost [E]4 or
more* » sur un `reveal` (Fate Weaver unl-064-219) ; `TriggerSubjectClassifier` connaît la stat `power_cost` ;
`DerivedStat::PowerCost` (224). **Manque** : la même borne lue sur la cible d'un `counter`
(`statComparisons: [{stat: power_cost, …, at_least 2}]`), et `RiftboundTargetView` qui compare la caractéristique
d'un item de la Chain. Le coût en Power d'un symbole `[A]` (rainbow) compte **un**, quel que soit le domaine.

<a id="demon-shade"></a>
**`Demon Shade` (rad-102-167)** — `targeting_effect` · `choose:unrecorded_restriction`. « *Choose a friendly unit,
then choose one — / Move it to an open battlefield. / Give it [Ganking] this turn if there are no open battlefields.* »
L'artefact est une `sequence` de deux pas : un `choose` (unité amie) dont le résidu « *then choose one — Move it to an
open battlefield.* » est consommé sans être représenté (`SequenceEffectParser::chooseObjectQualifier`, avoué par
`unrecordedRestriction: true`), puis un `grant_keyword ganking this_turn` **sans sa condition**. Le premier mode est
perdu et la garde du second aussi — avoué, donc refusé par le nom, mais c'est bien **deux** pertes et non « une
restriction à nommer ». Seule carte du corpus de la forme « *Choose X, then choose one —* ». **Existe** : les modes
(355.3), `is_open` / `MoveZoneShape::toOpenBattlefield` (« *an open battlefield* » : 12 textes du corpus), le
`grant_keyword` à durée. **Manque** : une désignation SUIVIE de modes qui la lisent (`reference: target_binding` depuis
une option) ; une option gardée par une condition d'**absence** (« *if there are no open battlefields* ») —
`ExistenceConditionShape` refuse `negated` hors `UnitIsAlone` (740.2.a), il faut dire ce qu'un `false` vaut sur un
Board sans case ouverte : ici, « aucune case ouverte » est exactement le cas où le premier mode n'a pas de destination.

<a id="demacian-standard"></a>
**`Demacian Standard` (rad-156-167)** — `targeting_effect` · `modifier:filter:no_type`. « *When one or more friendly
units attack here, give one of them +2 [M] this turn.* » Le déclencheur est lu `gains_attacker_designation` sur « *a
friendly unit here* » — le pluriel « *one or more* » est **perdu en silence** — et l'effet `increase might +2
this_turn` vise `up_to 1` avec `fromAmong` = **sa propre liaison** (`binding_326`) au lieu du sujet du déclencheur.
**Existe** : `RiftboundEffectCompiler::TRIGGER_SUBJECT_BINDING` (un `target_binding: trigger_subject` redirigé vers
l'objet du fait), l'Attack Trigger synthétisé sur `GainsAttackerDesignation` (223, 383.4.e), `DesignationInstruction`.
**Manque** : « *one of them* » lié au sujet du déclencheur ; une population « les objets du fait » à la désignation
(les unités amies qui ont gagné la désignation d'Attacker dans ce Combat) ; le déclencheur de **groupe** — « *one or
more* » tire UNE fois par Combat (383.4.e.2.a), pas une fois par unité. Le second déclencheur (« *When you hold here,
you may return this to its owner's hand* ») est déjà lu (`optional` · `return`).

<a id="resource-extractor"></a>
**`Resource Extractor` (rad-052-167)** — `unsupported_node` · `conditional:existence:reference`. « *At the end of
your turn, if you control this battlefield, play a Gold gear token exhausted.* » Le déclencheur est lu
(`ending_step_started`, `controller`), le `create_token` aussi (gear, tag `Gold`, `entersReady: false`,
`destination: null`). La condition est lue par `InEffectConditionParser` comme « *if you control <phrase>* » →
existence, et « *this battlefield* » tombe en `reference: {role: self}` : « s'il y a moi », le **contrôle du
Battlefield est perdu en silence**, puis `ExistenceConditionShape` refuse la `reference`. **Manque** : une condition
**nommée sur la source** — « le contrôleur de la source contrôle le Battlefield de la source » (190.4.a, 190.5) — au
lieu d'une existence ; c'est la pièce que Bushwhack Trap demande aussi. Le jeton Gold existe (187.5,
`RiftboundTokenIdentity#le-choix-canonique`, joué exhausted par `Card Sharp` depuis la task-171) : rien à créer de ce
côté.

<a id="bushwhack-trap"></a>
**`Bushwhack Trap` (rad-108-167)** — `unsupported_ability` · `unresolved` (« *static ability subject did not match
a recognized target phrase* »). « *While you or an ally control this battlefield, that player may hide an additional
card here.* » **Existe** : Bandle Tree (ogn-278-298) « *You may hide an additional card here* » → `grant_permission`
`hide_additional_card_here` au contrôleur, `permanent` (811.1.b : un Battlefield ne reçoit qu'une carte cachée, la
permission en autorise une de plus ici) ; `TriggerSubjectParser` « *you or a ally* » → `self_or_teammate`. **Manque** :
la même permission sous un `while` dont la condition est **celle de Resource Extractor** (le contrôleur du Battlefield
de la source), accordée à « *that player* » = ce contrôleur. En Duel, « *you or an ally* » est « *you* ».

<a id="ce-qui-est-partage"></a>
**Ce qui est partagé, et donc écrit une fois.** La condition « *you control this battlefield* » (Resource Extractor,
Bushwhack Trap) est une `namedCondition` sur la **source** — un gear déployé à un Battlefield (830) — et non une
existence : `controls_my_battlefield`, lue par le lecteur de contrôle que le moteur porte déjà (190.4-190.5), fausse
en Base. La borne de coût (Hush) réutilise `matchCostLimit()`. La population « objets du fait » (Demacian Standard) est
la pièce la plus neuve de la task.

## Tranches

- **T1 — Hush : la borne de coût d'une cible sur la Chain.** `matchCostLimit()` lu sur la cible d'un `counter` →
  `statComparisons` `power_cost`, et `RiftboundTargetView` qui compare le coût en Power **imprimé** (131.3) de l'item
  (⚖️ n°1). Tests : un sort à `[A][A]` est ciblable, un sort à `[A]` ne l'est pas, un sort sans coût en Power ne l'est
  pas ; le compilateur n'a plus de résidu.
- **T2 — Demon Shade : une désignation suivie de modes, et une option gardée.** La forme « *Choose X, then choose
  one —* » produit un `choose` puis un `mode` dont les options lisent la liaison ; l'option « *… if there are no open
  battlefields* » porte une `restriction` (CardAst 2.189) évaluée à l'étape 2 (355.3, ⚖️ n°2) : sans case ouverte, seul
  le second mode est sélectionnable ; avec, seul le premier. **Le mode non sélectionnable reste SERVI**, avec son état
  et sa raison, pour que l'écran puisse l'afficher grisé (décision Raulnet) ; une réponse qui le choisit est refusée
  en `422`. Tests : les deux Boards, la réponse refusée, et le `Move` vers une case ouverte.
- **T3 — Demacian Standard : « one of them », le sujet d'un déclencheur de groupe.** « *one or more friendly units* »
  est un sujet pluriel (CardAst : le déclencheur dit qu'il est de groupe), tiré UNE fois par Combat (383.4.e.2.a) ;
  « *one of them* » → `fromAmong: {role: target_binding, targetBindingId: 'trigger_subject'}` ; la désignation
  s'offre parmi les unités amies qui ont gagné la désignation d'Attacker à ce Battlefield dans ce Combat (⚖️ n°3).
  Tests : deux attaquantes amies → une question à deux candidates, +2 sur l'une ; une seule → prise d'office
  (355.10.d.2) ; le déclencheur ne tire pas deux fois.
- **T4 — la condition partagée : `controls_my_battlefield`.** Grammaire : « *if you control this battlefield* » et
  « *while you [or an ally] control this battlefield* » → une `namedCondition` sur la source (et non une existence) ;
  `MatchesFilterShape` la lit par le contrôle du Battlefield de la source (190.4.a, 190.5), fausse en Base et sur un
  gear attaché. Resource Extractor entre (le jeton Gold vérifié) ; Bushwhack Trap entre : la permission
  `hide_additional_card_here` de Bandle Tree sous `while`, accordée au contrôleur (⚖️ n°4 pour « *or an ally* »).
  Tests : la fin de tour crée le Gold exhausted quand le Battlefield est contrôlé, rien sinon ; une seconde carte se
  cache à ce Battlefield sous Bushwhack Trap contrôlé, refusée sinon.
- **T5 — docblocks et écran.** `BonusDamageShape#deux-cartes-deux-squelettes` n'est pas touché (228) ;
  `ExistenceConditionShape` dit pourquoi « *this battlefield* » n'est plus une existence ; `plateau.md` reçoit ce
  que l'écran ne dessine pas encore (un mode servi non sélectionnable à afficher GRISÉ, une seconde carte cachée au
  même Battlefield).
- **T6 — mesure et documentation** : `make test`, `make stan`, `make cs-check`, `make docs-check`, `make rules-check`
  (recensement en dernier), couverture `var/set-coverage.php` attendue **266 / 1107 / 9** et **RAD 33 · 150 · 9** si
  les cinq entrent (chaque impression qui n'entre pas garde son refus et son coût relu), Lux / Garen graine par graine,
  `riftbound:playbook:derive`, CardAst 2.189 (`docs/CARDAST.md`), ADR 0150 si une lecture change, ancres moteur,
  `make moteur-index`, `make measures-index`.

## ⚖️ à trancher au lancement

**⚖️ n°1 — le coût en Power d'un item de la Chain (Hush).** **A** — la caractéristique **imprimée** de la carte (131.3) :
« *Power cost [A][A] or more* » compte les symboles de Power du coût imprimé ; **B** — ce qui a été **payé** (357.1,
après remises et surcoûts). **Recommandation A** : la 356 modifie un total, jamais une caractéristique, et le texte dit
« *with Power cost* », pas « *that paid* ».

**⚖️ n°2 — l'option conditionnelle (Demon Shade).** **A** — un mode dont la condition est fausse **n'est pas offert** à
l'étape 2 (355.3 : les modes se choisissent « *now* ») ; **B** — offert, et **nié** à la résolution si la condition est
fausse alors. **Recommandation A** : la carte écrit la condition sur l'option pour dire quand elle existe, et un Board
sans case ouverte est exactement celui où l'autre mode n'a pas de destination.

**⚖️ n°3 — la population de « one of them » (Demacian Standard).** **A** — les unités amies qui ont gagné la
désignation d'Attacker **à ce Battlefield dans ce Combat** (le fait, 383.4.e), le déclencheur tiré une fois (383.4.e.2.a) ;
**B** — toute unité amie attaquante ici au moment de la résolution. **Recommandation A** : « *them* » est le sujet du
déclencheur, et une unité arrivée après n'en fait pas partie.

**⚖️ n°4 — « you or an ally » en Duel (Bushwhack Trap).** **A** — lu `self_or_teammate` et **réduit à `self`** par le
moteur, qui est Duel seul (`CLAUDE.md`), le docblock le disant ; **B** — refus nommé tant que le Team mode n'existe pas.
**Recommandation A** : la stance de « *you or allies control* » (Right of Conquest, `TargetPhraseParser`) — moins que
la règle, jamais faux.

## Sortie attendue

Les cinq impressions nommées avec leur test ; `controls_my_battlefield` écrite une fois et lue par deux cartes ; la
population « objets du fait » nommée dans le moteur (`#les-objets-du-fait`) ; CardAst 2.189 ; couverture et Lux / Garen
publiés ; le relevé des **huit refus restants** (228 et 229) refait sur l'arbre livré, chacun avec son refus courant.
**Les quatre ⚖️ sont TRANCHÉS par Raulnet le 2026-10-11, au lancement** : n°1 en **A** (le coût en Power imprimé) ;
n°2 en **A**, précisé — le mode dont la condition est fausse n'est pas sélectionnable mais reste **servi**, pour que
l'écran l'affiche grisé (« *pour la cohérence* ») ; n°3 en **A** (« *si une ou plusieurs unités attaquent ici, tu peux
donner +2 à UNE de ces unités* ») ; n°4 en **A**.

<a id="livree"></a>
## Livrée

**Livrée le 2026-10-11**, sur `eebed467` (le cadrage et ses ⚖️). Les cinq impressions entrent ; **CardAst 2.189**, **schéma
d'état 1.103** ([écart n°1](#ecarts-227)), [ADR 0150](../adr/0150-schema-1-103-et-cardast-2-189-un-mode-garde-et-le-lot-du-fait.md).

- **T1 — Hush.** La borne « *with Power cost [A][A] or more* » est lue sur la cible du `counter` : `matchCostLimit()`
  compte la SUITE de symboles de Power (un par Power, 131.3, un `[A]` vaut un quel que soit le domaine) avant le
  comparateur — `statComparisons: power_cost >= 2`. Le moteur la lisait déjà (`TargetCostBound` `#un-plancher`, le coût
  IMPRIMÉ, ⚖️ n°1 en A). Tests : `[A][A]` et trois symboles ciblables, `[A]` seul et aucun Power non ; le résidu a quitté
  l'artefact (`report-unparsed` 3 → 2).
- **T2 — Demon Shade.** « *Choose X, then choose one —* » devient deux phrases (`SequenceEffectParser`
  `#une-designation-puis-des-modes`) : un `choose`, puis un `choice` dont les modes lisent la liaison ; « *… if there are
  no open battlefields* » est la condition du mode (`#une-option-gardee`, `ChoiceEffectNode.modeConditions`), une
  existence NIÉE de case ouverte (`ExistenceConditionShape` `#aucune-case-ouverte`, `AnOpenBattlefieldExists` — la lecture
  même de la destination « *to an open battlefield* »). Le moteur la compile (`RiftboundEffectCompiler` `#un-mode-garde`,
  `ModeQuestion::$conditions`) et la lit au Board de l'étape 2 : le mode faux reste SERVI, `selectable: false` et sa
  `reason`, hors des actions, refusé en `422` (`RiftboundModeChoice` `#un-mode-garde-reste-servi`, ⚖️ n°2 en A précisé).
  Tests : les deux Boards, la réponse refusée, le `Move` vers la seule case ouverte, et le Move sans case ouverte.
- **T3 — Demacian Standard.** « *one or more* » écrit `at_least 1` (`TargetPhraseParser`) et fait un écouteur de GROUPE
  (`TriggerListener` `#un-sujet-de-groupe`), qui part UNE fois par acte (`RiftboundTriggerDetector` `#un-acte`) — la passe
  de désignations du Cleanup en déclare un (`EmittedEvent::$act`, transitoire). L'item porte le LOT (`EventIdentity`
  `#le-lot`, `eventLot`), « *one of them* » est un `fromAmong` vers `trigger_subject` (`AstAssembler`
  `#un-des-objets-du-fait`) que la désignation lit parmi le lot (`TargetRequirement` `#parmi-les-objets-du-fait`, ⚖️ n°3 en
  A). « *Here* » se compare au Battlefield que le fait NOTE (`#note-ici`). Tests : un lot de deux → une question à deux
  candidates, +2 sur l'une ; un lot d'une → prise d'office ; deux arrivées → deux départs, chacun sur son unité ; une unité
  une fois par lot ; le relu 1.103 ; la tenue fait partir le retour optionnel.
- **T4 — `controls_my_battlefield`.** « *you [or an ally] control this battlefield* » est une condition NOMMÉE dont l'`of`
  est le joueur (`InEffectConditionParser` `#le-battlefield-de-la-source`), lue par le prédicat des cinq Battlefields
  (`ThisBattlefieldIsControlled` `#la-case-de-la-source`, `ControlledBattlefieldShape` `#le-battlefield-de-la-source`) :
  la case d'un objet posé, tenue par son contrôleur ; à sa Base ou attaché, `false`. `Resource Extractor` entre (le Gold
  existait, 187.5) ; `Bushwhack Trap` entre — « *that player* » relu « *you* » sous cette condition
  (`StaticAbilityParser` `#ce-joueur-est-le-controleur`), la permission de `Bandle Tree` (un seul nœud pour les deux,
  `EffectWrapperParser::hideAdditionalCardHere()`) relue sous son « *While* » par `PermissionGrants::maximumOccupancy()`,
  « *or an ally* » réduit au contrôleur (⚖️ n°4 en A). Tests : le Gold épuisé quand la case est à lui, rien quand elle est à
  l'adversaire ou que le gear est à sa Base ; une seconde carte se cache sous le gear contrôlé, refusée (107.3.b) sinon.
- **T5 — docblocks et écran.** `ExistenceConditionShape` `#ce-battlefield-nest-pas-une-existence` ; `plateau.md`
  `#un-mode-grise-a-lecran` et `#deux-cartes-cachees-a-lecran`. Zéro ligne de JS.
- **T6** — ci-dessous ([Mesures](#mesures)).

<a id="ecarts-227"></a>
### Écarts au cadrage, nommés

1. **Un schéma d'état 1.103, que le cadrage n'attendait pas.** Un lot de deux unités doit survivre entre la pose de la
   capacité et la réponse du contrôleur — un item Pending se sérialise entre deux requêtes —, et rien du plateau ne le
   redérive : relire « les attaquantes amies ici » offrirait une unité arrivée APRÈS l'acte, ce que le ⚖️ n°3 exclut. La
   clef `eventLot` (ABSENTE sous deux objets) est la seule donnée ajoutée ; l'acte, lui, est transitoire. ADR 0150.
2. **La couverture se lit 263 / 1 110 / 9 et RAD 30 · 153 · 9, et non 266 / 1 107 / 9 et 33 · 150 · 9** : les cinq entrent,
   mais les trois gears (`Resource Extractor`, `Bushwhack Trap`, `Demacian Standard`) sont « *exécutables sans effet* » —
   leur texte est fait de capacités, aucun effet de jeu —, la colonne de tout gear `[Deploy]`. Les refusées tombent bien de
   14 à 9.
3. **Sans case ouverte, le premier mode de `Demon Shade` reste sélectionnable** (le cadrage : « *sans case ouverte, seul
   le second mode est sélectionnable* »). Aucune règle ne rend non choisissable un Move sans destination : la 355.8 borne
   les CIBLES, et une destination n'en est pas une (451.1) ; résolu, il ne déplace rien (359.3.e.6, testé). Seul le mode
   que la carte GARDE est grisé.
4. **La question de mode se pose même quand un seul mode est sélectionnable** — la 355.10.d.2 (« *une question à une
   réponse ne se pose pas* ») cède à la précision du ⚖️ n°2 : un mode servi grisé est une entrée de la question. Un siège
   CPU y répond `only_legal_action`, sans politique.
5. **« *One or more* » touche onze autres impressions** (discard, recycle, stun, mort : `ogn-202` ×2, `ogn-235`, `ogn-261`,
   `ogn-306` ×2, `rad-131`, `sfd-203`, `sfd-237` ×2, `sfd-250`) : leur artefact écrit `at_least 1`, elles restent
   jouables, et partent comme avant — leurs faits ne déclarent aucun acte, donc chacun est le sien. Deux cartes défaussées
   par une même instruction font donc toujours partir « *When you discard one or more cards* » deux fois : l'acte d'un
   discard, d'un recycle, d'un stun ou d'une mort n'est pas écrit (hors périmètre).
6. **Les cinq Battlefields « *while you control this battlefield* »** (`sfd-208`, `sfd-211`, `sfd-213`, `unl-211`,
   `ven-161`) écrivent désormais `controls_my_battlefield` : même prédicat, toujours jouables. Le cadrage nommait
   `MatchesFilterShape` comme lecteur : c'est `ControlledBattlefieldShape`, qui lisait déjà la même phrase.
7. **Le second déclencheur de `Demacian Standard` ne partait PAS** (le cadrage : « *déjà lu* ») : compilé, il comparait
   « *here* » par participation, et un gear posé n'est pas un participant de la tenue. `#note-ici` le corrige pour tout
   sujet « *here* » qui n'est pas « *me* » quand le fait note sa Location — la désignation (que le Cleanup note
   désormais, `EventFact::At`, clef existante) et la tenue (`ScoreHolds`).
8. **Le test de `Hush` porte sur la contrainte** (`admitsPrintedCost`, la forme de celui de `Defy`), pas sur une Chain
   montée : la lecture du coût imprimé d'un item est celle que `Defy` tient déjà.

<a id="mesures"></a>
## Mesures

<a id="releve-dentree-227"></a>
### Le relevé d'entrée (`eebed467`)

Couverture **261 / 1 107 / 14**, **RAD 28 · 150 · 14**, cinq Sets publiés à 0 refusée ; `make ast-report` 16 / 3 / 25.
Les cinq impressions, refus mot pour mot : `rad-041-167` Hush `unparsed_context` · `counter` ; `rad-102-167` Demon Shade
`targeting_effect` · `choose:unrecorded_restriction` ; `rad-156-167` Demacian Standard `targeting_effect` ·
`modifier:filter:no_type` ; `rad-052-167` Resource Extractor `unsupported_node` · `conditional:existence:reference` ;
`rad-108-167` Bushwhack Trap `unsupported_ability` · `unresolved`. Aucune liste de `Resources/Decks/*.txt` ni scénario de
`tests/js/e2e/scenarios/` ne porte l'une d'elles.

<a id="couverture-227"></a>
### La couverture — `riftbound:effects:coverage` et `var/set-coverage.php`

| | avant (`eebed467`) | après |
|---|---|---|
| Global (avec effet / sans effet / refusées) | 261 / 1 107 / 14 | **263 / 1 110 / 9** |
| RAD | 28 · 150 · 14 | **30 · 153 · 9** |
| OGN · OGS · SFD · UNL · VEN | 0 refusée | **0 refusée** (inchangés : 84·269, 9·15, 45·243, 54·234, 41·196) |

Carte par carte, **cinq** lignes changent et ce sont les cinq : Hush et Demon Shade entrent avec effet, les trois gears
sans ([écart n°2](#ecarts-227)).

<a id="ast-227"></a>
### La grammaire — `make ast-report` et le diff de corpus

`report-unresolved` **16 → 15** (Bushwhack Trap), `report-unparsed` **3 → 2** (Hush), `report-gaps` **25 → 21** cas (5
catégories) : `SILENT_DISCARD` 3 → 1 sites — `InEffectConditionParser::existenceQualifier` (6 cartes, les cinq
Battlefields et Resource Extractor) et `SequenceEffectParser::chooseObjectQualifier` (Demon Shade) sont sortis. Le diff de
corpus contre `eebed467` (liaisons canonisées, schéma ignoré) est **21 artefacts** : les 5, les 11 « *one or more* »
([écart n°5](#ecarts-227)), les 5 Battlefields ([écart n°6](#ecarts-227)).

<a id="cpu-227"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

L'« avant » est REJOUÉ sur une copie détachée de `eebed467` (`var/base` : `git archive`, son autoload, ses artefacts et
son index régénérés), sur la même base de données.

| Paire | avant `eebed467` (V / D, pas, cartes jouées) | après T3/T4 (`7af91b81`) | après (code commité) | Graines déplacées |
|---|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | **12-18, 21 614, 1 284** | aucune — `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` |

**L'écart est nul**, graine par graine, et la sortie entière est identique ligne à ligne hors durée (481,9 s avant, 483,2 s
après T3/T4, 454,9 s après). **0 gel** (« Terminées 30/30 », « sans gagnant : 0 »). Aucune des deux listes ne porte l'une
des 21 impressions dont l'artefact a changé ; la note de Location sur les désignations et `#note-ici` ne déplacent rien.
`riftbound:playbook:derive` : 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne, 0 refusé.

<a id="gardes-227"></a>
### Les gardes d'avant de rendre

`make test` **4 516 tests** (4 501 sur `eebed467`, +15 : `RadianceRefusalsFiveGrammarsTest` 6, `RadianceGroupTriggerAndControlTest`
9), vert — 3 *PHPUnit Notices*, dont aucune ne vient des deux fichiers de la task (`--display-phpunit-notices`) ; `make stan` sans erreur, `phpstan-baseline.neon` inchangé ; `make cs` ;
`make docs-check` ; `make rules-check` (recensement régénéré en dernier commit, aucun numéro inexistant de plus que `eebed467` — un numéro d'avant RUP5 recopié dans un docblock et un numéro de task lu comme une règle ont été corrigés avant). Remesurés dans le même commit que ce qui
les déplace : `RiftboundPlayableCardsTest` (la liste jouable avec une unité gagne `rad-052`, `rad-102`, `rad-108` — les deux
gears entrent dans `DEPLOY_GEARS`, `Demon Shade` dans `TARGETED_SPELLS` — et les auditeurs de désignation `rad-156`),
`RefusalCodeTest` (un second site `ActionNotOffered` dans `RiftboundModeActions`, le mode servi non sélectionnable).

<a id="releve-des-refus-rad-227"></a>
## Le relevé des huit refus restants (plan 33), sur l'arbre livré

`var/set-coverage.php` : **RAD 30 · 153 · 9** — `Neeko, Blending In` (rad-167-167, `unsupported_ability` ·
`static:condition:unresolved`, [task-221](task-221-neeko-blending-in-trois-legendes-declarees-a-la-construction.md)) et les
huit des tasks 228 et 229, refus mot pour mot, inchangés depuis `eebed467` :

| Task | Impression | Nom | Refus courant |
|---|---|---|---|
| 228 | rad-023-167 | Ziggs, Short-Fused | `unsupported_ability` · `unresolved` |
| 228 | rad-023a-167 | Ziggs, Short-Fused | `unsupported_ability` · `unresolved` |
| 228 | rad-136-167 | Dockside Lock-Up | `unsupported_node` · `cost_gated:kill` |
| 228 | rad-142-167 | Hexplosive Minefield | `unparsed_context` · `kill` |
| 228 | rad-064-167 | Scrutinizing Scope | `unsupported_node` · `unresolved` |
| 229 | rad-020-167 | Mordekaiser, Twice Slain | `unsupported_ability` · `unresolved` |
| 229 | rad-020a-167 | Mordekaiser, Twice Slain | `unsupported_ability` · `unresolved` |
| 229 | rad-062-167 | Gravity Field | `unsupported_ability` · `unresolved` |

Un point pour la task-228, que cette task a rencontré : un « *one or more* » de discard, recycle, stun ou mort part toujours une
fois par fait ([écart n°5](#ecarts-227)) — l'acte que `#un-acte` sait porter n'est déclaré que par la passe de désignations.

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md` — `#un-mode-garde`.
- `src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md` — `#la-case-de-la-source`.
- `src/Plugin/Riftbound/.agent/moteur/13-permissions.md` — `#une-cachee-de-plus-sous-condition`.
- `src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md` — `#les-objets-du-fait`.
- `src/Plugin/Riftbound/.agent/plateau.md` — `#un-mode-grise-a-lecran`, `#deux-cartes-cachees-a-lecran` (zéro JS).
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.103** de la table des versions.
- `docs/CARDAST.md` — `#un-mode-garde-et-un-groupe` (2.189).
- `docs/adr/0150-schema-1-103-et-cardast-2-189-un-mode-garde-et-le-lot-du-fait.md`, et les index régénérés (`make
  adr-index`, `make moteur-index`, `make measures-index`).
