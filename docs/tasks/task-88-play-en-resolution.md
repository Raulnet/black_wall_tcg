# Task 88 — JOUER une carte EN RÉSOLUTION (419.3) : « *play a unit from your trash, ignoring its Energy cost* »

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 12 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-06, plan 11 (après la 87) — affectée à OPUS** (`opus-moteur`, effort medium,
en worktree, un seul agent, une commande à la fois). **Trois ⚖️ avec recommandation, dont un qui
BORNE la task ; deux tranchés par la règle.** Zéro JS/CSS ; **aucun schéma attendu** — et le ⚖️
n°1 est ce qui l'évite.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `9273c87d`)

Treize lignes du backlog contiennent « play » ; **quatre** parlent du `play` de la 419.3 (les neuf
autres sont un `card_played` PASSÉ ou une PERMISSION de jouer, hors sujet) :

| ligne | cartes | seul obstacle |
|---|---|---|
| `unsupported_effect:optional:play` | 12 | 12 |
| `effect:play` (les nœuds NUS) | 6 | 6 |
| dont `play:from:unrecorded` | 4 | — |
| dont `play:ignores_cost:all` / `:energy` | 1 + 1 | — |

**18 cartes**, une seule OBLIGATOIRE (`The Harrowing`), dix-sept en « *you may* » — que l'arrêt
`ResolutionCost` de la 83 sait déjà poser sans savoir exécuter le pas accepté. Classées par
FORME, parce que c'est la forme qui décide ce que le moteur sait faire :

| forme | cartes | ce que le nœud porte |
|---|---|---|
| **un PERMANENT depuis le TRASH** | The Harrowing `ogn-198-298` (unit, `ignoresCost: energy`, OBLIGATOIRE — « *You must still pay its Power cost* »), Soulgorger `ogn-196-298` (`energy`), Spectral Matron `ogn-226-298` (unit ≤ 3 / ≤ [A], `all`), Glasc Mixologist `sfd-165-221` (Deathknell, `all`), Flame Chompers `ogn-006-298` (« *play ME* » — `self`, `fromZone: null`, coût `[fury]` par `cost_gated`) | `fromZone: {trash, owner: controller}`, `target: {determiner: a, filter}` — la 355.9.a dit que « *"Recycle a unit from your trash" targets a unit card in your trash* » : c'est une CIBLE, choisie à la pose (355.12, la leçon de la 83) |
| **un PERMANENT depuis la MAIN** | Here to Help `sfd-111-221` (« *to a battlefield you control, reducing its cost by [3]* ») | `fromZone: {hand}`, `toZone: {battlefield, controller: friendly}`, `costReduction: 3` |
| **un SORT depuis le Trash** | Fizz, Trickster `sfd-140-221` (dans **5** listes), Kai'Sa, Evolutionary `ogn-112-298` / `ogn-112a-298` | `filter.cardTypeIds: [spell]`, `energy` ; un `recycle` suit dans la `sequence` |
| **une carte parmi des RÉVÉLÉES** (« *reveal the top 2, you may play one* ») | Void Rush `sfd-188-221`, Rek'Sai `sfd-170-221` / `sfd-170a-221` (« *if the played card is a unit, you may play it here* »), Reinforce `ogn-062-298` et Void Burrower `sfd-243-221` / `sfd-187-221` (« *banish one, then play it* ») | `target.reference: pool_selection` — la carte se choisit EN RÉSOLUTION, parmi un lot que `reveal` (424) vient de montrer |
| **un Equipment sans zone** | Rell, Magnetic `sfd-024-221` (« *play an Equipment with Energy cost ≤ 2, ignoring its cost, and attach it to me* ») | `fromZone: null`, `filter.tags: [Equipment]` |
| **une carte `[Hidden]` depuis la main** | Ava Achiever `ogn-107-298` | `hasKeywordIds: [hidden]`, `all` — le Hide (811.1.c) n'a aucun handler |

