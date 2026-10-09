# Task 61 — Trois *Triggered Ability keywords* de plus : `[Hunt]` (823), `[Quick-Draw]` (819), `[Vision]` (817)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 17 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-03, PREMIÈRE task du plan 6 (réserve du plan 5) — affectée à OPUS**
(`opus-moteur`, effort medium). **Discipline de contexte** : jamais un fichier >400 lignes ni une
sortie volumineuse en entier ; `grep`/`sed -n` par tranches ≤ 80 lignes ; coverage par
`--format=json --output=fichier` + script filtré ; `make test` par `tail -6`. **Règle transverse** :
rejoue la mesure d'entrée ; contradiction de périmètre → arrêt et rapport. **Sa remesure s'écrit
dans `.agent/mesures.md`** avec un renvoi d'une ligne dans `.agent/moteur.md`. **Trois tranches,
une par mot-clef, dans cet ordre** — chacune se livre et se mesure seule.

## Le fait

```
823.1.   Hunt is a Triggered Ability keyword.        823.1.c.1. "When I Conquer or Hold, my controller gains X XP."
729.     XP is a resource … 729.2. Public Information.   730.1. To Gain XP, increase the value of XP marked on the Player.
819.1.   Quick-Draw is a Triggered Ability keyword. It is also a Permissive keyword.
819.1.a. present on Gear with Equip abilities.  819.1.b. Cards with Quick-Draw have Reaction inherently.
819.1.c. allows cards to be played and Attached using Reaction timing.   819.2. no effect beyond the first.
817.1.   Vision is a Triggered Ability keyword.     817.1.b. "When this is played, predict."
817.1.c. The trigger is the permanent entering the Board.   817.2. Multiple instances trigger separately.
436.1.   Predicting a card is the act of looking at a single card from the top of the Main Deck and
         choosing whether or not to Recycle it.   436.1.a. … recycles ANY NUMBER of them …
```

La task-57 a ouvert la **cinquième famille** de `GrantableKeyword` — `TriggeredKeyword`, nommée
par sa nature (816.1 « *Triggered Ability keyword* ») — et son mécanisme : une capacité
**synthétisée** par le moteur depuis la caractéristique (`RiftboundTriggerDetector` +
`RiftboundEffectCompiler::compileKeywordAbility()`), un item de Chain à `abilityIndex: null` et
`sourceKeyword`, schéma 1.29. Six mots-clefs du règlement partagent cette nature ; `Temporary` est
écrit, `Deathknell` l'est autrement (808, la capacité est dans l'artefact). Cette task écrit les
trois dont **le mécanisme est prêt** et dont seul l'EFFET manque : Hunt (un handler `gain_xp`),
Quick-Draw (rien — `attach` existe, la cible d'une déclenchée existe), Vision (un handler `predict`
et une question). Le quatrième, `Weaponmaster` (821, 18 cartes), dépend de la task-59 (821.1.c.2 :
« *as modulated by any abilities that alter Equip costs* ») et du pas de désignation de la 58 :
**hors périmètre nommé, task suivante.**

## Mesure d'entrée (2026-09-03, `main` `c37be79`, coverage 31/180/969, inert 7 — à REJOUER)

| Mot-clef | Imprimé / accordé (artefacts) | Refus `unsupported_keyword` | Handler manquant | Notes |
|---|---|---|---|---|
| `hunt` | 16 / 0 | 15 | `gain_xp` (`unsupported_effect` ×10, dictionnaire `OTHER`, sans règle) | 12 des 16 portent aussi `[Level X]` (824) — un `static` à condition `comparison` sur `stat_ref xp of self` |
| `quick_draw` | 4 / 2 | 4 | aucun | les 2 accordés le sont par `Jax, Unmatched` à « *each Equipment in your HAND* » — une passive sur une zone hors Board |
| `vision` | 13 / 2 | 13 | `predict` (`unsupported_effect` ×11 — dont `Diana, Lunari`, task-60) | les 2 accordés : `Gemcraft Seer` (« *other friendly units have* ») et `Forecaster` (« *your Mechs have* », un tag) |

**Le texte entre parenthèses est le RAPPEL du mot-clef, jamais une règle de carte** (précision
Raulnet, 2026-09-03) : « *(When you play me, look at the top card of your Main Deck. You may recycle
it.)* » est la définition de `[Vision]`, et `[Vision 2]` voudrait dire « regarde les deux premières,
recycle celles que tu veux ». La grammaire le range déjà dans `reminderText` sans le parser
(`KeywordAbilityResolver`, `AstAssembler`) — un test le tient. Le moteur lit le **mot-clef et sa
valeur**, jamais le rappel : `[Hunt 2]`/`[Hunt 3]` existent au corpus (6 + 1), `[Vision]` y est
toujours nu (13, `value: null`) — X vaut 1 quand il est omis (436.3.a, et le rappel de `[Hunt]`
« *gain 1 XP* »), et **tout ce qui suit est écrit pour X**, pas pour 1.

