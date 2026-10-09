# Task 33 — l'offre `add:ready:` sur une ressource déjà consommée (429.1, 164.2)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 4 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-08-25, sur `main` à `042e82f`.** Moteur, **une tranche**, zéro schéma, zéro CSS,
zéro JS. Un défaut d'**offre** trouvé par la task-31 : `best_score:uniform` choisissait
`add:ready:` — annuler un tap —, le moteur le refusait (429.1), et le siège rechoisissait
indéfiniment. La politique a été corrigée (`MainPhaseActionKind::Undo` retiré des candidates) ;
**l'offre, elle, ment toujours**, et un humain le rencontre en `422`.

## Le fait

> **⚠️ LE NUMÉRO CI-DESSOUS EST FAUX — vérifié au règlement le 2026-08-26, démenti daté plutôt que
> corrigé en silence.** La 429.1 dit **une phrase et une seule** — « *Adding is the action of putting
> resources into a player's **Rune Pool**.* » — et **n'autorise aucune annulation** ; aucune règle
> n'en autorise, mesuré (`grep -niE "undo|undone|take back|reverse"` sur les 2 484 lignes ne rend
> que la 358.5, la 444.2.a et les 806.4.b / 813.4.b, toutes sur le Process of Play).
>
> **`AddAbilities` `#undo` avait raison depuis le premier jour**, et c'est lui qu'il fallait relire :
> « *no rule readies a rune on demand … the `rule` it cites is the ability being undone, never a rule
> that would authorise the undo* ». Une annulation est ce qu'un **écran** se permet parce qu'un clic
> peut être une erreur, bornée par la seule chose qui rend une erreur réversible — la ressource est
> encore là. Le refus cite `429.1` comme la règle de la **capacité défaite**, comme `add:ready:`
> porte `429.2` dans l'offre.
>
> **Ce que ça change dans le code livré** : `AddAbility::stillInPool()` `#encore-la` ne cite **aucun**
> numéro et ne doit jamais en citer un. Le reste du cadrage est exact — le fait, la garde, le lieu du
> défaut.

`RiftboundTurnActions::addActions()` offre `add:ready:{id}` pour **toute** rune épuisée du siège,
que l'Energy qu'elle a produite soit encore dans le Rune Pool ou déjà dépensée. La 429.1 (l'annulation
d'un `[Add]` — vérifier le numéro exact et le texte) ne l'autorise que tant que la ressource est là ;
`AddAbilities` `#undo` applique cette garde à l'exécution (la même que la reprise 444.2.a, ⚖️ de la
5.1.5 : « reviennent les runes dont le produit est ENCORE dans le pool »). L'offre et l'exécution ne
sont donc pas d'accord, ce que `.agent/moteur.md` `#plus-de-legalactions` interdit : « *`POST /action`
vérifie l'appartenance à l'offre* » suppose que l'offre soit vraie.

Même question pour `add:takeback:` (le recyclage repris, 164.2.b) — à mesurer.

## Références

- `RiftboundTurnActions::addActions()` (l. ~418), `MainPhaseViewFactory` (« les deux verbes qui
  défont »), `AddAbilities` `#undo`, `MainPhaseActionKind::Undo`, `RefusalCode`.
- `docs/tasks/task-31-card-scorer.md` (le défaut trouvé, « reste ouvert et nommé »),
  `docs/tasks/task-19-…` §5.1.5 (le ⚖️ « produit encore dans le pool »).
- `.agent/moteur.md` entrée `discretionary` (la 164.2), `pay`.

## Spécification — une tranche

1. `addActions()` n'offre `add:ready:` / `add:takeback:` **que** si la garde de `#undo` répond oui —
   la **même** fonction, jamais une seconde lecture du pool (`#jamais-deux-listes`).
2. `assertLegal` inchangé : le refus 429.1 reste pour qui contourne la liste, avec son code.
3. Tests : offre avant/après un paiement partiel (une rune tapée, son Energy dépensée par une carte
   → `add:ready:` disparaît ; une rune tapée pour rien → il reste) ; un test d'API ; le journal
   (`alternatives`) cesse de lister une annulation impossible — mesuré sur une partie CPU.
4. `unplayable` de la main : inchangé (les runes ne sont pas des cartes de main).

## Décisions ⚖️

### ⚖️ n°1 — le journal des parties passées

