# Task 14 — Dériveur de playbook, v1 (chaîne + mulligan)

**Hors de la série 01→13** : cette task ne traduit pas la guideline workflow mais « Le cycle du
plan » (`.agent/roadmap.md`, guideline corrigée le 2026-08-14 — le plan d'un deck se **dérive**
de son étude, se **confronte** en simulation puis en parties réelles, et tout écart **corrige
l'étude**). Cadrée le 2026-08-14, **sans code** : les ⚖️ se posent au moment d'écrire.

## Objectif

Un deck du corpus obtient un `Resources/Decks/{slug}.playbook.json` **dérivé de son étude** — la
chaîne nommée depuis l'inventaire de l'étape 12, les valeurs visées de la main d'ouverture lues
dans ses KPI — et un siège CPU en `deck_plan` cesse de se replier : `KeepsForPlanPolicy` répond,
le snapshot nomme la politique du plan. Le même jour, la dérivation est **confrontée** en
simulation : `riftbound:mulligan:measure` chiffre la politique dérivée contre les politiques
existantes, `riftbound:mulligan:oracle` chiffre son écart au plafond. Le comportement obtenu
n'est pas « un fichier existe » : c'est « un plan dérivé joue, et son écart est mesuré ».

**Borne assumée : le mulligan seulement.** Le moteur ne sait jouer que 11 cartes et un siège CPU
n'en joue aucune (task-07) ; toute section « quoi jouer au tour N » serait dérivable mais
**inconfrontable** — ce que la stratégie interdit : une analyse doit être confrontable avant
d'être juste. Chaque section future du playbook s'ajoute quand le moteur sait exercer ce qu'elle
affirme, pas avant.

## Références

- `.agent/roadmap.md` « Le cycle du plan » et « Ce qu'une étude externe du playbook a ajouté » ;
  `.agent/database.md` (`deck_plan`, « le repli se lit dans la partie et non dans la colonne »).
- `src/Plugin/Riftbound/document/deck-analyse/` : étape 10 (mesure croisée du mulligan), étape 12
  (inventaire de chaînes), `kpi-draw`, `kpi-combo`, `limits.md#on-the-play-deux-decks`.
- Règle 117 — le seul point de règle que la v1 touche.

## Existant — tout est écrit sauf le dériveur

| Quoi | Verdict |
|---|---|
| `RiftboundDeckInteractions::derive` — l'inventaire des chaînes d'un deck (pairings, clefs) | **Conserver** : la source de la chaîne. Le dériveur le lit, ne le réimplémente jamais — l'étape 12 a payé deux fois pour apprendre que deux dérivations d'un même fait divergent en silence. |
| `ChainCriteriaFactory` / `DerivedChain` — résout une chaîne **nommée**, rend la courbe de critères | **Conserver le contrat, mettre à jour le docblock** : il cite l'ancienne doctrine (« la raison même pour laquelle un playbook est déclaré »). Le contrat, lui, ne bouge pas : chaîne nommée, jamais de repli silencieux. Ce qui change est *qui nomme*. |
| `DeckPlaybookLoader` — lit `{slug}.playbook.json` : `archetype`, `entries[]` (`criterion`, `chains`, `combos`, `against`, `onThePlay`) | **Conserver et mettre à jour** : le format existant est celui que le dériveur remplit — pas de second format. Le docblock (« hand-written… not generated ») et le message d'erreur (« A plan is declared, never derived ») citent l'ancienne doctrine. |
| `KeepsForPlanPolicy` (`keeps_for:{critère}`) + `RiftboundSeatPolicyResolver` | **Conserver** : les consommateurs, en attente de données. Seul le critère de chaîne est câblé — suffisant pour la v1, qui dérive une chaîne. |
| Les 27 KPI, `resources/deck-baseline/`, `riftbound:deck-analyse:remeasure` | **Conserver** : la source des valeurs visées, et la discipline de suivi (un chiffre publié se re-mesure). |
| `riftbound:mulligan:measure` / `riftbound:mulligan:oracle` | **Conserver** : le temps 2 tout entier, déjà écrit. L'oracle a déjà produit l'argument de cette task : le critère actuel sature au tour 2. |

## Spécification

### Tranche 1 — le dériveur

Une commande (nom ⚖️ n°4) produit `Resources/Decks/{slug}.playbook.json` depuis l'étude du deck :

- la **chaîne** : nommée depuis l'inventaire de l'étape 12, sous un critère de sélection
  **mesuré** (⚖️ n°1) quand le deck en porte plusieurs ;
- les **valeurs visées du mulligan** : le `criterion` de l'entrée, construit depuis les KPI du
  deck — jamais un seuil choisi ;
- la **traçabilité** : chaque valeur du fichier cite sa mesure (quel KPI, quelle dérivation).
  C'est la différence contractuelle entre une hypothèse et un verdict : une hypothèse cite ce
  qui la fonde, un verdict ne cite rien ;
- la **provenance** : le fichier porte de quoi identifier la version de l'étude qui l'a produit
  (⚖️ n°2), pour que le snapshot puisse un jour dire quel plan — et quelle version — a joué ;
- **idempotence** : deux runs sur le même corpus produisent le même fichier, et le fichier est
  **suivi dans git** (⚖️ n°3) — toute dérive de l'étude produit alors un diff, même raisonnement
  que `deck-baseline`.

Un guide de deck lu reste un **intrant de contrôle**, jamais la source : si la dérivation ne
retrouve pas le plan que le guide décrit, l'écart s'instruit (vraisemblablement dans
`limits.md`), il ne s'écrase pas.

### Tranche 2 — la confrontation (temps 2) — **livrée le 2026-08-15**

Les nombres sont publiés dans le dossier deck-analyse
(`document/deck-analyse/roadmap.md#etape-13-confrontation`), comme les mesures existantes. En
résumé, 20 000 parties par case, colonne du critère de chaîne `d0` :

| Deck | plan dérivé | `unplayable_first_turn` | `keep` | ce que le plan coûte sur le critère générique |
|---|---|---|---|---|
| `Zed Lex 1` (`event:move_completed`) | **0,2733 / 0,2674** | 0,2426 / 0,1923 | 0,1385 / 0,1308 | 0,0003 / 0,0003 |
| `Lux Infinite Combo` (`event:permanent_killed`) | **0,5691 / 0,5685** | 0,4083 / 0,3702 | 0,3428 / 0,3363 | 0,0024 / 0,0016 |

**Le plan dérivé n'a fait pire qu'`unplayable_first_turn` sur aucune colonne des deux decks** — ce
qui n'était pas acquis, puisqu'il jette des cartes parfaitement jouables. La consigne « si le plan
dérivé fait pire, c'est un résultat qui rouvre l'étude » n'a donc pas eu à s'appliquer, et elle
reste la règle.

**Une limite est publiée plutôt que contournée** : `riftbound:mulligan:oracle` n'accepte que
`keep`, `unplayable_first_turn` ou des positions, et son plafond porte sur le seul critère « la main
a un coup jouable au tour T » — qui **sature** sur les deux decks de référence (+0,0000 pour
`Zed Lex 1`). Il ne sait donc pas donner de plafond à un plan de chaîne : **le temps 2 n'est
outillé qu'à moitié**, et ce qui le débloquerait est un `--criterion` sur l'oracle
(`#etape-13-oracle`).

Sur au moins les deux decks de référence du dossier deck-analyse : `measure` en croisé
(`keeps_for:{critère}` contre `keep` et `unplayable_first_turn`, les quatre blocs habituels) et
`oracle` pour l'écart au plafond. Les nombres se publient dans le dossier deck-analyse comme les
mesures existantes. **Si le plan dérivé fait pire qu'`unplayable_first_turn`, c'est un résultat,
pas un échec** : il rouvre l'étude — c'est exactement le cycle, exercé pour la première fois.

## Décisions ouvertes ⚖️ — **les quatre sont rendues**

1. **Le critère qui nomme LA chaîne — tranché par Raulnet le 2026-08-15**, sur la comparaison
   chiffrée que le dériveur a produite en refusant. Le protocole a été suivi de bout en bout : le
   dériveur a calculé les candidates sur tout le corpus, **refusé** les 26 decks à plusieurs
   chaînes, publié la comparaison, et le critère a été nommé **après**.

   **Ce que la comparaison montrait** — les trois candidats envisagés ne désignaient la même chaîne
   que sur **7 des 26 decks (27 %)** :

   | Candidat | Ex æquo | Sans réponse | Ce que la mesure lui reprochait |
   |---|---|---|---|
   | assemblage max (KPI 6, main d'ouverture) | 2 / 26 | 0 | sélectionne la clef la plus **large**, pas le plan : sur `Zed Lex 1` il désignait `zone:self:hand` là où l'étape 10 a étudié `event:move_completed` |
   | goulot d'exemplaires max (min des deux bouts) | 6 / 26 | 0 | peu discriminant, et un compte de copies ne dit rien de ce que la chaîne **fait** |
   | plafond max (étape 12) | 3 / 26 | **3 / 26** | n'existait pas hors des clefs `event:` — donc pas un ordre total |

   **La décision est en deux temps, et le premier fait disparaître le reproche du troisième :**

   1. **Les candidates sont bornées à la nature `trigger_enabling`** — c'est ce que les étapes 10
      et 12 appellent une chaîne ; `zone:` et `resource:` sont `cost_enabling` et sortent. Le
      plafond devient alors **toujours défini**, et `zone:self:hand` cesse de gagner par sa largeur.
   2. **La chaîne retenue est celle au plus haut plafond**, départagée par la **probabilité
      d'assemblage** en cas d'égalité — l'assemblage survit là où sa propriété d'être toujours
      défini est exactement ce qu'on demande à un départage.

   **Décompte du corpus après bornage** : **9** decks sans chaîne (aveu nommé, pas de playbook),
   **11** à chaîne unique, **14** tranchés par le critère.

   **Le contrôle qui valide la décision** : sur `Zed Lex 1` le critère désigne
   `event:move_completed`, la chaîne que l'étape 10 avait étudiée à la main — la dérivation retrouve
   le plan qu'un humain avait nommé, sans qu'on le lui ait dit.

   **La piste oracle est écartée nommément** : un plafond de rejouabilité n'est jamais une
   stratégie, donc il chiffrerait l'écart d'une chaîne à son propre plafond et non sa supériorité
   sur une autre.

   **Ce qui reste un refus** : une égalité sur les **deux** mesures. Aucun deck du corpus n'y tombe
   aujourd'hui ; la garde protège le jour où un set en produira une, parce que départager par
   l'ordre des clefs nommerait un plan que rien ne fonde.

   ---

   **AMENDÉ le 2026-08-16 (Raulnet), sur ce que l'étape 14.1 a rendu visible.** La mesure de lien
   pratique a montré que le critère ci-dessus retenait, sur un deck, une chaîne **démontrée
   inerte** : `Kai Sa Daughter Of The Void By Prohell` suivait `event:permanent_killed`, dont les
   deux fournisseurs tuent du **gear** et les deux écouteurs sont des **unités** dont le Deathknell
   part quand elles meurent. Tuer du gear ne fait jamais mourir une unité — les quatre couples sont
   nominaux, et la chaîne ne se déclenche jamais.

   **Un second bornage s'ajoute donc au premier, sous la forme d'un quatrième motif mesuré** :

   3. **Les candidates dont TOUS les couples sont `nominal` sortent**, sous le motif
      `practically_inert`, à côté de `not_a_trigger_chain`, `out_of_hand` et `degenerate`. Il lit
      un verdict de `ChainLink`, il n'en fabrique aucun — c'est la même forme que les trois autres.

   **Les chaînes `indeterminate` restent éligibles**, et c'est la moitié qui empêche le motif de
   déborder : `nominal` est une **démonstration** (une restriction écrite des deux côtés), quand
   `indeterminate` est un `unrecorded`, c'est-à-dire un trou de grammaire tarifé dans
   `report-gaps`. Faire dépendre le plan d'un deck de ce que le corpus n'a pas encore su lire est
   ce que ce dossier refuse partout ailleurs — c'était l'option 3 du point d'arrêt, écartée.

   **Le diff mesuré** : 34 decks, **25 playbooks** (inchangé), et **un seul** change de plan —
   `Kai'Sa` bascule sur `event:card_played` (plafond ≤1, assemblage **0,0821**, lien **pratique
   4/4**), là où l'ancien plan était à ≤2 pour 0,0423 et un lien nominal. `Vex Champion Deck`
   **garde** son `event:unit_stunned` indéterminé 7/7, ce qui est la décision appliquée. Les 25
   fichiers bougent quand même : le critère ayant changé pour tout le monde, une provenance qui ne
   bougerait pas serait fausse.

   **Confronté avant d'être cru** (temps 2, 20 000 parties par case) : le nouveau plan double la
   colonne qui le décrit — **0,1695 / 0,1726** contre 0,0825 / 0,0822 pour `keep` et 0,0617 /
   0,0939 pour `unplayable_first_turn`. Il coûte en revanche **0,0413 / 0,0045** de jouabilité T1,
   plus que les 0,0003–0,0024 des deux decks de l'étape 13 : ce deck creuse réellement, et le
   chiffre est publié tel quel. Détail complet dans le dossier deck-analyse
   (`roadmap.md#etape-14-amendement`).
2. **La provenance — tranchée (Raulnet, 2026-08-15)** : un bloc `derivedFrom` au niveau du
   fichier — date de dérivation, empreinte du corpus (la liste du deck), et pour **chaque**
   valeur du playbook la mesure qui la fonde (quel KPI, quelle dérivation). C'est l'exigence de
   traçabilité de la spec regroupée sous une forme que le snapshot pourra citer au temps 3.
3. **Le suivi git — tranché (Raulnet, 2026-08-15)** : suivi, comme `deck-baseline`. Le diff est
   le seul garde contre une étude qui bouge en silence.
4. **`archetype` — tranché (Raulnet, 2026-08-15)** : valeur d'aveu nommée en v1 (`underived` ou
   équivalent), jamais une prétention — même logique que `never_plays_a_card`. L'archétype réel
   viendra avec l'étude qui sait le fonder (DeckProfile / CardKnowledge). Si le loader refuse la
   valeur d'aveu, c'est le loader qu'on amende, pas l'aveu qu'on maquille. Le **nom de la
   commande** suit la convention existante (`riftbound:playbook:derive`) — réglé par convention,
   pas un arbitrage.

## Ce que la tranche 1 a trouvé — livrée le 2026-08-14

Trois découvertes, toutes issues du même endroit : **le KPI 6 et `ChainDistanceCriterion` ne posent
pas la même question, et rien ne le disait.** Le premier demande « ce deck peut-il assembler la
chaîne ? » et tient pour toujours disponible ce qui n'est jamais tiré (Chosen Champion 108.3.d,
Champion Legend) ; le second ne regarde que la **main**.

