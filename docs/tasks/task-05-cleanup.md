# Task 05 — Le Cleanup comme mécanique fondamentale

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 12 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Dépend de : 04 (les morts supposent les dégâts ; les Deathknell supposent les
triggers). Débloque : 06.**

> ## ✅ Livrée le 2026-08-15
>
> `Game/Cleanup/` porte la routine : `Cleanup::run()` (sous `becomesOutstanding()` et
> `invokeSpecial()`), les **quatorze** sous-étapes de la 323 dans l'ordre du règlement,
> le point fixe de la 322 avec un plafond qui **lève**, les Special Cleanups de la 324, et
> `CleanupReport` pour la narration d'un pas. Détail et suites dans `.agent/roadmap.md`.
>
> ### Le ⚖️ a une réponse, et ce n'est pas celle que cette spec supposait
>
> **La 431.3.c.1 crée bel et bien une exception** : « *The player wins immediately, without
> needing to wait for a cleanup to occur.* » Ce n'est pas un cas de bord — sans Combat, les
> points ont une source unique (431.2.c) et **toute** fin de partie de ce moteur est une
> suite de Burn Out, donc l'exception est le chemin de 100 % des parties terminées.
> `BurnOut::forPlayer()` garde donc son appel direct en citant la règle ; `ScoreHolds` perd
> le sien. La 195 est la seconde exception, déjà écrite (`Boardgame::concede()`).
>
> ### Trois choses trouvées en écrivant, qu'aucune relecture n'avait vues
>
> 1. **La table « Existant » et le docblock de `Cleanup` mal-numéraient la 323.** Ils
>    donnaient 323.4 = perte de contrôle d'un battlefield et 323.5 = rappel ; le règlement
>    met 323.4 = les déclenchements de mort et 323.5 = le Kill, et compte **quatorze**
>    sous-étapes (323.1 à 323.14), pas dix. Le §1 ci-dessous garde sa liste d'origine — elle
>    est le cadrage, pas la mesure.
> 2. **La 317.2 n'insère pas des étapes « en plus », elle les insère À UNE PLACE.** 3c, 3d et
>    3e viennent après 3b (le Kill) et avant 4. Soigner **après** avoir tué est ce qui fait
>    qu'une unité à Lethal Damage meurt vraiment en fin de tour ; l'ordre inverse l'aurait
>    sauvée, et aucun test de zone ne l'aurait vu.
> 3. **Le Might ne peut pas être un champ du plateau**, et c'est la 142.4.b qui le dit avec
>    son propre exemple (Frigid Touch réduit le Might, la mort suit) : la règle compare au
>    Might **courant**, celui des couches 473-480. D'où `UnitMight`, une interface de `Game/`
>    dont `RiftboundPrintedMight` est l'implémentation d'aujourd'hui et un `LayersResolver`
>    celle de demain. Aucun snapshot ne change, aucune signature de `PlayCard` non plus.
>
> ### Mesuré
>
> | | avant | après |
> |---|---|---|
> | tests | 1199 | 1231 |
> | cartes jouables (`RiftboundPlayableCardsTest`) | 11 | **12** (`Watchful Sentry`) |
> | `effects:coverage` — refusées | 1143 | 1142 |
> | `unemitted_event` | 161 | **135** |
> | `unsupported_trigger` | 75 | 75 (les 26 cartes ont traversé et se sont fait refuser plus profond) |
>
> `permanent_killed` a gagné son émetteur — le Cleanup, sous-étape 323.4, **avant** le Kill
> que la 808.1.d.2 exige. Il a fallu accepter `reference.role: self`, **uniquement** accolé à
> `subject.object: self` (808.1.c : « *functionally short for "**When I** die"* »), sans quoi
> l'émetteur n'aurait eu aucun auditeur.
>
> ### Hors périmètre, confirmé et nommé
>
> Le handler d'effet `kill` (428.1.a.1, 15 cartes) n'est **pas** écrit : les quinze disent
> « *Kill a unit at a battlefield* », donc elles ciblent, et la 355.8 n'a aucun producteur —
> ce serait un cinquième handler inatteignable. Les neuf sous-étapes de Combat/Showdown sont
> nommées et vides, avec ce qui les débloque, dans `.agent/roadmap.md` (« Ce que la task-06
> hérite du Cleanup »).

## Objectif

Le Cleanup cesse d'être un traitement de fin de tour : il devient la routine centrale que
la guideline §53 décrit — déclenchée à tous les timings imposés, répétée jusqu'au point
fixe, portant le Victory Check en tête et le traitement des Lethal Damage. C'est lui qui
transforme « les effets s'appliquent » en « le Board est cohérent ».

