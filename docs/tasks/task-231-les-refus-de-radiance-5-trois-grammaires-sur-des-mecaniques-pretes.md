# Task 231 — Les refus de Radiance (5/6) : trois grammaires sur des mécaniques prêtes

**Cadrée le 2026-10-14** avec la [task-230](task-230-les-refus-de-radiance-4-un-fait-note-avant-l-entree.md#plan-34) (deuxième
du **plan 34**), sur le relevé de l'import `93ceb72e` (**267 / 1131 / 11**, **RAD 34 · 174 · 11**) ; **le relevé d'entrée se
refait au lancement**, sur ce que la 230 aura rendu (attendu : RAD à 7 refusées). Numérotation **RUP5** partout. Les numéros
libres après la 230 (mergée `cd7649ba`, 2026-10-14, qui a pris le schéma 1.106) : **ADR 0154, schéma d'état 1.107, CardAst 2.193** — cette task attend un
**CardAst 2.193** (une disjonction de FILTRES de cible ; un postnominal « *, each with <coût> and <coût>* » sur un jeu
limité ; le modal « *they must* ») et, **au plus**, un schéma à UNE clef (`#schema-231` : la file des jeux limités qui restent,
si elle doit survivre à un snapshot) ; l'ADR 0154 les porte. **Les trois ⚖️ sont TRANCHÉS A** (Raulnet, 2026-10-14, au merge de la 230 — `#arbitrages-231`).

