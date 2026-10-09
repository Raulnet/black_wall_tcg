# Task 135 — JOUER depuis la face cachée (811.1.b/d, 811.6, 421.3) : sans coût de base, à ce Battlefield, dans les fenêtres de Réaction — et les sept écoutantes « *from face down* »

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 10 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-16, plan 21 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS d'avance par Raulnet
(2026-09-16, « ok cadre le plan 21, on suit les recommandations en A »).** Zéro JS/CSS. **Un
schéma de partie monte, AVEC son ADR écrit dans la task** : `chain.items[].origin` gagne une
valeur. **Dépend de la 134** (une carte doit pouvoir être cachée pour être jouée depuis là).

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `a67d6880`, 2026-09-16)

```
811.1.b.   … Beginning on the next turn, this gains [Reaction] and you may play this, ignoring
           its base cost.
811.1.c.3. Playing a card from facedown (or "from Hidden") does open a chain.
811.1.d.   Some choices made while playing a card from Hidden are restricted to the battlefield
           where it was hidden. A card cannot be played from Hidden if it is a spell with no
           valid targets under these restrictions.
811.1.d.1. A hidden permanent must be played to that battlefield.
811.1.d.1.a. This includes hidden gear, and overrides the normal restriction that gear have in
           only being allowed to be played to base.
811.1.d.2. If a hidden spell or a play effect of a hidden permanent chooses any targets, those
           targets must be chosen from among options at that battlefield, unless the ability
           explicitly restricts targeting in a way that makes this impossible.
811.1.d.2.a. Each target is treated separately and individually when processing this rule.
811.1.d.3. If a hidden spell or a play effect of a hidden permanent causes you to play a unit,
           you must choose to play that unit at that battlefield.
811.2.     Abilities and instructions of hidden cards other than the choices listed above
           function as normal.
811.6.     A card that is Hidden gains Reaction while facedown or played from facedown, and may
           be played any time a card with Reaction may be played as a result.
811.6.a.   The property is granted to the card in its facedown state, and is not publicly known.
421.3.     Cards that are facedown at Battlefields have their gameplay properties and permissions
           defined by the effect that put them there.
```

### Les écoutantes — 7 + 4 cartes, une restriction d'ORIGINE que rien ne lit

| Famille | Carte | Le texte | La restriction (`subject.restrictions[]`) |
|---|---|---|---|
| `unsupported_trigger_restriction:origin` (7) | `Black Market Broker` (sfd-121-221) | *When you play a card from face down, play a Gold gear token exhausted.* | `{kind: origin, origin: facedown}` |
| | `Edge of Night` (sfd-139-221, gear `[Hidden]`) | *When you play this from face down, attach it to a unit you control here.* | `facedown` — et un `attach` (434, écrit) sur « *here* » (359.3.f.1) |
| | `Ember Monk` (ogn-167-298) | *When you play a card from [Hidden], give me +2 [M] this turn.* | `{origin: hidden}` — la même chose sous l'autre mot |
| | `Heart of the Tempest` (ven-197-166, -155, Legend) | *When you play a card from anywhere other than your hand, empower me.* | `{origin: not_hand}` — Trash (65), Champion Zone, Bannissement (94) ET face cachée |
| | `Katarina, Reckless` (unl-023-219) | *When you hide a card, ready me. / When you play a card from face down, deal 2 to an enemy unit.* | la seconde capacité, `facedown` |
| | `Tornado Warrior` (ven-099-166, `[Hidden]`) | *When you play me from face down, you may empower something here. Disempower it at end of turn.* | `facedown` — puis un `disempower` (442) retardé, **sans handler d'effet** (`effect:disempower`, 5 nœuds) : butera là, à nommer |
| `alt:0:origin` (4) | `Teemo, Strategist` (ogn-121-298, -a, sfd-230, -star, `[Hidden]`) | *When I defend or I'm played from [Hidden], reveal the top 5 cards of your Main Deck. Deal 1 to an enemy unit here for each card with [Hidden], then recycle them.* | la SECONDE clause (95, `alternatives[]`) — `hidden` ; puis un compte de `[Hidden]` parmi les révélées (811.5, une caractéristique) |

## Ce qui existe, `fichier:ligne`

- la 134 : `Game/Action/Hide`, `CardInstance::$hiddenAtTurn`, `Battlefield::$facedownZone`,
  `GameEvent::CardHidden`, la projection `battlefields[].facedown` ;
