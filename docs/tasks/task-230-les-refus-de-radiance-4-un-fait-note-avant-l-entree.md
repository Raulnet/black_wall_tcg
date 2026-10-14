# Task 230 — Les refus de Radiance (4/6) : un fait noté avant l'entrée, que le lecteur reçoit

**Cadrée le 2026-10-14** au commit de l'import de la galerie complète de Radiance (`93ceb72e` : 27 cartes RAD, corpus
1 410 impressions, **267 / 1131 / 11**, **RAD 34 · 174 · 11**, les cinq autres Sets à 0 refusée), première du **plan 34**
(`#plan-34` ci-dessous : les dix refus neufs, groupés par ce qu'ils partagent). Numérotation **RUP5** partout (relue au
`grep -nE "^NNN\."` dans `document/sections/`). Les numéros libres : **ADR 0153, schéma d'état 1.106, CardAst 2.192** — cette
task attend un **CardAst 2.192** (un sujet relatif « *units you play to battlefields you control* » devant « *enter ready* » ;
un montant lié à l'objet d'un coût additionnel payé) et **aucun schéma d'état** : tout ce qu'elle relit existe déjà dans l'item
de Chain (`#schema-230`) ; l'ADR 0153 porte la décision. **⚖️ n°1 tranché B précisé, n°2 tranché A** (Raulnet, 2026-10-14, `#arbitrages-230`).