Règles des plans 29 à 34 inchangées (code générique, relevé d'entrée, refus nommés, ADR 0065, zéro JS, Lux / Garen graine par
graine, playbooks en dernière tranche, aucun schéma non nommé d'avance).

## La règle (ce que les trois cartes demandent, par numéro)

```
355.8.       In order to put a spell or ability on the chain, valid choices must be made for all targets.
355.13.      If a card specifies that a player chooses "any number" or "up to" some number of Game Objects to be
             affected, they may choose any number of available targets, including zero.
359.3.e.6.   Instructions that can't be followed because of illegal targets, or because they reference information
             that is unavailable, are considered Ignored. Instructions that can't be followed for any other reason
             are Negated.
359.3.e.11.  Instructions that can be partially followed are followed as much as possible and negated otherwise.
420.3.       Game effects may result in cards being Played as part of their resolution.
420.3.b.     Treat all steps of Play as normal, except as noted by the game effect instructing this Limited Play Effect.
420.3.b.1.   Such game effects may specify choices or effects such as alternate costs, ignored costs, play locations,
             targets, or other choices or effects normally made or processed during Finalization.
420.3.c.     If there are no eligible cards to Play when instructed to Play in this manner, then nothing happens and
             resolution continues.
356.1.b.1.   If a card allows a player to play a card "ignoring its cost," its base Energy cost and base Power cost are
             set to zero.
356.1.c.     Effects that refer to the Base Cost of the card refer to the Printed or Copied Base Cost of said card […].
428.1.       Banishing is the action of placing a card from any other zone into Banishment.
428.5.       This action is formatted as "Banish [one or more permanents or cards]."
441.1.       Burning is the act of moving cards from the top of a player's Main Deck to their trash.
451.         Spells, Abilities, or other effects may cause a Move to occur.
451.1.       The source of the Move will provide details on any restrictions on legality for Destination.
451.2.       Units cannot Move to a Battlefield that already has units from 2 other players present by any means.
452.         The Destination becomes Contested if it is an Uncontested Battlefield not controlled by the controller of
             the Unit or Units that moved.
809.1.c.     Deflect is functionally short for "Spells and abilities an opponent controls that target [me/this] cost an
             amount of Power equal to [Deflect Value] more to play […]."
```

## Le fait, relu (main `93ceb72e`)

<a id="burn-away"></a>
**`Burn Away` (rad-124-167, gear)** — `unparsed_context` · `banish`. « *Banish a unit with 3 [M] or less or a gear. [Burn 2].* »
La grammaire écrit `banish` sur une cible `cardTypeIds: ["unit"]` bornée (`statComparisons` might ≤ 3) et laisse « *or a
gear* » en `_unparsedContext` ; le `burn 2` suivant est propre. **Existe** : Banish et Burn (`09-banish-burn-zones-controle.md`
`#le-banish`, `#le-burn` ; `ExecutableEffect` Burn, Banish) ; la borne de Might (`MightBoundShape`, `TargetRequirement::$mightBound`,
`admitsMight()`, `RiftboundTargetView::boundedMight()` — qui rend `null` pour un référent non-unité) ; la disjonction de TYPES
seuls (`cardTypeIds: ["unit","gear"]`, fusionnée par la boucle « or/and » de `TargetPhraseParser`) ; **le précédent est
`Fading Memories`** (ogn-180-298, « *a unit at a battlefield or a gear* », `TargetPhraseParser` l.1795-1830) : le commentaire
dit que `SelectorFilterNode` est une conjonction « *with no union of differently filtered alternatives* », et le qualificatif
est volontairement JETÉ — l'artefact garde `["unit","gear"]`, plus que la carte, nommé ; et `anyOfFilters` existe dans le
schéma (CardAst 2.178) mais ne porte que des RELATIONS (`TargetRelationShape::read()` `#une-disjonction-de-relations`,
`TargetRequirement::$anyOfRelations` `#une-des-relations`, Decree of Focus). **Manque** : la grammaire — une disjonction de filtres
hétérogènes, `[unit ∧ might ≤ 3] ∨ [gear]`, après la borne « *with 3 [M] or less* » ; le compilateur et le moteur —
`anyOfFilters` refuse tout ce qui n'est pas `inCombatWith` / `chosenBy`, et `TargetRequirement` n'a pas d'alternative de
clauses. Le choix entre une vraie disjonction et l'élargissement de Fading Memories est le ⚖️ n°1.

<a id="remember-the-fallen"></a>
**`Remember the Fallen` (rad-135-167, spell)** — `unparsed_context` · `play`. « *Play up to 3 units and/or gear from your trash,
each with Energy cost no more than [3] and Power cost no more than [Rainbow], ignoring their costs.* » La grammaire écrit `play`
sur `determiner: up_to`, `quantity 3`, `cardTypeIds ["unit","gear"]`, `fromZone trash/controller`, et laisse toute la queue en
`_unparsedContext` — `statComparisons: []`, `ignoresCost: null`. **Existe** : « *ignoring its/their cost(s)* »
(`ActionEffectParser` l.1254-1268, `ignoresCost: all|energy|power`) — pas atteint, parce que « *each with …* » s'intercale ; **les
deux plafonds** : `Trifarian Captain` (rad-129, task-213) les écrit (`stat_ref energy_cost ≤ 3`, `power_cost ≤ 1`),
`RiftboundEffectCompiler::targetCostBound()` produit `TargetCostBound(maxEnergy, maxPower)` (`#deux-composantes`) ; le jeu
depuis le Trash (`PlayEffectShape` `#le-perimetre`, `LimitedPlay`, Fizz sfd-140 « *a spell from your trash with Energy cost no
more than [3], ignoring its Energy cost* », Tail-Cloaked Matriarch `#la-zone-du-designe`) ; le jeu MULTIPLE n'existe qu'en
population sans choix (`eachBanishedWithTheSource`, The Zero Drive / Dockside Lock-Up). **Manque** : la grammaire — le
postnominal « *, each with <coût> no more than … and <coût> no more than …* » APRÈS le trailer de zone, le second coût sans
« *with* » répété, puis « *ignoring their costs* » (CardAst 2.193) ; le compilateur — `PlayEffectShape::withDefaultOrigin()` et
ses voisins ne connaissent que `determiner: 'a'` ; aucun chemin « désigner jusqu'à N cartes du Trash puis jouer chacune » ; le
moteur — une file de N jeux limités (420.3) ignorant le coût (356.1.b.1), chaque carte passant par le Process of Play avec sa
destination (⚖️ n°2), zéro permis (355.13), rien d'éligible = rien (420.3.c).

<a id="angler-wyrm"></a>
**`Angler Wyrm` (rad-113-167, unit)** — `unsupported_node` · `unresolved`. « *[Deflect] / [Exhaust]: Choose an opponent. They must
move a unit they control to my battlefield.* » `[Deflect]` compile (`RiftboundDeflectCost` `#pour-chaque-fois`, `#opponent`,
809) ; l'activée est une séquence : `steps/0` = `choose` à `playerRole: opponent` (schéma 2.160, `SequenceEffectParser::playerRoleChosen()`),
`steps/1` = `unresolved` (« *unrecognized leaf effect* »). **Existe — le modèle direct est `Call to Battle`** (unl-101-219,
task-192, « *Choose an opponent. They move a unit they control to the same battlefield* ») : `move.source = target_binding`,
`filter.controllerRef`, `toZone.location.reference = target_binding` ; le compilateur `chosenOpponentMovesInto()`
(`#ladversaire-deplace-le-sien`) produit `EffectStep(Move, eachSeatDesignates: TargetRequirement(['unit'], Friendly),
onlyOpponentsDesignate: true, movesToLocationOfStep: $rank)` ; le moteur `EffectExecutor::moveDesignatedByASeat()`
(`#un-siege-deplace-le-sien`) puis `StandardMove::byInstruction()` — **la désignation par un AUTRE siège existe** ; le modal
« *must* » n'est lu que par `tryParsePlayersMustActOnOneOfTheirs()` (sujets : each player / each opponent / the defender, « *one
of their unit|gear [here]* ») ; « *to my battlefield* » comme destination existe (`Evelynn` unl-141, `toZone.location =
{determiner: self, reference: {role: self}}`). **Manque** : la grammaire — « *They MUST move a unit they control to my
battlefield* » (le pronom « *they* » devant « *must* », la forme « *a unit they control to …* », CardAst 2.193) ; le compilateur
— `chosenOpponentMovesInto()` exige une destination liée à un RANG et lève `move.source:player:designates` sur `self` ; le
moteur — `moveDesignatedByASeat()` ne connaît que « là où est l'objet du rang N », pas « le Battlefield de la source », et le
cas « la source est à la Base » n'est pas écrit (⚖️ n°3 : 359.3.e.6). La 451.2 (deux autres joueurs déjà présents) ne se pose
pas en 1v1 ; la 452 (Contested) suit le Move comme pour Call to Battle.

