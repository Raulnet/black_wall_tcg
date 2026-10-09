# Task 63 — `[Weaponmaster]` (821) : le Play Effect qui équipe à prix réduit

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 5 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-04, DEUXIÈME task du plan 6 (après la 61) — affectée à OPUS** (`opus-moteur`,
effort medium). **Les trois ⚖️ de ce dossier sont CONFIRMÉS par Raulnet le 2026-09-04.**
**Prérequis : la task-61 mergée** — sa tranche T2 (`[Quick-Draw]`, 819) est le
GABARIT exact de celle-ci : une capacité synthétisée depuis un mot-clef, à l'oreille sur le
`card_played` de la source elle-même, dont l'effet est un `attach`. **Discipline de contexte** :
jamais un fichier >400 lignes ni une sortie volumineuse en entier ; `grep`/`sed -n` par tranches
≤ 80 lignes ; coverage par `--format=json --output=fichier` + script filtré ; `make test` par
`tail -6` ; grouper les commandes indépendantes dans UN appel. **Règle transverse** : rejoue la
mesure d'entrée ; contradiction de périmètre → arrêt et rapport. Les mesures s'écrivent dans **ce
dossier** (`## Mesures`), `.agent/mesures.md` est un index généré (`make measures-index`). **Trois
tranches** : la synthèse et la désignation, le coût, la mesure — chacune se livre et se mesure seule.

## Le fait

```
821.1.    Weaponmaster is a Triggered Ability keyword.      821.1.a. present on Units.
821.1.b.  Weaponmaster is a Play Effect that chooses an Equipment you control and allows you to pay
          its Equip cost at a discount, regardless of the usual timing of the Equip ability, to
          Attach that Equipment to the unit with Weaponmaster.
821.1.c.  "When you play me, you may choose a Card you control with the Equipment tag. Necessary
          portions of its Rules Text are no longer Inactive if they are currently Inactive. Pay the
          cost of its Equip ability, reduced by [A], to attach it to this unit."
821.1.c.1 can choose an Equipment whether it has an Equip ability or not.
821.1.c.2 The cost of the Equip ability is determined as though that Equip ability was being
          activated choosing the unit with the Weaponmaster ability, as modulated by any abilities
          that alter Equip costs.
821.1.c.3 If the chosen card's Equip cost does not contain [A], it can still be paid, but will not
          be reduced.          821.1.c.4 If the chosen card doesn't have an Equip cost, it can't be paid.
821.1.c.5 If the Equip cost can't be paid, if it can't be detached from its current Top-Most card,
          or if it can't be attached to the unit with Weaponmaster, it stays in its current
          location, Attached to anything it was already Attached to.
821.1.c.6 The Equip ability is not activated this way, and the unit with Weaponmaster is not chosen.
821.1.c.7 Multiple instances of Weaponmaster trigger separately, and can choose different targets.
821.2.    Weaponmaster has no function while on the board.
135.2.e.5 Power of any Domain is represented by a swirling rainbow symbol. Its shorthand is [A].
725.3     (un Attached qui porte [Equip] : Weaponmaster peut référencer cet [Equip] et les passives
          qui le modifient)          206.1 (exemple : un coût d'Equip modulé, lu par Weaponmaster)
434.1.f   (Attach détache automatiquement du Top-Most précédent)   434.1.g/h (déjà attaché au même : rien)
```

Trois choses le distinguent de Quick-Draw, et ce sont les trois choses que cette task écrit :
**l'Equipment est DÉSIGNÉ** parmi ceux qu'on contrôle (chez Quick-Draw, c'est le gear lui-même
qui s'attache), **un COÛT se paie** (celui de l'`[Equip]` de l'Equipment désigné, réduit de [A]),
et **c'est un « *you may* »**. Le mécanisme de chacune existe déjà ailleurs : la désignation d'une
déclenchée (355.5.b, task-40 T3), le coût optionnel d'une déclenchée (383.3.a, task-52, l'offre
`basecost:pay:`/`basecost:decline:`), l'attache (`Game/Action/Attach`, task-30).