Les `alternatives` consignées avant cette task portent des `add:ready:` que le siège ne pouvait pas
prendre. **Option A** : ne rien réécrire (un snapshot est immuable, `.agent/database.md` — et une
alternative fausse est un fait daté) ; le dossier le dit. **Option B** : une migration qui les
retire — une réécriture de l'histoire. **Recommandation : A.**

**Tranché (Raulnet, 2026-08-25) : A.**

## Mesure de fin

`make test` +N, Lux/Garen : identique attendu (aucune politique ne prend une annulation ;
`best_score` les retire déjà) — un écart serait un défaut ; `alternatives` par décision de Main
Phase : compte avant/après sur 30 parties (le chiffre qui dit ce que l'offre mentait).

## Hors périmètre — nommé

La politique de paiement (`most_runes_ready`), la 444 (elle lit une autre offre), `unplay:`.

---

## Tranche 1 — livrée (2026-08-26)

### Livré

**L'offre n'énumère plus une annulation que le moteur refuse.** `add:ready:{id}` (429.2, redresser
une carte épuisée) et `add:takeback:{id}` (164.2.b, reprendre une rune recyclée) ne figurent dans
l'offre que si ce que le `[Add]` a produit est **encore dans le Rune Pool** — la garde
qu'`AddAbilities` `#undo` applique déjà à l'exécution.

**Un seul prédicat, trois lecteurs** — `AddAbility::stillInPool()` `#encore-la`, posé à côté de
`poolKey()` : l'un dit *où* la ressource est rangée (163.1.a / 163.2.a), l'autre *si elle y est
toujours*. Il vit sur le **value object** et non sur le service, parce que c'est la question qu'un
`[Add]` sait poser sur son propre produit, sans plateau ni corpus.

| Lecteur | Ce qu'il en fait |
|---|---|
| `AddAbilities::takeBackResources()` `#une-seule-lecture` | demande, **puis** dépense inconditionnellement |
| `RiftboundPaymentAction::poolHolds()` | délègue — c'était une recopie de la ligne d'au-dessus |
| `RiftboundSeatOffer::undoableMarked()` `#annulation-offerte` | pose `undoable` par carte, pour l'énumérateur |

**La marque est posée dans l'OFFRE et non dans `RiftboundBaseView`**, ce qui est le seul écart de
lieu avec ce que la task-31 avait diagnostiqué (« *porter le prédicat … jusqu'à
`RiftboundBaseView::describe()`* »). Son `of()` est **recopiée dans la projection**
(`RiftboundSessionProjection`, `...$this->base->of(…)`), donc la clef serait servie au navigateur —
un second champ disant ce que `gestures` dit déjà (`RiftboundSeatGestures` `#pourquoi`), c'est-à-dire
la seconde vérité que ce dossier refuse partout. Le diagnostic avait raison sur le fond et se
trompait de lieu.

**Une clef `undoable` absente LÈVE** (`RiftboundTurnActions` `#undoable-requis`). C'était le choix à
faire et il n'est pas neutre : un `?? true` réoffrirait le geste faux le jour d'un appelant distrait,
un `?? false` ferait disparaître un geste légitime en silence. `self::NOTHING` reste valide (trois
listes vides), et le seul montage du dépôt qui l'oubliait a rougi le jour même.

**`assertLegal` est inchangé** — point 2 de la spécification, tenu par une assertion plutôt que par
une phrase (`RiftboundSeatOfferTest::test_a_composed_undo_that_left_the_offer_is_still_refused`) :
une offre plus juste ne remplace pas une garde d'exécution, elle lui évite d'être la seule à parler.

**`unplayable` de la main : inchangé** (point 4) — les runes ne sont pas des cartes de main, et
`RiftboundPlayableCards::verdicts()` n'a pas été touché.

**`RiftboundSeatGestures` n'a pas bougé d'une ligne**, et c'est le bénéfice de `#jamais-deux-listes`
constaté plutôt qu'espéré : le menu contextuel **projette** l'offre, donc il a suivi tout seul.

### Trouvé

**⚠️ LE NUMÉRO DU CADRAGE ÉTAIT FAUX**, et le démenti daté est en tête de ce dossier : la 429.1
définit l'action d'Ajouter et n'autorise aucune annulation. **Aucune règle n'en autorise** — c'est
`AddAbilities` `#undo` qui le disait depuis le premier jour, et c'est ce qui décide de la forme du
code : `stillInPool()` ne cite aucun numéro et ne doit jamais en citer un.

**⚠️ ET LE POOL ÉTAIT LU À TROIS ENDROITS, pas deux.** Le cadrage nommait l'offre et
`AddAbilities` ; `RiftboundPaymentAction::poolHolds()` en était un **troisième**, écrit pour la
reprise automatique de la 444.2.a, dont le docblock promettait de « *poser AVANT la question
qu'`AddAbilities` reposerait PENDANT* » — deux comparaisons devant rendre le même verdict à l'octet
près pour que cette promesse veuille dire quelque chose. Il délègue désormais.

**Le `spend*()` de `Player` ne pouvait PAS servir de garde**, et c'est ce qui a imposé le prédicat
séparé : `spendEnergy()` et `spendPower()` vérifient **et** soustraient d'un même souffle. Parfait
pour un exécuteur, inutilisable pour une **offre**, qui a besoin de la réponse sans la soustraction.
`takeBackResources()` demande donc puis dépense inconditionnellement, et le retour de `spend*()` y
est délibérément ignoré.

**Une quatrième recomposition d'`AddAbility` allait naître**, d'où `AddAbility::fromDescription()` :
la carte décrite aplatit la capacité en trois clefs pour l'écran, et la reconstruire était écrit à
trois endroits — trois occasions d'oublier un champ le jour où il y en aura un quatrième.

### Mesuré

| | avant | après |
|---|---|---|
| `make test` | 1 940 | **1 947** (36 160 assertions) |
| `test-suites-check` | 1 940 = 1150+205+497+88 | **1 947 = 1157+205+497+88** |
| `js-test` | 215 | **215** — aucun test unitaire ne supposait l'entrée retirée |
| `js-e2e` | 64 | **64** verts en **7,6 min** |
| `make stan` | muet | **muet**, baseline inchangée |
| `make cs` | sans diff | **0 fichier sur 689** |
| `make db-e2e` | sept plateaux | **20 / 117 / 15 / 118 / 17 / 46 / 111** — aucun checkpoint n'a rougi |

**`main-phase-runes` n'a PAS bougé (17 pas)**, ce que le cadrage demandait de vérifier : son
checkpoint affirme l'état d'un plateau où les runes viennent d'être tapées et **rien n'a encore été
dépensé**, donc l'annulation y est légitimement offerte. Le plateau qui aurait rougi est celui qui
aurait affirmé l'inverse, et il n'existe pas.

**CPU vs CPU — `Lux Proving Grounds` / `Garen Proving Grounds`, IDENTIQUE GRAINE PAR GRAINE** :
17/50/32,1/σ9,5, 20-10, 427 cartes, 2 047 taps, 26 cibles, 276 résolutions, 13 630 pas, 0 Burn Out,
`draw` 138 / `deal_damage` 84 / `kill` 54. Un écart aurait été un défaut ; il n'y en a aucun.

**Le chiffre qui dit ce que l'offre mentait**, mesuré sur les deux mêmes bases jetables à un
`git stash` près (`.agent/mesures.md#duree-cpu-33`) :

| `session_decisions`, `kind = discretionary` | avant | après |
|---|---|---|
| décisions de Main Phase | 3 894 | **3 894** |
| `alternatives` portant `add:ready:` | 10 489 | **7 497** |
| `alternatives` portant `add:takeback:` | 264 | **84** |
| `alternatives`, toutes formes | 83 916 | **80 744** |

L'arithmétique se referme : 2 992 + 180 = 3 172. **Les 71 % qui restent sont légitimes** — une
politique tape ses runes avant de poser sa carte, donc entre deux taps l'Energy est au pool et
l'annulation est réellement ouverte. La garde ne retire que ce qui suit la **dépense**.

**Sept tests neufs** : cinq sur l'offre (`RiftboundSeatOfferTest` — le tap gratuit qui se défait, le
recyclage qui suit son Power, ce que la garde **ne** touche pas, l'attente de paiement qui hérite de
la même garde, et l'`assertLegal` inchangé), un sur le menu (`RiftboundSeatGesturesTest`
`#lenergie-a-servi`) et un d'API (`GameSessionPaymentTapTest`
`#lannulation-disparait-quand-lenergie-a-servi` — trois runes qui ont payé et une tapée pour rien,
dans la **même** projection).