## Références

- Guideline §53-56 (timings, récursion, victoire, Lethal Damage), RFT-GAME-013/014.
- Règles : **318** (Cleanups), **324** (Special Cleanups), 472 (victoire — déjà atteinte
  par le chemin Burn Out), **808** (Deathknell), 431.2.c (le point du Burn Out).
- `.agent/roadmap.md` : `winnerIndex`/`conclude` ne sont plus écartés ; 317.2.b/c/f
  (les trois quarts vides d'`ExpireTurn`) ; « `Cleanup` (318) n'est pas un `case` de
  `Phase` — à trancher dans le moteur ».

## Existant

| Quoi | Verdict |
|---|---|
| La vérification de victoire actuelle (chemin Burn Out → points → 472, `winnerIndex`, `SessionStatus::Finished`) | **Mettre à jour** : la conclusion ne change pas, son **siège** change — elle devient la première étape du Cleanup, appelée de partout au lieu d'être vérifiée là où on y pense. Aucune partie qui se concluait ne doit cesser de se conclure (tests existants = non-régression). |
| `ExpireTurn` (317.2.d fait ; b, c, f nommés vides) | **Mettre à jour** : c'est le Special Cleanup de fin de tour (324). Le brancher sur la routine générale, remplir b (heal — les dégâts existent depuis task-04) et c/f quand leurs producteurs existent. |
| Le point d'accroche vide posé par la task-03 après Resolve | **Remplacer** par l'appel réel. |
| `Phase` (6 cases) / `TurnPosition` (8 positions dérivées) | **Conserver** — voir ⚖️. |

## Spécification

### 1. La routine — l'ordre est celui de la 323, pas un résumé

`Cleanup::run(Boardgame)` (emplacement suggéré : `Game/Cleanup/`), fonction pure comme le
moteur de tour, exécutée jusqu'au point fixe (322 : un événement pendant un Cleanup qui en
qualifie un autre → un nouveau Cleanup immédiatement après, jusqu'à un Cleanup sans
changement).

Le contenu d'un Cleanup est la liste **ordonnée des 14 sous-étapes de la 323** — la
routine suit cette numérotation telle quelle, chaque sous-étape étant une méthode nommée,
y compris celles qui restent vides jusqu'à la task-06 (nommées, jamais absentes — un
Cleanup qui sauterait de 323.1 à 323.5 aurait l'air complet) :

```
323.1   Victory Check (Points >= Victory Score ET > chaque adversaire → conclude)
323.2   désignations Attacker/Defender                     (vide jusqu'à task-06)
323.3-5 board state : triggers de mort (Deathknell, 808) AVANT le Kill,
        puis Lethal Damage → Kill → Trash (142.4)
323.6   perte de contrôle des Battlefields sans Unit       (vide jusqu'à task-06)
323.7   Recall des Gear/Runes/Permanents mal placés, cartes Hidden
323.8-13 staging des Showdowns puis des Combats, statut Contested,
        choix du Turn Player en Neutral Open               (vide jusqu'à task-06)
```

Deux exclusions mutuelles à encoder dans la structure, pas en garde-fous épars :
**pendant un Cleanup**, rien ne se finalise ni ne résout et Priority/Focus ne circulent
pas (320 — de nouveaux Pending peuvent s'ajouter) ; **pendant une Resolution**, aucun
Cleanup ne court — il devient Outstanding (321).

Garde-fou : un compteur d'itérations avec un plafond large qui **lève** — une boucle infinie
de Cleanup est un bug de règle à voir bruyamment, pas un gel silencieux de la partie.

### 2. Les timings — la liste fermée de la 319

L'appel est inséré aux huit timings que la 319 énumère : transitions Open↔Closed (319.1)
et de Phase (319.2, sauf mention contraire), ajout d'un Pending (319.3), finalisation
(319.4), retrait d'un Chain Item (319.5), entrée/sortie du Board (319.6), changement de
Status (319.7), Move complété (319.8). Concrètement : les sites existent déjà presque
tous (moteur de tour, task-02/03) — cette tâche les recense par grep et y insère l'appel,
avec un test par timing plutôt qu'une affirmation globale. Un Cleanup dont aucune
sous-étape ne constate rien est un no-op — imposé mais invisible, et ce n'est pas un pas
d'`advance` (le critère de découpe : aucune fenêtre ne s'y ouvre, 320).

### 3. Ce que le Cleanup ne fait pas