## Mesure d'entrée (2026-09-04, `main` `90ed1df` — à REJOUER après le merge de la 61)

Coverage de sortie de la task-60 : **32 / 185 / 963**, `inert` 7, listes 96 / 105, `GameEvent` 22,
`UnemittedEvent` 12, CardAst 2.154, `Boardgame` 1.30. La 61 déplace tout ça : rejouer.

| Ce qui porte Weaponmaster | Compte | Refus courant |
|---|---|---|
| imprimé (`keywordId: weaponmaster`, mot-clef NU, rappel non parsé) | **18** cartes | `unsupported_keyword` — `RiftboundEffectCompiler::assertIgnorableKeyword()` |
| accordé (`Emperor of the Sands`, sfd-197/247 : « *each Sand Soldier you control has* ») | **2** | `unsupported_keyword` — `ContinuousGrantShape`, `GrantableKeywords` ignore le mot |

Les 18 : `Armed Assailant`, `Sentinel Adept`, `Ornn, Forge God` ×2, `Combat Chef` (la plus nue :
Weaponmaster est sa SEULE capacité), `Veteran Poro` ×2, `Akshan, Mischievous`, `Lucian, Merciless` ×2,
`Yone, Blademaster` ×3, `Jax, Unrelenting` ×2, `Master Bingwen`, `Riven, Shattered` ×2. Onze portent
une autre capacité, qui décide si la carte ENTRE ou tombe plus profond.

**Ce qu'un Weaponmaster peut désigner, mesuré sur `cards.normalized.json`** : **40** cartes portent
le tag `Equipment` (`classification.tags`), **39** ont un `[Equip]`, **une** n'en a pas (`Jagged
Cutlass`, ven-073 — la 821.1.c.1 l'admet, la 821.1.c.4 dit qu'elle ne se paie pas). Les 40 nœuds
`[Equip]` (`fromKeywordId: equip`, tous `attach` de `self` vers une unité amie) portent :

| Forme du coût d'Equip | Nœuds |
|---|---|
| un Power d'UN domaine | 30 |
| un Power `domain: null` — le [A] de la 135.2.e.5 | 4 |
| energy + Power (dont 1 `domain: null`) | 7 |
| **non standard** : `resource: xp` (`Shepherd's Heirloom`), `recycle 2 from your trash` (`Last Rites`), `kill` une unité amie | 3 |

**Quatre faits du moteur qui décident du cadrage** (mesurés, `fichier:ligne` sur `main`) :

- **`CostResolver::totalFor()` (356) n'est branché que sur le JEU d'une carte** (`PlayCard.php:170`,
  `RiftboundPlayableCards.php:135`). Aucun chemin n'applique un `CostModifier` au coût d'une capacité
  ACTIVÉE : le coût d'un `[Equip]` est un `ActivationCosts` figé à la compilation. La 821.1.c.2 est
  donc un chemin à OUVRIR, pas une ligne à ajouter ;
- **`TargetRequirement` n'a pas de filtre de tag** (`cardTypeIds`, `controller`, `atBattlefield`,
  `atSourceLocation`) — c'est la raison du refus `choose:filter:tags` de la 58, « écrit et
  inatteignable ». `RiftboundTargetView` lit déjà la classification par
  `RiftboundPrintedCharacteristics`, où les tags sont ;
- **`RiftboundDiscardChoice` ne répond qu'aux stages orientés MAIN** (`asksForACardInHand()`). Un
  Equipment est un objet du Board : c'est la désignation de la 58 (`SuspensionStage::Target`, un
  `choose` = une désignation pure), pas un `choice` ;
- **aucun événement d'« entrée sur le Board »** : `card_played` est émis par `PlayCard::begin()`, la
  carte encore sur la Chain. Une unité résout à sa finalisation (337.2) et la déclenchée synthétisée
  se place APRÈS, donc à sa résolution l'unité EST sur le Board — c'est ce que la 61 T2 a vérifié pour
  Quick-Draw, à revérifier ici pour l'attache « *to this unit* ».

