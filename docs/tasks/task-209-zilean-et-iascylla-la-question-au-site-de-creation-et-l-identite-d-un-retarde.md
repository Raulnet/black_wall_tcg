# Task 209 — Zilean et Iascylla : la question au site de création d'un jeton, et l'identité d'un retardé

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 7 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-10-08**, dernière du plan 31. Les deux textes UNL qui restent, chacun « une task avec son schéma »
(192, 193) : un Replacement OPTIONNEL à un site que la question de Replacement ne connaît pas (la création d'un jeton),
et une capacité **retardée** qui doit pouvoir suspendre — donc avoir une identité d'item. Deux pièces indépendantes, un
seul numéro de schéma pour la task. Règles du plan inchangées. **Elle ferme les cinq Sets** : sa T5 porte le bilan final.

## Le fait

| Carte | Set / rang | Refus | Laissé par |
|---|---|---|---|
| Zilean, Time Mage (`unl-086-219`) | UNL 86 | `unsupported_ability: replacement:card_played` | 193 (écart n°4) |
| Iascylla (`unl-050-219`) | UNL 50 | `unsupported_node: delayed:applied:suspends:move` | 192 (écart n°5) |

> **Zilean, Time Mage** — *Once each turn, if you would play a token unit while I'm at a battlefield, you may play that
> token and an additional copy of it instead.*
>
> **Iascylla** — *When I hold, at the start of your next Main Phase, you may move an enemy unit to this battlefield.*

## Les pièces

1. **Zilean** — un Replacement **optionnel** (371.1 « *you may* », 371.2.b) au site de **création d'un jeton par un
   jeu** (`CreateToken` sous `play`) : la question de Replacement (`SuspensionStage::Replacement`) ne connaît aujourd'hui
   que la mort (le `ChosenReplacement` de la 197). Généraliser le genre : une **seconde sorte de question de
   Replacement**, au site de création — son offre (« jouer le jeton, ou le jeton et une copie ? »), sa politique CPU
   (`Game/Decision/`, une vue : toujours oui sauf si le Board est plein — à nommer), et le **compte d'applications par
   tour** sur la source (« *Once each turn* » — le registre du tour porte des usages par source : 199
   `UseRestrictionNode` ; ici c'est un Replacement, pas une activée : un compte sur `CardInstance` ou au registre — **le
   schéma**). « *While I'm at a battlefield* » : `is_at_battlefield` (199). La copie supplémentaire est un second jeton
   identique (`CreateToken` ×2, même Location — 355.2.b).
2. **Iascylla** — « *When I hold, at the start of your next Main Phase, you may move …* » est une capacité **retardée**
   (390.2, 392 : un déclencheur créé par un effet, qui attend un moment) ; ce moteur les pose (`delayed`, 192) mais un
   retardé n'a pas **l'identité d'item** qu'un arrêt de résolution demande (un « you may » + un Move à cible = deux
   suspensions, qui doivent nommer l'item qui attend). Donner au retardé une identité au moment où il se pose (**le
   schéma** : le retardé stocké porte un identifiant et sa source), et noter « *this battlefield* » à la génération
   (359.3.f.3.b — le lieu du hold, pas celui où Iascylla sera au tour suivant). Le Move existe (420 ; `Move`, la 200 l'a
   relu pour Dominus), « *an enemy unit* » est une cible ordinaire.

## Ce qui existe (fichiers)

- `ChosenReplacement` (197), `SuspensionStage::Replacement`, la question de Replacement à la mort, sa politique CPU ;
- `CreateToken`, `TextCopies` (190), `CopyOf` (181), le jeu d'un jeton (`play` sur un token) ;
- `UseRestrictionNode` (199), le registre du tour ;
- les retardées (`delayed`, 192, 390.2, 392), `RiftboundTriggerDetector`, le Reflexive qui survit à sa source (207) ;
- `Move` (420), le Hold (383.4.c), la Location notée (`#noter-le-lieu`, 201 Protective Sands) ;
- la table des versions d'état ; dernier schéma au lancement.

## Tranches

- **T1 — Zilean** : la question de Replacement au site de création, la politique CPU nommée, le compte par tour, **le
  schéma et son ADR**, son test (un jeton joué sous Zilean → deux ; le second du tour → un ; Zilean à la base → un).
- **T2 — Iascylla** : l'identité du retardé (sous le même schéma), le lieu noté, son test (hold, tour suivant, la
  question, un Move vers le lieu du hold).