### Écarté nommément

- **le journal des parties passées** (⚖️ n°1, option A, Raulnet 2026-08-25) : rien n'est réécrit.
  Un snapshot est immuable (`.agent/database.md`, « ne rien élaguer ») et une alternative fausse est
  un **fait daté** — les 3 172 entrées mesurées ci-dessus vivent dans les parties d'avant, et c'est
  précisément ce qui rend le chiffre lisible ;
- **la politique de paiement `most_runes_ready`, la 444 et `unplay:`** — hors périmètre du cadrage,
  et aucun n'a été touché. `unplay:` lit une autre offre (`paymentActions()`), dont la seule
  intersection avec cette tranche est le `#un-seul-emetteur-add` qu'elle partage ;
- **la marque positive côté écran** : une annulation retirée est une entrée de menu en moins, pas un
  pixel de plus. `[data-playable]` reste sans producteur (`.agent/plateau.md`) ;
- **un plateau pré-monté et un parcours Playwright dédiés** : le geste est celui de
  `session-runes.spec.js`, qui exerce déjà les deux annulations dans un navigateur et reste vert.
  Ce que la tranche retire est une **absence**, et l'affirmer demanderait un plateau où une carte a
  été payée — c'est-à-dire `main-phase-runes` plus une pose, donc un scénario neuf pour une
  assertion que le test d'API tient déjà sur la même projection ;