<a id="ce-qui-est-partage-231"></a>
**Ce qui est partagé.** Trois résidus de grammaire sur une mécanique que le moteur sait déjà faire pour une carte voisine
(`Fading Memories`, `Fizz` + `Trifarian Captain`, `Call to Battle`) — et derrière chacun, UN manque de compilateur ou de moteur,
petit et nommé : une alternative de clauses dans `TargetRequirement`, une file de jeux limités, une destination « la case de la
source » pour un Move désigné par l'autre siège. Aucune des trois ne stocke une décision neuve, sauf peut-être la file
(`#schema-231`).

<a id="schema-231"></a>
**Le schéma 1.107, nommé d'avance — une clef au plus.** Jouer « *up to 3* » cartes depuis le Trash, chacune par le Process of Play
avec sa destination, est une résolution qui peut POSER une question (la case d'une unité, 355.2) entre deux jeux ; ce qui reste
à jouer doit alors survivre au snapshot. Si une forme existante porte la liste (les `choices` de l'adresse, `noted_count:{rang}`
de la 228, la file des jeux limités de `limitedPlayEachBanished()`), rien ne monte ; sinon, UNE clef (« les cartes restant à
jouer de ce pas »), nommée au relevé d'entrée, et la relecture LÈVE sur une forme inconnue. Rien d'autre ne monte : la
disjonction se compile de l'artefact, la destination d'Angler Wyrm se lit sur le Board.

## Tranches

- **T1 — Burn Away : une disjonction de filtres.** Grammaire : après une borne de stat, « *or a <type>* » ouvre une alternative
  de filtres — `anyOfFilters` étendu aux FILTRES (CardAst 2.193 ; ⚖️ n°1 en A : `Fading Memories` change d'artefact et c'est
  un diff de corpus nommé, l'élargissement cesse). Compilateur : `TargetRelationShape` / `TargetRequirement` lisent une
  alternative de clauses (type + borne) ; `admitsMight()` sur une alternative sans borne répond vrai. Tests : une unité à 3
  [M] ciblable, à 4 non, un gear ciblable quel que soit son coût, un « unit gear » à 4 [M] (178) ciblable par sa clause gear ;
  le Burn 2 suit ; Fading Memories ne cible plus une unité à la Base.
- **T2 — Remember the Fallen : N jeux limités à deux plafonds.** Grammaire : le postnominal « *, each with … and …* » puis
  « *ignoring their costs* » (CardAst 2.193). Compilateur : `PlayEffectShape` lit `up_to N` avec `TargetCostBound` et
  `ignoresCost: all`. Moteur : une désignation « jusqu'à N » parmi les cartes du Trash éligibles (355.13, zéro permis ; les
  deux plafonds lus sur le coût IMPRIMÉ, 356.1.c), puis chaque carte jouée l'une après l'autre dans l'ordre choisi par le
  Process of Play (420.3.b) à coût zéro (356.1.b.1), la case demandée par unité (⚖️ n°2) ; rien d'éligible = rien (420.3.c) ;
  les faits de chaque jeu partent (« *When you play* » écoute). CPU : la politique existante des jeux limités (ADR 0065),
  nommée au journal. Tests : trois cartes éligibles jouées, une unité à sa case et un gear à la Base ; une carte à 4 Energy non
  offerte ; une à 2 Power non offerte ; zéro choisi → rien ; une seule éligible → une seule ; relu après un snapshot pris entre
  deux jeux ; Fizz et Trifarian Captain identiques.
- **T3 — Angler Wyrm : l'adversaire déplace le sien vers la case de la source.** Grammaire : « *They must move a unit they
  control to my battlefield* » (CardAst 2.193 ; `Call to Battle` identique). Compilateur : `chosenOpponentMovesInto()` accepte
  une destination `self` (la Location de la source) à côté du rang. Moteur : `moveDesignatedByASeat()` gagne « vers la case de
  la source » ; à la Base, l'instruction est ignorée (⚖️ n°3) ; l'adversaire sans unité → négation (359.3.e.11) ; le Move passe
  par `StandardMove::byInstruction()` (Contested 452, Gravity Field 204.4 payé par l'adversaire qui… ne cause pas le Move :
  c'est Angler Wyrm qui cause, son contrôleur paierait une taxe ADVERSE — à nommer au test, 229 ⚖️ n°2). Tests : l'adversaire
  choisi désigne, l'unité arrive, Contested si la case n'était pas à lui ; Deflect payé pour le cibler (809) ; CPU adverse :
  la politique existante de désignation par siège.
- **T4 — docblocks et écran.** `TargetRequirement` `#une-des-clauses`, `TargetPhraseParser` (l'élargissement de Fading Memories
  retiré et dit), `PlayEffectShape` `#jusqua-n`, `EffectExecutor` `#un-siege-deplace-le-sien` (la case de la source) ;
  `plateau.md` : une désignation « jusqu'à 3 » dans le Trash (le tiroir sait-il en sélectionner plusieurs ?), une question posée
  à l'ADVERSAIRE pendant la résolution d'une activée. Zéro ligne de JS.
- **T5 — mesure et documentation** : batterie habituelle, couverture attendue **RAD à 4 refusées** si les trois entrent
  (Seraphine ×2, Seraphic Wyvern → 232 ; Neeko → 221), Lux / Garen graine par graine, playbooks, CardAst 2.193, ADR 0154, schéma
  1.107 s'il monte (ligne de `database.md`, `Boardgame::SCHEMA_VERSION`), ancres moteur, les trois index. Diff de corpus attendu :
  les trois cartes + `Fading Memories` (⚖️ n°1 en A).

<a id="arbitrages-231"></a>
## ⚖️ — les trois tranchés A (Raulnet, 2026-10-14)

**⚖️ n°1 — Burn Away : une vraie disjonction, ou l'élargissement de Fading Memories ?** **A** — une alternative de FILTRES
(`[unit ∧ might ≤ 3] ∨ [gear]`), générique, qui corrige `Fading Memories` au passage (« *a unit at a battlefield or a gear* » ne
cible plus une unité à la Base). **B** — jeter la borne comme Fading Memories jette la Location : `["unit","gear"]` sans borne,
plus que la carte (une unité à 5 [M] bannie), nommé. **Recommandation A** : B offre un geste que la carte refuse, et la doctrine
de l'offre vraie le refuse ; A est le chantier que le commentaire de Fading Memories nomme depuis sa tranche.

**⚖️ n°2 — Remember the Fallen : les trois jouées d'un coup, ou une à la fois ?** **A** — UNE désignation « jusqu'à 3 » (355.13),
puis chaque carte jouée dans l'ordre choisi, sa case demandée au moment de SON jeu (420.3.b : chaque jeu est un Process of Play
entier, et un gear joué entre deux unités peut changer la case légale). **B** — trois instructions « *play a unit or gear from
your trash* » enchaînées, chacune désignant la sienne (la désignation voit les cartes arrivées au Trash entre-temps). 
**Recommandation A** : « *up to 3 … each with* » désigne un ENSEMBLE à la résolution (355.11.b.1 : le sous-ensemble légal), et B
inventerait trois pas que le texte n'écrit pas.

**⚖️ n°3 — Angler Wyrm à la Base : l'activée est-elle offerte ?** **A** — oui : le coût (`[Exhaust]`) se paie, l'adversaire est
choisi, et l'instruction « *to my battlefield* » est IGNORÉE (359.3.e.6 : une information indisponible) — la carte telle
qu'imprimée, un geste légal qui ne fait rien. **B** — non : l'offre n'est vraie que si la source est à un Battlefield (la stance
de Mordekaiser ⚖️ n°1 : une instruction impossible n'est pas offerte), moins que la carte, nommé. **Recommandation A** : une
activée dont la résolution est ignorée reste légale (359.3.e.6 écrit ce cas exprès), et épuiser Angler Wyrm à la Base peut
servir un autre déclencheur ; l'aveu n°1 de Mordekaiser portait sur une RÉPONSE à une question, pas sur une action du tour.

## Sortie attendue

Les trois impressions nommées avec leur test ; une alternative de clauses de cible, une file de jeux limités « jusqu'à N », une
destination « la case de la source » pour un Move désigné par l'autre siège — chacune écrite pour X ; CardAst 2.193, ADR 0154,
schéma 1.107 s'il monte ; couverture et Lux / Garen publiés ; **RAD à 4 refusées** sur l'arbre livré.

## Hors périmètre

- Les refus de la [232](task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md) et `Neeko` (task-221).
- Une disjonction de filtres à TROIS alternatives, ou mêlée à une relation (`anyOfRelations`) : nommée si le corpus n'en
  porte aucune.
- La 451.2 (trois joueurs) : hors du Duel 1v1 que ce moteur joue.

<a id="mesures"></a>
## Mesures

<a id="releve-dentree-231"></a>
### Le relevé d'entrée — `75a050b9`

`make effects-coverage` : **267 / 1 135 / 7** ; `var/set-coverage.php` : **RAD 34 · 178 · 7**, les cinq autres Sets à 0
refusée (OGN 84·269, OGS 9·15, SFD 45·243, UNL 54·234, VEN 41·196) — le relevé attendu. Les trois de cette task, refus mot
pour mot : `rad-124-167` Burn Away `unparsed_context` · `banish` ; `rad-135-167` Remember the Fallen `unparsed_context` ·
`play` ; `rad-113-167` Angler Wyrm `unsupported_node` · `unresolved`. Les quatre autres sont ceux du plan 34 (Seraphine ×2,
Seraphic Wyvern → 232 ; Neeko → 221), inchangés.

Ce que le relevé du cadrage disait, relu sur le code :

- **Burn Away** — confirmé : la borne « *with 3 [M] or less* » est lue par `TargetPhraseParser` (`statComparisons`), puis
  « *or a gear* » reste en `_unparsedContext` ; `TargetRelationShape::read()` refuse toute entrée d'`anyOfFilters` qui n'est
  pas une relation. **Fading Memories** jette sa Location quand un second type suit (`TargetPhraseParser`, la branche « *a
  unit AT A BATTLEFIELD or a gear* ») : `["unit","gear"]` sans zone, plus que la carte.
- **Remember the Fallen** — confirmé pour la grammaire (le postnominal « *, each with … and Power cost …* » bloque « *ignoring
  their costs* »). Une précision : `PlayEffectShape::withDefaultOrigin()` ne lit `determiner: a` que pour poser la MAIN par
  défaut, et cette carte nomme son Trash — le compilateur n'a donc rien à apprendre pour `up_to 3`, la contrainte porte déjà
  `maximum: 3` et `TargetCostBound`. Le manque est au MOTEUR : `limitedPlay()` ne joue que `$targets[$rang]`, la PREMIÈRE
  désignation (`EffectExecutor::cardToPlay()`).
- **Angler Wyrm** — confirmé : `SequenceEffectParser::parseWithPossiblePronounSubject()` passe « *must* » au parseur d'action,
  qui ne reconnaît aucun verbe ; `chosenOpponentMovesInto()` exige une destination liée à un rang.

<a id="schema-231-nomme"></a>
**Aucun schéma d'état ne monte (1.107 reste libre), nommé ici avant d'écrire.** La file « *les cartes restant à jouer de
ce pas* » (`#schema-231`) survit au snapshot par trois formes qui existent : les désignations `target:{rang}:{ordinal}`
(355.13, l'ordre où le contrôleur les a choisies), et les deux clefs de travail de `PlayCard` `#chaque-carte-bannie` (schéma
1.74) — `banished_played:{rang}:{instance}` (cette carte de ce rang est jouée) et `banished_playing:{rang}` (la carte dont la
case est demandée). Leur forme dit « la carte qu'un rang joue », et une carte désignée au Trash y entre comme une carte
bannie ; le nom de leur préfixe garde celui de son premier occupant — écart nommé, pas de clef neuve.

<a id="ecarts-231"></a>
### Ce qui est livré, et les écarts au cadrage nommés

- **T1 — Burn Away et Fading Memories.** `anyOfFilters` porte une disjonction de FILTRES (CardAst 2.193) : `[unit ∧ might ≤
  3] ∨ [gear]` pour Burn Away, `[unit ∧ is_at_battlefield] ∨ [gear]` pour Fading Memories (⚖️ n°1 en A). Le compilateur la
  lit en `TargetClause` (`TargetClauseShape` `#une-disjonction-de-filtres`) posée sur `TargetRequirement::$anyOfClauses`
  (`#une-des-clauses`), la vue des cibles en exige une (`RiftboundTargetView` `#une-clause-tient`), et la résolution la relit
  (758.1, `EffectExecutor::stillWithinItsBound()`). **Écart nommé** : le cadrage prévoyait « `admitsMight()` sur une
  alternative sans borne répond vrai » — `admitsMight()` n'est pas touché : la borne vit dans l'alternative, et
  `$mightBound` de la contrainte reste `null`, donc la question ne se pose plus à ce niveau.
- **T2 — Remember the Fallen.** Grammaire : « *, each with … and Power cost no more than [A]* » puis « *ignoring their
  costs* » (`ActionEffectParser` `#chacune-avec`). **Écart nommé** : le compilateur n'avait RIEN à apprendre —
  `withDefaultOrigin()` ne lit `determiner: a` que pour poser la main par défaut, et cette clause nomme son Trash ; la
  contrainte porte déjà `maximum: 3` et `TargetCostBound(3, 1)` (`PlayEffectShape` `#jusqua-n`). Le moteur joue chaque
  désignation à son tour (`PlayCard` `#chaque-carte-designee`, ⚖️ n°2 en A), sa case demandée à son jeu ; aucun schéma
  (`#schema-231-nomme`). La question CPU : la désignation « jusqu'à 3 » passe par la politique de cible du profil
  (`first_legal_target` sous `deck_plan`), les cases par `first_location` — aucune ligne de politique écrite (ADR 0065).
- **T3 — Angler Wyrm.** Grammaire : « *They MUST move …* » est le nœud de « *They move …* » (`SequenceEffectParser`
  `#ils-doivent`) ; compilateur : `chosenOpponentMovesInto()` accepte la destination `self` (`derivesLocationFromSource` à
  côté de `eachSeatDesignates`) ; moteur : `EffectExecutor::moveDesignatedToTheSource()`, une unité déjà là non offerte
  (`PlayCard::eachSeatViewpoint()`), et à la Base l'instruction ignorée sans interroger personne (⚖️ n°3 en A). **Écart
  nommé** : la taxe de Gravity Field (204.4) n'est pas exercée par un test — le Move est causé par le contrôleur d'Angler
  Wyrm (`causedBy`), la stance de Call to Battle, et `StandardMove::byInstruction()` est le seul chemin ; la question du
  payeur reste celle de la 229 ⚖️ n°2. Deflect (809) : vérifié présent à l'artefact, non rejoué (aucune ligne n'y touche).
