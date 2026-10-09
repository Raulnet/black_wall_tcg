# Task 65 — `[Flow]` (829) et le Trash comme TROISIÈME zone d'origine (419.1.a)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 5 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-04, QUATRIÈME task du plan 6 (après la 64) — affectée à OPUS** (`opus-moteur`,
effort medium). **Les quatre ⚖️ de ce dossier sont CONFIRMÉS par Raulnet le 2026-09-04.**
Aucun prérequis de task : ce qu'elle ouvre est une ZONE, et c'est la task que
`.agent/moteur.md` nomme depuis la task-04 (« *une seconde zone d'origine dans `PlayCard::begin()`* »)
et que `src/Plugin/Riftbound/.agent/plateau.md#refonte-chaine-et-trash` attend comme producteur. **Discipline de
contexte** : jamais un fichier >400 lignes ni une sortie volumineuse en entier ; `grep`/`sed -n` par
tranches ≤ 80 lignes ; coverage par `--format=json --output=fichier` + script filtré ; `make test` par
`tail -6` ; grouper les commandes indépendantes dans UN appel. **Règle transverse** : rejoue la mesure
d'entrée ; contradiction de périmètre → arrêt et rapport. Les mesures s'écrivent dans **ce dossier**
(`## Mesures`), `.agent/mesures.md` est un index généré. **Trois tranches** : l'origine et Flow, le
jeu depuis le Trash par un EFFET, la mesure — chacune se livre et se mesure seule.

## Le fait

```
829.1.    Flow is a passive ability keyword.        829.1.a. Flow is present on Spells.
829.1.b.  "You may play this from your trash for its flow cost. Then banish it."
829.1.b.1 (le bannissement est un delayed replacement effect : si le sort quitterait la Chain après
          être devenu un Finalized Chain Item, et que ce départ n'est pas instruit par sa propre
          exécution, il est banni à la place)
829.1.b.2 Playing a card for its Flow cost doesn't change the timing or permissions of the card,
          only the zone it may be played from.
829.1.c.  formatted "Flow [Cost]".   829.1.c.1 an ALTERNATIVE cost, replacing the base cost, paid
          during finalization.   829.1.c.2 may include non-resource costs.
829.1.c.3 (plusieurs instances de Flow : le contrôleur choisit le coût au moment de jouer)
829.2.    Flow is a characteristic of the Spell (référençable).
419.1.a.  By default, a player can only Play cards from their hand or their Chosen Champion zone.
419.3.a-c (jouer PENDANT une résolution : une Limited Action ; toutes les étapes normales ;
          aucune carte éligible → rien ne se passe, la résolution continue)
383.2.c.1 (la zone où une déclenchée est ACTIVE — exemple : Immortal Phoenix, active au Trash)
108.2.d.  Cards in a player's Trash are Public Information.
354.1.    Move the card from its current zone to the Chain.
```

**Flow n'est PAS un mot-clef nu** : l'artefact l'encode comme une CAPACITÉ, `alternate_play_cost`
avec `keywordId: flow`, `costs`, `fromZone: {zoneId: trash, owner: controller}` et `thenBanish:
true` — tout ce que 829.1.b et 829.1.c disent est déjà dans le nœud. Le refus courant n'est donc pas
`unsupported_keyword` mais **`unsupported_ability: alternate_play_cost`**, et le point à écrire est
une ORIGINE, pas une grammaire.

**Trois familles jouent depuis le Trash, et l'origine les ouvre toutes** : les sorts à Flow (le
joueur DÉCIDE, depuis l'offre), les cartes qu'un EFFET rejoue (« *play me from your trash* », une
instruction `play` à `fromZone: trash`), et une PERMISSION globale (`Endless Riches`, « *You may
play cards from your trash* »). Cette task écrit les deux premières.

## Mesure d'entrée (2026-09-04, `main` `90ed1df` — à REJOUER après le merge de la 64)

Coverage de sortie de la task-60 : **32 / 185 / 963**, `inert` 7, listes 96 / 105 ; les 61-64
déplacent tout.

| Ce qui joue depuis le Trash | Compte | Refus courant |
|---|---|---|
| **Flow imprimé** (`alternate_play_cost`, 15 sorts `ven-`) | **15** | `unsupported_ability: alternate_play_cost` |
| Flow ACCORDÉ (`Kennen, Storm of Shuriken` ×2 : « *give a spell in your trash [Flow]…* ») | 2 | `unsupported_keyword: grant_keyword:flow` — et une zone hors Board |
| Flow RÉFÉRENCÉ (`Stargazer` : « *Spells with [Flow] you play from your trash cost 2 less* ») | 1 | un `cost_modifier` dont le filtre lit l'ORIGINE |
| **`action: play` à `fromZone: trash`** (`Immortal Phoenix`, `Death from Below`, `The Harrowing`, `Soulgorger`, `Spectral Matron`, `Kai'Sa, Evolutionary` ×2, `Fizz, Trickster`, `Glasc Mixologist`, `Rumble, Hotheaded` ×2, `Last Rites`, `Heedless Resurrection`, `Undying Loyalty`, `Undying Legion`, `Endless Riches`) | **16** | plus profond, par carte |

(Les « 18 cartes » de `.agent/plateau.md` comptaient les artefacts qui CITENT le mot ; 31 artefacts
portent un `play` à `fromZone: trash` au total.)

**Six faits du moteur** (`fichier:ligne` sur `main`) :

- `PlayCard::fromOrigin()` (`:1553`) boucle sur **exactement deux** zones, `hand` et `championZone`,
  et refuse sous `RefusalCode::NotInHand` (419.1.a) ; `begin()` (`:201-226`) retire la carte de la
  zone où il l'a trouvée et écrit `ChainItem(origin: $origin->id)` — **un seul point à étendre** ;
- **`originZone()` (`:1281`) est BINAIRE** : tout ce qui n'est pas Champion Zone revient en MAIN. Une
  reprise (444.2.a, 358.5) d'un sort joué depuis le Trash le rendrait en main — une carte de plus,
  sans une erreur. C'est le défaut que l'extension DOIT corriger en même temps ;
- `RiftboundPlayableCards::verdicts()` (`:188-197`, `#deux-origines`) énumère main + Champion Zone ;
  `RiftboundSeatGestures` dérive les gestes des actions offertes, sans notion de zone ; et la
  projection sert **déjà** `seats[i].trash` en entier aux deux sièges (108.2.d) avec `gestures: []`
  posé sur tout nœud à `instanceId` — **rien à câbler côté projection**, l'offre suffit ;
- `ChainItem::$origin` est un `?ZoneId` (schéma 1.14) : `trash` y est une VALEUR DE PLUS dans un
  champ existant → **le schéma monte** (ADR 0023/0027 : une valeur de plus monte comme une clef) ;
- `ZoneId::Banishment` existe, `ZoneTransfer::into()` sait y déposer ; aucun écrivain ne bannit un
  sort à sa sortie de Chain ;
- **le Trash n'écoute pas** (383.2.c.1, `.agent/moteur.md` « *les zones qui écoutent* ») :
  `Immortal Phoenix` (« *When you kill a unit with a spell, you may pay [1][Fury] to play me from your
  trash* ») ne partirait jamais. `SuspendedResolution` dit ce qui manque au rejeu pendant une
  résolution : « *une pile de continuations* » — que cette task ÉVITE en bornant (point 6).

**Et un fait de front, tranché d'avance** : `trash.js` liste et n'envoie rien, et la décision du
2026-09-03 est « *zéro ligne de JS ni de CSS tant que la spécification n'existe pas* »
(`src/Plugin/Riftbound/.agent/plateau.md#refonte-chaine-et-trash`). Cette task livre la RÈGLE, le chemin HTTP et le
siège CPU ; le geste humain à l'écran attend la spécification, et la donnée qu'elle attend
(`gestures` sur les cartes du Trash) sera servie ici.

## Références

`PlayCard::begin()`/`fromOrigin()`/`originZone()` (419.1.a, 358.5), `ChainItem::$origin` (1.14),
`Boardgame::SCHEMA_VERSION` (1.31 → 1.32, ADR 0023/0027/0029), `RiftboundPlayableCards::verdicts()`
`#deux-origines`, `RiftboundPlayableCard`, `CostResolver::totalFor()` (356 : une remise s'applique
SUR le coût alternatif), `CardCost`/`isRepresentable()`, `ZoneTransfer::into()` + `ZoneId::Banishment`,
la sortie de Chain d'un sort résolu (359.3, le site qui envoie au Trash), `EffectExecutor` + le handler
`play` (s'il existe : mesurer ; sinon `unsupported_effect: play`), `SuspendedResolution` (1.15, le rang
et le compte dû), `RiftboundTriggerDetector` + `TriggerListener` (les zones qui écoutent),
`GameEvent::looksBack()` (359.3.e.13, « *it had* »), `RiftboundSessionProjection` (`seats[i].trash`,
la passe `pose()`), `EffectCompilationRefusal::UnsupportedAbility`, `InteractionIndexBuilder` (connaît
déjà `alternate_play_cost`). Règles : 829, 419.1.a, 419.3, 383.2.c.1, 108.2.d, 354.1, 356, 358.5,
359.3, 135.2.e.5, 163.2.b.

## Spécification

### T1 — la troisième origine, et Flow

1. **`PlayCard::fromOrigin()` gagne le Trash** — mais SEULEMENT pour une carte que l'offre y a
   nommée : une carte au Trash n'est pas jouable parce qu'elle y est, elle l'est parce qu'un Flow (ou
   un effet, T2) le permet. Le refus garde `NotInHand` pour la main et gagne un code fermé pour le
   Trash (`not_playable_from_trash`, 419.1.a) — `RefusalCode` est un vocabulaire fermé, une valeur de
   plus s'écrit. **`originZone()` cesse d'être binaire** : un `match` sur `ZoneId` qui LÈVE sur une
   origine inconnue (la stance du `default` de `performEngineStep()`), et un test tient la reprise
   d'un sort joué depuis le Trash → il y REVIENT (358.5), avec ses runes.
2. **L'offre énumère les sorts du Trash qui portent un Flow**, au prix du Flow (829.1.c.1, un coût
   ALTERNATIF : `CostResolver::totalFor()` prend le coût du nœud à la place de l'imprimé, puis 356.3
   et 356.4 s'appliquent dessus — `Stargazer` est une remise de la 356.4 dont le filtre lit l'origine :
   **mesurer** si `CostModifierShape` sait l'exprimer, sinon la nommer). `play:{instance}` depuis le
   Trash compose le MÊME identifiant que depuis la main — c'est l'origine qui change, pas le geste.
   829.1.c.2 (coûts non ressource dans un Flow) : mesurer les 15 ; une forme que `CardCost` ne
   représente pas → non offerte, motif nommé.
3. **⚖️ n°1 — se souvenir qu'un sort a été joué POUR SON FLOW. Tranché : un champ de plus sur
   `ChainItem`, `alternateCost: ?string` (valeur fermée `flow`), schéma 1.32 (la 61 a pris la 1.31, `suspended.stage: predict`).** Ce n'est pas
   redérivable de `origin: trash` seul : `Endless Riches` et les 16 rejeux d'effet jouent depuis le
   Trash SANS bannir. Un payload 1.31 signifie « aucun sort n'a été joué pour un coût alternatif ».
   `.agent/database.md` gagne sa ligne, l'ADR son numéro.
4. **Le bannissement** (829.1.b.1) : au site unique où un sort résolu quitte la Chain (359.3), si
   `alternateCost === flow` → `ZoneTransfer::into(Banishment)` au lieu du Trash. La réserve
   « *unless instructed by its own execution* » n'a aucun occupant parmi les 15 (aucun ne se rejoue
   lui-même) : vérifier, nommer. Une reprise (358.5) N'EST PAS une sortie après finalisation : la
   carte revient au Trash, pas au Bannissement.
