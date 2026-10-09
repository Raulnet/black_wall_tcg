# Task 72 — trois handlers : `gain_point` (194.1.c), `reveal` (424), `counter` (425)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 20 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-05, CINQUIÈME task du plan 7 (après la 71) — affectée à OPUS** (`opus-moteur`,
effort medium). Trois tranches **indépendantes, de la plus petite à la plus grande**, chacune
livrable et mesurée seule. **Le ⚖️ de règle sur `counter` est CONFIRMÉ par Raulnet le 2026-09-05 : `card_played` est émis à la RÉSOLUTION pour les sorts (419.4.a), mesuré seul avant le handler.** Zéro JS/CSS.

## Le fait

Trois effets « sans handler » retiennent chacun une poignée de cartes à leur seul motif
(`unsupported_effect` : `gain_point ×6`, `reveal ×7`, `counter ×7`), et le corpus en porte bien
plus loin dans la phrase (25, 33 et 11 nœuds) : chaque handler écrit fait aussi **changer de
motif** des cartes refusées plus profond, ce que la somme close publie.

```
194.1.c. [Players can gain points via] Spells, Triggered Abilities and Activated Abilities that
         instruct them to gain one or more points.
424.1.   Revealing is the act of presenting a card to all players from a zone that one or more
         players do not have access to the information of.  424.1.a.2 Cards remain in the zone…
424.1.b. Unless otherwise described, Revealed cards do nothing else beyond become temporarily
         known information to all players.
425.1.   Countering is the act of negating the execution, activation, or otherwise playing of a
         card or ability by a player.  425.1.a … cleared from the chain.  425.1.a.1 … placed in the trash.
425.1.b. A card that is Countered is not considered to have been played for abilities that
         trigger on cards being played.
419.4.a. Any such triggered abilities trigger when the act of playing the card has been
         completed by the resolution of the card.
```

## Mesure d'entrée (à rejouer)

Coverage 39 / 215 / 926, inert 7 ; listes 120 / 132 ; `unsupported_effect` 84 ; `game:measure`
Lux/Garen 24-6, 12 645 pas.

## Ce qui existe, `fichier:ligne`