```
419.3.   Game effects may result in cards being played as part of their resolution.
419.3.a. This treats Play as a Limited Action.
419.3.b. Treat all steps of Play as normal, except as noted by the game effect creating this
         Limited Play Effect.
419.3.c. If there are no eligible cards to Play when instructed to Play in this manner, then
         nothing happens and resolution continues.
356.1.b. If an ability or instruction allows you to "ignore" one or more of a card's costs, set the
         appropriate Base Cost(s) of the card to zero.
356.1.b.2. … "ignoring its Energy cost" … only the appropriate cost is set to zero, and the
         remaining cost still applies.
337.2.   If, after finalizing the Chain Item, that item is a Unit, Gear, or an ability that Adds
         resources, it resolves immediately—Move to Step 4: Resolve.
359.3.   A Spell lingers on the Chain.
321.     … while Chain Items are Resolving, a Cleanup cannot occur.
```

**Ce que la 337.2 décide pour cette task** : un PERMANENT joué par effet résout dès sa
finalisation — jouer une unité « *est un seul pas* » (`.agent/moteur.md`, « *Pourquoi `reaction` est
arrivée avec les sorts* ») — donc il entre dans la boucle synchrone d'`executeFrom()` sans rien lui
demander. Un **SORT** joué par effet « *lingers on the Chain* » (359.3) et ouvre la fenêtre de la
359.3.c : la résolution extérieure devrait rendre la main à l'AUTRE siège au milieu d'un pas, ce
que `SuspendedResolution` — un enregistrement plat, un seul niveau — ne porte pas.
`SuspendedResolution.php:33-38` le nomme depuis la task-04 : « *le rejeu depuis une zone …
demanderai[t] une pile de continuations* ». C'est le ⚖️ n°1.

## Mesure d'entrée (à rejouer)

Coverage **54 / 308 / 818** ; `make mechanics-backlog` : les quatre lignes ci-dessus avec leurs
cartes ; pour les 18, le **second** obstacle (sonde jetable, la méthode de la 52) — Reinforce et
Void Burrower butent aussi sur `effect:banish` (aucun handler), Ava sur `[Hidden]`, Rek'Sai sur un
second `play` niché dans un `conditional` ; `game:measure` Lux/Garen (référence 21-9, 14 919 pas)
et **`LeBlanc Tempo Primer`** (3 × Glasc Mixologist) contre `Garen Proving Grounds` ; Fizz est dans
`Kennen Draft`, `Zed Lex 1` et trois autres — une paire de plus si la T2 l'atteint, ce qu'elle ne
fera pas (⚖️ n°1).

## Ce qui existe, `fichier:ligne`

- `RiftboundEffectCompiler::step()` `:5865-5886` — le refus unique (`handlerFor('play')` rend
  `null`) nommé par `PlayEffectShape::nameOf()` `:73-107` (prix, puis zone, puis quelle carte) ;
  `optionalInto()` `:4290-4321` et `optionalInnerName()` `:4345-4358` — ne lit que l'`effectId`,
  d'où la ligne `optional:play` **collapsée** (12 cartes sous un nom, à ÉCLATER en T1) ;
- `ExecutableEffect` — pas de cas `Play` ; `EffectExecutor::execute()` `:490-592`, 22 bras ;
  `EffectExecutor::performOptionalStep()` `:1230+` (le pas accepté de la 83) ;