Règles des plans 29 à 33 inchangées : code générique (écrit pour X, jamais pour la carte imprimée), relevé d'entrée refait au
lancement, une carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de JS (une
remontée d'écran va dans `plateau.md`), `riftbound:game:measure` rejoué et l'écart Lux / Garen publié graine par graine,
`riftbound:playbook:derive` rejoué en T6. **Aucun schéma sans l'avoir nommé d'abord** : si l'agent trouve qu'un fait doit être
stocké qu'aucune forme existante ne porte, il le dit au relevé d'entrée avant d'écrire.

<a id="plan-34"></a>
## Le plan 34 — les dix refus neufs, en trois tasks et une déjà cadrée

Relevé sur `main` `93ceb72e` (`var/set-coverage.php`, corpus 1 409) : **RAD 34 · 174 · 11**. Les 11 impressions sont 9 noms ;
Neeko a sa task ([221](task-221-neeko-blending-in-trois-legendes-declarees-a-la-construction.md), cadrée non planifiée, trois
⚖️ à poser). Les 10 autres se groupent par **ce qu'elles partagent**, et non par rang : trois d'entre elles relisent un fait
noté avant l'entrée que le lecteur d'entrée ne reçoit pas, trois sont des grammaires sur une mécanique déjà prête, deux
interceptent un GESTE du moteur (épuiser, channeler) à son site. Aucune n'est écartée ; l'ordre va du moins cher au plus cher.

| Task | Impressions | Noms | Noyau | Règles |
|---|---|---|---|---|
| **230** (celle-ci) | 4 | Incorrigible Construct, The Exile ×2, Spirit of the Forge | un fait de la finalisation (ce qu'on a montré, la case visée, l'objet rendu en coût) relu à l'ENTRÉE ou par la déclenchée de pose | 832, 369.3, 416, 356.2.b, 190.4, 174.6 |
| **231** | 3 | Burn Away, Remember the Fallen, Angler Wyrm | trois grammaires sur des mécaniques prêtes : une disjonction de FILTRES de cible, N jeux limités à deux plafonds depuis le Trash, un adversaire qui déplace le sien vers la case de la source | 355.13, 420.3, 428, 441, 451, 359.3.e.6 |
| **232** | 3 | Seraphine ×2, Seraphic Wyvern | deux GESTES interceptés à leur site : un acte d'épuisement compté (et le Move simultané, 144.3), le Channel remplacé partout où il se fait | 144.3, 415, 383.3.e, 431, 371 |

Chaque dossier suivant s'écrit au merge du précédent, sur le relevé qu'il rend — le modèle des plans 32 et 33. Les dossiers
231 et 232 sont écrits en même temps que celui-ci (le relevé du moteur est fait pour les dix) ; leurs ⚖️ se posent à Raulnet au
cadrage de chacun, et leur relevé d'entrée se refait au lancement.

## La règle (ce que les quatre cartes demandent, par numéro)

```
832.1.       Show Off is a Passive Ability keyword.
832.1.c.     Show Off is functionally short for "As you play [me/this], you may reveal [Object] from your hand and/or
             pick [Object] from among friendly game objects on the board."
832.1.c.1.   Showing Off one or more Cards or Game Objects in this way can be referenced by linked abilities and
             instructions.
832.1.c.2.   The decision of whether or not to Show Off is made by the controller of the chain item with Show Off
             during the process of finalizing it.
832.1.d.     Linked abilities and instructions can reference information about the shown off object/s.
832.1.d.1.   The information referenced in this way is checked when the card/s in question are shown off during
             finalization. Any later changes to the shown off objects will not be considered.
369.3.       Replacement Effects that apply to a unit as it enters the Board can be identified by describing how the
             unit enters, or by describing a game action that occurs "as" a unit enters.
370.1.c.     Replacement Effects are applied before any qualifying event has actually occurred.
416.2.       "Ready" is a state for Game Objects on the board that other game effects and rules can reference.
178.1.a.1.   If a Game Object is a Unit, regardless of its other types, it […] enters exhausted […].
174.2.b.     Legends are established at the start of a game, and remain in place for the duration of regular play.
             Legends may be Created during the course of play.
174.6.       Legends can have Passive Abilities.
190.4.       Control is established by having Units at a Battlefield at the end of a Showdown or Combat after applying
             the contested status.
190.4.a.     If a player controls Units at a Battlefield, outside of Combat, they maintain Control of that Battlefield
             for as long as they have Units at that Battlefield.
356.2.b.     Optional Additional Costs
356.2.b.1.   Some Optional Costs specified by Passive Abilities on the card being played or another card are
             Non-Mandatory, and must be paid only if the player made the choice to pay them in step 2.
356.4.f.1.   An optional additional cost was "paid" if the player made the decision to pay it. It doesn't matter how
             much the player actually paid.
356.1.c.     Effects that refer to the Base Cost of the card refer to the Printed or Copied Base Cost of said card […].
420.         Play (the Process of Play), 420.3 Limited Play Effects.
```

Et les actions que les corps empruntent, déjà écrites : 416 (Ready), 124 (le retour en main, « *return to its owner's hand* »),
la Might « *this turn* » (475-482, `LayersResolver`).

## Le fait, relu (main `93ceb72e`)

Les quatre artefacts, ce que la grammaire en fait aujourd'hui, ce qui existe déjà dans le moteur, et ce qui manque. Le relevé
vient d'une lecture du code du 2026-10-14 ; l'agent le REFAIT au lancement.

<a id="incorrigible-construct"></a>
**`Incorrigible Construct` (rad-011-167)** — `unsupported_ability` · `replacement:entered_board:condition:named`. « *[Show Off] a
Mech. / I enter ready if you showed off.* » **La grammaire a tout lu** : le mot-clef `show_off` avec son objet (`tags: ["Mech"]`),
et un `replacement` sur `entered_board` (sujet `self`) filtré par la condition nommée `showed_off`, dont le remplacement est
`ready` sur `self`. Le refus vient du compilateur. **Existe** : le Show Off à l'étape 2 (`SuspensionStage::ShowOff`,
`RiftboundShowOffChoice` `#deux-parts`, task-224) ; la note `ChainItem::recordShownOff()` (`SHOWN_OFF_PREFIX`) et
`ChainItem::playFacts()` qui en dérive `EventFact::ShownOff` ; **la condition « *showed off* » a un lecteur unique**,
`ShowedOffShape`, et un prédicat, `ShowedOff`, qui ne lit QUE `$facts->shownOffAt()` et jamais le plateau (`#absente-repond-non`,
832.1.d.1) — trois sites l'appellent (`RiftboundEffectCompiler::predicate()`, `ConditionalAmountShape`,
`TriggerConditionShape` / `TriggerEventConditionShape` `#lobjet-montre`), c'est la voie par laquelle `Gutter Guardian`
(rad-103, « *When you play me, if you showed off, [Add]* ») est exécutable ; l'entrée conditionnelle existe :
`EntryStateShape::read()` → `conditionIn()` → `predicateOf()`, qui accepte Existence, Comparison, Source, NearVictory,
EventOccurred, Xp et `not` (`EntryState` `#la-condition`, `#optionnel` ; Leona Zealot, Towering Pairofant `#un-fait-du-tour`,
Corrupted Dragon `#une-condition-niee`) ; et **une entrée armée par l'étape 2 existe déjà** : `Crescent Guardian` (unl-122) entre
prêt quand son coût additionnel est payé, par `CardAdditionalCost::$entersReady` (`#entrer-pret`) relu dans
`PlayCard::entersReady()` via `AdditionalCost::declaredOn($item)` — l'item de Chain est EN MAIN à ce point. **Manque** : le
compilateur — `EntryStateShape::predicateOf()` n'appelle pas `ShowedOffShape` et tombe sur `refuse('condition:named')` ; le
moteur — même branchée, la condition répondrait toujours `false` : `PlayCard::entersReady()` appelle
`EntryStateResolver::writtenFor()` puis `ownEntryState()`, qui évalue la condition avec `EventFacts::none()`. Il faut faire
passer les faits de l'item (`$item->playFacts()`) jusqu'au lecteur d'entrée — le chemin de Crescent Guardian, généralisé : ce
que la finalisation a noté (832.1.d.1) se lit à l'entrée (369.3, 370.1.c). À confirmer au relevé d'entrée : le Show Off filtré
par tag (« *a Mech* ») passe par `showOffRequirement()` (`requirement(..., zone: Hand, anyCardInZone: true)`), qui devrait
accepter les `tags` — le premier refus a pu en masquer un second.

