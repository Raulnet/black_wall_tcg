# Task 147 — deux défauts trouvés par la MESURE et jamais par un test : une capacité RETARDÉE qui CIBLE lève la 392 (`Targon's Peak`, entrée par la 142), et un lot de déclenchements dont la résolution reprend après une défausse laisse la Chain sans Priority (`Traveling Merchant` ×2) — deux paires CPU, deux graines, zéro schéma

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 10 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

> **⚖️ CONFIRMÉS d'avance par Raulnet le 2026-09-23 (« Ok je confirme, a partout », options A)** — la task s'enchaîne au merge de la précédente sans resolliciter.
>
> *(au cadrage :)* — trois ⚖️, recommandations en A. La task est en TÊTE du plan 24 :
> un moteur qui lève ou gèle sur une paire du corpus rend chaque remesure suivante partielle (la 144 a
> dû remplacer sa paire, la 145 a publié « 29/30 »).

**Cadrée le 2026-09-23, plan 24 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Zéro JS/CSS, aucun schéma annoncé** : les deux défauts sont
des pas de moteur qui se trompent sur un état que le plateau porte déjà. Les deux se REPRODUISENT
sur `main` `2c088c0e`, et c'est la première chose que la task rejoue avant d'écrire une ligne.

## Le fait — MESURÉ sur `main` `2c088c0e` (2026-09-23)

| # | Paire | Graine | Ce qui se passe | Où |
|---|---|---|---|---|
| 1 | `Jinx Champion Deck Origin` / `Lee Sin Champion Deck` | **3** | `LogicException: Rule 392: a delayed ability has no source instance on the board.` — la commande s'arrête, les 27 graines suivantes ne se mesurent pas | `ChainItem::sourceInstanceId()` (`Game/Chain/ChainItem.php:225`) ← `PlayCard::openTriggeredTarget()` (`:1881`) ← `RiftboundPlayCardAction::targetStep()` (`:2479`) ← `pendingAbility()` (`:2175`) ← `RiftboundAdvanceSession::performEngineStep()` (`:370`) |
| 2 | `Renekton Draft` / `Zed Look At The Moves` | **17** (session 124 du run) | `advance()` rend `null` au tour 16 : la partie n'est pas finie, personne n'est attendu — un GEL. La mesure le compte « sans gagnant : 1 », « Terminées 29/30 » | le dernier snapshot : **un item de capacité FINALISÉ** sur la Chain (`p1:ogn-185-298:2`, `Traveling Merchant`), `priority: null`, `focus: null`, aucun Showdown, aucune continuation, aucun `pendingTrigger` |

**Le premier est ANTÉRIEUR à la 143 et POSTÉRIEUR à la 142**, et le second n'a pas de borne
connue : `Targon's Peak` (ogn-289, « *When you conquer here, ready 2 runes at the end of this
turn* ») est une ENTRANTE de la 142 — « *son "ready 2 runes" niché dans une retardée* » — donc la
carte était refusée avant elle et lève depuis. La 144 l'a rencontré (« *reproduit sur main avant la
143* »), la 145 l'a évité ; le gel de Renekton/Zed a été vu par la 145 « *avant comme après* », sur
une base qui contient déjà la 144.

## 1. Une capacité RETARDÉE qui CIBLE à l'étape 2 (390, 392, 355.5.b, 355.14)

```
392.    … the effect is executed regardless of whether the source of the Delayed Ability is still
        on the board or not.
355.5.b Abilities that target choose their targets when they are added to the chain …
```

Le plateau porte la retardée SANS source depuis le schéma 1.39
([ADR 0054](../adr/0054-schema-1-39-un-chain-item-sans-source.md)) : `ChainItem::$instanceId` est
`null` pour elle seule, et `ChainItem::sourceInstanceId()` **lève** « *aux endroits où elle ne peut
pas arriver* » (`#la-source-garantie`). Ce qui la tenait hors de ces chemins était un REFUS de
compilation, `delayed:applied:suspends:{effet}` — un arrêt de RÉSOLUTION est clefé par l'instance de
l'item suspendu. **La 142 a ouvert un chemin que ce refus ne couvre pas** : « *ready 2 runes* » est
une DÉSIGNATION (415 lue avec la 355.14 — deux runes à choisir), donc l'item retardé demande une
cible à l'**étape 2** (355.5.b), par `openTriggeredTarget()`, qui construit une
`SuspendedResolution` clefée par `sourceInstanceId()`. Le refus de la 1.39 parlait d'un arrêt de
résolution ; celui-ci est un arrêt de **finalisation**, et personne ne l'avait nommé.