**`Player::$xp` EXISTE (`Player.php` ligne 40) avec un lecteur (`xp()`) et AUCUN écrivain** dans
`src/` — le champ est en avance sur son producteur, le cas d'`attachedToInstanceId` avant la
task-30. **`Recycle` existe** (`Game/Action/Recycle`), le regard sur le dessus du Main Deck aussi
(la pioche). Les émetteurs `conquered` (469.1) et `held` (469.2) existent (task-40 T2 / task-04) ;
`conquered` porte des **participants** (466.3.c), `held` — à MESURER.

## Références

`TriggeredKeyword`/`GrantableKeywords` (la cinquième famille, task-57), `compileKeywordAbility()`
(le `match` à UN cas), `RiftboundTriggerDetector` (la synthèse depuis `KeywordsResolver`, l'oreille
sur `beginning_phase_started`), `ChainItem::$sourceKeyword`, `Game/Action/Attach` (434, task-30),
`Game/Action/Recycle` (416), `Player::$xp`/`xp()`, `RiftboundEffectCompiler::isReaction()` et
`wouldHaveReaction()` (la surcharge d'Ambush — 822.1.b — le modèle d'une Reaction INHÉRENTE),
`RiftboundPlayableCard::forReactionWindow()` `#ambush`, `EmittedEvent::$participantInstanceIds`,
`ScoreHolds` (469.2, l'émetteur `held`), `AwaitingKind::Choice` et `RiftboundDiscardChoice` (la
question masquée de la 422.1.a — la forme que Predict emprunte), `RiftboundOptionalBaseCost`
(`basecost:decline:` — DEUX actions dans une offre, task-52), `SuspendedResolution` (schéma 1.15,
le rang et le compte dû), `ExecutableEffectTest` (l'exception NOMMÉE pour un handler dont la règle
n'est pas une Game Action 4xx — précédent `return`, task-53), `RiftboundSessionProjection`
(`seats[i]`), `docs/tasks/task-52-les-you-may.md#remontee-dixieme-kind`. Règles : 817, 819, 823,
729-731, 436, 416, 434, 469, 355.5.b, 383.4.e, 813.

## Spécification

### T1 — `[Hunt]` (823) : le premier écrivain de l'XP

1. **Synthèse** : `TriggeredKeyword::Hunt` (valeur X lue de l'imprimé — `KeywordsResolver` sait
   lire une valeur, c'est `[Assault X]`), oreille sur **`conquered` ET `held`** (823.1.b « *both a
   Conquer and a Hold effect* ») pour un permanent qui est **participant** du fait : « *When **I**
   Conquer or Hold* » se lit sur `participantInstanceIds`, la forme de `combat_won` (`Nidalee`) —
   jamais sur la source (le Battlefield). Si `held` ne porte pas ses participants (les unités
   présentes au Battlefield tenu, 469.2), les lui donner — zéro schéma, la file n'est jamais
   sérialisée. Multiples instances : 823 ne dit pas « redondant » → chacune part (la stance 817.2
   pour Vision) ; mesurer si une carte en porte deux.
2. **Handler `gain_xp`** (730.1) : `Player::$xp += X` sur le CONTRÔLEUR de la source — un effet
   qui nomme un joueur et aucun objet (le précédent `draw`). Sa règle n'est PAS une Game Action
   4xx : `ExecutableEffectTest` gagne une exception NOMMÉE citant 730.1, jamais un motif relâché
   (précédent `return`/124.1). Compléter l'entrée du `EffectDictionary` (règle 730.1, catégorie).
3. **L'XP est PUBLIC (729.2)** → `projection.seats[i].xp`, servi aux deux sièges, toujours
   présent (`0` est un fait). **Aucun pixel** : remontée au design (`.agent/plateau.md`), zéro JS.
4. **Ce qui entre et ce qui ne le fait pas, mesuré** : sur les 16, celles dont Hunt est le SEUL
   obstacle entrent (`Voracious Gromp` est la candidate nue) ; les 12 à `[Level X]` tombent PLUS
   PROFOND sous `static:condition:comparison` — et c'est le travail SUIVANT nommé : une comparaison
   sur une **ressource du joueur** (`stat_ref xp of self`) est un `BoardPredicate` que le plateau
   sait désormais honorer, donc `[Level]` (824) devient écrivable le jour où l'XP a un écrivain.
   Ne PAS l'écrire ici : c'est une passive conditionnelle (task-43 T2 a refusé la portée `self`
   pour une raison DATÉE — la relire avant de rouvrir).

### T2 — `[Quick-Draw]` (819) : une Reaction inhérente et un attach synthétisé

5. **Permission** : 819.1.b fait de Quick-Draw un `[Reaction]` inhérent → `isReaction()` gagne un
   second lecteur DANS LA MÊME méthode (la stance d'Ambush : « *une surcharge du même lecteur et
   jamais un second* », ⚖️ n°2 task-28) — lu sur la caractéristique (imprimé OU accordé), jamais
   par un nom de carte. La 813 s'applique ensuite telle quelle (fenêtre 338.1.a, Showdown 347.1).
6. **Synthèse** : `TriggeredKeyword::QuickDraw`, oreille sur `card_played` de la source elle-même
   (« *When you play it* », 383.4.a Play Effect), effet **`attach` de la source à une unité que
   vous contrôlez** — `onSource` pour le gear (la forme de l'`[Equip]`, 818.1.b, 40 nœuds à
   `target: self`) et une `TargetRequirement` (unité, `controller: friendly`) pour le porteur, donc
   l'attente `target` d'une déclenchée (355.5.b, task-40 T3) quand plus d'une unité amie existe,
   rien quand il n'y en a qu'une (355.10.d.2), et la capacité **retirée** s'il n'y en a aucune
   (383.3.a.2 — le gear reste posé à la Base, non attaché). 819.2 : redondant → UNE capacité.
7. **Ce qui n'entre PAS** : `Jax, Unmatched` accorde Quick-Draw aux Equipment **en main** — le
   balayage des passives ne lit que le Board (363, `#chaque-ami`) et une caractéristique lue en
   main est une NATURE de plus (la 811.6 posait la même question pour Hidden) : refuser par son
   nom `static:target:zone:hand`, le dire, ne pas l'ouvrir. Les 4 imprimés (`Sterak's Gage`,
   `Cloth Armor`, `Long Sword`, `Spinning Axe`) entrent si leur `[Equip]` compile déjà — mesurer
   (`Spinning Axe` porte aussi `[Temporary]`, task-57 : deux mots-clefs synthétisés sur une carte,
   le premier cas — vérifier que `sourceKeyword` les distingue).

### T3 — `[Vision]` (817) et le handler `predict` (436)

8. **Synthèse** : `TriggeredKeyword::Vision`, oreille sur l'entrée sur le Board de la source
   (817.1.c « *the permanent entering the Board* » — `card_played` pour une carte jouée ; un token
   créé ou un objet `return`é ENTRE aussi : mesurer si un événement d'entrée existe, sinon
   `card_played` seul et le dire), effet `predict X` — X la valeur du mot-clef, 1 quand il est
   omis (436.3.a). 817.2 : chaque instance part
   SÉPARÉMENT (l'inverse de 816.2/819.2) — `Gemcraft Seer` + une unité qui l'imprime = deux
   capacités, et 817.2.b dit qu'elles verront la même carte si rien ne bouge entre les deux.
9. **⚖️ n°1 (tranché par la règle et le précédent — CONFIRMÉ par Raulnet le 2026-09-04 :
   troisième source de `choice`, aucun dixième `AwaitingKind`)** : Predict est une **décision** (« *choosing
   whether or not to Recycle* ») pendant une résolution, sur une information PRIVÉE (on regarde le
   dessus de SON deck). C'est la forme exacte de la 422.1.a — `AwaitingKind::Choice`, `detail`
   `{stepIndex, remaining, source, candidates}` masqué au siège attendu, candidates = les **X**
   cartes du dessus du Main Deck (recomputées depuis l'ordre du deck, RIEN à stocker :
   `SuspendedResolution` porte déjà le rang et le compte dû, schéma 1.15) — avec **une action de
   plus dans la même offre** : `predict:{stepIndex}:keep` (436.1.a « *any number … including
   zero* » — la sortie « je garde le reste », le précédent de `basecost:decline:` à la task-52).
   `choice:{step}:{instance}` recycle UNE des candidates (416, `Game/Action/Recycle`) et redemande
   sur celles qui restent tant que `remaining > 0` (422.5 pour la troisième fois) ; `keep` referme
   à tout moment, zéro recyclée compris. **Écrit pour X et non pour 1** : un `[Vision 2]` n'existe
   pas encore au corpus, mais la forme est celle de la famille (`[Hunt 2]`), et un handler qui ne
   saurait que 1 serait la machinerie à réécrire au premier Set. Les cartes gardées restent dans
   leur ordre — la 436.1.a laisse les remettre « *in any order* », une question d'ORDRE sans
   occupant (X = 1 partout au corpus), nommée hors périmètre et non écrite. **Ce n'est PAS la piste réfutée de la task-52
   T2** : la réfutation portait sur `target` (355.8, des objets du Board, où « aucune » aurait fait
   du mistargeting un vocabulaire de décision) ; ici la règle ÉCRIT que zéro est une réponse.
   `asksForACardInHand()` : la zone est le Main Deck et non la main — étendre le prédicat au sens
   « une zone PRIVÉE » (108.7 ET 108.2.a) et le renommer si son nom ment. Aucun dixième `kind`.
   **Politique CPU, un aveu** : `keeps_top_card` (ne recycle jamais) — hors `policyFor()`, le
   précédent d'`OptionalCostPolicy`. **Zéro JS** : le module `discard.js` répond à `choice:` par le
   glissé main → Trash, il ne connaît ni le deck ni `keep` — l'écart est DATÉ ici, la porte
   navigateur de Predict est une tranche de plateau à part.
10. **Handler `predict`** : les 11 nœuds `predict` du corpus (dont `Diana, Lunari` de la 60) le
    partagent — Vision n'est qu'un producteur de plus. 436.4 : moins de cartes que X → autant que
    possible, sans Burn Out (436.4.a). Règle 436 = Limited Action (436.2) : pas une 4xx non plus →
    exception nommée dans `ExecutableEffectTest`.
11. **Ce qui n'entre PAS** : `Forecaster` (« *your Mechs have Vision* », un tag — `static:target:
    filter:tags`, refus daté task-43 T3), `Gemcraft Seer` (« *other friendly units have Vision* » —
    entre par la couche Ability de la task-43 T3 SI `GrantableKeywords::from()` connaît `vision`,
    ce que la famille rend vrai : mesurer). Les écoutantes de `recycle` (`Karma, Channeler` — « *When
    you recycle one or more cards* ») gagnent un PRODUCTEUR fréquent : `unemitted_event: recycle`
    (2) est hors périmètre mais le noter — c'est la task-60 bis.

### Mesures de fin

Par tranche : coverage avant/après avec la somme close du mot-clef (16 / 4 / 13 — entrantes +
nommés + plus profond), `inert`, les deux listes de corpus, `GameEvent` inchangé (aucun émetteur
neuf attendu — vérifier `held` participants, zéro schéma). `game:measure` Lux/Garen graine par
graine + une paire par tranche choisie sur ce que le deck JOUE (balayer les 36 listes : les decks
`unl-` à Hunt pour T1, les Equipment à Quick-Draw pour T2, `Mystic Poro`/`Karma` pour T3) ; publier
l'XP gagné par partie, les attaches par Quick-Draw, les Predict posés et la part de `keep` (100 %
pour l'aveu, se publie). `make test`/`test-suites-check`/`stan`/`cs`/`rules-check`/**`db-e2e`**.
Documentation : dossier, **`.agent/mesures.md`** (`#duree-cpu-61-N`, `#hunt-remesure`,
`#quick-draw-remesure`, `#vision-remesure`) + renvoi `.agent/moteur.md`, `.agent/routing.md`
(`seats[i].xp` ; la TROISIÈME source de `choice` et l'action `keep`), `.agent/plateau.md` (deux
remontées : l'XP, la porte navigateur de Predict), `.agent/database.md` si un schéma monte (aucun
attendu), `EffectDictionary.json`, `CLAUDE.md` racine (bloc `effects:coverage`).