- **T4** — docblocks (`TargetRequirement` `#une-des-clauses`, `TargetPhraseParser` — l'élargissement de Fading Memories
  retiré et dit —, `PlayEffectShape` `#jusqua-n`, `EffectExecutor` `#un-siege-deplace-le-sien`) ; deux remontées
  d'écran dans `plateau.md`, zéro ligne de JS.
- **Tests** : `RadianceThreeGrammarsTest` (10 tests) — une unité à 3 [M] ciblable, à 4 non, un gear quel que soit son coût,
  un « *unit gear* » au-delà de la borne admis par sa clause gear (sur `TargetClause` : le seul « *unit gear* » du corpus,
  `Patched Porobot`, imprime 2 [M]) ; Fading Memories ne vise plus une unité à la Base ; trois cartes désignées jouées, une
  unité à sa case et un gear à la Base, une carte à [4] et une à [A][A] non offertes, zéro → rien, une seule → une seule,
  relu après un snapshot entre deux jeux, quatre cris `card_played` ; Fizz garde sa lecture ; l'adversaire désigne,
  l'unité arrive, Contested ; à la Base, offerte et ignorée.

<a id="couverture-231"></a>
### La couverture — `make effects-coverage` et `var/set-coverage.php`

| | entrée `75a050b9` | sortie |
|---|---|---|
| corpus (jouables avec effet / exécutables sans effet / refusées) | 267 / 1 135 / 7 | **269 / 1 136 / 4** |
| RAD | 34 · 178 · 7 | **36 · 179 · 4** |
| OGN, OGS, SFD, UNL, VEN | 84·269·0, 9·15·0, 45·243·0, 54·234·0, 41·196·0 | inchangés |