**Et un fait du front qui borne la mesure** : `basecost:pay:`/`basecost:decline:` **ne sont pas
composés par le navigateur** (`.agent/routing.md` : « *cette ligne de front n'est pas écrite* »), et
le siège CPU `declines_optional_costs`. Aucune partie réelle ni mesurée ne produira donc une attache
par Weaponmaster : la règle se prouve **de bout en bout sur le chemin HTTP depuis un plateau monté à
la main** (le précédent `[Accelerate]`/`[Empower]`, `.agent/plateau.md`), et le zéro CPU se publie.

## Références

`TriggeredKeyword` (la cinquième famille, 57 ; `Hunt`/`QuickDraw`/`Vision` depuis la 61),
`RiftboundEffectCompiler::compileKeywordAbility()`, `RiftboundTriggerDetector::synthesized()` (la
synthèse depuis `KeywordsResolver::has()` — ce qui met Weaponmaster sur un token Sand Soldier sans
artefact), `Game/Action/Attach::perform()` (434.1.f/g, émet `attach`), `TargetRequirement` +
`RiftboundTargetView` + `RiftboundTargetChoice::satisfiable()` (355.8/355.10.d.2), `ChainItem::$choices`
(355.15), `SuspensionStage::Target`/`OptionalCost`, `RiftboundOptionalBaseCost` (`basecost:pay:` /
`basecost:decline:`, 383.3.a, task-52), `CostResolver::totalFor()` + `CostModifier` +
`modifiersReaching()` (356, task-59), `ActivationCosts`/`RiftboundActivateAction::coveredByPool()`
(377, task-29), `RiftboundPrintedCharacteristics` (tags), `docs/tasks/task-58-les-choix-de-letape-2.md`
(`choose` = désignation, `choose:filter:tags`), `docs/tasks/task-61-hunt-quick-draw-vision.md` T2.
Règles : 821, 818, 434, 725.3, 206.1, 135.2.e.5, 355.5.b, 355.10.d.2, 383.3.a, 383.3.a.2, 356.

## Spécification

### T1 — la synthèse et la désignation

1. **Synthèse** : `TriggeredKeyword::Weaponmaster` (règle 821, sans valeur), oreille sur le
   `card_played` de la source elle-même (821.1.b « *Play Effect* », le gabarit Quick-Draw). 821.1.c.7 :
   chaque instance part SÉPARÉMENT (la stance Vision, l'inverse de 819.2) — un Sand Soldier qui
   l'imprime ET le reçoit d'Azir en porte deux ; mesurer si le corpus atteint ce cas (les tokens
   n'ayant pas d'artefact, la seule instance est l'accordée). Les 2 accordés d'`Emperor of the Sands`
   entrent par la couche Ability de la 43 T3 dès que `GrantableKeywords::from()` connaît le mot.
2. **Désignation** : `TargetRequirement` gagne un filtre de TAG, vocabulaire fermé à UNE valeur
   (`Equipment`) et lu au même site que la classification. Candidates = les cartes que le
   contrôleur de la source contrôle, taguées `Equipment`, **sur le Board** — à la Base, à un
   Battlefield, ou ATTACHÉES à une autre unité (« *even if it's already attached* », 434.1.f
   détache) —, la source exclue. C'est la désignation de la 58 (`SuspensionStage::Target`, une
   entrée `target:{stepIndex}:{instance}`, rang dans `ChainItem::$choices`), donc **zéro schéma**.
   Une seule candidate → pas de question (355.10.d.2) ; aucune → la capacité est RETIRÉE (383.3.a.2,
   la stance Quick-Draw : la carte reste posée, rien ne s'attache).
3. **⚖️ n°1 — le « *you may* ». Tranché : PAS de sortie « aucun » à la désignation ; la sortie est
   le refus du coût optionnel (T2, `basecost:decline:`).** Motif : la task-52 T2 a réfuté « aucune »
   sur une désignation d'objets du Board (le mistargeting deviendrait un vocabulaire de décision), et
   l'issue est la même mot pour mot — 821.1.c.5, « *it stays in its current location* ». Ce que ça
   coûte : un joueur qui ne veut rien équiper désigne puis décline ; nommé, pas caché.
4. **`Jagged Cutlass` (sans `[Equip]`) est une candidate** — 821.1.c.1 l'admet — et son paiement
   n'existe pas (821.1.c.4) : l'offre de T2 ne porte que `basecost:decline:` pour elle. Ce n'est pas
   un grisé sous un motif fabriqué : l'entrée `pay` est ABSENTE parce qu'un coût qui n'existe pas ne
   se couvre pas.

### T2 — le coût, réduit de [A], au site unique de la 356

5. **`CostResolver` gagne une entrée pour le coût d'une CAPACITÉ** (821.1.c.2, 725.3, 206.1) : la
   même chaîne 356.3 → 356.4 → plancher 356.6 que `totalFor()`, sur un `ActivationCosts` au lieu d'un
   coût imprimé, avec la source = l'Equipment et l'unité choisie = celle de Weaponmaster (« *as though
   that Equip ability was being activated choosing the unit* »). La réduction de [A] est une remise de
   la 356.4 posée par la règle 821 elle-même. **Mesurer d'abord** combien de modificateurs du corpus
   altèrent un coût d'Equip (`cost_modifier` dont le filtre vise `equip`/`Equipment`) : s'il n'y en a
   aucun, `modifiersReaching()` rend vide et seule la remise [A] traverse le chemin — le publier,
   c'est ce qui dit si le chemin a un second occupant.
6. **⚖️ n°2 — ce que « *reduced by [A]* » réduit. Tranché : UN Power de N'IMPORTE QUEL domaine
   (lecture B).** 135.2.e.5 définit [A] comme « *Power of any Domain* » et 135.2.e.5.b le fait payer
   un Power de tout domaine ; les 18 rappels imprimés disent « *for [rainbow] less* » ; la 356.4.c cite
   « *[A] less* » comme une remise ordinaire. La lecture A (seuls les 4 + 1 coûts à `domain: null`
   seraient réduits) laisserait 35 Equip sur 40 au plein tarif et ferait de 821.1.c.3 la règle
   principale au lieu de l'exception. 821.1.c.3 se lit donc « *pas de composante Power* » : un Equip
   à energy seul, ou à coût non standard, se paie sans réduction.
7. **Paiement = le coût OPTIONNEL d'une déclenchée** (383.3.a, task-52) : après la désignation,
   `SuspensionStage::OptionalCost`, `basecost:pay:{instance}` offerte **seulement si le pool couvre**
   le total résolu, `basecost:decline:` toujours. **⚖️ n°3 — tranché : réutiliser Target puis
   OptionalCost, AUCUN stage neuf, zéro schéma.** L'écart au texte est un MOMENT et non une issue :
   la 821.1.c écrit le paiement DANS l'effet (419.3, « *le paiement en cours de résolution* » n'a pas
   d'occupant, `.agent/moteur.md`), le moteur le paie à la finalisation de la déclenchée — même
   résultat, et c'est la stance datée de la 431.3.c. Les 3 coûts non standard (xp, recycle, kill) :
   `pay` ABSENTE (le résolveur ne sait pas les couvrir), `decline` seule, motif NOMMÉ dans le
   rapport — pas un refus de la carte Weaponmaster, qui reste jouable.
8. **Résolution** : `Attach::perform(board, seat, equipment, unit)` — 434.1.f détache du porteur
   précédent, 434.1.g rend `false` si déjà attaché à cette unité (rien ne se passe, 821.1.c.5) ;
   l'événement `attach` part, le `mightBonus` suit par le `LayersResolver` (137, task-30). 821.1.c.6 :
   aucune activation n'est consignée, `decided_by` porte le coût optionnel comme pour toute déclenchée.

### T3 — la mesure

9. Coverage avant/après avec la somme close **20** = entrantes + nommés + plus profond, `inert`, les
   deux listes de corpus, `GameEvent` inchangé. `game:measure` Lux/Garen graine par graine + UNE paire
   choisie sur ce que le deck JOUE — balayer les 36 listes pour une unité Weaponmaster ET un Equipment
   dans la même liste (les `sfd-` Sentinel) ; publier les attaches par Weaponmaster par partie
   (**zéro attendu**, `declines_optional_costs`), et ce qui le débloquerait : une politique qui paie
   quand le pool couvre — hors périmètre, nommée.
10. **Le chemin HTTP de bout en bout** depuis un plateau monté à la main (`app:e2e:stage` ne fabrique
    rien — un test fonctionnel PHP sur `POST /action`) : `target:` puis `basecost:pay:` → l'Equipment
    attaché, `might` montée, journal avec `decided_by: null` ; et `basecost:decline:` → rien ne bouge.
    Documentation : ce dossier (`## LIVRÉE`, `## Mesures`, `## Journal des .agent`), `.agent/moteur.md`
    (le `CostResolver` a deux appelants — une ligne), `.agent/routing.md` si `TargetRequirement`
    change ce que `awaiting.detail.candidates` sert (aucun champ neuf attendu), `EffectDictionary`/
    `KeywordDictionary` si une entrée bouge, `make measures-index`.

## Hors périmètre — nommé

La composition de `basecost:` par le navigateur (`.agent/routing.md`, l'écart daté — c'est ce qui
rend Weaponmaster injouable par un humain à l'écran, et la remontée `[Accelerate]`/`[Empower]` de
`.agent/plateau.md` en dit autant) ; une politique CPU qui paie un coût optionnel ; 821.1.c.5 « *can't
be detached* » (aucune carte du corpus n'interdit un détachement) ; les coûts d'Equip non standard
(xp → task-64 T3, recycle depuis le Trash → la refonte du Trash, kill) ; un second filtre de tag
(`choose:filter:tags` de la 58 reste refusé pour tout autre tag : `Sand Soldier`, `Mech`…) ; les
modificateurs de coût d'Equip du corpus au-delà de la mesure du point 5 ; tout JS/CSS.

---

## LIVRÉE — 2026-09-04

Les trois tranches sont écrites, mesurées et vertes. Aucun ⚖️ n'a été rouvert, aucun schéma n'a
bougé (`Boardgame::SCHEMA_VERSION` reste **1.31**), et **aucune ligne de JS ni de CSS** n'a été
écrite.

| Tranche | Ce qui est livré | Commit |
|---|---|---|
| **T1** | `TriggeredKeyword::Weaponmaster`, sa synthèse sur le `card_played` de sa source, `TargetTag` + le filtre de tag de `TargetRequirement`, `PrintedCharacteristics::tagsOf()`, la polarité d'attache `EffectStep::$attachesChosen` | `a8b9e17` |
| **T2** | `CostResolver::totalForAbility()` (le second appelant du site unique de la 356), `RiftboundEffectCompiler::equipCostOf()`, `WeaponmasterEquip`, le paiement en `SuspensionStage::OptionalCost`, le retrait de la 821.1.c.5 | `7bd24f2` |
| **T3** | la mesure, le chemin HTTP de bout en bout (`tests/Api/GameSessionWeaponmasterTest.php`), la documentation | *(ce commit)* |

### Ce que la 821 fait, geste par geste

1. **Synthèse** (821.1.b) — `RiftboundTriggerDetector::weaponmastered()`, le gabarit `[Quick-Draw]`
   mot pour mot : oreille sur le `card_played` de la carte elle-même, `abilityIndex: null`,
   `sourceKeyword` pour la distinguer d'une autre capacité synthétisée de la même carte.
2. **Désignation** (821.1.c) — une attente `target` ordinaire (355.5.b), dont les candidates sont
   les cartes taguées `Equipment` que le contrôleur contrôle **sur le Board**, attachées comprises
   (`Attach::relocate()` les range dans la zone du porteur, donc `collect()` les voit déjà). Une
   seule candidate → pas de question (355.10.d.2) ; aucune → la capacité est retirée (383.3.a.2).
3. **Coût** (821.1.c.2) — l'`[Equip]` de l'Equipment désigné, résolu par la **même** chaîne
   356.3 → 356.4 → 356.6 que le jeu d'une carte, moins un Power de n'importe quel domaine.
4. **Paiement** (383.3.a) — `basecost:pay:{instance}` si le pool couvre, `basecost:decline:`
   toujours. Décliner retire la capacité ; l'unité reste posée.
5. **Attache** (434.1.f/g) — à la résolution, avec le Might Bonus qui suit par le `LayersResolver`.

### Les trois ⚖️, tenus

- **n°1** — aucune sortie « aucun » à la désignation : la seule sortie est `basecost:decline:`, et
  le test HTTP la joue dans l'ordre exact (désigner puis décliner) ;
- **n°2** — `[A]` retire **un Power de tout domaine** : la remise est un `CostModifier` sans
  domaine, et `CostResolver::powerPartOf()` l'applique quel que soit le domaine du coût ;
- **n°3** — `Target` puis `OptionalCost`, aucun stage neuf, **zéro schéma**.

### Deux corrections que la tranche a payées

- **`targetStep()` et `requirementsOf()` lisaient `sourceAbilityIndex`** là où `resolving()` lit le
  `kind` depuis la task-57. Une capacité **synthétisée** n'a aucun rang, donc sa cible n'était
  jamais demandée et l'attache résolvait en visant `null` (359.3.e.6) — sans erreur et sans trace.
  `[Quick-Draw]` (819) portait le même défaut et en profite ;
- **un coût illisible et « aucun coût » se lisaient pareil.** `optionalBaseCostStep()` finalisait
  sur `null`, ce qui aurait attaché un Equipment **gratuitement**. La 821.1.c.5 donne l'issue :
  la capacité est retirée (`chain:cost_not_payable`).

## Mesures

Toutes rejouées le **2026-09-04** dans le conteneur, sur `main` `9c3bb27` plus les trois tranches.

<a id="mesure-dentree"></a>
### Mesure d'entrée — REJOUÉE, et le dossier citait les chiffres d'avant la 61

| Relevé | Le cadrage annonçait | Rejoué le 2026-09-04 |
|---|---|---|
| `effects:coverage` | 32 / 185 / 963 (sortie de la task-60) | **34 / 199 / 947** |
| `inert` | 7 | **7** |

L'écart est **entièrement** celui de la task-61, mergée entre le cadrage et cette task ; il est
publié ici plutôt que corrigé dans le cadrage.

<a id="coverage"></a>
### `riftbound:effects:coverage` — avant / après, somme close

| | jouables | `effectFree` | refusées | `inert` |
|---|---|---|---|---|
| **avant** (`9c3bb27`) | 34 | 199 | 947 | 7 |
| **après T1** | 34 | **205** | **941** | 7 |
| **après T2** | 34 | 205 | 941 | 7 |

**La somme close est 20**, le compte exact des refus `unsupported_keyword` levés — 18 imprimés
(`weaponmaster`) et 2 accordés (`grant_keyword:weaponmaster`, `Emperor of the Sands`) :

| Ce que les 20 deviennent | Compte |
|---|---|
| entrent en `effectFree` (leur seul obstacle était le mot-clef) | **6** |
| tombent plus profond — `trigger_subject_unknown` | 5 |
| tombent plus profond — `unsupported_ability` | 5 |
| tombent plus profond — `unsupported_node` | 2 |
| tombent plus profond — `unsupported_trigger` | 2 |

**T2 n'ouvre aucune carte, et c'était attendu** : le coût est un fait de **partie**, pas de corpus.

<a id="listes-jouables"></a>
### Les deux listes de corpus

| Liste | avant | après | entrantes |
|---|---|---|---|
| plateau vide | 107 | **112** | `Sentinel Adept`, `Combat Chef`, `Veteran Poro` ×2, `Master Bingwen` |
| une unité à un Battlefield | 118 | **123** | les mêmes |
| **écart** | 11 | **11** | inchangé — la 821 désigne un objet du Board, pas à la pose |

`GameEvent` (22) et `UnemittedEvent` (12) sont **inchangés** : la 821 n'émet rien de neuf et
n'écoute rien que `card_played` ne criât déjà.

<a id="equipment"></a>
### Ce qu'un Weaponmaster peut désigner et payer

| Mesure | Valeur | Écart au cadrage |
|---|---|---|
| cartes taguées `Equipment` | **40** | conforme |
| dont portant un `[Equip]` | **40** | ⚠️ le cadrage annonçait 39 et nommait `Jagged Cutlass` (ven-073-166) sans coût — elle en porte un (1 Power Body). **La 821.1.c.4 n'a aucun occupant** |
| dont de type `gear` | **40** | mesuré pour la borne de `cardTypeIds` |
| coûts d'`[Equip]` **lisibles** | **32** | le cadrage ne chiffrait pas cette lecture |
| que la remise de [A] réduit d'un Power | **32** | **la 821.1.c.3 n'a aucun occupant** : aucun `[Equip]` lisible ne se paie en Energy seule |

⚠️ **Le tableau des formes de coût du cadrage compte 44 nœuds pour 40 cartes** — il additionne
« un Power d'UN domaine » (30) et « un Power `domain: null` » (4) qui se recouvrent. La répartition
mesurée est **26** à domaine nommé, **4** sans domaine, **7** energy + power, **3** non standard.

Les **8** coûts illisibles, par famille, et ce sont des trous **antérieurs** du moteur de coût :

| Refus | Compte | Les cartes |
|---|---|---|
| `activated_cost:power_without_domain` | 4 | `Forgefire Cape`, `Rabadon's Deathcrown`, `Shurelya's Requiem`, `Spinning Axe` — leur `[Equip]` se paie en `[A]`, et la 163.2.b n'a aucune source |
| coût non standard (357.2) | 2 | `Last Rites` (recycler 2 depuis le Trash), `Blade of the Ruined King` (tuer une unité amie) |
| `activated:cost_modifier` (403.2) | 1 | `Hextech Gauntlets` — sa remise est un `stat_ref` |
| `activated_cost:xp` | 1 | `Shepherd's Heirloom` — l'XP n'est comptée nulle part (729) |

**L'ironie est nommée** : les quatre `[A]` sont exactement les Equipment que la remise de la 821
rendrait **gratuits**, et ce sont les seuls dont le coût soit illisible. Le moteur offre moins que
la règle sur eux ; ce qui le débloque est une source de Power Universal, pas une ligne de la 821.

<a id="modificateurs-dequip"></a>
### Les modificateurs de coût d'Equip du corpus — le point 5 du cadrage

**UNE seule carte** porte un `cost_modifier` qui vise un coût d'`[Equip]` : `Hextech Gauntlets`
(unl-188-219), dont la réduction est un `stat_ref` sur la Might de la cible — refusée par
`CostModifierShape`, et sa capacité entière est illisible par `activated:cost_modifier`.
**`modifiersReaching()` rend donc vide pour les 40**, et seule la remise que la RÈGLE pose traverse
`totalForAbility()`. Le chemin de la 821.1.c.2 (« *as modulated by any abilities that alter Equip
costs* ») est écrit et **n'a aucun second occupant aujourd'hui** ; c'est ce que le point 5 demandait
de publier.

<a id="decks"></a>
### Quels decks du corpus peuvent jouer la 821

Balayage des 36 listes, par NOM de carte :

| Mesure | Valeur |
|---|---|
| decks portant une unité `[Weaponmaster]` | **3** |
| decks portant un Equipment | **15** |
| decks portant **les deux** | **2** — `Fiora Champion Deck` (Lucian, Yone + 4 Equipment) et `Orn Power Nexus 9 Seals` (Ornn + 3 Equipment) |

⚠️ **Le cadrage annonçait « les `sfd-` Sentinel »** ; la mesure nomme ces deux-là.

<a id="cpu"></a>
### La remesure CPU contre CPU

`riftbound:game:measure`, 30 parties par paire, graines 1..30, `deck_plan` des deux côtés.

| Paire | Résultat | Demi-tours | Pas | Effets résolus | Attaches par Weaponmaster |
|---|---|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` (référence) | 24-6, 30/30 terminées | 17 / 40 / **23,7** (σ 4,9) | 12 645 | `draw` 185, `deal_damage` 96, `kill` 51, `modifier:might` 19 | **0** |
| `Fiora Champion Deck` / `Orn Power Nexus 9 Seals` (la paire qui PORTE la 821) | 30-0, 30/30 terminées | 17 / 53 / **33,5** (σ 12,4) | 12 576 | `draw` 123, `modifier:might` 28, `kill` 23 | **0** |

**Zéro était attendu et se lit dans le journal, pas dans le silence** : un siège CPU répond
`declines_optional_costs` à tout coût optionnel (383.3.a), donc il désigne son Equipment et
décline. Aucun `attach` n'apparaît dans les effets résolus des deux paires, ce qui est la même
chose dite par la mesure elle-même. **Ce qui le débloquerait est une politique qui paie quand le
pool couvre** — hors périmètre, nommée ici plutôt que promise.

<a id="http"></a>
### Le chemin HTTP, de bout en bout

`tests/Api/GameSessionWeaponmasterTest.php`, depuis un plateau **monté à la main** (le précédent
`[Accelerate]` / `[Empower]`) : un `Veteran Poro` en main, deux Equipment au Board, trois runes
Body. Deux Equipment et pas un seul, sinon la 355.10.d.2 trancherait sans demander et le geste
`target:` n'existerait pas.

| Geste | Ce que le serveur sert |
|---|---|
| `play:p0:sfd-099-221:0:base` + deux `add:exhaust:` | l'unité entre, la 821 se déclenche |
| `advance` | `awaiting.kind = target`, `detail.candidates` = **les deux** Equipment |
| `target:0:p0:sfd-118-221:0` | la désignation est figée (355.15) |
| `advance` | `awaiting.kind = pay`, `detail = {energy: 1, power: []}` — l'`[Equip]` imprime **1 Energy + 1 Power Body**, et `[A]` a retiré le Power |
| `add:exhaust:` + `basecost:pay:p0:sfd-099-221:0` | le coût est payé |
| `advance` × n | `Boneshiver` est **attaché** au Poro, `mightBonus: 2`, `might` **4** (2 imprimé + 2), et le second Equipment n'a pas bougé |

Le second test joue l'autre sortie : `basecost:decline:` → la Chain est vide, l'unité reste posée,
`attachments` est `[]` et la Might est l'imprimée.

## Journal des .agent

| Fichier | Ce qui a bougé |
|---|---|
| `.agent/moteur.md` | `#le-total-cost` gagne une ligne — `CostResolver` a **deux** appelants depuis cette task, et le second chiffre une **capacité** |
| `.agent/mesures.md` | régénéré (`make measures-index`) |

**Ce qui n'a PAS bougé et méritait d'être vérifié** : `.agent/routing.md` (aucun champ neuf n'est
servi — le filtre de tag ne change ni la forme d'`awaiting.detail.candidates` ni celle des cartes
décrites, les tags étant lus par `PrintedCharacteristics` et jamais recopiés dans la projection) ;
`.agent/database.md` (zéro montée de schéma) ; `.agent/plateau.md` (la remontée « le navigateur ne
compose pas `basecost:` » est **déjà écrite** et cette task n'y ajoute rien) ;
`KeywordDictionary.json` et `EffectDictionary.json` (l'entrée `weaponmaster` y était complète,
`defined: true`, `category: TRIGGER`, `defines: 821`).

## Hors périmètre — confirmé au terme de la task

La composition de `basecost:` par le navigateur (l'écart daté de `.agent/routing.md`) ; une
politique CPU qui paie un coût optionnel — **c'est ce qui débloquerait une attache mesurée** ;
821.1.c.5 « *can't be detached* » (aucune carte du corpus n'interdit un détachement) ; les 8 coûts
d'`[Equip]` illisibles, chacun avec sa famille ci-dessus ; un second filtre de tag
(`choose:filter:tags` reste refusé pour tout autre tag) ; 821.1.c.7 « *trigger separately* » —
`KeywordsResolver::has()` rend un booléen, la borne est celle de la 817.2 et **aucune carte du
corpus ne l'atteint** (les 2 accords d'`Emperor of the Sands` visent des tokens, qui n'impriment
rien) ; tout JS et tout CSS.