5. **`unplayable` sur une carte du Trash : ABSENT.** Les verdicts n'existent que pour la main, le
   Chosen Champion et une activation restreinte (`.agent/routing.md`) ; une carte du Trash sans Flow
   n'a pas de question, et une carte à Flow impayable a ses `gestures` vides — « un geste sans verdict
   est absent, jamais grisé sous un motif fabriqué ». Ce que ça coûte à l'écran est nommé dans la
   remontée, pas contourné ici.

### T2 — jouer depuis le Trash par un EFFET, borné à la DERNIÈRE instruction

6. **⚖️ n°2 — le rejeu pendant une résolution (419.3). Tranché : écrit SEULEMENT quand `play` est
   la DERNIÈRE instruction de l'effet** — la résolution se termine, puis `PlayCard::begin()` ouvre
   depuis le Trash avec le coût que le nœud porte (`Death from Below` : « *for [rainbow]* »). Aucune
   pile de continuations : ce qui suivrait le `play` n'existe pas. **Mesurer** combien des 16 sont
   dans ce cas (attendu : la majorité — `Immortal Phoenix`, `Death from Below` le sont) ; les autres
   restent refusés sous `play:not_last_instruction`, un motif nommé. Le handler `play` de
   `EffectExecutor` (effectId `play`, `reference: self`, `fromZone: trash`) — s'il n'existe pas, il
   naît ici, borné à cette forme ; `fromZone` autre que `trash` → refus nommé.