- `ChainItem::$origin` (`ZoneId`, 419.1.a — `Hand`, `ChampionZone`, `Trash` 1.32, `Banishment`
  1.41 ; `ChainItem.php:150,548`, `ZoneId::from()` LÈVE) ; `PlayCard::fromOrigin()` /
  `originZone()` (un `match` qui lève, `src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md#la-troisieme-origine`) ; `ZoneId::FacedownZone`
  existe (`:29`) ;
- `LimitedPlay` (88 — `ignoresCost` met la composante de base à ZÉRO en tête du Total Cost,
  356.1.b, les surcoûts 356.3 restant dus ; la 355.2.a et `PlayDestinations`) ;
  `PlayPermissions::forbids()` (100, un FILTRE sur les Locations offertes) ; `GrantedPermission`
  (93, une Location de PLUS — la 811.1.d.1.a pour un gear) ;
- `RiftboundEffectCompiler::isReaction()` `:1170`, `wouldHaveReaction()` `:1219` (la 811.6 nommée
  depuis la 29 : « *une carte cachée qui gagne le mot-clef* » — la lecture surchargée d'`[Ambush]`
  822.1.b) ; `ActivationPermission` (les trois fenêtres, 338.1.a, 347.1) ; `RiftboundSeatOffer`
  (l'offre d'une fenêtre : `ReactionView`, `ShowdownView`) ;
- `RiftboundTargetView::admits()` (le lecteur unique d'une candidate) ; `TargetRequirement` (la
  132 y ajoute `excludes` et `maximum`) ; `RiftboundTargetChoice::satisfiable()` (355.8) ;
- `RiftboundTriggerDetector` (les restrictions de sujet : `turn_owner`, `window`, `ordinal`,
  `event_qualifier` lus — `origin` et `designation` nommés non lus, `#la-nieme-fois`) ;
  `TriggerListener` `#alternatives` (95) ;
- `.agent/database.md` (le tableau des versions), `docs/adr/0000-format-des-adr.md`.

## Spécification — deux tranches, un commit chacune

### T1 — le jeu depuis la face cachée

1. **⚖️ n°1 — une carte cachée depuis un tour antérieur est OFFERTE en `play:`, sans coût de
   base, vers son Battlefield, dans les trois fenêtres** : **option A** — l'offre gagne
   `play:{instance}:battlefield:{n}` pour chaque carte de `facedownZone` dont `hiddenAtTurn <
   turnNumber` (811.1.b « *beginning on the next turn* ») : en Main Phase (353) **et** dans les
   fenêtres de Réaction (338.1.a) et de Showdown (347.1), parce que la carte a `[Reaction]` face
   cachée (811.6 — lu par `wouldHaveReaction()` sur l'ÉTAT « est dans une FacedownZone », jamais
   stocké, la 811.6.a le faisant privé) ; le prix passe par le chemin `ignoresCost` de la 88
   (356.1.b — zéro à la composante de base, les surcoûts 356.3 dus, `[Deflect]` compris) ; la
   destination est FORCÉE à ce Battlefield (811.1.d.1 — un permanent, gear compris, 811.1.d.1.a :
   une Location que la 355.2.a n'offre pas à un gear, donc un accord de la 93 posé par l'ORIGINE
   et non par une passive) ; un sort n'entre nulle part (359.3.d). **Option B** — n'offrir qu'en
   Main Phase et nommer la 811.6 : le mot-clef gagné est la moitié de ce que cacher vaut.
2. **Les cibles d'une carte jouée depuis la face cachée sont bornées à ce Battlefield**
   (811.1.d.2, par cible — 811.1.d.2.a) : `TargetRequirement` reçoit une borne de LIEU posée par
   l'origine (la forme d'`is_at_my_battlefield` avec un index), lue par `admits()` **sauf** si la
   contrainte de la carte l'exclut explicitement (« *at another location* », « *at base* » — la
   clause « *unless … impossible* ») ; la 355.8 refuse alors la carte si aucune cible ne reste
   (811.1.d, dernière phrase) ; un `play` niché (811.1.d.3, la 88) reçoit la même borne comme
   destination. Le reste fonctionne « *as normal* » (811.2).