<a id="the-exile"></a>
**`The Exile` (rad-149-167, rad-173-167, Legend)** — `unsupported_ability` · `unresolved`. « *Units you play to battlefields you
control enter ready.* » La grammaire s'arrête dans `ReplacementAbilityParser` : le gabarit d'entrée exige `subject` puis
`enter` et le sujet relatif « *units you play to battlefields you control* » n'est pas suivi directement de `enter` (`$verbOk`
faux, l.148-160, puis le repli l.167). **Existe** : la passive d'entrée de POPULATION — `EntryStateShape::readFriendly()` et
`grantIn()` produisent `FriendlyEntryState` avec trois prédicats (`#trois-predicats` : `unitsOnly`, `tokensOnly`,
`excludesSource`), une `condition` (`#sous-un-niveau`, Wuju Master « *[Level 11] Your units enter ready* ») et `anyController`
(`#tout-controleur`) ; `EntryStateResolver::grantedEntryState()` et `reaches()` la résolvent, et le balayage `boardObjects()`
**inclut la Legend Zone** (174.6 : une passive de Legend est déjà lue) ; la variante en sort existe (`Confront`, « *Units you
play this turn enter ready* », un `delayed` sur `card_played` et `windowEntryState`, 391.4) ; le contrôle d'une case se lit
(`ControlledBattlefieldShape`, `ThisBattlefieldIsControlled` `#la-case-de-la-source`, task-227 — mais pour la case de la
SOURCE) ; et la destination « *to a battlefield you control* » existe en jeu limité (`Here to Help`, `PlayEffectShape`
`friendly`). **Manque** : la grammaire — le sujet relatif « *units you play to battlefields you control* » devant « *enter ready* »
(CardAst 2.192 : un `FriendlyEntryState` dont la population est « *jouée* » (pas créée, ⚖️ n°1) ET dont la DESTINATION est une
case contrôlée par le siège) ; le compilateur — `readFriendly()` / `grantIn()` n'ont aucune clause « jouée » ni « à une case que
le contrôleur contrôle » (`filter:namedConditions` refuse tout sauf `is_token`, et une condition sur l'ENTRANT est refusée par
principe, docblock l.206-210 — c'est cette doctrine qu'il faut récrire, pas contourner) ; le moteur — `writtenFor()` ne reçoit
pas la destination, alors que `PlayCard::enterTheBoard()` calcule `$location` AVANT `setExhausted(... entersReady(...))` : elle
est disponible et pas transmise. Il faut un prédicat « la case de destination est contrôlée par le siège » (190.4, 190.4.a),
lu à l'entrée, et faire passer le token créé (`CreateToken::forSeat`, `isToken`) par la même passive que la carte jouée (`PlayCard::enterTheBoard`), ⚖️ n°1 en B.

<a id="spirit-of-the-forge"></a>
**`Spirit of the Forge` (rad-066-167)** — `unparsed_context` · `ready`. « *You may return a friendly gear to its owner's hand as an
additional cost to play me. / When you play me, if you paid the additional cost, ready me and give me +[M] this turn equal to
the Energy cost of the gear you returned.* » La grammaire lit le coût (`additional_cost` `optional: true`, `costChoices:
[{kind: return, target: friendly gear, bindingId: cost_binding_24}]`) et la déclenchée (`card_played` · `self`, puis
`conditional(named paid_additional_cost)`, puis `then: ready self`) ; le second verbe tombe en `_unparsedContext` (« *and give
me [M] this turn equal to the Energy cost of the gear you returned* ») — un `ready` qui perd sa moitié : **moins que la carte,
et la couverture le compte refusé exprès**. **Existe** : rendre un gear en coût — obligatoire avec `Legion Quartermaster`
(task-165, `14-…md#rendre-un-gear-en-cout` : `ActivationReturn`, `AdditionalCostShape` `kill`/`exhaust`/`return`,
`PlayCard::returnForCost()` `#rendre-pour-payer`) ; les coûts optionnels (356.2.b : Atakhan, Bard, Akshan
`#la-condition-couvre-tout-leffet`, `AstAssembler::foldPaidCostCondition()`) ; « *if you paid the additional cost* »
(`AdditionalCostWasPaid`, `EventFact::AdditionalCostPaid`, `17-…md#le-cout-paye-est-dans-la-condition`) ; **l'objet du coût
NOTÉ** : `ChainItem::PAID_DESIGNATION` (`#lobjet-du-cout`), écrit par `recordPaidDesignation()` et relu par `StepBinding`
(`#le-rang-du-cout`) — `paidBindingsOfAdditionalCost()` et `comparesToThePaidObject()` au compilateur (Heedless Resurrection,
task-191) ; et les montants dérivés : `DerivedAmount::ofBoundStat(step, DerivedStat::EnergyCost)`, `ofEventObjectStat`
(`#lobjet-du-fait`, Piltovan Guidebot `#le-cout-de-la-carte-jouee`), « *+[M] this turn equal to …* » (`12-…md#un-compte-nu`).
**Manque** : la grammaire — le second verbe « *and give me +[M] this turn equal to the Energy cost of the gear you returned* »,
un `stat_ref energy_cost` dont le référent est le `cost_binding` du coût payé (CardAst 2.192) ; le compilateur —
`paidBindingsOfAdditionalCost()` ne range que `exhaust` et `kill`, pas `return`, et aucun montant « coût imprimé de l'objet du
coût payé » n'est relu par une DÉCLENCHÉE de pose (un item distinct du play) ; le moteur — `returnForCost()` n'appelle PAS
`recordPaidDesignation()`, contrairement à `exhaustForCost()` : le gear rendu n'est pas noté ; et `ChainItem::playFacts()` ne
propage que `ShownOff`, pas l'objet du coût payé, vers le cri `card_played` que la déclenchée relit. Le coût lu est le coût
IMPRIMÉ de la carte rendue (356.1.c, ⚖️ n°2) — un gear token rendu vaut son coût imprimé, zéro.