Il ne prend **aucune décision**. Quand un constat exige un choix (ordonner des Deathknell
simultanés → 382 ; choisir un Staged Event → task-06), le Cleanup pose l'Outstanding Task
et rend la main — c'est l'orchestration (task-07) qui demandera. Un Cleanup n'est jamais
un pas d'`advance` à lui seul quand il ne change rien ; quand il tue ou conclut, il fait
partie du pas qui l'a provoqué (le critère de découpe de la task-02 : un Board avec une
Unit morte dessus n'est pas un état légal).

## La 318 et l'enum `Phase` — TRANCHÉE (Raulnet, 2026-08-12, sur relecture de la règle)

**L'enum ne bouge pas.** La relecture de la 318-324 (faite le 2026-08-12) confirme que le
Cleanup n'est pas une position du tour : c'est une Task rendue Outstanding après chaque
Move, résolution ou transition (319), répétée au point fixe (322) — elle court à
l'intérieur des phases, potentiellement des dizaines de fois par tour. Le septième
emplacement de la maquette du thème est donc une **erreur de spec de design**, à remonter
à la source (`docs/getdesign.md`) comme `.agent/frontend.md` le prescrit — jamais à
absorber dans le moteur.

## Décisions ouvertes ⚖️

- **La place exacte du Victory Check pendant une résolution** : la 321 dit qu'aucun
  Cleanup ne court pendant une Resolution — donc la 472 ne peut être constatée qu'au
  Cleanup qui suit (323.1, première sous-étape). Vérifier à l'implémentation qu'aucune
  autre règle ne crée d'exception ; lire, pas supposer.

## Critères d'acceptation

- Une partie CPU vs CPU complète (`riftbound:game:init` + `advance` en boucle) se conclut
  toujours — non-régression du chemin Burn Out, désormais via le Cleanup.
- Une Unit avec Lethal Damage après une résolution (task-04) est au Trash au retour du
  pas, son Deathknell résolu avant le Kill ; le test du point fixe : un Deathknell qui tue
  une autre Unit enchaîne un second Cleanup.
- Le plafond d'itérations lève sur un cas construit.
- Chaque timing de §53 a son test d'insertion.
- `make test`, `make stan`, roadmap : cocher 317.2.b, déplacer c/f avec leurs débloqueurs.

## Hors périmètre

Le staging Combat/Showdown (le point nommé vide appartient à la task-06) ; les effets
« this turn » (317.2.c — débloqué par la création d'effets à durée, task-04 palier
ultérieur) ; l'élagage des snapshots (task-08).

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### Le Heal de fin de tour et les Deathknell — déménagé de `.agent/moteur.md`