**⚖️ n°1 — ce que fait le moteur d'une retardée qui cible.**
- **Option A (recommandée)** : la lire. `SuspendedResolution` porte l'instance de l'item pour le
  RETROUVER sur la Chain (`topChainItem()` le retrouve déjà sans elle — la 144 l'a montré pour la
  défausse, `#la-defausse-est-figee`) ; un item retardé se retrouve par sa RECETTE (`delayedCardId`,
  `delayedSection`, `delayedAbilityIndex`, 1.39). `openTriggeredTarget()` reçoit donc ce que la 1.39
  porte, et l'énumérateur de cibles (`RiftboundTargetChoice`) lit la contrainte par
  `ChainItem::effectAddress()` `#ladresse`, déjà écrit pour la compilation. Le champ
  `SuspendedResolution::$instanceId` devient **nullable POUR CE SEUL CAS**, la stance exacte de
  `ChainItem::$instanceId` (1.39) — la relecture LÈVE si un `null` arrive sur un item qui n'est pas
  retardé. **Aucun schéma** : le payload de `continuations[]` porte déjà une clef `instanceId`, et
  `null` y est une VALEUR de plus dans un champ existant… — **à vérifier en T1** : si
  `SuspendedResolution::fromArray()` refuse `null`, c'est une montée (ADR 0023 : une valeur de plus
  monte comme une clef de plus), et la task le dit AVANT d'écrire.
- Option B : refuser à la compilation (`delayed:trigger:targets`), ce qui RETIRE `Targon's Peak`
  (et le « ready N runes » de la 142 sur une retardée). Offrir moins que la carte est la stance de
  l'ADR 0006 — mais ici le moteur SAIT désigner deux runes (la 142 l'a écrit) et ne sait pas
  retrouver l'item : c'est un défaut de plomberie, pas une lecture manquante.

**Le test qui manquait** : `DelayedAbilityTest` (task-90) pose une retardée dont l'effet ne cible
pas. Le T1 en pose une qui cible, à partir de l'artefact de `Targon's Peak`, et rejoue le pas
`pendingAbility()` jusqu'à la finalisation.

## 2. Un lot ORDONNÉ dont l'un des items reprend après une défausse (383.3.d, 340.2, 422.1.a)

```
340.2.  After a Chain Item resolves, the Chain returns to an Open State if the Chain is empty …
383.3.d … the controller puts them on the chain in the order of their choice.
```

Ce qu'a fait la partie (session 124, séquences 436 → 445) : deux `Traveling Merchant` (« *When I
move, discard 1, then draw 1* ») bougent ensemble, deux cibles désignées (436, 437), deux passes de
Priority (438, 439), un lot ordonné `order:0,1` (441), une défausse répondue par `choice:` (443,
`first_card_in_hand`) — puis deux pas de moteur (444, 445) et plus rien : **un item FINALISÉ reste
sur la Chain, aucun siège ne tient Priority ni Focus**. La 340.2 dit qu'après la résolution du
premier item la Chain n'est PAS vide, donc l'état reste Closed et le contrôleur du prochain item
doit recevoir Priority (340.4) ; quelqu'un ne l'a pas rendue.

**Trois suspects, un seul coupable, et c'est une BISSECTION** — le T2 commence par elle, dans un
worktree jetable, avec `ast:generate` PUIS `index:build` à chaque pas
([[project_rouges_du_worktree_artefacts]] — la première bissection sans index était fausse) :
- la 144 (`discardInResolution()` lit `topChainItem()` : sur une Chain à DEUX items, le dessus
  est-il celui qui résout ?) ;
- la 138 (`#un-fait-de-nimporte-quel-siege` — l'identité du fait sur le `PendingTrigger`) ;
- la 124 (la pile de continuations : une frame répondue puis dépilée, et ce qui rend la parole).

**⚖️ n°2 — ce qu'on corrige.** **Option A (recommandée)** : le SITE qui rend la parole après une
résolution REPRISE (`resumeResolution()` → `ChainProcess::returnToAnOpenState()`), qui doit passer
par le même chemin que les deux sorties par résolution (`#le-retrait-rend-la-parole` a payé ce
défaut une fois pour le retrait, task-95). Option B : un garde dans `advance()` qui rend Priority
quand la Chain n'est pas vide et que personne ne la tient — un pansement qui cacherait le prochain
site oublié.

