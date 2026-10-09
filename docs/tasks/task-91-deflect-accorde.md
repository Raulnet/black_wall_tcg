# Task 91 — `[Deflect]` ACCORDÉ (809) : une sixième famille de mot-clef, et un surcoût qui relit le plateau

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 4 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-07, plan 12 (la première) — affectée à OPUS** (`opus-moteur`, effort medium,
en worktree, un seul agent, une commande à la fois). **Trois ⚖️ CONFIRMÉS par Raulnet le 2026-09-07 (options A).** Zéro JS/CSS.
**Un schéma monte** (⚖️ n°1) : une valeur de plus dans `activeEffects[].keyword`, la stance des
ADR 0023 et 0033.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `9273c87d`)

`unsupported_keyword:grant_keyword:deflect` — **11 cartes** (10 seul obstacle), 9 textes distincts.
Toutes ACCORDENT `[Deflect]` par une **passive** relue, jamais par un effet posé « this turn » :

| forme | cartes | ce que la carte écrit |
|---|---|---|
| passive amie, conditionnée au lieu | Allay, Eager Admirer `unl-041-219` | « *While I'm at a battlefield, your **other** units here have [Deflect]* » — `condition: is_at_battlefield(self)`, cible `each unit friendly is_at_my_battlefield excludes: self` |
| passive amie, inconditionnelle | Petricite Monument `sfd-104-221` (gear `[Temporary]`) | « *Friendly units have [Deflect]* » |
| passive amie, filtrée `is_buffed` | Spirit's Refuge `ogn-063-298` | « *Friendly buffed units have [Deflect] **if they didn't already*** » |
| `self` sous `[Level N]` (824) | Master Yi, Tempered `unl-113-219`/`113a` ; Mosstomper `unl-047-219` | « *[Level 6] I have [Deflect] and [Ganking]* » ; « *[Level 3] I have +1 [M] and [Deflect]* » |
| `self` sous `[Empowered]` (828) | Renekton, Brute `ven-092-166`/`092a`/`ven-177-166` ; Serene Ascetic `ven-030-166` | « *[Empowered] I have [Deflect] and [Ganking]* » ; « *[Empowered] I have [Deflect] and [Shield 3]* » |

Le nœud est partout le même : `static`, `modifier.operation: grant_keyword`, `grantedKeywordId:
"deflect"`, en séquence avec un second `grant_keyword` (`ganking`, `shield`) ou un `increase might`
déjà compilés. **Aucune valeur autre que 1** au corpus (809.1.b.3, « *If X is omitted, it is presumed
to be 1* ») — la 809.2, elle, SOMME les valeurs de plusieurs sources.

```
809.1.   Deflect is a Passive Ability keyword.
809.1.b. It is formatted as "Deflect [X]". 809.1.b.2 The X is referred to as the Deflect Value.
         809.1.b.3 If X is omitted, it is presumed to be 1.
809.1.c. It is functionally short for "Spells and abilities an opponent controls that target [me/this]
         cost an amount of Power equal to [Deflect Value] more to play as an additional cost for each
         time they choose [me/this]."
809.1.d. It is an effect that imposes a Mandatory Additional Cost on Spells and Abilities that choose
         the Game Object that has this ability.
809.2.   If a Game Object has Deflect, or has been granted Deflect, and is granted Deflect by an
         additional source, the Deflect Value of all granted Deflect keywords is summed.
809.3.   Deflect, and whether or not a Game Object has Deflect, is a characteristic of the permanent
         and may be checked or referenced by other Game Effects.
477.2.a. This layer deals with non-Copy effects that grant, remove, or replace the abilities or rules
         text of Game Objects. Keywords …
```