7. **⚖️ n°3 — `alternateCost {power: 1, domain: null}` sur un coût de JEU se lit comme [A]
   (135.2.e.5 : Power de n'importe quel domaine ; 135.2.e.6.b). Tranché : oui.** La note de
   `.agent/moteur.md` (« *`null` ne distingue pas Universal d'un domaine non dit* ») portait sur une
   lecture sans règle ; la 135.2.e.5 en est une. Un `domain: null` sur `power` est payable par tout
   Power — `PaymentSolver` doit le savoir (aujourd'hui il ÉCARTE l'Universal de ses sources, 163.2.b :
   c'est la source qui était écartée, pas le coût ; vérifier que payer un [A] avec une rune de domaine
   passe). Cette lecture vaut aussi pour la task-63 (⚖️ n°2 de son dossier, la même règle).
8. **⚖️ n°4 — le Trash ÉCOUTE, dérivé de l'effet. Tranché : une déclenchée dont l'effet joue `self`
   depuis le Trash est ACTIVE au Trash** (383.2.c.1 — l'exemple de la règle EST `Immortal Phoenix`).
   `.agent/moteur.md` refusait d'ouvrir le Trash parce que « *l'artefact ne dit pas laquelle* » ; ce
   nœud-là le DIT. La porte est étroite : `TriggerListener` n'écoute depuis le Trash que les
   capacités de cette forme — un sort n'y écoute pas son `card_played`, la 383.4.a tient. Le
   *look-back* d'une carte qui vient de MOURIR (« *even if the unit killed was itself* ») est déjà
   `GameEvent::looksBack()`. `Death from Below` (« *if it **had** 3 [M] or less* ») lit la Might d'une
   unité déjà au Trash : mesurer si `looksBack()` porte la Might observée ; sinon, refus nommé.
9. **Le coût optionnel du rejeu** (« *you may pay [1][Fury] to play me* ») est la 383.3.a de la
   task-52 (`basecost:pay:`/`basecost:decline:`) : rien de neuf, la déclenchée est une déclenchée.

### T3 — la mesure

10. Coverage avant/après avec la somme close **15 + 16** (Flow / rejeu), `inert`, les deux listes de
    corpus — **la liste « plateau vide » GRANDIT pour la première fois d'une zone** : un sort à Flow au
    Trash est jouable sans rien sur le Board. `GameEvent` inchangé, `Boardgame` **1.32**. `game:measure`
    Lux/Garen graine par graine + une paire `ven-` choisie pour ses Flow (balayer les 36 listes) :
    publier les sorts joués depuis le Trash par partie, les bannissements, et la longueur — un siège
    `first_play_then_first_move` qui voit son Trash a plus de coups, donc les parties changent. `make
    test`/`test-suites-check`/`stan`/`cs`/`rules-check`/**`db-e2e`** (la projection sert un champ
    de plus : `gestures` non vides sur `seats[i].trash`).
11. Documentation : ce dossier, `.agent/database.md` (schéma 1.32, l'ADR), `.agent/moteur.md` (« les
    zones qui écoutent » : le Trash y entre pour UNE forme ; `Death from Below` et `Immortal Phoenix`
    sortent de la colonne « ce qui le débloque »), `.agent/routing.md` (`gestures` sur le Trash ;
    `chain.items[].origin` peut valoir `trash`), `src/Plugin/Riftbound/.agent/plateau.md#refonte-chaine-et-trash` (la
    troisième ligne du tableau a son producteur — la spécification peut partir de ce qui est servi),
    `make measures-index`.

## Hors périmètre — nommé

`Kennen` (accorder Flow à une carte AU TRASH — une caractéristique lue hors Board, la stance `Jax`
de la 61) ; `Endless Riches` (une permission globale `static:permission`, 17e forme — nommée, à
cadrer seule) ; `Stargazer` si `CostModifierShape` ne sait pas lire une origine (mesuré en T1) ;
829.1.c.3 (plusieurs Flow sur une carte, aucun occupant) ; les rejeux dont `play` n'est PAS la
dernière instruction (la pile de continuations, `SuspendedResolution`) ; `Vi, Destructive` et
`Last Rites` (recycler DEPUIS le Trash comme coût — les deux premières lignes du tableau de
`#refonte-chaine-et-trash`, une attente `choice` sur le Trash : une task à part, après la
spécification) ; `unemitted_event: recycle` ; tout JS/CSS (décision du 2026-09-03).

## LIVRÉE — 2026-09-04 / 05

**Deux tranches sur trois sont écrites comme le cadrage les décrit ; la TROISIÈME conclusion de la
T2 est une MESURE et non du code**, et c'est l'écart principal de cette task — nommé ici plutôt
qu'absorbé en silence. `Boardgame::SCHEMA_VERSION` passe en **1.32**, et **aucune ligne de JS ni de
CSS** n'a été écrite (décision du 2026-09-03).

| Tranche | Ce qui est livré | Commit |
|---|---|---|
| **T1** | la troisième origine (419.1.a), `[Flow]` (829), `AlternatePlayCost`, `FlowShape`, le bannissement de la 829.1.b.1, `originZone()` qui cesse d'être binaire, schéma **1.32** | `fa761f8` |
| **T2** | `PlayEffectShape` — le refus de `play` nommé par ce qu'il demande — et la mesure qui a BORNÉ la tranche | `9df2c06` |
| **T3** | la remesure, le chemin HTTP, la documentation | *(ce commit)* |

### Ce que la 829 fait, geste par geste

1. **L'offre énumère le Trash** (`RiftboundPlayableCards::fromTrash()`), et **seulement** les cartes
   qu'un `[Flow]` lisible autorise : les 1 165 autres ne sont pas écartées, elles ne sont pas
   candidates. Aucune n'a de verdict — « *un geste sans verdict est absent, jamais grisé sous un
   motif fabriqué* ».
2. **Le coût est ALTERNATIF** (829.1.c.1) : il **remplace** l'imprimé, puis la 356.3, la 356.4 et le
   plancher de la 356.6 s'appliquent dessus, par le **même** site (`CostResolver::totalFor()`).
3. **Le geste est le MÊME** : `play:{instance}`, composé par le navigateur comme depuis la main —
   c'est l'origine qui change, pas l'identifiant.
4. **La pose** (`PlayCard::begin()`) reçoit `alternateCost` et `fromTrash` de l'offre, jamais d'une
   relecture du Trash : la seule couche qui ait lu le texte est celle qui a énuméré.
5. **La sortie** (829.1.b.1) : au seul site où un sort résolu quitte la Chain, un item dont
   `alternateCost === Flow` va au **Bannissement** au lieu du Trash.

### Les quatre ⚖️, tenus — et le second démenti par sa propre mesure

- **n°1 — un champ de plus sur `ChainItem`.** Écrit : `alternateCost: ?AlternatePlayCost`, schéma
  **1.32**, [ADR 0043](../adr/0043-schema-1-32-alternate-play-cost.md). Le motif tient : trois
  familles jouent depuis le Trash et une seule bannit.
- **n°2 — le rejeu borné à la DERNIÈRE instruction.** **La mesure le rend sans objet**, voir
  `#zero-occupant` ci-dessous : aucune des 16 cartes n'atteint le nœud `play`, donc le bornage n'a
  jamais eu l'occasion de mordre et l'exécuteur aurait été un mécanisme sans occupant.
- **n°3 — `{power, domain: null}` se lit `[A]` (135.2.e.5).** Écrit, et **6 des 15** `[Flow]` en
  portent : `FlowShape::costOf()` les range dans `CardCost::$anyPower`, le champ que `[Deflect]`
  (809.1.c.1) avait ouvert. Le paiement passe : `PaymentSolver` écarte l'Universal de ses **sources**
  (163.2.b) et n'a jamais rien eu contre ce **coût**.
- **n°4 — le Trash ÉCOUTE, dérivé de l'effet.** **Non écrit, et la mesure dit pourquoi** : son unique
  candidat au corpus est `Immortal Phoenix` (ogn-037-298), refusée par le **sujet** de son
  déclenchement (`trigger_subject_unknown: unrecorded/any`) — un trou de grammaire, pas un trou de
  zone. Ouvrir le Trash aux écoutes n'aurait fait écouter **personne**.

<a id="zero-occupant"></a>
### L'écart de cadrage principal — la T2 n'a pas d'occupant, et c'est mesuré

Le ⚖️ n°2 écrivait « *attendu : la majorité — `Immortal Phoenix`, `Death from Below` le sont* ». La
mesure dit **zéro**, et elle est tenue par un test (`PlayEffectShapeTest`
`#zero-occupant`) plutôt que par cette phrase :

| Ce qu'on mesure | Compte |
|---|---|
| artefacts portant un nœud `play` | **31** |
| dont `fromZone: {trash, controller}` | **16** |
| dont le compilateur refuse **sur le nœud `play`** | **0** |
| nœuds de la forme bornée (`self` + trash) | **3** — `ogn-037-298`, `unl-025-219`, `unl-186-219` |
| dont une carte **atteint** ce nœud | **0** |

Les trois porteuses sont retenues **plus haut**, chacune par un travail différent :
`trigger_subject_unknown: unrecorded/any` (383.2), `static:optional` (363) et
`conditional:comparison` (le « *it **had** 3 [M] or less* » de `Death from Below`, dont la question
de *look-back* n'est donc même pas atteinte). **Aucune n'est refusée pour un RANG** : le bornage
« la dernière instruction » n'a jamais mordu.

Écrire l'exécuteur aurait donc demandé une valeur de `SuspensionStage`, une réponse de joueur, une
politique CPU et une montée de schéma **pour zéro carte jouable** — ce que ce dépôt refuse partout
ailleurs (`.agent/ai.md` : « *un vocabulaire de ce projet est mesuré sur l'existant ou n'existe
pas* » ; [ADR 0024](../adr/0024-la-task-30-ne-fait-pas-monter-la-version.md)). Ce que la T2 livre à
la place est le **namer** qui rend ce fait mesurable au lieu de déclaré : `unsupported_effect: play`
comptait 3 cartes sans dire laquelle des quatre questions du rejeu restait à écrire, et il en compte
maintenant trois lignes nommées.

**Ce qui débloquerait la tranche est donc nommé plutôt que promis** : un des trois obstacles
ci-dessus qui tombe. Le test rougira ce jour-là, et c'est son rôle.

## Mesures

Toutes rejouées le **2026-09-04** dans le conteneur de l'agent, sur `main` `e75e65f` plus les trois
tranches.

<a id="mesure-dentree"></a>
### Mesure d'entrée — REJOUÉE, et le dossier citait les chiffres d'avant les 61→64

Le cadrage la datait de `90ed1df` en écrivant lui-même « *à REJOUER après le merge de la 64* ».

| Relevé | Le cadrage annonçait | Rejoué sur `e75e65f` |
|---|---|---|
| `effects:coverage` | 32 / 185 / 963 (sortie de la task-60) | **35 / 215 / 930** |
| `inert` | 7 | **7** |
| listes de corpus (plateau vide / une unité) | 96 / 105 | **119 / 130** |
| `[Flow]` imprimés | 15 | **15** |
| nœuds `play` à `fromZone: trash` | 16 | **16** |

L'écart est **entièrement** celui des tasks 61 à 64, mergées entre le cadrage et cette task ; il est
publié ici plutôt que corrigé dans le cadrage.

<a id="coverage"></a>
### `riftbound:effects:coverage` — avant / après, somme close 15 = 4 + 11

| | jouables | `effectFree` | refusées | `inert` |
|---|---|---|---|---|
| **avant** (`e75e65f`) | 35 | 215 | 930 | 7 |
| **après T1** | **39** | 215 | **926** | 7 |
| **après T2** | 39 | 215 | 926 | 7 |

**La somme close est 15**, le compte exact des refus `unsupported_ability: alternate_play_cost`
levés — les quinze `[Flow]` imprimés du corpus, tous `ven-` :

| Ce que les 15 deviennent | Compte | Lesquelles |
|---|---|---|
| deviennent **jouables** (leur seul obstacle était la sorte de leur capacité) | **4** | `ven-003-166`, `ven-012-166`, `ven-049-166`, `ven-081-166` |
| tombent plus profond — `unsupported_node` | **6** | `ven-031`, `ven-051`, `ven-100`, `ven-116`, `ven-127`, `ven-156` |
| tombent plus profond — `targeting_effect` | **3** | `ven-105`, `ven-140`, `ven-154` |
| tombent plus profond — `unsupported_effect` | **2** | `ven-144`, `ven-148` |

Le détail ligne à ligne des 11, tel que le rapport le groupe : `repeat` +1, `optional:choose` +1,
`modifier:layer:trait` +1, `modifier:operation:restrict_permission` +1,
`conditional:named:is_empowered` +1, `create_token:no_corpus_card:Mech` +1 (les six
`unsupported_node`), `kill:filter:statComparisons` +1, `move:filter:statComparisons` +1,
`deal_damage:determiner:up_to` +1 (les trois `targeting_effect`), `burn` +1,
`move:to:battlefield` +1 (les deux `unsupported_effect`).

**C'est le mouvement d'Ambush, d'Accelerate, de Deflect, de Tank, de Weaponmaster et de Hunt une
septième fois** : lever un refus de **forme** ne rend pas une carte jouable, il la fait retomber sur
son premier obstacle **réel**, et le compte reste clos.

**T2 ne déplace AUCUN total**, et c'était son objet : il **renomme** trois refus. La ligne
`unsupported_effect: play` (3 cartes) devient `play:ignores_cost:energy` (1),
`play:ignores_cost:all` (1) et `play:from:unrecorded` (1) — quatre questions du rejeu (QUELLE carte,
DEPUIS où, à QUEL prix, à quel RANG) que le mot seul mélangeait.

<a id="listes-jouables"></a>
### Les deux listes de corpus — et la PREMIÈRE fois qu'une ZONE les fait grandir

| Liste | avant | après | entrantes |
|---|---|---|---|
| plateau **vide** | 119 | **120** | `ven-049-166` |
| une unité à un Battlefield | 130 | **132** | `ven-049-166`, `ven-081-166` |

Les deux balayages tiennent une main pleine et des runes **Mind** ; les deux entrantes sont donc les
seules dont le Flow soit payable avec ça. `ven-003-166` et `ven-012-166` compilent aussi et
demandent un Power **Fury** : elles sont jouables et pas offertes ici, ce qui est la borne du
balayage et non un refus.

**Ce que la task-65 ajoute au sens de ces deux listes** : elles restent des listes de **MAIN**. Un
sort à `[Flow]` au Trash grandit l'offre sans grandir ni l'une ni l'autre — la mesure « depuis le
Trash » est celle du chemin HTTP et de la remesure ci-dessous.

<a id="flow-quinze"></a>
### Les 15 `[Flow]`, forme par forme (829.1.c)

| Forme du coût | Cartes | Ce que `FlowShape` en fait |
|---|---|---|
| Energy seule | **5** | `CardCost::$energy` |
| Energy + Power d'un **domaine nommé** | **4** | `$energy` + `$power` + `$domains` |
| Energy + un ou deux Power **sans domaine** | **6** | `$energy` + **`$anyPower`** (⚖️ n°3, 135.2.e.5) |

**829.1.c.2 (« *may include non-resource costs* ») n'a AUCUN occupant** : les quinze ne portent que
des `resource`. La branche qui la refuse (`alternate_play_cost:cost:{kind}`) est écrite pour le jour
où un Set en apporte un, et un test la couvre sans carte.

**Les quinze sont identiques sur les trois champs de structure** — `keywordId: flow`,
`fromZone: {trash, controller}`, `thenBanish: true` : les cinq autres refus nommés
(`keyword:`, `zone:`, `owner:`, `no_banish`, `cost:two_domains`) sont donc **tous** sans occupant, et
c'est délibéré — ils disent ce qu'une entrante changerait.

<a id="zero-occupant-mesure"></a>
### T2 — la mesure qui a borné la tranche

| Ce qu'on mesure | Compte |
|---|---|
| artefacts portant un nœud `play` | **31** |
| dont `fromZone: {trash, controller}` | **16** |
| dont le compilateur refuse **sur le nœud `play`** | **0** |
| nœuds de la forme bornée par le ⚖️ n°2 (`reference: self` + trash) | **3** |
| dont une carte **atteint** ce nœud | **0** |

| Porteuse de la forme bornée | Ce qui la retient, et où |
|---|---|
| `ogn-037-298` (`Immortal Phoenix`) | `trigger_subject_unknown: unrecorded/any` — le **sujet** de son déclenchement (383.2) |
| `unl-025-219` | `static:optional` — une passive (363) que le compilateur refuse par sa forme |
| `unl-186-219` (`Death from Below`) | `conditional:comparison` — le « *it **had** 3 [M] or less* », donc son *look-back* (359.3.e.13) n'est **pas atteint** |

**Aucune n'est refusée pour un RANG** : le bornage « la dernière instruction » du ⚖️ n°2 n'a jamais
eu l'occasion de mordre, et `play:not_last_instruction` aurait été un motif sans occupant de plus.

<a id="stargazer"></a>
### `Stargazer` — mesuré, et l'hypothèse du cadrage est démentie

Le cadrage annonçait « *un `cost_modifier` dont le filtre lit l'ORIGINE* ». **L'artefact ne porte
aucune origine** : `ven-098-166` encode « *Spells with [Flow] you play from your trash cost 2 less* »
en un `appliesToFilter` à `cardTypeIds: [spell]`, `controller: friendly` et
`hasKeywordIds: [flow]` — la clause « *you play from your trash* » n'est **pas enregistrée**.

La carte reste donc refusée, et pour une raison qui n'est pas celle qu'on attendait :
`CostModifierShape::appliesTo()` ne lit que deux champs (`cardTypeIds`, `controller`) et refuse
`hasKeywordIds` par son nom — « *un `hasKeywordIds` qu'on ignorerait ferait remiser des cartes que la
passive ne nomme pas* ». Elle reste **hors périmètre**, et ce qui la débloquerait n'est pas le
résolveur de coûts mais la **grammaire** : sans la clause d'origine, appliquer la remise à tout
`[Flow]` d'une main la rendrait plus généreuse que la carte.

<a id="remesure"></a>
### La remesure CPU contre CPU — la première fois qu'une ZONE change une partie

`riftbound:game:measure`, 30 parties par paire, graines 1..30, `deck_plan` des deux côtés,
`-d memory_limit=4G`. **Avant** = `e75e65f` (le `src/` de la base, remis par un `git checkout`),
**après** = les deux tranches.

#### La paire de référence — INCHANGÉE, graine par graine

| `Lux Proving Grounds` / `Garen Proving Grounds` | avant | après |
|---|---|---|
| Victoires | 24-6, 30/30 terminées | **24-6, 30/30** |
| Demi-tours (min / max / moy / σ) | 17 / 40 / 23,7 / 4,9 | **identiques** |
| Pas au total | 12 645 | **12 645** |
| Cartes jouées | 539 | **539** |
| Effets résolus | `draw` 185, `deal_damage` 96, `kill` 51, `modifier:might` 19 | **identiques** |
| Cartes bannies | 0 | **0** |

**La suite par graine est identique aux trente valeurs**, et c'est le contrôle qui compte : aucun
des deux decks ne porte un `[Flow]`, donc une seule chose devait bouger — **rien**. Un écart ici
aurait dit que la troisième origine s'ouvre là où aucun texte ne l'autorise.

#### La paire `ven-` — celle qui PORTE le mot-clef

`Lux Infinite 1` (3× `Dredge Up`, ven-049-166, Flow `[2]`) contre `Zed Champion Deck`
(2× `Perfect Execution`, ven-012-166, Flow `[3][Fury]`), les deux au **main deck**.

| | avant | après | écart |
|---|---|---|---|
| Victoires | 0-30, 30/30 terminées | **0-30, 30/30** | — |
| Demi-tours (moy / σ) | 31,5 / σ 7,1 | **28,4 / σ 4,5** | **−3,1 demi-tours**, et la dispersion se resserre |
| Pas au total | 12 253 | **13 368** | +1 115 |
| Cartes jouées | 301 | **565** | **+264** |
| Taps (`add:`) | 1 422 | **2 302** | +880 |
| Résolutions | 328 | **619** | +291 |
| Choix de cible | 0 | **26** | +26 |
| Burn Out | 8 | **13** | +5 |
| `draw` résolus | 282 | **497** | +215 |
| `ready` / `grant_keyword:assault` | 0 / 0 | **64 / 64** | +64 |
| **Cartes bannies** (829.1.b.1) | **0** | **111** | 3,7 par partie, **30 parties sur 30** |

| Carte bannie | Fois | Deck |
|---|---|---|
| `ven-049-166` (`Dredge Up`) | **79** | `Lux Infinite 1` |
| `ven-012-166` (`Perfect Execution`) | **32** | `Zed Champion Deck` |

**Les chiffres se recoupent, et c'est ce qui les rend lisibles plutôt que gros** : `Perfect
Execution` résout `ready` + `grant_keyword:assault`, comptés **64** fois chacun pour **32**
bannissements — donc 32 poses depuis la main (qui vont au Trash) et 32 depuis le Trash (qui
bannissent). La règle 829.1.b.1 se lit dans cet écart : la même carte, deux origines, deux sorties.

**Le vainqueur ne change pas** (0-30 des deux côtés), et c'est attendu : les deux sièges gagnent la
même chose. Ce qui change est ce qu'ils font — **+264 cartes jouées** pour 60 exemplaires de Flow
dans les deux listes, chacun rejouable une fois par passage au Trash.

**La partie RACCOURCIT** (31,5 → 28,4 demi-tours), et c'est la conséquence qu'aucune mesure de
corpus ne pouvait donner : un siège `first_play_then_first_move` qui voit son Trash a plus de coups,
donc il dépense davantage et le Burn Out arrive plus tôt (8 → 13). C'est exactement ce que le
cadrage annonçait — « *un siège qui voit son Trash a plus de coups, donc les parties changent* » —,
et le voici mesuré plutôt que prédit.

**Le compte de bannissements se lit dans les SNAPSHOTS et pas dans le journal** :
`session_decisions.action_id` porte un `play:` identique depuis la main et depuis le Trash — c'est
le point du geste, l'origine change et pas l'identifiant —, donc la seule trace est la zone
d'arrivée. Requête rejouable :

```sql
WITH s AS (SELECT id FROM game_sessions ORDER BY id DESC LIMIT 30),
last AS (SELECT DISTINCT ON (g.session_id) g.session_id, g.state::jsonb AS st
         FROM game_snapshots g JOIN s ON s.id = g.session_id
         ORDER BY g.session_id, g.sequence DESC),
c AS (SELECT jsonb_array_elements(st->'players'->p->'banishment'->'cards')->>'cardId' AS card
      FROM last, generate_series(0,1) p)
SELECT card, count(*) FROM c GROUP BY card ORDER BY 2 DESC;
```

<a id="e2e"></a>
### `make js-e2e` — 66 verts, 2 rouges QUE MON CODE NE CAUSE PAS, et deux artefacts absents

`make db-e2e` puis `make js-e2e` : **66 passés, 2 échoués**, les deux dans
`e2e/session-activate.spec.js` (377 — le menu d'un Legend, et le cycle activer → payer → résoudre).

**Ils reproduisent à l'identique avec `src/` remis au commit de base**, ce qui est la seule chose
qu'un worktree isolé permette d'affirmer : le même parcours sur le `src/` d'`e75e65f` rend **4
passés sur 6** et les deux mêmes rouges. Ce sont donc des rouges de cet **ENVIRONNEMENT** et non de
cette task — et **non reproduits par moi hors du worktree**, où je n'ai rien lancé.

<a id="interaction-index"></a>
**ET UN SECOND ROUGE DU MÊME GENRE A ÉTÉ DIAGNOSTIQUÉ, LUI** — c'est probablement celui que les
tasks 64 et 66 ont rapporté le même soir. `make test` ouvrait sur **15 échecs** dans
`tests/Api/DeckChainsControllerTest.php` ; la cause est
`src/Plugin/Riftbound/Resources/Knowledge/InteractionIndex.json`, un artefact **gitignoré** qu'un
worktree neuf ne porte pas et que **`make ast-generate` ne produit pas** — il faut
`php bin/console riftbound:index:build`. Une fois joué, les 23 tests passent. Rien à corriger dans
le dépôt : c'est un geste de mise en route qu'aucun `make` ne réunit aujourd'hui.

<a id="http"></a>
### Le chemin HTTP, de bout en bout

`tests/Api/GameSessionFlowTest.php`, depuis un plateau **monté à la main** (le précédent
`[Accelerate]` / `[Weaponmaster]`) : `Dredge Up` et une carte sans `[Flow]` au Trash, deux runes
Mind à la Base, une carte au Main Deck pour que le « *Draw 1* » ait de quoi piocher.

| Geste | Ce que le serveur sert |
|---|---|
| `GET /state` | `seats[0].trash` — `gestures: [{kind: play, …}]` sur le `[Flow]`, **`[]`** sur la voisine, et **aucun `unplayable`** sur ni l'une ni l'autre |
| `add:exhaust:` × 2 | 444.2.c — le chemin humain tape avant de poser |
| `play:p0:ven-049-166:0` | `state.chain.items[0].origin = "trash"` et `alternateCost = "flow"` (schéma 1.32) |
| `advance` × n | la carte est au **Bannissement**, le Trash ne garde que la voisine, et la main a **une** carte de plus — le sort a bien résolu |

**Le bannissement se lit dans `state` et non dans `projection`** : aucune case du plateau ne dessine
une carte bannie, donc `RiftboundBaseView` n'en sert aucun champ. Le test lit le snapshot brut servi
à côté ([ADR 0012](../adr/0012-state-reste-servi-tel-quel.md)), ce qui est exactement son usage — et
c'est un **écart nommé** : le jour où un écran devra montrer le Bannissement, la projection gagnera
son champ.

## Journal des .agent

| Fichier | Ce qui a bougé |
|---|---|
| `.agent/database.md` | la ligne **1.32** du tableau de schéma, et `AlternatePlayCost::from()` dans la liste des relectures qui LÈVENT |
| `.agent/moteur.md` | `#la-troisieme-origine` (la 419.1.a a une troisième zone, conditionnelle ; `originZone()` cesse d'être binaire ; le remplacement de la 829.1.b.1) ; « les zones qui écoutent » — la moitié du motif est tombée, le sujet reste ; la 419.3 de `Death from Below` — ses trois dépendances sont tombées, ce qui la retient est **au-dessus** du `play` |
| `.agent/routing.md` | `chain.items[].origin` peut valoir `trash` et `alternateCost` n'est **pas** servi ; `gestures` sur les cartes du Trash, sans `unplayable` |
| `.agent/plateau.md` | la troisième ligne de `#refonte-chaine-et-trash` a son **producteur** — et une question de plus lui est propre : une carte du Trash n'a aucun verdict |
| `docs/adr/0043-…` | le schéma 1.32, corps mot pour mot |
| `.agent/mesures.md` | régénéré (`make measures-index`) — **aucun diff** : l'index se dérive d'une carte suivie d'ancres historiques, pas d'un balayage des dossiers |
| `docs/rules-citations.md` | régénéré (`make rules-index`) — 21 922 → **22 163** citations, et le compte de **numéros que le règlement ne porte pas reste à 115** : cette task n'en introduit aucun (mesuré des deux côtés) |

**Ce qui n'a PAS bougé et méritait d'être vérifié** : `public/js/` et `public/css/` (décision du
2026-09-03 — **zéro ligne**) ; `.agent/ai.md` (aucune lecture de plus au vocabulaire de score) ;
`.agent/plan-de-deck.md` (aucun playbook ne bouge — `riftbound:playbook:derive` ne lit pas les
origines de jeu) ; `GameEvent` (aucun événement de plus : jouer depuis le Trash crie le `card_played`
de la 419.1, comme depuis la main) ; `KeywordDictionary.json` (l'entrée `flow` y était complète).

**UN ÉCART DE MIROIR EST NOMMÉ PLUTÔT QUE CORRIGÉ** : `RefusalCode` gagne
`not_playable_from_trash` et la table `REFUSALS` d'`api.js` ne le connaît pas. Elle était **déjà** en
retard de deux codes avant cette task (26 entrées pour 28 valeurs) ; elle en compte trois de retard
aujourd'hui, et un code inconnu s'y affiche **en forme brute** — bruyant, jamais silencieux, ce que
son propre docblock prévoit. Le rattrapage est une passe de JS, que la décision du 2026-09-03 place
hors périmètre.

## Hors périmètre — confirmé au terme de la task

Tout ce que le cadrage nommait le reste, et **deux lignes ont changé de motif** :

- **`Stargazer`** (ven-098-166) reste dehors, mais **pas pour la raison annoncée** : l'artefact ne
  porte aucune origine du tout, donc ce n'est pas `CostModifierShape` qu'il faut ouvrir mais la
  **grammaire** (`#stargazer`) ;
- **les rejeux dont `play` n'est pas la dernière instruction** restent dehors, et la pile de
  continuations que le cadrage craignait n'a **jamais eu d'occupant** : ce qui retient les 16 est
  au-dessus du nœud `play`, jamais son rang (`#zero-occupant`).

Inchangés : `Kennen` (accorder Flow à une carte au Trash) ; `Endless Riches` (une permission globale
`static:permission`) ; 829.1.c.3 (plusieurs Flow, aucun occupant) ; `Vi, Destructive` et
`Last Rites` (recycler depuis le Trash comme coût) ; `unemitted_event: recycle` ; **tout JS/CSS**.

**Et TROIS ouvertures sont nommées plutôt que promises**, chacune avec ce qui la débloquerait :

| Ce qui reste | Ce qui le débloquerait |
|---|---|
| l'exécuteur de rejeu (⚖️ n°2) | qu'un des trois obstacles de `#zero-occupant` tombe — `PlayEffectShapeTest` rougira ce jour-là |
| le Trash qui ÉCOUTE (⚖️ n°4) | le sujet de déclenchement d'`Immortal Phoenix` (`trigger_subject_unknown`), un travail de **grammaire** |
| le Bannissement servi par la projection | un écran qui doive le montrer — la donnée est dans `state`, pas dans `projection` (`#http`) |

