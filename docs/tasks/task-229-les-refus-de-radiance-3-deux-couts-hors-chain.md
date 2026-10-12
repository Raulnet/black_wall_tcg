# Task 229 — Les refus de Radiance (3/3) : deux coûts hors Chain

**Cadrée le 2026-10-12** au merge de la [task-228](task-228-les-refus-de-radiance-2-des-sources-et-des-comptes.md),
troisième et dernière du **plan 33** ([227 `#plan-33`](task-227-les-refus-de-radiance-1-cinq-grammaires-et-this-battlefield-vu-de-la-source.md#plan-33) :
les treize refus RAD hors Neeko, groupés par ce qu'ils partagent). Part de `main` `09e0d847` (264 / 1114 / 4, **RAD 31 · 157 · 4**,
cinq Sets publiés à 0 refusée), sur le [relevé que la task-228 a rendu](task-228-les-refus-de-radiance-2-des-sources-et-des-comptes.md#releve-des-refus-rad-228).
Numérotation **RUP5** partout (relue au `grep -nE "^NNN\."` dans `document/sections/`). Les numéros libres : **ADR 0152, schéma
d'état 1.105, CardAst 2.191** — cette task attend un **CardAst 2.191** (un `would_instead` à fréquence et à coût de Kill, un coût
appliqué à plusieurs ressources sur un Move simple) et, **au plus**, un **schéma d'état 1.105** à DEUX clefs (la décision d'un
Replacement qui nomme l'unité tuée pour le payer ; la couverture d'un Move payé sur le fait de son déclencheur — `#schema-229`) ;
l'ADR 0152 les porte. **Les quatre ⚖️ sont tranchés** (Raulnet, 2026-10-12, `#arbitrages-229`) : n°1 A, n°2 B précisé, n°3 A, n°4 B.