**Le test qui manquait** : un scénario rejouable ([ADR 0010](../adr/0010-le-test-de-scenario-rejouable.md))
avec deux déclenchées d'un même siège dont la PREMIÈRE suspend sa résolution (une défausse), et
l'assertion que la seconde résout puis que la Chain se vide et que l'état redevient Open.

## 3. Ce que la mesure doit DIRE, et qu'elle ne dit pas

`riftbound:game:measure` affiche « sans gagnant : 1 » sans la graine, et un plantage arrête tout.
**⚖️ n°3 — Option A (recommandée)** : la commande nomme la graine d'une partie non finie sur sa
ligne (« *graine 17 : Chain non vide, personne n'a Priority* » — le dernier snapshot est sous la
main), et gagne `--seed=N` pour rejouer UNE graine — ce qui rend `--runs=30` inutile pour une
bissection. Option B : rien, et chaque défaut se retrouve en base à la main comme aujourd'hui.

## Ce qui existe, `fichier:ligne`

- `Game/Chain/ChainItem.php:205-228` (`#la-source-garantie`, 1.39), `:38-40` (`$choices`),
  `effectAddress()` `#ladresse` ; `Game/Play/PlayCard.php:1855-1885` (`openTriggeredTarget()`),
  `Game/Play/SuspendedResolution.php` (`$instanceId`, `$seatIndex`, `fromArray()`) ;
  `Service/GameSetup/RiftboundPlayCardAction.php:2175` (`pendingAbility()`), `:2479` (`targetStep()`),
  `discardInResolution()` (task-144, `#la-defausse-est-figee`) ; `RiftboundTargetChoice` ;
  `Service/GameSetup/RiftboundEffectCompiler` `#une-retardee-ne-suspend-pas` (le refus qui ne
  couvre pas l'étape 2) ; `Boardgame::$delayedAbilities` (1.38), `DelayedAbility::$targetInstanceId`
  (1.52, la 138 — « ce que l'effet VISE ») ;
- `Game/Chain/ChainProcess.php` (`finalize()`, `returnToAnOpenState()` `#346`), `PriorityAndFocus`
  (313.2-313.5), `RiftboundAdvanceSession::engineStepIsOutstanding()` `#un-seul-lecteur` ;
- `Command/RiftboundMeasureGameCommand.php:262-300` (la boucle, `finished`, `wins['none']`, sans
  graine sur la ligne) ;
- les artefacts : `Resources/Knowledge/CardAst/ogn-289-298.json` (Targon's Peak),
  `ogn-185-298.json` (Traveling Merchant).

## Tranches

- **T1 — la retardée qui cible** (⚖️ n°1) : le test à partir de `Targon's Peak`, la lecture, et
  Jinx / Lee Sin 30 parties SANS exception. Commit à part.
- **T2 — la parole non rendue** (⚖️ n°2) : la bissection publiée (quel commit, quel site), le
  scénario rejouable, le correctif, Renekton / Zed 30 parties **30/30 terminées**.
- **T3 — la mesure qui nomme** (⚖️ n°3) : la graine sur la ligne, `--seed=N`.
- **T4 — la mesure** : `make effects-coverage` avant/après (**124/594/462**, aucun chiffre ne doit
  bouger — c'est un correctif de plomberie), la couverture par Set inchangée (OGS 0 / OGN 114 /
  SFD 112 / UNL 126 / VEN 110), Lux/Garen (**10-20 / 18 622**), Jinx/Lee Sin et Renekton/Zed
  30 parties chacune, 0 gel, 0 exception, `make db-e2e`, `make js-e2e`. Documentation : ce
  dossier ; les sections du plugin — `#la-pile-de-continuations` ou `#un-declencheur-retarde`
  (l'arrêt d'étape 2 d'une retardée), `#le-retrait-rend-la-parole` (la reprise rend la parole) —
  puis `make moteur-index GAME=riftbound`, `make measures-index`, `make rules-index GAME=riftbound`.

## Sortie attendue

Deux paires du corpus redeviennent mesurables de bout en bout ; la couverture ne bouge pas ; la
commande de mesure nomme la graine d'un gel ; deux tests de scénario tiennent les deux sites. Un
schéma n'est attendu QUE si `SuspendedResolution::fromArray()` refuse un `instanceId` nul — et il
monterait alors AVEC son ADR (1.56).

<a id="la-bissection"></a>
## La bissection du gel — publiée AVANT le correctif (T2, ⚖️ n°2)

Un worktree jetable (`.claude/worktrees/bisect-147`, retiré à la fin), `riftbound:ast:generate`
PUIS `riftbound:index:build` à chaque pas, et un script à trois verdicts — **GEL** (la graine 17
n'est pas conclue), **OK** (17/17 terminées), **ERREUR** (la commande lève) — sur
`Renekton Draft` / `Zed Look At The Moves`, `--runs=17`, base de dev :

| Commit | Ce qu'il est | Verdict | Victoires |
|---|---|---|---|
| `2c088c0e` | `main` au cadrage (task-145 mergée) | **GEL** | 12 / 4, sans gagnant : 1 |
| `dfcf4b30` | task-144 mergée | **GEL** | 11 / 5, sans gagnant : 1 |
| `98e2e401` | task-140 mergée, **avant** la 144 | OK | 13 / 4 |
| `105e3e65` | task-144 T1 | OK | 13 / 4 |
| **`b76d7a13`** | **task-144 T2** — `[Legion]` en remise (`Noxus Hopeful`), « *discarded a card this turn* », la passive de soi | **GEL** | 11 / 5, sans gagnant : 1 |
| `3de453bd` | task-144 T3 | **GEL** | 11 / 5, sans gagnant : 1 |

**Le commit qui REND le gel atteignable est `b76d7a13`, et il ne l'ÉCRIT pas.** Il fait entrer
`Noxus Hopeful` — une carte de la paire — dans ce que le moteur sait jouer, donc la partie de la
graine 17 prend un autre cours : au tour 16, deux `Traveling Merchant` du siège 1 bougent ensemble
avec **une** carte en main. Les deux autres suspects du cadrage — la 138 (l'identité du fait) et la
124 (la pile de continuations) — sont **hors de cause** : la 144 T1 est encore OK, et aucun des deux
n'est sur le chemin.

**Le SITE est plus ancien, et ce n'est pas une résolution REPRISE** — l'écart au cadrage, nommé.
La séquence réelle (session 124 du cadrage, séquences 441 → 445) : les deux déclenchées sont
posées Pending ; la première ouvre son **coût de base** « *discard 1* » (383.3.b), le siège le paie
(`choice:`), elle est **finalisée** — la 337.3 garde Priority à personne tant qu'un Pending
subsiste ; la seconde n'a plus de main pour payer le sien et est **RETIRÉE** (383.3.b.1). La Chain
garde alors la première, finalisée, sans Pending — et **personne ne reçoit Priority**.
`ChainProcess::withdraw()` ne faisait que `returnToAnOpenState()`, qui ne sert qu'une Chain VIDE
(le gel de la task-95) ; la 337.4 / 340.4 — « *the controller of the newest item on the chain gains
Priority* » — n'était écrite que sur les deux sorties par résolution. **Le trou date du premier
retrait écrit** (task-39, `fdb1ec1f`, 2026-08-26), et la 144 T2 n'a fait que l'atteindre.

**Il a TROIS occupants mesurés, pas un** : la même paire à la graine 17, et **trois** parties de
`Jinx Champion Deck Origin` / `Lee Sin Champion Deck` que le correctif du T1 avait laissées
gelées — un `Targon's Peak` (graines 16 et 17) ou un `Zaun Warrens` (graine 27) finalisé, sa
déclenchée de Conquer au siège 1, sous le `[Deathknell]` d'un `Undercover Agent` du siège 0
(« *Discard 2, then draw 2* », un coût de base) RETIRÉ parce que la main de son contrôleur était
vide. Même site, même faute.

## Livrée

<a id="livree"></a>
**Livrée le 2026-09-23 en quatre tranches** (`0f6ae4bd` T1, `e8f6b5de` la bissection publiée,
`59e3ce2e` T2, `9d608194` T3, T4 la mesure), **un schéma et son ADR** — **1.56**
([ADR 0079](../adr/0079-schema-1-56-la-cible-dune-capacite-retardee.md)) —, **aucune ligne de JS
ni de CSS**, et la grammaire **ne bouge pas** (aucun artefact à régénérer).

| # | Défaut | Ce qui est écrit | ⚖️ |
|---|---|---|---|
| 1 | une capacité RETARDÉE qui CIBLE à son étape 2 levait la 392 (`Targon's Peak`) | `SuspendedResolution::$instanceId` nullable pour le SEUL arrêt `target` (`#sans-source`), toujours écrit, relecture qui LÈVE ailleurs ; `sourceInstanceId()` pour les dix autres lecteurs ; `openTriggeredTarget()` passe l'instance de l'item | n°1, A — **schéma 1.56** : `fromArray()` ne relisait pas un `null` |
| 2 | un RETRAIT (383.3.b.1) devant un item FINALISÉ laissait la Chain sans Priority | `ChainProcess::giveTheFloorBack()` `#la-parole-apres-un-depart` — les TROIS sorties de la Chain (résolution, résolution immédiate, retrait) rendent la parole au contrôleur du suivant (337.4, 340.4) | n°2, A — le site, pas un garde dans `advance()` |
| 3 | la mesure disait « sans gagnant : 1 » sans la graine, et un plantage arrêtait tout | `--seed=N`, la ligne « *graine N (tour T) : ce que porte le dernier plateau* », la graine d'un plantage nommée avant qu'il remonte | n°3, A |

**Deux tests de scénario rejouable** (ADR 0010) tiennent les deux sites :
`MeasuredSeedReplayTest` rejoue par le simulateur SANS BASE, sur les listes du corpus importées dans
une transaction annulée, la graine 3 de `Jinx / Lee Sin` (site 1), la graine 17 de `Renekton / Zed`
et la graine 16 de `Jinx / Lee Sin` (site 2) — et chacun des trois échoue quand son correctif est
retiré, vérifié. Trois tests unitaires en plus : la frame sans source fait l'aller-retour
(`DelayedTriggerTest` `#la-cible-dune-retardee`), un `null` sur un autre arrêt lève, une frame muette
devant un item qui a une source ne se relit pas ; et `ChainProcessTest` `#le-quatrieme-gel`.

## Mesures

<a id="mesures"></a>

<a id="couverture-147"></a>
### La couverture — `make effects-coverage`, avant et après

```bash
make effects-coverage
```

| | avant (`b2bb380b`) | après | écart |
|---|---|---|---|
| jouables avec effet | 124 | **124** | 0 |
| exécutables sans effet | 594 | **594** | 0 |
| **refusées** | **462** | **462** | **0** |
| déclencheurs neutralisés | 4 | 4 | 0 |

**Le rapport entier est identique ligne pour ligne** (`diff` vide) : c'est un correctif de
plomberie, et `Targon's Peak` était déjà exécutable depuis la task-142 — c'est ce qui la faisait
lever.

<a id="couverture-par-set-147"></a>
### La couverture PAR SET (ADR 0074 §4)

```bash
docker compose exec -T -e APP_ENV=test php php var/set-coverage.php   # écrit var/set-coverage.json
```

| Set | Cartes | Jouables | Exécutables | Refusées avant | **Refusées après** |
|---|---|---|---|---|---|
| **OGS Proving Grounds** | 24 | 9 | 15 | 0 | **0** |
| **OGN Origins** | 353 | 49 | 190 | 114 | **114** |
| SFD Spiritforged | 287 | 25 | 150 | 112 | **112** |
| UNL Unleashed | 288 | 23 | 139 | 126 | **126** |
| VEN Vendetta | 228 | 18 | 100 | 110 | **110** |

**Aucun Set ne bouge**, et c'est le résultat attendu : la task ne fait entrer aucune carte, elle
rend mesurables deux paires qui ne l'étaient pas.

<a id="cpu-147"></a>
### Les paires CPU contre CPU — 30 parties, graines 1..30, `APP_ENV=dev`

```bash
docker compose exec -T php php -d memory_limit=4G bin/console riftbound:game:measure \
    --deck1="Lux Proving Grounds" --deck2="Garen Proving Grounds" --runs=30
docker compose exec -T php php -d memory_limit=4G bin/console riftbound:game:measure \
    --deck1="Jinx Champion Deck Origin" --deck2="Lee Sin Champion Deck" --runs=30
docker compose exec -T php php -d memory_limit=4G bin/console riftbound:game:measure \
    --deck1="Renekton Draft" --deck2="Zed Look At The Moves" --runs=30
```

L'« avant » de la paire de référence est rejoué sur le code de `b2bb380b`
(`git checkout b2bb380b -- src/Plugin/Riftbound/Game src/Plugin/Riftbound/Service
src/Plugin/Riftbound/Command`, la même base, les mêmes artefacts, puis restauré). Les deux autres
« avant » ne SE MESURAIENT PAS, et c'est le défaut lui-même : `Jinx / Lee Sin` levait à la graine 3,
`Renekton / Zed` gelait à la graine 17 (task-145 : 29/30).

| | Lux / Garen | Jinx / Lee Sin | Renekton / Zed |
|---|---|---|---|
| Victoires avant → après | 10 / 20 → **10 / 20** | *(lève à la graine 3)* → **7 / 23** | 22 / 7 → **22 / 8** |
| Pas avant → après | 18 622 → **18 622** | — → **23 202** | 17 714 → **18 121** |
| Demi-tours après (min/max/moy/σ) | 17 / 33 / 22.1 / 4.0 | 13 / 28 / 21.9 / 3.3 | 17 / 35 / 23.1 / 5.3 |
| Cartes jouées avant → après | 1 078 → **1 078** | — → **1 131** | 792 → **806** |
| Terminées | 30/30 | **30/30** | **30/30** (avant : 29/30) |
| Gels / exceptions | 0 / 0 | **0 / 0** (avant : exception) | **0 / 0** (avant : 1 gel) |

**LA PAIRE DE RÉFÉRENCE NE BOUGE D'AUCUN PAS**, graine par graine (« *Par graine :
17,21,25,22,18,20,19,23,33,…* », identique au caractère près avant et après).

**Le palier intermédiaire est publié, et il est ce qui a trouvé le troisième occupant** : `Jinx /
Lee Sin` avec le T1 SEUL rendait **27/30, 6 / 21, 22 255 pas, sans gagnant : 3** — plus aucune
exception, mais trois GELS aux graines 16, 17 et 27, tous du site 2 (`#la-bissection`). La paire
était donc doublement non mesurable, et le T2 lève la seconde moitié.

**`Renekton / Zed` bouge au-delà de la graine 17** (18 121 pas contre 17 714, 22 / 8 contre 22 / 7) :
la graine 17 se joue désormais jusqu'au bout (30 demi-tours) au lieu de s'arrêter au tour 16, et
les seize graines relevées sur `2c088c0e` avant elle (`--runs=17`, le relevé de la bissection :
« *22,20,18,18,25,35,28,25,21,17,24,21,19,17,18,28,16* ») rendent la même longueur au caractère
près, et la dix-septième passe de 16 à 30.

<a id="batteries-147"></a>
### Les batteries

| Garde | Résultat |
|---|---|
| `make test` | **3 633 tests, 60 776 assertions, OK** — 3 notices PHPUnit préexistantes (`RulebookVersionTest`, des mocks sans attente) |
| `make test-suites-check` | 3 633 = la somme des suites |
| `make stan` / `make cs` | aucune erreur / 0 fichier corrigé |
| `make rules-check` | vert (94 tests de l'outillage) |
| `make check-anchors` | 1 537 références, 0 cassée |
| `make moteur-check GAME=riftbound` | l'index correspond |
| `make adr-index` | 80 ADR, aucun diff |
| `make db-e2e` puis `make js-e2e` | **68 passed** (10,3 min) |

## Journal des .agent

**`.agent/moteur.md` et `.agent/database.md` racine ne reçoivent rien** (ADR 0076). Les sections
vivent dans le plugin, au présent, une ancre par section neuve :

- **`moteur/07-etat-dentree-replacement-retardees.md`** gagne `#la-cible-dune-retardee` (355.5.b,
  392, schéma 1.56) sous `#un-declencheur-retarde` ;
- **`moteur/05-destinations-modes-et-retrait.md`** gagne `#le-retrait-devant-un-item-finalise`
  (383.3.b.1, 337.4, 340.4) sous `#le-retrait-rend-la-parole`.

**`database.md`** (plugin) gagne la ligne **1.56**. Le `CLAUDE.md` racine gagne une ligne à son bloc
de commandes (`--seed=17`), sans numéro de règle.

`MOTEUR_INDEX.md` est **régénéré** (`make moteur-index GAME=riftbound`), jamais édité ;
`.agent/mesures.md` aussi (`make measures-index`), `docs/adr/README.md` (`make adr-index`) et
l'index du règlement (`make rules-index GAME=riftbound`).