3. **⚖️ n°2 — l'ORIGINE est une valeur de plus de `chain.items[].origin`, et c'est un schéma** :
   **option A** — `ChainItem::$origin` gagne `ZoneId::FacedownZone` (le vocabulaire fermé le
   porte déjà, la relecture LÈVE sur un inconnu) ; **la version monte** (`Boardgame::SCHEMA_VERSION`,
   la suivante de celle de `main` au lancement) **avec son ADR** (« ce qu'un payload de la version
   précédente signifie : aucune carte n'a été jouée depuis la face cachée » — la stance des 1.32 et
   1.41, une valeur de plus dans un champ existant monte la version, ADR 0023). `PlayCard::originZone()`
   gagne la branche (une reprise 444.2.a rend la carte à sa FacedownZone, 358.5). La 421.4 : jouer
   depuis la face cachée RÉVÈLE (la carte est décrite sur la Chain, 328). Les restrictions
   `origin: facedown` et `origin: hidden` (la même chose, 811 — deux mots) se lisent sur `ChainItem::$origin`
   au cri de `card_played` (419.4.a), et `origin: not_hand` = toute origine sauf `Hand` (Trash,
   Champion Zone, Bannissement, face cachée — les quatre existent). **Option B** — un booléen
   `fromFacedown` à côté : deux champs pour une question.
4. Cartes : `Black Market Broker` (un Gold token exhausted, 123 + 85), `Ember Monk` (+2 this
   turn), `Katarina` (2 dégâts, une cible), `Heart of the Tempest` (`empower`, 441 — écrit), `Edge
   of Night` (`attach` « *here* » — 434, 359.3.f.1), `Teemo` (la seconde clause — `alternatives[]`
   95 — puis un compte de `[Hidden]` parmi 5 révélées : 811.5 est une CARACTÉRISTIQUE lue sur
   l'imprimé ; si le `for each` n'est pas lisible, refus par son nom), `Tornado Warrior` (le
   `disempower` retardé bute sur `effect:disempower` sans handler — **nommé, pas écrit**). Chaque
   non-entrante par son nom.
5. **La politique CPU ne joue rien depuis la face cachée** parce qu'elle ne cache jamais (134,
   ADR 0065) — l'aveu est double et publié ; `first_reaction` / `first_showdown_play` verraient
   l'offre sur un plateau monté à la main, et un test l'exerce.
6. Tests : une carte cachée au tour N n'est PAS offerte au tour N, l'est au tour N+1 en Main Phase
   ET dans une fenêtre de Réaction ; le prix est zéro plus les surcoûts ; une unité cachée entre à
   CE Battlefield (jamais à la Base, jamais ailleurs), un gear caché aussi (811.1.d.1.a) ; un sort
   caché qui cible ne voit que ce lieu, et « *at another location* » lève la borne ; un sort caché
   sans cible à ce lieu n'est pas offert ; `origin: facedown_zone` sur l'item, révélé aux deux
   sièges ; une reprise rend la carte face cachée ; Ember Monk +2, Heart of the Tempest empowered
   depuis le Trash ET depuis la face cachée, Black Market Broker pose un Gold exhausted ; un payload
   de la version précédente se relit.

### T2 — la mesure

