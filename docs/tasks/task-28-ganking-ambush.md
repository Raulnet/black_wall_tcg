# Task 28 — les permissions de Move et de pose : Ganking (810) et Ambush (822)

**Cadrée d'avance le 2026-08-25, sur `main` à `54ffb97`.** Moteur, **deux tranches**, zéro schéma
attendu (un mot-clef accordé voyage déjà dans `activeEffects.keyword`, 1.18), zéro CSS, zéro JS —
le glissé de la 5.2 et de la tranche 6 gagne des cases parce que le serveur en offre, et pour
aucune autre raison. Cinquième des huit suites ; elle précède la task-29 parce que la 822.1.b fait
gagner `[Reaction]` à une unité posée en Ambush, et que les fenêtres de la 338.1.a doivent savoir
lire une permission **conditionnelle** avant d'offrir une capacité.

## Le fait

```
810.1.c.1. A Unit with Ganking may perform a Standard Move from one Battlefield to another.
810.2.     Ganking is redundant — multiple instances do nothing more than one.
822.1.b.   Ambush allows a Unit to be played to a Battlefield where its controller controls
           Units, and the Unit has Reaction while being played this way.
822.1.c.   Ambush only adds options; it never restricts.
822.2.     Ambush is redundant.
822.3.     If the Units leave before finalization, the chosen Location is no longer legal.
144.4.c.1. (Ganking et le Standard Move Battlefield → Battlefield)
355.2.a.   (les Locations de la pose : Base, ou un Battlefield que l'on contrôle)
```
*(À citer mot pour mot depuis le règlement au démarrage ; les numéros sont ceux de la lecture du
plan et doivent être re-vérifiés.)*

### ⚠️ Re-vérification au `grep` (2026-08-25) — deux numéros de ce bloc sont FAUX

L'avertissement ci-dessus a servi, et c'est la seconde fois qu'un cadrage cite une règle qu'il n'a
pas relue (la première est la task-26). Le texte réel, `grep -nE "^(810|822)\." sur
`document/RiftboundCoreRules_en_EN.md` :

| Le cadrage écrivait | Le règlement écrit | Ce qui change |
|---|---|---|
| `810.1.c.1` = la permission de Move | **« *It does not restrict or remove options from the Unit's Standard Move.* »** | La permission est ailleurs : **810.1.b** (« *I may move to a battlefield from another battlefield with a standard move* ») et **144.4.c.1**. La vraie 810.1.c.1 est une **garantie de non-restriction** — meilleure que ce qu'on lui prêtait : c'est elle qui autorise à écrire Ganking comme une branche qui **s'ajoute** aux 144.4.a/b |
| `822.1.c` = « Ambush only adds options; it never restricts » | **« *It is a passive ability that adds options to locations that are valid for a Unit to be played to during the Make Relevant Choices step* »** (renvoi à la **349**) | Le « never restricts » est la formule de la **810.1.c.1**, recopiée d'une famille à l'autre. Ce que la vraie 822.1.c apporte est le **moment** : la Make Relevant Choices step, donc la 355.2 |

**Une règle MANQUAIT au bloc, et c'est celle qui fonde la tranche 2** : la **355.2.b** — « *Some
Game Effects may grant players permission to play Units to locations that are not normally Valid.
Such locations become Valid for the purposes of Playing the Unit.* » C'est l'entrée par laquelle
une troisième forme de `PlayLocation` est légale, et `PlayLocation` `#ecarte` la nommait déjà comme
écartée faute de producteur.

**Deux autres relevés, exacts ceux-là** : la 822.1.b dit bien les **deux** moitiés (« *I may be
played to a battlefield where you control Units* » **et** « *I have [Reaction] as long as I'm being
played to a battlefield where you control Units* » — le « *as long as* » est ce qui rend la
permission conditionnelle à la Location), et la 822.3 dit « *If there are **no units at the location
chosen** before Finalization completes for any reason* », c'est-à-dire un état et non un départ.
**822.1.d** n'était pas au bloc et vaut d'être connue : Ambush apparaît aussi comme **verbe** sur
une carte, ce qui **étend** ou **restreint** la permission par le texte (`Rengar, Trophy Hunter`) —
hors périmètre, et nommé plutôt que découvert en tranche 2.