## Hors périmètre — nommé

`[Weaponmaster]` (821, 18 cartes — task-62, après la 59 : 821.1.c.2 lit une remise d'Equip, et
821.1.c « *choose a Card you control with the Equipment tag* » est un `choose` de la 58) ; `[Level X]`
(824, 12 cartes — la comparaison sur l'XP, écrivable après T1, à cadrer avec la relecture du refus
daté de la task-43 T2 sur la portée `self`) ; `spend_xp` (0 nœud) et les activations « *Spend 2 XP:* »
(`Crowd Favorite`, un coût non standard de la 357.2 payé en XP — task-29 T2 n'en connaît que trois) ;
la remise en ordre des cartes prédites (436.1.a, X > 1) ; les passives sur une zone hors Board
(`Jax`) ; `unemitted_event: recycle` (task-60 bis) ; tout JS/CSS.

---

## LIVRÉE — 2026-09-04

Trois tranches, une par mot-clef, commitées séparément :

| Tranche | Commit | Ce qui est écrit |
|---|---|---|
| T1 — `[Hunt]` (823) | `0d50db9` | `TriggeredKeyword::Hunt`, l'oreille sur `conquered` **et** `held` posée sur les **participants** (466.3.c), les participants donnés à `held` par `ScoreHolds`, le handler `gain_xp` (730.1), `projection.seats[i].xp` (729.2), `TriggeredKeyword::carriesAmount()` |
| T2 — `[Quick-Draw]` (819) | `23b4d76` | la Reaction inhérente lue dans `isReaction()` (819.1.b), la synthèse d'un `attach` sur le `card_played` de la carte elle-même (819.1.c), le porteur en **cible** (818.1.b.1) |
| T3 — `[Vision]` (817) + `predict` (436) | `30592a3` | `ExecutableEffect::Predict`, `SuspensionStage::Predict` (schéma **1.31**), `RiftboundPredictChoice`, l'action `predict:{rang}:keep` (436.1.a), `PlayCard::recyclePredicted()`/`keepPredicted()`, `PredictPolicy` + `keeps_top_card`, `TriggeredKeyword::Vision` |

### Ce que la task a écrit, et ce qu'elle a refusé

**Le sujet d'un déclenchement synthétisé change d'un mot-clef à l'autre, et c'est la seule chose à
ne pas confondre** : `[Hunt]` écoute un **participant** du fait (466.3.c — ce qui conquiert est une
unité, alors que `sourceInstanceId` porte le **Battlefield**, la localité que le « *here* » de la
359.3.f.1 compare) ; `[Quick-Draw]` et `[Vision]` écoutent la **source** (383.4.a, « *when you play
it* »). Deux sujets, un seul mécanisme — celui de la task-57.

**`gain_xp` et `predict` sont les deuxième et troisième handlers du dossier dont la règle n'est pas
une Game Action 4xx**, après `return` (124.1) : la 730 est une règle de **ressource**, la 436.2 fait
de Predict une **Limited Action**. `ExecutableEffectTest` porte deux exceptions **nommées** plutôt
qu'un motif relâché.

**`predict` est le SECOND effet à suspendre une résolution**, et l'axe est **distinct** de
`choosesFromHand()` plutôt que partagé. Trois choses les séparent, et confondre la troisième aurait
fait défausser une carte que personne n'a tirée :

| | 422.1.a — la défausse | 436.1 — la prédiction |
|---|---|---|
| **où** | la main (108.7) | le dessus du Main Deck (108.2.a) |
| **le geste** | défausser (422) | recycler (416) |
| **zéro** | interdit — la 422.4 impose « *as many as possible* » | **une réponse**, que la 436.1.a écrit (« *any number of them* ») |

**Rien des cartes regardées n'est stocké** : ce sont les `remaining` premières du Main Deck,
recomputées à chaque question. C'est **exact et ne peut pas vieillir** parce que recycler l'une
d'elles l'envoie au **fond** (416.1) — le dessus se referme tout seul, et le compte dû décroît du
même pas.

### Les écarts au cadrage, nommés

| Point du cadrage | Ce qui est écrit | Pourquoi |
|---|---|---|
| « aucun schéma attendu » | **le schéma monte à 1.31** | `suspended.stage` gagne `"predict"`. Une **valeur de plus dans un champ existant** est une montée comme une autre (ADR 0023, 0027, 0029, 0033), et c'est ce qui décide **quel énumérateur** répond sans recompiler l'effet — la seconde dérivation que ce dossier refuse partout |
| point 8, « l'entrée sur le Board » (817.1.c) | **`card_played` seul**, et l'écart est daté | aucun émetteur d'entrée n'existe : un token créé (439) et un objet `return`é (124.1) n'ouvrent aucun événement. Le moteur offre **moins** que la règle, ce qui est sûr |
| point 8, « 817.2 : chaque instance part séparément » | **aucun occupant**, mesuré | `KeywordsResolver::has()` rend un **booléen** ; aucune carte n'imprime `[Vision]` deux fois (13 nœuds / 13 cartes) ; le seul accordeur (`Gemcraft Seer`) passe par `friendlyGrants()`, que `has()` ne lit **délibérément** pas (`#pas-la-passive-amie`). Ce qu'il faudra le jour venu est un **compteur** sur `has()`, pas une seconde boucle |
| point 9, « `asksForACardInHand()` … le renommer si son nom ment » | **un prédicat de plus**, `asksForACardOnTopOfTheDeck()`, et le nom de l'autre reste vrai | avec un `SuspensionStage` à lui, `asksForACardInHand()` répond **non** pour une prédiction : il ne ment plus, donc il n'y a rien à renommer. Élargir le sens de « zone privée » aurait obligé chaque lecteur à redemander *laquelle* |
| point 10, « les 11 nœuds `predict` le partagent » | **26 nœuds sur 26 cartes**, en **trois** orthographes | le cadrage comptait les cartes au **premier** refus (`unsupported_effect: predict` ×11) ; le corpus porte 26 nœuds, dont 17 écrivent le nombre dans un `target` « *exactly N du dessus du main_deck* ». Cette forme est **lue** et non refusée — elle ne dit rien de plus que ce que la 436.1 impose déjà — sinon deux tiers du corpus seraient restés dehors pour une différence d'orthographe |
| mesure d'entrée du cadrage (31/180/969) | **32/185/963** | la base du worktree est `05de50a` (après la task-60) et non le `c37be79` du cadrage. L'écart est **entièrement** celui que la task-60 publie |

## Mesures

<a id="hunt-remesure"></a>
### T1 — `[Hunt]` (823) : la somme est CLOSE, 25 = 4 + 21

Mesure d'entrée **REJOUÉE** sur la base du worktree (`05de50a`) : **32 / 185 / 963**, `inert` 7 —
et non le 31/180/969 du cadrage, écart entièrement dû à la task-60.

| | avant | après |
|---|---|---|
| compilent un effet | 32 | **32** |
| exécutables sans rien exécuter | 185 | **189** |
| refusées | 963 | **959** |
| déclencheurs neutralisés (`inert`) | 7 | **7** |

**Les 25 refus qui disparaissent, un par un** — `unsupported_keyword: hunt` (15) et
`unsupported_effect: gain_xp` (10) :

| Où elles vont | Compte |
|---|---|
| **entrent** (exécutables sans rien exécuter) | **4** |
| `activated_cost:xp` (les activations « *Spend 2 XP:* », hors périmètre) | +9 |
| `static:condition:comparison` (`[Level X]`, 824 — hors périmètre) | +6 |
| `cost_gated:optional:resource:xp` | +3 |
| `static:operation:grant_permission` | +1 |
| `static:triggered` | +1 |
| `binary` | +1 |
| **total plus profond** | **21** |

4 + 21 = **25**. Les deux listes de corpus (`#deux-listes`) gagnent **deux** cartes chacune :
`unl-092-219` (un `gain_xp` déclenché sur `card_played`) et `unl-100-219` (`[Hunt 3]` nu, la
candidate que le cadrage nommait `Voracious Gromp`).

**Aucune carte à `[Hunt]` n'est jouée par un deck du corpus**, mesuré : les 36 listes ne contiennent
ni `Demacian Diplomat` ni `Voracious Gromp`. **L'XP gagné par partie est donc structurellement 0**,
et ce n'est pas une politique qui l'explique — c'est le corpus de decks.

<a id="quick-draw-remesure"></a>
### T2 — `[Quick-Draw]` (819) : 6 = 3 + 3

| | avant | après |
|---|---|---|
| compilent un effet | 32 | **32** |
| exécutables sans rien exécuter | 189 | **192** |
| refusées | 959 | **956** |
| `inert` | 7 | **7** |

`unsupported_keyword: quick_draw` (4) et `grant_keyword:quick_draw` (2) disparaissent :

| Carte | Où elle va |
|---|---|
| `Long Sword` (sfd-022-221) | **entre** |
| `Sterak's Gage` (sfd-056-221) | **entre** |
| `Cloth Armor` (sfd-064-221) | **entre**, et c'est la seule **payable** sur le plateau de runes Mind de `#deux-listes` |
| `Spinning Axe` (sfd-186-221) | plus profond — `activated_cost:power_without_domain` |
| `Jax, Unmatched` (sfd-054-221 / sfd-054a-221) | plus profond — `static:target:zone`, la passive sur une zone **hors Board** que le cadrage écartait nommément |

3 + 3 = **6**. `Spinning Axe` porte **aussi** `[Temporary]` : c'est le **premier cas de deux
mots-clefs synthétisés sur une carte**, et `sourceKeyword` les distingue par construction (deux
boucles du détecteur, un `keyword:` chacune). Le cas est **éprouvé** sur un couple `[Quick-Draw]` +
`[Vision]` monté à la main, la 383.3.d faisant attendre l'ordre plutôt que placer.

<a id="vision-remesure"></a>
### T3 — `[Vision]` (817) et `predict` (436) : 25 = 9 + 16

| | avant | après |
|---|---|---|
| compilent un effet | 32 | **34** |
| exécutables sans rien exécuter | 192 | **199** |
| refusées | 956 | **947** |
| `inert` | 7 | **7** |
| `Boardgame::SCHEMA_VERSION` | 1.30 | **1.31** |

`unsupported_effect: predict` (11), `unsupported_keyword: vision` (13) et
`grant_keyword:vision` (1) disparaissent :

| Où elles vont | Compte |
|---|---|
| **sortent du refus** (2 jouables + 7 exécutables sans rien exécuter) | **9** |
| `unemitted_event: recycle` 2 → 5 | +3 |
| `static:conditional` 4 → 6 | +2 |
| `conditional:logical` 3 → 5 | +2 |
| `optional:banish` 0 → 2 | +2 |
| `static:optional`, `static:target:filter:tags`, `place_in_zone`, `predict.target:zone`, `cost_gated`, `optional:recycle`, `optional:reveal` | +1 chacun |
| **total plus profond** | **16** |

9 + 16 = **25**. Les cartes qui entrent aux deux listes de `#deux-listes` : `ogn-086-298`,
`ogn-100-298`, `ogn-171-298`, `unl-062-219`, `unl-161-219`, `unl-224-219`, `ven-047-166`,
`ven-056-166` — plus `unl-063-219` sur la seule liste « une unité au Battlefield ».

**`unemitted_event: recycle` monte de 2 à 5, et c'est une BONNE nouvelle** au sens de
`.agent/moteur.md` : les écoutantes de `recycle` (`Karma, Channeler`) gagnent un producteur
fréquent, donc elles redeviennent refusées. **Hors périmètre nommé** — c'est la task-60 bis.

**Trois compteurs datés ont bougé et ont été relus plutôt que corrigés** :
`RiftboundActivationWindowsTest` passe de 2 à **3** capacités atteignant réellement les fenêtres
(338.1.a / 347.1) ; `RiftboundUseRestrictionTest` de 8 à **9** Dependent Abilities qui compilent ;
et la somme close des `optional:` de `RiftboundPlayableCardsTest` de **33 à 37**, avec deux lignes
nommées de plus (`optional:banish`, `optional:recycle`) — le mouvement de Ganking, d'Ambush,
d'Accelerate, de Deflect et de Tank une sixième fois.

<a id="duree-cpu-61"></a>
### La remesure CPU contre CPU — la paire de référence ne bouge PAS, et une seconde paire JOUE les trois mécaniques

`Lux Proving Grounds` / `Garen Proving Grounds`, 30 graines, `deck_plan` des deux côtés :

| | task-60 (`05de50a`) | task-61 (`30592a3`) |
|---|---|---|
| demi-tours (min / max / moy / σ) | 17 / 40 / 23,7 / σ 4,9 | **17 / 40 / 23,7 / σ 4,9** |
| terminées | 30/30 | **30/30** |
| victoires | — | **24 / 6** |
| pas au total | — | **12 645** |

**Aucune colonne ne bouge, et c'est le résultat attendu** : ces deux listes ne contiennent aucune
des quinze cartes entrantes. La mesure vaut comme **non-régression**, jamais comme démonstration.

**La paire qui démontre est choisie sur ce que les decks JOUENT** —
`Ornn Poro Attack Force` / `Annie Proving Grounds`, 30 graines, `deck_plan` des deux côtés :

| | valeur |
|---|---|
| demi-tours (min / max / moy / σ) | 17 / 61 / 29,0 / σ 11,9 |
| terminées | **30/30** |
| victoires | 14 / 16 (sans gagnant : 0) |
| pas au total | 12 693 |
| **`attach` résolus** (819.1.c, la synthèse de `[Quick-Draw]`) | **69** |
| **`predict` résolus** (436.1, la synthèse de `[Vision]`) | **52** |
| décisions `choice` (422.1.a **et** 436.1) | **100** |
| `create_object` / `deal_damage` / `draw` | 25 / 49 / 152 |
| Burn Out | 1 |

**⚠️ CORRECTION DATÉE (2026-09-04, task-63)** : les **69 `attach` résolus** de ce tableau
**n'attachaient RIEN**. `targetStep()` et `requirementsOf()` lisaient `sourceAbilityIndex` là où
`resolving()` lit le `kind`, donc une capacité SYNTHÉTISÉE (rang `null`) ne demandait jamais sa
cible et l'attache résolvait en visant `null` — la 359.3.e.6 ne fait rien, sans erreur et sans
trace. Le compteur comptait des instructions résolues, pas des gears posés ; aucun test de cette
task ne lisait `attachments[]` après une partie. La 63 a corrigé le défaut
(`docs/tasks/task-63-weaponmaster.md`, « Deux corrections que la tranche a payées ») et la paire a
été **remesurée sur `main` `d468f50`**, mêmes 30 graines : terminées **30/30**, victoires **20 / 10**,
`attach` résolus **34**, `predict` **49** — les parties divergent dès qu'un gear se pose réellement,
d'où les deux autres lignes qui bougent. Les 69, les 52 et le 14 / 16 ci-dessus sont laissés tels
quels : c'est ce que le moteur du 2026-09-04 à 19 h a produit, et un chiffre corrigé sans son
original ne dirait plus ce qui a été payé.

**Les trois mécaniques partent dans de vraies parties**, et les 30 se terminent : c'est ce qu'une
remesure CPU contre CPU peut démontrer et qu'aucun test unitaire ne dit. **La part de `keep` est de
100 %** — `keeps_top_card` ne recycle jamais, donc les 52 prédictions se referment toutes par la
sortie de la 436.1.a, et c'est un **aveu publié** plutôt qu'un résultat.

**L'XP gagné par partie est 0 sur les deux paires**, par construction : aucune liste du corpus ne
porte une carte à `[Hunt]` que cette task fait entrer.

<a id="e2e-rouge-avant"></a>
### `make js-e2e` — 2 rouges sur 68, et les DEUX sont ANTÉRIEURES à cette task

`make db-e2e` puis `make js-e2e` (le geste de boucle, `@long` exclu) : **66 passent, 2 échouent**,
les deux dans `e2e/session-activate.spec.js` — « *le clic droit ouvre le menu d'un Legend, et
« Activer » y est offert* » (`legend.gestures` rend `[]` là où la 377 est attendue) et le cycle
entier qui en dépend, arrêté par un `locator.click` en délai d'attente.

**Le rejeu contradictoire a été fait plutôt que supposé** : `git checkout 05de50a -- src/`,
`make db-e2e`, la même commande — **même rouge, même message, même tableau vide**. Le défaut est
donc celui de la base et non de cette task, et son diagnostic ne lui appartient pas.

**Ce que la task a vérifié avant de conclure**, parce que le contraire aurait été plausible : le
scénario `capacite-offerte` est un état **reconstruit** par `app:e2e:stage` (graine 32001, deux
`advance`), donc une mécanique de plus pourrait légitimement le déplacer. Les seize cartes dont
l'exécutabilité a basculé (`playable` ∪ `effectFree`, avant/après) ont été **confrontées aux deux
listes** — `Lee Sin Champion Deck` et `Garen Proving Grounds` n'en portent **aucune**, donc la
partie montée est la même à la carte près.

`make js` (les deux étages sans navigateur) est **vert** : **234 tests unitaires JS**, 0 échec —
et cette task n'écrit **aucune ligne de JS ni de CSS**.

## Journal des .agent

| Fichier | Ce qui a bougé |
|---|---|
| `.agent/database.md` | la ligne **1.31** du tableau des schémas — `suspended.stage` gagne `"predict"` |
| `.agent/routing.md` | `seats[i].xp` dans le tableau de `projection` ; la **troisième** source de `choice` et son action `predict:{rang}:keep` dans le tableau d'`awaiting.detail` et dans la liste des identifiants composés |
| `.agent/moteur.md` | le tableau d'`AwaitingKind` (la troisième question de `choice`, la politique `keeps_top_card`), le compte des arrêts (**six**), et le renvoi vers ce dossier |
| `.agent/plateau.md` | deux remontées au design — l'**XP** servi et non dessiné, et la **porte navigateur** d'une prédiction (le module `discard.js` ne connaît ni le deck ni `keep`) |
| `.agent/mesures.md` | régénéré (`make measures-index`) |

**Ce qui n'a PAS bougé et méritait d'être vérifié** : le `CLAUDE.md` racine ne publie plus de
relevé de couverture depuis la task-62, donc son bloc `effects:coverage` est inchangé.
`EffectDictionary.json` gagne une seule chose — `gain_xp` passe de la catégorie `OTHER` à
`RESOURCE` (729, « *XP is a resource* ») ; sa règle 730.1 y était déjà citée.

## Hors périmètre — confirmé au terme de la task

`[Weaponmaster]` (821) ; `[Level X]` (824) — **écrivable désormais**, l'XP ayant un écrivain, et
c'est la task-suivante la plus proche : les 6 cartes qui sont tombées sur
`static:condition:comparison` sont exactement sa population ; `activated_cost:xp` (9 cartes, les
« *Spend 2 XP:* » de la 357.2) ; la **remise en ordre** des cartes prédites (436.1.a, X > 1 — sans
occupant, X vaut 1 ou 2 partout au corpus) ; les passives sur une zone hors Board (`Jax`) ;
`unemitted_event: recycle` (task-60 bis, **passé de 2 à 5**) ; tout JS et tout CSS.
