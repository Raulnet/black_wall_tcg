# Task 96 — la DESTINATION d'un token (439.2.b.1) : « *to your base or to battlefields you control* »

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
   source du `choice` 449.1 — une phrase, aucune clef ne change) ; `.agent/plateau.md#nommer-une-case-
   en-resolution` (une source de plus pour une porte navigateur qui n'existe toujours pas) ;
   `make rules-index` ; `make measures-index`.

### Mesures de fin

Coverage avant/après, somme close 14, aucun schéma, Lux/Garen et Viktor/Ivern publiés tels quels.

## Hors périmètre — nommé

- **`destination.owner ≠ controller`** (« *They play a token* », Walking Roost — la 97) ;
- **un token créé sur la Chain** (439.2.b.2, un sort-token — zéro occupant) ;
- **`create_token` avec `[Accelerate]` déclaré par un CPU** (Corina) — `.agent/plateau.md` ;
- tout JS/CSS (`#nommer-une-case-en-resolution` : aucune porte navigateur pour une Location).
