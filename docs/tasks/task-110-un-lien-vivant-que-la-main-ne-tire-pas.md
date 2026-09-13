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
