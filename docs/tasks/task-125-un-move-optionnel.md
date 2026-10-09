# Task 125 — un MOVE optionnel (383.3.a.3, 449.1) : « *When I move, you may move an enemy unit here to a different battlefield* » — deux questions au même rang, l'une après l'autre

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 5 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-15, plan 19 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS d'avance par Raulnet (2026-09-15,
« on cadre sur cette base »).** Zéro JS/CSS, **aucun schéma** : les deux arrêts existent
(`ResolutionCost` 1.37, `Location` 1.34) et la 88 a déjà écrit qu'un pas peut poser deux questions
séquentielles au même rang.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `a0087442`, 2026-09-15)

`unsupported_effect:optional:move` — **5 cartes à obstacle unique** :

| Carte | Le texte | Ce que le move demande |
|---|---|---|
| `Imposing Challenger` (unl-105-219) | *When I move, you may move an enemy unit here with less Might than me to a different battlefield.* | oui/non, une CIBLE (355.12, `mightBound` 101), une DESTINATION (449.1) |
| `Irresistible Faefolk` (unl-112-219) | *When I move to a battlefield, you may move an enemy unit to that battlefield.* | oui/non, une cible, destination DÉRIVÉE (« *that battlefield* », `ref:location_of_binding` — la 73 la nomme refusée) |
| `Loyal Pup` (sfd-126-221) | *When you defend at a battlefield, you may move me there.* | oui/non, la source, destination dérivée (« *there* ») |
| `Vex, Mocking` (unl-055-219, -a) | *When you [Stun] an enemy unit at a battlefield, you may move me to that battlefield.* | oui/non, la source, destination dérivée |

Le refus est `optional:…:suspends` de la 83 : « *un « you may » dont le pas s'arrête déjà pour sa
propre question (une main ou une case) n'a nulle part où s'écrire* ». La 88 l'a levé pour `play`
(`LimitedPlay` `#deux-questions-un-rang`) : deux questions au même rang, séquentielles, la seconde
remplaçant la première une fois répondue. Un `move` est le même pas avec une case au lieu d'une
carte — et la 73 a écrit la case (`RiftboundLocationChoice`, `destinationsByInstruction()`).

## Ce qui existe, `fichier:ligne`

- `Game/Play/LimitedPlay.php` `#deux-questions-un-rang` (88) — le modèle exact ; `SuspensionStage::
  ResolutionCost` (83, le oui/non nu, `rescost:accept/decline`), `SuspensionStage::Location` (73) ;
- `Game/Effect/EffectStep::$optional` (83) — un pas marqué « you may » ; `EffectExecutor
  ::destinationsForStep()` (73, `#la-destination-dun-move`) ; `StandardMove::destinationsByInstruction()`
  (446.1) ;
