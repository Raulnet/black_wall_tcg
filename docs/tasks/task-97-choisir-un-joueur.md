# Task 97 — CHOISIR UN JOUEUR (355.9.a), puis une carte de sa main RÉVÉLÉE (424.3.a)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 12 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-07, plan 13 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Trois ⚖️ CONFIRMÉS par Raulnet le 2026-09-07 (options A) ; T1 est une GRAMMAIRE minimale
(deux phrasings), schéma CardAst inchangé.** Zéro JS/CSS ; **aucun schéma Boardgame** : un joueur
choisi est un choix figé de l'item (355.15, `ChainItem::$choices`, opaque), une main révélée n'est
que de l'information temporairement connue (424.1.b) et ne se stocke pas.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `6a730a4e`, 2026-09-07)

`targeting_effect:choose:filter:no_type` — **12 cartes** « première » (11 seul obstacle + Ashe,
Focused `unl-169-219` en partagé), 11 textes distincts. Le `choose` de joueur a partout la même forme
brute : `filter: {}`, `determiner: a`, `zone: null` — rien qu'un `TargetRequirement` puisse porter,
puisqu'un joueur n'a ni classification ni zone. **Trois familles selon ce qui est fait AU joueur** :

| ce qui suit le choix | cartes | ce que la carte écrit |
|---|---|---|
| **un acte du joueur choisi** (`source: target_binding`) | Bewitching Spirit `unl-121-219` (« *They discard 1* », 422.1.a), Blade Twirler `ven-002-166` (« *They [Burn 1]* », 440), Draven `sfd-148-221`/`148a` (« *They score 1 point* », `gain_point` 194.1.c — la 428.1.a.1.b paraphrase « *gain* »), Walking Roost `unl-130-219` (« *They play a 1 [M] Bird token* », 439.4) | le joueur est **l'acteur** (411.1) |
| **sa main révélée, puis une carte** | Decree of Strength `ven-085-166` (« *choose a Mind card from it. They recycle that card* »), Mindsplitter `ogn-192-298` (« *Choose a card from it, and they discard that card* »), Sabotage `ogn-156-298` (« *Choose a non-unit card from it, and recycle that card* »), Insightful Investigator `unl-135-219` (« *You may pay 2 XP to choose a card from their hand. If you do, they discard that card and draw 1* » — citée par les 204.3.b et 383.3.b) | `reveal` de MAIN (`reveal.from:hand`, 7 nœuds au corpus, refusé aujourd'hui) puis un `choose` dont la `zone` est la main **de l'autre** |
| **le reste, nommé** | Kharox `ven-114-166` (« *They [Burn 3]. Then you may … choose a unit in their trash and play it* »), Scuttle Crab `unl-053-219` (« *You can look at their facedown cards this turn* »), Ashe `unl-169-219` (« *banish it. When they hold, return it* ») | un `play` depuis le Trash d'un AUTRE (88, propriétaire ≠ contrôleur) ; `look_at_facedown_cards` ; un déclencheur qui référence le binding d'une autre capacité |

**Deux trous de grammaire au passage** : Mindsplitter et Sabotage n'ont **aucun** nœud `discard` /
`recycle` — le second `choose` porte l'aveu `unrecordedRestriction` (2.153), la clause « *and they
discard that card* » est vue et non transcrite ; le « *non-unit* » de Sabotage n'est pas dans le
filtre. C'est la T1.

```
355.9.a.  A target is a valid choice if it meets all of the following requirements … It is a
          permanent or rune on the board, a spell or ability on the chain, a player or zone, or
          specified explicitly or implicitly as being in some other zone.
355.10.d.2 This exception does not apply to objects that are the only valid choice at the moment a
          spell or ability is placed on the chain, but which would require a choice under other
          circumstances.
424.3.a.  … A card reads "Choose an opponent and reveal your hand. That player picks a card in your
          hand…" When instructed to reveal their hand, that player reveals the cards currently in
          their hand.
424.1.b.  … does nothing else beyond become temporarily known information.
108.7.f.  The hand can be targeted as a zone, and cards there can be affected by spells and effects
          when specified.
422.1.a.  The player who is performing the action chooses which cards to send to their Trash, and
          may use Private Information to do so.
411.1.    … The player that performs the Game Action is responsible for it.
```

**Un joueur EST une cible** (355.9.a), et en Duel « *an opponent* » n'en a qu'une — la 355.10.d.2
en fait quand même un choix, que le moteur tranche déjà sans insérer de pas
(`RiftboundSessionProjection` `#deux-candidates`). Seul « *a player* » (2 cartes) pose une question à
deux réponses. **La 424.3.a couvre une main** ; c'est `revealCount()` qui ne compile que le dessus du
Main Deck.

## Mesure d'entrée (à rejouer)

Coverage sur le `main` du lancement ; `make mechanics-backlog` ; Lux/Garen identique (aucune
porteuse) ; **Renekton Draft (Sabotage ×3) / Renekton Nexus (Decree ×2)** et **Baron Do MF Things
(Mindsplitter ×3, Sabotage ×2) / Zed Champion Deck (Blade Twirler ×3)** 30 parties avant/après ;
Ashe dans quatre listes (Lux Infinite ×2, Azir, Kennen Draft).

## Ce qui existe, `fichier:ligne`

- le refus : `RiftboundEffectCompiler.php:7462` `targetTypes()` — `$types === []` →
  `TargetingEffect '{effet}:filter:no_type'` ;
- `Game/Play/TargetRequirement.php:97-159` — `cardTypeIds` non vide sous peine de `LogicException`,
  `controller`, `atBattlefield`, `atSourceLocation`, `tag`, `onChain`, `state`, `zone` (88),
  `costBound` (88) — **aucun champ ne dit « un joueur »** ;
- les énumérateurs `choice` : `RiftboundDiscardChoice` (422.1.a, SA main), `RiftboundPredictChoice`
  (436.1), `RiftboundLocationChoice` (449.1), `RiftboundModeChoice` (355.3) ;
  `RiftboundSessionProjection::choiceDetail()` `:727-745` `#detail-de-defausse` (masqué par siège) ;
- `ExecutableEffect.php:494-534` `case Reveal` (424, ne bouge rien, crie `Reveal`) ;
  `RiftboundEffectCompiler::revealCount()` `:6371-6410` — **une seule forme**, `main_deck/top` du
  contrôleur ; `fromZone` non nul → `UnsupportedField 'reveal.from:hand'` (`:6350`) ;
- `Game/Action/Discard.php` (422, une carte à la fois, main vide = ignorée), `Game/Action/Burn.php`
  (440, « *reçoit un siège* »), `CreateToken::forSeat()` (439.4) ;
- `Game/AwaitingKind.php` — neuf valeurs, **aucune ne désigne un joueur** ; `SuspensionStage` —
  huit arrêts, idem ; `GameMode::Duel1v1::playerCount() => 2`.

## Spécification — trois tranches, un commit chacune

### T1 — la grammaire (deux phrasings, schéma inchangé)

1. « *Choose a card from it, and they discard that card* » et « *Choose a non-unit card from it, and
   recycle that card* » produisent un `discard` / `recycle` sur le binding de la carte choisie
   (les nœuds existent, aucun schéma), et le « *non-unit* » entre dans le filtre (`excludes`
   cardType). `make ast-report` ; les 2 artefacts qui bougent, comptés.

### T2 — le joueur (355.9.a) et sa main (424.3.a)

2. **⚖️ n°1 — COMMENT un joueur est choisi** : **option A (recommandée)** — `TargetRequirement`
   gagne une forme **`player`** (exclusive des champs d'objet : un `cardTypeIds` avec `player` LÈVE),
   avec `controller: opponent | any` ; les candidates sont des SIÈGES ; « *an opponent* » en Duel a
   une réponse unique et **ne pose pas de question** (355.10.d.2 lue comme le moteur la lit déjà —
   le choix est enregistré dans `choices` sous `target:{stepIndex}` = `player:{seat}`, et le cri
   `chosen` de la 87 ne part PAS : un joueur n'est pas un Game Object, 383.4.a) ; « *a player* »
   (Bewitching Spirit, Blade Twirler) ouvre l'attente `target` avec une **troisième forme** de
   `detail` — `{stepIndex, source, players[{index}]}`, aucun nom fabriqué —, l'identifiant
   `player:{stepIndex}:{seat}`, la politique CPU **`first_player`** (l'adversaire d'abord : un aveu,
   jamais une stratégie, comme `first_legal_target`) ; **option B** — un dixième `AwaitingKind` :
   la stance du ⚖️ n°1 de la 83 le refuse, une source de plus n'est pas un genre de plus.
3. **⚖️ n°2 — « *They reveal their hand* »** : **option A (recommandée)** — `revealCount()` gagne
   la forme `fromZone: hand` du binding (424.3.a), le handler crie `Reveal` avec les cartes en
   participants et **ne stocke rien** (424.1.b, `#ce-quune-revelation-montre`) ; le `choose` qui suit
   a `zone: hand` **du joueur lié** (`TargetRequirement::$zone` de la 88, avec un propriétaire), ses
   candidates sont servies **au choisissant** — la main est devenue publique par la révélation
   (424.1, « *to all players* ») pour la durée de la résolution (424.1.a.3), donc **aucun masquage**
   pour ce `target`, et c'est dit ; **option B** — choisir à l'aveugle : la 424 ne le permet pas.
4. **⚖️ n°3 — l'acte DU joueur choisi** : **option A (recommandée)** — le siège d'un pas est celui
   de son `source` (411.1), déjà porté par `awaiting.seat` : « *They discard 1* » ouvre le `choice`
   422.1.a **au siège choisi** (il choisit sa carte, avec son information privée), « *They [Burn 1]* »
   passe le siège à `Burn`, « *They score 1 point* » à `gain_point`, « *They play a token* » à
   `CreateToken::forSeat()` (439.4 : il en est propriétaire — et sa destination est la 96, à
   réemployer) ; **option B** — le contrôleur agit pour eux : la 422.1.a l'interdit. **Une question
   posée à l'autre siège en pleine résolution** est la première du dépôt : `awaitedSeat()` la sert
   déjà, un test le tient, et un siège CPU `first_card_in_hand` y répond.
5. Insightful Investigator : le `cost_gated` XP (730.2) puis le `choose` dans la main révélée — la
   81 (`rescost:`) et la 64 (`xp:{n}`) sont réemployées, et le `then` en séquence (discard + draw
   par le joueur choisi) suit le point 4.

### T3 — la mesure

6. Coverage avant/après, somme close des 12 (entrantes attendues : Bewitching Spirit, Blade
   Twirler, Draven ×2, Walking Roost si la 96 est passée, Decree, Mindsplitter, Sabotage, Insightful
   Investigator ; refus nommés : Kharox `play` depuis le Trash d'un autre, Scuttle Crab
   `look_at_facedown_cards`, Ashe) ; les 7 nœuds `reveal.from:hand` recomptés ; **Renekton Draft /
   Nexus** et **Baron / Zed** avant/après ; Lux/Garen identique ; tests : Blade Twirler fait brûler le
   siège CHOISI, Mindsplitter fait défausser la carte que J'AI choisie dans SA main, Bewitching
   Spirit fait choisir à l'adversaire.
7. Documentation : ce dossier ; `.agent/routing.md` (la troisième forme de `target`, une ligne du
   tableau, avec « aucun masquage » et pourquoi) ; `.agent/moteur.md` (`#le-burn` réécrit au présent
   ; la ligne `target` du tableau des genres) ; `.agent/plateau.md` (une porte navigateur de plus
   qui n'existe pas : désigner un JOUEUR — le seul `target` sans carte) ; `make rules-index` ;
   `make measures-index`.

### Mesures de fin

Coverage avant/après, somme close 12, aucun schéma, deux paires CPU publiées telles quelles.

## Hors périmètre — nommé

- **Kharox** (« *choose a unit in their trash and play it* ») : un `play` depuis le Trash d'un
  AUTRE propriétaire — la 88 borne l'origine au contrôleur ;
- **Scuttle Crab** (`look_at_facedown_cards`) : la FacedownZone n'a aucun producteur ;
- **Ashe, Focused** : un déclencheur qui cite le binding d'une autre capacité, et un `banish` parmi
  des révélées (la 94 hors périmètre) ;
- **`choose an opponent` hors Duel** (Team, 2v2) : `GameMode` ne le monte pas ;
- tout JS/CSS (désigner un joueur n'a aucune affordance ; `.fx-target` a été écrite pour une carte).

---

<a id="mesures"></a>
## Mesures — livrée le 2026-09-07

### T1 — la grammaire (schéma CardAst inchangé)

| | avant | après |
|---|---|---|
| artefacts modifiés (bindings canonisés) | — | **2 / 1 180** (`ogn-192-298`, `ogn-156-298`) |
| `report-unresolved` | 7 lignes, toutes `effect_text` | **identique** |
| site `SequenceEffectParser::chooseObjectQualifier` | 9 cartes / 9 occ. | **9 cartes / 9 occ.** |

Le site ne bouge **pas d'un cran**, et c'est le résultat : `Mindsplitter` en sort (sa clause est
désormais représentée), `Sabotage` y entre (elle n'y était **pas** — `priceChooseObjectResidue()`
sortait avant de tarifer quand la lecture de la cible avait échoué en entier). Une perte
**silencieuse** est devenue une perte **comptée**.

**« *non-unit* » reste un AVEU, et c'est un écart au cadrage** : la parenthèse du point 1
(« `excludes` cardType ») n'est pas réalisable — `excludes` porte une `ReferenceNode`, `lacksTags`
un tag, `lacksNamedConditions` un prédicat, et `cardTypeIds` n'a **aucun jumeau négatif**. Écrire le
`choose` sans le qualificatif admettrait une carte unité là où `Sabotage` la refuse, c'est-à-dire
PLUS que la carte. Ce qui le fermerait est un `lacksCardTypeIds`, donc une version de schéma.

### T2 — le joueur (355.9.a) et le siège qui accomplit (411.1)

```
riftbound:effects:coverage
```

| | avant | après |
|---|---|---|
| jouables avec effet | 68 | **68** |
| exécutables sans effet | 370 | **375** |
| refusées | 742 | **737** |
| déclencheurs neutralisés | 4 | **4** |

| refus | avant | après |
|---|---|---|
| `targeting_effect: choose:filter:no_type` | **12** | **1** |
| `targeting_effect: optional:sequence` | 1 | **2** |
| `unsupported_field: reveal.from:hand` | 1 | **6** |

<a id="somme-close"></a>
### La somme close des DOUZE

| carte | issue |
|---|---|
| `Bewitching Spirit` unl-121-219 | **entrée** — « *choose a player. They discard 1* » |
| `Blade Twirler` ven-002-166 | **entrée** — « *choose a player. They [Burn 1]* » |
| `Draven, Audacious` sfd-148-221 / `148a` | **entrées** — « *choose an opponent. They score 1 point* » |
| `Walking Roost` unl-130-219 | **entrée** — « *They play a 1 [M] Bird token* », par `CreateToken::forSeat()` avec le siège choisi |
| `Decree of Strength` ven-085-166 | refusée, motif DÉPLACÉ → `unsupported_field: reveal.from:hand` |
| `Mindsplitter` ogn-192-298 | idem |
| `Sabotage` ogn-156-298 | idem |
| `Insightful Investigator` unl-135-219 | idem |
| `Scuttle Crab` unl-053-219 | idem |
| `Kharox` ven-114-166 | refusée, motif DÉPLACÉ → `targeting_effect: optional:sequence` |
| `Ashe, Focused` unl-169-219 | refusée, motif INCHANGÉ → `targeting_effect: choose:filter:no_type`, et c'est la **dernière** de la table : son second `choose` (« *a card revealed this way* ») est un vrai trou de grammaire, pas un joueur |

**12 = 5 entrées + 5 déplacées sur la révélation de main + 2 déplacées ailleurs.**

**Les 7 nœuds `reveal.from:hand` sont recomptés** : 7 nœuds sur 7 cartes — les six ci-dessus plus
`unl-139-219`, dont la capacité bute encore plus haut.

<a id="cpu-97"></a>
### Les remesures CPU contre CPU (30 parties, graines 1..30)

| paire | avant | après |
|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 12-18, 17 121 pas | **12-18, 17 121 pas** — identique |
| `Renekton Draft` / `Renekton Nexus` | 20-10, 16 100 pas | **20-10, 16 100 pas** — identique |
| `Baron Do Mf Things` / `Zed Champion Deck` | 0-30, 9 650 pas | **0-30, 10 800 pas** |

Les deux premières ne portent **aucune** carte entrante, et l'égalité au pas près est ce qui le
vérifie. La troisième porte `Blade Twirler` ×3 : les choix de cible passent de **184 à 437**, les
résolutions de **549 à 738**, et `burn` est résolu **204 fois** — le siège CHOISI brûle. **L'issue
ne bouge pas** (0-30 des deux côtés), ce qui est le résultat et non un défaut : une mesure CPU vs
CPU est d'abord une mesure de ce que le corpus laisse jouer.

**Aucune paire ne GÈLE.** Les trois concluent leurs 30 parties (« sans gagnant : 0 »).

<a id="ecarts-97"></a>
## Écarts au cadrage — nommés

1. **le schéma CardAst monte à 2.160** ([ADR 0058](../adr/0058-schema-cardast-2-160-le-role-du-joueur-choisi.md)).
   Le cadrage écrivait « schéma CardAst inchangé » **et** demandait un `controller: opponent | any`
   sur la forme `player`, tout en constatant que les douze `choose` de joueur ont la même forme
   brute. Les deux ne tiennent pas ensemble : sans champ, « *a player* » et « *an opponent* » sont
   le même artefact ;
2. **le « *non-unit* » de `Sabotage` reste un AVEU** au lieu d'entrer dans le filtre — voir T1 ;
3. **la politique CPU s'appelle `first_legal_target` et non `first_player`.** Un profil résout **une
   politique par GENRE d'attente** (`ResolvedSeatProfile::policyFor()`), et désigner un joueur est
   une attente `target` : une seconde politique du même genre n'aurait aucun emplacement où vivre.
   L'aveu est déplacé dans l'ORDRE de l'offre — `RiftboundTargetView::seats()` met l'adversaire en
   tête —, ce qui rend le geste identique à celui que le cadrage décrivait sans inventer un
   vocabulaire que rien ne lirait ;
4. **la famille « sa main révélée, puis une carte » n'est pas livrée** — les ⚖️ n°2 et n°3-point-5
   (`reveal.from:hand`, le `choose` dans la main de l'autre, le coût XP d'`Insightful Investigator`).
   Les cinq cartes concernées sont refusées **par leur nom** (`unsupported_field: reveal.from:hand`)
   et la T1 leur a rendu leur grammaire, donc le chantier est cadrable tel quel. Ce qu'il demande
   est ce que le ⚖️ n°2 décrit : un handler `reveal` qui lise une main liée, une `TargetZone` avec un
   propriétaire, et une attente `target` servie **au choisissant** sans masquage.

<a id="journal-97"></a>
## Journal des .agent

- `.agent/routing.md` — la TROISIÈME forme de `detail` sous `target` (`players[{index}]`), exclusive
  de `candidates`, et pourquoi rien n'y est masqué ;
- `.agent/moteur.md` — `#le-burn` réécrit au présent (le siège désigné brûle), la ligne `target` du
  tableau des genres, et la nouvelle section `#choisir-un-joueur` ;
- `.agent/plateau.md` — une porte navigateur de plus qui n'existe pas : désigner un JOUEUR, le seul
  `target` sans carte.