Les deux sorts entrent « avec effet » (Burn Away, Remember the Fallen), l'unité « sans effet » (Angler Wyrm : son activée
n'est pas un effet de carte au sens de la mesure) — d'où **+2 / +1** et non le « 34 · 181 » du message de lancement.
Restent refusées : `rad-065-167` et `rad-065a-167` Seraphine, `rad-092-167` Seraphic Wyvern (→ 232), `rad-167-167` Neeko
(→ 221). Les déclencheurs neutralisés (4) et les instructions inertes (2) sont inchangés.

<a id="ast-231"></a>
### Le diff de corpus — CardAst 2.193

`riftbound:ast:generate` sur tout le corpus, comparé à la copie d'avant, identifiants de binding canonisés : **4 artefacts
sur 1 409**, exactement les attendus — `rad-124-167`, `rad-135-167`, `rad-113-167`, `ogn-180-298` (⚖️ n°1 en A). Aucun autre
ne bouge.

`PlayCard::playsEachDesignated()` n'a qu'**un occupant au corpus**, Remember the Fallen (balayage de toutes les capacités
compilées) : aucune autre carte ne change de chemin de jeu.

<a id="cpu-231"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

L'« avant » est la référence publiée par la [task-230](task-230-les-refus-de-radiance-4-un-fait-note-avant-l-entree.md#cpu-230)
sur `c99f800e` (main inchangé en `src/` jusqu'à `75a050b9`), l'« après » est rejoué sur l'arbre de cette task, base jetable
`black_wall_tcg_measure` reconstruite puis supprimée.

| Paire | avant (V / D, pas, cartes jouées) | après | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` |

**L'écart est nul**, graine par graine (364,2 s). **0 gel** (« Terminées 30/30 », « sans gagnant : 0 »). Aucune des deux
listes ne porte les trois impressions ni Fading Memories.

<a id="gardes-231"></a>
### Les gardes d'avant de rendre

`make test` **4 583 tests** (4 573 sur `75a050b9`, +10 : `RadianceThreeGrammarsTest`), vert — 3 *PHPUnit Notices*, celles
d'avant ; une liste de garde suit la carte entrée (`RiftboundPlayableCardsTest` ×2 : rad-113 jouable). `make
test-suites-check` (3 629 + 297 + 523 + 134) ; `make stan` sans erreur, `phpstan-baseline.neon` inchangé ; `make cs-check` ;
`make js-test` (287) ; `make docs-check` ; `make rules-check` (recensement régénéré en dernier).
`riftbound:playbook:derive` : 38 decks, 0 écrit, 25 inchangés, 13 sans chaîne, 0 refusé.

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/10-ciblage.md` — `#une-des-clauses`.
- `src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md` — `#chaque-carte-designee`.
- `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md` — `#vers-la-case-de-la-source`.
- `src/Plugin/Riftbound/.agent/plateau.md` — `#jusqua-trois-dans-le-trash`, `#une-question-a-ladversaire-en-activee` (zéro JS).
- `docs/CARDAST.md` — `#trois-grammaires-sur-des-mecaniques-pretes` (2.193).
- `docs/adr/0154-cardast-2-193-trois-grammaires-sur-des-mecaniques-pretes.md`, et les index régénérés (`make adr-index`,
  `make moteur-index`, `make measures-index`). Aucune ligne dans `src/Plugin/Riftbound/.agent/database.md` : aucun schéma
  d'état ne monte (`#schema-231-nomme`).