<a id="ce-qui-est-partage-230"></a>
**Ce qui est partagé.** Trois fois le même trou, à trois lecteurs : **un fait que la finalisation a noté** (ce qu'on a montré,
832.1.d.1 ; l'objet rendu pour payer, 356.2.b ; la case visée par le jeu) **n'atteint pas celui qui le relit** — le lecteur
d'entrée (`EntryStateResolver`, évalué à `EventFacts::none()` et sans destination) ou la déclenchée de pose (`playFacts()` qui
ne porte que `ShownOff`). Le modèle est déjà écrit deux fois : `Crescent Guardian` (le coût payé relu à l'entrée par l'item) et
`Gutter Guardian` (le Show Off relu par la déclenchée par le fait). La task écrit UNE voie : **les faits de l'item de Chain
voyagent jusqu'à l'entrée** (avec la destination), et **tout objet désigné en coût est noté** (pas seulement `exhaust` et
`kill`) et porté dans les faits de pose. Rien n'est stocké de neuf : l'item porte déjà `SHOWN_OFF_PREFIX` et `PAID_DESIGNATION`.

<a id="schema-230"></a>
**Aucun schéma, nommé d'avance.** La note du Show Off (`SHOWN_OFF_PREFIX`) et l'objet du coût payé (`PAID_DESIGNATION`) sont
déjà des clefs de l'item de Chain ; la destination d'un jeu est calculée au moment de l'entrée et ne survit à rien ; l'état
d'entrée est appliqué en une fois. Si l'agent trouve qu'un `return` payé doit se noter sous une forme que `PAID_DESIGNATION`
ne porte pas sans ambiguïté (plusieurs objets rendus, un coût à formes), il le dit au relevé d'entrée — c'est la seule clef
qui pourrait monter (1.106), et elle ne monte pas sans l'avoir dit.

## Tranches

- **T1 — Incorrigible Construct : la condition nommée à l'entrée.** Compilateur : `EntryStateShape::predicateOf()` lit le
  nœud `named` par `ShowedOffShape` (le lecteur unique, `#absente-repond-non`), et refuse toujours par le nom les autres
  conditions nommées. Moteur : `PlayCard::entersReady()` passe les faits de l'item (`$item->playFacts()`) à
  `EntryStateResolver::writtenFor()` / `ownEntryState()` — la généralisation du chemin de Crescent Guardian ; une entrée par
  effet (`CreateToken`, jeu limité) relit ses propres faits ou `none()`, et le docblock dit lequel. Tests : montré un Mech
  de la main → entre prêt ; montré un Mech ami du Board → entre prêt ; rien montré → entre épuisé (178.1.a.1) ; le Mech
  montré quitte la main avant la résolution → entre prêt quand même (832.1.d.1) ; `Gutter Guardian` identique ; relu après
  un snapshot pris entre l'étape 2 et l'entrée.