- le refus `optional:…:suspends` (`RiftboundEffectCompiler`, 83) ; `ref:location_of_binding`,
  `ref:self_before_move` (73 T2 — les destinations DÉRIVÉES refusées par famille, « *aucune carte au
  premier refus* » à l'époque) ;
- `EmittedEvent.facts` (98) — « *that battlefield* » d'Irresistible Faefolk est le lieu du fait
  `move_completed` (la destination de la source, lisible sur le plateau après le Move) ;
  « *there* » de Loyal Pup est le lieu de la défense (464) ; « *that battlefield* » de Vex est celui
  de la cible stunnée.

## Spécification — deux tranches, un commit chacune

### T1 — le pas

1. **⚖️ n°1 — un `move` optionnel pose ses questions l'une après l'autre** : **option A** — le
   compilateur accepte `optional` sur un `move` (le refus `:suspends` tombe pour ce genre) ; à
   l'exécution, le oui/non de la 383.3.a.3 d'abord (`ResolutionCost` nu) ; accepter ouvre la
   question suivante AU MÊME RANG — la destination (449.1, `Location`) quand elle est choisie —,
   décliner saute le pas (359.3.e.6). La cible d'Imposing Challenger est désignée à la finalisation
   (355.12, la 117). **Option B** — un dixième stage « optional_move » : redirait ce que deux stages
   disent déjà.
2. **⚖️ n°2 — la destination DÉRIVÉE** : **option A** — trois des quatre textes n'ont pas de choix de
   case : « *that battlefield* » (le lieu où la source vient d'arriver — relu sur le plateau,
   `Boardgame::locationOf(source)` après le Move ; ou le lieu de la cible stunnée — relu sur la
   cible liée), « *there* » (le lieu de la défense — `SourceIsInShowdown`/le Battlefield du
   Showdown). Ce sont des LECTURES (359.3.f.1), pas des questions : `ref:location_of_binding`
   gagne un lecteur pour « le lieu d'un objet lié » et « le lieu du fait courant », les deux formes
   qui ont un occupant ; `ref:self_before_move` (l'origine d'avant le Move, que rien ne stocke)
   reste refusée. Aucune question de plus n'est posée pour ces trois. **Option B** — faire choisir
   la case même quand la carte la nomme : offrir PLUS que la carte.
3. Tests : Imposing Challenger — oui puis la case, l'ennemi plus faible déplacé ; non → rien ;
   Irresistible Faefolk — l'ennemi rejoint le lieu d'arrivée sans question ; Loyal Pup — arrive là
   où on défend ; Vex — rejoint la cible stunnée ; un CPU décline (`declines_optional_costs`) — et
   c'est l'aveu à publier.

### T2 — la mesure

4. `make effects-coverage` avant/après (référence **93/505/582**), la somme close des cinq, le
   backlog ; **deux paires CPU**, 30 parties, graines 1..30, `php -d memory_limit=4G` : Lux/Garen
   (**14-16, 17 226 pas**) et une paire qui porte Vex Mocking, Loyal Pup ou Imposing Challenger.
   0 gel. Le compte de `rescost:decline:` sur ces cartes.
5. Documentation : ce dossier ; `src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md#la-destination-dun-move` (la destination
   dérivée, une phrase) ; `#le-cout-en-resolution` (`optional:…:suspends` perd `move`) ;
   `make measures-index`.

## Hors périmètre — nommé

- **`ref:self_before_move`** (l'origine d'avant le Move) — rien ne la stocke ;
- **une politique CPU qui accepte** — ADR 0065.

---

## Mesures

Livrée le 2026-09-15 sur `worktree-agent-task-125`, base `702ce1ea`. T1 `c3122803`.

<a id="mesures"></a>

### Couverture — `make effects-coverage`

| | jouables avec effet | exécutables sans effet | refusées | déclencheurs inertes |
|---|---|---|---|---|
| avant | 93 | 505 | **582** | 4 |
| après | 93 | **509** | **578** | 4 |

**QUATRE entrantes, ZÉRO sortante** — diff des identifiants, pas une soustraction de totaux :

| Carte | Ce qu'elle imprime | Ce qui la débloque |
|---|---|---|
| `Imposing Challenger` (unl-105-219) | *When I move, you may move an enemy unit here with less Might than me to a different battlefield.* | l'enveloppe accepte la case (⚖️ n°1), et la case est **bornée aux Battlefields** (355.10.b) |
| `Irresistible Faefolk` (unl-112-219) | *When I move to a battlefield, you may move an enemy unit to that battlefield.* | « *that battlefield* » est la Location de la SOURCE, relue à l'exécution (359.3.f.1) |
| `Loyal Pup` (sfd-126-221) | *When you defend at a battlefield, you may move me there.* | « *there* » est le Battlefield du Showdown courant (464.2.c) |
| `Fae Porter` (sfd-125-221) | *When I move to a battlefield, you may pay [Chaos] to move a unit you control to the same battlefield.* | **hors des cinq du cadrage** : c'est un `cost_gated` et non un `optional`, et le SECOND nœud du corpus à écrire `event_param: to_location` |

**Les cinq du cadrage, somme close** : trois entrent (les trois premières ci-dessus), `Vex, Mocking`
(unl-055-219, unl-055a-219) reste refusée — et sous un nom qui dit le chantier plutôt que sous
`optional:move` : `unsupported_effect:optional:move:to:battlefield:ref:location_of_event_param`.

**Une cinquième carte a bougé sans entrer**, et c'est le mouvement que ce dépôt veut voir :
`unl-133-219` refusait sur `unsupported_node:optional:move:suspends` — l'ENVELOPPE — et bute
désormais sur `targeting_effect:stun:determiner:self`, c'est-à-dire **sous** elle. Un trou de
structure devenu une limite de ciblage.

### L'écart au cadrage — la grammaire n'écrit pas `location_of_binding`

Le ⚖️ n°2 nommait `ref:location_of_binding` comme la famille qui gagne un lecteur. **Les artefacts
écrivent `ref:event_param` et `ref:location_of_event_param`** (mesuré sur les 1 180 : 2 nœuds
`event_param/to_location`, 1 `event_param/battlefield`, 2 `location_of_event_param/unit`). La
SUBSTANCE du ⚖️ est tenue mot pour mot — ces destinations sont des LECTURES du plateau et non des
questions —, seul le nom de la famille diffère, et `ref:location_of_binding` garde ses deux cartes
(`Zed, Without a Sound` ×2) intactes.

**Ce que la lecture de `to_location` SUPPOSE est mesuré plutôt que promis** : « le lieu où la source
vient d'arriver » n'égale « la Location de la source » que si l'objet qui a bougé EST la source. Les
deux occupants du corpus pendent sous un `move_completed` de sujet `self`, et
`DerivedMoveDestinationTest` `#le-sujet-est-la-source` tient la table fermée **sur les artefacts** —
le dispositif d'`UnemittedEventTest`. Le jour où une carte l'écrira sous un sujet filtré, il rougit.

### Le nommage des refus — 20 lignes de plus disent leur chantier

L'enveloppe `optional` préfixait le détail de l'effet interne **pour le seul `play`** ; elle le fait
pour tous depuis cette task (même critère, lu sur l'effet enveloppé plutôt que sur un littéral).
Aucun compte ne bouge, et `optional:banish` ×4 devient `optional:banish:determiner:self` ×3 plus
`optional:banish:filter:statComparisons:might:bound:binary` ×1. La somme close du « you may » tombe
de **43 à 39** — trois cartes entrent, et `unl-133-219` sort du compte en descendant sous
l'enveloppe.

### Les deux paires CPU — 30 parties, graines 1..30, `php -d memory_limit=4G`

| Paire | Score | Pas | Cartes jouées | Résolutions | Terminées | Gels |
|---|---|---|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` — avant **et** après | 14-16 | 17 226 | 1 000 | 668 | 30/30 | **0** |
| `Rumble Mecha Zero Battering Ram` / `Ambessa Fox And Wolf` — avant | 19-11 | 12 428 | 519 | 630 | 30/30 | **0** |
| la même — après | 19-11 | **12 854** | **543** | **660** | 30/30 | **0** |

**La paire de référence ne bouge d'aucun pas**, ce qui est attendu : aucune de ses deux listes ne
porte l'une des quatre entrantes.

**La seconde la JOUE, et l'issue ne bouge pas non plus** — 19-11 des deux côtés. Ce qui bouge est le
DÉROULÉ : `Ambessa Fox And Wolf` porte 2 × `Irresistible Faefolk`, qui devient jouable (+24 cartes
jouées, +30 résolutions, +426 pas) et dont la capacité résout 24 fois — l'effet `move` passe de
**0 à 24** dans la table des effets résolus.

### L'AVEU, et il est complet

`session_decisions`, les deux runs confondus :

| Ce qui répond | Sur quelle carte | Combien |
|---|---|---|
| `declines_optional_costs` | `unl-112-219` (Irresistible Faefolk) | **24 déclins, 0 accept** |
| `declines_optional_costs` | `ogn-288-298` (pré-existant) | 37 déclins |
| `first_location` | `Garen Proving Grounds`, rangs 0 à 3 | 40 — toutes un `create_object` (439.2.b.1) |

**ZÉRO question de destination posée par un `move`**, et c'est la conséquence directe de l'aveu :
un siège CPU ne fait jamais un « you may » (`declines_optional_costs`), donc la seconde question ne
s'ouvre pas — `Imposing Challenger` est la seule des quatre dont la case soit CHOISIE, et aucune
liste du corpus ne la porte. Le mécanisme est éprouvé au moteur et de bout en bout par les tests ;
ce qu'une partie montre est le déclin, 24 fois sur 24.

**Ce n'est pas une limite de cette task** : ce qu'un siège DÉCIDE dans une question optionnelle est
un produit du plan de jeu et des simulations
([ADR 0065](../adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)), et
cette task livre le MÉCANISME.

### Tests, et les gardes

| | avant | après |
|---|---|---|
| `make test` | 3 333 | **3 340** |
| `make stan` | propre | propre |
| `make cs-check` | propre | propre |
| `make test-suites-check` | vert | vert (3 340 = 2 426 + 273 + 507 + 134) |

Sept tests entrent : cinq au moteur (`PlayCardTest` — accepter puis nommer la case, décliner sans
jamais demander, les deux destinations dérivées, et un Showdown absent qui fait ignorer
l'instruction) et deux gardes de corpus (`DerivedMoveDestinationTest`).

**Un garde a rougi et n'a PAS été affaibli** : `CleanupTimingTest::
test_the_effect_executor_cannot_run_a_cleanup` compte les occurrences du mot `Cleanup` dans
`EffectExecutor.php` — un commentaire de la task en ajoutait une. Le commentaire a été réécrit
(« le ménage de la 323.2 »), le garde non.

## Journal des .agent

- **`src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md#la-destination-dun-move`** gagne `#la-destination-derivee-dun-move` : les
  trois formes que le corpus DÉRIVE, la borne d'une destination choisie, et le seul refus qui reste
  (`ref:location_of_event_param`, avec ce qui le débloquerait) ;
- **`.agent/moteur.md`, « Écarté nommément »** : `ref:event_param` quitte la liste des destinations
  liées refusées — ses deux formes se lisent —, et le `:chosen` qui reste dit quelle borne est lue
  (« *a different battlefield* ») et laquelle ne l'est pas (`is_open`, 170.11.c) ;
- **`src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md#le-cout-en-resolution`** : `:suspends` perd la CASE, et dit pourquoi un
  `create_object` la garde — sa case se demande avant que l'objet existe, donc avant qu'il y ait un
  oui/non à poser. Le préfixage du détail interne y est noté comme valant pour tous les effets.

## Hors périmètre, tenu

- **`ref:self_before_move`** — rien ne stocke l'origine d'avant le Move ; refus inchangé ;
- **une politique CPU qui accepte** — ADR 0065, et l'aveu est publié ci-dessus ;
- **zéro JS/CSS, zéro `src/Core/`, zéro `Game/Decision/`** : `MechanicsAndDecisionAreDecoupledTest`
  reste vert.
