# Task 79 — `burn` (440) : le handler, l'événement, et le Burn Out qu'il déclenche

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 19 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-05, PREMIÈRE task du plan 9 (après la 76) — affectée à OPUS** (`opus-moteur`,
effort medium, en worktree, un seul agent, une commande à la fois). **Deux ⚖️ avec recommandation,
un troisième tranché par la règle.** Zéro JS/CSS ; **aucun schéma** attendu (rien n'est stocké :
les cartes changent de zone, et la zone est déjà sérialisée).

**⚖️ CONFIRMÉS par Raulnet le 2026-09-06 (les recommandations, option A partout où une option est nommée).** Chaîne validée : 74 → 75 → 76 → 79 → 80 → 81 → 82, chacune lancée au merge de la précédente, un seul agent à la fois.

## Le fait

`burn` est « sans handler » — le dictionnaire le sépare de `burn_out` depuis le premier jour, et
depuis la task-78 `Minefield` en dépend : **6 cartes** sont refusées sur ce seul motif
(`unsupported_effect: burn`, 3 au plafond), **9 nœuds** au corpus, et `event:burn` est un
`no_producer` de `UnemittedEvent` (440). Le backlog le range en tête des « petits » chantiers :
c'est le seul handler du plan 9 qui ferme une carte que ce dépôt a **décidé** de lire autrement
(ADR 0047).

| carte | ce qu'elle écrit | ce qui la refuse aujourd'hui |
|---|---|---|
| `Kennen, Storm of Shuriken` (ven-113-166) | « *When you play me, [Burn 2]* » | `burn` |
| `Shadow Temple` (ven-165-166) | « *When you hold here, [Burn 3]* » | `burn` |
| `Death Mark` (ven-144-166) | « *[Burn 3]. Play a 0 [M] Shadow Clone unit token* » | `burn` (puis `create_token:no_corpus_card`) |
| `Minefield` (sfd-212-221) | « *put the top 2 cards … into your trash* » → `burn 2` (task-78) | `burn` |
| `Endless Riches` (ven-022-166) | « *banish your hand and trash, then [Burn 7]* » | `banish` d'abord |
| `Forgotten Relic` (ven-108-166) | « *[Burn 1]. When you burn a **unit** this way, … +[M] equal to the burned card's Might* » | `burn`, puis un **look-back** sur la carte brûlée |
| `Blade Twirler` (ven-002-166) | « *choose a player. **They** [Burn 1]* » | `filters` (ordinal, task-75), puis `burn` avec un **sujet choisi** |
| `Shadow Order Disciple` (ven-095-166) | « *you may [Burn 1] to give me +1 [M]* » | `cost_gated` — un Burn comme **COÛT** (task-81) |

```
440.     Burn
440.1.   Burning is the act of moving cards from the top of a player's Main Deck to their trash.
440.1.a. "When you burn" abilities or other Triggered Abilities that trigger on burning are
         executed after burning has occurred.
440.2.   This action is formatted as "Burn X."   440.2.a. X is the number of cards to be Burned.
440.3.   Burning is a Limited Action.  440.3.a. … only when directed to by game effects or costs.
440.4.   When Burning is part of an effect, then a player must Burn as many cards as possible. If
         instructed to burn more cards than they have in their main deck, they burn that many
         cards, burn out and then burn the rest. See rule 431. Burn Out.
431.1.b. If a player must put one or more cards from their Main Deck in any other zone, such as
         the Trash, in excess of the number of cards in their deck they will do so as much as
         possible, perform this action, and then complete the remaining number required.
431.2.   To Burn Out … (a) performs as much as possible ; (b) Recycles their trash into their
         Main Deck ; (c) chooses an opponent to gain 1 point ; (d) completes the remainder.
```

**La subtilité est la 440.4 lue avec la 431.2.b**, et il faut l'écrire avant le handler : un
« *Burn 3* » sur un deck de 2 cartes brûle 2, **Burn Out** — donc **recycle le trash dans le Main
Deck, y compris les 2 cartes qu'on vient de brûler** —, donne un point, puis brûle la 3ᵉ depuis le
deck reconstitué. `BurnOut::forPlayer()` (431.2) existe et fait exactement (b) et (c) ; ce que
`Burn` ajoute est (a) et (d) autour de lui, dans l'ordre du règlement.