- **le patron d'un effet**, mesuré sur `gain_xp` (task-61) : `Service/GameSetup/
  RiftboundEffectCompiler`, `Game/Effect/ExecutableEffect` (`GainXp :357`, `Predict :381`),
  `Game/Effect/EffectExecutor` (`:405-440`, le `match` exhaustif), et côté grammaire
  `EffectWrapperParser`, `EffectVerbMap`, `ActionEffectParser` — **déjà écrits** pour les trois :
  les nœuds existent ;
- `src/Plugin/Riftbound/Game/Player.php:127-131` `addPoints()` (docblock : « *Rule 468: Gain a
  Point through a Score* » — à élargir à la 194.1.c), ses trois appelants (`ScoreHolds.php:70`,
  `BurnOut.php:77`, `CombatProcess.php:692`) ; la 194.2 (gagner au Cleanup) est écrite (472) ;
- `src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php:221` `Reveal` (« *aucun handler* »),
  `:175` `Chosen` ; `GameEvent.php:122` `CardPlayed` ;
- `src/Plugin/Riftbound/Game/Play/PlayCard.php:253-259` — **`card_played` est émis à la POSE**, et
  le commentaire le revendique (« *un sort contré aura bel et bien été joué* ») — **c'est faux au
  règlement** : la 419.4.a fait déclencher à la **résolution**, et la 425.1.b dit qu'un sort contré
  n'a **pas** été joué pour ces capacités. Le défaut est latent tant que rien ne contre ;
  `:1476-1500` `leavesChain()` — le site **unique** de sortie de Chain (Trash, ou Bannissement
  pour un Flow, 829.1.b.1) ;
- `src/Plugin/Riftbound/Game/Play/TargetRequirement.php:96-100` — `cardTypeIds`, `controller`,
  `atBattlefield`, `atSourceLocation`, `tag` : **aucun axe « sur la Chain »** ; `RiftboundTargetChoice::
  legalFor()` n'énumère que le Board ; la 355.9.c : un sort ne peut pas se cibler lui-même ;
- `.agent/moteur.md` : `reaction` (309.1.a) s'ouvre sur un sort finalisé qui *lingers* (359.3.c),
  et la politique CPU est `pass_always` dans **tous** les profils (`RiftboundSeatPolicyResolver::
  profile()`) — **aucun siège CPU ne contrera jamais** ;
- `EffectDictionary.json` : les trois entrées (`gain_point` : « *Increase a player's Point Total* »,
  aliases `score(s|d)` ; `reveal` : `amount`, `zone` ; `counter` : cible `card|ability`).

## Spécification — trois tranches, un commit chacune

### T1 — `gain_point` (194.1.c)

1. `ExecutableEffect::GainPoint` + bras + compilateur : `amount` constant (tous les nœuds du corpus
   sont à 1 — écrire pour N) ; **qui gagne** se lit sur `source` : `{role: controller}` et `null`
   → le contrôleur (« *you score* ») ; `{role: event_param, eventParam: player}` → le joueur que
   l'événement nomme ; `{role: target_binding}` → un **joueur désigné** (« *choose an opponent.
   They score* », Draven) — en Duel l'opposant est unique, donc la 355.10.d.2 tranche sans
   demander ; l'écrire pour ce cas, refuser nommément un binding qui n'est pas un joueur.
2. `Player::addPoints()` garde son plancher, son docblock cite la 194.1.c à côté de la 468. La
   victoire reste constatée au Cleanup (194.2, 472) — **rien de neuf**, un test le prouve : un
   point gagné en Main Phase qui atteint le Victory Score fait gagner au Cleanup suivant, pas avant.
3. Coverage : `gain_point` 6 → N, cartes entrantes, motifs suivants ; `game:measure` sur une
   paire dont une liste porte un « *score 1 point* » (balayer les 36).

### T2 — `reveal` (424)

4. `ExecutableEffect::Reveal` + bras + compilateur : « *Reveal N cards from the top of your Main
   Deck* » — les cartes **restent où elles sont** (424.1.a.2), l'effet **lie** les cartes révélées
   au `bindingId` du nœud (`reveal_target_1`) pour les instructions suivantes (« *…draw it* »,
   « *for each card with [Hidden]* »), et **rien d'autre** (424.1.b). Le patron du lien est celui du
   `predict` (436.1) : le dessus du deck relu en ordre de regard, jamais stocké.
5. **`reveal` passe d'`UnemittedEvent` à `GameEvent`** (`card_revealed`, avec les instances et le
   siège) — mesurer combien d'écoutantes existent ; si zéro, le `case` bouge quand même : un fait
   qui a lieu s'émet, c'est la doctrine d'`EventProducer`.
6. **Ce qu'un humain en voit** : rien dans `projection` — un état temporaire pendant une
   résolution, comme les cartes prédites (`src/Plugin/Riftbound/.agent/plateau.md#predire-au-navigateur`). **Le journal
   le porte** : `session_decisions.detail` de la résolution liste les instances révélées, sans quoi
   le fait serait muet. Remontée au design nommée dans `.agent/plateau.md`, pas de JS.
7. Coverage : `reveal` 7 → N ; publier pour chaque carte le motif suivant — la plupart enchaînent
   un `draw` conditionnel sur le révélé (« *You may reveal a gear from among them and draw it* »),
   ce qui est un `choice` sur des cartes liées : **si `draw` sait lire un binding, elles entrent,
   sinon le dire**.

### T3 — `counter` (425), et la 419.4.a