- **Une chaîne peut être hors de portée de toute main** (`out_of_hand`). Quand une extrémité n'a
  aucun exemplaire tirable, le critère reste à distance ≥ 1 pour toujours et `KeepsForPlanPolicy`
  mulliganerait **toutes** les mains jusqu'à la limite, après une carte qu'aucune pioche ne peut
  donner. C'est un défaut qui n'aurait rien fait planter.
- **Une « chaîne » peut n'avoir qu'un bout** (`degenerate`) : une extrémité entièrement contenue
  dans l'autre, donc deux rôles qui sont la même carte. Le KPI 6 le diagnostique en **refusant de
  chiffrer** ; le test passe donc par le silence de la mesure et non par un second calcul de
  recouvrement. `ChainDistanceCriterion` ne s'en apercevrait pas — il vérifie que deux rôles sont
  non vides, jamais qu'ils sont **distincts**.
- **44 chaînes portent un rôle garanti**, et leur chiffre d'assemblage répond alors à la question
  du KPI, pas à celle du mulligan. Sur `Zed Lex 1`, `zone:self:hand` a le Legend d'un bout et le
  Chosen Champion de l'autre : le KPI publie **1,0000**, ce qui est vrai de SA question. Le nombre
  est marqué d'un astérisque plutôt que tu ou corrigé.