**Deux moitiés, et c'est la seconde qui coûte.** `[Deflect]` n'est dans AUCUNE des cinq familles de
`GrantableKeywords`, et `AdditionalCost.php` `#pourquoi-pas-grantable` dit pourquoi : la 809 ne
modifie pas ce qu'un objet FAIT sur le plateau, elle impose un coût additionnel au moment du ciblage
(356.2, 809.1.d). Mais la 809.2 (« *has been granted* ») et la 809.3 (« *a characteristic* ») en font
bien une caractéristique accordable de la couche 477.2 ; ce qui la distingue de `[Ganking]` est son
**lecteur** — le Total Cost et non le résolveur de Might. Et ce lecteur lit aujourd'hui la carte
**IMPRIMÉE** : `RiftboundDeflectCost::valueOf()` appelle `RiftboundEffectCompiler::deflectValueOf(cardId)`
qui relit l'artefact CardAst. Un Deflect accordé serait invisible même une fois accordé.

## Mesure d'entrée (à rejouer)

Coverage sur le `main` du lancement ; `make mechanics-backlog` : la ligne ci-dessus et, pour chaque
carte, le **second** obstacle (la sonde jetable de la 52) — le relevé en nomme deux à VÉRIFIER plutôt
qu'à croire : que `ganking` en second pas de séquence serait encore refusé (il est accordable depuis
le schéma 1.20, donc probablement faux), et que `[Temporary]` bloquerait Petricite Monument (synthétisé
par la task-57, donc probablement faux). `game:measure` Lux/Garen (référence du moment) — aucune des
11 n'y est ; **Vex Champion Deck** (Allay ×2, Mosstomper ×2), **Shen Champion Deck** (Serene Ascetic
×2), **Renekton Draft / Renekton Nexus** (Renekton, Brute en Champion) sont les listes qui peuvent
bouger : mesurer Vex contre Shen, 30 parties, avant/après.

## Ce qui existe, `fichier:ligne`

- `Game/Layers/GrantableKeywords.php:63-69` — `FAMILIES = [MightKeyword, MoveKeyword, PlayKeyword,
  AssignmentKeyword, TriggeredKeyword]` ; `deflect` dans aucune ;
- `Game/Layers/KeywordsResolver.php:91-107` `has()` (imprimé → `activeEffectsOn()` →
  `grantedByAContinuousAbility()`), `:177-209` Level 824.1.c puis Empowered 828 — ne prend que
  `MoveKeyword|PlayKeyword|TriggeredKeyword` ;
- `Game/Layers/LayersResolver.php:462-476` `continuousGrants()` = `friendlyGrants()` (363) +
  `levelGrants()` (824) + `empoweredGrants()` (828) ;
- `Service/GameSetup/RiftboundDeflectCost.php:86-95` `valueOf()` → `RiftboundEffectCompiler.php:
  1105-1125` `deflectValueOf(cardId)` — **la carte imprimée**, docblock `:1097-1099` « *la Deflect
  accordée n'est pas lue et ne peut pas l'être* » ;
- `Game/Play/AdditionalCost.php:64-76` `#pourquoi-pas-grantable` ;
- le refus : `RiftboundEffectCompiler.php:5666-5671` `abilityModifier()`, `GrantableKeywords::tryFrom()
  ?? throw UnsupportedKeyword 'grant_keyword:'.$granted` ;
- `Boardgame::SCHEMA_VERSION` `1.38` au relevé (la 90 prend `1.39`) ; ADR 0033 (1.20, Ganking accordé —
  « une valeur de plus dans un champ existant fait monter la version »).

## Spécification — trois tranches, un commit chacune

### T1 — la famille (809.3, 477.2)

1. **⚖️ n°1 — OÙ vit un Deflect accordé** : **option A (recommandée)** — une **sixième famille**
   de `GrantableKeywords`, `AdditionalCostKeyword` (une seule valeur, `deflect`), portant sa **valeur**
   (809.1.b) dans `ActiveEffect::$amount` quand elle est posée par un effet et dans le nœud de grant
   quand elle est relue ; `activeEffects[].keyword` PEUT désormais porter `deflect`, donc **schéma
   1.40** (ADR à écrire, corps mot pour mot) — même si aucune carte du corpus ne le pose « this turn »
   aujourd'hui : « *une version dit ce qu'un payload peut PORTER* » ; **option B** — un vocabulaire à
   part, hors `GrantableKeywords`, relu par les seules passives, sans schéma : deux façons de dire
   « mot-clef accordé », et la première carte « *give a unit [Deflect] this turn* » demanderait de
   tout refaire.