8. **⚖️ n°1 — `card_played` est émis à la POSE, et la règle dit la RÉSOLUTION.
   Recommandation : déplacer l'émission à la résolution, pour les SORTS seulement**, avant le
   handler — et **mesurer ce déplacement seul** (Lux/Garen graine par graine, Lux Infinite/Zed) :
   un permanent résout dès sa finalisation (337.2), donc rien ne bouge pour les unités ; un sort
   voit ses écoutantes « *when you play a card* » se déclencher **après** sa résolution au lieu
   d'avant. C'est ce que la 419.4.a écrit, et le commentaire de `PlayCard.php:253` est à
   réécrire au présent. Écarté : garder l'émission et marquer l'item contré pour que les
   écoutantes l'ignorent — une seconde vérité sur « joué », et un chemin que la 419.4.b
   (« *Finalized* ») ne décrit pas.
9. **La cible est un item de la Chain** : `TargetRequirement` gagne un axe **`onChain`** (un
   sort Finalized sur la Chain, jamais la source elle-même — 355.9.c, ni une capacité pour les
   cartes qui disent « *spell* ») ; `RiftboundTargetChoice::legalFor()` énumère `chain.items[]` ;
   `awaiting.detail` `target` sert les candidates avec `location: chain` — le vocabulaire existe
   (`.agent/routing.md`, `chain` sans index). **Aucun schéma** : un item de la Chain est déjà décrit.