- **le scénario rejouable** (famille task-08), pour la raison des task-07, 37, 38 et 39 :
  `GameScenarioRunner` court sans base de données et l'offre lit le corpus.

### À vérifier au merge

- **`make js-e2e-full` n'a pas été rejoué.** Le parcours `@long` déroule `Lux` contre `Garen`, dont
  la remesure est identique graine par graine, et aucun siège CPU ne prend une annulation — il est
  attendu à l'identique. **C'est une prédiction, pas une mesure** ;
- **la partie réelle n'a pas été jouée à la main** : ce que la tranche retire est une entrée de menu
  sur une rune dont l'Energy vient de payer une carte, et personne n'a cliqué dessus dans un
  navigateur. Les deux moitiés sont éprouvées sur le chemin HTTP (le test d'API lit la **même**
  projection que l'écran) et le parcours de runes existant reste vert ;
- **`riftbound:effects:coverage` n'a pas été rejouée** : la tranche ne touche ni le compilateur, ni
  la grammaire, ni la liste jouable — aucun de ses trois compteurs n'a de chemin vers ce code. Là
  encore, une prédiction plutôt qu'une mesure.

## Mesures

Blocs déménagés depuis `.agent/mesures.md` le 2026-09-04 (task-62), mot pour
mot, ancres conservées.

<a id="duree-cpu-33"></a>
#### Ce que l'offre des annulations y a changé — remesuré le 2026-08-26 (task-33)

**RIEN de ce que ce tableau compte, et c'est la seule issue acceptable** : une tranche qui retire
d'une offre un geste qu'aucune politique ne prenait ne doit déplacer aucune partie. Un écart aurait
été un défaut.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-38 | 17 / 50 / **32,1** / σ9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |
| task-33 | 17 / 50 / **32,1** / σ9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |

Suite identique **graine par graine** (`22,50,30,26,45,45,35,37,24,19,19,21,29,34,31,43,23,49,40,
30,39,17,23,34,44,32,36,41,24,22`), mêmes effets résolus (`draw` 138, `deal_damage` 84, `kill` 54),
0 Burn Out.

**CE QUI BOUGE N'EST DANS AUCUNE COLONNE DE CE TABLEAU, et c'est le chiffre de la tranche** — les
`alternatives` du journal, mesurées sur les deux mêmes bases jetables, à un `git stash` près :

| `session_decisions`, `kind = discretionary` | avant | après |
|---|---|---|
| décisions de Main Phase | 3 894 | **3 894** |
| `alternatives` portant `add:ready:` | 10 489 | **7 497** |
| `alternatives` portant `add:takeback:` | 264 | **84** |
| `alternatives`, toutes formes | 83 916 | **80 744** |

**L'arithmétique se referme** : 2 992 + 180 = 3 172, exactement ce que le total perd. Ce sont
3 172 gestes que le journal consignait comme « déclinés » et que le moteur aurait refusés — la
mesure de ce que l'offre mentait, que le ⚖️ n°1 (option A) laisse **dans les parties passées**
plutôt que de réécrire un snapshot.

**Les `add:ready:` qui RESTENT sont légitimes, et leur nombre le dit** : 7 497 sur 10 489, c'est-à-
dire 71 %. Une politique tape ses runes **avant** de poser sa carte
(`RiftboundDiscretionaryAction` `#tape-puis-pose`), donc entre deux taps l'Energy est au pool et
l'annulation est réellement ouverte. La garde ne retire que ce qui suit la **dépense**.

**Aucune SECONDE paire n'est mesurable**, et la raison est celle de `#duree-cpu-24` : un siège CPU
ne prend jamais une annulation — `MainPhaseActionKind::Undo` est hors des candidates d'un score
(task-31) et `first_play_then_first_move` ne prend aucune action `[Add]`. Ce que la tranche retire
se compte en **clics humains** et en lignes de journal, pas en graines.

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### L'annulation suit la ressource — le récit, déménagé de `.agent/moteur.md`

**ET LES DEUX ANNULATIONS SUIVENT LA RESSOURCE DEPUIS LE 2026-08-26 — task-33.** L'offre
listait `add:ready:` pour **toute** carte épuisée et `add:takeback:` pour **toute** rune
flottante, alors qu'`AddAbilities` `#undo` les refuse dès que ce qu'elles ont produit a
servi. L'offre et l'exécution n'étaient donc pas d'accord, ce que `#plus-de-legalactions`
interdit d'un mot : « *`POST /action` vérifie l'appartenance à l'offre* » suppose que l'offre
soit **vraie**. Un humain y récoltait un `422` ; le journal, lui, consignait comme
« déclinée » une annulation que rien n'autorisait.

Quatre choses, et chacune est une façon de se tromper :

- **la garde est la MÊME fonction, jamais une seconde lecture du pool** — `AddAbility::
  stillInPool()` `#encore-la`, posée par `AddAbilities::takeBackResources()` avant de
  dépenser, par `RiftboundPaymentAction::poolHolds()` avant d'appeler, et par l'offre pour
  décider d'énumérer. **Elles étaient TROIS à lire le pool** avant cette tranche, dont deux
  qui devaient rendre le même verdict à l'octet près : `#jamais-deux-listes` appliqué à un
  prédicat plutôt qu'à une liste ;
- **la marque est posée dans l'OFFRE et non dans `RiftboundBaseView`**, qui est l'autre
  endroit ayant le plateau sous la main. Son `of()` est **recopiée dans la projection**, donc
  la clef serait servie au navigateur — un second champ disant ce que `gestures` dit déjà
  (`RiftboundSeatGestures` `#pourquoi`). Le diagnostic de la task-31 désignait cet
  endroit-là, et il se trompait de lieu tout en ayant raison sur le fond ;
- **une clef `undoable` absente LÈVE** (`RiftboundTurnActions` `#undoable-requis`) : un
  `?? true` réoffrirait le geste faux le jour d'un appelant distrait, un `?? false` ferait
  disparaître un geste légitime en silence, et les deux sont pires qu'un plantage. C'est la
  stance du `default` de `performEngineStep()` ;
- **`assertLegal` n'a PAS bougé** : le refus reste pour qui contourne la liste, avec son code
  (`RefusalCode::AddedResourcesSpent`). Une offre plus juste ne remplace pas une garde
  d'exécution — elle lui évite d'être la seule à parler.

<a id="429-1-nautorise-rien"></a>
**⚠️ ET LE NUMÉRO QUE LE CADRAGE CITAIT EST FAUX, vérifié au règlement.** Le dossier de la
task-33 écrivait « *La 429.1 (l'annulation d'un `[Add]`) ne l'autorise que tant que la
ressource est là* ». La 429.1 dit **une phrase et une seule** — « *Adding is the action of
putting resources into a player's Rune Pool* » — et n'autorise aucune annulation ; un
`grep -niE "undo|undone|take back|reverse"` sur le règlement ne rend rien qui s'en approche.

**C'est `AddAbilities` `#undo` qui avait raison depuis le premier jour** : « *no rule readies
a rune on demand … the `rule` it cites is the ability being undone, never a rule that would
authorise the undo* ». Le refus cite donc `429.1` comme la règle de la **capacité défaite**,
exactement comme `add:ready:` porte `429.2` dans l'offre. La conséquence est écrite dans le
prédicat lui-même : `stillInPool()` ne cite **aucun** numéro et ne doit jamais en citer un —
c'est la borne qu'une annulation d'écran se donne, pas une règle du jeu.

**Mesuré** : sur les 30 parties CPU vs CPU de référence, `alternatives` perd **3 172**
entrées (`add:ready:` 10 489 → 7 497, `add:takeback:` 264 → 84) pour **3 894** décisions de
Main Phase inchangées, et la partie est identique graine par graine (`#duree-cpu-33`).