2. **`KeywordsResolver` gagne `deflectValueOf(CardInstance): int`** — imprimé (809.1.b.3 : 1 si
   omis) **plus** chaque source accordée, **SOMMÉS** (809.2), par les trois lecteurs continus
   existants (363 amis, 824 Level, 828 Empowered) et par `activeEffectsOn()`. Il ne relance **pas** le
   point fixe de la 476 : Deflect n'entre dans aucune Might.
3. **⚖️ n°3 — « *if they didn't already* » (Spirit's Refuge)** : **option A (recommandée)** — lu
   comme écrit : la source n'accorde rien à une unité qui a DÉJÀ Deflect (imprimé ou accordé par une
   AUTRE source) à l'instant de la lecture, donc sa valeur ne s'ajoute pas (c'est une exception
   explicite à la 809.2, écrite sur la carte, 002 Golden Rule) — un `FriendlyGrant` avec une
   condition `lacks_keyword: deflect` évaluée sur la **cible** et jamais sur la source, relue et
   jamais stockée ; **option B** — ignorer la clause et sommer : offrirait un surcoût de 2 que la
   carte refuse. **Cycle à nommer** : deux Spirit's Refuge s'excluent-elles ? Non — la condition lit
   les autres sources SAUF celles de même forme conditionnelle, sinon le point fixe oscille ; un
   test le tient.
4. Le second pas des séquences (`ganking`, `shield`, `increase might`) compile déjà — **mesurer**, ne
   pas réécrire.

### T2 — le lecteur (809.1.c, 809.1.d)

5. **⚖️ n°2 — QUI chiffre le surcoût** : **option A (recommandée)** — `RiftboundDeflectCost::valueOf()`
   lit la valeur **RÉSOLUE** de la candidate par `KeywordsResolver::deflectValueOf()` quand la cible
   est un objet du Board, et garde la lecture imprimée pour ce qui n'y est pas (un item de la Chain,
   355.9.a.2 — une carte sur la Chain n'a ni couche ni accord) ; `deflectValueOf(cardId)` du
   compilateur devient le lecteur de l'**imprimé** que le résolveur appelle, jamais un second
   chiffrage (`#jamais-deux-listes`) ; **option B** — deux lecteurs (imprimé ici, accordé là) sommés
   par l'appelant : deux endroits pour un nombre, et l'offre et le paiement pourraient diverger.
6. Les trois lecteurs du Total Cost (`src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md#le-total-cost` — l'offre, le paiement, l'attente
   `pay`) voient le même nombre par construction : ils passent tous par `CostResolver::totalFor()`,
   qui passe par `RiftboundDeflectCost`. **Le surcoût est payé « each time they choose »** (809.1.c) :
   un Deflect accordé entre le choix et le paiement — une source qui meurt ou arrive — fait bouger
   le prix, la 358.2 le permet, et c'est la stance de `CostModifier` `#derive-jamais-stocke`.
7. **`chosen` (task-87) ne change rien ici** : le cri part à la finalisation, le surcoût est chiffré
   à l'étape 3 (356.2), avant.

### T3 — la mesure

8. Coverage avant/après, somme close des 11 (entrantes / refus suivant, nommé) ; `GameEvent`
   inchangé ; **Vex Champion Deck / Shen Champion Deck** 30 parties avant/après (les deux listes
   jouent une porteuse) et Lux/Garen (doit rester identique graine par graine : aucune porteuse) ;
   un test sur plateau monté à la main : Allay à un Battlefield, un sort adverse qui vise son voisin
   paie une rune de plus, et ne la paie plus quand Allay est à la Base ; deux sources → 2 (809.2).