- **T2 — The Exile : la grammaire et le lecteur de population.** Grammaire : « *Units you play to battlefields you control enter
  ready* » → `FriendlyEntryState` à population « jouée ou token unit créé » (⚖️ n°1 en B) et destination contrôlée (CardAst 2.192 ; Wuju Master,
  Magma Wurm, Confront compilent à l'identique — diff de corpus). Compilateur : `readFriendly()` / `grantIn()` lisent une
  clause de DESTINATION (« *to battlefields you control* ») et une clause d'ORIGINE (jouée ou token créé, ⚖️ n°1 en B) ; le docblock
  « *une condition sur l'entrant est refusée par principe* » est récrit — il dit désormais ce qu'il accepte et pourquoi.
  Moteur : `enterTheBoard()` transmet `$location` à `writtenFor()` ; un prédicat « la case de destination est contrôlée par
  le siège » (190.4.a, lu à l'instant de l'entrée, 370.1.c) ; `grantedEntryState()` l'applique depuis la Legend Zone
  (174.6). Tests : joué à un Battlefield contrôlé → prêt ; à un Battlefield non contrôlé ou contesté → épuisé ; à la Base →
  épuisé ; un token UNIT créé à une case contrôlée → prêt, un token gear → inchangé (⚖️ n°1 en B précisé) ; le contrôle perdu entre la finalisation et l'entrée
  (une réponse qui tue le dernier occupant) → épuisé ; les deux impressions ; Lux / Garen identique (aucun deck ne joue
  The Exile ; `Wuju Master` et `Magma Wurm` relus à l'identique).
- **T3 — Spirit of the Forge : l'objet rendu, noté puis relu.** Grammaire : le second verbe, un `modifier might increase
  this_turn` dont le montant est `stat_ref energy_cost` sur le `cost_binding` du coût payé (CardAst 2.192). Compilateur :
  `paidBindingsOfAdditionalCost()` range `return` avec `exhaust` et `kill` ; un montant « coût imprimé de l'objet du coût
  payé » (`DerivedAmount::ofBoundStat` sur le rang du coût, `DerivedStat::EnergyCost`, 356.1.c) relu par la déclenchée de
  pose. Moteur : `returnForCost()` appelle `recordPaidDesignation()` comme `exhaustForCost()` ; `ChainItem::playFacts()` porte
  l'objet du coût payé vers le cri `card_played` (`EventFacts` `#voyage`) ; le CPU suit la politique existante des coûts
  optionnels (⚖️ n°2). Tests : coût payé en rendant un gear à 3 → readied, +3 [M] ce tour, le gear en main de son
  propriétaire ; coût non payé → rien (ni ready ni Might) ; gear token rendu → +0 ; un gear ADVERSE ne peut pas être rendu
  (« *friendly* », 740.1.a) ; relu après un snapshot entre la pose et la résolution de la déclenchée ; `Legion Quartermaster`,
  `Akshan`, `Heedless Resurrection` identiques.
- **T4 — docblocks et écran.** `EntryStateResolver` (`#les-faits-de-litem`, `#la-destination`), `EntryStateShape`
  (`#une-condition-sur-lentrant`, récrit), `ChainItem` `#lobjet-du-cout` (trois genres notés), `PlayCard`
  `#rendre-pour-payer` ; `plateau.md` reçoit ce que l'écran ne dessine pas encore (un gear rendu à la pose, affiché nulle
  part ; une Legend dont la passive fait entrer prêt). Zéro ligne de JS.
- **T5 — mesure et documentation** : `make test`, `make stan`, `make cs-check`, `make docs-check`, `make rules-check`
  (recensement en dernier), couverture `var/set-coverage.php` attendue **à 7 refusées RAD** si les quatre entrent (les
  colonnes « avec effet » / « sans effet » se lisent au relevé, comme la 228 et la 229 l'ont appris : une unité à passive
  d'entrée est « sans effet »), Lux / Garen graine par graine, `riftbound:playbook:derive`, CardAst 2.192 (`docs/CARDAST.md`),
  ADR 0153, ancres moteur (`07-etat-dentree-replacement-retardees.md` pour l'entrée, `14-…md` pour le coût rendu) et
  `make moteur-index`, `make adr-index`, `make measures-index`. Le relevé de sortie : **RAD à 7 refusées** (Burn Away, Remember
  the Fallen, Angler Wyrm → 231 ; Seraphine ×2, Seraphic Wyvern → 232 ; Neeko → 221), et le diff de corpus — attendu 4
  artefacts (les quatre cartes), `Guardian Angel` et consorts inchangés.

<a id="arbitrages-230"></a>
## ⚖️ — les deux tranchés (Raulnet, 2026-10-14)

**⚖️ n°1 — « *Units you play* » : un token créé entre-t-il prêt ?** **A** — non : « *play* » est le Process of Play (420) et un
token est CRÉÉ (440, 174.2.b distingue « *played* » de « *Created* ») ; `CreateToken::forSeat` ne passe pas par la passive. **B** —
oui : lire « *units you play* » comme « *units that enter under your control* », plus que la carte. **Recommandation A** : le
règlement sépare les deux verbes et le moteur aussi (`isToken`) ; Explosimian joue ses Bombs (« *play three Bomb gear tokens* »,
420.3) — ceux-là sont JOUÉS et des gears, pas des unités : hors population par le type, pas par le verbe.
**Tranché B, précisé** (Raulnet, 2026-10-14 : « *Oui pour un Token Unit* ») : un token UNIT créé sous le contrôle du siège à un
Battlefield qu'il contrôle entre prêt comme une unité jouée — « *units you play* » couvre ce qui entre sous mon contrôle à cette
case, carte ou token ; un token GEAR (les Bombs) reste hors population par le TYPE, jamais par le verbe. `CreateToken::forSeat`
passe donc par la même passive que `PlayCard::enterTheBoard()`, avec sa destination ; le docblock le dit.

**⚖️ n°2 — ce que le CPU fait du coût optionnel de Spirit of the Forge (ADR 0065).** **A** — la politique existante des coûts
additionnels optionnels s'applique telle quelle (celle d'Atakhan / Bard / Akshan), aucune politique neuve : si elle décline,
Spirit of the Forge entre épuisé sans bonus, l'aveu se lit au journal. **B** — une politique dédiée : rendre le gear ami de plus
faible coût imprimé s'il y en a un. **Recommandation A** : une task de mécanique livre le MÉCANISME ; rendre un gear pour +X
est un calcul de plan, que les simulations trancheront. À confirmer au relevé d'entrée : ce que cette politique fait
aujourd'hui (le nom de `decided_by`).
**Tranché A** (Raulnet, 2026-10-14, au lancement) : la politique existante des coûts additionnels optionnels s'applique telle
quelle, aucune politique neuve pour Spirit of the Forge ; quand elle décline, l'unité entre épuisée sans bonus et le journal
porte le `decided_by` de cette politique — rendre un gear pour +X est un calcul de plan, que les simulations trancheront.

## Sortie attendue

Les quatre impressions nommées avec leur test ; les faits de l'item de Chain atteignent le lecteur d'entrée (avec la
destination) et la déclenchée de pose (avec l'objet du coût payé, pour `return` comme pour `exhaust` et `kill`), écrit une
fois pour toute entrée conditionnelle et toute déclenchée « *if you paid* » ; CardAst 2.192, ADR 0153, aucun schéma (sauf
nommé au relevé d'entrée) ; couverture et Lux / Garen publiés ; **RAD à 7 refusées** sur l'arbre livré, chacune avec son refus
courant.

## Hors périmètre

- Les six autres refus du plan 34 ([231](task-231-les-refus-de-radiance-5-trois-grammaires-sur-des-mecaniques-pretes.md),
  [232](task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md)) et `Neeko` (task-221).
- Une entrée conditionnelle à une condition nommée AUTRE que `showed_off` : refusée par le nom, comme aujourd'hui.
- Un coût à FORMES (827.1.c.3, `CardCost::$alternatives`) dont une forme rend un objet : noté si `PAID_DESIGNATION` le porte
  sans ambiguïté, nommé sinon (`#schema-230`).

<a id="mesures"></a>
## Mesures

<a id="releve-dentree-230"></a>
### Le relevé d'entrée — `de95d555`

`make effects-coverage` : **267 / 1 131 / 11** ; `var/set-coverage.php` : **RAD 34 · 174 · 11**, les cinq autres Sets à 0
refusée (OGN 84·269, OGS 9·15, SFD 45·243, UNL 54·234, VEN 41·196). Les quatre de cette task, refus mot pour mot :
`rad-011-167` Incorrigible Construct `unsupported_ability` · `replacement:entered_board:condition:named` ; `rad-149-167` et
`rad-173-167` The Exile `unsupported_ability` · `unresolved` ; `rad-066-167` Spirit of the Forge `unparsed_context` ·
`ready`. Les sept autres sont ceux du plan 34 (231, 232, 221), inchangés.

Ce que le relevé du cadrage disait, relu sur le code :

- **Incorrigible Construct** — confirmé : `EntryStateShape::predicateOf()` n'appelle pas `ShowedOffShape`, et
  `EntryStateResolver::ownEntryState()` évalue la condition à `EventFacts::none()`. Le filtre de la condition est vide
  (`of.filter: {}`), lisible par `ShowedOffShape` ; l'objet du Show Off porte `tags: ["Mech"]`, que `showOffRequirement()`
  lit par le lecteur de cibles commun (à vérifier au premier passage, le refus courant le masque).
- **The Exile** — confirmé : `ReplacementAbilityParser::parse()` lit le sujet « *units* » puis bute sur `you` (`$verbOk`
  faux). Le vocabulaire du sujet porte déjà `location: controlled_battlefield` (2.165) ; ce qui manque est la clause
  d'ORIGINE (« *you play* »), qu'aucune restriction ne dit — d'où le **CardAst 2.192** annoncé. `PlayCard::enterTheBoard()`
  calcule `$location` avant l'état d'entrée et ne la transmet pas ; `CreateToken::forSeat()` reçoit sa case et ne la
  transmet pas non plus.
- **Spirit of the Forge** — confirmé, avec deux précisions. La grammaire bute DEUX fois : « *the Energy cost of the gear
  you returned* » n'a aucune forme dans `ModifierGrantParser::matchEqualToPossessedStat()` (seul le génitif « *that spell's
  Energy cost* » y est lu), et la durée imprimée AVANT « *equal to* » n'y est pas sautée. Le moteur : `returnForCost()`
  n'appelle pas `recordPaidDesignation()`, et la déclenchée de pose est un AUTRE item que le play — l'objet du coût ne
  l'atteint que par le cri `card_played`.

<a id="schema-230-nomme"></a>
**Un schéma d'état monte, nommé ici avant d'écrire : 1.106.** `#schema-230` prévoyait que `PAID_DESIGNATION` suffise ;
il suffit pour l'ITEM du play, pas pour la déclenchée de pose, qui ne relit que la charge utile de son cri (`EventFacts`
`#voyage`, 337.2 — la règle qui a fait porter `shown_off` au cri en 1.102). Le seul chemin qui ne relise pas un autre
item de la Chain est un **fait** de plus sur le cri : `EventFact::PaidDesignation` (`paid_designation`, l'instance que le
coût a désignée), dérivé par `ChainItem::playFacts()` de la clef existante, et relu par la déclenchée comme son propre
`paidDesignation()`. Une valeur qu'un payload peut désormais PORTER (`EventFacts` d'un `PendingTrigger`, d'un `ChainItem`,
du registre du tour) est une montée de version (`.agent/database.md`, première règle), et la relecture d'une clef
inconnue LÈVE déjà (`EventFacts::__construct()`). `PAID_DESIGNATION` elle-même ne change pas de forme : un coût
additionnel de la carte ne désigne qu'un objet au corpus (le `return` de Spirit of the Forge, le `kill` de Heedless
Resurrection), et un coût à FORMES dont une forme rend un objet n'a aucun occupant (hors périmètre, inchangé).