- **T3 — la mesure** : couverture globale ET par Set ; les listes (`grep -l`, MainDeck) ; Lux / Garen identique ; 0 gel.
- **T4 — la documentation** : Livrée, écarts, Mesures, Journal des .agent, playbooks rejoués, et **le bilan FINAL des
  cinq Sets** (ce qui reste, s'il reste quelque chose, nommé avec sa raison — et la couverture par Set du plan 31
  entier : 232 / 983 / 123 à l'entrée).

## Sortie attendue

−2 UNL. **Un schéma d'état** (le compte de Replacement par tour, l'identité d'un retardé) et son ADR. Aucun ⚖️. **Cinq
Sets à zéro refusée hors Radiance**, ou la liste nommée de ce qui reste.

## Livrée

Worktree `agent-abfb7831d3f20485a` (branche `worktree-agent-abfb7831d3f20485a`), **opus-moteur**, 2026-10-09, sur `main`
`6a91b14b` (le worktree était créé sur `258e9c64`, une base de la task-100 : remis à `6a91b14b` avant toute chose).
**Les deux impressions entrent : UNL refusées 2 → 0 — les cinq Sets publiés sont à zéro refusée**
([`#couverture-209`](#couverture-209)) ; couverture 245 / 1005 / 117 → **245 / 1007 / 115** (les 115 restantes sont
toutes Radiance). **Schéma d'état 1.94** et son
**[ADR 0136](../adr/0136-schema-1-94-la-creation-remplacee-et-l-identite-d-un-retarde.md)**, un numéro pour la task ;
CardAst inchangé (**2.178**). Le prochain ADR est **0137**, le prochain schéma d'état **1.95**. Aucun ⚖️.

- **T1 — Zilean** (`7faaae99`). La SECONDE sorte de question de Replacement, au site de création d'un jeton (370.1.c,
  371.1, 371.2.a, 371.2.b, 374) : `CreateToken::create()` (`#le-site-de-creation`) — le site unique par lequel
  `EffectExecutor::createTokens()` crée — lit `TokenCopyReplacement` (`#le-jeton-et-sa-copie`, lu par
  `TokenCopyReplacementShape` et servi par `PrintedCharacteristics::tokenCopyReplacements()`) sur les objets du siège
  qui crée : un jeton UNIT, la source à un Battlefield, la limite du tour non atteinte. La décision est clefée par
  l'identifiant que le jeton RECEVRA ; sans elle le pas s'arrête (`ReplacementChoiceRequired`,
  `ReplacementSite::TokenCreation` `#deux-sites`) et sera rejoué (`ReplacementChoices` `#rejouer-le-pas`). Appliquer
  pose le jeton et une copie à la même case et s'inscrit au registre du tour (`TurnLedger::recordAbilityUse()`,
  371.1) ; décliner n'use pas la limite (371.2.b). `RiftboundReplacementChoice` `#la-creation-dun-jeton` sert deux
  réponses et aucun coût ; la politique CPU nommée est `Game/Decision/Replacement/AppliesTokenCopiesPolicy`
  (`applies_token_copies`, une vue `TokenCopiesView`, un aveu — `#laveu`).
- **T2 — Iascylla** (`a73f98fa`). L'IDENTITÉ d'une capacité retardée (392) : `ChainItem::$delayedId` /
  `PendingTrigger::$delayedId`, l'identifiant de l'entrée qui la fait partir (`#lidentite-dun-retarde`) ; ses deux arrêts
  — la cible à l'étape 2, le « *you may* » en résolution (383.3.a.3) — nomment le même item (`identityKey()`,
  `waitingKey()`). Le lieu NOTÉ (359.3.f.3.a, 359.3.f.3.b) : `DelayedAbility::$notedLocation` (`#le-lieu-note`), recopié
  à l'inscription du fait générateur — le Hold porte désormais son lieu (`EventFact::At`, `ScoreHolds`) — et lu par
  `EffectExecutor` `#le-lieu-dun-retarde` quand la source manque. Le compilateur laisse passer un « *you may* » nu ou une
  porte de coût dans un retardé (`#une-retardee-ne-suspend-pas`) ; les autres arrêts gardent leur refus. Le même commit
  corrige un défaut de T1 (écart n°3).
