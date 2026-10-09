# Task 96 — la DESTINATION d'un token (439.2.b.1) : « *to your base or to battlefields you control* »

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 12 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-07, plan 13 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Trois ⚖️ CONFIRMÉS par Raulnet le 2026-09-07 (options A).** Zéro JS/CSS, **aucun
schéma** : l'arrêt existe (`SuspensionStage::Location`, 1.34), l'énumérateur existe (la 88), et un
pas qui attend une case est une instruction **recompilée**, pas un état.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `6a730a4e`, 2026-09-07)

Deux lignes, deux formes d'une même règle — **14 cartes**, 11 dans des listes :

| ligne | cartes | ce que la carte écrit | forme |
|---|---|---|---|
| `create_token:destination:choice` — **8** | Herald of the Arcane (Legend Viktor ×3), Recruit the Vanguard `ogs-015-024` (×4 tokens), Sprite Burst `unl-069-219` (×2), Sprite Call `ogn-094-298`, Ultrasoft Poro `unl-160-219` (×2), Vanguard Armory `sfd-168-221` (×3, « *You may play them to different locations* ») | `destination: null` sur un token **unité** | une QUESTION au contrôleur (439.2.b.1, 439.2.c) — base ou Battlefield contrôlé, la liste de la 355.2.a |
| `create_token:destination:battlefield` — **6** | Corina Veraza `sfd-179-221` (×3), Faithful Manufactor `ogn-211-298`, Frisky Hunter `unl-033-219`, Noxian Drummer `ogn-222-298`, Sprite Mother `ogn-106-298`, Trevor Snoozebottom `unl-048-219` | « *play a … token **here*** » — `destination.location.reference.role: self` | une LECTURE : la Location de la source, la forme du Move « *to here* » (359.3.f.1) |

`count` n'est jamais un champ du nœud : c'est un `repeat` qui l'enveloppe (task-82), donc N tokens
sont N pas. Un seul second obstacle : Ultrasoft Poro porte une use-restriction (« *only while I'm
at a battlefield* ») que la 89 lit depuis.

```
439.2.    Effects that Create one or more Game Objects will direct where those Game Objects must go …
439.2.b.  If a zone is not specified by the effect, the Game Object will be created to the
          appropriate zone for its type.
439.2.b.1 Permanents will be Created at any location on the Board that they can be played to.
439.2.c.  The zone a Game Object is created to can be specified implicitly by the Game Action being
          performed. Example: "Play a 1 [M] Recruit token" specifies a zone where the token is
          Created to implicitly, by specifying the token is played …
355.2.a.  By default, Valid locations include the controller's Base or a Battlefield the
          controller controls.
355.10.d.2 … objects that are the only valid choice at the moment …
184.1.    The effect may state that the token enters ready or exhausted …
185.2.a.  Tokens can be played by their owner if their card type is played, following all the
          applicable steps for playing a card …
```

**Ce qui la bloquait est tombé.** `.agent/moteur.md` écartait ces 8 cartes parce que l'arrêt
`Location` de la 449.1 dérivait ses cases d'un OBJET du Board. La 88 a écrit `PlayDestinations` —
les cases de la 355.2.a pour une carte que la 419.3 fait jouer, depuis une LISTE — et la 94 le
réemploie. Celle-ci le réemploie une troisième fois. **La 439.2.c prend pour exemple le texte même
des 14 cartes**, et dit que « *Play a token* » spécifie sa zone implicitement PAR le Play : la liste
est celle de la 355.2.a, et c'est le contrôleur qui choisit (439.2.c, 439.4).

## Mesure d'entrée (à rejouer)

Coverage sur le `main` du lancement ; `make mechanics-backlog` ; **Lux/Garen BOUGERA** : Garen
Proving Grounds porte Recruit the Vanguard ×3, Faithful Manufactor ×3 et Noxian Drummer ×3
(référence depuis la 92 : 16-14, 15 239 pas) — l'écart se publie graine par graine ; Viktor Champion
Deck (Herald, Sprite Call ×2, Noxian Drummer ×3), Best Of Ivern (Frisky Hunter ×3, Ultrasoft Poro),
Vex (Trevor ×2), Teemo (Sprite Call ×3), Lux Infinite (Sprite Burst).

## Ce qui existe, `fichier:ligne`

- `Game/Action/CreateToken.php:87` `forSeat()` — pose `ZoneId::Base` en dur (`:94`), 184.1,
  439.2.c, `#ni-un-play-ni-un-transfert` (185.2.a, task-55) ;
- le refus : `RiftboundEffectCompiler.php:4657` `assertTokenDestination()` — `null` + unité →
  `:choice` (`:4665`), `zoneId !== base` → `:{zoneId}` (`:4679`), `owner ≠ controller` → un
  troisième, jamais atteint ;
