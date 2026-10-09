# Task 42 — les coûts additionnels de la 356.2 : Accelerate (805), Deflect (809), et les passives « *as an additional cost* »

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 12 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-08-26, troisième task du troisième plan.** Moteur, **trois tranches**, zéro schéma
attendu (un choix fait à l'annonce se porte par l'action qui annonce), zéro CSS, un peu de JS
possible à la tranche 1 (une entrée de menu), et l'attente `pay` qui apprend à dire un surcoût.

## Le fait

```
356.2.     Apply additional costs in any order.
356.2.a.1. Mandatory Additional Costs … use the phrase "as an additional cost" and don't include
           the word "may."
356.2.a.2. The cost imposed by the Deflect keyword is a Mandatory Additional Cost.
356.2.b.1. Optional Additional Costs … must be paid only if the player made the choice to pay
           them in step 2. … declares their intention to pay the additional cost in step 2, applies
           that additional cost in rule 356.2, … and discards a card to pay that additional cost in
           rule 357.2.
356.4.f.1. An optional additional cost was "paid" if the player made the decision to pay it.
805.1.a.   Accelerate is functionally short for "As you play me, you may pay [1][C] as an
           additional cost. If you do, I enter ready."  (805.2 : an Optional Additional Cost.)
809.1.c.   Deflect: "Spells and abilities an opponent controls that target [me] cost an amount of
           Power equal to [Deflect Value] more to play as an additional cost for each time they
           choose [me]."  (809.1.c.1 : any Domain. 809.2 : values are summed.)
```

**La task-16 a placé l'étape 2 (355, la cible) AVANT l'étape 4 (357, le paiement) précisément
pour la 356.2.a.2** — « *le surcoût de `[Deflect]` dépend de la cible qu'on vient de choisir : payer
d'abord l'aurait rendu inexprimable pour toujours* ». Le jour est venu. Et `PlayCard` a déjà les
quatre étapes dans l'ordre (354-359) : ce que cette task ajoute est **ce qui se passe entre la 355
et la 357**, c'est-à-dire la 356 elle-même, qui aujourd'hui recopie le coût imprimé.

## Mesure d'entrée (2026-08-26, `main`)