7. `make effects-coverage` avant/après (relire l'état réel de `main`), la somme close des onze, le
   backlog ; **deux paires CPU**, 30 parties, graines 1..30, `php -d memory_limit=4G` : Lux/Garen
   (**14-16, 17 226 pas**) et une paire qui porte Ember Monk, Black Market Broker ou Heart of the
   Tempest (la Legend `not_hand` entrera par le Trash/Champion Zone sans Hide) ; 0 gel ; le compte
   de `card_played` par origine. **`make db-e2e` dans la batterie.**
8. Documentation : ce dossier ; l'ADR ; `.agent/database.md` ; `.agent/moteur.md` — `#jouer-depuis-la-face-cachee`
   (la 811 au présent, `#la-troisieme-origine` gagne une CINQUIÈME), `#plus-de-legalactions` ;
   `.agent/routing.md` (`chain.items[].origin` gagne `facedown_zone`) ; `.agent/plateau.md` — la
   porte navigateur d'un `play:` depuis la case Hidden N'EXISTE PAS (zéro JS, la forme de
   `#predire-au-navigateur`) ; `make measures-index`, `make adr-index`, `make rules-index GAME=riftbound`.

## Hors périmètre — nommé

- **`disempower` comme effet** (442, 5 nœuds sans handler) — Tornado Warrior le nomme ;
- **la 107.3.b.1** ; **Hostile Takeover** (130 — son schéma « surveillé / visé ») ;
- **une politique CPU qui cache ou joue depuis la face cachée** — ADR 0065 ; **le rendu** —
  remontée consignée.

<a id="mesures"></a>
## Mesures

**Livrée le 2026-09-16**, deux tranches, deux commits. Les deux ⚖️ sont en **option A**, comme
confirmés d'avance.

### La couverture — SIX entrantes, et cinq cartes qui descendent d'une couche

`make effects-coverage`, avant et après, sur les 1 180 artefacts :

| | jouables | sans effet | refusées | inertes |
|---|---|---|---|---|
| avant (`dcf0619b`) | 106 | 541 | **533** | 4 |
| **après** | 106 | **547** | **527** | 4 |

**Les ONZE entrées de `unsupported_trigger_restriction` sont fermées** — la famille passe de **19 à
8** (`participant ×5`, `designation ×3`), et `origin ×7` comme `alt:0:origin ×4` ont disparu. Douze
artefacts portaient la restriction ; onze la portaient en **premier** refus, et le douzième
(`unl-141-219`, `Evelynn, Entrancing`) butait déjà sur `unsupported_keyword: backline` (826) — il
n'a donc jamais compté dans les onze, et la famille des mots-clefs vaut **20 avant comme après**.

<a id="somme-close"></a>
### La somme close des onze

| Carte | Ce qu'elle écrit | Où elle va |
|---|---|---|
| `Black Market Broker` (sfd-121-221) | « *When you play a card from face down, play a Gold gear token exhausted* » | **ENTRE** |
| `Edge of Night` (sfd-139-221) | « *When you play this from face down, attach it to a unit you control here* » | **ENTRE** |
| `Ember Monk` (ogn-167-298) | « *When you play a card from [Hidden], give me +2 [M] this turn* » | **ENTRE** |
| `Kennen, Heart of the Tempest` (ven-197-166) | « *When you play a card from anywhere other than your hand, empower me* » | **ENTRE** |
| `Kennen, Heart of the Tempest` (ven-155-166) | la seconde impression | **ENTRE** |
| `Katarina, Reckless` (unl-023-219) | « *When you play a card from face down, deal 2 to an enemy unit* » | **ENTRE** |
| `Tornado Warrior` (ven-099-166) | « *… you may empower something here* » | `targeting_effect: optional:empower:filter:no_type` |
| `Teemo, Strategist` (ogn-121-298) | un compte de `[Hidden]` parmi cinq révélées | `unsupported_node: count:filter:no_type` |
| `Teemo, Strategist` (ogn-121a-298) | idem | idem |
| `Teemo, Strategist` (sfd-230-221) | idem | idem |
| `Teemo, Strategist` (sfd-230-star-221) | idem | idem |

**ÉCART AU CADRAGE, nommé** : le cadrage annonçait que `Tornado Warrior` buterait sur
`effect:disempower` (442, sans handler). Elle bute **une couche plus haut** — son « *you may empower
something here* » décrit une population par sa seule Location (355.10.b) et **sans aucune
classification**, donc le `disempower` retardé n'est jamais atteint. La prédiction était juste sur le
camp et fausse sur la profondeur, ce qui est exactement ce qu'un cadrage ne peut pas savoir avant de
lever le refus du dessus.

Les quatre `Teemo` tombent là où le cadrage l'annonçait mot pour mot : « *si le `for each` n'est pas
lisible, refus par son nom* ». `count:filter:no_type` passe de **2 à 6**.

### Le backlog des mécaniques

`unsupported_trigger_restriction:origin` **quitte le tableau** ; `count:filter:no_type` y entre au
**second** rang (6 cartes, 6 en seul obstacle, 0 partagé), derrière `choose:unrecorded_restriction`.
Le compte des déclencheurs neutralisés ne bouge pas — **4 avant comme après** (`might_changed ×3`,
`card_seen_while_looking ×1`) : cette task n'a levé aucun `UnemittedEvent`, elle a donné un
**lecteur** à une circonstance dont le fait existait déjà.

<a id="cpu"></a>
### Deux paires CPU contre CPU, 30 parties, graines 1..30

`php -d memory_limit=4G bin/console riftbound:game:measure --runs=30`, sur une base jetable montée
comme `db-test` **plus** `decks:import`, détruite après la mesure.

| Paire | Victoires | Pas | Demi-tours (min/max/moy/σ) | Terminées | Gels |
|---|---|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` (référence) | **11 / 19** | **18 369** | 17 / 33 / 21.8 / σ 4.0 | 30/30 | **0** |
| `Teemo Turbo Tempo` / `Kennen Miracle Yt` — **avant** | 17 / 13 | 15 315 | 17 / 33 / 22.2 / σ 4.2 | 30/30 | 0 |
| `Teemo Turbo Tempo` / `Kennen Miracle Yt` — **après** | **16 / 14** | **15 343** | 17 / 33 / 22.1 / σ 4.8 | 30/30 | **0** |

**La paire de référence est IDENTIQUE au chiffre près** — 11-19 et 18 369 pas, ce que le cadrage
annonçait —, et il fallait qu'elle le soit : aucune de ses deux listes ne porte l'une des six
entrantes, donc une cinquième origine et une circonstance de plus n'y déplacent rien.

**La seconde paire est mesurée DEUX FOIS**, et c'est elle qui montre les entrantes au travail :
`Teemo Turbo Tempo` porte deux `Ember Monk`, `Kennen Miracle Yt` porte la Legend
`Kennen, Heart of the Tempest`. La trajectoire diverge, et l'écart se lit dans les effets résolus —
`empower` passe de **0 à 35** (la Legend, sur les plays qui ne viennent pas de la main) et
`attach` de 199 à 161, une conséquence de parties qui ne sont plus les mêmes.

<a id="origines"></a>
### `card_played` par ORIGINE, sur les deux paires

Lu dans `session_decisions.detail.origin`, une ligne par acte de jeu **accepté** :

| Paire | `hand` | `champion_zone` | `trash` | `facedown_zone` |
|---|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 1 016 | 45 | 0 | **0** |
| `Teemo Turbo Tempo` / `Kennen Miracle Yt` | 673 | 0 | 27 | **0** |

**La cinquième colonne vaut ZÉRO, et c'est le résultat attendu** : jouer depuis la face cachée
suppose d'avoir caché, et **aucune politique CPU ne cache**
([ADR 0065](../adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)). La
quatrième, elle, est ce que la Legend `not_hand` écoute — 27 plays depuis le Trash sur la seconde
paire, 45 depuis la Champion Zone sur la première.

<a id="laveu"></a>
### L'aveu est DOUBLE, et il est chiffré

| | `Lux` / `Garen` | `Teemo Turbo Tempo` / `Kennen Miracle Yt` |
|---|---|---|
| `hide:` **offerts** | 0 | **390** (sur **26** des 30 parties, **10** cartes distinctes) |
| `hide:` **joués** | 0 | **0** |
| `play:` depuis une face cachée | 0 | **0** |

La première ligne est un fait du **corpus** (aucune des deux listes de référence ne porte de
`[Hidden]`), la deuxième un fait de la **politique**, la troisième une **conséquence** de la
deuxième : le mécanisme est écrit, s'énumère et se joue par le chemin de l'humain, et ce qu'un siège
**décide** est un produit du plan de jeu et des simulations. C'est l'aveu de la task-134 prolongé
d'un cran — elle mesurait « offert, jamais joué », celle-ci ajoute « donc jamais rejoué ».

### `make db-e2e` — vert, aucun geste de plus

Les **huit** scénarios pré-montés se rejouent à graine inchangée, sans qu'une ligne ait été ajoutée
à `StagedScenario` :

| Scénario | Pas | Scénario | Pas |
|---|---|---|---|
| `attaque-cible` | 361 | `equipement-offert` | 126 |
| `capacite-offerte` | 186 | `main-phase-runes` | 17 |
| `cible-attendue` | 146 | `marchand-bouge` | 58 |
| `defausse-attendue` | 19 | `move-et-showdown` | 140 |

Les huit comptes sont **identiques** à ceux de la task-134, et c'est ce qui était attendu : les six
entrantes ne figurent dans aucune des listes que ces plateaux jouent, et une origine de plus ne
déplace aucun pas tant que personne ne cache. Les tasks 85, 86, 128 et 133 avaient chacune payé un
geste de plus ; celle-ci n'en paie aucun, comme la 134.

### Ce qui a rougi, et ce que ça a appris

**Le Cleanup a retiré la carte cachée du premier plateau de test, et il avait raison** : la 323.6
(190.4.c) retire le contrôle d'un Battlefield qu'aucune Unit n'occupe, et la 107.3.d retire alors la
carte de sa Facedown Zone **en la révélant** (421.4). Un plateau de test à Battlefields contrôlés
mais **vides** n'existe donc pas plus d'un Cleanup, et `becomesOutstanding()` en déclenche un à
chaque pose et à chaque reprise (319). La garnison des tests est une **règle** et non du décor.

**Une REPRISE perdait le tour d'arrivée**, et le refus de la 1.50 l'aurait attrapé au premier
snapshot : `CardInstance::moveTo()` effaçait `hiddenAtTurn` en partant pour la Chain, donc la 358.5
rendait la carte à sa Facedown Zone **sans** tour — un état que `fromArray()` refuse de relire. La
**Chain** est désormais la seule autre zone qui le garde, et le test est écrit sur la zone
d'**ARRIVÉE** plutôt que sur celle de départ, ce qui le rend vrai dans les deux sens sans une
seconde condition.

**Trois tests de corpus ont dû être RELUS plutôt que corrigés** : les deux listes jouables gagnent
`ogn-167-298`, `sfd-121-221` et `sfd-139-221`, la table des `optional` gagne une ligne **sans en
perdre aucune** (38 → 39, le mouvement inverse des dix lignes précédentes — une carte entrée une
couche plus haut *arrive* dans cette table), et
`RiftboundTriggerDetectorTest::test_a_refusal_names_the_rank_of_the_clause_that_blocks` a changé
d'**exemple** : sa seconde clause portait un `origin`, que le moteur lit désormais, donc elle porte
un `participant` (434.1.a.1), ce qui reste illisible.

### La batterie

| Geste | Résultat |
|---|---|
| `make db-test` puis `make test` | **3 470** tests (3 451 avant, **+19**), 60 429 assertions, OK |
| `make stan` | No errors |
| `make cs-check` | 0 fichier |
| `make test-suites-check` | chaque test dans exactement une suite |
| `make db-e2e` | 8 scénarios montés, aucun geste de plus |
| `make rules-index GAME=riftbound` + `make rules-check` | OK |
| `make check-anchors` | 0 cassée |
| `make effects-coverage` | **106 / 547 / 527**, inertes 4 |

### Ce qui reste hors périmètre, nommé

- **la 811.1.d.2 appliquée à la DÉCLENCHÉE DE POSE d'un permanent caché** — « *a hidden spell or **a
  play effect of a hidden permanent*** ». Son item est une **capacité**, dont l'`origin` est `null`
  (419.1.a n'a pas de sujet) et dont la source est déjà sur le Board sans son tour d'arrivée (124.1) :
  le porter demanderait un champ sur `PendingTrigger` (schéma 1.24), donc une **seconde** montée de
  schéma que le cadrage borne à une. Quatre cartes du corpus y tombent — `Blastcone Fae`,
  `Windsinger`, `Mischievous Marai`, `Edge of Night` —, dont **trois** bornent déjà leur cible par un
  « *here* » (359.3.f.1) ou par le lieu de l'attache ; seule `Blastcone Fae` (« *give a unit -2 [M]*
  ») fait donc offrir **plus** que la carte, et aucun siège CPU n'y mène ;
- **la 811.1.d.3** (« *causes you to play a unit … at that battlefield* ») — **zéro occupant
  exécutable** : aucun sort `[Hidden]` du corpus ne compile aujourd'hui, donc le chemin n'existe pour
  personne. Ce qui le débloquera est une carte, pas une ligne ;
- **le `disempower` comme effet** (442, 5 nœuds sans handler) — `Tornado Warrior` le nomme, une
  couche sous le refus qu'elle porte ;
- **le rendu** — la porte navigateur d'un `play:` depuis la case Hidden n'existe pas, et la remontée
  est consignée (`src/Plugin/Riftbound/.agent/plateau.md#jouer-une-carte-cachee-au-navigateur`). Zéro ligne de JS ni de
  CSS ;
- **une politique CPU qui cache ou qui joue depuis la face cachée** — ADR 0065, et l'aveu est
  chiffré ci-dessus.