- `Game/Play/PlayDestinations.php:68` `forCard(Boardgame, int, CardInstance, LimitedPlay)` —
  `[base] + Battlefields contrôlés` pour une unité, `[base]` pour un Gear, `[]` pour un sort ;
- `EffectExecutor::destinationsForStep()` `:1233` — lecteur UNIQUE de la 449.1, deux branches
  (`limitedPlayStep()` → `PlayDestinations`, sinon `StandardMove::destinationsByInstruction()`) ;
  `execute()` `:221` s'arrête sur `choosesFromHand()`, `looksAtTheTopOfTheDeck()`,
  `$step->choosesLocation` (`:276`) ;
- `RiftboundLocationChoice::outstanding()` `:84` — générique sur `stage->asksForALocation()`,
  servirait un troisième appelant **sans modification** ;
- `derivesDestinationFromSource()` `EffectExecutor.php:600` — la lecture « *to here* » d'un Move ;
- `.agent/moteur.md` § « Ce que l'OFFRE porte » — l'entrée « *une destination de token que la règle
  laisse CHOISIR* », à réécrire au présent.

## Spécification — deux tranches, un commit chacune

### T1 — les deux formes (439.2.b.1, 359.3.f.1)

1. **⚖️ n°1 — « *here* » (6 cartes)** : **option A (recommandée)** — une lecture SILENCIEUSE de la
   Location de la source à l'exécution, par `derivesDestinationFromSource()` (la forme du Move
   « *to here* », 359.3.f.1) ; une source qui n'est plus sur le Board (une déclenchée dont la source
   est morte, 808.1.d) fait **ignorer** l'instruction (359.3.e.6) plutôt que poser à la Base ;
   **option B** — poser la question : la 355.10.d.2 dit qu'une réponse unique ne se pose pas.
2. **⚖️ n°2 — le CHOIX (8 cartes)** : **option A (recommandée)** — `assertTokenDestination()`
   compile une **marque** « choisit sa Location » au lieu de refuser (la bascule que le Move a déjà
   faite, `#la-troisieme-forme`), `destinationsForStep()` gagne une **troisième** branche qui rend
   `PlayDestinations::forToken(descripteur)` — la même liste que `forCard()`, écrite pour un
   descripteur de token puisqu'aucune instance n'existe encore (§7.3 : `forCard()` prend une
   `CardInstance` typée par le corpus) —, l'arrêt est `SuspensionStage::Location` **réemployé** (même
   `kind`, même `detail`, même `location:{stepIndex}:{id}`), et `CreateToken::forSeat()` reçoit la
   `PlayLocation` choisie ; **la 355.10.d.2 s'applique** : un contrôleur sans Battlefield n'a que la
   Base et ne se voit poser aucune question ; **option B** — forcer la Base : Recruit the Vanguard
   imprime « *to your base or to battlefields you control* » en texte de rappel, ce serait offrir
   moins que la carte.