Deux mots-clefs **passifs** qui n'ajoutent que des options. Ils sont refusés aujourd'hui sous
`unsupported_keyword` (`ambush` ×21 imprimé) et sous leur nom **accordé** (`grant_keyword:ganking`
— `Vault Breaker` unl-010-219, `Gem Jammer` sfd-007-221, depuis la tranche 4 de la task-23).
`Hunt` (823) n'en fait **pas** partie : c'est un mot-clef de Triggered Ability.

## Références

- Règlement : 810 (Ganking), 822 (Ambush), 144 (Standard Move, 144.4 les Locations), 355.2 (la
  Location de pose), 338.1.a.2 (« *will have Reaction when played under appropriate
  circumstances* »), 811.6 (le précédent nommé : une carte cachée gagne `[Reaction]`), 813.
- `Game/Move/RiftboundMoveView.php`, `RiftboundMoveAction.php` — la liste des Locations du Move.
- `Game/Play/PlayLocation.php`, `RiftboundPlayableCard::location()` — les deux formes de la 355.2.a.
- `RiftboundEffectCompiler::isReaction()` / `isAction()` — les lecteurs de permission ;
  `MightKeyword` — Assault/Shield, avec `#tank` qui refuse un faux frère par son nom.
- `Game/Layers/ActiveEffect.php` `#coherence` — le mot-clef accordé.
- `RiftboundSeatOffer::smartPasses()`, `reactionActions()`, `showdownPlays()` — les fenêtres.
- `.agent/moteur.md`, entrée `reaction` (la 811.6 annoncée « dans `isReaction()` et non dans un
  second lecteur »), `#grain-action` cas 2 (le Move retenu).

## Existant

- Le Move (144) et ses Locations, le Play et ses Locations, la couche Ability qui **stocke** un
  mot-clef accordé — mais seul `MightKeyword` le **lit**, et `grant_keyword:ganking` est refusé
  par son nom au compilateur.
- `isReaction()` lit le **corpus** (mot-clef imprimé) et rien du plateau.

## Spécification

### Tranche 1 — Ganking