## Mesure d'entrée (à rejouer)

Coverage **46 / 228 / 906** (main `e57ca3c8`, après la 78 — **rejouer après la 76**, quatre tasks
auront bougé les chiffres) ; `make mechanics-backlog` : les lignes `unsupported_effect:burn`,
`effect:burn`, `event:burn` ; **9 nœuds `burn`** au corpus par `amount` (1, 2, 3, 7) et par
position (effet, coût) ; aucune écoutante de `burn` sauf `Forgotten Relic` (« *this way* », un
look-back) ; `game:measure` Lux/Garen (référence) ; **une paire qui porte `Kennen, Storm of
Shuriken` ou `Shadow Temple`** — `Kennen Draft` et `Kennen Miracle Yt` existent au corpus, à vérifier
par `grep`.

## Ce qui existe, `fichier:ligne`

- `src/Plugin/Riftbound/Game/Action/BurnOut.php:33-80` — `forPlayer(Boardgame, int)` : 431.2.b
  (le trash part au Main Deck par `Recycle::toMainDeck()`, flux `burn_out`), 431.2.c (un point à
  l'adversaire — en Duel, « *chooses an opponent* » n'a qu'une réponse), 431.3.c.1 (la victoire
  immédiate, « *la seule règle qui gagne sans Cleanup* ») ; **le modèle et le collaborateur** ;
- `src/Plugin/Riftbound/Game/Action/Draw.php`, `TurnDraw.php` — la 431.1.a écrite pour la pioche :
  « *draw as many as possible, burn out, draw the rest* » — **la forme exacte de la 440.4** avec
  `Draw` remplacé par « au Trash » ;
- `src/Plugin/Riftbound/Game/Action/Recycle.php:66` `toMainDeck()` ; `ZoneTransfer.php:70` `into()`
  — déplacer une carte dans une zone, l'écrivain unique ; `Discard.php` — une carte de la main au
  Trash, ce que Burn fait depuis le Main Deck ;
- `src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php:171-177` `Burn` (`no_producer`, 440) ;
  `GameEvent.php` — 26 cas, `EmittedEvent(event, seatIndex, sourceInstanceId,
  participantInstanceIds)` : les cartes brûlées sont des **participants** ;
- `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php` — le `match` exhaustif et les six sites
  qu'un effet traverse (task-70 § « Ce qui existe ») ; `ExecutableEffect` ; `RiftboundEffectCompiler`
  — `burn {amount}` sans cible (« *takes an amount and no target* », `EffectVerbMap:110`) ;
- `src/Plugin/Riftbound/Ast/Grammar/EffectVerbMap.php:105-121` ; `CostClauseParser.php:363`
  (`[Burn 1]` comme coût — task-81) ;