- `PlayCard::begin()` `:217-280` (354-355, `pushChainItem()` `:263`), `fromOrigin()` `:2182-2216`
  — **trois origines**, Trash CONDITIONNEL (`$fromTrash`, `NotPlayableFromTrash` `:2201-2206`),
  `originZone()` `:1814-1837` (le `match` qui LÈVE), `complete()` `:450-559` (356-359, puis
  `resolveImmediate()` `:533` et `enterTheBoard()` `:551` pour un permanent), `resolveTopItem()`
  `:699-742`, `executeFrom()` `:773-872` (les quatre familles d'arrêt), `#au-dessus` `:594-600`
  (un item posé pendant une résolution se pose AU-DESSUS — la Chain est une pile,
  `ChainProcess::returnToAnOpenState()` `:283-286`) ;
- **aucun appelant de `PlayCard::begin()` hors du couple offre/action** :
  `RiftboundPlayCardAction::begin()` `:628` derrière `RiftboundTurnActions::assertLegal()` `:1147` —
  un `play` par effet est une **Limited Action** (419.3.a) qui ne passe par aucune offre ;
- `CostResolver::totalFor()` `:91-119` — 356.2 → 356.4 → 356.6 ; **la 356.1 n'est pas lue**
  (`.agent/moteur.md`, « *la 356.1 et la 356.5 … nommées non écrites* ») : `ignoresCost` et
  `costReduction` ne sont interrogés **nulle part** dans `Game/` ;
- `RiftboundResolutionCost::outstanding()` `:115-165` — l'arrêt de la 83, qui pose le oui/non
  quel que soit l'effet interne ; `DeclinesOptionalCostsPolicy` ;
- `SuspensionStage::Location` (449.1, task-73) et `RiftboundLocationChoice` — l'arrêt qui fait
  NOMMER une case ; `EffectExecutor::destinationsForStep()` dérive ses cases d'un objet DU BOARD,
  ce qu'une carte au Trash n'est pas ; `RiftboundPlayableCards::locationsFor()` — les cases où une
  carte de la main peut entrer (355.2.a), la liste que `play:{instance}:{location}` compose ;
- `TargetRequirement` — `onChain` est le seul champ qui change la ZONE balayée (task-72) ; aucune
  zone `trash` ni `hand` ; `RiftboundTargetChoice::satisfiable()` / `legalFor()` ;
- `CreateToken::forSeat()` `:80-141` — le contre-modèle : « *Ce n'est pas un `play`* » (185.2.a),
  aucune Chain, aucun coût ;
- `docs/tasks/task-65-*.md` `#zero-occupant` (31 nœuds `play`, 16 depuis le Trash, **0** refusé
  sur le nœud lui-même — tout bute plus haut ; Death from Below `unl-186-219` sur son
  `conditional:comparison`, HORS périmètre ici encore) ; `docs/tasks/task-83-*.md` (`optional:play`
  12, « *le chantier voisin* »).

## Spécification — trois tranches, un commit chacune

### T1 — le PRIX d'une carte jouée par effet (356.1), et le nom de chaque refus

1. **Tranché par la règle** : `CostResolver::totalFor()` gagne l'étape **356.1** en tête de sa
   chaîne — `ignoresCost: all` met l'Energy ET le Power de base à zéro (356.1.b.1), `energy` la seule
   Energy (356.1.b.2) — portée en argument par l'instruction qui joue (la forme de la Deflect Value,
   `AdditionalCost` `#qui-ecrit-le-montant`), jamais stockée ; `costReduction: N` est une remise de
   la **356.4.a** (« *any other card or effect* »), un `CostModifier` sans source, plancher 356.6.
   Un seul site, trois lecteurs, `#jamais-deux-listes`.
2. **Éclater `optional:play`** : `optionalInnerName()` délègue à `PlayEffectShape::nameOf()` pour
   un `play`, donc les 12 cartes se lisent sous `optional:play:{prix}:{zone}:{quelle carte}` comme
   les 6 nues — c'est ce qui rend la somme close de T2 lisible, et ça ne fait entrer personne.
