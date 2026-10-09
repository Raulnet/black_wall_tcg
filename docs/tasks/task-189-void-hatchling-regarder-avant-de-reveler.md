# Task 189 — Void Hatchling : regarder avant de révéler

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 8 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-10-06**, hors plan 29 : la première des deux tasks qui mettent **SFD à zéro
refusée** (décision Raulnet, 2026-10-06 ; la seconde est la 190). Règles des plans 27 et 29
inchangées : code générique, numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée
refait au lancement, ADR 0065 tenu, zéro ligne de JS. Le refus et son coût ont été nommés par la 171
([`#sfd-laisse-ouvert`](task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md#sfd-laisse-ouvert)).

## Le fait

| Carte | Rang | Type | Refus | Détail | Listes |
|---|---|---|---|---|---|
| Void Hatchling (`sfd-018-221`) | 18 | unité, 2 Energy, 2 Might | `unsupported_ability` | `replacement:reveal` | — |

« *If you would reveal cards from a deck, look at the top card first. You may recycle it. Then
reveal those cards.* »

## La règle (369.1, 370.1.a.1, 370.1.b, 370.1.b.1, 370.2, 371.2, 372, 424.1, 424.1.a.2, 436.1, 416)

Un **Replacement Effect** (369.1, « would ») sur l'événement « ce joueur révèle des cartes d'un
deck » : l'événement est remplacé par *le même événement précédé d'un regard* (370.1.b.1) — regarder
la carte du dessus, pouvoir la recycler, **puis** révéler. Ce regard a la forme d'un Predict (436.1)
sans en porter le nom : la carte ne dit pas `[Predict]`, donc rien de ce qui écoute un Predict ne
part. Trois lectures à tenir :

- **« you »** est le contrôleur de Void Hatchling, quel que soit le **deck** révélé : « *a deck* »
  couvre le sien, son Rune Deck et celui d'un adversaire, dès lors que c'est LUI qui révèle. Une
  révélation faite par l'adversaire n'est pas remplacée. « *the top card* » se lit sur le deck d'où
  l'on révèle.
- **Le recyclage change ce qui est révélé** : la carte recyclée part sous le deck (416), et la
  révélation prend ensuite les cartes du dessus telles qu'elles sont devenues. C'est tout l'intérêt
  de la carte, et c'est ce que chaque test doit montrer.
- **Une seule fois par événement** (370.2) : une révélation de N cartes est UN événement — un
  regard, pas N. Une révélation « jusqu'à » (`revealUntil`) est-elle un événement ou une suite ? À
  établir par le texte des cartes qui l'écrivent et par la 370.2, et à nommer dans les écarts.

**Révéler une MAIN n'est pas concerné** (`revealHand`) : la carte dit « from a deck ». **Regarder**
n'est pas révéler (424.1 : présenter à *tous* les joueurs) : un lot seulement regardé (`look at the
top 3`) n'ouvre pas le remplacement, même si une carte en est ensuite révélée « from among them » —
relire ce cas contre la 424.1.a.2 et le trancher par la règle, pas par le nœud du CardAst.

## Ce qui manque : un crochet, pas une question

La question existe (l'arrêt `predict`, 136). Ce qui manque est le **point d'interception** : ce
moteur révèle depuis un deck en plusieurs endroits, relevés par la 171 —

1. `EffectExecutor::reveal()` — l'instruction `reveal` ;
2. `PlayCard::revealThePool()` — le lot regardé puis révélé de `PoolSelection` ;
3. `PlayCard::revealUntil()` — la révélation jusqu'à une condition ;
4. la rune révélée d'un Reflexive Trigger ;
5. le lot compté (`Teemo`).

**Refaire ce relevé au lancement** (`grep` de tout ce qui pose l'état Revealed sur une carte d'un
deck) : la liste est une mesure, et un site oublié ferait une carte jouable fausse. Le chemin
générique est **un seul passage obligé** — toute révélation depuis un deck traverse une même
fonction, qui demande s'il existe un remplacement applicable — plutôt que cinq appels ajoutés à la
main : c'est ce passage qui rend le sixième site, le jour où il s'écrit, couvert sans y penser.

À chaque site, la résolution doit **s'arrêter avant de révéler**, poser la question au contrôleur
(garder / recycler), puis **reprendre au même pas** sans redemander : une marque par item et par rang
de pas, sur le modèle des clefs d'item existantes (`eachseat:`, `rescost:`). Le pas est rejoué, pas
une valeur neuve de `SuspensionStage` — la stance de la 160 pour le remplacement optionnel.

## ⚖️ n°1 — deux Void Hatchlings (372, 373.1)

Deux remplacements s'appliquent au même événement : la 372 fait ordonner par le joueur concerné, et
chacun ne s'applique qu'une fois (370.2) — donc deux regards successifs, le second sur la carte
devenue celle du dessus. La 175 a écrit la 372 pour un autre événement.

- **A** : l'écrire — deux regards, dans l'ordre que la 372 donne (un seul contrôleur ici, donc
  l'ordre est sans effet observable et aucune question d'ordre n'est posée ; le nommer).
- **B** : un seul regard quel que soit le nombre de Hatchlings, écart nommé.

**A — tranché par Raulnet le 2026-10-06.**

## Ce qui existe (fichiers)

- `Game/Effect/EffectExecutor.php` (`reveal`, `revealHand`), `Game/Play/PlayCard.php`
  (`revealUntil`, `revealThePool`), `Game/Effect/PoolSelection.php` ;
- `Service/GameSetup/RiftboundPredictChoice.php` (l'arrêt `predict`, la question garder / recycler) ;
- le remplacement optionnel et le pas rejoué (160), la 372 (175), les clefs d'item (171) ;
- `RiftboundEffectCompiler` : le refus `replacement:reveal`.

## Tranches

- **T1 — le passage obligé** : toute révélation depuis un deck traverse une fonction ; aucun
  comportement ne change (mêmes artefacts, mêmes parties — Lux/Garen identique graine par graine).
- **T2 — le remplacement** : `replacement:reveal` compilé, l'arrêt, la reprise, la marque ; un test
  **par site**, chacun montrant que le recyclage change la carte révélée ; ⚖️ n°1.
- **T3 — la mesure** : couverture (SFD 2 → 1) ; aucune liste de référence ne joue la carte, donc
  les paires CPU sont **identiques attendues** — Lux Proving Grounds / Garen Proving Grounds, et
  une paire qui révèle depuis un deck (`Teemo Turbo Tempo` / `Voilbear Dragon Storm`) ; une partie
  scénarisée où un siège joue Void Hatchling puis révèle ; `make db-e2e`, `make js-e2e-full`.
- **T4 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent ; l'écran de la
  question consigné dans `plateau.md` si elle ne s'affiche pas déjà.

## Sortie attendue

−1 SFD. Un schéma probable (la marque de reprise) — un numéro, un ADR.

## Livrée

Worktree `agent-aecdce394fb6c9726` (branche `worktree-agent-aecdce394fb6c9726`), **opus-moteur**, 2026-10-06, sur
`main` `b9ddc78f`. **`Void Hatchling` entre** : SFD refusées 2 → **1** (reste `Svellsongur`, la 190), couverture
191 / 803 / 186 → **191 / 804 / 185** ([`#couverture-189`](#couverture-189)). Schéma d'état **1.78**
([ADR 0112](../adr/0112-schema-1-78-le-regard-avant-de-reveler.md)) ; CardAst inchangé (2.168). Commits `d95c273f`
(T1), `4fb5abcc` (T2), puis T3-T4.

- **T1 — le passage obligé.** Toute révélation depuis un deck traverse `RevealFromDeck::reveal()`
  (`#le-passage-oblige`) : le lot du dessus (`EffectExecutor::reveal()`, dont le lot compté de `Teemo`), la rune d'un
  Reflexive Trigger, le lot montré (`PlayCard::revealThePool()`, qui sert aussi « *until* ») et la carte révélée parmi
  un lot regardé (`PlayCard::takeRevealed()`). Aucun comportement ne change : Lux / Garen **12-18 / 21 614 / 1 284**,
  identique graine par graine.
- **T2 — le remplacement.** `LookBeforeRevealShape` lit la forme (au nœud près) ; `PrintedCharacteristics`
  `#ce-quelle-regarde-avant-de-reveler` la relit, par le même lecteur. Le passage demande la source dont le regard
  précède (`#regarder-dabord` : la première source du siège qui RÉVÈLE, non encore appliquée à ce rang) et **LÈVE**
  sur un site qui révélerait sans l'avoir demandé. Le site s'arrête AVANT de lire ses cartes, sous l'arrêt `predict`
  existant (`PlayCard` `#regarder-avant-de-reveler`) ; les marques `look:{rang}:{source}` (`looking` → `kept` /
  `recycled:{instance}`) et `look:{rang}` (`revealed`) disent à l'énumérateur, à la réponse et à la reprise que c'est
  un regard (`LookBeforeReveal` `#les-marques`, schéma 1.78). La reprise revient au MÊME site (`#apres-le-regard`).
  **⚖️ n°1 en A** : deux Hatchlings, deux regards successifs, dans l'ordre du balayage du Board — un seul contrôleur
  (« *If YOU would reveal* »), donc la 372.1 ne pose aucune question d'ordre observable.
- **T3 — la mesure** ([`#cpu-189`](#cpu-189)) : les deux paires identiques graine par graine, 0 gel ; la partie
  scénarisée est un test (`test_a_seat_plays_void_hatchling_then_reveals`).
- **T4 — la documentation** ci-dessous.

### Écarts au cadrage, nommés

1. **Le relevé des sites n'est pas celui de la 171** ([`#releve-des-sites`](#releve-des-sites)) : QUATRE fonctions
   révèlent depuis un deck. Le lot compté de `Teemo` n'est pas un site (il passe par `EffectExecutor::reveal()`),
   « *until* » non plus (il passe par `revealThePool()`) ; la carte révélée « *from among them* »
   (`PlayCard::takeRevealed()`, `Ornn`, `Double Trouble`, `Rift Herald`) en est un que la liste ne nommait pas.
2. **Regarder puis révéler « *from among them* » OUVRE le remplacement** — tranché par la règle, et non comme le
   cadrage le pressentait : la 424.1.a.2 garde la carte révélée dans sa zone, donc elle est révélée DEPUIS le Main Deck
   et l'événement qualifie (370.1). Le regard se pose à l'instruction (370.1.b, « *the qualifying instruction* »), après
   le « oui » du « *you may reveal* » et avant la désignation. Le lot préexiste à la révélation : une carte que le
   regard recycle reste « *among them* », au fond du deck — elle reste désignable, et « *the rest* » la reprend sans
   toucher la carte qu'aucun regard n'a vue (`LookBeforeReveal` `#le-lot-regarde`, rien de plus n'est stocké). Un lot
   SEULEMENT regardé (`[Predict N]`, un `look` nu) n'ouvre rien : regarder n'est pas révéler (424.1).
3. **« *Reveal until* » est UN événement** (370.2) : le moteur le crie en une fois, la carte écrit « *those cards* », et
   la 370.1.a.2 ne sépare que des actions distinctes. Un regard, puis la révélation part de la nouvelle carte du dessus.
4. **« *a deck* » : aucun site ne fait révéler le deck d'un autre** — `Blind Fury` fait révéler CHAQUE adversaire
   depuis le sien (411.1). C'est donc la source de l'adversaire qui s'applique à sa révélation, et la question lui est
   posée (`test_the_seat_that_reveals_is_the_one_that_looks`) ; ma révélation n'est jamais remplacée par sa source. Le
   Rune Deck est couvert : le regard d'un Reflexive Trigger porte sur la rune du dessus (416.1.b), le deck étant dérivé
   du pas (`LookBeforeReveal::deckOf()`).
5. **L'artefact ne dit ni « *from a deck* » ni la bonne zone** : le squelette littéral de `ReplacementAbilityParser`
   écrit l'événement `reveal` sans sujet, le regard sur le `main_deck` du `controller` et « *those cards* » comme la
   carte regardée. La forme reconnue EST la phrase (une seule carte du corpus, branche littérale), donc aucun schéma
   CardAst ne monte ; le moteur ne l'applique qu'au passage des révélations depuis un deck et lit le deck sur le pas
   (`LookBeforeRevealShape` `#ce-que-lartefact-ne-dit-pas`).
6. **La reprise n'est pas toujours un pas rejoué** : un lot montré derrière une porte (`Rek'Sai` « *you may reveal* »,
   `Void Burrower` « *you may exhaust me to reveal* ») et un lot regardé derrière son « *you may* » reprennent AU SITE —
   rejouer le rang reposerait la question de la porte, voire ferait repayer. Partout ailleurs le rang est rejoué
   (`PlayCard` `#apres-le-regard`). Aucune valeur neuve de `SuspensionStage` : c'est la marque qui distingue.
7. **Un deck vide ne demande rien** : la source est notée `kept` et la révélation ne présente rien
   (`#regarder-avant-de-reveler`). Un « *you may reveal the top card* » NU (aucune carte jouable du corpus — `Diana,
   Lunari` est refusée) ferait regarder avant la question du « *you may* » : nommé, sans occupant.
8. **Numéros du cadrage, relus au `grep -nE`** : la **370.1.b.1** est la forme « *as* » (`Undertitan`, « *the same
   event plus the game action* ») ; celle du Hatchling est la **370.1.b** (un événement remplacé par des Game Actions).
   La **371.2** (« *may apply* ») n'a pas d'occupant : le Replacement s'applique toujours, c'est le RECYCLAGE qui est
   optionnel. La **373.1** (des contrôleurs différents) n'en a pas non plus : les sources d'une même révélation ont le
   même contrôleur. La **370.1.c** (appliqué AVANT l'événement) est la règle de l'arrêt, que le cadrage ne citait pas.
9. **`Undertitan`** (« *As I'm revealed from your deck, [Add] [2]* ») reste un déclencheur INERTE
   (`GameEvent::Reveal` `#deux-oreilles-qui-nentendent-rien`) : son ordre avec le Hatchling (372) n'a pas d'occupant.
10. **Le compte de tests de la base est 4 074** (le dossier de la 180 disait 4 056, avant son rebase) ; la task en
    ajoute 12 (4 086).

<a id="mesures"></a>
## Mesures

<a id="releve-des-sites"></a>
### Le relevé d'entrée — `main` `b9ddc78f`, avant toute ligne de code

`make effects-coverage` : **191 / 803 / 186** (4 exécutables par déclencheur inerte). `var/set-coverage.php` : OGN 84 /
269 / 0, OGS 9 / 15 / 0, **SFD 45 / 240 / 2** (`Svellsongur` `copy_text:effect_text`, `Void Hatchling`
`replacement:reveal`), UNL 32 / 165 / 91, VEN 21 / 114 / 93.

**Les sites qui crient `GameEvent::Reveal`** (`grep -rn "GameEvent::Reveal" src/Plugin/Riftbound`) — huit émissions
dans huit fonctions, dont quatre depuis un deck :

| Fonction | Depuis | Cartes exécutables qui l'atteignent |
|---|---|---|
| `EffectExecutor::reveal()` | le dessus du Main Deck | `Apprentice Smith`, `Pakaa Protector`, `Ravenbloom Conservatory`, `Teemo, Strategist` |
| `EffectExecutor::createReflexiveBranch()` | le dessus du Rune Deck | `Twisted Fate, Gambler` |
| `PlayCard::revealThePool()` (lot montré, et « *until* ») | le dessus d'un Main Deck | `Rek'Sai, Swarm Queen`, `Void Rush`, `Void Burrower`, `Blind Fury`, `Dazzling Aurora` |
| `PlayCard::takeRevealed()` | parmi les cartes regardées du Main Deck | `Ornn, Blacksmith`, `Double Trouble`, `Rift Herald` |
| `EffectExecutor::revealHand()` | une main (424.3.a) | hors périmètre — pas un deck |
| `PlayCard` (421.4 au play), `ReturnToHand`, `Cleanup` | une carte face cachée (421.4) | hors périmètre — pas un deck |

<a id="couverture-189"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avec effet | sans effet | refusées |
|---|---|---|---|
| avant (`b9ddc78f`) | 191 | 803 | 186 |
| après | 191 | **804** | **185** |

| Set | avant | après |
|---|---|---|
| OGN | 84 / 269 / 0 | 84 / 269 / 0 |
| OGS | 9 / 15 / 0 | 9 / 15 / 0 |
| SFD | 45 / 240 / 2 | **45 / 241 / 1** |
| UNL | 32 / 165 / 91 | 32 / 165 / 91 |
| VEN | 21 / 114 / 93 | 21 / 114 / 93 |

Comparaison carte à carte des deux `var/set-coverage.json` : **une seule carte change**, `Void Hatchling` (sans effet —
une passive). Aucun autre refus ne change de nom. CardAst : aucune grammaire touchée, aucun artefact ne change.

<a id="cpu-189"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Avant » rejoué sur le code de `b9ddc78f` (`git checkout b9ddc78f -- src`, `cache:clear --no-debug`), « après » sur
`4fb5abcc`. Aucune liste de référence ne joue `Void Hatchling` : **identique attendu**.

| Paire | avant (V / D, pas, cartes jouées) | après | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — identique graine par graine |
| Teemo Turbo Tempo / Voilbear Dragon Storm | 4-26, 19 742, 1 333 | **4-26, 19 742, 1 333** | aucune — identique graine par graine (6 `reveal`, 6 `recycle`) |

Lux / Garen sur le code de T1 (`d95c273f`) : **12-18, 21 614, 1 284**, identique graine par graine — le passage obligé
ne change rien. **0 gel sur 150 parties** (30/30 terminées partout).

**La partie scénarisée** est un test du dossier (`test_a_seat_plays_void_hatchling_then_reveals`) : le siège JOUE
`Void Hatchling` depuis sa main (2 Energy, 337.2), puis la capacité d'`Apprentice Smith` révèle — le regard est posé,
le gear du dessus recyclé, l'unité révélée à sa place puis recyclée. Les douze tests de
`VoidHatchlingLookBeforeRevealTest` couvrent un site chacun et montrent que le recyclage change la carte révélée.

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md` — `#le-replacement-dun-reveal`
  réécrit au présent (le refus de la 164 est levé) ;
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.78** de la table des versions
  ([ADR 0112](../adr/0112-schema-1-78-le-regard-avant-de-reveler.md)), et « *La dernière est la 1.78* » ;
- `src/Plugin/Riftbound/.agent/plateau.md` — **rien** : le regard est servi par l'arrêt `predict` existant (une carte
  et « garder »), que l'écran affiche déjà ; zéro ligne de JS ;
- `src/Plugin/Riftbound/.agent/MOTEUR_INDEX.md`, `docs/adr/README.md`, `.agent/mesures.md` et `docs/rules-citations.md`
  régénérés ; `.agent/*.md` racine (`@`-importés) : **rien**.