- `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json` `burn` (« *Move X cards from the
  top of a player's Main Deck to their trash. Distinct from Burn Out.* ») ;
- `docs/adr/0047-la-definition-lemporte-sur-la-forme.md` — pourquoi Minefield est ici.

## Spécification — trois tranches, un commit chacune

### T1 — l'action `Burn` (440.1, 440.4) et son Burn Out

1. `Game/Action/Burn.php` — `perform(Boardgame, int $seatIndex, int $amount): array` : prend les
   `amount` cartes du **dessus** du Main Deck du siège (108.2.a, l'ordre de regard) et les pose au
   Trash (`ZoneTransfer::into()`), une par une, dans l'ordre ; rend les instances brûlées. **⚖️ n°1 —
   le Burn Out au milieu (440.4 + 431.2)** : **option A (recommandée)** — la forme de `Draw` mot
   pour mot : brûler ce qui reste, `BurnOut::forPlayer()`, brûler le reste depuis le deck
   reconstitué (qui contient les cartes qu'on vient de brûler, 431.2.b : le règlement le veut ainsi
   et l'exemple de la 431.2.d le confirme pour la pioche) ; un deck vide **et** un trash vide
   (431.3) refont un Burn Out par carte restante — le plafond de boucle est `amount`, jamais
   infini ; **option B** — refuser un Burn qui dépasse le deck : refusée, la 440.4 dit « *must* ».
   Test : Burn 3 sur un deck de 2 → 2 au Trash, Burn Out (trash → deck, +1 point adverse), 1 de
   plus au Trash, et le Trash final porte exactement 1 carte.
2. **Tranché par la règle — QUI brûle** : « *When **you** play me, [Burn 2]* » brûle le **contrôleur
   de la capacité** (le siège de la résolution, 411) ; « *They [Burn 1]* » (Blade Twirler) brûle un
   **joueur choisi** — une désignation de joueur (`choose a player`) qui n'a aucun énumérateur
   aujourd'hui : **hors périmètre, nommé**, la carte reste refusée au-dessus (ordinal, task-75).
3. `ExecutableEffect::Burn` + le bras du `match` + le compilateur (`burn` avec `amount` constant ;
   un `amount` non constant refusé par son nom `burn:amount:{kind}`) ; `EffectStep::
   assertCoherent()` : un `burn` **sans** montant est refusé. Coverage : `burn` 6 → N, somme close
   **6 = entrées + motifs suivants** (Death Mark → `create_token:no_corpus_card:Shadow Clone`,
   Endless Riches → `banish`, Forgotten Relic → le look-back).

### T2 — l'événement `burn` (440.1.a) et ce qu'il porte

4. **`burn` passe d'`UnemittedEvent` à `GameEvent`**, crié **après** que toutes les cartes ont bougé
   (440.1.a « *after burning has occurred* ») — **un cri par Burn, pas par carte** : « *When you
   burn* » se lit sur l'acte, et `Forgotten Relic` dit « *When you burn a unit **this way*** », donc
   les cartes brûlées voyagent en `participantInstanceIds`, le siège responsable en `seatIndex`.
   `UnemittedEventTest` reste fermé sur les artefacts (le `case` change de côté). **⚖️ n°2 — un
   Burn Out au milieu crie-t-il un seul `burn` ou deux ?** **Option A (recommandée)** : un seul,
   avec tous les participants — la 440.4 décrit **un** acte de Burn interrompu par un Burn Out,
   pas deux Burns ; **option B** : un par segment — refusée, elle ferait partir deux fois une
   écoutante pour une seule instruction.
5. `Forgotten Relic` : « *When you burn a unit this way* » est un déclenchement sur `burn` **filtré
   par le type d'un participant** (`filters[]: matches_filter` sur `event_param`, la famille de la
   task-80) **et** un look-back sur la Might de la carte brûlée (359.3.e.13, au Trash à l'instant du
   fait — `GameEvent::looksBack()` est le précédent). **Ne pas la forcer** : dire sur quel motif elle
   tombe après T2, et si c'est la 80 qui la fermera.
6. **Le Burn Out crié par `Burn` n'est pas un événement de plus** : `burn_out` n'est écouté par
   aucune carte (`effect:burn_out` 0 nœud, aucun `event:burn_out`) — ne pas l'inventer.

### T3 — la mesure

7. Lux/Garen graine par graine (attendu : identique — dire si une liste porte un Burn) ; la paire
   Kennen : combien de `burn` résolus, combien de cartes brûlées, **combien de Burn Out déclenchés
   par un Burn** (le chiffre de la task — un deck de 40 qui brûle 2 par Kennen joué se vide en
   combien de tours ?), et si une partie se termine par la 431.3.c.1 sur un Burn. Publier tel quel.
8. Documentation : ce dossier ; `.agent/moteur.md` (§ « Ce que l'OFFRE porte » — `burn` écrit ;
   `GameEvent` +1 ; le compte des neutralisés : `event:burn` sort de `UnemittedEvent`) ;
   `EffectDictionary.json` (la description cite la 440.4 si elle ne le fait pas) ;
   `docs/rules-citations.md` ; `make measures-index`.

### Mesures de fin

Coverage avant/après, somme close 6, `GameEvent` **27**, `UnemittedEvent` **−1**, listes de corpus,
`make test` / `test-suites-check` / `stan` / `cs` / `rules-check`, `make db-e2e`, `make
mechanics-backlog` (les trois lignes `burn` bougent, `place_in_zone` ne bouge pas).

## Hors périmètre — nommé

- **« *choose a player. They burn* »** (Blade Twirler) — une désignation de JOUEUR, un énumérateur
  qui n'existe pour aucun effet ;
- **`[Burn N]` comme COÛT** (Shadow Order Disciple, `cost_gated` avec `burn`) — task-81, où le
  handler de cette task devient un moyen de paiement ;
- **le look-back de `Forgotten Relic`** ;
- `Endless Riches` (« *banish your hand and trash* », `banish` sans handler) ;
- tout JS/CSS.

## Mesures

<a id="mesures"></a>
**Livrée le 2026-09-06** (branche `worktree-agent-a2ea830f546a08f0b`, trois commits), sur `main`
à `bb1b9296` (task-76 mergée). Toutes les valeurs ci-dessous ont été **rejouées** dans le
conteneur ; les chiffres d'entrée que le cadrage annonçait (`46 / 228 / 906`) dataient de la
task-78, et l'écart est publié tel quel.

### Couverture des effets (`make effects-coverage`)

| | jouables avec effet | exécutables sans effet | refusées |
|---|---|---|---|
| annoncé par le cadrage (après la 78) | 46 | 228 | 906 |
| **mesuré à l'entrée** (après la 76) | **46** | **238** | **896** |
| après T1 (le handler) | 46 | **240** | **894** |
| après T2 (l'événement) | 46 | 240 | 894 |

**T2 ne déplace AUCUN chiffre**, et c'est le résultat de la tranche : `burn` était un `NoProducer`
qui ne neutralisait **aucune** capacité — les « déclencheurs neutralisés » valent **1**
(`card_seen_while_looking`) avant comme après. Sa seule écoutante du corpus, `Forgotten Relic`
(ven-108-166), est une capacité **retardée** que rien ne compile.

<a id="somme-close-6"></a>
### La somme close des 6 cartes qui butaient sur `unsupported_effect: burn`

| carte | où elle tombe après T1 |
|---|---|
| `Minefield` (sfd-212-221) | **n'est plus refusée** — elle compile son `burn 2` |
| `Shadow Temple` (ven-165-166) | **n'est plus refusée** — elle compile son `burn 3` |
| `Kennen, Storm of Shuriken` (ven-113-166) | `unsupported_keyword:grant_keyword:flow` |
| `Kennen, Storm of Shuriken` (ven-113a-166) | `unsupported_keyword:grant_keyword:flow` |
| `Death Mark` (ven-144-166) | `unsupported_node:create_token:no_corpus_card:Shadow Clone` |
| `Forgotten Relic` (ven-108-166) | `unsupported_node:delayed_ability` |

**6 = 2 + 2 + 2**, et les colonnes le confirment : `unsupported_effect` 46 → 40 (−6),
`unsupported_keyword` 25 → 27 (+2), `unsupported_node` 267 → 269 (+2), refusées 896 → 894 (−2).

**`Forgotten Relic` ne se ferme PAS avec la task-80**, et le cadrage demandait de le dire : son
« *when you burn a unit **this way*** » est une capacité **retardée** (aucun handler, le premier
refus), qui porte **ensuite** un `filters: matches_filter` sur `event_param: card` (la famille de
la 80), et **enfin** un look-back sur la Might de la carte brûlée (359.3.e.13). Trois travaux,
dans cet ordre, et le premier n'est pas celui de la 80.

### Backlog des mécaniques (`make mechanics-backlog GAME=riftbound`)

| ligne | avant | après |
|---|---|---|
| `unsupported_effect:burn` | 6 cartes / 4 première / 2 seule | **la ligne a disparu** |
| `effect:burn` | 9 nœuds au corpus, 6 / 4 / 2 | **la ligne a disparu** |
| `event:burn` | `no_producer`, règle 440 | **la ligne a disparu** |
| `effect:burn_out` | 0 nœud, 0 / 0 / 0 | inchangée (0 nœud, elle reste) |
| `unsupported_node:cost_gated:optional:burn` | 1 / 1 / 0 | inchangée — c'est la task-81 |
| `unsupported_effect:place_in_zone` | 2 / 2 / 3 | **inchangée**, comme le cadrage le demandait |

<a id="cpu-79"></a>
### Remesure CPU contre CPU (`riftbound:game:measure`, 30 parties, graines 1..30)

**Paire de référence — `Lux Proving Grounds / Garen Proving Grounds`, IDENTIQUE graine par
graine** : 24-6, 12 645 pas, 23,7 demi-tours (σ 4,9), 30/30 terminées, mêmes effets résolus
(`deal_damage` 96, `draw` 185, `kill` 51, `modifier:might:increase:this_turn` 19), et la même suite
de 30 longueurs. Aucune des deux listes ne porte de Burn.

**Paire qui BRÛLE — `Zed Champion Deck / Endless Jinx`** (la première porte `Shadow Temple` en
Battlefield, la seconde `Minefield`) :

| | avant | après |
|---|---|---|
| Victoires | 16 / 14 | **17 / 13** |
| Pas au total | 11 603 | 11 650 |
| Demi-tours (min/max/moy/σ) | 17 / 48 / 24,2 / σ 6,7 | 17 / 46 / **23,7** / σ 6,6 |
| Résolutions | 465 | **501** |
| `burn` résolus | — | **30** |
| Terminées | 30/30 | 30/30 |

**Les trente Burn sont trente `Shadow Temple`** (« *When you hold here, [Burn 3]* », 469.2 émettant
`held`), et **aucun `Minefield`** : mesuré sur les snapshots, les 30 transferts deck → trash sont
tous de taille **3**. **90 cartes brûlées** en 30 parties, soit 3 par partie — le deck de 40 perd
donc 7,5 % de sa hauteur sur une partie de ~24 demi-tours, ce qui n'est pas assez pour le vider.

**UN Burn Out déclenché par un Burn sur 30 parties** (session 109, rang 616), et il ne finit rien :
il porte le siège adverse à **7** points, un de moins que le Victory Score, et la partie est ensuite
**gagnée par le siège qui brûlait**. **Aucune partie ne se termine par la 431.3.c.1 sur un Burn** ;
les 30 se concluent par les points de la 469, et le compteur « Burn Out » de la commande reste à
**0** — il ne compte que ceux d'une **pioche** (`detail.burnOuts`), ce qu'il faut lire avant d'en
conclure qu'aucun n'a eu lieu.

**Écart nommé** : « combien de Burn Out un Burn a déclenchés » n'est **pas** lisible dans le journal
d'une partie — le `detail` d'une résolution porte les identifiants d'effet exécutés, jamais ce que
chacun a produit —, donc le chiffre ci-dessus a été dérivé des **snapshots** (un pas où le deck
grandit, le trash se vide et l'adversaire gagne un point). Ce qui le rendrait direct est un champ de
plus dans `detail`, c'est-à-dire une seconde structure à tenir d'accord : non écrit.

## Journal des .agent

- **`.agent/moteur.md`** — § « Ce que l'OFFRE porte » gagne `#le-burn` (la 440 écrite, la 440.4 et
  son Burn Out, la borne naturelle de la boucle, le cri par acte, « qui brûle ») ; le paragraphe des
  **déclencheurs neutralisés** est réécrit : **deux** handlers ont laissé le compteur à 1, et `burn`
  est le premier `NoProducer` levé **sans qu'un seul chiffre de la couverture bouge**.
- **`EffectDictionary.json`** — la description de `burn` cite désormais la **440.4** et son renvoi à
  la 431, ce qu'elle ne faisait pas.
- **Aucun schéma ne monte** : rien n'est stocké, les cartes changent de zone et la zone était déjà
  sérialisée. `Boardgame::SCHEMA_VERSION` reste **1.36**.
