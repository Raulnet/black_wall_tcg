# Task 110 — le cinquième motif de refus d'une chaîne : un lien vivant que la MAIN ne tire pas (`inert_in_hand`) — et le playbook d'Ornn, enfin retiré (micro-task de playbook)

**Cadrée le 2026-09-13 (l'écart publié par la task-105, « ok » de Raulnet le jour même) —
micro-task, affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un seul agent, une
commande à la fois ; **en file au merge de la 109, avant la 106**). **Les deux ⚖️ sont CONFIRMÉS par
Raulnet le 2026-09-13 (options A, les recommandations — « on peut reprendre sur Riftbound »,
Cyberpunk mis en pause).** Zéro `Game/`, zéro `Ast/Index/` (l'index
ne bouge pas d'un champ), zéro JS/CSS, aucun schéma : c'est un motif de plus dans
`ChainCandidate::unplannableReason()`, lu sur des mesures que la candidate porte **déjà**, et ce
qu'il déplace est un fichier suivi (`Resources/Decks/ornn_fire_below_the_mountain.playbook.json`)
— exactement ce que le suivi existe pour montrer.

## Le fait — trouvé par la task-105 en cherchant autre chose (`a8a4aaca`, 2026-09-13)

La 105 a fait lire le déterminant d'une cible : `Poro Snax` (coût `kill` de **lui-même**) ne
déclenche ni `Scuttle Crab` ni `Sprite Fountain`, et ses deux couples sont passés `nominal`
(4 pratiques → 2). Le cadrage annonçait que le playbook d'`Ornn Fire Below The Mountain` serait
alors refusé `out_of_hand`. **Il ne l'est pas, mesuré**, parce que les deux nombres qu'un refus
aurait dû croiser sont justes séparément et que **rien ne les lit ensemble** :

| Ce que la candidate porte | Valeur sur Ornn / `event:permanent_killed` | Ce qu'un motif en lit |
|---|---|---|
| `link.level` | `practical` — par `Disarming Rake` et `Pickpocket`, **au sideboard** | `practically_inert` : non, un couple vit |
| `link.byProvider` | `Poro Snax` → `nominal` ; `Disarming Rake`, `Pickpocket` → `practical` | **personne** |
| `countedProviders`, `providerCopies` | `[Poro Snax]`, **3** — la seule carte qui ne déclenche rien | `out_of_hand` : non, trois exemplaires |
| `countedConsumers`, `consumerCopies` | `[Scuttle Crab, Sprite Fountain]`, 6 | — |

Ce qu'aucun des quatre motifs ne dit est « *les seuls couples vivants de cette chaîne sont portés
par des cartes qu'aucune main ne peut tirer* ». Conséquence mesurée : `deck_plan` fait suivre au
siège CPU d'Ornn un plan vers une chaîne qui ne se déclenche jamais, `session_decisions.decided_by`
porte `keeps_for:chain_distance:event:permanent_killed:d0`, et **Ornn / Zed reste 22-8, 15 116
pas, identique graine par graine** avant et après la 105
([task-105](task-105-le-determinant-dune-cible-dans-chainlink.md#mesures)). C'est le cycle du plan
(`.agent/plan-de-deck.md`) qui trouve son second écart dans l'étude elle-même, après celui de la
105 — et `Ornn Fire Below The Mountain` est le **seul** occupant du corpus, mesuré par la 105.

## Ce qui existe, `fichier:ligne`

- `Service/Playbook/ChainCandidate.php` — `counts()` :154 (les cartes que les copies comptent,
  « *ce que `RiftboundAnalysisWindow::group()` a retenu dans l'appel même qui a produit les copies* »),
  `isReachableByDrawing()` :209 (`providerCopies > 0 && consumerCopies > 0`),
  `linkIsDemonstratedInert()` :285 (`level === nominal` ET au moins un couple confronté — « *une
  absence de mesure présentée comme une preuve* » est ce qu'il refuse), **`unplannableReason()`
  :310** — les quatre motifs dans l'ordre « du plus englobant au plus fin » ;
- `Service/Playbook/RiftboundChainCandidates.php:95-109` — la candidate reçoit `link` (avec
  `byProvider` / `byConsumer` depuis l'étape 14.4) et `countedProviders` / `countedConsumers` du
  **même** appariement ;
- `Service/DeckAnalyse/RiftboundDeckInteractions.php` — `linkFor()` :262 : `byProvider[carte]` est
  le **plus fort** des couples où la carte est fournisseur (« *jamais une moyenne* »,
  `#par-extremite`), tous écouteurs confondus, comptés ou non — et c'est la borne du ⚖️ n°1 ;
- `Service/Playbook/RiftboundPlaybookDeriver.php:170-194` — `planCandidatesOf()`, le docblock qui
  liste les exclusions ; `Command/RiftboundDerivePlaybookCommand.php:199-204` — les libellés de
  `--candidates` (« lien inerte », « hors main », « un seul bout ») ;
- `tests/Plugin/Riftbound/Service/Playbook/ChainCandidateTest.php` — un test par motif, dont
  `test_an_inert_chain_is_named_inert_even_when_it_is_also_out_of_hand()` :101 (l'ordre des motifs
  est testé) ;
- `.agent/plan-de-deck.md` — la table des quatre motifs et le paragraphe « *UN NIVEAU SE MESURE SUR
  TOUS LES APPARIEMENTS…* » que la 105 y a posé ; `document/deck-analyse/limits.md
  #derivation-contre-guide-ornn-faux` — le récit, et la ligne au présent de la 105.

## Spécification — une tranche, un commit

1. **⚖️ n°1 — sur QUELLE mesure le motif se lit** : **option A (recommandée)** — sur ce que la
   candidate porte déjà, sans un champ de plus dans l'index : la chaîne est refusée quand
   **toutes** ses cartes fournisseur comptées (`countedProviders`) sont `nominal` dans
   `link.byProvider`, **ou** toutes ses cartes écouteur comptées (`countedConsumers`) sont `nominal`
   dans `link.byConsumer`. Une carte comptée absente de la table (« *une extrémité non confrontée* »,
   `#par-extremite`) ne compte **pas** comme `nominal` — une absence de mesure n'est pas une preuve,
   la garde de `linkIsDemonstratedInert()`. **La borne est nommée** : `byProvider` résume la carte
   sur tous ses écouteurs, comptés ou non, donc un fournisseur compté dont le seul couple vivant
   est un écouteur du sideboard reste `practical` et la chaîne passe — le motif refuse **moins**
   que la vérité, jamais plus. **Option B** — publier la matrice des couples (`pairsByCouple`) dans
   l'index et lire exactement les couples (compté, compté) : un champ de plus dans
   `InteractionIndex.json` et dans `/api/decks/{id}/chains` pour un cas dont on ne sait pas s'il a
   un occupant. **La task MESURE l'écart entre les deux** : un test (ou un passage `--candidates`
   instrumenté) recompte, sur les 37 decks, les chaînes où A et B divergeraient — et publie le
   nombre. Zéro attendu ; si ce n'est pas zéro, les decks sont nommés et B se rouvre avec un
   occupant.
2. **⚖️ n°2 — un CINQUIÈME motif, ou une extension de `practically_inert`** : **option A
   (recommandée)** — un motif à lui, `inert_in_hand`, rangé **entre** `practically_inert` et
   `out_of_hand` (l'ordre « du plus englobant au plus fin » : la chaîne fonctionne, mais pas par
   les cartes qu'une main tire), avec son libellé dans `--candidates` (« inerte en main ») : un
   deck refusé pour ce motif ne se corrige pas comme un deck dont la chaîne est inerte (il suffit
   d'y mettre les cartes du sideboard), et fondre les deux effacerait cette différence — la raison
   même des quatre motifs. **Option B** — étendre `practically_inert` à « inerte sur les cartes
   comptées » : moins de vocabulaire, et un motif qui dirait deux choses.
3. **Tests** — `ChainCandidateTest` : le cas d'Ornn reconstruit (fournisseur compté `nominal`,
   fournisseurs non comptés `practical`) → `inert_in_hand` ; un écouteur compté `nominal` seul →
   idem ; un fournisseur compté `practical` → `null` ; une carte comptée **absente** de
   `byProvider` → `null` (pas une preuve) ; l'ordre des motifs (`practically_inert` gagne sur
   `inert_in_hand`, qui gagne sur `out_of_hand`) ; `link === null` (clef de zone) → le motif ne se
   pose pas.
4. `riftbound:playbook:derive` sur les 37 decks : **le playbook d'Ornn est retiré** (« *il retire
   ce qu'il ne dérive plus* »), et le dossier liste tout autre deck dont le plan, le lien ou le
   refus change — **aucun autre attendu**, la 105 ayant mesuré Ornn comme seul occupant ; si un
   autre bouge, il est nommé avec sa cause. `--candidates` avant/après. `app:deck:baseline`
   immobile (les chaînes n'y sont pas), `make deck-remeasure`, `make kpi-coverage`.
5. **Ornn Fire Below The Mountain / Zed Champion Deck**, 30 parties, graines 1..30 (avec
   `php -d memory_limit=4G`, trouvaille de la 105) : le siège Ornn passe de
   `keeps_for:chain_distance:event:permanent_killed:d0` à `unplayable_first_turn` dans
   `session_decisions.decided_by`, et l'issue est publiée telle quelle — **c'est la mesure que la
   105 promettait et n'a pas pu rendre**. Lux/Garen identique (aucune chaîne des deux côtés,
   vérifié par la 105).
6. Documentation : ce dossier ; `.agent/plan-de-deck.md` — la table des motifs gagne sa ligne, le
   paragraphe « *UN NIVEAU SE MESURE SUR TOUS LES APPARIEMENTS…* » est **remplacé** au présent (une
   phrase : le motif existe, sa borne, un lien ici — l'ancien état reste dans le dossier de la 105),
   le compte « 26 sur 37 » devient celui du jour ; `CLAUDE.md` et `.agent/database.md` pour le même
   compte et « cinq motifs » là où ils en disent quatre ; `limits.md#derivation-contre-guide-ornn-faux`
   gagne UNE ligne au présent (le plan est retiré, par quel motif) ; `make measures-index`.

### Mesures de fin

Le nombre de chaînes refusées `inert_in_hand` sur les 37 decks (attendu : 1), l'écart A/B mesuré
(attendu : 0), les playbooks retirés / modifiés / inchangés, la baseline immobile, Ornn/Zed
avant/après avec `decided_by`, `make test` au compte publié.

## Hors périmètre — nommé

- **`event:card_played` sans fournisseur** (Pit Crew), **`event:conquered` sans fournisseur au
  corpus**, **`cost_modifier` sans rôle d'index**, **`useRestriction` non typée** : les quatre
  chantiers d'INDEX nommés par la confrontation d'Ornn (réserve du plan 15), tous plus haut que ce
  motif — Ornn n'aura un plan **juste** qu'après eux, et ce que cette task lui donne est un
  **aveu juste** (`unplayable_first_turn`) à la place d'un plan faux ;
- **un critère de mulligan qui cherche le bout tirable d'une chaîne dont l'autre est garanti**
  (`.agent/plan-de-deck.md`, « Ce qui reste à écrire ») ;
- **le sideboard comme population** : que faire des cartes que le lien nomme vivantes et que la
  liste range hors du main deck est une question de `limits.md#decisions`, pas de ce motif.

## Livrée le 2026-09-14 — une tranche, un commit

`ChainCandidate::linkIsInertOnDrawnCards()` et le cinquième motif `inert_in_hand`, rangé **entre**
`practically_inert` et `out_of_hand` ; son libellé dans `--candidates` (« inerte en main ») et sa
ligne de légende ; le playbook d'`Ornn Fire Below The Mountain` **retiré** ; sept tests de plus.
**Zéro `Game/`, zéro `Ast/Index/`, zéro JS/CSS, aucun schéma, aucun champ d'index** — la lecture
porte sur ce que la candidate portait déjà (`countedProviders` / `countedConsumers` croisés avec
`link.byProvider` / `link.byConsumer`).

**Les deux ⚖️ ont été appliqués tels que Raulnet les a tranchés** (options A, 2026-09-13), et la
garde du n°1 est celle de `linkIsDemonstratedInert()` portée à la maille de la carte : une carte
comptée **absente** de la table par carte ne compte pas comme `nominal` — une extrémité non
confrontée est une absence de mesure, pas une preuve —, et une liste comptée **vide** ne démontre
rien non plus.

## Mesures

**Commandes à rejouer** (env chargé, dans le conteneur) :

```bash
php bin/console riftbound:playbook:derive --candidates
php bin/console riftbound:playbook:derive
php bin/console app:deck:baseline --game=riftbound     # ne doit bouger que son `generatedAt`
make deck-remeasure && make kpi-coverage
php bin/console riftbound:game:measure --deck1="Ornn Fire Below The Mountain" --deck2="Zed Champion Deck" --runs=30
php bin/console riftbound:game:measure --deck1="Lux Proving Grounds" --deck2="Garen Proving Grounds" --runs=30
```

### Une seule chaîne refusée sur les 37 decks

`--candidates` passe de « **11 sans, 15 à une seule**, 11 à plusieurs, 119 écartées » à
« **12 sans, 14 à une seule**, 11 à plusieurs, **120** écartées ». Le tableau normalisé (colonnes
recomposées, largeurs ignorées) ne diffère que d'**une ligne sur 157** :

| Deck | Clef | Avant | Après |
|---|---|---|---|
| `Ornn Fire Below The Mountain` | `event:permanent_killed` | *(retenue comme plan)* | **`inert_in_hand`** |

**Aucun autre deck ne bouge** — ni son plan, ni son lien, ni son refus —, ce que la task-105 avait
mesuré en nommant Ornn comme seul occupant du corpus.

### Les playbooks — 1 retiré, 0 réécrit, 25 inchangés (26 → 25)

`riftbound:playbook:derive` : « 37 deck(s) — **0 écrit(s), 25 inchangé(s), 12 sans chaîne à dériver
(dont 1 playbook(s) périmé(s) retiré(s)), 0 refusé(s)** ». Le seul fichier suivi qui bouge est
`Resources/Decks/ornn_fire_below_the_mountain.playbook.json`, **supprimé** — « il retire ce qu'il ne
dérive plus ».

<a id="ecart-a-b"></a>
### ⚠️ L'ÉCART A/B N'EST PAS ZÉRO — il vaut **1**, et il ne change aucun verdict

Le ⚖️ n°1 demandait de mesurer l'écart entre la lecture retenue (**A**, la table par carte de 14.4)
et la matrice exacte des couples (compté, compté) (**B**), en annonçant zéro. Mesuré sur les 37
decks par un passage instrumenté — **60 chaînes à lien confronté, 59 d'accord, 1 divergence** :

| Deck / clef | A | B | Ce que le verdict dit malgré tout |
|---|---|---|---|
| `Rumble Mecha Zero Battering Ram` / `event:permanent_killed` | **inerte** | vif | `practically_inert` — le motif d'avant répond en premier |

**La cause n'est pas celle que le cadrage envisageait, et elle inverse le sens de la borne.** Le
cadrage prévoyait que A refuse **moins** que B (la table par carte résume une extrémité sur tous ses
partenaires, sideboard compris), ce qui est vrai **tant que les deux extrémités ont des cartes
comptées**. Sur cette chaîne, `providerCopies` vaut **0** : la matrice (compté × compté) est
**vide**, donc B ne démontre rien — ce n'est pas « la vérité dit vif », c'est « B n'a rien mesuré ».
A, lui, lit six écouteurs comptés tous `nominal` dans `byConsumer`, une mesure réelle.

**Conséquence : rien ne se rouvre.** Cette chaîne est déjà refusée par `practically_inert` (son
niveau de ligne est `nominal`) **et** le serait par `out_of_hand` (zéro exemplaire fournisseur
tirable), donc les deux lectures produisent le **même** `unplannableReason()` partout sur le corpus.
La borne reste écrite au code (`ChainCandidate` `#la-borne`) plutôt que corrigée : publier la
matrice dans l'index coûterait un champ de `InteractionIndex.json` et de `/api/decks/{id}/chains`
pour un cas qui n'a **aucun occupant décisif**.

**Huit chaînes sont inertes en main sur les 37 decks, une seule est refusée POUR ça** — les sept
autres tombent d'abord sous `practically_inert`, ce qui est exactement ce que l'ordre des motifs
promet : `Annie Proving Grounds` / `event:card_played`, `Fiora Champion Deck` / `event:card_played`,
`Jinx Champion Deck Origin` / `event:card_played`, `Kai Sa Daughter Of The Void By Prohell` /
`event:permanent_killed`, `Ornn Poro Attack Force` / `event:permanent_killed`, `Renekton Nexus` /
`event:permanent_killed`, `Rumble Mecha Zero Battering Ram` / `event:permanent_killed`.

### La ligne de base est IMMOBILE

`app:deck:baseline --game=riftbound` ne déplace qu'une ligne, `generatedAt` — la distribution est
identique au caractère près. Le fichier est donc **restauré** et n'entre pas dans le commit.
`make deck-remeasure` : **429 valeurs, 0 écart**, 47/66 colonnes couvertes. `make kpi-coverage` :
**116 mécaniques, 85 écartées** — inchangé.

<a id="cpu-110"></a>
### CPU contre CPU — deux paires, 30 parties chacune, graines 1..30

| Paire | Avant | Après |
|---|---|---|
| `Ornn Fire Below The Mountain` / `Zed Champion Deck` | **22-8**, 15 116 pas, 30/30 terminées | **20-10**, 14 352 pas, 30/30 terminées |
| `Lux Proving Grounds` / `Garen Proving Grounds` | **14-16**, 17 270 pas, 30/30 | **14-16**, 17 270 pas, 30/30 — identique |

**`session_decisions.decided_by` du siège Ornn passe de
`keeps_for:chain_distance:event:permanent_killed:d0` à `unplayable_first_turn`** (30 lignes sur 30),
et le bloc `detail.plan` est **absent** sur ce siège — présent sur celui de Zed, qui garde
`keeps_for:chain_distance:event:move_completed:d0`. C'est la mesure que la task-105 promettait et
n'avait pas pu rendre.

**L'issue est publiée telle quelle : ce deck perd deux parties sur trente.** C'est attendu et ce
n'est pas un verdict — le plan retiré était **faux** (un `Poro Snax` sacrifié ne déclenche aucun
Deathknell), donc les deux points qu'il rapportait étaient portés par un mulligan creusant après une
chaîne qui ne tourne pas. Ce qu'un aveu juste vaut contre un plan faux ne se lit pas sur trente
parties d'une paire ; ce qui est mesuré est que le siège **cesse de prétendre** suivre un plan.
Les quatre chantiers d'INDEX que la confrontation d'Ornn a nommés (réserve du plan 15) restent
devant : ce deck n'aura un plan **juste** qu'après eux.

**Lux/Garen a été VÉRIFIÉ plutôt que supposé** : la colonne « avant » est la référence mesurée sur
`main` au cadrage (**14-16, 17 270 pas**), et le passage d'après-tranche la reproduit au caractère
près. Ce qui rendait le résultat prévisible est **structurel** et vérifiable au `grep` :
`ChainCandidate` n'a **aucun lecteur dans `Game/`** — ses sept appelants sont le dériveur, la
commande et la route des chaînes —, donc ce motif ne peut déplacer une partie qu'en **retirant un
fichier de playbook**, et aucun des deux decks n'en a jamais eu.

**Un écart de référence est nommé plutôt que tu** : la task-105 publiait **17 040 pas** sur cette
paire. Les 230 pas d'écart viennent d'une tranche antérieure (le plan 15 a livré 106 et 107 entre
les deux mesures), pas de celle-ci.

**0 gel sur les 60 parties** — 30/30 terminées sur chaque paire.

### Tests, stan, cs

`make test` : **3 069 tests, 56 648 assertions, OK** (3 PHPUnit Notices préexistantes), contre
**3 062** avant la task — les **7** tests ajoutés à `ChainCandidateTest`. `make stan` : *No errors*.
`make cs` : 0 fichier sur 979. `make test-suites-check` : 3 069 = 2 155 + 273 + 507 + 134.

## Journal des .agent

- `.agent/plan-de-deck.md` — le compte du jour (**25 sur 37**, 12 sans), la table des motifs qui
  passe à **cinq** avec sa ligne `inert_in_hand`, et le paragraphe de la task-105 **remplacé** au
  présent : le croisement est écrit, sa borne est nommée, son unique occupant a perdu son plan ;
- `.agent/database.md` (deux emplacements) et `CLAUDE.md` — le même compte, et « cinq motifs » là
  où ils en disaient quatre ;
- `document/deck-analyse/limits.md#derivation-contre-guide-ornn-faux` — une ligne au présent : le
  plan est retiré, par quel motif, et ce que `decided_by` porte désormais.
