# Task 61 — Trois *Triggered Ability keywords* de plus : `[Hunt]` (823), `[Quick-Draw]` (819), `[Vision]` (817)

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