1. Un lecteur « *cette unité a Ganking* » qui somme l'imprimé et l'accordé en **booléen** (810.2 :
   redondant — la différence avec 807.2, qui s'additionne).
2. `RiftboundMoveView` ajoute les Locations de la 144.4.c.1 (Battlefield → autre Battlefield) pour
   une unité qui l'a ; `RiftboundMoveAction::assertMovable()` refuse la même chose à qui contourne.
3. Le compilateur cesse de refuser `grant_keyword:ganking` ; `Vault Breaker`, `Gem Jammer` et les
   porteurs imprimés changent de camp ou de motif — **nommés un par un**.
4. Scénario task-08 : une unité à Ganking au Battlefield 0 va au Battlefield 1 ; la même sans
   Ganking est refusée (`RefusalCode` existant du Move).

### Tranche 2 — Ambush

1. Une **troisième forme** de `PlayLocation` : un Battlefield où l'on **contrôle des unités**
   (822.1.b) — distincte de « que l'on contrôle » (355.2.a). L'offre l'ajoute pour une unité à
   Ambush.
2. `isReaction()` devient une question au **plateau et à la Location choisie** : une unité Ambush
   posée à une telle Location « aura `[Reaction]` » (338.1.a.2). Même lecteur, pas un second.
3. La 822.3 : si les unités partent avant la finalisation, la Location n'est plus légale — à écrire
   là où la 444 finalise, avec le refus nommé (et la reprise 444.2.a comme sortie).
4. Le compilateur cesse de refuser `ambush` ; les 21 porteuses changent de camp ou de motif.
5. Le Smart Pass (task-12, task-24) **ne change pas d'une ligne** : il lit `reactionActions()` /
   `showdownPlays()`, qui gagnent des cartes.

## Décisions ⚖️

### ⚖️ n°1 — où vit un mot-clef accordé qui n'est pas de Might ?

**Option A** : `MightKeyword` devient `Keyword` et porte tout ce qu'un `grant_keyword` sait
accorder, avec `isRedundant()` (810.2 / 822.2) contre `isCumulative()` (807.2 / 814.2).
**Option B** : un enum par famille (`MightKeyword`, `MoveKeyword`, `PlayKeyword`), le résolveur ne
lisant que le premier, `ActiveEffect` `#coherence` vérifiant qu'une couche Ability porte un mot-clef
d'**une** des familles. **Recommandation : B** — `LayersResolver` n'a rien à savoir d'un Move, et un
`match` exhaustif par famille est ce qui a fait parler l'analyse statique à la tranche 4.

**Tranché (Raulnet, 2026-08-25) : B.**

### ⚖️ n°2 — `[Reaction]` conditionnel : dans `isReaction()` ou dans un second lecteur ?

La 338.1.a.2 et la 811.6 disent la même chose ; `.agent/moteur.md` a écrit d'avance que la 811.6
irait « dans `isReaction()` et non dans un second lecteur ». Ambush arrive avant Hidden et pose
la même question. **Option A** : `isReaction(card, board, location)` — un seul lecteur, qui gagne
deux paramètres. **Option B** : un `wouldHaveReaction()` à côté. **Recommandation : A**, avec le
test qui tient les deux lectures (imprimé et conditionnel) sur la même unité.

**Tranché (Raulnet, 2026-08-25) : A.**

## Prescrit sans arbitrage

- Aucun schéma ; si `PlayLocation` doit sérialiser une forme de plus dans un `ChainItem`, c'est un
  écart nommé et une montée de version.
- `riftbound:game:measure` : Lux/Garen à remesurer ; si l'un des decks porte un Ambush ou un
  Ganking, l'issue **bouge** et c'est le résultat. Une paire choisie **pour** la carte en plus.
- Les plateaux pré-montés de la task-22 peuvent changer (une unité Ambush ouvre une case) :
  `make db-e2e` doit rougir bruyamment plutôt que dériver en silence.

## Mesure de fin

`unsupported_keyword` 200 → ~179 (ambush ×21 sort), `grant_keyword:ganking` sort, cartes
entrantes nommées, deux scénarios task-08, `js-e2e` vert sans une ligne de JS.

## Hors périmètre — nommé

`accelerate` (×39, un coût additionnel optionnel — task-29), `deflect` (×37, un surcoût de cible
356.2.a.2 — task-29), `tank` (×20, une assignation 465.2.c — chantier Combat), `temporary` (816,
un Kill de fin de tour — Cleanup), `hunt` (823), `[Hidden]` et la `FacedownZone` (811).

---

## Tranche 1 — livrée (2026-08-25)

### Livré

- **`GrantableKeyword`** — l'interface (`extends \BackedEnum`, plus `rule()`) qui réunit les familles
  sans les mélanger, et **`GrantableKeywords`**, le registre qui les nomme. C'est le ⚖️ n°1 (option
  B) écrit : `MightKeyword` et `MoveKeyword` restent **deux** énumérations, et ce qui les départage
  est la **famille** plutôt qu'un prédicat. La 807.2 somme, la 810.2 non ; un lecteur qui veut sommer
  demande un `MightKeyword` dans sa signature, et le compilateur PHP fait le reste.
- **`MoveKeyword::Ganking`** (810) et **`KeywordsResolver`**, le lecteur unique « cet objet a-t-il ce
  mot-clef ? » — l'imprimé (`PrintedCharacteristics::hasKeyword()`, un **booléen** parce que la
  810.2 dit « *redundant* ») **plus** l'accordé (`Boardgame::activeEffectsOn()`). Un seul lecteur,
  donc l'offre et le refus ne peuvent pas diverger.
- **`StandardMove::gankingDestinations()`** — la 144.4.c.1. Elle **s'ajoute** aux 144.4.a/b, exclut
  le Battlefield d'origine (« *from **another** battlefield* », 810.1.b) et passe par le même
  `isValidDestination()` que les autres. **Aucun site de refus neuf** : `perform()` revérifie déjà
  l'appartenance à `destinations()` et refuse en citant la 144.4 (`IllegalLocation`), donc le refus
  symétrique que le cadrage demandait était déjà écrit et lit le même lecteur.
- **Le compilateur cesse de refuser `ganking`**, imprimé comme accordé, en lisant le **registre** et
  non un littéral. Il refuse en revanche un `[Ganking X]` des deux côtés (`ganking:valued`,
  `grant_keyword:ganking:valued`) : 810.2 — un mot-clef redondant n'a pas de X. Aucun des 26 nœuds
  imprimés ni des 29 accordés du corpus n'en porte, **mesuré** et non supposé.