**Recoupement qui valide l'approche** : la probabilité d'assemblage est le KPI 6 posé sur les deux
extrémités, en main d'ouverture (tour 0 — `cardsSeen()` ajoute une pioche par tour, donc le tour 1
en verrait cinq et répondrait à autre chose). Sur `Zed Lex 1` / `event:move_completed` elle rend
**0,1354**, exactement la forme close que l'étape 10 publie pour `chain_distance:…:d0`.

**Le point `d0` n'est pas un seuil coupé** : c'est la définition de « la chaîne tourne » — une
chaîne à laquelle il manque un rôle ne peut pas être jouée. L'étape 10 l'a mesuré dans les deux
sens (`keeps_for:d0` domine faiblement `keeps_for:d1`, et se tromper de point coûte quatre fois
plus cher que de ne pas jouer le plan).

## Critères d'acceptation

- Le dériveur tourne sur **tout le corpus** sans erreur ; relancé, il ne produit **aucun diff**.
- Chaque valeur d'un playbook produit est traçable à une mesure nommée — un test le vérifie sur
  la structure du fichier, pas sur un exemple.
- Sur un deck avec playbook, une partie `deck_plan` ne se replie plus : le snapshot porte
  `keeps_for:{critère}` — le contrat « le repli se lit dans la partie » montre pour la première
  fois un plan suivi.