3. **⚖️ n°3 — N tokens** : **option A (recommandée)** — N questions successives, une par pas
   déroulé (la task-82 : un `repeat` de 4 est QUATRE instructions), chaque token à sa propre case —
   « *You may play them to different locations* » (Vanguard Armory) est la lettre, et la 355.10.d.2
   referme celles qui n'ont qu'une réponse ; **option B** — une question pour les N : offrirait moins.
   La politique CPU est `first_location` (la Base d'abord), déjà nommée pour ce genre.
4. **Ce que ça ne change pas** : un token reste un **Create** (439) et non un Play (task-55,
   `#ni-un-play-ni-un-transfert`) — la 439.2.c dit « *implicitly by the Game Action* », donc la
   liste des cases vient du Play sans que le token traverse la Chain ; aucun coût, aucune fenêtre.

### T2 — la mesure

5. Coverage avant/après, somme close des 14 (entrantes attendues : les 14 si rien ne bute
   au-dessus — Ultrasoft Poro porte la restriction d'usage de la 89, Corina un `[Accelerate]` et un
   `move_completed`, à nommer) ; **Lux/Garen avant/après, graine par graine** ; **Viktor / Best Of
   Ivern** avant/après ; tests de plateau : Faithful Manufactor jouée à un Battlefield y pose son
   Recruit (⚖️ n°1) ; Recruit the Vanguard sans Battlefield contrôlé pose quatre tokens à la Base sans
   question ; avec un Battlefield contrôlé, quatre questions (⚖️ n°3) et `first_location` répond Base.
6. Documentation : ce dossier ; `.agent/moteur.md` (l'entrée écartée devient une phrase au présent,
   et `#la-destination-dun-move` gagne le troisième appelant) ; `.agent/routing.md` (la SEPTIÈME
   source du `choice` 449.1 — une phrase, aucune clef ne change) ; `src/Plugin/Riftbound/.agent/plateau.md#nommer-une-case-en-resolution` (une source de plus pour une porte navigateur qui n'existe toujours pas) ;
   `make rules-index` ; `make measures-index`.

### Mesures de fin

Coverage avant/après, somme close 14, aucun schéma, Lux/Garen et Viktor/Ivern publiés tels quels.

## Hors périmètre — nommé

- **`destination.owner ≠ controller`** (« *They play a token* », Walking Roost — la 97) ;
- **un token créé sur la Chain** (439.2.b.2, un sort-token — zéro occupant) ;
- **`create_token` avec `[Accelerate]` déclaré par un CPU** (Corina) — `.agent/plateau.md` ;
- tout JS/CSS (`#nommer-une-case-en-resolution` : aucune porte navigateur pour une Location).

---

<a id="mesures"></a>
## Mesures — livrée le 2026-09-07

### Couverture des effets (`make effects-coverage`)

| | jouables avec effet | exécutables sans effet | refusées | déclencheurs inertes |
|---|---|---|---|---|
| avant (`50a5d536`) | 64 | 360 | 756 | 4 |
| après | **68** | **370** | **742** | 4 |

**La somme est CLOSE : 14 cartes exactement**, celles que le relevé annonçait. Aucune n'a un second
obstacle — ni la restriction d'usage d'`Ultrasoft Poro` (la 89 la lit), ni l'`[Accelerate]` de
`Corina Veraza`, ni son `move_completed`. Les deux lignes de backlog ont disparu de
`var/mechanics-backlog-riftbound.md` : `create_token:destination:choice` (8) et
`create_token:destination:battlefield` (6).

**Le compteur de déclencheurs inertes n'a pas bougé**, et c'est la quatrième fois : ouvrir une
destination ne donne d'émetteur à aucun événement.

### La liste jouable (`RiftboundPlayableCardsTest`)

**8 entrantes dans les deux listes** — `ogn-094-298` (Sprite Call), `ogn-106-298` (Sprite Mother),
`ogn-211-298` (Faithful Manufactor), `ogn-222-298` (Noxian Drummer), `ogs-015-024` (Recruit the
Vanguard), `unl-033-219` (Frisky Hunter), `unl-048-219` (Trevor Snoozebottom), `unl-069-219` (Sprite
Burst). **Aucune sortante.**

Les **six** autres n'y entrent pas, et chacune pour un motif qui n'est pas le nôtre : `Herald of the
Arcane` est une **Legend** (107.4.d, aucune main ne la tient), et `sfd-179-221` (Corina Veraza),
`sfd-168-221` (Vanguard Armory), `unl-160-219` (Ultrasoft Poro) et `unl-044-219` (Flurry of Feathers)
butent sur le **paiement** du balayage, qui n'a que des runes Mind (164.2.b). C'est l'écart que
`#deux-listes` mesure : entrer dans la couverture n'est pas entrer dans la liste jouable.

### La section 136 — le seul gain que la couverture ne voit pas

`Eye of the Herald` (sfd-153-221) écrit « *play a 1 [M] Recruit token **here*** » dans son **Effect
Text**, donc son `[Equip]` était fermé par la 136.2.b. Il est offert depuis. **18 des 30 cartes à
section 136 restent non honorées**, mesuré — `EffectTextIsInactiveUnlessAttachedTest` prend
désormais `Guardian Angel` (un Replacement de la 370) comme témoin du refus.

<a id="cpu-96"></a>
### Remesures CPU contre CPU — 30 parties, graines 1..30, `deck_plan` des deux côtés

| Paire | Victoires avant | Victoires après | Pas avant | Pas après | `create_object` avant → après |
|---|---|---|---|---|---|
| `Lux Proving Grounds / Garen Proving Grounds` | 16-14 | **12-18** | 15 239 | **17 121** | 0 → **220** |
| `Viktor Champion Deck / Best Of Ivern Rqutrecht` | 12-18 | **18-12** | 10 086 | **13 301** | 58 → **426** |

**Les deux paires bougent, et le cadrage l'annonçait pour la première** : `Garen Proving Grounds`
porte `Recruit the Vanguard` ×3, `Faithful Manufactor` ×3 et `Noxian Drummer` ×3, donc le siège 1
pose des Recruit qu'il ne posait pas — 220 créations là où il n'y en avait aucune, et l'issue passe
de 16-14 à 12-18. La seconde paire fait le chemin inverse (12-18 → 18-12) pour la même raison lue de
l'autre côté : `Viktor Champion Deck` porte `Sprite Call` ×2 et `Noxian Drummer` ×3.

**Demi-tours par graine, `Lux / Garen`** (le seul écart que la commande publie graine par graine) :

```
avant : 33,29,21,30,20,19,24,25,20,17,21,19,25,25,23,19,21,22,19,24,19,19,17,23,23,19,25,23,19,19
après : 17,27,21,24,20,28,23,29,18,23,19,19,20,18,18,19,27,22,19,29,19,23,21,24,23,21,27,21,20,19
```

**Neuf graines sur trente sont identiques** (3, 5, 11, 12, 16, 19, 21, 24, 30) et les vingt et une
autres divergent : une carte de plus jouée au tour N déplace tout ce qui suit. La moyenne ne bouge
presque pas (22,1 → 21,9) là où le compte de pas monte de 12 % — le moteur fait **plus de choses par
tour**, pas des parties plus longues.

**Viktor / Ivern, demi-tours par graine** :

```
avant : 20,20,20,17,23,25,17,19,18,22,21,17,21,21,23,21,22,18,17,17,17,20,20,19,17,17,21,23,19,18
après : 20,20,18,19,19,17,19,17,18,20,19,17,17,17,21,20,19,22,19,26,17,26,20,19,18,20,17,17,20,18
```

<a id="le-gel"></a>
### ⚠️ CE QUE LA REMESURE A TROUVÉ — un mode injouable OFFERT, et une partie qui lève

`Viktor / Ivern` graine 3 **ne se terminait pas** : « *Rule 444: seat 1 is a CPU seat and left a
Pending Chain Item nothing can pay.* »

`Flurry of Feathers` (unl-044-219) est **modale** — « *Counter a spell.* » ou « *Play four 1 [M]
Bird unit tokens with [Deflect].* » — et sa seconde branche ne compilait pas avant cette tranche,
donc la carte n'était jamais offerte. Elle l'est depuis, légitimement : `satisfiable()` autorise
l'annonce dès qu'**une** branche est jouable (355.3 fait choisir le mode APRÈS l'annonce). Ce qui
manquait est la lecture symétrique — **l'offre de MODES doit ne porter que ces branches-là**.
`first_mode` prenait la première, « *Counter a spell* » sur une Chain vide n'a aucune cible (425),
l'item restait Pending sans qu'aucune cible soit demandée, et le paiement levait.

**C'est le défaut de la 402.3 une couche plus bas** (`RiftboundTargetChoice`
`#la-402-3-a-un-producteur`), avec la même cause et la même conclusion : ni le ciblage ni le paiement
n'avait tort, c'est l'**offre** qui n'aurait pas dû énumérer ce geste. Le défaut est **antérieur** à
la task qui l'a atteint — aucune carte modale à branche ciblée ne compilait avant elle.

Le correctif tient en deux lectures du **même** service :

- `RiftboundTargetChoice::satisfiableWithMode()` devient publique et filtre l'offre
  (`RiftboundModeChoice` `#un-mode-injouable-nest-pas-offert`) ;
- quand il n'en reste **qu'une**, la 355.10.d.2 la pose sans demander
  (`resolveObviousMode()`) — `ModeQuestion` refuse d'ailleurs un « choix » d'un seul mode.

Zéro mode jouable **lève** : l'annonce l'aurait interdit. Une capacité modale n'est **pas** filtrée
(`satisfiableAbility()` n'a pas de variante par branche) — **zéro occupant**, aucun `choice` du
corpus ne compile à la racine d'une capacité. Le garde est
`tests/Plugin/Riftbound/Service/GameSetup/RiftboundModeNeedsATargetTest.php`, écrit dans les deux
sens comme son voisin de la 402.3.

**Les deux paires ci-dessus sont mesurées APRÈS ce correctif**, et `Lux / Garen` est **identique
graine par graine** avec et sans lui : aucune de ses deux listes ne porte de carte modale.

### Tests, static, et ce qui n'a pas bougé

`make test` : **2 914 tests, 55 013 assertions, OK** (2 904 avant). `make stan` : `No errors`.
`make cs` : 0 fichier réécrit. `make test-suites-check` : OK.

**Aucun schéma ne monte** — ni `Boardgame::SCHEMA_VERSION` (1.41), ni le CardAst (2.159) — et
**aucun ADR n'est écrit** : les trois ⚖️ étaient tranchés d'avance, et le correctif de mode est un
défaut réparé et non une décision. L'arrêt réemployé est celui de la 1.34 ; un pas qui attend une
case est une instruction **recompilée**, jamais un état.