**⚖️ n°2, ce que la politique fait aujourd'hui** : aucune politique n'est dédiée aux coûts additionnels optionnels d'un
JEU. L'offre de la phase principale porte la forme nue PUIS une forme par coût déclarable (`RiftboundTurnActions`,
« *`null` en tête* »), et le défaut de `deck_plan`, `first_play_then_first_move`, prend la première action `Play` — la
forme nue. Le CPU déclinera donc le coût de Spirit of the Forge : l'unité entre épuisée, sans bonus, et le journal porte
le `decided_by` de la politique de phase principale. Aucune ligne de politique n'est écrite (⚖️ n°2 en A).

<a id="ecarts-230"></a>
### Les écarts au cadrage, nommés

1. **Le schéma d'état monte à 1.106**, nommé au relevé d'entrée avant d'écrire (`#schema-230-nomme`) : le fait
   `paid_designation` d'`EventFacts`. `PAID_DESIGNATION` portait l'objet pour l'item du PLAY ; la déclenchée de pose est un
   autre item, qui ne relit que la charge utile de son cri (337.2). La clef de l'item ne change pas de forme.
2. **Le cri `card_played` d'un permanent attend l'objet de son coût** (`PlayCard` `#le-cri-attend-lobjet-du-cout`), ce que
   le cadrage ne disait pas : le cri d'un permanent partait à la POSE, avant l'étape 4 où le gear est rendu, donc aucun fait
   posé au paiement ne pouvait l'atteindre. Le modèle est celui de `[Show Off]` (`#le-cri-attend-le-montre`, task-224) :
   le cri part quand l'objet est désigné (420.4.a, le play se complète à la finalisation). Il touche tout permanent dont le
   play PAIE un coût de carte qui désigne (`return`, `kill`, `exhaust`, obligatoire ou déclaré) — `Legion Quartermaster`
   au corpus ; son test et la remesure Lux / Garen sont inchangés.