- Les mesures du temps 2 existent pour les decks de référence et sont publiées dans le dossier
  deck-analyse.
- Les docblocks et messages qui citent « déclaré, jamais dérivé » (`ChainCriteriaFactory`,
  `DeckPlaybookLoader`) sont repris **dans le même chantier** — pas un de plus ne doit survivre.
- `make test`, `make stan` muets.

## Hors périmètre

- Toute section du playbook au-delà du mulligan (« quoi jouer au tour N ») — inconfrontable tant
  que le moteur ne l'exerce pas.
- `CardKnowledge` (graphe de synergies événement → écouteur, combos par cycles de causalité —
  les deux idées de l'étude externe) : enrichissement des versions suivantes du dériveur,
  phase 3. La v1 n'en a pas besoin : la chaîne et les KPI suffisent.
- **Persister le `MulliganOutcome`** — le successeur immédiat (temps 3 du cycle), item roadmap à
  part entière, séquencé juste derrière cette task.
- Les profils d'IA et `risk_tolerance` — l'autre moitié du tableau du mulligan : le playbook dit
  *ce qu'on cherche*, jamais *jusqu'où creuser*.
- `against` (le plan qu'on croit affronter) et les critères non-chaîne de
  `RiftboundSeatPolicyResolver`.

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### Le dériveur de playbook, sa confrontation et le contrôle « dérivation contre guide » — déménagé de `.agent/plan-de-deck.md`

- [x] Écrire le **dériveur de playbook** — **tranche 1 livrée (2026-08-14)**, `riftbound:playbook:
      derive`. Produit `Resources/Decks/{slug}.playbook.json` depuis l'étude du deck : l'inventaire
      de l'étape 12 nomme la chaîne, le critère est le point `d0` de sa courbe, et le bloc
      `derivedFrom` cite la mesure de **chaque** valeur — un test le vérifie sur la structure du
      fichier, pas sur un exemple. Format inchangé (celui que `DeckPlaybookLoader` lisait déjà),
      fichiers suivis dans git, deux passages sans diff.

      **Trois choses trouvées en l'écrivant, et deux d'entre elles bornent ce qu'une chaîne peut
      être** — toutes trois nées du même endroit : le KPI 6 et `ChainDistanceCriterion` ne posent
      pas la même question, et rien ne le disait.

      - **une chaîne peut être hors de portée de toute main.** Le critère cherche ses rôles EN
        MAIN ; quand une extrémité n'a aucun exemplaire tirable (elle n'est qu'en Champion Zone ou
        en Legend Zone), il reste à distance ≥ 1 pour toujours et `KeepsForPlanPolicy`
        mulliganerait **toutes** les mains jusqu'à la limite, après une carte qu'aucune pioche ne
        peut donner. Écartée sous le motif `out_of_hand` ;
      - **une « chaîne » peut n'avoir qu'un bout** : quand une extrémité est entièrement contenue
        dans l'autre, les deux rôles sont la même carte. Le KPI 6 le diagnostique en **refusant de
        chiffrer** (ses groupes deviennent vides une fois rendus disjoints) là où le critère aurait
        mesuré la présence d'UNE carte — ce que son propre docblock renvoie au KPI 3. Motif
        `degenerate`. **27 chaînes du corpus** tombent sous l'un des deux motifs ;
      - **44 chaînes portent un rôle garanti**, et pour celles-là le chiffre d'assemblage répond à
        la question du KPI (« ce deck peut-il assembler ? ») et non à celle du mulligan (« cette
        main s'en approche-t-elle ? »). Sur `Zed Lex 1`, `zone:self:hand` a le Legend d'un bout et
        le Chosen Champion de l'autre : le KPI publie **1,0000**, ce qui est vrai de SA question.
        Le nombre reste juste, il n'est pas la réponse — la commande le marque d'un astérisque
        plutôt que de le taire ou de le corriger.

      La probabilité d'assemblage n'est pas une formule neuve : c'est le **KPI 6 posé sur les deux
      extrémités**, en main d'ouverture (tour 0 — `cardsSeen()` ajoute une pioche par tour, donc le
      tour 1 en verrait cinq et répondrait à autre chose). Recoupée contre un chiffre déjà publié :
      `Zed Lex 1` / `event:move_completed` rend **0,1354**, exactement la forme close que
      l'[étape 10](../src/Plugin/Riftbound/document/deck-analyse/roadmap.md#etape-10-criteres)
      publie pour `chain_distance:…:d0`.

- [x] **La confrontation du plan dérivé (temps 2) — livrée (2026-08-15)**, et publiée dans le
      dossier deck-analyse (`document/deck-analyse/roadmap.md#etape-13`). 20 000 parties par case,
      les quatre blocs, sur les deux decks de référence — désormais couverts par la dérivation.

      **Le plan dérivé domine, et il n'a fait pire qu'`unplayable_first_turn` sur aucune colonne
      des deux decks** — ce qui n'était pas acquis, puisqu'il jette des cartes parfaitement
      jouables. Colonne du critère de chaîne `d0`, en premier / en second :

      | Deck | plan dérivé | `unplayable_first_turn` | coût sur le critère générique |
      |---|---|---|---|
      | `Zed Lex 1` (`event:move_completed`) | **0,2733 / 0,2674** | 0,2426 / 0,1923 | 0,0003 / 0,0003 |
      | `Lux Infinite Combo` (`event:permanent_killed`) | **0,5691 / 0,5685** | 0,4083 / 0,3702 | 0,0024 / 0,0016 |

      **Une limite est publiée plutôt que contournée** : `riftbound:mulligan:oracle` n'accepte que
      `keep`, `unplayable_first_turn` ou des positions, et son plafond porte sur le seul critère
      « la main a un coup jouable au tour T » — qui **sature** sur les deux decks (+0,0000 pour
      `Zed Lex 1`). Il ne sait donc pas donner de plafond à un plan de chaîne : le temps 2 n'est
      outillé qu'**à moitié**. Ce qui le débloquerait est un `--criterion` sur l'oracle, qui
      rejouerait les onze branches en notant la distance à la chaîne — un outil de mesure de plus,
      pas une correction de celui-ci.

      **Le mulligan est la première section à prévoir**, et elle se sépare en deux moitiés qui
      n'appartiennent pas à la même couche :

      | Qui décide | Quoi | Où |
      |---|---|---|
      | Le **playbook** | les valeurs visées — quelles statistiques la main d'ouverture doit atteindre pour que le plan tienne | `{slug}.playbook.json` |
      | Le **profil d'IA** | jusqu'où creuser pour s'en approcher, donc la prise de risque | `ai_profiles.risk_tolerance` (`.agent/ai.md`) |

      Le playbook dit *ce qu'on cherche*, jamais *quand mulliganer*. Deux profils lisant le même
      plan doivent pouvoir décider différemment sur la même main — un profil prudent garde une
      main qui n'atteint pas la cible, un profil agressif la creuse — sans quoi le seuil serait
      écrit dans le plan et le profil ne servirait à rien. C'est aussi ce qui rend la mesure
      lisible : `riftbound:mulligan:oracle` chiffre déjà l'écart d'une politique à son plafond, et
      cet écart devient l'axe sur lequel une prise de risque se compare.

      **Aucun seuil n'est choisi**, ici comme partout : un seuil de ce projet est mesuré ou
      n'existe pas (`resources/deck-baseline/`). La valeur visée d'un plan est donc une cible
      lue dans les KPI du deck, et la tolérance du profil se règle contre l'oracle, pas au goût.
- [x] **La confrontation « dérivation contre guide » — exercée (2026-08-15).** Le contrat que le
      dériveur portait depuis son cadrage (« *un guide de deck lu reste un intrant de contrôle : si
      la dérivation ne retrouve pas le plan que le guide décrit, c'est un écart à instruire, pas à
      écraser* ») a enfin eu son intrant : `kennen_miracle_yt`, 35e liste du corpus, déposée **avec**
      la transcription du guide vidéo de son auteur.

      **La dérivation retrouve le plan.** Elle retient `event:move_completed`, dont les deux
      extrémités sont exactement les cartes dont le guide fait son ouverture idéale, et le mulligan
      que l'auteur décrit à voix haute **est** le critère `d0` sans le nommer. C'est le second
      contrôle du genre après `Zed Lex 1`, et le premier contre une source qui **ignore ce projet** —
      ce qui écarte le biais du lecteur que le premier ne pouvait pas écarter.

      **Trois pertes ont été tarifées plutôt qu'écrasées**, chacune d'une cause différente : l'index
      d'interactions ne lisait jamais `fromZone` (**68 cartes**, dont **41** sur `zone:self:trash`
      contre 5 demandeurs) — **corrigé le 2026-08-16**, voir ci-dessous ; le lien
      `predict → card_seen_while_looking` est
      **délibérément** absent faute d'une règle qui nomme le moment, et son refus cesse d'être
      gratuit maintenant qu'un deck réel en fait un moteur ; et un coût réduit par la **taille**
      d'une zone n'a aucun rôle dans un index qui n'en connaît que deux, produire et consommer.
      Aucun KPI n'a bougé, aucun dictionnaire n'a été complété, `predict` n'a pas été câblé.
      L'instruction complète, avec ce qui débloque chacune :
      `document/deck-analyse/limits.md#derivation-contre-guide`.

      **La première des trois est fermée (2026-08-16), et la prédiction qui l'accompagnait est
      VÉRIFIÉE.** `InteractionIndexBuilder` lit `fromZone` à côté de `target.zone` :
      `zone:self:trash` passe de **5 demandeurs à 47**, **65 cartes** changent d'entrée, et les
      appariements de coût du corpus montent de 77 à 91. La perte annonçait qu'un index qui gagne
      des cartes « déplace des plafonds, donc des plans, donc les `.playbook.json` suivis » et
      pariait dans le même souffle que non, parce que `zone:` est une clef `cost_enabling` hors des
      candidates par le ⚖️ n°1. **C'est le second qui est vrai, et il est mesuré** : les
      appariements `trigger` du corpus sont **inchangés** (58 → 58), la re-dérivation rend
      *0 écrit, 26 inchangés, 9 sans chaîne*, et aucun playbook ne bouge. Aucun KPI ne bouge non
      plus (384 valeurs, 0 écart) — les KPI lisent les artefacts et le profileur, jamais cet index.

      **Deux décisions ont été prises en écrivant**, toutes deux instruites sur des cartes réelles
      et vérifiées par un test qui rougit sans le correctif : la zone écrite **remplace** celle que
      la table donne au verbe et ne s'y ajoute pas (`play` vide la *main* d'après `EffectZoneMap`,
      ce qui est faux d'un sort joué depuis la défausse — `Fizz, Trickster` passe de
      `zone:self:hand` à `zone:self:trash` au lieu de demander les deux) ; et un `fromZone` **sans
      propriétaire** retombe sur le côté du verbe plutôt que sur `either`, sans quoi `Here to Help`
      (« *play a unit from hand* », 353) aurait perdu une précision que l'index tenait déjà.