9. Documentation : ce dossier ; `.agent/database.md` (la ligne 1.40 du tableau des schémas, une
   phrase) ; l'ADR ; `.agent/moteur.md` (les « sept sources » du résolveur de couches deviennent huit,
   une phrase au présent) ; `docs/rules-citations.md` (`make rules-index`) ; `make measures-index`.

### Mesures de fin

Coverage avant/après, somme close 11 = entrantes + refus suivants nommés, schéma 1.40 avec son ADR,
Vex/Shen et Lux/Garen publiés tels quels.

## Hors périmètre — nommé

- **un Deflect posé par un EFFET « this turn »** — zéro occupant au corpus ; la famille le rend
  portable (⚖️ n°1) sans qu'aucun handler ne le pose ;
- **`[Deflect X]` avec X > 1 imprimé** (Kayle, Justified : « *[Deflect 3]* » sous « *Empowered three
  times* », `be_empowered_again` — task-93 hors périmètre, un compteur d'Empowered) ;
- **la 809.1.c.1** (« *any Domain* ») est déjà écrite (`anyPower`, `.agent/routing.md`) ;
- **Master Yi, Tempered** si `[Hunt 2]` ou un second pas bute — nommé, pas contourné ;
- tout JS/CSS.

---

## Mesures

**Base** : `main` `5a8107ec` (plan 11 clos, schéma Boardgame 1.39, CardAst 2.158). Mesure d'entrée
rejouée telle quelle — `riftbound:effects:coverage` **58 / 328 / 794**, `game:measure` Lux/Garen
**21-9, 14 919 pas** (graines 1..30).

### La couverture

| | avant | après |
|---|---|---|
| `riftbound:effects:coverage` | 58 / 328 / 794 | **58 / 339 / 783** |
| dont exécutables par un déclencheur INERTE | 1 | **4** |
| `grant_keyword:deflect` au backlog | 11 cartes (10 au plafond) | **la ligne a disparu** |
| `choice:mode:1:…:grant_keyword:deflect` | 2 cartes | **la ligne a disparu** |
| `PLAYABLE` (plateau vide) | 169 | **177** |
| `PLAYABLE_WITH_A_UNIT_ON_THE_BOARD` | 187 | **195** |
| l'ÉCART entre les deux (355.8) | 18 | **18** |

**+11 cartes exécutables et −11 refusées, et c'est la somme close** : 9 des 10 au plafond de la
ligne, plus les 2 `Jayce, Hammer in Hand` de la ligne `choice:mode:1`. Les 8 qui entrent aussi dans
la liste **jouable depuis la main** sont `Allay`, `Petricite Monument`, `Master Yi` ×2,
`Renekton, Brute` ×3 et `Serene Ascetic` ; `Mosstomper` et les deux Jayce entrent dans la colonne
« exécutable » sans être offertes (leur coût demande un Power d'un autre domaine que le balayage).

**La MONTÉE de 1 à 4 déclencheurs inertes est une conséquence à lire, pas un progrès** : les trois
tirages de `Renekton, Brute` écoutent `might_changed`, un événement sans émetteur, et leur carte
était refusée **au-dessus** jusqu'ici. Elles atteignent désormais leur déclenchement et tombent sur
le cas 1 de `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action` (vacuité). Le compteur remontera à 1 le jour où
`might_changed` sera crié — et les trois redeviendront refusées.

### La somme close des 20 nœuds `grant_keyword: deflect` du corpus

Le relevé du cadrage comptait **11** cartes sur la ligne du backlog ; les artefacts en portent
**20**, les neuf autres étant refusées **au-dessus** avant comme après. Chacune a été mesurée :

| Carte | Après |
|---|---|
| `unl-041-219` Allay, Eager Admirer | **entrée** |
| `sfd-104-221` Petricite Monument | **entrée** |
| `unl-047-219` Mosstomper | **entrée** |
| `unl-113-219` / `unl-113a-219` Master Yi, Tempered | **entrées** |
| `ven-092-166` / `ven-092a-166` / `ven-177-166` Renekton, Brute | **entrées** |
| `ven-030-166` Serene Ascetic | **entrée** |
| `ven-088-166` / `ven-088a-166` Jayce, Hammer in Hand | **entrées** (ligne `choice:mode:1`) |
| `sfd-071-221`, `ven-134-166`, `ven-185-166` | **entrées** — elles n'étaient pas au plafond de la ligne |
| `ogn-063-298` Spirit's Refuge | refusée `static:target:filter:namedConditions:is_buffed` |
| `ogn-232-298` | refusée `static:condition:named:is_mighty` |
| `ven-001-166`, `ven-050-166` | refusées `activated:cost_modifier` |
| `ven-061-166` | refusée `modifier:operation:ignore_keyword` |
| `ven-158-166` | refusée `static:operation:ignore_keyword` |

### Les DEUX affirmations du relevé, mesurées et FAUSSES toutes les deux

Le cadrage nommait deux « seconds obstacles » **à vérifier plutôt qu'à croire**, et aucun des deux
n'existe :

- **« `ganking` en second pas de séquence serait encore refusé »** — faux. `Master Yi, Tempered`
  écrit « *[Level 6] I have [Deflect] and [Ganking]* » et **entre** : `[Ganking]` est accordable
  depuis le schéma 1.20 (task-28), donc le second pas compilait déjà et seul le premier bloquait ;
- **« `[Temporary]` bloquerait `Petricite Monument` »** — faux. Le mot-clef est une famille depuis
  la task-57 (`TriggeredKeyword`), la carte **entre**, et son gear temporaire accorde bien
  `[Deflect]` à toutes les unités amies.

### Le ⚖️ n°3, tranché par la MESURE plutôt que par du code

`Spirit's Refuge` écrit « *Friendly buffed units have [Deflect] **if they didn't already*** », et
l'option A demandait une condition `lacks_keyword: deflect` lue sur la **cible**. **Rien n'a été
écrit**, et la mesure dit pourquoi — deux fois :

- **la grammaire n'enregistre nulle part la clause** : l'artefact `ogn-063-298` ne porte qu'un
  `grant_keyword` nu, sans `_unparsedContext` ni condition. Lire « comme écrit » aurait demandé de
  lire une chose que rien n'écrit ;
- **la carte est refusée AU-DESSUS**, sur son filtre `is_buffed`, qu'aucune passive de ce moteur ne
  sait lire (`PassiveAbility::atSourceLocation()` n'admet que le « *here* » de la 359.3.f.1).

L'exception à la 809.2 a donc **zéro occupant lisible**, et un prédicat écrit pour elle aurait été
un chemin qu'aucune carte n'exerce — ce que ce dépôt refuse partout ailleurs. Un test daté le tient
dans les deux sens (`RiftboundPassiveAbilityTest::test_spirits_refuge_is_refused_by_its_filter_and_no_longer_by_its_keyword()`).

### Un ÉCART au cadrage, nommé — `deflectValueOf()` vit sur le `LayersResolver`

Le cadrage la posait sur `KeywordsResolver` (« *`KeywordsResolver` gagne
`deflectValueOf(CardInstance): int`* »). Elle est sur `LayersResolver`, et pour la raison que
`KeywordsResolver` `#pourquoi-pas-le-layersresolver` écrit lui-même : cette classe-là **constate**
un booléen (810.2), celle-ci **somme** (807.2) — et la 809.2 est une somme, mot pour mot. Surtout,
les trois passives du corpus qui accordent `[Deflect]` sont des passives **amies** (363), que
`KeywordsResolver` ne lit pas et **avoue** ne pas lire (`#pas-la-passive-amie`) : y répondre aurait
demandé d'y recopier le balayage de `friendlyGrants()`, c'est-à-dire la seconde collecte que
`#jamais-deux-listes` interdit. `continuousGrants()` est donc réutilisée telle quelle, exactement
comme `hasTank()` le fait depuis la task-54, et la signature prend le `Boardgame` que le cadrage
avait omis.

**Conséquence de rédaction, nommée aussi** : le cadrage annonçait « *les sept sources du résolveur
deviennent huit* ». Elles restent **sept** — aucune source n'a été ajoutée. Ce qui a changé est le
nombre de **questions** que le résolveur répond avec ces sept sources : trois au lieu de deux
(`of()`, `hasTank()`, `deflectValueOf()`), et `.agent/moteur.md` le dit sous cette forme.

### La remesure CPU contre CPU

| Paire | avant | après |
|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 21-9, 14 919 pas | **21-9, 14 919 pas**, identiques graine par graine |
| `Vex Champion Deck` / `Shen Champion Deck` | 1-29, 11 118 pas | **1-29, 12 244 pas** |

**La paire de référence ne pouvait pas bouger** — aucune de ses deux listes ne porte une des vingt
porteuses —, et elle n'a pas bougé : mêmes 30 issues, mêmes 14 919 pas, même suite de demi-tours
graine par graine.

**LA SECONDE A BOUGÉ, et c'est le résultat de cette task** : `Vex Champion Deck` joue `Allay` ×2 et
`Mosstomper` ×2, `Shen Champion Deck` joue `Serene Ascetic` ×2 — trois cartes qui n'étaient pas
jouables avant.

| | avant | après |
|---|---|---|
| victoires | 1 / 29 | **1 / 29** |
| pas au total | 11 118 | **12 244** |
| demi-tours (min / max / moy / σ) | 17 / 26 / 18.9 / — | **17 / 26 / 20.2 / σ 2.5** |
| cartes jouées | 348 | **421** |
| taps (`add:`) | 1 302 | **1 606** |
| choix de cible | 251 | **259** |
| résolutions | 574 | **632** |
| `empower` résolus | 49 | **70** |
| `gain_xp` résolus | 74 | **81** |
| `move` résolus | 73 | **84** |

**Neuf graines sur trente rendent une partie plus longue** (4, 6, 7, 8, 20, 22, 23, 25, 26), les
vingt-et-une autres sont identiques au demi-tour près. **L'ISSUE ne bouge pas** — 1-29 dans les deux
sens —, ce qui est la lecture honnête : trois unités de plus jouées par tour ne renversent pas un
appariement que la première mesure donnait déjà à 29-1. Le surcoût de la 809.1.c, lui, est bien
chiffré sur la valeur résolue : les 8 choix de cible supplémentaires sont ceux qu'un
`[Deflect]` **accordé** rend payables ou non selon le pool.

**Et l'écart est celui d'un CORPUS, pas d'une règle** : le premier terme de ce tableau est « trois
cartes de plus entrent dans la liste jouable », exactement ce que `.agent/moteur.md` répète depuis
la task-07 — « *une mesure CPU vs CPU est d'abord une mesure de ce que le corpus laisse jouer* ».

### Les gardes

`make test` (2 862, OK), `make test-suites-check` (2 862 = 1 983+258+499+122, recompté OK),
`make stan` (aucune erreur), `make cs` (2 fichiers), `make rules-check` (OK après `make rules-index`
— **115 numéros inexistants avant comme après**), `make deck-remeasure` (429 valeurs, 0 écart).

### Ce qui reste hors périmètre, inchangé

- un `[Deflect]` posé par un EFFET « *this turn* » — **zéro occupant**, et la famille le rend
  portable (schéma 1.40) sans qu'aucun handler ne le pose ;
- `[Deflect X]` avec X > 1 **imprimé sous un compteur d'Empowered** (`Kayle, Justified`) ;
- les cinq refus au-dessus du mot-clef, listés dans la somme close ci-dessus, chacun sous son nom.