- `unsupported_keyword: accelerate` **39**, `deflect` **37** (41 capacités `[Deflect]` au corpus,
  4 refusées ailleurs d'abord) ; `unsupported_ability: additional_cost` **53** (47 capacités
  `additional_cost` au corpus, plus des `cost_gated` de tête refusés sous ce nom — l'agent recoupe).
- Les 47 passives `additional_cost` : **15 sont le mot-clef `[Repeat]`** (`keywordId: repeat`, un
  surcoût en Energy pour rejouer l'effet — l'agent lit sa règle 8xx et le compte à part),
  6 en ressource (Energy ou Power d'un domaine), 3 `discard`, 2 `exhaust` d'un Legend, 4 avec une
  **conséquence** `cost_modifier` (« *I cost 3 less* » — la 356.4), le reste à nommer. **Toutes
  sont `optional: true`** sauf ce que l'agent trouvera de mandatory (356.2.a.1 : « *kill a friendly
  unit as an additional cost to play me* », `Atakhan` — un coût qui **cible**, 357.2).
- `Kai'Sa, Survivor` (task-40) et `Red Brambleback` portent `[Accelerate]` : deux cartes qui
  entreront dans la couverture **par les deux tasks** — à mesurer dans l'ordre.

## Références

- `Game/Play/PlayCard.php` (`begin()` 354-355, la 356 à écrire, `pay()` 357, `#pool-et-pas-le-nombre`
  de la 5.1.3), `Game/Play/PlayLocation` (le précédent d'un choix porté par l'action :
  `play:{instance}:{location}`), `RiftboundPlayableCard` (`#locations`, `forReactionWindow()`
  `#ambush`), `RiftboundPlayableCards::kindOf()`, `PaymentSolver`, `CardCost::isRepresentable()`
  (les 41 bi-domaines, `#pourquoi-pas-jouable`), `RiftboundSeatGestures` (une entrée de menu par
  destination — le modèle pour une entrée « avec Accelerate »), l'attente `pay` et son `detail`
  `{energy, power, paidWith}` (`.agent/routing.md`, task-29 tranche 2), `RiftboundTargetView` /
  `RiftboundTargetChoice` (le surcoût de Deflect se calcule là où la cible est connue),
  `Game/Layers/MightKeyword.php` `#tank` (le motif qui refuse un faux frère par son nom), la task-28
  (`AmbushPermission` : une permission lue au couple carte + Location — Deflect se lit au couple
  sort + cible).
- 805, 809, 356, 357.2, 363 (Passive Abilities), 359.2.d (entrer prêt / épuisé — Accelerate
  modifie **comment** la carte entre).

## Spécification — trois tranches

### Tranche 1 — Accelerate (805), l'optionnel qui change l'entrée

1. **Le choix se fait à l'annonce (356.2.b.1 : « *in step 2* ») et se porte par l'action** :
   `play:{instance}:{location}:accelerate` (⚖️ n°1). L'offre énumère les deux formes quand le pool
   **peut** couvrir le surcoût (`PaymentSolver` sur le coût total, 805.1.a.1 : le Power du domaine
   de l'unité, 805.1.a.2 : universel si sans domaine — le Power universel n'a aucun producteur,
   donc une unité sans domaine à `[Accelerate]` reste **sans** la seconde forme, nommé).
2. **La 356 existe enfin dans `PlayCard`** : le Total Cost = imprimé + additionnels **déclarés**,
   calculé une fois, lu par la 357 et servi par l'attente `pay` (`energy`/`power` montent d'autant,
   forme inchangée). Le CPU : `first_play_then_first_move` prend la **première** forme offerte
   (sans Accelerate — l'ordre de l'offre est l'aveu), `best_score` note les deux comme deux
   candidates (`energy_cost` lit le total).
3. **359.2.d : « *If you do, I enter ready* »** — l'unité entre prête au lieu d'épuisée, ce que
   `PlayCard::complete()` sait déjà faire pour un Gear (task-38, `isNonUnitGear` en argument) : même
   mécanique, second producteur.
4. **Le compilateur cesse de refuser `accelerate`** (un mot-clef purement de coût : 805.3 « *has no
   function while on the board* »), les 39 cartes re-classées et nommées — attendu : une poignée
   entre, le reste plus profond.
5. Le menu contextuel gagne une entrée par forme (le précédent de la destination) — l'agent dit
   si c'est zéro JS (`gestures` sert `destination` ; il servira un `accelerate: true`).

### Tranche 1 — LIVRÉE (2026-08-27)

**19 / 110 / 1 051 → 19 / 116 / 1 045**, déclencheurs neutralisés **6** (inchangé), listes de
corpus **60 / 67 → 66 / 73**, ÉCART **7** (inchangé, la neuvième fois de suite). `unsupported_keyword`
**164 → 128**, `accelerate` ×39 → **ZÉRO**.

**SIX cartes entrent** — celles dont `[Accelerate]` était le seul obstacle :

| Carte | Ce qu'elle imprime |
|---|---|
| `Blazing Scorcher` (ogn-001-298) | `[Accelerate]` et **rien d'autre** |
| `Legion Rearguard` (ogn-010-298) | idem |
| `Kai'Sa, Survivor` (ogn-039-298, ogn-039a-298, ven-sp1-006) | `[Accelerate]` + « *When I conquer, draw 1* » (task-40, tranche 2) |
| `Sharkling` (unl-006-219) | `[Accelerate]` + `[Assault 4]` (task-23, tranche 1) |

**TRENTE-TROIS sont refusées PLUS PROFOND**, et la somme se referme au chiffre près :
`unsupported_ability` 302 → **314** (`static` 151 → 162, `additional_cost` 53 → 54),
`unsupported_node` 252 → **259** (`optional` 30 → 32), `trigger_subject_unknown` 53 → **57**
(`self/unrecorded` 9 → 13), `unsupported_field` 10 → **14** (`discard.target:none` 0 → 4),
`unsupported_trigger` 68 → **70** (`filters` 27 → 29), `unsupported_effect` 118 → **119**, et
**trois** retombent sur un AUTRE mot-clef (`deflect` 37 → 39, `weaponmaster` 15 → 16). C'est le
mouvement de Ganking et d'Ambush pour la troisième fois : *un mot-clef qui refusait une carte n'était
pas son seul obstacle, c'était le premier rencontré*.

**⚠️ ET LA MESURE DE FIN SE TROMPAIT SUR LES DEUX LISTES DE CORPUS.** Elle annonçait « *elles
bougent : un `[Accelerate]` à Power Fury ne se paie pas avec des runes Mind — nommé* ». Elles
bougent, et **pas** pour cette raison : les six entrantes ont un coût imprimé en **Energy seule**,
que les runes Mind du balayage produisent (164.2.a). Le Power Fury de la 805.1.a.1 ne décide pas de
la **jouabilité** d'une carte — il décide de l'existence de sa **seconde forme**, ce qui est un
compte que ces deux listes ne portent pas. Les six entrent donc des deux côtés, l'écart reste 7, et
ce que le Power Fury retire est mesuré ailleurs (`RiftboundPlayableCardsTest`
`test_the_accelerated_form_is_not_offered_when_the_pool_cannot_pay_it`).

#### La 356 existe enfin, et elle tient dans un enum

`AdditionalCost` est le vocabulaire **fermé** des coûts additionnels, et son unique valeur
(`accelerate`) sert **trois** usages à la fois : l'identifiant du mot-clef que le compilateur lit,
la clef de choix que `ChainItem` porte, et le dernier segment de `play:{instance}:{location}:{coût}`.
Un seul mot pour les trois, donc rien à tenir d'accord.

**ZÉRO SCHÉMA NE MONTE, et c'est mesuré plutôt que décidé.** `ChainItem::$choices` est une table
**opaque** de choix d'étape 2, et son propre docblock `#choices` nommait « *les coûts additionnels
optionnels (355.1.a)* » comme une clef à venir : la task-16 y avait ajouté les `target:{n}` **sans**
monter la version, pour la même raison. Une lecture ancienne se lit « *aucun coût additionnel n'a été
déclaré* », ce qui est **exact** — le compilateur refusait `accelerate` par son nom, donc aucun
plateau plus ancien ne pouvait en porter un.

**Le Total Cost est calculé UNE FOIS pour trois lecteurs** (`AdditionalCost::totalOn()`) :
`PlayCard::complete()` (la 357), `RiftboundPlayableCards::pendingCost()` (donc le reste-à-payer que
l'attente `pay` sert) et `RiftboundPlayableCard::totalCost()` (donc `energy_cost` du scoreur). Trois
additions séparées auraient divergé sur le seul cas où la question se pose.

**L'entrée PRÊTE est le second producteur de ce que la task-38 avait écrit pour un Gear** :
`enterTheBoard()` pose **un seul** `setExhausted()`, jamais « épuisée puis redressée » — la 805.6 en
fait un *delayed replacement effect* et la 805.6.a interdit qu'un déclenchement « *becomes ready* »
parte. Le moteur ne peut donc pas crier ce qu'il n'a pas fait.

#### Ce que le corpus n'a PAS

Les deux formes inexprimables de la 805.1.a sont **sans occupant**, mesuré : les 39 cartes à
`[Accelerate]` sont **toutes** des unités à **exactement un** domaine. Ni la 805.1.a.2 (une unité
sans domaine, qui demanderait le Power universel de la 163.2.b — aucun producteur), ni un
multi-domaine « l'un **ou** l'autre » (que `CardCost::isRepresentable()` refuse déjà) n'existe. Les
deux tombent donc sur des gardes **antérieures** — `PaymentSolver::options()` rend `[]`, donc la
seconde forme n'est pas énumérée — sans qu'une ligne ait été écrite pour elles.

#### Le CPU, et ce qu'il avoue

`first_play_then_first_move` prend la **première** forme offerte, et l'offre range la nue en tête
(`RiftboundTurnActions` `#troisieme-segment`) : **un siège CPU ne déclare donc jamais**. Ce n'est pas
un jugement mais un aveu de plus — la 378 dit « *when and whether* », c'est-à-dire exactement le
`CardScorer` que ce moteur n'a pas. `best_score`, lui, note les **deux** candidates : `energy_cost`
lit le **total**, donc la forme accélérée porte une lecture plus élevée que la nue.

#### Le menu contextuel — UNE ligne de JS, pas zéro

Le point 5 du cadrage demandait de le dire : ce n'est **pas** zéro. `context-menu.js` gagne deux
constantes et deux expressions — `gesture.accelerate === true` décide du troisième segment de
l'identifiant, et d'un suffixe ` avec [Accelerate]` **après** la destination. Le motif est mesurable :
les deux entrées d'une même carte partagent `kind` **et** `destination`, donc rien de ce qui existait
avant cette task ne les distingue. `drag.js` gagne un paramètre (`playActionId`) que le glissé ne
passe **jamais** — un lâcher désigne une case et pas un prix.

#### Mesuré

`riftbound:effects:coverage` **19 / 116 / 1 045** ; `make test` 2 149 → **2 158** (39 685
assertions), `test-suites-check` 2 158 = 1341+217+499+101 ; `make stan` [OK] No errors, baseline
inchangée ; `make cs` **0 fichier sur 750** ; `make js-test` 225 → **227** ; `make rules-check` vert
aux quatre gardes.

**`riftbound:game:measure` Lux/Garen : IDENTIQUE au chiffre près** — 17 / 50 / 31,4 / σ8,7, 18-12,
464 cartes, 2 165 taps, 27 cibles, 289 résolutions, 13 856 pas, suite identique graine par graine.
Aucun des deux decks ne porte de carte à `[Accelerate]` **exécutable** : preuve de non-régression.

**La SECONDE paire est CHOISIE POUR LA CARTE**, et c'est `Voilbear Dragon Storm` — le seul deck du
corpus à porter **trois** `Blazing Scorcher` au MainDeck, c'est-à-dire une entrante dont le texte de
règles est `[Accelerate]` et **rien d'autre**. L'adversaire reste `Garen Proving Grounds`, et le
« avant » est pris sur le même commit, `src/` et `public/` remisés.

| `Voilbear Dragon Storm` / `Garen Proving Grounds` | demi-tours | **victoires** | cartes | taps | pas | résolutions |
|---|---|---|---|---|---|---|
| avant | 17 / 30 / **18,8** / σ2,4 | **0 / 30** | 109 | 414 | 6 231 | **0** |
| après | 17 / 35 / **20,4** / σ4,0 | **9 / 21** | **153** | **614** | **7 222** | **7** (`deal_damage`) |

**Un deck qui perdait ses trente parties en gagne NEUF**, pour quarante-quatre cartes jouées de plus
— soit très exactement ce que trois exemplaires tirés sur trente parties donnent.

**⚠️ ET LES SEPT `deal_damage` NE VIENNENT PAS DE LA CARTE ENTRANTE**, ce qui est la trouvaille de la
mesure : `Blazing Scorcher` n'exécute rien, et aucune des 19 cartes à effet du corpus n'est dans
cette liste. Ils viennent de **`Crackshot Corsair`**, dans le deck d'en face — l'Attack Trigger que
la task-40 tranche 3 a ouvert (355.5.b), qui ne peut partir que si quelqu'un vient **contester** un
Battlefield. Un deck qui n'avait rien à poser ne déclenchait donc pas les capacités de son
adversaire ; c'est la phrase de `#duree-cpu-16` (« *une mesure CPU vs CPU est d'abord une mesure de ce
que le corpus laisse jouer* ») vue depuis l'autre siège.

#### Écarté nommément

Le Power **universel** comme source (163.2.b — sans producteur, donc la 805.1.a.2 reste inatteignable
et c'est mesuré : zéro carte sans domaine) ; toute combinaison de **deux** coûts déclarés
(`RiftboundPlayableCard` `#au-plus-un` — le corpus n'a qu'une sorte, et la 805.4 rend deux instances
redondantes ; le jour d'un second optionnel, ce sera une liste de combinaisons) ; un plateau
pré-monté `accelerate-offert` et son parcours Playwright — **impossible pour la même raison que les
cinq précédents** (`app:e2e:stage` ne fabrique aucun état, un siège CPU ne déclare jamais, donc aucune
suite de gestes réels ne produit cet écran). Ce qui le débloquera est la **task-44**, pas une carte.

### Tranche 2 — Deflect (809, 356.2.a.2), l'obligatoire qui dépend de la cible

1. **Le surcoût se calcule à la 355.8**, quand la cible est connue : Deflect Value de la cible ×
   nombre de fois choisie (809.1.c, « *for each time they choose* »), sommé si accordé plusieurs
   fois (809.2), en Power de **n'importe quel** domaine (809.1.c.1 — le premier coût de ce moteur
   payable par tout Power : `PaymentSolver` doit savoir dire « un Power, quel qu'il soit »).
   Seulement pour un **adversaire** de la source (809.1.c) : viser sa propre unité Deflect est gratuit.
2. **L'attente `pay` sert le surcoût** dans `power` (forme inchangée ; l'agent dit si un domaine
   `any` demande une clef — c'est une forme que le `{energy, power}` n'a pas encore).
3. **L'offre** : un sort à cible reste offert si **au moins une** cible est payable (355.8 + 356) ;
   les candidates trop chères ne sont pas offertes à la 355.8 (⚖️ n°2) — c'est le seul endroit où
   « injouable » dépend de la cible ET du pool.
4. **Le CPU** : `first_legal_target` prend la tête de la liste **payable** ; `most_runes_ready` paie
   le surcoût ; `best_score` voit `energy_cost` monter — l'agent mesure ce que ça change sur une
   paire où un deck porte du Deflect (`Volibear, Furious` — `Vi Champion Deck` ?).
5. **Le compilateur cesse de refuser `deflect`** (809.3 : une caractéristique lue, comme Assault),
   37 cartes re-classées et nommées.

### Tranche 2 — LIVRÉE (2026-08-29)

**19 / 116 / 1 045 → 19 / 123 / 1 038**, déclencheurs neutralisés **6** (inchangé), listes de corpus
**66 / 73 → 70 / 77**, ÉCART **7** (inchangé, la dixième fois de suite). `unsupported_keyword`
**128 → 92**, `deflect` ×39 → **ZÉRO**.

**SEPT cartes entrent** — celles dont `[Deflect]` était le seul obstacle :

| Carte | Ce qu'elle imprime | Deflect Value |
|---|---|---|
| `Pouty Poro` (ogn-013-298, unl-220-219) | `[Deflect]` et **rien d'autre** | 1 (809.1.b.3) |
| `Navori Scout` (sfd-037-221) | idem | 1 |
| `Rengar, Unseen` (unl-024-219, unl-024a-219) | idem | 1 |
| `Steel Paws` (ven-043-166) | `[Deflect]` + un `[Empower]` que la task-41 tranche 2 a rendu offrable | 1 |
| `Bird` (unl-t02) | un **token** (179), donc jamais en main | 1 |

**TRENTE-DEUX sont refusées PLUS PROFOND**, et la somme se referme au chiffre près (7 + 32 = 39) :
`unsupported_ability` 314 → **319** (`static` 162 → 167), `unsupported_effect` 119 → **125**,
`unsupported_trigger` 70 → **74**, `unsupported_node` 259 → **263**, `trigger_subject_unknown`
57 → **60**, `targeting_effect` 50 → **52** (`deal_damage:determiner:any` 0 → 2), `unemitted_event`
34 → **39** (`chosen` 5 → 10), et **trois** retombent sur un AUTRE mot-clef de leur propre texte
(`tank` 20 → 21, `weaponmaster` 16 → 18). C'est le mouvement de Ganking, d'Ambush et d'Accelerate
pour la **quatrième** fois.

**`grant_keyword:deflect` reste à 1** et ne bouge pas : accorder `[Deflect]` demande à la couche
Ability (477.2) de porter un mot-clef que `GrantableKeywords` ne connaît pas — c'est le refus **par
la famille** que la task-41 tranche 3 avait déjà nommé, et cette tranche ne le lève pas : elle lit
une caractéristique **imprimée** (809.3), pas une caractéristique accordée.

#### Un coût qui dépend d'une CIBLE, et c'est ce qui le distingue d'Accelerate

La tranche 1 déclarait son coût à l'annonce (356.2.b.1, « *in step 2* ») ; celui-ci **n'est pas
déclaré du tout** — la 356.2.a.2 en fait un *Mandatory Additional Cost*, et son montant se lit sur
la cible que la 355.8 vient de désigner. L'ordre du Process of Play est donc ce qui le rend
exprimable : la 355 est l'étape **2**, la 356 l'étape **3**, la 357 l'étape **4**.

C'est exactement ce que `.agent/moteur.md` écrivait sous `target` depuis la task-16, avant qu'aucune
ligne n'existe pour l'appliquer : « *payer d'abord l'aurait rendu inexprimable pour toujours.
L'étape est donc à sa place alors même que ce moteur ne sait pas encore l'appliquer, ce qui fera de
son arrivée un ajout et non une reprise* ». C'est un ajout.

#### `anyPower` — la QUATRIÈME composante d'un coût, et pourquoi elle n'entre pas dans `power`

`CardCost` gagne `anyPower` à côté d'`energy`, `power` et `domains`. La 809.1.c.1 est catégorique —
« *The Power used to pay this cost may always be of **any Domain*** » —, donc :

- **l'écrire dans `power` aurait demandé un domaine que la règle n'exige pas.** `powerDomain()`
  (164.2.b.1) lit *le* domaine du coût ; un surcoût rangé là aurait été payable **uniquement** dans
  la couleur de la carte, ce qui est plus strict que le règlement ;
- **et il aurait rendu impayable un sort bi-domaine.** `CardCost::isRepresentable()` refuse un Power
  non nul sur deux domaines (les 41 du corpus) — un surcoût posé dans `power` aurait fait basculer
  en « illisible » un sort à Power **zéro** parfaitement lisible. Un refus fabriqué, sur une carte
  que rien ne taxait la veille.

**Il est payé APRÈS le domaine**, et c'est une règle d'arithmétique et non de style
(`PlayCard::payAnyPower()` `#apres-le-domaine`) : le Power d'un domaine nommé ne peut être payé que
par sa couleur, celui de la 809.1.c.1 par n'importe laquelle. Payer le second d'abord pourrait
consommer la seule rune que le premier attendait.

#### L'attente `pay` gagne une QUATRIÈME clef, absente quand rien ne taxe

`awaiting.detail` sert `{energy, power, anyPower?}`. La clef est **absente** quand aucune cible ne
taxe — la stance de `paidWith` (357.2) mot pour mot : un `0` se lirait « on a regardé et il n'y a
rien à payer d'autre », ce qui est une réponse, et la question ne se pose pas quand aucun
`[Deflect]` n'a été visé.

**Aucune ligne de JS ne bouge.** Le navigateur ne compose rien depuis ce champ : il l'imprime, comme
il imprime `energy` et `power`. Un client qui l'ignore tape une rune de moins et reste devant l'item
Pending — exactement ce que la tranche 1 disait déjà d'`energy`/`power`, et c'est pourquoi le
reste-à-payer est **servi** plutôt que déduit.

#### ⚖️ n°2 (option A) — une cible trop chère n'est pas offerte, et le budget est celui des SOURCES

`DeflectBudget` répond à « ce siège peut-il encore payer si je lui ajoute ce surcoût ? », et il le
demande au **même** `PaymentSolver` que l'offre, sur les **sources** (les runes de la Base) et pas
sur le seul Rune Pool. C'est ce qui garde l'offre vraie dans les deux sens :

- une cible qu'aucune combinaison ne paie **n'est pas énumérée** (355.8), donc `POST /action` n'a
  pas à la refuser et le journal ne la compte pas comme « déclinée » ;
- une cible qu'un **tap** rendrait payable **reste offerte**, parce que la 444.2.c laisse taper au
  moment de payer. La borner au pool aurait retiré à un humain une cible que la règle lui laisse.

**Et il regarde plus loin qu'une cible** (`RiftboundTargetChoice` `#le-surcout-court`,
`#le-minimum-est-exact`) : une carte qui cible **plusieurs** fois pourrait voir sa première
désignation manger le budget des suivantes, et l'attente `target` suivante n'aurait alors aucune
candidate — un gel, pas un refus. Le budget déduit donc ce qui est **déjà engagé** et réserve le
**minimum** des rangs qui restent.

#### ⚠️ ET UN INVARIANT DU MOTEUR EST TOMBÉ AVEC — un siège CPU ne pouvait plus payer

C'est la trouvaille de la tranche, et elle vient de la **mesure** et non d'une lecture :
`Annie Proving Grounds / Lux Proving Grounds` s'arrêtait sur « *Rule 444: seat 1 is a CPU seat and
left a Pending Chain Item behind* ».

`RiftboundAdvanceSession` `#inatteignable` tenait depuis la sous-tranche 5.1.1 de la task-19 un
invariant **mesuré** — « *un siège CPU tape ses runes AVANT de poser sa carte, donc le pool couvre au
`play:`* », 553 lignes `kind: pay` tombées à zéro. Il était exact tant que le Total Cost se lisait à
l'annonce ; la 356.2.a.2 le fait dépendre d'une cible choisie **après**, donc un siège qui tape
d'abord ne peut pas le connaître — pas « ne le calcule pas », **ne peut pas**.

**Les deux issues qui auraient été fausses, nommées :**

| Ce qu'on aurait pu écrire | Pourquoi non |
|---|---|
| que le CPU **prépaie le pire cas** avant de poser | il taperait des runes pour rien quand il finit sur une cible gratuite — `FirstPlayThenFirstMovePolicy` `#sans-add` |
| que le budget se borne au **pool** | un humain perdrait une cible que la 444.2.c lui laisse payer, et le test HTTP de cette tranche la paie précisément comme ça |

Ce qui est écrit est ce que le cadrage annonçait (« *`most_runes_ready` paie le surcoût* ») et ce que
la règle décrit : le siège CPU **achève** son paiement comme un humain depuis la 5.1.2 — même
politique, même `paymentActions()`, même `RiftboundPaymentAction`, une rune par pas. Le rang
`pay:{n}` que la 5.1.3 a retiré ne revient pas.

**`kind = pay` a donc de nouveau un producteur CPU**, ce que `.agent/database.md` disait impossible
depuis la 5.1.3. La ligne porte `decided_by = most_runes_ready` et un `action_id` en `add:`, donc une
mesure distingue toujours un tap d'un rang.

#### Mesuré

| | tranche 1 | tranche 2 |
|---|---|---|
| `make test` | 2 158 | **2 164** (39 766 assertions) |
| `test-suites-check` | 2 158 = 1341+217+499+101 | **2 164 = 1347+217+499+101** |
| `make stan` | [OK] | **[OK]**, baseline inchangée |
| `make cs` | 0 / 750 | **0 / 752** |
| `make js-check` / `js-test` | vert / 227 | **vert / 227** (aucune ligne de front ne bouge) |
| `make db-e2e` | 462/20/123/15/118/17/46/117 | **identiques**, aucun checkpoint rouge |

**`cible-attendue` n'a PAS changé de candidates**, ce que le cadrage donnait comme possible : ses
quatre candidates sont les unités de `Garen Proving Grounds`, et aucune ne porte `[Deflect]`.

##### CPU vs CPU — la paire de référence est IDENTIQUE au chiffre près

`Lux Proving Grounds` / `Garen Proving Grounds` : **17 / 50 / 31,4 / σ8,7**, 18-12, 464 cartes,
2 165 taps, 27 cibles, 289 résolutions, 13 856 pas, `draw` 139 / `deal_damage` 96 / `kill` 54, suite
**graine par graine** identique. C'est mesuré et non supposé : **aucun des deux decks ne porte de
carte à `[Deflect]`**, ce qui est le contrôle que le cadrage demandait.

##### La seconde paire est choisie pour la carte, et la mesure a d'abord choisi la MAUVAISE

**Le premier choix était `Vex Champion Deck`** — le deck le plus dense en `[Deflect]` du corpus (3
exemplaires : `Vex, Apathetic`, `Allay, Eager Admirer` ×2) — et il rend **zéro écart, graine par
graine**. La cause se lit dans le journal : sur soixante parties ce deck ne pose qu'**une seule**
carte (`unl-039-219`), ses Deflect n'étant pas exécutables. Une densité de LISTE n'est pas une
densité de PLATEAU, et c'est un critère de choix de plus pour les remesures à venir.

**Sur les 41 cartes du corpus qui impriment `[Deflect]`, SEPT sont exécutables** — exactement les
sept entrantes ci-dessus — et **quatre decks** en portent une. `Annie Proving Grounds` en porte deux
exemplaires (`Pouty Poro`), et l'adversaire est `Lux Proving Grounds`, qui porte le retrait :

| `Annie Proving Grounds` / `Lux Proving Grounds` | demi-tours | victoires | cartes | taps | pas | cibles | résolutions | Burn Out |
|---|---|---|---|---|---|---|---|---|
| avant | 17 / 76 / **42,6** / σ18,6 | **0 / 30** | 519 | 2 230 | 17 225 | 15 | 468 | 12 |
| après | 17 / 82 / **38,9** / σ16,8 | **1 / 29** | 514 | **2 122** | 16 091 | **20** | 432 | **3** |

`deal_damage` 170 → **159**, `draw` 234 → **216**, `kill` 64 → **57**. Le « avant » est pris sur le
même commit, `src/` remisé.

**Un deck qui perdait ses trente parties en gagne une**, et **les deux moitiés de la tranche y sont
mêlées** — c'est dit plutôt que caché : `Pouty Poro` **entre** (une entrante), donc le deck pose deux
cartes de plus ; et son `[Deflect]` **taxe** le retrait d'en face, donc `Lux` tue sept unités de
moins pour cinq choix de cible de plus. Les isoler demanderait un deck qui porte un `[Deflect]`
exécutable sans qu'il soit une entrante, et le corpus n'en a aucun — les sept exécutables **sont**
les sept entrantes.

**Les taps DESCENDENT (2 230 → 2 122) alors qu'un surcoût se paie**, ce qui est la lecture la moins
intuitive du tableau : ce ne sont pas les mêmes parties. Elles sont plus courtes (42,6 → 38,9
demi-tours) parce qu'un camp qui pose enfin quelque chose conteste, et douze Burn Out deviennent
trois.

#### Écarté nommément

Le Power **universel** comme SOURCE (163.2.b, aucun producteur — la 809.1.c.1 n'a besoin que du côté
**dépense**, et c'est ce que `anyPower` porte) ; `grant_keyword:deflect` (une caractéristique
**accordée**, refusée par sa famille — task-41 tranche 3) ; la **356.3** (cost increases) et la
**356.5** hors Deflect ; les remises d'un **autre** objet (356.4.a, task-43) ; le surcoût sur une
**capacité** (403.2 / 404 — `RiftboundPlayableCards` `#pas-pour-une-capacite` : son coût se paie à
l'étape 4 de la 404, que ce moteur ne pose pour aucune capacité, et la 404.2 laisse même y renoncer,
ce qu'aucune attente ne sait demander) ; et un plateau pré-monté `deflect-taxe` avec son parcours
Playwright — **impossible pour la septième fois**, et le mur est le même que celui de la tranche 1 :
`app:e2e:stage` ne fabrique aucun état, et un siège CPU choisit la **tête** de la liste de cibles,
donc aucune suite de gestes réels ne produit l'écran où un humain hésite devant une cible taxée. Le
geste est éprouvé au moteur, en unitaire, et de bout en bout sur le chemin HTTP
(`GameSessionTargetTest`, `GameSessionCpuPlaysTest`).

### Tranche 3 — les passives « *as an additional cost* » (356.2.a.1, 356.2.b.1, 363)

1. **Optionnelles à ressource** (6) et **`[Repeat]`** (15, si sa règle en fait un optionnel de la
   même forme) par le mécanisme de la tranche 1 : une forme de plus dans l'action, un surcoût dans
   le total, une **conséquence** exécutée à la résolution si payé (356.4.f.1 — « payé » = décidé).
2. **Optionnelles à `discard`** (3, 357.2) : le coût non standard de la task-29 tranche 2, posé
   sur une **carte** jouée et non une capacité — l'agent vérifie que `paidWith` sait le dire.
3. **Obligatoires** (356.2.a.1) : `Atakhan` « *kill a friendly unit* » cible (355.5 → la 355.8
   sur un coût, donc `awaiting.kind: target` **avant** `pay`) — la forme est celle de la task-40
   tranche 3 ; l'agent mesure combien sont obligatoires et lesquelles ciblent.
4. **Les conséquences `cost_modifier`** (356.4, 4 cartes) : une remise sur le coût de la carte
   elle-même — écrite si la forme est `own_play_cost` à montant constant, refusée par son nom sinon.

### Tranche 3 — LIVRÉE (2026-08-29)

**19 / 123 / 1 038 AU CHIFFRE PRÈS**, déclencheurs neutralisés **6**, listes de corpus **70 / 77**,
ÉCART **7**. Le rapport `--format=json` ne diffère **nulle part** ailleurs que dans les détails de
`unsupported_ability` : `effects`, `playable`, `effectFree`, `refusedCards`, `inert`, `inertCards`
et `totals` sont identiques au byte, et les autres catégories de refus tête pour tête.

**AUCUNE CARTE N'ENTRE, et c'est le résultat de la tranche plutôt que son échec.** Les quatre points
du cadrage ci-dessus valent **zéro** carte chacun, et ce n'est pas une prudence : c'est une mesure,
prise avant d'écrire une ligne et publiée telle quelle.

#### La lisibilité, pour la CINQUIÈME fois de ce dossier

`unsupported_ability: additional_cost` comptait **54 cartes** sous un seul mot ; il en compte
**ZÉRO**, remplacé par **seize lignes nommées** dont la somme est 54 au chiffre près. C'est le
mouvement de `activated` (task-29, dix familles), de `conditional` (task-35, huit lignes), de son
`existence` (tranche 2, quatre de plus) et d'`use_restriction` (task-41 tranche 2, trois lignes) —
et c'est le plus gros après le premier.

| Ligne | cartes | Ce qu'elle demande |
|---|---|---|
| `additional_cost:repeat` | **19** | 820.1.d.1 — exécuter l'effet une fois **de plus** à la résolution |
| `additional_cost:optional:resource` | **9** | 356.2.b — déclarer un coût dont le **montant est sur la carte** |
| `additional_cost:optional:discard` | 4 | 357.2 — un coût qui fait choisir dans une **main** (422.1.a) |
| `additional_cost:optional:exhaust` | 4 | 357.2 — un coût qui **cible** une unité amie |
| `additional_cost:mandatory:kill` | 3 | 356.2.a.1 + 356.7 — un `kill` **obligatoire** qui cible |
| `additional_cost:optional:kill:cost_modifier` | 2 | le coût, puis la remise qu'il déclenche (356.4) |
| `additional_cost:optional:spend_buff:waive_own_cost` | 2 | 702.2.b + 356.1.b — dépenser un compteur, puis **annuler** le coût |
| `additional_cost:optional:xp` | 2 | 728 — une ressource que la 163 ne compte pas du tout |
| `additional_cost:optional:xp:cost_modifier` | 2 | les deux à la fois |
| `additional_cost:applies_to_other` | 1 | 356.2.a.1 « *or another card* » — une passive (363) qui taxe **les autres** |
| `additional_cost:mandatory:kill:action` | 1 | l'obligatoire, plus un `play` en conséquence |
| `additional_cost:optional:discard:cost_modifier` | 1 | idem, en `discard` |
| `additional_cost:optional:kill` | 1 | 357.2 |
| `additional_cost:optional:resource:action` | 1 | 356.4.f.1 — « *If you do, draw 1* » |
| `additional_cost:optional:spend_buff:cost_modifier` | 1 | idem, en `spend_buff` |
| `additional_cost:repeat:instances` | 1 | 820.1.c.2 / 820.3 — **trois** instances, donc huit combinaisons |

**Le namer est UN et les deux sites l'appellent** (`AdditionalCostShape` `#pourquoi-une-classe`) :
le nœud de la 356.2 se lit à deux endroits du compilateur — une capacité de sorte `additional_cost`
et le champ `additionalCost` d'un `spell_effect` — et les deux jetaient le **même littéral** sans se
connaître, ce que `#jamais-deux-listes` refuse ailleurs.

#### ⚠️ Le cadrage se trompait sur QUATRE points, et chacun est mesuré

| Ce que le cadrage disait | Ce que le corpus dit |
|---|---|
| « `[Repeat]` (15, **si** sa règle en fait un optionnel de la même forme) » | **20 nœuds**, et la 820.1 dit en toutes lettres « *Repeat is an **Optional Additional Cost** keyword* » — la condition est remplie |
| « `Atakhan` — un coût qui **cible** » (donné comme l'obligatoire) | `Atakhan` (unl-170-219) est **optionnel** (« *You **may** kill a friendly unit* »). Les obligatoires sont **quatre** : `Cruel Patron`, `Stalking Wolf`, `Heedless Resurrection`, `Sacrifice` |
| « optionnelles à ressource (**6**) », « `discard` (**3**) », « `cost_modifier` (**4**) » | **11** en Energy/Power (plus **4** en XP, que la 163 ne compte pas), **5**, **6** — et le total de la famille est **55 nœuds sur 55 cartes**, pas 47 |
| « `additional_cost` **53** » | **54** à la mesure d'entrée du jour |

**Et les 47 comptés au cadrage n'étaient que la moitié visible** : **huit** nœuds vivent dans le
champ `additionalCost` d'un `spell_effect` plutôt qu'en capacité à part (`Meditation`, `Wallop`,
`Call to Glory`, `Conscription`, `Heedless Resurrection`, `Sacrifice`, `Ruthless Strike`,
`Rampage`). La 55e carte, `Akshan, Mischievous`, n'apparaît dans aucune ligne : elle bute plus tôt
sur `[Weaponmaster]`.

#### ⚠️ La FAMILLE ENTIÈRE vaut SEIZE cartes, et la forme de la tranche 1 en vaut ZÉRO

Mesuré par une **sonde jetable** (le motif de `#le-role-est-niche`, task-37) : le compilateur patché
pour **ignorer** tout coût additionnel, puis la couverture relue carte par carte.

| Sonde | Entrantes | Refusées plus profond |
|---|---|---|
| ignorer le coût additionnel | **16** | 38 |
| … **plus** le prédicat `conditional:named:paid_additional_cost` | **17** | 37 |

**Les seize se répartissent en QUATRE familles :**

- **six `[Repeat]`** (`Blood Rush`, `Feral Strength`, `Frigid Touch`, `Upstage Comedy`, `Square Up`,
  `Downstage Dramatics`) — et **cinq des six CIBLENT**. La 820.2.a donne à l'exécution
  supplémentaire sa **propre** salve de choix (« *Choices made for the additional execution do not
  have to be the same* »), donc les cinq demandent un second jeu de rangs de cible, c'est-à-dire de
  dupliquer `CompiledEffect::$steps` au moment où l'item déclare — un chantier qui traverse les
  quatre lecteurs de `compile()` ;
- **huit dont le coût POSE UNE QUESTION** — `kill` (4 : `Cruel Patron`, `Commander Ledros`,
  `Stalking Wolf`, `Atakhan`), `spend_buff` (3 : `Kraken Hunter`, `Wallop`, `Call to Glory`),
  `discard` (1 : `Brazen Buccaneer`) : un coût de la 357.2 sur une **carte** jouée, qui demande une
  désignation à l'étape 2 avant le paiement de l'étape 4. La 356.7 les nomme (« *Costs may be Energy
  costs, Power costs, or **non-standard costs*** ») et la 357.2.a cite `Cruel Patron` **par son
  nom** ;
- **une passive qui taxe une AUTRE carte** — `Dragon Roost`, ci-dessus ;
- **UNE SEULE dont le coût soit une ressource que la 163 compte** : `Clockwork Keeper`
  (ogn-044-298), « *As you play me, you may pay [Calm] as an additional cost. If you do, draw 1* ».

**⚠️ ET C'EST ELLE LA MESURE QUI COMPTE**, parce qu'elle est la seule carte du corpus dont le
mécanisme de la tranche 1 porterait la moitié « coût » **verbatim** : un optionnel, en ressources,
déclaré à l'étape 2, sans cible. Ce qui la retient est exactement les deux moitiés que ce dossier
n'a pas écrites — le **montant** est sur la carte (`#le-montant-vient-de-la-regle`) et la
**conséquence** (356.4.f.1) doit s'exécuter à la résolution. La 356.4.f.1 la cite d'ailleurs
elle-même en exemple.

**Les DIX autres occurrences de cette forme sont bloquées ailleurs** : elles tombent sur
`conditional:named:paid_additional_cost` — le « *If you paid the additional cost, …* » de la
356.4.f.1 écrit comme une condition plutôt que comme une conséquence — ou plus profond (`for_each`,
`choose`), et `Akshan, Mischievous` est refusée avant par `[Weaponmaster]`. Ce prédicat vaut **une**
carte de plus à lui seul (`Meditation`) : les autres branches demandent une **cible neuve**, que
`branchSteps()` refuse par construction (`ConditionalInstruction` `#pas-de-cible-a-elle`).

#### ⚠️ Ce qui sépare `[Accelerate]` de tout le reste : QUI écrit le montant

C'est la trouvaille structurelle de la tranche, et elle décide de ce qu'une task future devra
écrire. `AdditionalCost::appliedTo()` vit sous `Game/`, qui ne lit pas le corpus (§7.3), **et il le
peut parce que la 805.1.a écrit `[1][C]` dans la RÈGLE**. Les 54 autres écrivent leur montant sur la
**carte** — `[Repeat] [2]`, « *you may pay [Body] as an additional cost* », « *spend 5 XP* » — donc
leur surcoût devrait arriver **en argument**, exactement comme celui de `[Deflect]`
(`PlayCard::complete()` `$deflectSurcharge`, « *la Deflect Value est imprimée sur la carte visée,
donc du corpus* »).

Le précédent existe donc, et la voie est **nommée plutôt qu'ouverte** : ajouter un cas à
`AdditionalCost` dont `appliedTo()` ne saurait pas rendre le montant produirait un coût **offert et
impayable**, c'est-à-dire la machinerie sans entrée que la task-04 a écrite puis retirée une fois.
`AdditionalCost` `#un-seul-cas` et `#le-montant-vient-de-la-regle` portent les deux tableaux.

#### Mesuré

| | tranche 2 | tranche 3 |
|---|---|---|
| `riftbound:effects:coverage` | 19 / 123 / 1 038 | **19 / 123 / 1 038** |
| `make test` | 2 164 | **2 173** (41 009 assertions) |
| `test-suites-check` | 2 164 = 1347+217+499+101 | **2 173 = 1356+217+499+101** |
| `make stan` | [OK] | **[OK]**, baseline inchangée |
| `make cs` | 0 / 752 | **0 / 754** |
| `make js-check` / `js-test` | vert / 234 | **vert / 234** (aucune ligne de front ne bouge) |
| `make db-e2e` | 462/20/123/15/118/17/46/117 | **identiques**, aucun checkpoint rouge |

`make rules-check` vert aux **cinq** gardes après régénération du recensement ; l'index et les 45
sections sont inchangés.

##### CPU vs CPU — les deux paires sont IDENTIQUES au chiffre près

`Lux Proving Grounds` / `Garen Proving Grounds` : **17 / 50 / 31,4 / σ8,7**, 18-12, 464 cartes,
2 165 taps, 27 cibles, 289 résolutions, 13 856 pas, `draw` 139 / `deal_damage` 96 / `kill` 54, suite
**graine par graine** identique à la tranche 2. Ni l'un ni l'autre ne porte l'une des 54.

**La seconde paire est choisie sur ce que le deck JOUE** — la leçon de la tranche 2
(`#la-densite-de-liste-nest-pas-une-densite-de-plateau`) appliquée d'entrée. `Rumble Mecha Zero
Battering Ram` porte **six** des 54 au **MainDeck** (3 `Blood Rush`, 3 `Danger Zone`), dont
`Blood Rush` est l'une des six que `[Repeat]` ferait entrer. L'adversaire reste `Garen Proving
Grounds`, et le « avant » est pris sur le même commit, `src/` remisé.

| `Rumble Mecha Zero Battering Ram` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | pas | cibles | résolutions |
|---|---|---|---|---|---|---|---|
| avant | 17 / 30 / **19,1** / σ2,3 | 0 / 30 | 174 | 523 | 7 029 | 36 | 68 |
| après | 17 / 30 / **19,1** / σ2,3 | 0 / 30 | 174 | 523 | 7 029 | 36 | 68 |

Identique **graine par graine**, effets résolus compris (`deal_damage` 5,
`modifier:grant_keyword:assault:this_turn` 24, `:ganking:` 39).

**Et le zéro se lit précisément, parce que la base a été interrogée** : sur les 30 parties,
`Blood Rush` ou `Danger Zone` atteint la main du siège 0 dans **28** d'entre elles (56 sessions sur
les 60 des deux passages), et `session_decisions` ne porte **AUCUNE** ligne — ni action retenue, ni
`alternatives` — qui les nomme. Elles ne sont donc pas « rarement jouées » : elles ne sont **jamais
offertes**, ce qui est exactement ce qu'un refus de compilation doit produire. C'est la mesure de
`Mistfall` (`#duree-cpu-23-3`) une seconde fois, sur six exemplaires au lieu de trois.

#### Écarté nommément

**Les quatre points du cadrage**, chacun avec ce qui le débloquerait :

| Écarté | Ce qui le débloque |
|---|---|
| l'optionnel en **ressources** déclaré à l'étape 2 (11, plus 4 en XP) | pour la seule qui n'ait que ça (`Clockwork Keeper`) : un surcoût lu sur la CARTE et passé en argument (`#le-montant-vient-de-la-regle`) **et** la conséquence exécutée à la résolution. Pour les dix autres, en plus : le prédicat `paid_additional_cost` (356.4.f.1) **et** une cible neuve dans une branche de `conditional` |
| **`[Repeat]`** (20) | la duplication des pas du compilé à la déclaration, donc un second jeu de rangs de cible (820.2.a) |
| l'optionnel en `discard` / `kill` / `exhaust` / `spend_buff` (15) | une **question posée pendant l'étape 2 sur un COÛT** — la 357.2 sur une carte jouée, que la task-29 tranche 2 n'a écrite que pour une capacité et seulement quand la source paie avec elle-même |
| l'**obligatoire** (356.2.a.1, 4) | la même question, sans déclaration à offrir : les quatre sont un `kill` qui cible |
| la conséquence `cost_modifier` (6) et `waive_own_cost` (2) | rien de plus qu'au-dessus — la 356.4.f.1 n'est atteinte que si le coût a pu être déclaré |

**Et deux formes de plus, hors des quatre points** : `additional_cost:applies_to_other` (une passive
de la 363 qui taxe **les autres** cartes — `Dragon Roost`, à ranger avec les remises d'un autre
objet de la task-43) et `additional_cost:repeat:instances` (820.1.c.2 — trois instances font huit
combinaisons, ce que `RiftboundPlayableCard` `#au-plus-un` nomme déjà).

**Aucun plateau pré-monté ni parcours Playwright**, et pour la première fois du dossier ce n'est ni
`app:e2e:stage` ni la politique CPU qui l'empêche : il n'y a **rien à montrer**. Aucune des 54 n'est
offerte, donc aucun écran ne change — et `make js-e2e` n'est pas rejoué pour la même raison (aucune
ligne de `public/js/`, aucun champ de projection, `db-e2e` remontant les huit plateaux aux mêmes
comptes).

## BILAN de la task-42 — la 356 est entrée dans le moteur, et ce qu'elle laisse

Trois tranches, **treize cartes** entrées, **deux** producteurs de coût additionnel écrits sur les
cinq familles que la 356 décrit.

| | Tranche | 19 / N / M | Entrantes | Ce qui est écrit |
|---|---|---|---|---|
| 1 | `[Accelerate]` (805, 356.2.b) | 110 → **116** | 6 | le **premier optionnel** : déclaré par l'action, additionné au Total Cost, et l'entrée **prête** (359.2.d) |
| 2 | `[Deflect]` (809, 356.2.a.2) | 116 → **123** | 7 | le **premier obligatoire** : son montant naît de la cible, et `anyPower` entre comme quatrième composante d'un coût |
| 3 | les passives « *as an additional cost* » | 123 → **123** | 0 | seize lignes nommées, et la mesure qui dit pourquoi rien n'entre |

**Ce que la task a réellement installé n'est pas un mot-clef mais une ÉTAPE** : la 356 n'existait
pas dans `PlayCard` avant elle — l'étape 3 recopiait le coût imprimé — et elle y calcule désormais
un Total Cost qui est l'imprimé **plus** ce qu'un joueur a déclaré (356.2.b), **plus** ce qu'une
cible impose (356.2.a.2). C'est l'ordre du Process of Play qui le rend possible, et c'est ce que la
task-16 avait placé quatorze tasks plus tôt sans pouvoir l'appliquer.

**Ce qu'elle laisse est nommé et chiffré** :

- **54 cartes** sous seize lignes de la 356.2, dont la plus grosse (`[Repeat]`, 19) demande la
  duplication des pas d'un compilé et la plus fréquente (un coût qui **cible**, 19 avec les
  obligatoires) demande une question posée sur un COÛT ;
- **les 356.1, 356.3 et 356.5** hors de ce que les deux tranches ont touché, sans producteur ;
- **la 356.4** (les remises), dont celles qu'un **autre** objet accorde — la task-43 ;
- **le Power universel comme SOURCE** (163.2.b), toujours sans producteur : la 809.1.c.1 n'a eu
  besoin que du côté **dépense**, et `anyPower` le porte ;
- **le surcoût sur une CAPACITÉ** (403.2 / 404), que `RiftboundPlayableCards` `#pas-pour-une-capacite`
  écarte depuis la tranche 2.

**Et une seule ligne du dossier a bougé dans les trois tranches sans qu'aucune carte n'en soit
cause** : l'invariant « *un siège CPU tape ses runes AVANT de poser, donc le pool couvre au
`play:`* » est tombé à la tranche 2 (`#un-invariant-est-tombe-avec`), et il est tombé **par la
mesure**. C'est le seul défaut de moteur que cette task ait trouvé, et il n'était pas trouvable
avant qu'un coût dépende d'une cible.

## Décisions ⚖️ — TRANCHÉS

**TRANCHÉS le 2026-08-26 (Raulnet) : n°1 = A (l'action porte le choix — `play:{instance}:{location}:accelerate`, le glissé pose sans, le menu offre les deux), n°2 = A (une cible trop chère n'est pas offerte).**

Le texte des options est gardé pour ce qu'il a coûté de les écarter.

**⚖️ n°1 — comment un humain déclare un coût optionnel (356.2.b.1, « *in step 2* »).**
**A (recommandée)** — l'action le porte : `play:{instance}:{location}:accelerate`, la stance de
`PlayLocation` (« *un choix fait à l'annonce se porte par l'action qui annonce* ») ; le glissé pose
sans, le menu offre les deux ; aucune attente de plus, `gestures` sert les deux formes. **B** — une
attente `choice` posée après l'annonce : une question de plus pour un choix que la règle situe à
l'annonce, et le glissé devrait y répondre. **C** — toujours payer si on peut : un choix pré-fait par
le serveur, ce que le ⚖️ de la 5.1 refuse.

**⚖️ n°2 — une cible trop chère (Deflect).** **A (recommandée)** — elle **n'est pas offerte**
comme candidate à la 355.8 (l'offre est vraie : `#lannulation-suit-la-ressource`), et un sort dont
aucune cible n'est payable est injouable sous `not_payable`. **B** — offerte, et le paiement échoue
ensuite : un `422` là où l'offre aurait dû se taire, et un humain qui reprend (444.2.a) une carte
qu'on lui a laissé poser.

## Mesure de fin

`unsupported_keyword` 163 → **~87** (`accelerate` et `deflect` à zéro), `additional_cost` 53 → N
(les obligatoires à cible et les conséquences hors forme nommées) ; les colonnes de
`effects:coverage` par tranche avec les entrantes nommées ; les deux listes de corpus de
`RiftboundPlayableCardsTest` (elles bougent : un `[Accelerate]` à Power Fury ne se paie pas avec
des runes Mind — nommé) ; `make test` +N, stan, cs, suites ; Lux/Garen à chaque tranche (les deux
decks portent-ils du Deflect ? l'agent mesure — si oui, **l'issue peut bouger** et c'est le
résultat) ; `db-e2e` : `cible-attendue` peut changer de candidates ; `js-e2e` ; un parcours
Playwright pour l'entrée de menu « avec Accelerate » si un plateau le permet.

## Hors périmètre — nommé

Le Power universel comme **source** (163.2.b, aucun producteur — Deflect n'a besoin que du côté
**dépense**) ; les 356.3 (cost increases) et 356.5 hors Deflect ; les remises d'un **autre** objet
(356.4.a, `Eager Apprentice` — une capacité `static`, task-43) ; les 41 bi-domaines de
`CardCost::isRepresentable()` (une lecture du coût imprimé, pas ce chantier) ; `[Repeat]` si sa
règle en fait autre chose qu'un coût optionnel (à mesurer avant la tranche 3).

**Et la famille VOISINE, signalée par Raulnet le 2026-08-29 à la lecture du bilan : `[Flow]`
(829), le coût ALTERNATIF.** Elle n'est pas de cette task et il faut savoir pourquoi : la 356.2
fait payer PLUS (un coût qui s'ajoute), la 829.1.c.1 fait payer AUTRE CHOSE — « *an alternate cost
that **replaces** the base cost of the spell to be paid during finalization* » — depuis une autre
zone (le Trash, 829.1.b), puis bannit. ~15 sorts Vendetta la portent (`Death Mark`, `Dredge Up`,
`Lacerate`…), tous refusés sous le motif nommé `unsupported_ability: alternate_play_cost` ×15.
TROIS verrous, par ordre de coût : une zone d'origine Trash dans `PlayCard::begin()` (la liste de
deux zones est délibérée — main, Champion Zone) ; un lecteur de coût qui REMPLACE au lieu
d'ajouter (ni `AdditionalCost` ni `anyPower` ne savent le dire) ; et le bannissement de la
829.1.b.1, un *delayed replacement effect* (367, 389) — la famille `replacement` n'a AUCUN
producteur dans ce moteur, et c'est le verrou le plus cher. Une task à part entière, pas une
tranche de plus ici.

**Et un CAS PARTICULIER que la task Flow devra prévoir, signalé par Raulnet le même jour :
`Kennen, Storm of Shuriken`** (ven-113-166, ven-113a-166) — « *When I conquer, give a spell in
your trash **[Flow] equal to its cost** this turn* ». Trois choses qu'aucun sort à `[Flow]`
imprimé ne pose : le mot-clef est **ACCORDÉ** et non imprimé (la famille `grant_keyword`, que
`GrantableKeywords` devra apprendre — et l'accord vise un objet **au Trash**, une zone qu'aucun
ciblage n'atteint aujourd'hui, la 355.9 n'énumérant que le Board) ; son montant est **DÉRIVÉ** —
« *equal to its cost* », le coût imprimé de la carte visée, donc pas un `[Flow N]` constant mais
une valeur lue sur la cible, la forme que le compilateur refuse ailleurs sous `stat_ref` ; et il
porte une **DURÉE** (« *this turn* »), c'est-à-dire un accord continu sur un objet HORS du Board,
ce que le régime des accords (relus, jamais posés) n'a jamais eu à faire. Le déclencheur, lui,
est prêt : `conquered` a son émetteur depuis la task-40. La carte joue donc « payer le coût
NORMAL de la carte, mais comme un Flow » — depuis le Trash, avec bannissement — et c'est le pont
entre les deux familles : un coût alternatif dont le montant est le coût de base.

## Mesures

Blocs déménagés depuis `.agent/mesures.md` le 2026-09-04 (task-62), mot pour
mot, ancres conservées.

<a id="accelerate-remesure"></a>
**ET 19 ET 116 DEPUIS LE 2026-08-27 — task-42, tranche 1, ACCELERATE (805).** C'est la
**septième** façon de bouger ces chiffres, et elle n'était pas dans la liste : un **coût**.
Les six façons précédentes portaient toutes sur ce qu'une carte *fait* — un émetteur, un
applicateur, un artefact réparé, une classification, un prédicat de plateau, une passive ;
celle-ci porte sur ce qu'elle *coûte*, et c'est la 356 qui entre dans le moteur avec elle.

| | task-41 tranche 3 | task-42 tranche 1 |
|---|---|---|
| jouables avec effet | 19 | **19** |
| exécutables sans effet | 110 | **116** |
| refusées | 1 051 | **1 045** |
| déclencheurs neutralisés | 6 | **6** |
| `unsupported_keyword` | 164 | **128** |
| dont `accelerate` | **39** | **0** |
| `unsupported_ability` | 302 | **314** (`static` 151 → **162**) |
| `unsupported_node` | 252 | **259** (`optional` 30 → **32**) |
| `trigger_subject_unknown` | 53 | **57** (`self/unrecorded` 9 → **13**) |
| `unsupported_field` | 10 | **14** (`discard.target:none` 0 → **4**) |
| `unsupported_trigger` | 68 | **70** (`filters` 27 → **29**) |
| `unsupported_effect` | 118 | **119** |
| liste jouable, plateau vide | 60 | **66** |
| liste jouable, une unité au Battlefield | 67 | **73** |

**SIX cartes entrent sur les TRENTE-NEUF que le mot-clef retenait**, et trente-trois sont
refusées **plus profond** — le mouvement de Ganking et d'Ambush pour la troisième fois : *un
mot-clef qui refusait une carte n'était pas son seul obstacle, c'était le premier rencontré.*

| Ce qui entre | Ce qu'elle imprime |
|---|---|
| `Blazing Scorcher` (ogn-001-298) | `[Accelerate]` et **rien d'autre** |
| `Legion Rearguard` (ogn-010-298) | idem |
| `Kai'Sa, Survivor` (ogn-039-298, ogn-039a-298, ven-sp1-006) | plus « *When I conquer, draw 1* » (task-40, tranche 2) |
| `Sharkling` (unl-006-219) | plus `[Assault 4]` (task-23, tranche 1) |

**TROIS des trente-trois retombent sur un AUTRE mot-clef** (`deflect` 37 → 39,
`weaponmaster` 15 → 16), ce qui est la lecture la plus nette de la phrase ci-dessus : la même
carte est refusée par la ligne suivante de son propre texte.

<a id="un-cout-nest-pas-un-effet"></a>
**⚠️ ET LE COMPILATEUR N'A PAS ÉTÉ ASSOUPLI — c'est le point de doctrine de la tranche.**
`[Accelerate]` n'entre pas dans `IGNORED_KEYWORDS`, la liste des mots-clefs **purement
permissifs** : il n'est pas permissif, il **coûte**. Il entre parce qu'un lecteur existe
désormais — `AdditionalCost`, que l'offre consulte et que `PlayCard` applique —, exactement
comme `[Assault X]` est entré le jour où le `LayersResolver` a su l'appliquer
(`RiftboundEffectCompiler` `#appliques`). La 805.3 (« *has no function while on the board* »)
dit pourquoi il ne laisse **rien** derrière lui : ce n'est ni un effet de couche, ni une
permission, c'est une ligne de la 356 qui a été payée ou non.

**Un `[Accelerate]` À MONTANT est refusé par son nom** (`accelerate:valued`), et le corpus n'en
porte aucun : la 805.1.a écrit `[1][C]`, un coût **fixe**, donc une valeur lue sur la carte
décrirait autre chose que ce que le moteur applique. Zéro occurrence aujourd'hui, refus écrit
quand même — c'est la stance des `match` qui lèvent.

<a id="les-deux-formes-inexprimables"></a>
**⚠️ LES DEUX FORMES DE LA 805.1.a QUE CE MOTEUR NE SAIT PAS PAYER N'ONT AUCUN OCCUPANT**,
mesuré avant d'écrire une ligne : les 39 cartes à `[Accelerate]` sont **toutes** des unités à
**exactement un** domaine. Ni la 805.1.a.2 (« *If I have no domain … [A]* », qui demanderait le
Power **universel** de la 163.2.b, sans producteur), ni un multi-domaine « l'un **ou** l'autre »
(que `CardCost::isRepresentable()` refuse déjà pour les 41 bi-domaines à Power non nul) n'existe
au corpus. Les deux tombent donc sur des gardes **antérieures** — `PaymentSolver::options()`
rend `[]`, donc la seconde forme n'est simplement pas énumérée — sans qu'une branche ait été
écrite pour elles.

<a id="deflect-remesure"></a>
**ET 19 ET 123 DEPUIS LE 2026-08-29 — task-42, tranche 2, DEFLECT (809, 356.2.a.2).** C'est
la septième façon de bouger ces chiffres pour la seconde fois — un **coût** —, et le premier
de ce moteur dont le montant ne se lise ni sur la carte jouée ni sur ce que son contrôleur a
déclaré, mais sur la **cible** que la 355.8 vient de désigner.

| | task-42 tranche 1 | tranche 2 |
|---|---|---|
| jouables avec effet | 19 | **19** |
| exécutables sans effet | 116 | **123** |
| refusées | 1 045 | **1 038** |
| déclencheurs neutralisés | 6 | **6** |
| `unsupported_keyword` | 128 | **92** |
| dont `deflect` | **39** | **0** |
| `unsupported_ability` | 314 | **319** (`static` 162 → **167**) |
| `unsupported_effect` | 119 | **125** |
| `unsupported_trigger` | 70 | **74** |
| `unsupported_node` | 259 | **263** |
| `trigger_subject_unknown` | 57 | **60** |
| `unemitted_event` | 34 | **39** (`chosen` 5 → **10**) |
| `targeting_effect` | 50 | **52** (`deal_damage:determiner:any` 0 → **2**) |
| liste jouable, plateau vide | 66 | **70** |
| liste jouable, une unité au Battlefield | 73 | **77** |

**SEPT cartes entrent sur les TRENTE-NEUF que le mot-clef retenait**, et trente-deux sont
refusées **plus profond** — le mouvement de Ganking, d'Ambush et d'Accelerate pour la
**quatrième** fois, dont **trois** qui retombent sur un autre mot-clef de leur propre texte
(`tank` 20 → 21, `weaponmaster` 16 → 18).

| Ce qui entre | Ce qu'elle imprime |
|---|---|
| `Pouty Poro` (ogn-013-298, unl-220-219) | `[Deflect]` et **rien d'autre** |
| `Navori Scout` (sfd-037-221) | idem |
| `Rengar, Unseen` (unl-024-219, unl-024a-219) | idem |
| `Steel Paws` (ven-043-166) | plus un `[Empower]` que la task-41 tranche 2 a rendu offrable |
| `Bird` (unl-t02) | un **token** (179), donc jamais en main |

**QUATRE des sept entrent dans les deux listes de corpus** (66/73 → **70/77**) et l'ÉCART
reste **7** pour la dixième fois de suite : `Rengar, Unseen` (×2) demande 3 Energy + 1 Power
**Chaos** que les runes Mind du balayage ne produisent pas — le motif du paiement pour la
onzième fois —, et `Bird` est un token. Les quatre autres entrent des deux côtés : porter
`[Deflect]` ne fait pas cibler, ça fait **coûter à qui cible**.

<a id="un-cout-lu-sur-la-cible"></a>
**⚠️ ET LE COMPILATEUR N'EST PAS ASSOUPLI, pour la même raison qu'à la tranche 1** :
`[Deflect]` n'entre pas dans `IGNORED_KEYWORDS` — il n'est pas permissif, il **coûte**. Il
entre parce qu'un lecteur existe, et ce lecteur est nouveau dans ce moteur : la 809.3 en fait
une **caractéristique** (« *Deflect Value* »), donc `RiftboundEffectCompiler::deflectValueOf()`
la lit comme le `LayersResolver` lit un `[Assault X]`. La différence tient en un mot — un
`[Assault]` change ce que sa carte **fait**, un `[Deflect]` change ce qu'une **autre** carte
coûte.

**`carriesDeflect()` a cédé la place à `deflectValueOf()`**, et c'est le même écart qu'entre
un booléen et un compteur : la 809.2 dit que deux instances se **somment** (« *the values are
summed* »), donc un booléen aurait taxé une fois là où la règle taxe deux fois. Un
`[Deflect]` nu vaut **1** (809.1.b.3, « *X is 1 if omitted* »), et un montant qui n'est pas un
entier est refusé **par son nom** (`deflect:malformed_value`) — zéro occurrence au corpus,
refus écrit quand même, la stance des `match` qui lèvent.

<a id="sept-executables-sur-quarante-et-une"></a>
**⚠️ ET LA SECTION 136 N'EST PAS LUE, ce qui est mesuré et non oublié** : le corpus porte
**42** occurrences de `[Deflect]` sur 41 cartes, dont **une** vit dans `effectTextAbilities`
(`Solari Sunhawk`, ven-122-166). Un Effect Text n'est actif que sous attachement (136.2.b), et
la Deflect Value de la 809.3 est une caractéristique de l'objet **visé** — donc la lire là
demanderait de savoir à qui le gear est attaché au moment du ciblage, ce que la 718.3 sait
dire et qu'aucune ligne de ce chemin ne demande. `deflectValueOf()` lit `abilities` **et rien
d'autre**, et le dire ici est ce qui empêchera de croire que 41 = 42.

<a id="loffre-est-vraie-des-deux-cotes"></a>
**⚖️ n°2 (option A) — une cible trop chère n'est pas offerte, et le budget est celui des
SOURCES.** `DeflectBudget` pose la question au **même** `PaymentSolver` que l'offre de cartes,
donc sur les runes de la Base et pas sur le seul Rune Pool. C'est ce qui garde l'offre vraie
**dans les deux sens** : une cible qu'aucune combinaison ne paie n'est pas énumérée (355.8,
donc `POST /action` n'a rien à refuser et le journal ne la compte pas comme déclinée), et une
cible qu'un **tap** rendrait payable reste offerte — la 444.2.c laisse taper au moment de
payer, et la borner au pool aurait retiré à un humain une cible que la règle lui laisse.

**Et il regarde plus loin qu'une cible** : une carte qui cible plusieurs fois pourrait voir sa
première désignation manger le budget des suivantes, et l'attente `target` d'après n'aurait
alors aucune candidate — un **gel**, pas un refus. `RiftboundTargetChoice`
`#le-surcout-court` déduit ce qui est déjà engagé et `#le-minimum-est-exact` réserve le
minimum des rangs qui restent.

<a id="anypower-nest-pas-un-domaine"></a>
**`anyPower` EST UNE QUATRIÈME COMPOSANTE DE COÛT, et pas une clef de plus dans `power`**
(809.1.c.1, « *may always be of any Domain* »). Deux raisons, et la seconde n'était pas
prévue : les clefs de `power` sont le vocabulaire fermé des **domaines**, donc y écrire « any »
ferait passer un non-domaine pour un domaine ; et un surcoût rangé là ferait basculer en
« illisible » (`CardCost` `#domaine`) un sort **bi-domaine à Power zéro** parfaitement lisible
la veille — un refus fabriqué sur une carte que rien ne taxait. Il se paie **après** le
domaine nommé, parce qu'une couleur qui peut tout payer ne doit pas consommer la seule rune
que l'autre attendait.

<a id="duree-cpu-42-1"></a>
#### Ce qu'Accelerate y a changé — remesuré le 2026-08-27 (task-42, tranche 1)

**La paire de référence ne bouge pas d'un chiffre**, et c'est la preuve de non-régression attendue :
ni `Lux Proving Grounds` ni `Garen Proving Grounds` ne porte l'une des six cartes que la tranche
ouvre — mesuré sur les deux listes.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-41 tranche 3 | 17 / 50 / **31,4** / σ8,7 | 18 / 12 | 464 | 2 165 | 27 | 289 | 13 856 |
| task-42 tranche 1 | 17 / 50 / **31,4** / σ8,7 | 18 / 12 | 464 | 2 165 | 27 | 289 | 13 856 |

Suite identique **graine par graine** (`22,50,30,26,37,45,35,37,36,41,19,19,35,27,23,34,23,48,41,
28,35,17,23,34,25,32,36,38,24,22`), mêmes effets résolus (`draw` 139, `deal_damage` 96, `kill` 54),
0 Burn Out, 0 choix de la 422.1.a.

**LA SECONDE PAIRE EST CHOISIE POUR LA CARTE, et pour ce qu'elle N'A PAS** : `Voilbear Dragon
Storm` est le seul deck du corpus à porter **trois** `Blazing Scorcher` au MainDeck, c'est-à-dire
une entrante dont le texte de règles est `[Accelerate]` et **rien d'autre**. Les cinq autres
entrantes portent un déclenchement ou un second mot-clef, qui auraient mêlé une seconde mesure à
celle-ci. L'adversaire reste `Garen Proving Grounds`, et le « avant » est pris sur le même commit,
`src/` et `public/` remisés.

| `Voilbear Dragon Storm` / `Garen Proving Grounds` | demi-tours | **victoires** | cartes | taps | pas | résolutions |
|---|---|---|---|---|---|---|
| avant | 17 / 30 / **18,8** / σ2,4 | **0 / 30** | 109 | 414 | 6 231 | **0** |
| après | 17 / 35 / **20,4** / σ4,0 | **9 / 21** | **153** | **614** | **7 222** | **7** |

**UN DECK QUI PERDAIT SES TRENTE PARTIES EN GAGNE NEUF**, pour **quarante-quatre cartes jouées de
plus** — soit très exactement ce que trois exemplaires tirés sur trente parties donnent. Les parties
rallongent (18,8 → 20,4) et leur écart-type double, ce qui est le sens attendu d'un camp qui cesse
de subir : un Battlefield change de mains au lieu d'être tenu sans opposition.

<a id="le-corsaire-attendait-un-adversaire"></a>
**⚠️ ET LES SEPT `deal_damage` NE VIENNENT PAS DE LA CARTE ENTRANTE — c'est la trouvaille de la
mesure, et elle se lit depuis l'AUTRE siège.** `Blazing Scorcher` n'exécute rien, et aucune des 19
cartes à effet du corpus n'est dans cette liste : les sept résolutions viennent de **`Crackshot
Corsair`**, dans le deck d'en face — l'Attack Trigger que la task-40 tranche 3 a ouvert (355.5.b),
qui ne peut partir que si quelqu'un vient **contester** un Battlefield.

Un deck qui n'avait rien à poser ne déclenchait donc pas les capacités de son **adversaire**, et
c'est `#duree-cpu-16` (« *une mesure CPU vs CPU est d'abord une mesure de ce que le corpus laisse
jouer* ») dans une forme que dix-neuf remesures n'avaient pas encore produite : ce n'est pas le
corpus du deck mesuré qui borne, c'est le sien **plus** celui d'en face.

**⚠️ ET CE QUE LA MESURE NE MONTRE PAS EST LA MOITIÉ DE LA TRANCHE** : un siège CPU ne **déclare
jamais** un coût optionnel. `first_play_then_first_move` prend la première forme offerte et l'offre
range la nue en tête (`RiftboundTurnActions` `#troisieme-segment`), donc **aucune unité n'est entrée
prête de toute la mesure** — les 44 cartes de plus sont posées épuisées, comme les autres. Ce qui
bouge est le **nombre de cartes jouables**, et rien d'autre. C'est le même aveu que celui des
activations (378, « *when and whether* »), et le premier chiffre qui dira ce que la seconde forme
vaut appartient à la **task-44**.

<a id="duree-cpu-42-2"></a>
#### Ce que Deflect y a changé — remesuré le 2026-08-29 (task-42, tranche 2)

**La paire de référence ne bouge pas d'un chiffre**, et c'est mesuré plutôt que supposé : **aucun
des deux decks ne porte de carte à `[Deflect]`** — les 41 du corpus croisées aux deux listes, zéro
de part et d'autre.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-42 tranche 1 | 17 / 50 / **31,4** / σ8,7 | 18 / 12 | 464 | 2 165 | 27 | 289 | 13 856 |
| tranche 2 | 17 / 50 / **31,4** / σ8,7 | 18 / 12 | 464 | 2 165 | 27 | 289 | 13 856 |

Suite identique **graine par graine** (`22,50,30,26,37,45,35,37,36,41,19,19,35,27,23,34,23,48,41,
28,35,17,23,34,25,32,36,38,24,22`), mêmes effets résolus (`draw` 139, `deal_damage` 96, `kill` 54),
0 Burn Out.

<a id="la-densite-de-liste-nest-pas-une-densite-de-plateau"></a>
**⚠️ ET LA SECONDE PAIRE A D'ABORD ÉTÉ MAL CHOISIE, ce qui est le renseignement de la remesure.**
Le premier choix était `Vex Champion Deck` — le deck le plus dense en `[Deflect]` du corpus, trois
exemplaires (`Vex, Apathetic` en Chosen Champion, `Allay, Eager Admirer` ×2 au MainDeck) — et il
rend **zéro écart, graine par graine** : 17 / 72 / 37,7 / σ17,5, 0-30, 374 cartes, 306 résolutions,
avant comme après.

La cause se lit dans `session_decisions` et non dans la liste : sur soixante parties, ce deck ne
pose qu'**une seule** carte (`unl-039-219`), et pas un seul de ses `[Deflect]` n'atteint le Board —
ils ne sont pas exécutables. **Une densité de LISTE n'est pas une densité de PLATEAU**, et c'est un
critère de choix de plus pour les remesures à venir : la bonne question n'est pas « quel deck porte
le plus de cartes visées » mais « quel deck en **joue** ».

**Sur les 41 cartes qui impriment `[Deflect]`, SEPT sont exécutables** — exactement les sept
entrantes de la tranche — et **quatre decks** en portent une.

<a id="deux-moitiés-melees-et-dites"></a>
#### La seconde paire, choisie sur ce que le deck JOUE

`Annie Proving Grounds` porte deux `Pouty Poro`, et l'adversaire est `Lux Proving Grounds`, qui
porte le retrait (`deal_damage`, `kill`). Le « avant » est pris sur le même commit, `src/` remisé.

| `Annie Proving Grounds` / `Lux Proving Grounds` | demi-tours | **victoires** | cartes | taps | pas | cibles | résolutions | Burn Out |
|---|---|---|---|---|---|---|---|---|
| avant | 17 / 76 / **42,6** / σ18,6 | **0 / 30** | 519 | 2 230 | 17 225 | 15 | 468 | 12 |
| après | 17 / 82 / **38,9** / σ16,8 | **1 / 29** | 514 | **2 122** | 16 091 | **20** | 432 | **3** |

`deal_damage` 170 → **159**, `draw` 234 → **216**, `kill` 64 → **57**.

**Un deck qui perdait ses trente parties en gagne une**, et **les deux moitiés de la tranche y sont
mêlées** — c'est dit plutôt que caché : `Pouty Poro` **entre** (une entrante), donc le deck pose
deux cartes de plus ; et son `[Deflect]` **taxe** le retrait d'en face, donc `Lux` tue sept unités
de moins pour cinq choix de cible de plus. Les isoler demanderait un deck qui porte un `[Deflect]`
exécutable **sans** qu'il soit une entrante, et le corpus n'en a aucun : les sept exécutables *sont*
les sept entrantes.

**Les taps DESCENDENT (2 230 → 2 122) alors qu'un surcoût se paie**, ce qui est la lecture la moins
intuitive du tableau et qui n'est pas une contradiction : ce ne sont pas les mêmes parties. Elles
sont plus courtes (42,6 → 38,9 demi-tours) parce qu'un camp qui pose enfin quelque chose conteste,
et douze Burn Out deviennent trois.

<a id="un-invariant-est-tombe-avec"></a>
**⚠️ ET UN INVARIANT DU MOTEUR EST TOMBÉ AVEC — c'est LA MESURE qui l'a trouvé.** Le premier
passage de cette paire s'est arrêté sur « *Rule 444: seat 1 is a CPU seat and left a Pending Chain
Item behind* », la levée que `RiftboundAdvanceSession` `#inatteignable` posait depuis la
sous-tranche 5.1.1 de la task-19.

Son motif était **mesuré** et il a cessé d'être vrai : « *un siège CPU tape ses runes AVANT de poser
sa carte, donc le pool couvre au `play:`* » suppose que le Total Cost se lise à l'annonce, et la
356.2.a.2 le fait dépendre d'une cible choisie à l'étape **2** — après le tap. Un siège qui tape
d'abord ne peut donc pas le connaître ; pas « ne le calcule pas », **ne peut pas**.

**La branche paie désormais**, par le chemin **humain** de la 5.1.2 : même politique
(`most_runes_ready`), même `paymentActions()`, même `RiftboundPaymentAction`, une rune par pas. Le
rang `pay:{n}` que la 5.1.3 a retiré ne revient pas, et `kind = pay` **retrouve un producteur CPU**
— la première fois depuis le 2026-08-17. Détail et les deux issues écartées :
`RiftboundAdvanceSession` `#il-tape-apres-aussi`.

**Ce que ça ne dit PAS**, et c'est la phrase des vingt remesures précédentes : rien ici ne juge
`first_legal_target`, qui prend la **tête** de la liste de candidates — donc un siège CPU ne
choisit jamais une cible *parce qu'*elle est moins chère, il tombe dessus. Ce qui est mesuré est le
nombre de cartes jouables et le prix de ce qu'on vise, jamais une stratégie.

<a id="la-356-2-na-aucun-occupant"></a>
#### Ce que les passives « *as an additional cost* » y ont changé — remesuré le 2026-08-29 (task-42, tranche 3)

**RIEN, sur les DEUX paires, et c'est la CINQUIÈME tranche du dossier à ne déplacer aucune
colonne** — 19 / 123 / 1 038 au chiffre près, déclencheurs neutralisés 6, listes de corpus 70 / 77.
Le rapport `--format=json` ne diffère **nulle part** ailleurs que dans les détails de
`unsupported_ability` : `effects`, `playable`, `effectFree`, `refusedCards`, `inert`, `inertCards`
et `totals` sont identiques au byte.

**CE QUI BOUGE EST LA LISIBILITÉ, pour la CINQUIÈME fois** — après `activated` (task-29, dix
familles), `conditional` (task-35, huit lignes), son `existence` (tranche 2, quatre de plus) et
`use_restriction` (task-41 tranche 2, trois lignes). `unsupported_ability: additional_cost` comptait
**54 cartes** sous un seul mot et en compte **ZÉRO**, remplacé par **seize** lignes dont la somme
est 54 au chiffre près :

| | avant | après |
|---|---|---|
| `additional_cost` | **54** | **0** |
| `additional_cost:repeat` | — | **19** |
| `additional_cost:optional:resource` | — | **9** |
| `additional_cost:optional:discard` | — | **4** |
| `additional_cost:optional:exhaust` | — | **4** |
| `additional_cost:mandatory:kill` | — | **3** |
| `:optional:kill:cost_modifier`, `:optional:spend_buff:waive_own_cost`, `:optional:xp`, `:optional:xp:cost_modifier` | — | **2** chacune |
| `:applies_to_other`, `:mandatory:kill:action`, `:optional:discard:cost_modifier`, `:optional:kill`, `:optional:resource:action`, `:optional:spend_buff:cost_modifier`, `:repeat:instances` | — | **1** chacune |

**Le namer est UN et les deux sites du compilateur l'appellent** (`AdditionalCostShape`
`#pourquoi-une-classe`) : le nœud de la 356.2 se lit à deux endroits — une capacité de sorte
`additional_cost` (47 du corpus) et le champ `additionalCost` d'un `spell_effect` (8 autres) — et
les deux jetaient le **même littéral** sans se connaître.

<a id="la-famille-vaut-seize-cartes"></a>
**⚠️ LA FAMILLE ENTIÈRE VAUT SEIZE CARTES, mesuré par une SONDE JETABLE** — le motif de
`#le-role-est-niche` (task-37) : le compilateur patché pour **ignorer** tout coût additionnel, la
couverture relue carte par carte, la sonde retirée. Seize cartes entreraient, dix-sept avec le
prédicat `conditional:named:paid_additional_cost` — et **aucune n'est écrivable par le mécanisme de
la tranche 1** :

| Famille | Entrantes | Ce qu'il faudrait |
|---|---|---|
| `[Repeat]` (820) | 6 | exécuter l'effet une fois de plus (820.1.d.1), et **cinq des six ciblent** — la 820.2.a leur donne leur PROPRE salve de choix, donc un second jeu de rangs |
| un coût qui **pose une question** | 8 | `kill` 4, `spend_buff` 3, `discard` 1 — la 357.2 sur une **carte** jouée, une désignation à l'étape 2 avant le paiement de l'étape 4 |
| une passive qui taxe une **autre** carte | 1 | `Dragon Roost` — 356.2.a.1 « *or another card* », à ranger avec les remises de la task-43 |
| un optionnel en **ressources** | **1** | `Clockwork Keeper` — voir ci-dessous |

<a id="clockwork-keeper-est-la-plus-proche"></a>
**⚠️ ET LA CARTE LA PLUS PROCHE EST CELLE QUE LA RÈGLE PREND EN EXEMPLE.** `Clockwork Keeper`
(ogn-044-298) — « *As you play me, you may pay [Calm] as an additional cost. If you do, draw 1* » —
est la **seule** du corpus dont le coût soit une ressource que la 163 compte, sans cible et sans
rien d'autre, et la 356.4.f.1 la cite nommément. Ce qui la retient est exactement les deux moitiés
que cette tranche n'écrit pas : le **montant est sur la carte** et la **conséquence** doit s'exécuter
à la résolution.

**Les dix autres occurrences de cette forme sont bloquées ailleurs**, sur
`conditional:named:paid_additional_cost` (le « *If you paid the additional cost, …* » écrit comme
une **condition** plutôt que comme une conséquence) ou plus profond. Ce prédicat vaut **une** carte
de plus à lui seul : les autres branches demandent une **cible neuve**, que `branchSteps()` refuse
par construction.

<a id="qui-ecrit-le-montant"></a>
**⚠️ CE QUI SÉPARE `[Accelerate]` DE TOUT LE RESTE EST *QUI ÉCRIT LE MONTANT*.**
`AdditionalCost::appliedTo()` vit sous `Game/`, qui ne lit pas le corpus (§7.3), **et il le peut
parce que la 805.1.a écrit `[1][C]` dans la RÈGLE**. Les 54 autres l'écrivent sur la **carte** —
`[Repeat] [2]`, « *pay [Body]* », « *spend 5 XP* » —, donc leur surcoût devrait arriver **en
argument**, exactement comme celui de `[Deflect]` (`PlayCard::complete()` `$deflectSurcharge`). Le
précédent existe ; la voie est **nommée plutôt qu'ouverte**, parce qu'un cas de plus dans l'enum
sans lecteur de montant produirait un coût **offert et impayable** — la machinerie sans entrée que
la task-04 a écrite puis retirée.

**⚠️ ET LE CADRAGE SE TROMPAIT SUR QUATRE POINTS**, tous mesurés : `[Repeat]` est **20** nœuds et
non 15 (et la 820.1 en fait bien un *Optional Additional Cost*, donc la condition du cadrage est
remplie) ; `Atakhan` est **optionnel** et non obligatoire — les quatre obligatoires sont
`Cruel Patron`, `Stalking Wolf`, `Heedless Resurrection` et `Sacrifice`, tous un `kill` qui cible ;
la famille compte **55 nœuds sur 55 cartes** et non 47, huit d'entre eux vivant dans un
`spell_effect` ; et le motif valait **54** cartes et non 53.

##### Les deux paires, identiques au chiffre près

`Lux Proving Grounds` / `Garen Proving Grounds` : **17 / 50 / 31,4 / σ8,7**, 18-12, 464 cartes,
2 165 taps, 27 cibles, 289 résolutions, 13 856 pas, `draw` 139 / `deal_damage` 96 / `kill` 54, suite
**graine par graine** identique à la tranche 2.

**La SECONDE paire est choisie sur ce que le deck JOUE**, et c'est la leçon de
`#la-densite-de-liste-nest-pas-une-densite-de-plateau` appliquée d'entrée :
`Rumble Mecha Zero Battering Ram` porte **six** des 54 au **MainDeck** (3 `Blood Rush`, 3 `Danger
Zone`), dont `Blood Rush` est l'une des six que `[Repeat]` ferait entrer.

| `Rumble Mecha Zero Battering Ram` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | pas | cibles | résolutions |
|---|---|---|---|---|---|---|---|
| avant | 17 / 30 / **19,1** / σ2,3 | 0 / 30 | 174 | 523 | 7 029 | 36 | 68 |
| après | 17 / 30 / **19,1** / σ2,3 | 0 / 30 | 174 | 523 | 7 029 | 36 | 68 |

Le « avant » est pris sur le même commit, `src/` remisé ; les suites sont identiques graine par
graine et les effets résolus aussi.

**Et le zéro se lit précisément, parce que la base a été interrogée** — la mesure de `Mistfall`
(`#duree-cpu-23-3`) une seconde fois : `Blood Rush` ou `Danger Zone` atteint la main du siège 0 dans
**28 des 30 parties** (56 sessions sur les 60 des deux passages), et `session_decisions` ne porte
**AUCUNE** ligne — ni action retenue, ni `alternatives` — qui les nomme. Elles ne sont pas
« rarement jouées » : elles ne sont **jamais offertes**, ce qui est exactement ce qu'un refus de
compilation doit produire.

**Ce que ça ne dit PAS**, et c'est la phrase des vingt et une remesures précédentes : rien ici ne
juge une politique. Ce qui est mesuré est le **nombre de cartes jouables**, et il ne bouge pas.

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### Les deux listes de corpus, mouvement par mouvement — déménagé de `.agent/moteur.md`

| vide | **29** — vingt-six unités et les trois sorts qui piochent |
| une unité à un Battlefield | **35** — plus `Falling Comet`, `Incinerate`, `Final Spark`, `Discipline`, `Moonlight Affliction`, `Cleave` |

> **CES DEUX CHIFFRES SONT DATÉS DU 2026-08-25 AU MATIN, et ils ont bougé QUATRE fois depuis.**
> La task-37 les a fait **descendre** à **21 / 27** en rendant le marchand et ses sept
> compagnes injouables (`#move-completed-remesure`), la task-39 les a fait **remonter** à
> **24 / 30** le 2026-08-26 (`Traveling Merchant`, `Evershade Stalker`, `Stellacorn Herder`),
> la **task-38 les a DOUBLÉS le même jour — 48 / 54** (`#le-gear-entre`), et la **task-35 a
> rendu son second `+1` à `En Garde` — 48 / 55** (`#en-garde-revient`), et la **task-40 leur
> ajoute `Scrapheap` — 49 / 56** (`#le-logic-or-fait-entrer-une-carte`). L'**écart reste 6**
> dans les quatre premiers relevés parce qu'aucune des cartes qui bougeaient ne ciblait ; il
> passe à **7** au cinquième, parce que celle-là cible, et il y **reste** au sixième pour la
> raison inverse — une écoutante ne vise rien.
> **⚠️ ET LA TRANCHE 3 DE LA TASK-40 LES DÉPLACE DE CINQ CHACUNE — 54 / 61**, l'écart restant
> à **7** : les cinq entrantes que le balayage peut payer ne ciblent pas depuis une main (leur
> cible est celle d'une **capacité**, choisie une fois la carte posée), donc elles entrent des
> deux côtés. C'est la septième fois que l'écart survit à un mouvement, et la première où il y
> survit parce que ce qui cible n'est pas la carte.
>
> **⚠️ ET LA TRANCHE 2 DE LA TASK-42 LES DÉPLACE DE QUATRE CHACUNE — 70 / 77**, l'écart restant
> à **7** pour la DIXIÈME fois. Sept cartes entrent (`#deflect-remesure`) et **quatre** y
> arrivent : `Rengar, Unseen` (×2) demande 3 Energy + 1 Power **Chaos** que les runes Mind du
> balayage ne produisent pas — le motif du paiement pour la onzième fois — et `Bird` (unl-t02)
> est un **token**, qu'aucune main ne tient (179). L'écart survit parce que porter `[Deflect]`
> ne fait pas **cibler** : ça fait coûter à qui cible, ce qui est la première fois qu'une
> entrante de ce dossier bouge un compte sans toucher au sien.
>
> **⚠️ ET LA TRANCHE 1 DE LA TASK-42 LES DÉPLACE DE SIX CHACUNE — 66 / 73**, l'écart restant
> à **7** pour la NEUVIÈME fois. **La mesure de fin de la task se trompait sur le motif** : elle
> annonçait qu'elles bougeraient parce qu'« *un `[Accelerate]` à Power Fury ne se paie pas avec
> des runes Mind* ». Les six entrantes ont un coût imprimé en **Energy seule**, que les runes
> Mind produisent (164.2.a) — le Power Fury de la 805.1.a.1 ne décide pas de la **jouabilité**
> d'une carte, il décide de l'existence de sa **seconde forme**, ce que ces deux listes ne
> comptent pas. Ce qu'il retire est mesuré ailleurs (`RiftboundPlayableCardsTest`
> `#la-forme-acceleree-nest-pas-offerte`).
>
> **⚠️ ET LA TRANCHE 3 DE LA TASK-41 LES DÉPLACE DE SIX CHACUNE — 60 / 67**, l'écart restant à
> **7** pour la huitième fois : ni un `[Empower]` (827, une capacité **activée**) ni une
> Empowered Ability (828, une **passive**) ne cible à la pose, donc les six entrent des deux
> côtés. La septième entrante — `Brutal Hunter` (ven-070-166) — est dehors pour le motif du
> **paiement**, 3 Energy + 1 Power **Body** contre des runes Mind, pour la dixième fois
> (`#empowered-ability-remesure`).
>
> <a id="quatre-entrent-et-les-listes-ne-bougent-pas"></a>
> **⚠️ ET LA TRANCHE 2 DE LA TASK-40 FAIT ENTRER QUATRE CARTES SANS LES DÉPLACER D'UN CRAN —
> 49 / 56 au chiffre près**, ce qui n'était jamais arrivé avec autant d'entrantes. Les quatre
> sont dehors pour **quatre raisons différentes**, mesurées : `Glorious Executioner` ×2 est une
> **Legend** (107.4.d, aucune main ne la tient), `Zaun Warrens` est un **Battlefield** (le
> montage le pose), et `Nidalee, Cat Form` est une unité à 3 Energy **+ 1 Power Body** que les
> runes Mind du balayage ne produisent pas (164.2.b) — le motif du paiement, pour la septième
> fois. C'est la distinction que ce bloc énonce depuis la task-16, vérifiée une troisième fois
> après `#activees-couts-remesure` et `#le-gear-entre`.

**Les deux lignes ont gagné `Inferna` et `Soulspinner` le 2026-08-25** avec Ambush (task-28,
tranche 2), et l'écart entre elles **reste 6** : une unité à `[Ambush]` ne cible rien, donc
elle entre des deux côtés — exactement comme `Laurent Bladekeeper` la tranche d'avant. C'est
la troisième fois de suite qu'un mot-clef de **permission** grandit les deux listes sans
toucher à leur différence, et c'est ce qui distingue une permission d'un ciblage.

**Les DEUX lignes ont gagné `Laurent Bladekeeper` (sfd-096-221) le 2026-08-25** avec Ganking
(task-28, tranche 1), et l'écart entre elles **retombe donc de 7 à 6** : une unité à `[Ganking]`
nu ne cible rien, donc elle entre des deux côtés. Les deux autres cartes que la tranche ouvre
n'y sont ni l'une ni l'autre, et le motif est le **paiement** — `Nocturne, Horrifying`
(4 Energy + 1 Power **Chaos**) et `Vault Breaker` (1 Energy + 1 Power **Fury**) demandent un
domaine que les runes **Mind** de ce balayage ne produisent pas (164.2.b), le même motif que
les six sorts ciblés absents (`#trois-et-pas-sept`).

**Les deux lignes ont PERDU deux cartes le 2026-08-25 au soir** (elles valaient 28 et 35) : les
deux `Fiora, Worthy` sont retournées au refus avec l'émetteur `became_mighty`
(`#became-mighty-remesure`). L'écart entre les deux lignes, lui, reste **7** — rien de ce que
la task-25 déplace ne cible.

**La SECONDE ligne a gagné une carte de plus à la tranche 4** (34 → 35) et la première n'a
toujours pas bougé : `Cleave` accorde un mot-clef **à une cible** (355.8), donc elle suit
exactement le sort des cinq `modifier` de la tranche 2 — l'écart entre les deux listes passe
de 6 à **7**, et c'est la quatrième fois qu'il grandit sans que la 355.8 change d'une ligne.

**La SECONDE ligne a gagné trois cartes le 2026-08-25 au soir** (elle valait 31), et la
première **n'a pas bougé** : les cinq sorts de la tranche 2 ciblent tous, donc aucun n'est
jouable sur un plateau vide. C'est la troisième fois que l'écart entre les deux lignes est la
mesure, et la première où il grandit sans qu'une règle de ciblage change — ce qui a changé est
**ce qu'on peut demander à une cible une fois choisie**.

**L'écart est passé de 3 à 6, et sa composition dit une autre chose** : deux des six sorts
seulement portent « *at a battlefield* » (355.10.b) — `Falling Comet` et `Incinerate`. Les
quatre autres disent « *a unit* » tout court, donc une unité à la **Base** leur suffit
(355.9.a.1), ce que `RiftboundPlayableCardsTest` affirme désormais dans les deux sens. Les
deux `modifier` restants (`Primal Strength`, `Punch First`) sont absents pour le motif du
**paiement** et non du ciblage : ils demandent un Power d'un domaine que les runes Mind du
balayage ne produisent pas.

**Les deux lignes ont GAGNÉ six cartes le 2026-08-25** (elles valaient 22 et 25) — les six
porteurs d'`[Assault X]` ou de `[Shield X]` que le balayage peut payer
(`#assault-shield-remesure`). Les **deux** autres cartes ouvertes par la tranche n'y entrent
pas et relèvent du même motif que les sorts ci-dessous : `Zephyr Sage` et `Garen, Rugged`
coûtent 6 Energy **+ 1 Power** d'un domaine que les runes Mind du balayage ne produisent pas.

**Les deux lignes avaient PERDU deux cartes le 2026-08-24** (elles valaient 24 et 27), et
c'était le mouvement que `#grain-action` annonçait comme le seul dont une baisse soit une bonne
nouvelle : `Flame Chompers` et `Mask Mother` écoutaient `card_discarded`, la tranche 7b lui a
donné un émetteur, et leur déclencheur n'est plus inerte (`#7b-remesure`).

Les quatre sorts ciblés qui manquent à la seconde ligne relèvent du **paiement** et non du
ciblage : le balayage n'a que des runes Mind, et ils demandent un Power d'un autre domaine.
`RiftboundPlayableCardsTest` verrouille les deux listes ; `riftbound:effects:coverage` compte
les douze compilations, qui ne dépendent d'aucun plateau.

**Les deux lignes ont gagné douze cartes le 2026-08-16** (elles valaient 12 et 15), et pas par
un producteur de plus : par la décision qui pose un refus sur l'action et non sur la carte
(`#grain-action`). **C'est le seul gain de cette liste qui puisse être REPRIS** — les douze
premières le sont parce que le moteur sait faire quelque chose, ces douze-là parce qu'il ne
sait *rien* faire du fait qu'elles écoutent. La task-18 les refermera en partie.

**Et la 355.10.b fait de cette tranche une dépendante de la task-06** : « at a battlefield »
est une **restriction** sur la cible (355.10.b l'écrit mot pour mot), donc une unité qui n'est
qu'à la Base ne satisfait pas les sorts qui la portent. Sans `Battlefield::$units`, le
producteur de la 355.8 n'aurait presque rien ouvert.

  **⚠️ LA 356.2.b A SON PREMIER PRODUCTEUR DEPUIS LE 2026-08-27** — task-42, tranche 1 :
  `[Accelerate]` (805) est le premier **coût additionnel optionnel** que ce moteur sache
  déclarer, et le Total Cost de la 356 est calculé pour de bon dans `PlayCard::complete()`.
  Ce qui reste dehors est nommé et n'a pas bougé : la **356.2.a** (les obligatoires, dont
  `[Deflect]`, tranche 2), les **356.1 / 356.3 / 356.5**, la **356.4** (les remises, dont
  celles qu'un *autre* objet accorde) et les **coûts non standard sur une CARTE** (357.2 — la
  task-29 tranche 2 les a écrits pour une **capacité**, jamais pour une carte jouée) ;

  **⚠️ ET LES DEUX PRODUCTEURS DE LA 356.2 SONT LES SEULS, mesuré le 2026-08-29** (tranche 3) :
  `[Accelerate]` pour la 356.2.b et `[Deflect]` pour la 356.2.a.2, tous deux à montant écrit
  par la **règle**. Les **54 cartes** que les passives « *as an additional cost* » (356.2.a.1,
  356.2.b.1, 363) portent restent refusées, désormais sous **seize** lignes nommées — et ce
  qu'il faudrait pour chacune se lit dans `#la-356-2-na-aucun-occupant`. Le compte des coûts
  non standard sur une carte y est chiffré pour la première fois : **quinze** optionnels et
  **quatre** obligatoires, tous des coûts qui **posent une question** à l'étape 2 ;

### Le menu gagne sa première entrée qui dit un PRIX — déménagé de `.agent/plateau.md`

<a id="avec-accelerate"></a>
**ET LE MENU GAGNE SA PREMIÈRE ENTRÉE QUI DIT UN PRIX — task-42, tranche 1 (2026-08-27).** Une unité
à `[Accelerate]` (805) donne **deux** entrées « Jouer à la Base », dont la seconde se lit « Jouer à
la Base **avec [Accelerate]** » et compose `play:{instance}:base:accelerate`. C'est **une** ligne de
JS et pas zéro, ce que le cadrage demandait de dire : `context-menu.js` gagne deux constantes et
deux expressions, `drag.js` un paramètre que le glissé ne passe **jamais**.

Trois choses valent d'être retenues, et la première est la raison d'être du menu :

- **c'est le premier geste que le glissé ne peut PAS composer.** Un lâcher désigne une **case**, pas
  un prix — il n'a nulle part où poser le troisième segment. Le ⚖️ n°1 (option A, Raulnet) fait
  porter le choix par l'**action**, donc il n'y a aucune attente de plus ; ce qui manquait était une
  porte capable d'**énumérer** deux formes du même geste, et c'est exactement ce qu'un menu est ;
- **le suffixe est APRÈS la destination**, parce que l'entrée se lit « Jouer *où*, *comment* » : les
  deux entrées d'une même carte partagent `kind` **et** `destination`, donc le mot qui les sépare
  doit être le **dernier** — au milieu, elles seraient indistinguables au premier coup d'œil ;
- **une forme impayable est ABSENTE, jamais grisée.** Le serveur n'énumère la seconde que si le pool
  peut couvrir le total (805.1.a.1), donc il n'y a pas de verdict à imprimer : « ce coup n'existe
  pas » et « ce coup est refusé, et voici pourquoi » sont deux réponses, et griser la première
  inventerait un motif — ce que la puce « un geste sans verdict est ABSENT » interdit déjà.

**ZÉRO LIGNE DE CSS**, et aucune remontée au design : le menu, ses entrées et leur état désactivé
sont ceux de la task-32, et une entrée de plus n'est qu'une ligne de plus dans la même liste.

**Ce qu'aucun navigateur n'a encore vu** : ce parcours-là. Aucun plateau pré-monté ne peut le
porter, et c'est la sixième fois — `app:e2e:stage` ne **fabrique** aucun état, un plateau ne naît que
d'une suite de gestes qu'une partie réelle produit, et **un siège CPU ne déclare jamais** un coût
optionnel (il prend la première forme offerte, la nue). Le geste est donc éprouvé au moteur, en
unitaire côté JS, et de bout en bout sur le chemin HTTP (`tests/Api/GameSessionAccelerateTest.php`,
depuis un plateau monté à la main). Ce qui le débloquera est la **task-44**, pas une carte.

### Le Total Cost servi et la clef `anyPower` — déménagé de `.agent/routing.md`

**ET SON `detail` SERT UN TOTAL ET NON UN IMPRIMÉ DEPUIS LE 2026-08-27** (task-42, tranche 1) :
`energy` et `power` portent le Total Cost de la **356**, c'est-à-dire l'imprimé **plus** les coûts
additionnels que le joueur a déclarés à l'étape 2 (356.2.b.1). **Aucune clef ne bouge**, et c'est le
point : la sous-tranche 5.1.3 promettait que « *la 357.2 posera un `discard` ou un `kill` de coût
additionnel **à côté** de ces deux clefs, sans réécrire ce qui est servi* », et un coût additionnel
en **ressources** ne pose même pas de clef — il change le **nombre**.

Un client qui lirait le coût imprimé de la carte taperait donc une rune de moins et resterait devant
un item Pending indéfiniment. Il n'a rien à lire : le reste-à-payer est servi, et il l'était déjà.

**ET L'ATTENTE `pay` A GAGNÉ UNE QUATRIÈME CLEF LE 2026-08-29 — `anyPower`** (task-42, tranche 2 ;
809.1.c.1). Elle porte le surcoût de `[Deflect]` : un Power que la règle laisse payer dans
**n'importe quel** domaine. Quatre choses, et un test tient chacune :

- **elle est ABSENTE quand rien ne taxe**, jamais `0` — la stance de `paidWith` mot pour mot : un
  zéro se lirait « on a regardé et il n'y a rien d'autre à payer », ce qui est une réponse, et la
  question ne se pose que si une cible à `[Deflect]` a été désignée (355.8) ;
- **elle n'entre PAS dans `power`**, et ce n'est pas un choix de forme : les clefs de `power` sont
  le vocabulaire fermé des **domaines** (`ZoneId` et `CardCost` `#domaine`), et « n'importe lequel »
  n'en est pas un. Y écrire `any` ferait passer un non-domaine pour un domaine — un écran qui
  dessine une icône par couleur n'en aurait aucune, et un lecteur qui somme les valeurs compterait
  juste par accident ;
- **elle ne dit pas COMMENT payer**, comme les trois autres : c'est un nombre, et la façon de le
  couvrir reste les `add:*` que l'offre porte déjà. Aucun rang n'est composé pour le joueur, ce que
  la 5.1.3 a retiré et qui ne revient pas ;
- **aucune ligne de JS ne bouge avec elle.** Le navigateur imprime ce reste-à-payer, il ne le
  compose pas — donc une clef de plus est une clef de plus à afficher, et rien à décider.

### Ce que la tranche RENVOIE au design sans le rendre — déménagé de `.agent/plateau.md`

**Ce que la tranche RENVOIE au design sans le rendre** : rien de neuf. Les quatre états d'une unité
(`#unite-blessee`) sont inchangés, et la marque positive `[data-playable]` n'a toujours pas de
producteur — le menu répond à « que puis-je faire de **celle-ci** » et jamais à « **lesquelles**
puis-je jouer », qui reste la remontée ouverte.