### La boucle de confrontation et les critères autres que la chaîne — déménagé de `.agent/plan-de-deck.md`

- [ ] **La boucle de confrontation du plan**, temps 2 et 3 du cycle. En simulation, l'outillage
      existe déjà pour le mulligan (`measure` chiffre la politique du plan, `oracle` son écart au
      plafond) ; il manque son équivalent pour le reste du plan à mesure que le moteur sait jouer
      plus de cartes. **Le troisième temps a désormais sa donnée** : « Persister le
      `MulliganOutcome` » (ci-dessous) est livré, et une partie jouée dit maintenant quel plan —
- [ ] Construire les critères **autres que la chaîne** dans `RiftboundSeatPolicyResolver`. Un plan
      qui nomme un critère de combo se replie en silence aujourd'hui ; seul le critère de chaîne
      est câblé, parce que `DerivedChain` est le seul endroit qui produise le critère *et* la
      politique depuis une dérivation unique.

### Depuis `CLAUDE.md` § Commands (task-152, 2026-09-24)

```bash
# Le plan d'un deck, DÉRIVÉ de son étude puis confronté (`.agent/plan-de-deck.md`, « Le cycle du plan »).
# Produit `Resources/Decks/{slug}.playbook.json` — la chaîne nommée par l'inventaire de chaînes, le
# critère au point `d0` de sa courbe, et un bloc `derivedFrom` qui cite la mesure de CHAQUE valeur.
# Fichiers SUIVIS dans git, même raisonnement que `resources/deck-baseline/` : ce qui compte est
# qu'ils bougent quand l'étude bouge. Deux passages ne produisent aucun diff — `derivedAt` date le
# CONTENU et non le passage, sans quoi un fichier suivi bougerait tous les jours pour rien.
# QUELLE chaîne un deck joue est MESURÉ, jamais choisi : les candidates sont bornées à la nature
# `trigger_enabling` (ce que l'étude appelle une chaîne — les clefs de zone/ressource sont des
# appariements de COÛT), la retenue est celle au plus haut plafond, et l'égalité se départage par la
# probabilité d'assemblage. 25 decks sur 37 ont un playbook ; les 12 autres n'ont aucune chaîne
# retenue et n'en obtiennent pas — un aveu, pas un plan par défaut. Un ex æquo sur les DEUX mesures
# reste un refus bruyant (aucun deck n'y tombe). `--candidates` publie la comparaison sans classer
# de colonne.
# Cinq motifs écartent une chaîne, tous mesurés : une nature qui n'est pas un déclenchement, un
# lien que l'étape 14.1 démontre INERTE (tous ses couples nominaux — les deux bouts partagent un
# événement sans jamais se déclencher ; les liens indéterminés, eux, restent éligibles : un trou de
# grammaire ne décide pas d'un plan), un lien qui vit par des cartes qu'AUCUNE MAIN ne tire (toutes
# les cartes comptées d'une extrémité sont nominales, ses seuls couples vivants étant au sideboard),
# une extrémité qu'aucune main ne peut tirer (le critère mulliganerait à l'infini après elle), et
# deux extrémités qui sont la même carte (le KPI refuse de la chiffrer).
# IL RETIRE AUSSI CE QU'IL NE DÉRIVE PLUS : un playbook qui survit à sa dérivation se lit comme un
# plan courant, et le loader ne saurait pas faire la différence.
```