- **T3 — la mesure** ([`#cpu-209`](#cpu-209)) et **T4 — la documentation** (ce dossier, la ligne 1.94 de la table des
  versions, `moteur/07` `#la-creation-dun-jeton-remplacee` et `#le-retarde-qui-sarrete`, `plateau.md`
  `#la-question-dune-creation-a-lecran`, [le bilan final des cinq Sets](#bilan-final)), en un commit.

Les parties scénarisées : `ZileanAndIascyllaTest` (7 — la forme lue ; un jeton joué sous Zilean à un Battlefield : le
pas s'arrête, la question au contrôleur de Zilean, « oui » rejoué → deux jetons, la seconde création du tour → un,
sans question ; décliner → un, puis appliqué à la création suivante ; Zilean à la Base → un, aucune question ; la
politique et la question relue en 1.94 / 1.93 ; Iascylla tient bf:0, part à la Base, au début de la Main Phase la
capacité retardée part avec son identité, désigne une unité ennemie, s'arrête sur son « *you may* », « oui » la
déplace vers le lieu du Hold ; « non » ne déplace rien).

<a id="ecarts-209"></a>
### Écarts au cadrage, nommés

1. **Le compte d'applications n'a pas demandé de champ** : le registre du tour portait déjà les usages par source
   (`usedAbilities`, `{source}#{rang}`, task-199) ; une application de Replacement s'y inscrit sous la même forme. Le
   schéma 1.94 monte pour la question (`site`, `sourceInstanceId`), l'identité d'un retardé (`delayedId`) et le lieu
   noté (`notedLocation`) — un numéro, l'ADR 0136.
2. **Trois numéros du cadrage sont relus autrement.** « *355.2.b* » pour « *même Location* » : la 355.2.b rend valide
   une Location où jouer ; la case de la copie est celle de l'événement remplacé (370.1.b). « *le Hold (383.4.c)* » : la
   383.4.c est le Conquer, le Hold est la 383.4.d (et le Scoring Step la 315.2.b.2). « *hold, tour suivant* » : le Hold
   se fait au Beginning Phase (315.2.b), donc « *your next Main Phase* » est celle du MÊME tour — c'est ce que le moteur
   fait (`DelayedWindow::UntilNextMainPhase`). Relus : 185.2.a, 315.2.b, 355.2.b, 355.5.b, 355.12, 359.3.f.2,
   359.3.f.3, 359.3.f.3.a, 359.3.f.3.b, 370.1, 370.1.b, 370.1.c, 370.2, 371, 371.1, 371.2, 371.2.a, 371.2.b, 372, 373,
   374, 383.3.a.3, 383.4.c, 390, 390.2, 392, 420, 420.2.a, 439.2.c, 469.2.
3. **Le commit T1 portait un défaut, corrigé dans T2** : la clef de la question et la sonde du type consommaient
   `nextTokenOrdinal()` (un compteur qui avance), si bien que tout jeton créé sautait des rangs et que la note du jeton
   cité (`#le-token-cite`) ne le retrouvait plus — `Mirror Image` et `Deceiver` perdaient leur `[Temporary]`. Trouvé par
   le `make test` complet avant le commit T2 ; la clef lit désormais `tokensCreated()`. `CreateToken` entre aussi dans
   `TextCopies::READERS` (`redundant`).
4. **« *toujours oui sauf si le Board est plein* » n'a pas de « Board plein »** : aucune règle ne borne le nombre
   d'unités d'un Board. La politique applique toujours, et l'aveu le nomme (`AppliesTokenCopiesPolicy` `#laveu`) ; ce
   qu'un jeton de plus coûte à la limite du tour n'est pas pesé.
5. **Une seule source par création** : deux `Zilean` remplacent par la première ; la 370.2 permettrait à la seconde de
   s'appliquer à l'événement de remplacement. Zéro occupant (aucune liste ne porte Zilean).
6. **Le CPU décline le « *you may* » d'Iascylla** (`declines_optional_costs`, le défaut du genre, un aveu) : la graine 27
   de `Vex Champion Deck` pose deux questions et les décline ; le « oui » est tenu par la partie scénarisée.
7. **Le Hold porte son lieu** (`EventFact::At`, une clef existante, aucun schéma de plus) : tout fait `held` en hérite.
   Seule une entrée retardée dont l'effet nomme un lieu de sa source le note (`DelayedInstruction::referencesItsLocation()`).
8. **Le `detail` du « *you may* » d'un retardé sert `d:{n}` sous `sourceInstanceId`** — la clef que `answers.js`
   compose ; aucune carte n'est la source. Remontée consignée (`plateau.md` `#la-question-dune-creation-a-lecran`),
   zéro ligne de JS.
9. **Les arrêts d'un retardé autres que le « *you may* »** (une main, le dessus du deck, une case, un jeu, un « *unless*
   ») restent refusés par leur nom : ils lisent la SOURCE de l'item à une vingtaine de sites. Zéro occupant au corpus.
10. **Les témoins refusés changent de carte** : le Chosen Champion non exécutable de `RiftboundPlayCardActionTest` /
    `RiftboundPlayableCardsTest` et l'unité refusée de `GameSessionUnplayableHandTest` deviennent `K'Sante, Dauntless`
    (rad-045-167, `double:attribute:none`) — plus aucune carte des cinq Sets publiés n'est refusée. Les recensements
    « UNL laisse ouvert » des tasks 192 / 193 deviennent « tout est entré ».
11. **Zilean n'est jouée par aucune liste** (`grep -il` sur les 37 `Resources/Decks/*.txt`) ; Iascylla est au MainDeck
    de `Vex Champion Deck` (×1). Les deux paires mesurées sont la référence et Vex.
12. **L'« avant » CPU a été rejoué sans régénérer les artefacts** : `Ast/` est identique entre `6a91b14b` et `HEAD` ; les
    fichiers nouveaux de `Game/` et `Service/` restaient en place, sans appelant dans le code d'avant. Les `.agent/`
    non commités ont été mis de côté pendant la passe.
13. **Le relevé d'entrée a été REFAIT avant la première ligne** ([`#releve-entree-209`](#releve-entree-209)) : il
    retrouve les 2 et RAD 12 · 50 · 115.

<a id="mesures"></a>
## Mesures

<a id="releve-entree-209"></a>
### Le relevé d'entrée — `main` `6a91b14b`, avant toute ligne de code

`var/set-coverage.php` : **245 / 1005 / 117** ; OGS 9 · 15 · 0, OGN 84 · 269 · 0, SFD 45 · 243 · 0, **UNL 54 · 232 · 2**,
VEN 41 · 196 · 0, RAD 12 · 50 · 115 (Set partiel, non touché). **2 impressions refusées sur les cinq Sets publiés** :

| Carte | Refus d'entrée |
|---|---|
| `unl-050-219` Iascylla | `unsupported_node` · `delayed:applied:suspends:move` |
| `unl-086-219` Zilean, Time Mage | `unsupported_ability` · `replacement:card_played` |

<a id="couverture-209"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avant (`6a91b14b`) | après (`a73f98fa`) |
|---|---|---|
| global (avec effet / sans effet / refusées) | 245 / 1005 / 117 | **245 / 1007 / 115** (dont 4 déclencheurs inertes, 2 instructions inertes) |
| UNL (288) | 54 · 232 · 2 | **54 · 234 · 0** |
| VEN (237) · SFD (288) · OGN (353) · OGS (24) | 0 refusée | 0 refusée |
| RAD (177, non touché) | 12 · 50 · 115 | 12 · 50 · 115 |

Diff carte par carte (`var/set-coverage.json`) : **deux impressions bougent et aucune autre** — `Iascylla` et `Zilean`,
refusées → « exécutables sans effet » (une unité dont le texte est une déclenchée, un Replacement).

<a id="cpu-209"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

Listes qui jouent les cartes : `Iascylla` au MainDeck de `Vex Champion Deck` (×1) ; `Zilean` dans aucune. « Avant » rejoué
dans le worktree après le commit `a73f98fa`, sur `Game/`, `Service/` et `Ast/` de `6a91b14b`, « après » sur `a73f98fa`.
Base de dev (`make db`).

| Paire (contre Garen Proving Grounds) | avant (V / D, pas, cartes jouées) | après | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — série `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23`, identique à la référence |
| Vex Champion Deck | 2-28, 15 563, 892 | **3-27, 15 905, 908** | **1** : 27 (18 → 25 demi-tours, perdue → gagnée) |

**La graine 27 s'explique par `Iascylla`**, rejouée seule (`--seed=27`) : avant, la carte était refusée donc jamais jouée
(aucune inscription retardée, `move` 2) ; après, le siège CPU la joue, elle tient un Battlefield, sa capacité génératrice
inscrit **4** capacités retardées (le `delayed` du tableau : 39 → 43 sur les 30 graines, tout le +4 vient de cette
graine), et deux partent au début de la Main Phase et posent la question — `rescost:decline:d:0` et
`rescost:decline:d:1`, `declines_optional_costs` (`session_decisions`) ; la partie change de cours. Les 29 autres
séries de demi-tours sont identiques.

**0 gel sur 120 parties** (« Terminées 30/30 », « sans gagnant : 0 » à chaque passe, avant et après).

<a id="gardes-209"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 359 tests, OK** (3 notices PHPUnit, les mêmes qu'à la base) — 4 352 à l'entrée, +7 (`ZileanAndIascyllaTest`) ; recensements tenus (`RiftboundPlayableCardsTest` : Zilean jouable, le témoin refusé ; `RiftboundPlayCardActionTest`, `GameSessionUnplayableHandTest` : le témoin refusé ; `UnleashedRemainderPlayAndDamageTest`, `UnleashedRemainderChosenPlacesTest` : les deux impressions entrent ; `TextCopiesReadersTest` : `CreateToken` a son verdict) |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check` | vert (4 359) |
| `make js-check` / `make js-test` | verts (287) ; aucun JS touché |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make adr-index` / `make check-anchors` | verts ; `MOTEUR_INDEX` régénéré, l'index des ADR à 137 (ADR 0136) |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |
| `make db-e2e` + `make js-e2e*` | **non joués** (l'e2e se joue sur `main` au merge) |

`riftbound:playbook:derive` : 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne à dériver — aucun playbook ne bouge.

Rejouer : `make effects-coverage`, `docker compose exec -T php php var/set-coverage.php`, puis
`riftbound:game:measure --no-debug --deck1="…" --deck2="Garen Proving Grounds" --runs=30` (`-d memory_limit=2G`) sur la
base de dev (`make db`, `cache:clear --no-debug`).

<a id="bilan-final"></a>
## Le bilan FINAL des cinq Sets — la sortie du plan 31

| | entrée du plan 31 (cadrage, 1 338 cartes) | sortie du plan 31 (task-209, 1 367 cartes) |
|---|---|---|
| couverture (avec effet / sans effet / refusées) | 232 / 983 / 123 | **245 / 1 007 / 115** |
| OGS (24) · OGN (353) · SFD (288) | 0 refusée | **0 refusée** |
| UNL (288) | 49 · 225 · 14 | **54 · 234 · 0** |
| VEN (237) | 38 · 188 · 11 | **41 · 196 · 0** |
| RAD (Set partiel, sans règlement) | 7 · 43 · 98 (148 impressions) | 12 · 50 · 115 (177 — l'import Radiance, `c83dfecc`, non touché ensuite) |

L'import Radiance (task-205 relève le premier corpus à 1 367 cartes) n'a fait bouger aucun des cinq Sets publiés : les
29 impressions ajoutées sont RAD, et sur le corpus à 1 367 l'entrée du plan se lit 237 / 990 / 140.

**Les cinq Sets publiés sont à ZÉRO refusée : 1 190 impressions, toutes exécutables** — OGS, OGN, SFD depuis le plan 29,
VEN depuis la task-208, UNL depuis cette task. Il ne reste aucun refus à nommer par Set.

**Radiance (rad-, 177 impressions) : 12 · 50 · 115, non cadré**, en attente de son règlement (Set en cours de révélation,
règles non publiées) : aucune task de mécanique RAD n'a été ouverte, et les deux artefacts RAD qu'une grammaire
générique a touchés (`Rally for War`, task-208) ou qu'un test emploie comme témoin refusé (`Hunker Down`,
`K'Sante, Dauntless`) n'ont pas changé de verdict.

<a id="ce-que-le-moteur-approxime"></a>
### Ce que le moteur approxime encore, et ce qui le débloquerait

Des écarts et des limites NOMMÉS par les tasks 202 → 209, qui ne sont pas des refus : la carte joue, plus étroite que son
texte ou par une lecture que le règlement ne tranche pas.

| Ce qui est approximé | Carte(s) | Task | Ce qui le débloquerait |
|---|---|---|---|
| La note de Might d'un objet parti (lecture A, 808.1.d.3 par analogie) contre la 359.3.e.12 (lecture B, la condition ignorée) | `Death from Below`, `Dancing Grenade` | 203 (ADR 0129) | un arbitrage de règle publié |
| L'instruction inerte comptée « avec effet », `detail.inert_instruction` statique | `Death from Below`, `Dancing Grenade` | 203 | faire remonter l'exécution jusqu'au journal |
| `The List` nomme à la résolution de sa déclenchée de pose, pas sur l'item à l'étape 2 | `The List` | 204 | une forme « *as you play* » qui ne soit pas une déclenchée |
| « *As this is attached* » posé par l'`[Equip]` de la carte seul — une attache par `[Weaponmaster]` ne pose pas la question | `Shady Spectacles` | 204 | un fait d'attache qui porte la question, quel que soit l'attacheur |
| La politique de nommage lit le public, jamais `DeckKnowledge` | `Fallen Feline`, `The List` | 204 | une couche d'inférence de la main adverse |
| La base d'une capacité ne porte que l'Energy | `Curator of the Sands` | 205 | un lecteur de Power de base |
| Au plus un coût déclaré par pose (`Dragon Roost` + `[Accelerate]`, `[Repeat]` + un coût de carte) | `Dragon Roost`, `Blazing Scorcher`, `Eclipse Dragon` | 206 | une offre en combinaisons de coûts |
| Le `[Repeat]` `[2][Chaos]` accordé par Syndra à un sort qui paie déjà un autre Power : la forme n'est pas offerte | `Syndra, Transcendent` | 206 | un `CardCost` à Power de plusieurs domaines |
| Un Reflexive décliné pose sa question même sans prise | `Wild Claw` | 207 | un pas optionnel qui lit la prise |
| Un membre d'un `each` n'est pas amplifié | `Mel, Newly Awakened` | 207 | un occupant au corpus |
| « *An opponent* » lu sur le rôle (Duel) | `Bone Skewer` | 208 | un Mode à plus de deux sièges |
| 811.1.d.3 non relue pour `Bone Skewer` caché | `Bone Skewer` | 208 | une carte cachée jouée par l'adversaire qui la lirait |
| Une seule source par création ; la 370.2 non suivie au-delà | `Zilean, Time Mage` | 209 | deux `Zilean` dans une liste |
| Les arrêts d'un retardé autres que le « *you may* » | — (zéro occupant) | 209 | une identité d'item lue par les sites de la source |
| Les politiques CPU déclinent tout « *you may* » à coût et appliquent tout Replacement gratuit | `Deceiver`, `Iascylla`, `Zilean` | 208, 209 | des politiques mesurées (la boucle du plan) |

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md` — `#la-creation-dun-jeton-remplacee`,
  `#le-retarde-qui-sarrete`.
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.94** de la table des versions.
- `src/Plugin/Riftbound/.agent/plateau.md` — `#la-question-dune-creation-a-lecran` (remontée consignée, zéro ligne de JS).
- `MOTEUR_INDEX.md`, `.agent/mesures.md`, `docs/adr/README.md` et `docs/rules-citations.md` régénérés.