10. `ExecutableEffect::Counter` + bras + compilateur : l'item ciblé quitte la Chain par
    **`leavesChain()`** — le site unique : Trash (425.1.a.1), ou **Bannissement s'il avait été joué
    pour son Flow** (829.1.b.1 : « *not instructed by its own execution* » — un contre est exactement
    ça) ; ses coûts ne sont pas rendus (425.1.c) ; ses cibles et choix sont oubliés avec lui ;
    la 425.1.b est vraie **par le point 8** (rien n'a été émis). Un item Pending ne se contre pas
    (il n'est pas encore un Chain Item finalisé : 425.1 vise ce qui est sur la Chain) ; une
    **capacité** ciblée par « *counter an ability* » (deux nœuds `ability`) : écrire si le filtre le
    dit, sinon nommer.
11. **Qui contre** : personne côté CPU (`pass_always`), donc l'occupant est le **chemin HTTP** — un
    test fonctionnel : un sort finalisé de l'adversaire, un siège humain avec `[Reaction]`
    « *Counter a spell* » en main, `play:` → `target:` → résolution → l'item est parti, le sort
    contré est au Trash, **aucune** de ses écoutantes `card_played` n'a déclenché ; et un
    scénario `app:e2e:stage` (`contre-offert`) qui produit cet état, pour la vue qui viendra.
12. Coverage : `counter` 7 → N ; **les sept sont des `[Reaction]`** (vérifier) — elles entrent dans
    la liste « une unité sur le Board » ou dans une **troisième** liste (« un sort sur la Chain ») :
    la task le mesure et le dit.

### Mesures de fin

Par tranche : coverage avant/après (somme close par effet : `6 = …`, `7 = …`, `7 = …`), listes de
corpus, `GameEvent` (+1 `card_revealed`, et `card_played` **déplacé** : le dire dans le tableau),
**zéro schéma** (à vérifier pour T3 : l'axe `onChain` est un fait de compilation, pas de payload),
`game:measure` Lux/Garen graine par graine à **chaque** tranche, le point 8 mesuré **avant** le
point 10. `make test`/`test-suites-check`/`stan`/`cs`/`rules-check`/`db-e2e`. Documentation : ce
dossier ; `.agent/moteur.md` (le tableau des `kind` : `target` gagne une source « un sort sur la
Chain » ; « Ce que la Chain attend » : 425 écrite ; les déclenchements : 419.4.a) ; `.agent/
routing.md` (`target` : candidates `location: chain`) ; `.agent/plateau.md` (le révélé, remontée) ;
`.agent/database.md` (`session_decisions.detail` : les instances révélées) ; `EffectDictionary`
si une entrée bouge ; `make measures-index`.

## Hors périmètre — nommé

Une politique CPU qui **réagit** (contrer, ou jouer un `[Reaction]` quelconque) — le mur suivant
après la 69, à cadrer sur une mesure ; le rendu d'un révélé et d'un contre (JS) ; « *counter an
ability* » si le filtre ne le dit pas ; les `reveal` depuis la **main** d'un adversaire (`ogn-156`,
`ogn-192` : une zone privée d'en face, un `choice` masqué — la forme de la 422.1.a côté adverse,
à cadrer seule) ; `Chosen` (`unemitted_event: chosen ×10`) qui est un événement voisin et pas un
handler ; tout JS/CSS.


## Mesures

**Livrée le 2026-09-05.** Toutes les mesures ci-dessous sont rejouables : `make effects-coverage`,
et `riftbound:game:measure` avec les paires et `--runs=30` nommés (graines 1..30, `deck_plan` des
deux côtés). L'avant a été pris en ramenant `src/` et `tests/` à `1e95c03a`, la base et les
artefacts inchangés.

<a id="mesures"></a>

### La mesure d'entrée du cadrage était PÉRIMÉE, et la vraie est ici

Le dossier annonçait « *coverage 39 / 215 / 926, inert 7 ; `unsupported_effect` 84* ». Rejouée sur
`1e95c03a` — c'est-à-dire après les tasks 68 à 71 —, elle vaut **40 / 221 / 919, inert 1**, et
`unsupported_effect` **74**. Les trois sommes closes ci-dessous partent de ce relevé-là.

### Couverture des effets, tranche par tranche

| | jouables | exécutables | refusées | inertes | `unsupported_effect` |
|---|---|---|---|---|---|
| entrée (`1e95c03a`) | 40 | 221 | 919 | 1 | 74 |
| après T1 (`gain_point`) | 40 | **225** | **915** | 1 | **68** |
| après T2 (`reveal`) | 40 | 225 | 915 | 1 | **61** |

**Somme close de `gain_point` — 6 = 4 + 2.** Quatre cartes deviennent exécutables
(`ogn-066-298` / `ogn-066a-298` *Ahri, Alluring* ; `ven-046-166` / `ven-046a-166` *Nasus,
Ascended*), deux passent au motif suivant `unsupported_ability` (`sfd-088-221` / `sfd-088a-221`
*Renata Glasc, Mastermind*, retenue par « *Use my abilities only while I'm at a battlefield* »).
`unsupported_ability` monte de 310 à 312, ce qui est l'autre bord du même compte.

**Somme close de `reveal` — 7 = 3 + 4, et ZÉRO entrante.** Trois cartes tombent sur
`unsupported_field` (`reveal.from:hand` ×1, `reveal.target:zone` ×2) et quatre sur
`unsupported_node` (`conditional:matches_filter` ×3, `optional:play` +1). `unsupported_field` monte
de 21 à 24 et `unsupported_node` de 260 à 264.

### Les nœuds du corpus, par forme

| effet | nœuds | cartes | formes acceptées |
|---|---|---|---|
| `gain_point` | 25 | 23 | **23** — `{role: controller}` (16) et `source` absent (7) |
| `reveal` | 33 | 33 | **15** — `exactly N` du dessus du `main_deck` du contrôleur |
| `counter` | 11 | 11 | **6** — « *Counter a spell.* » nu |

Les refus de `reveal`, un par un : 8 `fromAmong: reveal_target_1` (choisir parmi le révélé),
7 `fromZone: hand` d'un adversaire, 1 `rune_deck`, 1 deck adverse, 1 `reference: predicted_card`.
Ceux de `gain_point` : 2 `target_binding` (Draven), 1 `event_param` (`The Arena's Greatest`).

### `GameEvent` — un émetteur de plus, et un compte corrigé

`reveal` (424) quitte `UnemittedEvent` pour `GameEvent`, le **lendemain** d'`unit_stunned` et pour
la même raison : le handler fait exister le fait. **Il ne referme AUCUNE carte**, ce qui est
l'inverse exact de `stun` — ses deux écoutantes (`sfd-018-221`, une `replacement` ; `sfd-175-221`,
qui écoute depuis le **Main Deck**) butent ailleurs, donc le compte des déclencheurs neutralisés
reste à **1** (`card_seen_while_looking`).

**Un compte de docblock était faux d'un** : `GameEvent` annonçait « vingt-quatre émetteurs » quand
`grep -c '^    case '` en rendait **vingt-trois** — la correction de la task-70 avait compté
`unit_stunned` des deux côtés. `reveal` fait réellement le vingt-quatrième.

<a id="cpu-72"></a>

### `game:measure` — 30 parties, graines 1..30, `deck_plan` des deux côtés

| Paire | avant | après | pas |
|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 24-6 | **24-6** | 12 645 → 12 645 |
| Orn Power Nexus 9 Seals / Garen Proving Grounds | 0-30 | **4-26** | 8 094 → 9 344 |

La première ne bouge d'aucune graine sur les trois tranches — aucune de ses deux listes ne porte
de `gain_point`, de `reveal` ni de `counter` compilable, et c'est ce qui en fait le témoin.

La seconde est la paire que le cadrage demandait de trouver (« *une liste qui porte un « score
1 point » — balayer les 36* ») : `Orn Power Nexus 9 Seals` joue trois `Ahri, Alluring`. Le handler
la rend jouable, donc la partie diverge dès qu'elle entre — **`gain_point` résolu 9 fois**,
résolutions 63 → 208, choix de cible 0 → 19, et un `attach` qui apparaît 133 fois parce que la
suite des coups n'est plus la même. Quatre victoires là où la liste en perdait trente.

<a id="t3-verifiee-sur-l-hote"></a>

### ⚠️ LA TRANCHE 3 EST VÉRIFIÉE SUR L'HÔTE ET PAS DANS LE CONTENEUR — la machine a lâché

**Fait daté du 2026-09-05, publié tel quel plutôt que tu.** Le démon Docker de la machine
d'implémentation était annoncé dégradé ; il a cessé de répondre **entièrement** pendant la
tranche 3, après l'arrêt d'une mesure qui ne terminait pas — `docker run --rm alpine true` lui-même
ne rend plus la main, donc **aucun `make …` n'a pu tourner à partir de ce point**. Une heure plus
tard, la charge de la machine dépassait **200** et tout processus touchant le disque partait en
état **D** : c'est ce qui a fini par emporter la dernière mesure de couverture. **La cause est
la MÉMOIRE** — l'ordonnanceur de tâches a tué treize commandes de fond d'affilée en annonçant
« *the system is running low on memory* », 1 Go libre sur 30 —, donc ce n'est pas le dépôt qui a
lâché mais la machine sous elle.

Ce qui a été rejoué l'a donc été **sur l'hôte** (PHP 8.5.4 au lieu du 8.4.25 du conteneur, sans
`pdo_pgsql`). Le `CLAUDE.md` racine prévient qu'un passage sur l'hôte est un rouge permanent qui
masquerait un vrai : le seul garde honnête est l'**écart**, pris des deux côtés du même commit.

| Contrôle | Avant (T2) | Après (T3) | Verdict |
|---|---|---|---|
| PHPUnit, hôte | 2 508 tests, **478 erreurs, 3 échecs** | 2 510 tests, **478 erreurs, 3 échecs** | **aucun rouge de plus** — les 478 sont des `could not find driver` |
| PHPStan, hôte | **44** trouvailles | **44** | **aucune de plus** (le conteneur en rend 0 : la baseline est gelée sous PHP 8.4) |
| `php-cs-fixer fix`, hôte | — | 4 fichiers corrigés puis **0** | vert |
| somme des suites, hôte | — | 1 657 + 235 + 499 + 119 = **2 510** | l'égalité que `test-suites-check` demande |
| `make rules-check`, hôte | — | les cinq gardes, 95 tests | vert |

<a id="le-conteneur-a-repondu"></a>

**ET LE CONTENEUR A FINI PAR RÉPONDRE — 2026-09-05, après reboot.** La pile a été remontée et
`make db-test` rejoué ; la suite complète rend **2 510 tests, 47 318 assertions, 3 ÉCHECS**, c'est-à-dire
exactement les trois que l'hôte comptait parmi ses 478 erreurs de pilote sans pouvoir les distinguer.
**Aucun rouge de plus** : l'écart hôte/conteneur du tableau ci-dessus tenait, et ce qu'il ne pouvait
pas dire est *lesquels* des 478 étaient de vrais rouges. Les trois sont des **tests écrits sur
l'hôte et jamais exécutés**, jamais un défaut du moteur — le détail est `#les-trois-rouges`.

| Contrôle, conteneur | Après correction |
|---|---|
| `make test` | **2 510 tests, 47 351 assertions, OK** (3 PHPUnit Notices préexistantes) |
| `make test-suites-check` | 1 657 + 235 + 499 + 119 = **2 510 = 2 510**, vert |
| `make stan` | **0 trouvaille** |
| `make cs` | **0 fichier corrigé** sur 839 |

<a id="les-trois-rouges"></a>

### Les trois rouges du conteneur — deux tests qui contredisaient une doctrine, un qui mesurait la tranche

**1 et 2 — `GameSessionCounterTest`, la même cause.** Les deux attendaient un pas `target` après
la pose de `Wind Wall`, et le second envoyait ensuite un `target:…` que la 338.1 refusait
(`action_not_offered`, « *not a legal action while a Chain is resolving* »). **Le moteur avait
raison** : le contre vise « *a spell* », le seul candidat est le sort d'en face — la 355.9.c
interdit à un objet de la Chain de se viser lui-même — et « *une question à réponse unique ne se
pose pas* » (`.agent/moteur.md`). `RiftboundTargetChoice::resolveObviousChoices()` `#une-reponse`
pose donc le choix **sans insérer de pas**.

**La 355.10.d.2 ne dit pas le contraire, et c'est le point à ne pas reperdre** : elle dit que la
cible RESTE une cible — « *"Kill a unit at a battlefield" always targets a unit, even if that unit
is the only unit currently at a battlefield* » —, jamais qu'il faille la demander. Le test le
vérifie donc là où le fait vit : le choix est **consigné** sur l'item (`chain.items[].choices`,
355.15), et il désigne le sort adverse. **Aucune ligne de `src/` n'a bougé.**

Le plateau à **deux** candidates, qui aurait fait poser la question pour de bon, a été écarté
nommément : il ferait résoudre un second sort à côté du contre, et « la main n'a pas grossi de
deux » cesserait de vouloir dire ce que la 425.1.a lui fait dire.

**3 — `unl-131-219` A CHANGÉ DE COUCHE, et c'est une conséquence MESURABLE de ces tranches.**
`GameSessionPlaySpellTest` prouve la couche `not_executable` sur une carte que le moteur ne sait pas
exécuter, et son témoin était `Abandon` — « *il contre, et il Predict* ». Les deux ont désormais un
exécuteur : la 436 depuis la task-61, la **425 depuis la tranche 3**. Elle compile donc en entier et
n'est plus refusée qu'en `no_legal_choice`, faute de sort à contrer sur une Chain vide (355.8).

Le témoin est remplacé par **`Catalyst of Aeons` (ogn-138-298)**, 4 Energy et aucun Power — donc
payable par le même plateau —, dont « *Channel 2 runes exhausted. If you couldn't channel 2 runes
this way, draw 1.* » compile en un nœud **`shortfall`** que le compilateur refuse
(`unsupported_node`). Elle ne **cible rien**, donc elle ne peut jamais glisser vers
`no_legal_choice` comme `Abandon` l'a fait : le seul chemin par lequel elle changerait de couche est
un exécuteur pour `shortfall`.

**Les six tests unitaires de la tranche 3 PASSENT** — `CounterTest` (4), le `counter` du
compilateur (1) et le sort qui ne crie rien à sa pose (1). **Les deux tests HTTP de
`GameSessionCounterTest` n'avaient JAMAIS été exécutés** : ils demandent la base, donc ils comptaient
parmi les 478 erreurs de pilote. C'est l'occupant même de la 425 — aucun siège CPU ne contre — et il
a été joué depuis, dans le conteneur (`#le-conteneur-a-repondu`).

**À rejouer dans le conteneur avant tout merge** :

```
make test                  # dont tests/Api/GameSessionCounterTest.php, écrit et jamais exécuté
make test-suites-check
make stan
make cs
make effects-coverage
make db-e2e
php bin/console riftbound:game:measure --deck1="Lux Proving Grounds" --deck2="Garen Proving Grounds" --runs=30
```

**Les cinq premières l'ont été** (`#le-conteneur-a-repondu`) ; `make effects-coverage` rend les
mêmes 42 / 225 / 913 / 1 que le relevé de la tranche 3, plus le détail par motif qui manquait
(`#la-somme-close-de-counter`). **`make db-e2e` et la remesure CPU restent à jouer.**

**Trois choses du cadrage n'ont PAS été produites**, et elles le sont ici plutôt que tues :

- le **scénario `contre-offert`** d'`app:e2e:stage` (point 11). Un scénario ne **fabrique** aucun
  état — c'est une suite de gestes qu'une partie réelle produit —, donc l'écrire demande de lire
  l'offre à chaque pas contre une base, ce qu'aucune commande ne pouvait plus faire ;
- la **remesure `Lux Infinite 1 / Zed`** du point 8. Elle a été lancée et **n'a pas terminé en
  quarante minutes** là où `Lux / Garen` prend 111 s — c'est la mesure qu'il a fallu interrompre, et
  l'interruption est ce qui a achevé le démon. Le déplacement de `card_played` est donc mesuré sur
  **une** paire et non deux ; celle-là ne bouge d'aucune graine ;
- la **somme close par motif** de `counter`. Le relevé global de la tranche 3 a bien été pris (voir
  ci-dessous) ; la seconde exécution, celle qui aurait détaillé les motifs, n'a jamais rendu la
  main. **Elle a été prise depuis, dans le conteneur** — `#la-somme-close-de-counter`.

### Couverture après la tranche 3 — le global, sans le détail par motif

| | jouables | exécutables | refusées | inertes |
|---|---|---|---|---|
| entrée (`1e95c03a`) | 40 | 221 | 919 | 1 |
| après T1 (`gain_point`) | 40 | 225 | 915 | 1 |
| après T2 (`reveal`) | 40 | 225 | 915 | 1 |
| après T3 (`counter`) | **42** | 225 | **913** | 1 |

**DEUX cartes deviennent jouables avec effet**, et c'est le premier mouvement de cette colonne des
trois tranches : `gain_point` et `reveal` n'avaient déplacé que des cartes *exécutables sans effet*.
La 425 est le seul des trois handlers dont l'effet soit celui d'un **sort** — les 11 nœuds `counter`
du corpus vivent tous dans un `spell_effect`, jamais dans une capacité.

<a id="la-somme-close-de-counter"></a>

### La somme close de `counter` — 11 nœuds, 11 cartes, et les 9 qui tombent plus profond

Relevé dans le conteneur le 2026-09-05, une carte par nœud (aucune n'en porte deux) :

| Carte | Motif restant |
|---|---|
| `Wind Wall` (ogn-064-298) | **jouable** |
| `Abandon` (unl-131-219) | **jouable** — et c'est ce qui l'a fait quitter `GameSessionPlaySpellTest` (`#les-trois-rouges`) |
| `Defy` (ogn-045-298), `Not So Fast` (sfd-045-221), `Riposte` (sfd-206-221), `Repulse` (unl-106-219), `Rebuttal` (ven-152-166) | `targeting_effect` — dont `counter:filter:includesAbilities ×2` : elles contrent « *a spell or ability* », et la Chain porte les deux |
| `Flurry of Feathers` (unl-044-219), `Lilting Lullaby` (unl-190-219), `Crumbling Sands` (ven-039-166) | `unsupported_node` |
| `Hard Bargain` (sfd-136-221) | `unsupported_ability` |

**Aucune ne tombe sur `counter` lui-même** : le handler de la 425 n'est le motif d'aucun refus
restant, ce qui est la seule chose que cette somme avait à dire.

## Journal des .agent

- **`.agent/moteur.md`** — le tableau des `kind` : `target` gagne une source (« un sort sur la
  Chain », 355.9.a.2) ; la 419.4.a rejoint les déclenchements ; `reveal` quitte la table des
  événements non émis.
- **`.agent/routing.md`** — `awaiting.detail` d'une cible peut servir `location: chain`, avec le
  vocabulaire fermé que `ZoneId` portait déjà.
- **`.agent/plateau.md`** — une remontée de plus : ce qu'une révélation montre n'a **aucun pixel**,
  et rien dans `projection` ne la porte.
- **`.agent/database.md`** — inchangé, et l'écart est nommé ci-dessous.

## Écarts au cadrage — nommés

1. **La mesure d'entrée du cadrage était périmée** (39/215/926 contre 40/221/919 rejoué). Les
   sommes closes partent du relevé rejoué.
2. **`gain_point` refuse deux des quatre `source`** là où le point 1 demandait d'écrire le
   `target_binding` de Draven. Le motif est une **donnée absente** : le nœud `choose` auquel le
   binding renvoie porte un `filter` **VIDE** — « *opponent* » n'est écrit nulle part dans
   l'artefact —, donc « la chose choisie est un joueur » ne se déduit que du silence. La carte est
   de toute façon refusée plus tôt, sur le `choose:filter:no_type` que la couverture compte déjà.
   L'`event_param` demande une charge utile d'événement qu'`EmittedEvent` ne porte pas, le même
   manque que `direction: from`.
3. **Le `bindingId` d'un `reveal` n'est pas stocké** (point 4 du cadrage). Aucun lecteur ne
   l'attendrait : `draw` (413) ne prend pas de cible, et les 8 nœuds qui relisent
   `reveal_target_1` sont refusés sur leur propre forme (`fromAmong`). Le point 7 posait la
   question dans ces termes — « *si `draw` sait lire un binding, elles entrent, sinon le dire* » —
   et la réponse mesurée est **non**.
4. **L'événement s'appelle `reveal` et non `card_revealed`** (point 5). `EventDictionary.json` et
   les artefacts le nomment `reveal` ; un second identifiant aurait été un mot que le vocabulaire
   fermé ne porte pas, et `UnemittedEventTest` — qui exige que les événements écoutés se
   répartissent sans reste entre les deux enums — l'aurait refusé.
5. **La tranche 3 est vérifiée sur l'HÔTE et pas dans le conteneur**, et trois choses du cadrage
   n'y ont pas été produites — le détail est `#t3-verifiee-sur-l-hote`.
6. **Les instances révélées ne sont PAS journalisées** (point 6). Une résolution est une **tâche du
   moteur** et pas une décision : `.agent/database.md` écrit qu'une tâche imposée par les règles
   n'a pas de ligne dans `session_decisions` — « *personne n'a choisi, `alternatives` serait vide
   et `controller` mentirait* ». Le fait reste observable par `game:measure` (colonne « effet
   résolu »), qui est la même façon dont `predict` se lit.