3. **Le diff de corpus est 3 artefacts, pas 4** : `rad-066-167`, `rad-149-167`, `rad-173-167`. L'artefact d'`Incorrigible
   Construct` était déjà complet (« *La grammaire a tout lu* », `#incorrigible-construct`) ; son refus venait du
   compilateur seul. `Wuju Master`, `Magma Wurm`, `Confront`, `Firebrand Raider` : identiques au byte (liaisons canonisées).
4. **« *Le contrôle perdu entre la finalisation et l'entrée (une réponse qui tue le dernier occupant) → épuisé* »** n'est
   pas constructible : un permanent RÉSOUT à sa finalisation (337.2), aucune réponse ne s'intercale entre le choix de la
   case et l'entrée — et la 190.4.c ne retire le contrôle d'une case vide qu'à l'état Open. Le test tient la lecture à
   l'instant de l'entrée au résolveur (contrôleur retiré, contrôlé par l'autre siège, contesté par l'entrant) et en partie
   intégrée (une case conquise avant le jeu fait entrer prêt).
5. **« *contesté* »** se lit par la 190.5 (« *Control is a constant state* ») : une case contestée par le siège qui joue
   n'est pas à lui (elle est sans contrôleur ou à l'autre siège) et l'unité entre épuisée ; une case que le siège contrôle
   et que l'ADVERSAIRE conteste reste la sienne et l'unité entre prête. La lecture est celle de
   `ThisBattlefieldIsControlled` `#la-case-de-la-source`.
6. **Le test « *le Mech montré quitte la main avant la résolution* » se construit sur l'item** : un permanent résout à sa
   finalisation, et le pool ne peut pas baisser au milieu d'un choix (337.1 lève). L'item noté à l'étape 2 est relu d'un
   snapshot (`ChainItem::fromArray()`), le Mech parti, et ses faits passés au lecteur d'entrée ; les chemins joués
   (montré de la main, montré du Board, décliné) sont intégrés.