- **Schéma 1.19 → 1.20** — un **écart au cadrage**, nommé et justifié dans `Boardgame::
  SCHEMA_VERSION` et `.agent/database.md`. Aucune clef n'est ajoutée : c'est le **vocabulaire** de
  `activeEffects[].keyword` qui s'élargit, et « ce qu'un payload peut porter » est ce que la version
  dit (l'argument de la 1.18, un cran plus bas).
- **Un scénario rejouable** (`a ganking unit walks from one battlefield to another`), qui reprend
  `aUnitWalksOntoABattlefield` **à un mot-clef près** — même graine, mêmes decks, mêmes intents
  jusqu'au tour 5. L'autre moitié (le refus sans Ganking) est tenue par
  `StandardMoveTest::test_an_unoffered_destination_is_refused_with_its_code`, sur le même montage et
  avec le code de refus de la 144.4.

### ⚠️ Trouvé — et c'est plus gros que la tranche

**`ReadyAll` n'appliquait pas la 415.3.a aux unités À un Battlefield.** « *A player Readies **all
non-spell Game Objects they Control*** » : la classe balayait la Base, la Legend Zone, la Champion
Zone et le **carton** des Battlefields contrôlés — jamais leur garnison. Depuis la task-06, **une
unité qui atteignait un Battlefield restait donc épuisée pour le reste de la partie** et ne pouvait
plus jamais bouger.

**Pourquoi personne ne l'avait vu** : rien n'avait besoin qu'une unité bouge **deux** fois. La 144.4
n'offrait qu'un aller et un retour, et un retour n'a jamais eu d'intérêt pour une politique qui vient
de conquérir. Ganking est le premier mécanisme qui rende un second Move utile — et le refus est
apparu sur un déplacement vers la **Base**, c'est-à-dire sur la 144.4.b et pas sur la permission
qu'on ajoutait.

**Corrigé dans cette tranche**, parce que sans lui Ganking serait écrit et inatteignable en partie
réelle : une unité à un Battlefield n'ayant aucune destination, la 144.4.c.1 n'aurait jamais eu de
sujet. Le correctif a son propre fichier de test (`ReadyAllTest`, trois cas, dont « *c'est le
contrôle qui décide et jamais le lieu* »).

### Les deux ⚖️, vérifiés plutôt que promis

**⚖️ n°1 (B) achète une propriété observable** : `LayersResolver` **n'a pas changé d'une ligne** en
gagnant une seconde famille, parce que `abilityLayer()` boucle sur `MightKeyword::cases()` et compare
par `===`. Un `MoveKeyword` accordé ne peut donc pas entrer dans une somme de Might — pas par une
garde, par le **type**. `LayersResolverTest::test_a_granted_move_keyword_never_reaches_the_might()`
le pose avec la désignation d'attaquant, le seul montage où une confusion produirait un chiffre.

**⚖️ n°2 n'est pas de cette tranche** — il porte sur `isReaction()`, donc sur Ambush.

### Mesuré

| | task-27 | task-28 tranche 1 |
|---|---|---|
| jouables avec effet | 17 | **18** |
| exécutables sans effet | 59 | **61** |
| refusées | 1 104 | **1 101** |
| déclencheurs neutralisés | 16 | **17** |
| `unsupported_keyword` | 200 | **182** |
| liste jouable, plateau vide | 26 | **27** |
| liste jouable, une unité au Battlefield | 32 | **33** |
| `make test` | 1 728 | **1 752** (35 082 assertions) |
| `test-suites-check` | 947+196+497+88 | **971+196+497+88** |

**Trois cartes quittent le refus** — `Vault Breaker` (unl-010-219, jouable avec effet),
`Laurent Bladekeeper` (sfd-096-221) et `Nocturne, Horrifying` (ogn-194-298, par le cas 1 de
`#grain-action`) — et **quinze changent de motif**, chacune vers un refus plus profond. Détail carte
par carte : `.agent/mesures.md#ganking-remesure`.

**⚠️ ÉCART AU CADRAGE : `Gem Jammer` (sfd-007-221) n'entre PAS.** Le dossier la nommait avec
`Vault Breaker` comme l'une des deux entrantes ; son `grant_keyword` compile bien, et c'est sa
**capacité déclenchée qui cible** qui la retient (355.5.b,
`targeting_effect: triggered:modifier:grant_keyword:ganking:this_turn`). Le cadrage comptait deux
entrantes là où il y en a une.

**CPU vs CPU, deux paires et deux questions.** `Lux Proving Grounds` / `Garen Proving Grounds` ne
porte **aucune** carte à Ganking, donc tout écart y est imputable au correctif de la 415.3.a :
29,2 → **32,1** demi-tours, 17-13 → **20-10**, 399 → **427** cartes, 12 013 → **13 630** pas. Les
parties **rallongent**, ce qui est le sens qu'on attend d'une garnison qui peut à nouveau partir — un
Conquer cesse d'être définitif par accident. `Vi Champion Deck` (2 `Vault Breaker`) contre le même
`Garen` isole l'autre moitié : **27 résolutions de `modifier:grant_keyword:ganking:this_turn`**, et
la suite des demi-tours est **identique graine par graine** avant comme après. Détail et lecture :
`.agent/mesures.md#duree-cpu-28-1` et `#duree-cpu-28-2`. Base de mesure supprimée.

**`make db-e2e` a ROUGI, bruyamment, et c'est ce qu'on lui demandait.** Le plateau pré-monté
`cible-attendue` offrait **4 candidates** à la 355.8 ; il en offre **3**, dans un autre ordre, parce
que le siège CPU peut désormais faire repartir une unité (un `Daring Poro` a quitté le Battlefield 0).
Le checkpoint est **re-dérivé** — huit clefs corrigées, et une neuvième ajoutée qui dit l'absence
(`candidates.3.instanceId: null`, c'est-à-dire « il y en a exactement trois »). Les comptes de pas
suivent : `cible-attendue` 114 → **117**, `move-et-showdown` 108 → **111**, les deux autres
inchangés (15, 20). Aucun autre checkpoint ne bouge.

`make stan` `[OK] No errors` après correction de six erreurs introduites — dont un `@property-read
string $value` sur l'interface, qui **déclare** ce que `\BackedEnum` laisse ouvert plutôt que de
semer des `(string)` inexpliqués. `phpstan-baseline.neon` inchangée. `cs` a réaligné trois fichiers
de test.

### Écarté nommément

- **Ambush**, qui est la tranche 2 — et avec lui le ⚖️ n°2.
- **La 810.1.d et la 810.3 comme *référence*** : « *whether or not a unit has Ganking … may be
  checked or referenced by other Game Effects* ». Aucun effet compilable ne le demande ; le lecteur
  existe (`KeywordsResolver::has()`) et il n'a qu'un appelant.
- **Le Move simultané (144.3)**, reconduit tel quel — Ganking n'y change rien.
- **Les quatre motifs de `unsupported_keyword` qui restent** — `accelerate` 39, `deflect` 37,
  `ambush` 21, `tank` 20 — dont trois sont déjà au hors-périmètre ci-dessus.
- **Aucun parcours Playwright neuf, aucune ligne de JS, aucune ligne de CSS** : ce que la tranche
  ajoute est une **case de plus** sous une unité déjà glissable (le glissé de la tranche 6 lit
  `moves[].destinations`, qui vient du serveur). `js-e2e` n'a pas été rejoué.

### À vérifier au merge

- **`js-e2e` et le parcours `@long` n'ont pas été rejoués.** Le second déroule une partie CPU contre
  CPU, et le correctif de la 415.3.a **change ces parties** (29,2 → 32,1 demi-tours sur la paire de
  référence) : son nombre de relances va donc bouger, et c'est une **prédiction et non une mesure**.
  C'est le seul point de cette tranche qui demande un passage navigateur avant de conclure.
- **Les plateaux pré-montés re-dérivés** : `make db-e2e` remonte les quatre, mais les parcours qui
  les consomment (`session-move.spec.js`, `session-discard.spec.js`) n'ont pas été rejoués.

---

## Tranche 2 — livrée (2026-08-25)

### Livré

- **`PlayKeyword::Ambush`** (822), la troisième famille de `GrantableKeyword` — ajoutée au registre
  et **reçue par les trois lecteurs sans qu'on y pense**, ce qui est la propriété que
  `GrantableKeywords` `#une-seule-liste` existe pour avoir.
- **`AmbushPermission`** — les **deux** moitiés de la 822.1.b lues au même endroit :
  `locationsFor()` (la Location de plus, 355.2.b) et `grants()` (la condition du `[Reaction]`).
  Quatre appelants, une seule lecture, et c'est **ce qui rend la 822.3 gratuite** : la règle ne
  demande pas de détecter un départ (« *for any reason* »), elle demande de **reposer la question**.
  Un guetteur de `move_completed` se serait tu sur un Kill, un Recall ou la 323.5 d'un Cleanup.
- **⚖️ n°2 (option A) — `wouldHaveReaction(cardId, board, seat, location)`**, une **surcharge du
  même lecteur** et jamais un second. `.agent/moteur.md` avait écrit d'avance que la seconde moitié
  de la 338.1.a.2 « *s'ajouterait dans `isReaction()` et non dans un second lecteur* », en pensant à
  la 811.6 ; **Ambush arrive le premier** et pose la même question. La prédiction était juste sur la
  forme, fausse sur la carte, et elle est datée sur place.
- **La fenêtre de la 338.1 RESTREINT désormais les Locations** : une unité Ambush y entre avec
  celles que la 822.1.b nomme, et pas sa Base. `RiftboundPlayableCard::forReactionWindow()`
  `#ambush` porte la restriction — sans elle, l'écran offrirait un `play:…:base` que le Process of
  Play refuserait aussitôt, c'est-à-dire « la carte cliquable et refusée » que `RiftboundSeatOffer`
  `#filtre` existe pour empêcher.
- **La 822.3 à la finalisation**, refusée sous `IllegalLocation` en citant la **822.3** — le même
  code que la 355.2.a et deux règles derrière, ce que `RefusalCode` prévoit explicitement (« *le
  `rule` dit QUI refuse, le code dit CE QUI n'allait pas* »). Le contrôle est posé **avant le
  paiement** (`#avant`), et un test l'affirme sur le Rune Pool.
- **Un scénario rejouable** (`an ambush unit is played where its friends already stand`), jumeau de
  `aSecondUnitIsPlayedStraightToTheConqueredBattlefield` : **même pas, même plateau final, autre
  permission**. C'est la 355.2.b rendue lisible d'un coup d'œil.

### ⚠️ AUCUN schéma ne monte, et c'est mesuré plutôt que décidé

Le cadrage prévoyait « *une troisième forme de `PlayLocation`* » et la montée qu'elle aurait coûtée.
**Elle n'existe pas** : `battlefield:2` **est** `battlefield:2`, et ce que la 822.1.b change n'est
pas l'identité de la Location mais la **permission** qui la rend valide — ce que la 355.2.b dit mot
pour mot (« *Such locations become Valid* »). Un `ChainItem` sérialise donc la même chaîne qu'avant.

**Le booléen `ambushes` ne va pas dans le `ChainItem` non plus**, et c'est la seconde moitié du même
raisonnement : il est passé à `begin()` et à `complete()` comme `isReaction` l'est déjà, parce que
`PlayCard` est une fonction pure d'un plateau et ne lit aucun corpus. Le ranger dans l'état aurait
monté le schéma pour un fait que seul le pas courant regarde.

**Et la moitié « accordée » d'Ambush n'a AUCUN producteur** : zéro nœud `grant_keyword:ambush` sur
les 1 180 artefacts (`PlayKeyword` `#rien-ne-l-accorde`). Aucun snapshot ne peut donc porter
`keyword: "ambush"`, ce qui est la raison mesurée pour laquelle la 1.20 de la tranche 1 suffit.

### ⚠️ Trouvé — et seule la MESURE pouvait le trouver

**La 822.3 refusait une unité Ambush posée à sa BASE.** La règle ne parle que d'une Location
« *valid by **Ambush's reasoning*** » ; la Base l'est par la 355.2.a, inconditionnellement, et une
unité qui rentre chez elle n'emprunte rien au mot-clef. Le premier jet vérifiait la garnison quand
même.

**Aucun test ne pouvait le voir**, et c'est la leçon : les trois écrits pour la 822.1.b posent tous
à un Battlefield, puisque c'est là que la permission se distingue. La première partie CPU vs CPU
d'un deck à `[Ambush]` s'est arrêtée à la **première pose** — la politique prend la première
Location offerte, et la Base est première. Corrigé dans la même tranche, avec son test
(`#ambush-a-la-base`).

### Mesuré

| | tranche 1 | tranche 2 |
|---|---|---|
| jouables avec effet | 18 | **18** |
| exécutables sans effet | 61 | **63** |
| refusées | 1 101 | **1 099** |
| déclencheurs neutralisés | 17 | **17** |
| `unsupported_keyword` | 182 | **161** |
| liste jouable, plateau vide | 27 | **29** |
| liste jouable, une unité au Battlefield | 33 | **35** |
| `make test` | 1 752 | **1 769** (35 138 assertions) |
| `test-suites-check` | 971+196+497+88 | **988+196+497+88** |

**Deux cartes entrent sur les 21 que le mot-clef retenait** — `Inferna` (unl-002-219, `[Ambush]`
**et** `[Assault 2]`, la première du corpus dont deux familles cohabitent à l'imprimé) et
`Soulspinner` (ven-123-166, `[Ambush]` nu) — et **19 sont refusées plus profond**, sur six motifs.
C'est **exactement la forme** du mouvement de Ganking, et c'est ce que la task apprend en deux fois :
un mot-clef qui refusait une carte n'était pas son seul obstacle. Détail :
`.agent/mesures.md#ambush-remesure`.

**CPU vs CPU.** La paire de référence ne bouge **pas d'un chiffre** (32,1 / σ9,5, 20-10, 427 cartes,
suite identique graine par graine) — ni `Lux` ni `Garen` ne porte `[Ambush]`. La seconde paire est
la **même qu'à la tranche 1** (`Vi Champion Deck`, qui porte les 2 `Vault Breaker` de Ganking **et**
3 `Inferna`), donc le delta est celui d'Ambush seul : **20,9 → 19,2** demi-tours, **0-30 → 5-25**,
124 → **153** cartes jouées. C'est le mouvement le plus net d'un mot-clef de permission depuis
Assault et Shield, et sa cause tient en une carte à **2 Energy** qui n'était refusée que par son
mot-clef. Base de mesure supprimée. `make db-e2e` remonte les quatre plateaux **inchangés**
(117/15/20/111).

### Écarté nommément

- **822.1.d — Ambush comme VERBE.** « *Ambush can also appear as a verb on a card* », et les deux
  exemples de la règle vont dans des sens **opposés** (`Rengar, Trophy Hunter` étend la permission,
  l'autre la restreint). C'est un texte de carte qui modifie le mot-clef, pas une variante de
  celui-ci, et rien de ce que ce moteur compile ne le produit.
- **La 811.6** — la seconde carte que `wouldHaveReaction()` attend. Rien ne peuple la
  `FacedownZone`, donc elle s'ajoutera dans le **même** lecteur, ce que le ⚖️ n°2 vient de rendre
  possible.
- **Les quatre motifs de `unsupported_keyword` qui restent** : `accelerate` 39, `deflect` 37,
  `tank` 20, `weaponmaster` 15 — les trois premiers sont au hors-périmètre du dossier.
- **Aucun parcours Playwright neuf, aucune ligne de JS, aucune ligne de CSS.** Ce que la tranche
  ajoute est une **case de plus** sous une carte de main déjà glissable, et l'écran la dessine parce
  que le serveur l'offre (`play:{instance}:{location}` est la grammaire de la 5.2, inchangée).

### À vérifier au merge

- **`js-e2e` et le parcours `@long` n'ont pas été rejoués**, et l'avertissement de la tranche 1
  vaut pour les deux : le correctif de la 415.3.a **change** les parties CPU vs CPU, donc le nombre
  de relances du parcours long va bouger. Ambush, lui, ne touche ni `Lux` ni `Garen`, donc il n'y
  ajoute rien — mais aucune des deux affirmations n'a été mesurée dans un navigateur.
- **Les plateaux pré-montés** remontent aux mêmes comptes, mais les parcours qui les consomment
  (`session-move.spec.js`, `session-discard.spec.js`) n'ont pas été rejoués.