3. Coverage inchangée (rien n'entre en T1) ; les lignes du backlog se renomment.

### T2 — un PERMANENT joué depuis le Trash ou la main, dans le même pas

4. **⚖️ n°1 — le PÉRIMÈTRE** : **option A (recommandée)** — **les permanents seuls**. Un Unit ou
   un Gear joué par effet résout dès sa finalisation (337.2), donc le `play` niché est UN pas
   synchrone : `begin()` (une origine Trash ou Hand, un `ChainItem` posé au-dessus de l'item qui
   résout), `complete()` (le Total Cost de T1, le paiement, la finalisation, `enterTheBoard()`), et
   la résolution extérieure continue au rang suivant. Un **sort** (Fizz, Kai'Sa) reste refusé sous
   `play:spell` : il « *lingers* » (359.3) et demande la pile de continuations que
   `SuspendedResolution` nomme depuis la task-04 — une task à part, avec un schéma. **Option B** —
   les sorts aussi, avec la pile : un schéma 1.39 pour trois cartes, dont deux jumelles, et une
   fenêtre de Reaction ouverte à l'intérieur d'une résolution que la 321 protège d'un Cleanup mais
   pas d'un second siège. **Une candidate qui est un sort n'est PAS offerte** — le moteur offre
   moins que la carte, jamais plus (la stance de `[Hidden]`, ADR 0006).
5. **Tranché par la règle — QUELLE carte est une CIBLE, choisie à la pose** (355.9.a, 355.12) :
   « *play a unit from your trash* » désigne une carte d'une zone nommée. `TargetRequirement` gagne
   une **zone** (`trash` du contrôleur, `hand` du contrôleur) à côté d'`onChain` — le seul autre
   champ qui change la zone balayée —, et la collecte des candidates lit cette zone au lieu du
   Board. Les candidates de la MAIN sont une information privée (108.7) : le `detail` est **masqué**
   pour l'autre siège, la forme de la 422.1.a mot pour mot ; celles du Trash sont publiques
   (108.2.d). **Une candidate est éligible si son Total Cost de T1 est PAYABLE maintenant** depuis
   les sources (444.2.c — le pool est vide en résolution, la stance de la 81) : le même `costOf()`
   que l'offre. Pas de candidate ⇒ 355.8 rend la carte-hôte injouable (une cible obligatoire) ou,
   pour un « *you may* », le pas est sauté — et pour The Harrowing la 419.3.c dit « *nothing
   happens* » à l'exécution si l'éligibilité a disparu entre la pose et la résolution.
6. **⚖️ n°2 — la LOCATION d'une unité jouée par effet** (355.2) : **option A (recommandée)** — le
   pas suspend sur `SuspensionStage::Location` (449.1, schéma 1.34, DÉJÀ écrit) avec un **second
   énumérateur**, `RiftboundPlayableCards::locationsFor()` — la liste qu'un `play:{instance}:
   {location}` de l'offre compose déjà, bornée par le filtre du nœud (« *to a battlefield you
   control* », Here to Help) ; réponse `location:{stepIndex}:{id}`, politique CPU `first_location`,
   rien n'est stocké ; **option B** — la Base d'office : moins que la carte, et la 355.2 dit
   « *choose* ». Un Gear entre à la Base sans question (359.2.d). C'est exactement le « *second
   énumérateur* » que la réserve `create_token:destination:choice` nommait — l'écrire ici en fait
   un lecteur de plus pour la 439.2.b.1, à mesurer, pas à promettre.
7. **⚖️ n°3 — le PAIEMENT** : **option A (recommandée)** — le reste dû se paie depuis les sources
   à l'exécution du pas (444.2.c), sans question : les runes prêtes du contrôleur, la forme que
   `rescost:accept:` applique depuis la 81 ; une carte impayable n'était pas candidate (point 5) ;
   **option B** — un arrêt `pay` en résolution : une question de plus pour un nombre que le moteur
   sait composer, et le pool vide fait de la 444.2.c la seule réponse. `Flame Chompers` (« *pay
   [fury] to play me* ») paie son `cost_gated` par l'arrêt de la 81 PUIS joue avec un prix imprimé
   plein — deux paiements, deux règles.
8. **Ce que ça rend vrai sans une ligne** : `card_played` crié à la pose du permanent (419.4.a,
   task-72), les déclenchements « *when you play* » qui partent, le Cleanup qui attend la fin de la
   résolution extérieure (321), l'état d'entrée de la 85 (`EntryStateResolver`), la fenêtre de la 86.
   **`Rek'Sai`** — le second `play` de la même carte « *here* » — n'entre pas : `pool_selection`
   (hors périmètre) et un `play` niché dans un `conditional`.
9. Somme close des 18, carte par carte : entrantes (attendu : The Harrowing, Soulgorger, Spectral
   Matron, Glasc Mixologist, Flame Chompers, Here to Help — **6**, à MESURER) ; refusées sous
   `play:spell` (3), `play:pool_selection` (6, dont 4 qui butent aussi sur `banish`),
   `play:from:unrecorded` (Rell), `[Hidden]` (Ava).

### T3 — la mesure

10. Lux/Garen graine par graine (référence 21-9 — aucune des 18 dans ces listes : doit rester
    identique) ; **`LeBlanc Tempo Primer` / `Garen Proving Grounds`**, 30 graines : Glasc est un
    Deathknell « *you may* », et `declines_optional_costs` répond NON — le résultat attendu est
    **zéro carte jouée par effet en partie CPU**, publié comme tel, avec le compte de
    `rescost:decline:` ; ce que la tranche PROUVE est unitaire et de bout en bout sur un plateau
    monté à la main (The Harrowing joue une unité du Trash en ne payant que son Power ; Here to Help
    demande une case). **Une politique CPU qui accepte un « you may »** est la réserve du plan 9 et
    ne s'écrit pas ici.
11. Documentation : ce dossier ; `.agent/moteur.md` (le paragraphe `419.3 — la résolution
    suspendable` réécrit au présent : ce qui est payé, la pile de continuations nommée pour les
    sorts ; `#la-troisieme-origine` : la Limited Action de la 419.3.a comme SECOND appelant de
    `fromOrigin()`) ; `.agent/routing.md` (la source de plus du `target`, masquée quand c'est une
    main, et la source de plus de `choice` 449.1) ; `docs/rules-citations.md` ; `make measures-index`.

### Mesures de fin

Coverage avant/après et somme close des 18, `make test` / `test-suites-check` / `stan` /
`cs-check` / `rules-check` / `deck-remeasure` / `db-e2e` (+ `js-e2e` si un plateau pré-monté
bouge — LeBlanc n'en a aucun), backlog (`effect:play` et `optional:play` remplacés par leurs
formes nommées), `AwaitingKindProducerTest` et `SeatDecisionContractTest` (aucun genre de plus).

## Hors périmètre — nommé

- **un SORT joué en résolution** (Fizz ×1, Kai'Sa ×2 — `play:spell`) : la pile de continuations
  et la fenêtre de la 359.3.c à l'intérieur d'un pas ; un schéma ; une task à part ;
- **une carte choisie parmi des RÉVÉLÉES** (Void Rush, Rek'Sai ×2, Reinforce, Void Burrower ×2 —
  `play:pool_selection`) : une question EN résolution dont les candidates sont un lot que `reveal`
  vient de montrer — le régime de `#predire-au-navigateur`, plus `banish` sans handler pour quatre
  d'entre elles ;
- **`banish`** (427, 19 nœuds, aucun handler) — la réserve du plan 10 ;
- **`[Hidden]`** (Ava Achiever) et le Hide (811.1.c) ; **Rell** (`fromZone: null`, un trou de
  grammaire — `play:from:unrecorded`) ; **Death from Below** (refusée AU-DESSUS du `play`, sur son
  `conditional:comparison` et son look-back, task-84 `#le-look-back-de-might`) ;
- **la 356.5** (« *ignoring any and all costs* », les coûts non standard) — aucune des 18 ne
  l'écrit ;
- une politique CPU qui ACCEPTE un « you may » ; tout JS/CSS.

---

<a id="mesures"></a>
## Mesures — livrée le 2026-09-07

### Couverture des effets (`make effects-coverage`, corpus 1 180)

| | jouables avec effet | exécutables sans effet | refusées |
|---|---|---|---|
| avant (`e8f23546`) | 54 | 318 | 808 |
| après T1 | 54 | 318 | 808 |
| après T2 | **56** | **322** | **802** |

T1 ne fait entrer personne, et c'est son contrat : il écrit la 356.1 au site unique du Total Cost et
**éclate** `optional:play` (12 cartes sous un mot) en cinq lignes nommées. Les six cartes entrent en
T2 — deux **sorts** dont le texte EST le `play` (jouables avec effet) et quatre **unités** dont le
`play` vit dans une déclenchée ou une porte de coût (exécutables sans effet).

### La somme close des DIX-HUIT cartes qui portent un nœud `play`

`PlayEffectShapeTest` la tient carte par carte, et rougira le jour où un Set la déplace.

**Six entrent :**

| Carte | Forme |
|---|---|
| `ogn-198-298` The Harrowing | un permanent du Trash, `ignoresCost: energy`, **obligatoire** |
| `ogn-196-298` Soulgorger | le même, sous un « you may » |
| `ogn-226-298` Spectral Matron | plus un plafond de coût imprimé (`≤ [3]` et `≤ [1 Power]`) |
| `sfd-165-221` Glasc Mixologist | le même, en Deathknell |
| `ogn-006-298` Flame Chompers | « *play me* » — la zone se lit sur l'instance, derrière une porte de coût `[Fury]` |
| `sfd-111-221` Here to Help | depuis la **MAIN**, vers un Battlefield ami, `costReduction: 3` |

**Douze restent refusées, et chacune nomme son chantier :**

| Refus | Cartes | Ce qu'il attend |
|---|---|---|
| `optional:play:spell` | Fizz, Kai'Sa ×2 | la **pile de continuations** (⚖️ n°1) : un sort *lingers* (359.3) |
| `optional:play:pool_selection` | Rek'Sai ×2, Void Burrower (sfd-187), Void Rush | une carte choisie parmi un lot que `reveal` vient de montrer (424) |
| `play:pool_selection` | Reinforce, Void Burrower (sfd-243) | le même, plus `banish` sans handler |
| `play:to:battlefield:self` | Ava Achiever | « *play it here* » — une destination DÉRIVÉE, que la 355.2.a ne décrit pas. **Le refus tombe une question avant `[Hidden]`**, et c'est un écart au cadrage : `[Hidden]` n'est plus un motif d'exclusion (ADR 0006) |
| `optional:play:from:unrecorded` | Rell, Magnetic | la grammaire n'enregistre aucune zone pour un filtre |
| `play.source` | Dancing Grenade | « *its controller may play this spell again* » (411) — un joueur DÉSIGNÉ que rien ne résout |

### Le backlog (`make mechanics-backlog GAME=riftbound`)

`effect:play` passe de **6 cartes au plafond** à zéro sous ce nom ; `unsupported_effect:optional:play`
(12) disparaît au profit des lignes nommées ci-dessus. Aucune ligne n'a été supprimée : elles se sont
**renommées** ou **vidées**.

<a id="cpu-88"></a>
### Remesure CPU contre CPU (30 graines, 1..30)

**`Lux Proving Grounds` / `Garen Proving Grounds` — INCHANGÉE, graine par graine.**

| | avant | après |
|---|---|---|
| victoires | 21 / 9 | **21 / 9** |
| pas au total | 14 919 | **14 919** |
| demi-tours (min/max/moy) | — | 17 / 29 / 23,0 |

Aucune des dix-huit n'est dans ces deux listes ; l'écart attendu était nul et il l'est, **y compris
sur la suite des trente graines**, qui est ce qui dit que ce sont les mêmes parties.

**`Leblanc Tempo Primer` / `Garen Proving Grounds` — 3 × Glasc Mixologist.**

| | avant (`e8f23546`) | après |
|---|---|---|
| victoires | 7 / 23 | **7 / 23** |
| pas au total | 9 301 | **10 184** |
| cartes jouées | 368 | **409** |
| résolutions | 122 | **148** |
| `play` dans une résolution | 0 | **19** |
| **cartes jouées PAR EFFET** | 0 | **0** |

**L'issue ne bouge pas et le nombre de coups, si** — et les deux faits ont la même cause. Glasc
Mixologist est une unité dont la capacité **ne compilait pas** : la carte n'était donc pas offerte du
tout, et elle l'est maintenant (41 cartes jouées de plus). Sa capacité, elle, ne joue rien : le
Deathknell est un « *you may* », `declines_optional_costs` répond NON, et le journal le dit —
**19 lignes `rescost:decline:` et zéro `rescost:accept:`**, zéro `location:`. Le résultat attendu par
le cadrage est donc publié tel quel : **aucune carte jouée par effet en partie CPU**, et ce qui le
débloquerait est une politique qui accepte un « you may » — la réserve du plan 9.

### Écarts au cadrage, nommés

- **`Ava Achiever` est refusée sur `play:to:battlefield:self` et non sur `[Hidden]`** : son nœud
  écrit « *play it here* », et la destination est une question **avant** le mot-clef. La forme
  `[Hidden]` reste hors périmètre, elle n'est simplement plus le premier obstacle de cette carte.
- **Le paiement est celui du Rune Pool** (444.1) et non un tapotage des sources par le moteur : c'est
  « *la forme que `rescost:accept:` applique depuis la 81* » du ⚖️ n°3 lue à la lettre, et ce moteur
  ne tape aucune rune à la place d'un joueur.
- **Aucun test HTTP de bout en bout n'a été ajouté** : le geste servi est le `location:{rang}:{id}`
  de la task-73, au caractère près et par le même arrêt, donc le chemin `POST /action` est déjà
  couvert. Ce que cette tranche ajoute est éprouvé en unitaire sur un plateau monté à la main
  (`PlayCardTest`, quatre scénarios) et sur le corpus entier (`PlayEffectShapeTest`).
- **`EffectDictionary.json` a bougé d'une ligne** : `play.targeting.required` passe à `true`, fondé
  sur la 355.9.a (« *"Recycle a unit from your trash" targets a unit card in your trash* »). C'est un
  changement de vocabulaire fermé **ancré dans une règle**, pas une commodité de test — et la
  grammaire ne lit pas ce champ, donc aucun artefact ne bouge.