- [x] **317.2.b — le Heal de fin de tour, écrit par la task-05**, et il a changé de siège en même
      temps que de statut : ce n'est pas une ligne d'`ExpireTurn` mais la **sous-étape 3c** que la
      317.2.b insère dans l'Ending Special Cleanup (324), à sa place exacte — après 3b (le Kill) et
      avant 4. La numérotation du règlement décide ici d'un comportement et pas d'une organisation :
      soigner avant de tuer aurait sauvé précisément les unités que la 323.5 vient de condamner.

      **Elle a cessé d'être invisible avec la task-16**, et c'est exactement ce que sa propre note
      annonçait. Elle disait « rien n'inflige de dégâts tant que la 355.8 n'a pas de producteur, et
      elle est écrite quand même parce qu'elle est la moitié qui **borne** les dégâts dans le
      temps » : la 355.8 en a un, sept sorts du corpus blessent, et la remesure CPU vs CPU
      (`#duree-cpu-16`) montre 107 résolutions qui tuent sur 30 parties. Sans ce Heal, la première
      unité blessée les aurait accumulés de tour en tour et serait morte sans raison lisible —
      c'est le défaut qui aurait été trouvé cette semaine plutôt qu'écrit d'avance. Le scénario
      rejouable `a sub-lethal wound is healed at the end of the turn` la tient toujours de bout en
      bout.
      - **les Deathknell ne sont plus écartés — la task-05 leur a donné leur émetteur.** Le
        `Cleanup` émet `permanent_killed` à sa sous-étape 323.4, **avant** le Kill de la 323.5, ce
        que la 808.1.d.2 exige mot pour mot, et le détecteur retrouve la carte morte par le
        *look-back* de la 808.1.d.3 (`GameEvent::looksBack()`). Les 26 cartes sont sorties d'
        `unemitted_event` (161 → 135), une seule est devenue exécutable — `Watchful Sentry`
        (ogn-096-298, « [Deathknell] — Draw 1 »), qui fait passer la liste jouable de **11 à 12** —
        et les vingt-cinq autres se sont fait refuser **plus profond**, sous des motifs plus
        précis : `unsupported_node` 154 → 171, `targeting_effect` 29 → 31, `trigger_subject_unknown`
        26 → 30. Le nombre total de refus descend de 1143 à 1142.

        **Ce que ça a coûté en plus, et qui appartenait à la task-04** : `reference.role: self`
        était refusé en bloc (`role:self ×10` avant la tranche, ×26 après l'émetteur), et c'est la
        grammaire même d'un Deathknell — la 808.1.c dit « *functionally short for "**When I** die,
        [Effect]"* ». Il est désormais accepté **uniquement accolé à `subject.object: self`**, la
        seule combinaison où « c'est arrivé à moi » et « c'est arrivé à mon contrôleur » disent la
        même chose, donc la seule que le détecteur puisse comparer sans une seconde façon de
        comparer. Les deux autres formes du corpus restent refusées et comptées : `self` avec
        `any/here` (3 capacités) demanderait de comparer une **localité** à un rôle, `self` avec un
        sujet `unrecorded` (4) est un trou de grammaire avant d'être une limite de moteur ;

### Les tâches vides du tour, la 317.2.f et le Cleanup dans la Chain — déménagé de `.agent/moteur.md`

- [ ] **317.1.a** — « game effects take place », et c'est la **dernière** tâche vide du tour. La
      raison n'a pas bougé : aucune capacité du corpus n'écoute la fin d'un tour, et rien de ce que
      ce moteur fait à ce moment-là ne crie quoi que ce soit. Elle consomme quand même un snapshot,
      pour le motif qui n'a jamais bougé — un tour qui sauterait d'Awaken à Scoring aurait l'air
      complet et personne ne saurait plus où les déclenchements doivent aller. Les **quatre autres**
      émetteurs de phase (`cleanup_started`, `unit_readied`, `main_phase_started`,
      `showdown_started`, `combat_opened`) sont **hors périmètre nommé** de la task-57 et
      appartiennent à la task-60 : celle-ci n'a écrit QUE celui que `[Temporary]` écoute.
- [ ] **317.2.f** — reboucler sur FEPR. Le quart restant de l'Expiration Step, nommé dans le
      docblock d'`ExpireTurn`.

          pile — la stance de `TurnState` (310) une fois de plus ;
        - **ce qu'il faut lire est « déclenchée » et non « capacité »** : la 346.1 exempte une
          **déclenchée** et jamais une **activée** (377), que son contrôleur a décidé de jouer comme
          il aurait joué une carte. `awaitsItsController()` distingue exactement les deux, et c'est
          le champ que la task-29 avait écrit pour une autre question (schéma 1.21).

        **La seconde moitié de la 346.1 est VIDE et le restera** : une capacité qui `[Add]`
        n'atteint jamais la Chain (429.2), donc il n'y a rien à en exempter.

        **Isolée sur `main`, elle ne déplace RIEN** — 17/50/32,1/σ9,5, 20-10, 13 630 pas, suite
        identique graine par graine. Le gel n'était atteignable qu'avec les cartes de la tranche 3,
        ce qui est la preuve qu'elle appartient bien à celle-ci.
      - **`PASS_PRIORITY` dans `session_decisions`** — **atteint depuis la task-04**, exactement
        comme annoncé : le premier sort jouable ouvre l'étape Execute (359.3.c), et chaque passe
        s'y consigne — `decided_by` vaut `pass_always` pour un siège CPU, et rien pour un humain,
        qui a choisi lui-même.
      - **318-324, le Cleanup — écrit (task-05).** Le point d'accroche vide de la task-03 est
        devenu la routine : les **quatorze** sous-étapes de la 323 dans l'ordre du règlement (dont
        les vides, nommées), le point fixe de la 322 avec un plafond qui **lève**, les Special
        Cleanups de la 324, et les deux exclusions mutuelles encodées dans la **structure** — la
        320 parce que `Cleanup` ne connaît pas `ChainProcess` et n'atteint la Chain que par un
        **événement**, la 321 parce que `EffectExecutor` ne connaît pas `Cleanup` (un test le
        vérifie sur le fichier lui-même). La 323.1 est bien passée par là plutôt que d'être
        réécrite : `Boardgame::checkVictoryCondition()` reste l'implémentation, `ScoreHolds` ne
        l'appelle plus.

        **Ce que la table de ce docblock disait de la 323 était FAUX**, et ça méritait le grep :
        elle numérotait 323.4 = perte de contrôle d'un battlefield et 323.5 = rappel, là où le
        règlement met 323.4 = les déclenchements de mort et 323.5 = le Kill — et compte quatorze
        sous-étapes, pas dix.