7. **La clause d'ORIGINE est écrite et lue, et ne filtre rien à l'exécution** : `entry_origin: played` (CardAst 2.192) est
   exigée par le compilateur avec la destination (`EntryStateShape` `#une-condition-sur-lentrant`), mais ⚖️ n°1 en B fait
   couvrir à « *you play* » les DEUX sites d'entrée qui interrogent la passive (le play, la création). Un troisième site
   d'entrée devrait dire ce qu'il est.
8. **« *the Energy|Power cost of <objet>* » est lu pour X** (`ModifierGrantParser::matchTheCostOf()`), avec ou sans
   « *you <verbe de coût>* » : aucune autre carte du corpus ne l'écrit sous un grant, le diff le dit.
9. **⚖️ n°2 en A, mesuré au code et non en partie** : aucune des deux listes Lux / Garen ne porte Spirit of the Forge ; la
   politique qui déclinera est `first_play_then_first_move` (la forme nue en tête de l'offre, `#releve-dentree-230`).

<a id="couverture-230"></a>
### La couverture — `riftbound:effects:coverage` et `var/set-coverage.php`

| | avant (`de95d555`) | après |
|---|---|---|
| Global (avec effet / sans effet / refusées) | 267 / 1 131 / 11 | **267 / 1 135 / 7** |
| RAD | 34 · 174 · 11 | **34 · 178 · 7** |
| OGN · OGS · SFD · UNL · VEN | 0 refusée | **0 refusée** (inchangés) |

Les quatre entrent « exécutables sans effet » (une unité à passive d'entrée, une Legend, une unité à déclenchée de pose ;
la colonne des capacités). **Relevé de sortie, RAD à 7 refusées**, chacune avec son refus courant : `Angler Wyrm`
(rad-113-167) `unsupported_node` · `unresolved`, `Burn Away` (rad-124-167) `unparsed_context` · `banish`, `Remember the
Fallen` (rad-135-167) `unparsed_context` · `play` → task-231 ; `Seraphine, Inspiring` (rad-065-167, rad-065a-167)
`unsupported_ability` · `unresolved`, `Seraphic Wyvern` (rad-092-167) `unsupported_ability` · `unresolved` → task-232 ;
`Neeko, Blending In` (rad-167-167) `unsupported_ability` · `static:condition:unresolved` → task-221.

<a id="ast-230"></a>
### La grammaire — rapports et diff de corpus

`report-unresolved` **13 → 11** diagnostics (The Exile ×2), `report-unparsed` **3 → 2** cartes (Spirit of the Forge),
`report-gaps` **20 → 17** cas (5 catégories). Diff de corpus contre `de95d555` (liaisons canonisées, schéma ignoré) :
**3 artefacts** — rad-066-167, rad-149-167, rad-173-167.

<a id="cpu-230"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

L'« avant » est rejoué sur l'arbre `de95d555` + le relevé (aucune ligne de `src/` touchée), l'« après » sur `c99f800e`, la
même base jetable (`black_wall_tcg_measure`, reconstruite avant chacun).

| Paire | avant `de95d555` (V / D, pas, cartes jouées) | après | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` |

**L'écart est nul**, graine par graine, et la sortie est identique ligne à ligne hors durée (396,7 s avant, 378,6 s
après). **0 gel** (« Terminées 30/30 », « sans gagnant : 0 »). Aucune des deux listes ne porte les quatre impressions ;
les faits passés au lecteur d'entrée, la destination, le cri différé d'un permanent qui paie un coût désignant et
le fait `paid_designation` ne déplacent rien.

<a id="gardes-230"></a>
### Les gardes d'avant de rendre

`make test` **4 573 tests** (4 561 sur `de95d555`, +12 : `RadianceEntryFactsTest`), vert — 3 *PHPUnit Notices*, celles
d'avant ; quatre listes de garde suivent les cartes entrées (`RiftboundPlayableCardsTest` ×2 : rad-011 et rad-066 jouables ;
`TriggerSubjectTest` : la restriction `entry_origin` ; `RiftboundRecursionProfilerTest` : 112 `role: self`, Spirit of the
Forge se lit). `make test-suites-check` (3 619 + 297 + 523 + 134) ; `make stan` sans erreur, `phpstan-baseline.neon`
inchangé ; `make cs-check` ; `make js-test` (287) ; `make docs-check` ; `make rules-check` (recensement régénéré en
dernier). `riftbound:playbook:derive` : 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne, 0 refusé.

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md` — `#les-faits-de-litem-a-lentree`,
  `#la-destination-de-lentree`.
- `src/Plugin/Riftbound/.agent/moteur/14-couts-additionnels.md` — `#lobjet-rendu-relu-par-la-pose`.
- `src/Plugin/Riftbound/.agent/plateau.md` — `#un-gear-rendu-a-la-pose`, `#une-legende-qui-fait-entrer-pret` (zéro JS).
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.106** de la table des versions.
- `docs/CARDAST.md` — `#un-fait-note-avant-lentree` (2.192).
- `docs/adr/0153-schema-1-106-et-cardast-2-192-un-fait-note-avant-lentree.md`, et les index régénérés (`make adr-index`,
  `make moteur-index`, `make measures-index`).