Règles des plans 29 à 33 inchangées : code générique (écrit pour X, jamais pour la carte imprimée), relevé d'entrée refait au
lancement, une carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de JS (une
remontée d'écran va dans `plateau.md`), `riftbound:game:measure` rejoué et l'écart Lux / Garen publié graine par graine,
`riftbound:playbook:derive` rejoué en T6. **Aucun schéma au-delà de ce que `#schema-229` nomme sans le dire d'abord** : la clef
attendue est nommée d'avance, et si l'agent trouve qu'une forme existante la porte déjà sans ambiguïté, il le dit au relevé
d'entrée et le schéma ne monte pas.

## La règle (ce que les trois cartes demandent, par numéro)

```
369.1.       A Replacement Effect can usually be identified by the presence of the terms "as," "would," or "instead."
370.1.a.1.   Modifying or replacing an event is the same as modifying or replacing that Game Action or change in state
             that generated that event.
370.1.c.     Replacement Effects are applied before any qualifying event has actually occurred.
370.2.       A Replacement Effect can only be applied once to an event, or to any Game Actions or events that replace
             that event.
371.         Some Replacement Effects will begin with "once each turn," or "N times each turn."
371.1.       These Replacement Effects may only be applied to the specified number of events each turn. Once they have
             been applied to that many events, they cannot be applied to a later event in the same turn.
371.2.       If the Replacement Effect says a player "may" apply the Replacement Effect, the player has the choice […]
371.2.a.     When an event the Replacement Effect could apply to occurs, the player who controls the Replacement Effect
             may choose to apply it to the event.
371.2.b.     If they do not, it has not been applied this turn.
204.3.       Costs within Instructions: These Costs are part of the resolution of a spell or ability, and will take the
             form "[do X] to [do Y]."
204.4.       Applied Costs: These Costs are applied to one or more Game Actions, and typically take the form of a passive
             ability with a Cost within Instructions preceded by "must."
204.4.a.     The associated Game Action is the linked Effect for the Cost.
204.4.b.     Applied Costs are paid as the Game Action is performed. They do not use the chain and cannot be reacted to.
204.4.c.     If a player can't pay or chooses not to pay the Applied Cost, they cannot perform the associated Game Action.
144.         Units have the Inherent Ability to perform a Standard Move.
144.2.       Exhausting the Unit is the Cost for this action.
144.3.       Players may perform multiple Units' standard move simultaneously. This is treated as one game action
             performed on multiple Units.
445.1.       Paying a resource is the act of removing that resource from your Rune Pool.
740.1.a.     Two Game Objects are friendly if they share a controller […]
740.1.b.     Two Game Objects are enemies if one's controller is an opponent of the other's.
830.1.b.1.   Deploy grants permission for Gear to be played to any Battlefield […]
359.3.e.11.  Instructions that can be partially followed are followed as much as possible and negated otherwise.
363.         Passive Abilities are Abilities that apply as long as their source is on the board.
```

Et les actions que les corps empruntent, déjà écrites : 419 (Heal), 415 (Exhaust), 456-460 (Recall — « *not Moves* », 458),
429 (Kill).

## Le fait, relu (main `09e0d847`)

Les trois artefacts, ce que la grammaire en fait aujourd'hui, ce qui existe déjà dans le moteur, et ce qui manque.

<a id="mordekaiser"></a>
**`Mordekaiser, Twice Slain` (rad-020-167, rad-020a-167)** — `unsupported_ability` · `unresolved`. « *[Accelerate] / [Assault 3] /
Once each turn, if I would die, you may kill a friendly unit to heal me, exhaust me, and recall me instead.* » Les deux
mots-clefs compilent. La troisième phrase est `unresolved` : « *replacement shape did not match the "enter(s) ready/exhausted"
pattern (likely the "would...instead" sub-pattern, not yet parsed)* ». **Existe** : `AbilityShapeClassifier::matchOnceEachTurnPrefix()`
la classe bien en Replacement (le modèle de `Zilean, Time Mage`, « *Once each turn, if you would play a token unit …* ») ;
`ReplacementAbilityParser` lit « *Once each turn,* » en `useRestriction` (`frequency: once_per_turn`, CardAst 2.104) sur le
nœud `replacement` de Zilean, et trois formes de `would_instead` sur la mort : `Soraka, Wanderer` (« *If another unit you
control here would die, if it has less Might than me, instead heal it, exhaust it, and recall it* »), `The Boss` (coût
optionnel en ressources et épuisement), `Altar of Blood` (« *its controller may pay … to heal it, exhaust it, and recall it
instead* » — le coût optionnel en TÊTE du corps, la forme la plus proche). Le moteur : `DeathReplacementShape` lit le seul
événement `die` (`#lévénement-decide`) et nomme la population comme une passive (`DeathReplacement` `#population` :
`friendlyOnly`, `unitsOnly`, `excludesSource`, `atSourceLocation`, `states`, `belowSourceMight`, `inCombat`) ; le coût
optionnel est un `ReplacementCost` (371.2, task-160) fait de DEUX composantes seulement — des ressources du Rune Pool et
l'épuisement de la source ; la question se pose au point d'interception et le pas est rejoué (`ReplacementChoices`
`#rejouer-le-pas`, ADR 0098), la décision stockée est `bool|string` — la chaîne est la CLEF du Replacement retenu parmi
plusieurs (372, schéma 1.70) ; `RiftboundReplacementChoice::outstanding()` n'offre `accept` que si le pool couvre
(`#une-offre-doit-etre-vraie`) ; le corps « *heal / exhaust / recall* » existe en `ReplacementInstruction` (Zhonya, Soraka) ;
et la MÉMOIRE DE TOUR existe : `TurnLedger::recordAbilityUse()` / `abilityUses()` (377.2.b, schéma 1.69), que `CreateToken`
lit déjà pour le `usesPerTurn` de `TokenCopyReplacement` (371.1, Zilean) — rien à stocker de neuf pour « *once each turn* ».
**Manque** : la grammaire — un `would_instead` dont (1) le sujet est la SOURCE elle-même (« *if **I** would die* », le corps sur
« *me* » ; `Guardian Angel` écrit la même phrase en Effect Text, 136, que le moteur ne lit pas exprès), (2) le coût optionnel est
un KILL d'une unité amie (« *you may kill a friendly unit to* », 204.3 dans 371.2 ; `KillCostNode` existe dans `CostNode`), et
(3) la fréquence est portée (`useRestriction` sur le `would_instead`, CardAst 2.191) ; le compilateur — `DeathReplacementShape`
lit la population « la source seule », `ReplacementCost` gagne la composante « tuer une unité amie choisie », et la fréquence
(371.1 : le registre du tour, la stance de `CreateToken`) ; le moteur — au site de la mort, UNE réponse `accept` par unité amie
que le coût peut tuer (l'offre est vraie : aucune unité, aucun `accept`), la tuer (`Kill::byInstruction`, ses propres
Deathknells et Replacements suivent, 370.2 ne s'y applique plus), puis soigner, épuiser et rappeler la source ; appliquer
inscrit l'usage au registre, décliner n'inscrit rien (371.2.b) ; une seconde mort dans le tour n'est plus remplacée (371.1).
Deux points à nommer : peut-il se payer LUI-MÊME ([⚖️ n°1](#arbitrages-229)) ; et ce que le CPU répond
([⚖️ n°4](#arbitrages-229)). La décision qui nomme l'unité tuée est ce qu'aucun calcul ne retrouve (`#schema-229`).

<a id="gravity-field"></a>
**`Gravity Field` (rad-062-167)** — `unsupported_ability` · `unresolved`. « *[Deploy] / Opponents must pay [1][A] to move one
or more units to this battlefield. / [Deathknell][>] Draw 1.* » `[Deploy]` compile (830, task-222) ; le Deathknell compile
(`permanent_killed` · `self` → `draw 1`). La passive est `unresolved` : « *static ability verb after subject was not have/has,
and did not match the cost-reduction or can/can't/must/don't permission catalogs either* ». **Existe** :
`StaticAbilityParser::tryParseAppliedMoveCost()` lit UNE phrase littérale — celle de `Mageseeker Investigator`, l'exemple
mot pour mot de la 204.4 (« *must pay [A] for each unit beyond the first to move multiple units to my battlefield at the same
time* ») — et écrit `applied_cost` (`payer: all_opponents`, UN `ResourceCostNode`, `perUnitBeyondFirst: true`, `action:
{move, unit, destination: battlefield · self, simultaneous: true}`) ; `AppliedCostShape` (204.4, task-184) n'accepte que le cas
INERTE — un Move simultané que ce moteur n'offre jamais (`StandardMove` `#ecarte`, 144.3) — et refuse par le nom tout autre
coût appliqué, dont `static:applied_cost:move:single` : c'est exactement le refus que `Gravity Field` rencontrera une fois sa
phrase lue, et le docblock dit pourquoi (« *celui-là, le moteur l'offre, et le taire laisserait jouer gratuitement ce que la
carte taxe* ») ; `StandardMove::destinations()` porte la 144.1, la 144.4, la restriction (`#la-restriction`) et Ganking, et
`perform()` paie la 144.2 ; `RiftboundMoveView::of()` sert les destinations par identifiant ; le paiement d'une ressource est
écrit : le joueur TAPE ses runes (`RiftboundPaymentAction` `#deux-reponses`, 445.2.c ; un siège CPU tape AVANT de poser,
`#tape-puis-pose`), `CardCost::coveredBy()` / `settledBy()` lisent énergie et puissance de tout domaine (`anyPower`) dans le
pool. **Manque** : la grammaire — la seconde phrase littérale « *must pay <symboles> to move one or more units to this
battlefield* » → `applied_cost` à `perUnitBeyondFirst: false`, `simultaneous: false`, destination le Battlefield de la source,
et un coût de DEUX ressources (énergie 1 + puissance de tout domaine) : `AppliedCostNode.costs`, une liste (CardAst 2.191 ;
l'artefact de Mageseeker bouge avec) ; le compilateur — `AppliedCostShape` rend un `AppliedCost` (`Game/`) pour le Move simple
taxé, lu par les caractéristiques imprimées à chaque question (363, la stance de `deathReplacements()` : rien n'est stocké,
une source qui quitte le Board cesse de taxer) ; le moteur — `destinations()` n'offre une destination taxée que si le pool du
joueur couvre le coût (204.4.c, la lecture de la 144.2 : « *le coût se lit comme une absence d'offre* »), `perform()` le paie
depuis le Rune Pool (204.4.b, hors Chain) ; l'offre nomme le coût de la destination (`RiftboundMoveView`, `plateau.md`) ; le
payeur est un ADVERSAIRE du contrôleur de la source (740.1.b), ses propres Moves sont gratuits ; « *this battlefield* » est la
Location du gear (830.1.b.1). Trois points à nommer : les Moves par EFFET ([⚖️ n°2](#arbitrages-229)) ; une unité par action
([⚖️ n°3](#arbitrages-229)) ; et le CPU, qui tape pour poser une carte et jamais pour bouger — le mécanisme est livré, la
décision de payer une taxe est une question de plan (ADR 0065) : un siège CPU n'entre sur ce Battlefield qu'avec un pool déjà
plein, moins que la carte, nommé dans le dossier.

<a id="ce-qui-est-partage-229"></a>
**Ce qui est partagé.** Deux coûts que la Chain ne voit pas : celui de Mordekaiser se paie au point d'interception d'une mort
(204.3 dans 371.2, un Kill), celui de Gravity Field se paie pendant une Game Action (204.4.b, des ressources). Aucun des deux
n'est un coût de JEU (204.1 / 204.2), et le moteur ne payait rien à ces deux endroits. Les deux obéissent à la même doctrine :
**l'offre est vraie** — pas d'`accept` sans unité à tuer, pas de destination sans pool qui couvre (`.agent/moteur.md`) — et rien
n'est stocké que la décision ; le coût lui-même se recompile de l'artefact (`ReplacementChoices` `#une-decision-pas-un-cout`).

<a id="schema-229"></a>
**Le schéma 1.105, nommé d'avance — deux clefs au plus.** La décision d'un Replacement (`ReplacementChoices`, `decisions[instance]`,
schémas 1.67 / 1.70) est aujourd'hui `true`, `false`, ou la CLEF du Replacement retenu (372). Payer par un Kill demande de retenir
QUELLE unité est tuée — ce qu'aucun calcul ne retrouve une fois le pas rejoué. Si l'agent la porte dans une forme neuve de la
décision (`{applies: true, kills: instanceId}`, ou une chaîne qu'un préfixe distingue sans ambiguïté de la clef de la 372), c'est
la clef 1.105, et la relecture LÈVE sur une forme inconnue. **Rien d'autre ne monte** : « *once each turn* » passe par
`usedAbilities` (1.69), le coût appliqué se dérive (363).
La SECONDE clef, venue du ⚖️ n°2 en B : la couverture d'un Move payé doit atteindre les Moves que son DÉCLENCHEUR instruit,
et un déclencheur résout plus tard sur la Chain — ce qu'il sait du Move qui l'a crié tient dans son fait (`EventFact`, schéma
1.63 pour `from`). Si aucune valeur existante du fait ne dit « *ce Move a payé la taxe de ce Battlefield* » sans ambiguïté,
c'est une clef de plus (`EventFact`), et UNE seule ; rien d'autre ne monte.

## Tranches

- **T1 — Mordekaiser : la grammaire et le lecteur.** Grammaire : « *Once each turn, if I would die, you may kill a friendly
  unit to heal me, exhaust me, and recall me instead* » → `would_instead` (événement `die`, sujet `self`) à `useRestriction`
  `once_per_turn` et à `replacement: optional` dont le coût est un `kill` d'une unité amie (CardAst 2.191 — la forme d'Altar of
  Blood, le coût en tête du corps). Compilateur : `DeathReplacementShape` lit la population « la source seule » et la
  fréquence ; `ReplacementBodyShape::readOptional()` lit un coût de Kill ; `ReplacementCost` gagne la composante (⚖️ n°1 pour sa
  population). Tests de lecture : Zhonya, Soraka, The Boss, Altar of Blood et Zilean compilent à l'identique (diff de corpus).
- **T2 — Mordekaiser : payer par un Kill, une fois par tour.** Moteur : au site de la mort, une réponse `accept` par unité amie
  payable, `decline` toujours ; la réponse tue l'unité (`Kill::byInstruction`), soigne, épuise et rappelle la source ; l'usage
  s'inscrit au registre du tour quand il S'APPLIQUE (371.2.b), et une seconde mort du même tour n'est plus interceptée (371.1) ;
  la décision survit à un snapshot (`#schema-229`). Tests : Mordekaiser blessé à mort en combat → la question, `accept` sur un
  Recruit → le Recruit au Trash, Mordekaiser soigné, épuisé, à la Base ; `decline` → il meurt, rien d'inscrit, une seconde mort
  du tour redemande ; appliqué puis tué à nouveau dans le tour → il meurt sans question ; aucune unité amie à tuer → aucun
  `accept` ; le Deathknell d'un Bomb tué pour payer part (370.2 ne le retient pas) ; le tour suivant, la question revient ; le
  CPU répond par la politique nommée (⚖️ n°4) et `decided_by` la porte.
- **T3 — Gravity Field : la grammaire et le lecteur.** Grammaire : la seconde phrase de `tryParseAppliedMoveCost()`,
  `AppliedCostNode.costs` en liste (CardAst 2.191, Mageseeker relu à l'identique sinon). Compilateur : `AppliedCostShape` rend un
  `AppliedCost` pour un Move simple taxé (payeur : les adversaires ; coût : `CardCost` énergie 1 + `anyPower` 1 ; destination :
  la Location de la source) et garde son refus nommé pour tout autre coût appliqué ; `#une-action-que-le-moteur-noffre-pas`
  récrit — il en offre une désormais.
- **T4 — Gravity Field : la taxe à l'offre et au paiement.** Moteur : `StandardMove::destinations()` n'offre la destination
  taxée que si le pool couvre (204.4.c), `perform()` paie (204.4.b, 445.1) avant le déplacement ; `RiftboundMoveView::of()`
  nomme le coût par destination ; le contrôleur de Gravity Field bouge gratuitement ; un Gravity Field mort ne taxe plus
  (363). **Les Moves par EFFET paient aussi (⚖️ n°2 en B)** : la taxe a UN point d'entrée, `StandardMove::byInstruction()`
  (`#la-meme-machinerie`, les sept sites de `EffectExecutor` passent là) ; le PAYEUR est le siège qui CAUSE le Move — sa
  déclaration, son sort ou sa capacité —, jamais le contrôleur de l'unité déplacée, qui reste le siège responsable du Move
  pour Contested et le cri (189 / 383.4.a) : le contrôleur de Gravity Field déplace les ennemis dessus sans que personne paie
  (`Irresistible Faefolk`, `Moonfall`, `Blitzcrank`), un adversaire qui déplace une unité du contrôleur paie ; la résolution se
  SUSPEND pour que le payeur tape ses runes (`#suspendre`, le geste de `RiftboundPaymentAction` `#deux-reponses`), un refus ou
  un pool qui ne couvre pas fait TOMBER le Move et le reste de l'instruction continue (204.4.c) ; un siège CPU tape s'il couvre
  (`#tape-puis-pose`), sinon le Move tombe — un aveu nommé au journal (ADR 0065). **Un paiement par CAUSE** : « *one or more
  units* » couvre tout ce que la cause déplace, et les Moves qu'instruit le DÉCLENCHEUR du Move payé vers ce même Battlefield
  sont couverts par ce paiement (`Fae Porter`, `Jarvan IV, Royal Heir`, `Imposing Challenger` : un seul « *must pay* ») — la
  couverture voyage avec le fait du déclencheur (`EventFacts` `#voyage`), une clef de `EventFact` à nommer au relevé d'entrée
  si aucune forme existante ne la porte (`#schema-229`). Tests : l'adversaire au pool vide n'a pas la destination ; au pool
  `[1][Fury]` il l'a, bouge, le pool est vide après ; deux unités l'une après l'autre paient deux fois (⚖️ n°3 en A) ; le
  contrôleur ne paie rien ; un Move vers un AUTRE Battlefield ne paie rien ; Gravity Field tué (le Deathknell pioche) → plus de
  taxe ; `Ride the Wind` d'un adversaire vers le Battlefield → la résolution suspend, payé → l'unité est là et readied, le pool
  est vide ; refusé → l'unité ne bouge pas et le ready s'applique quand même ; `Moonfall` du contrôleur déplace une unité
  ennemie dessus, personne ne paie ; `Fae Porter` payée, son déclencheur déplace une seconde unité dessus sans second paiement,
  relu après un snapshot pris entre le paiement et la résolution du déclencheur ; le CPU adverse au pool qui couvre paie, au
  pool vide le Move tombe et `decided_by` le dit.
- **T5 — docblocks et écran.** `DeathReplacementShape` `#loptionnel-est-refuse` (un coût de Kill), `DeathReplacement`
  `#population` (la source seule), `ReplacementCost` (trois composantes), `AppliedCostShape`, `StandardMove` `#ecarte` (la 144.3
  reste écartée, et sa ligne dit désormais ce qu'elle coûte à Gravity Field — ⚖️ n°3) ; `plateau.md` reçoit ce que l'écran ne
  dessine pas encore (une destination qui porte un prix ; une question de Replacement à plusieurs `accept`). Zéro ligne de JS.
- **T6 — mesure et documentation** : `make test`, `make stan`, `make cs-check`, `make docs-check`, `make rules-check`
  (recensement en dernier), couverture `var/set-coverage.php` attendue **264 / 1117 / 1** et **RAD 31 · 160 · 1** si les trois
  entrent (les trois « exécutables sans effet », la colonne des unités à capacités et des gears à déclenchées —
  [228 écart n°2](task-228-les-refus-de-radiance-2-des-sources-et-des-comptes.md#ecarts-228) ; la seule refusée restante est
  `Neeko` ; chaque impression qui n'entre pas garde son refus et son coût relu), Lux / Garen graine par graine,
  `riftbound:playbook:derive`, CardAst 2.191 (`docs/CARDAST.md`), schéma 1.105 s'il monte (ligne de `database.md`,
  `Boardgame::SCHEMA_VERSION`), ADR 0152, ancres moteur (`04-cout-en-resolution.md` ou `07-etat-dentree-replacement-retardees.md`
  pour le Kill payé ; le fichier du Move pour la taxe) et `make moteur-index`, `make adr-index`, `make measures-index`. Le
  relevé de sortie : **RAD à une refusée** (Neeko, task-221), et le diff de corpus — attendu 4 artefacts (les trois cartes et
  Mageseeker), `Guardian Angel` (sfd-051) en plus si la grammaire de T1 résout son Effect Text au passage, à nommer.

<a id="arbitrages-229"></a>
## ⚖️ tranchés au lancement (Raulnet, 2026-10-12)

**⚖️ n°1 — Mordekaiser peut-il se tuer LUI-MÊME pour payer ?** **A** — non : la population du coût exclut la source. Tuer
l'objet qu'on allait sauver rend le corps sans objet (359.3.e.11 : rien à soigner, épuiser ni rappeler), et l'offre ne serait
pas vraie ; sans autre unité amie, aucun `accept`. **B** — oui : « *a friendly unit* » (740.1.a) l'inclut à la lettre, le corps
ne fait alors rien et il meurt de son propre coût. **Recommandation A** : B offre un geste qui ne peut jamais rien produire, ce
que la doctrine de l'offre refuse ; le texte ne dit pas « *another* », mais une instruction impossible à suivre n'est pas offerte.
**Tranché A** (Raulnet, 2026-10-12).

**⚖️ n°2 — quels Moves Gravity Field taxe-t-il ?** **A** — le Standard Move (144) d'un adversaire seulement ; un Move qu'un effet
instruit (`StandardMove::byInstruction()`, 451) n'est pas taxé — moins que la carte, nommé. **B** — toute Game Action Move
qu'un adversaire accomplit, y compris celles que ses sorts et capacités instruisent (204.4 dit « *Game Actions* » ; 204.4.c
nierait l'instruction impayée). **Recommandation A** pour cette task : la 144 est le seul site où le Move est l'acte propre d'un
joueur devant une offre ; B demande à chaque site de Move par effet de savoir QUI accomplit l'action et de suspendre une
résolution pour un paiement — un chantier à part, à nommer dans `#ecarte`.
**Tranché B, précisé** (Raulnet, 2026-10-12) : « *Gravity Field impacte chaque Move sur ce Battlefield, déclenché et ses effets —
déplacer une unité sur ce Battlefield avec Ride the Wind : must pay.* » Et : « *si une unité se déplace sur un Battlefield et que
son effet est de déplacer une autre unité sur ce Battlefield, c'est un seul must pay* » — un paiement par CAUSE, les Moves
qu'instruit le déclencheur du Move payé sont couverts. Le payeur est le joueur qui CAUSE le Move, jamais le contrôleur de
l'unité déplacée (question posée au tranchage, réponse Raulnet) : le contrôleur de Gravity Field déplace les ennemis dessus
gratuitement, et personne n'a de veto par 204.4.c sur le geste d'un autre. Le site unique est T4.

**⚖️ n°3 — une unité par action.** **A** — chaque Move offert paie la taxe : le moteur n'offre pas le Move simultané (144.3,
`StandardMove` `#ecarte`), donc chaque action qu'il offre déplace une unité et est taxée exactement comme la carte le dit ;
ce qui manque est l'OPTION groupée, moins chère — une option absente, jamais un prix faux. **B** — écrire d'abord la 144.3
(un identifiant d'action à plusieurs instances), qui débloque Mageseeker avec. **Recommandation A** : B est le chantier que
`#ecarte` nomme depuis la task-02, et il ne tient pas dans une task de trois cartes ; A ne ment sur aucun geste offert.
**Tranché A** (Raulnet, 2026-10-12), la 144.3 nommée dans `#ecarte` avec ce qu'elle coûte à Gravity Field : deux unités l'une
après l'autre paient deux fois, là où « *one or more units* » n'en demanderait qu'un.

**⚖️ n°4 — ce que le CPU répond à Mordekaiser (ADR 0065 : un aveu nommé, jamais la bonne politique).** **A** — il DÉCLINE
toujours : rien à peser, Mordekaiser meurt, l'aveu se lit au journal. **B** — il applique en tuant l'unité amie de plus faible
Might (hors Mordekaiser, ⚖️ n°1), et décline s'il n'en a aucune. **Recommandation B** : c'est la forme de
`AppliesOptionalEntryStatePolicy` (« *appliquer, toujours* ») avec le seul choix que le coût impose, et la seule qui fasse jouer
la carte dans une partie CPU contre CPU ; la bonne politique viendra des simulations.
**Tranché B** (Raulnet, 2026-10-12).

## Sortie attendue

Les trois impressions nommées avec leur test ; un Replacement payé par un Kill, une fois par tour, écrit une fois pour tout
`would_instead` à coût ; un coût appliqué à une Game Action que le moteur PAIE pour la première fois — au Standard Move comme
au Move par effet, un paiement par cause, payé par qui cause (⚖️ n°1 A, n°2 B précisé, n°3 A, n°4 B) ; CardAst 2.191, ADR 0152,
schéma 1.105 s'il monte ; couverture et Lux / Garen publiés ; **RAD à une refusée** (`Neeko`, task-221) sur l'arbre livré, avec
son refus courant.

## Hors périmètre

- La 144.3 (le Move simultané, ⚖️ n°3 en A) — reste nommée dans `StandardMove` `#ecarte` avec ce qu'elle débloquerait
  (Mageseeker Investigator) et ce qu'elle coûte à Gravity Field. Les Moves par effet taxés ne sont PLUS hors périmètre (⚖️ n°2
  en B, T4).
- L'Effect Text de `Guardian Angel` (136) : le moteur lit `abilities` exprès ; si T1 résout sa phrase, c'est un diff d'artefact
  nommé, pas une carte qui entre.
- `Neeko, Blending In` (task-221), et tout ce que la [task-228](task-228-les-refus-de-radiance-2-des-sources-et-des-comptes.md)
  laissait hors périmètre (l'acte d'un discard, d'un recycle, d'un stun ou d'une mort).

<a id="ecarts-annonces-229"></a>
## Écarts annoncés avant l'écriture (T4)

Écrits ici AVANT le code de la T4, comme `#schema-229` le demande pour toute forme au-delà des deux clefs nommées.

1. **La seconde clef monte** : aucune valeur existante d'`EventFact` ne dit « *ce Move a payé la taxe de ce
   Battlefield* » — `moved_from` dit d'où il part, `at` où l'objet d'un fait se trouvait, et aucune ne porte un
   paiement. Le fait d'un Move qui a payé reçoit donc `applied_cost_paid` (la Location taxée), et c'est ce que le
   déclencheur emporte sur la Chain (`EventFacts` `#voyage`).
2. **Une VALEUR de plus, au-delà des deux clefs : `ReplacementSite::AppliedCost`** (`applied_cost`). La question de
   la taxe d'un Move par effet est posée par le point d'entrée unique, `StandardMove::byInstruction()`, qui ne sait
   pas suspendre une résolution à un rang (sept sites de Move, chacun dérive sa destination à sa façon) : elle
   emprunte la file de décisions qui rejoue le pas (`ReplacementChoices` `#rejouer-le-pas`, la machinerie des
   Replacements optionnels de mort, déjà levée au milieu d'une résolution par `Kill`). Le pas est abandonné, la
   question posée au payeur avec ses taps (445.2.c), la décision retenue, le pas rejoué. Ce qu'aucune forme
   existante ne dit est QUELLE sorte de question la file porte, d'où la valeur ; une relecture LÈVE sur un site
   inconnu (`ReplacementSite::from()`), et un payload 1.104 se lit « *aucune taxe n'attendait* ».
3. **La couverture d'un Move payé ne s'étend qu'aux déclencheurs dont le FAIT est ce Move** (`Fae Porter`, « *When I
   move to a battlefield* ») : un déclencheur sur un autre fait que le Move a provoqué (`Jarvan IV, Royal Heir`,
   « *When I attack* ») ne voit pas le paiement et repaie — plus cher que la carte, nommé dans `StandardMove`
   `#ecarte`.
