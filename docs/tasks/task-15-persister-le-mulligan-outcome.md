# Task 15 — Persister le `MulliganOutcome` : instruction de la décision de format

**Cadrée le 2026-08-15, sans code.** La roadmap nomme cet item successeur de la task-14 et pose la
contrainte : « Le fermer demande un `Boardgame` 1.3 ou un journal à côté du snapshot — **une
décision de format, pas un ajout de champ en passant**. » Ce document instruit ce choix sur pièces
et s'arrête là : Raulnet tranche.

## Découverte préalable — la prémisse de l'item est fausse aux trois quarts

**L'outcome est DÉJÀ persisté, sur les deux chemins HTTP, et depuis longtemps.** La roadmap et deux
docblocks affirment le contraire ; la vérification en base dit l'inverse.

Mesuré (partie CPU vs CPU réelle, graine 42, `Endless Jinx` / `Zed Champion Deck`, deux decks
porteurs d'un playbook dérivé ; session supprimée après lecture) :

```
sequence | seat | controller | kind     | rule | action_id     | decided_by                                       | detail
       1 |    0 | cpu        | mulligan | 117  | declared:0,1  | keeps_for:chain_distance:event:card_played:d0    | {"setAside":["ogn-185-298","ogn-185-298"],"drawn":["unl-128-219","ogn-012-298"]}
       2 |    1 | cpu        | mulligan | 117  | declared:none | keeps_for:chain_distance:event:move_completed:d0 | {"setAside":[],"drawn":[]}
```

Confrontation avec ce que l'item demande :

| Ce que l'item réclame | État réel | Où |
|---|---|---|
| les cartes **écartées** | **écrit** | `session_decisions.detail.setAside` |
| les cartes **repiochées** | **écrit** | `session_decisions.detail.drawn` |
| la **politique qui a réellement décidé** | **écrit** | `session_decisions.decided_by` |
| le **lien au plan** (critère) | **écrit**, encodé dans la chaîne `decided_by` | `keeps_for:chain_distance:{chaîne}:d{N}` |
| le **lien au plan** (quel playbook, quelle version) | **MANQUANT** | nulle part |

Les deux chemins sont couverts et l'un l'était avant l'autre :

- **humain** — `RiftboundApplySessionAction::mulligan()` écrit `detail: {setAside, drawn}` depuis
  `2dfd3d3` (« Consigne les décisions et les sert dans un tiroir de journal ») ; `decided_by` y
  reste `null`, ce qui est le **contrat** et non un trou — personne n'a répondu à la place du siège ;
- **CPU** — `RiftboundAdvanceSession::mulligan()` écrit les mêmes champs **plus** `decided_by`,
  depuis `6190ce5`.

**L'item a donc été fermé par la task-14 sans que personne l'écrive**, et pour une raison qui se
lit dans son propre énoncé : il disait « tant que `deck_plan` se replie sur tout le corpus, c'est
précisément l'information qui manque pour distinguer un plan suivi d'un plan absent ». Le repli
ayant cessé d'être universel (25 playbooks sur 34), `decided_by` **distingue réellement** les deux
cas — `keeps_for:…` contre `unplayable_first_turn` — ce que `.agent/database.md` affirme déjà dans
sa section `deck_plan` alors que sa section `session_decisions` continue de dire le contraire.

### Trois textes à corriger, tous faux au même endroit

| Fichier | Ce qu'il affirme | Réalité |
|---|---|---|
| `RiftboundSeatPolicyResolver` docblock `#repli`, l. 36-45 | « les deux chemins HTTP **jettent ce retour** » ; cite `::decideFor()`, méthode qui n'existe pas | les deux l'écrivent |
| `.agent/database.md`, fin de section `deck_plan` | « le snapshot ne porte que `mulliganedSeats`, donc *quelles cartes* et *sous quel plan* restent hors de portée » | hors de portée du **snapshot**, oui — mais pas de la partie : c'est `session_decisions` qui les porte |
| `.agent/roadmap.md`, item « Persister le `MulliganOutcome` » | idem, plus « `Boardgame` **1.3** » | `Boardgame` est en **1.11** ; la référence date de l'écriture de l'item |

Le défaut de fond est le même dans les trois : ils cherchent l'information dans le **snapshot** et
concluent de son absence là qu'elle n'existe nulle part. C'est exactement la répartition que
`.agent/database.md` prescrit par ailleurs — l'état dans le snapshot, le choix dans le journal.

## Ce qui manque réellement — la version du plan

Le seul manque est celui que « Le cycle du plan » nomme explicitement :

> **la provenance devient plus importante, pas moins** : un plan dérivé bouge quand l'étude bouge,
> donc le snapshot doit dire quel plan — **et quelle version de l'étude** — a réellement joué.

`decided_by` nomme le **critère** (`chain_distance:event:card_played:d0`), jamais le **fichier** qui
l'a produit. Répondre au temps 3 (« la partie a-t-elle suivi le plan dérivé ? ») suppose aujourd'hui
de comparer cette chaîne au playbook **courant**, ce qui est juste tant que le playbook n'a pas
bougé — et la task-14 prouve qu'il bouge : le bornage du ⚖️ n°1 a fait **perdre leur chaîne à quatre
decks** dont les listes n'avaient pas changé.

Trois faits à connaître avant de choisir comment identifier une version :

1. **`DeckPlaybookLoader` jette `derivedFrom` en entier.** `DeckPlaybook` porte `deckName`, `plan`,
   `entries` — ni `derivedAt`, ni `fingerprint`. La provenance n'est donc pas seulement non
   persistée : elle n'est même pas **en mémoire** au moment où la décision se prend ;
2. **`list.fingerprint` identifie l'ENTRÉE, pas la dérivation.** Son propre docblock le dit — « *ce
   qui a été analysé, pas ce qui a été mesuré* ». Il est nécessaire et **insuffisant** : le ⚖️ n°1 a
   déplacé quatre plans à empreintes rigoureusement identiques ;
3. **`derivedAt` date le CONTENU et non le passage** (task-14, pour que deux dérivations ne
   produisent pas de diff). Il bouge donc quand la dérivation bouge — la propriété recherchée — mais
   à la granularité du jour.

## Les candidates

L'énoncé de la roadmap en nomme trois. La découverte ci-dessus les déplace toutes : la question
n'est plus « où mettre l'outcome » (il est déjà quelque part) mais **« où mettre la version du
plan »**. Les trois sont instruites sur cette question-là.

### 1. `Boardgame` 1.12 — l'outcome (ou le plan) entre dans l'état sérialisé

| | |
|---|---|
| **Rend observable** | tout, y compris pour le simulateur, qui manipule des `Boardgame` sans base |
| **Ce que ça casse** | rien de mécanique — la lecture arrière est tolérante et un champ additif se lit par défaut |
| **Ce que ça coûte** | un champ dans **chaque** snapshot de **chaque** pas, pour un fait qui ne se produit qu'une fois par partie et par siège ; et le coût est payé par le dry-run à ~7 000 parties/s, seul chemin où la sérialisation est chaude |
| **Doctrine** | **contre.** `.agent/database.md` : un snapshot doit « reconstituer une partie depuis ce point sans aucune autre donnée ». L'effet de la 117 est **déjà** dans l'état (la main, le deck, `mulliganedSeats`) : *quelles* cartes ont été écartées n'est nécessaire à aucune reprise. C'est de l'**historique**, et l'historique n'est pas de l'état. La 117 elle-même ne demande d'enregistrer quoi que ce soit — elle décrit trois gestes |

**Verdict : à écarter.** Ce serait mettre dans l'état ce que la partie a *choisi*, c'est-à-dire la
confusion précise que `.agent/database.md` interdit entre `game_snapshots` et `session_decisions`.
Le fait que la roadmap l'ait proposée s'explique par sa prémisse fausse : elle cherchait un endroit
parce qu'elle croyait qu'il n'y en avait aucun.

### 2. `session_decisions` — la version du plan rejoint le détail de la décision 117

| | |
|---|---|
| **Rend observable** | « ce siège a suivi le plan *X* version *V*, et voici ce qu'il a écarté » — la question du temps 3, en une ligne, sans jointure |
| **Ce que ça casse** | rien : `detail` est un JSON opaque au Core, et y ajouter une clef ne touche aucun schéma. Aucune migration |
| **Ce que ça coûte** | une clef sur **une** ligne par siège et par partie ; le loader doit cesser de jeter `derivedFrom` (une propriété de plus sur `DeckPlaybook`, remontée par `RiftboundSeatPolicyResolver`) |
| **Doctrine** | **pour, et sans réserve.** C'est déjà l'endroit où vivent les trois autres quarts. « Une décision est ce qu'un siège a *choisi* » — sous quel plan il l'a choisi est une propriété de ce choix. Le contrat « le repli se lit dans la partie et non dans la colonne » est **littéralement** cette table, et l'étendre à la version du plan est ce que « Le cycle du plan » demande mot pour mot |

**Deux points à trancher à l'intérieur de cette candidate** (ils n'appartiennent pas à l'agent) :

- **⚖️ A — ce qui identifie une version.** `list.fingerprint` seul ne suffit pas (démontré
  ci-dessus). Trois formes possibles : `derivedAt` seul (coarse, bouge avec la dérivation) ;
  `fingerprint` + `derivedAt` (l'entrée et le moment) ; ou une **empreinte du fichier playbook**,
  qui n'existe pas aujourd'hui et qu'il faudrait faire produire par le dériveur — la seule qui
  réponde exactement à « quelle version du plan », au prix d'un champ de plus dans le fichier ;
- **⚖️ B — la forme dans `detail`.** Un sous-objet `plan: {slug, criterion, …}` se lit seul ; le
  `criterion` y serait redondant avec `decided_by`, qui l'encode déjà dans une chaîne. Garder les
  deux rend le journal lisible sans parser une chaîne ; n'en garder qu'un évite deux vérités.

**Une limite à écrire plutôt qu'à subir** : cette table ne couvre **que les parties réelles**. Le
dry-run n'écrit rien — par conception, et c'est ce qui tient les ~7 000 parties/s. Ce n'est pas un
défaut de la candidate : le temps 3 du cycle **est** la lecture des parties réelles, le temps 2
étant déjà outillé par `measure` et `oracle`, qui nomment leur politique dans leur propre sortie.

### 3. Un journal à côté du snapshot (table ou fichier)

À instruire seulement si les deux premières échouent — et elles n'échouent pas. §12.12 interdit les
structures parallèles, `.agent/database.md` prévient qu'un journal d'événements à côté de
`session_decisions` produirait « exactement les deux structures que le contrat d'état interdit », et
la table visée existe déjà avec le champ voulu.

**Verdict : à écarter, sans travail supplémentaire.**

## Recommandation

**Candidate 2**, réduite à ce qui manque vraiment — la **version du plan** dans
`session_decisions.detail`, plus la correction des trois textes faux.

L'ordre proposé, si Raulnet retient cette voie :

1. **corriger les trois textes** (docblock du résolveur, `.agent/database.md`,
   `.agent/roadmap.md`) : c'est la moitié de la valeur de la task, puisque l'information existait
   et que trois documents affirmaient le contraire — c'est ce qui a fait rouvrir l'item ;
2. **faire remonter `derivedFrom`** jusqu'à la décision : `DeckPlaybookLoader` cesse de le jeter,
   `DeckPlaybook` le porte, `RiftboundSeatPolicyResolver` le rend disponible au moment où il
   résout la politique ;
3. **l'écrire dans `detail`** sur le chemin CPU (le seul où un plan décide), sous la forme du ⚖️ B ;
4. **tests** : chemin CPU avec plan, chemin CPU sans plan (le repli reste lisible), chemin humain
   inchangé, lecture arrière d'un playbook sans `derivedFrom`, et dry-run intact — ni écriture, ni
   ralentissement.

**Ce qui n'appartient pas à l'agent et attend l'arbitrage** : les deux ⚖️ ci-dessus, et le
périmètre — cette task peut légitimement se réduire à l'étape 1 seule (« l'item était fait, on
corrige les textes ») si la version du plan est jugée prématurée tant que rien ne la lit encore.

## Un écran nommé, pas rendu

Le front est en pause ; l'information persistée en mérite un et il est **nommé sans être écrit** :
le tiroir de journal de la vue de partie (`GET /api/sessions/{id}/journal`) sert déjà `detail`, donc
une ligne de mulligan pourrait afficher « a gardé / a écarté 2, sous le plan *X* ». Rien à faire
aujourd'hui : la route et le champ existent, seul l'affichage manque.

---

## Livrée — 2026-08-15

### Les trois ⚖️ rendus

| ⚖️ | Décision (Raulnet, 2026-08-15) | Écrit comme |
|---|---|---|
| **Périmètre** | écrire la version du plan **maintenant**, en plus de corriger les trois textes — chaque partie jouée sans elle est perdue pour le temps 3, et seules les parties postérieures seront lisibles | les deux moitiés dans le même commit |
| **A — ce qui identifie une version** | l'**empreinte du contenu dérivé**, produite par le dériveur ; `list.fingerprint` (l'entrée) et `derivedAt` (le jour) ne la garantissent pas | `derivedFrom.contentFingerprint`, `sha256:…` |
| **B — la forme dans `detail`** | **pas de redondance** : le critère reste dans `decided_by` seul ; `detail` gagne l'identité et la version, rien de plus. Un siège sans playbook n'écrit aucun champ | `plan: {slug, version}`, absent sinon |

### Ce qui a été écrit

- **`RiftboundPlaybookDeriver`** pose la clef `contentFingerprint` **pour sa place**, à `null` —
  même motif que `derivedAt`, et le docblock `#version` dit pourquoi les deux empreintes ne se
  confondent pas ;
- **`RiftboundPlaybookWriter`** la remplit. *La* subtilité de la tranche, et elle est structurelle :
  **une empreinte ne peut pas porter sur un contenu qui la contient**. Elle porte donc sur le
  payload dont les **deux** champs de l'écrivain sont neutralisés — exactement l'objet que
  `dateFor()` comparait déjà, d'où `neutralized()`, **une** normalisation lue par les deux. Deux
  normalisations distinctes auraient fait que la date se justifie par l'empreinte et l'empreinte par
  la date ;
- **`DeckPlaybookLoader`** cesse de jeter `derivedFrom` — il n'en remonte que
  `contentFingerprint`, le seul champ qu'une décision doive pouvoir *citer* ; les blocs `values`
  restent sur le disque, où ils se lisent en diff ;
- **`ResolvedSeatPolicy`** (neuf) rend la politique **et** l'identité du plan d'**une seule
  lecture**. C'est le point de conception de la tranche : une seconde méthode « quel est le plan de
  ce deck ? » aurait fini par ne pas dire la même chose que `resolve()`, et l'objet unique rend la
  divergence *impossible à écrire* plutôt qu'interdite par un commentaire ;
- **`CpuMulliganStep::detail()`** assemble le détail **une fois**, parce que
  `RiftboundAdvanceSession` l'écrit deux fois (la ligne de journal et l'`AdvancedStep` rendu au
  client) et que deux assemblages côte à côte divergent d'un champ tôt ou tard.

### Mesuré

| Quoi | Valeur |
|---|---|
| Re-dérivation du corpus | **25 fichiers, 25 insertions, 0 suppression** — une ligne chacun, `derivedAt` inchangé |
| Second passage | `0 écrit, 25 inchangé` — idempotent |
| Dry-run (20 000 parties) | `session_decisions` **236 → 236**, **6 527/s** |
| Suite | **1 259 tests, 31 523 assertions, OK** ; PHPStan muet ; CS-Fixer 0/523 |

Le premier chiffre est la preuve demandée d'**idempotence rétroactive** : rien d'autre que
l'empreinte n'a bougé dans les 25 fichiers.

### Une découverte de fixture, gardée parce qu'elle se reperdrait

Le deck de test des tests fonctionnels porte **quatre** cartes en section `main`, que la main
d'ouverture épuise : la 117.2 y repioche donc dans un Main Deck vide et rend **moins** de cartes
qu'on n'en a écarté. C'est le comportement correct, pas un défaut — mais une assertion d'égalité
des tailles y échoue, et elle a échoué. L'égalité se vérifie sur une vraie liste
(`PerformMulliganTest`, chemin humain de `GameSessionActionControllerTest`) ; le test CPU n'y
vérifie que « jamais plus qu'on n'a écarté », avec la raison écrite à côté.

### Écarté nommément

- **`Boardgame` 1.12** — sur doctrine et non sur coût : l'effet de la 117 est déjà dans l'état,
  *quelles* cartes ont été écartées n'est nécessaire à aucune reprise. Historique, pas état ;
- **le journal parallèle** — §12.12, sans qu'il ait fallu l'instruire ;
- **le reste de `derivedFrom`** dans le modèle en mémoire : la traçabilité se lit en diff, pas en
  partie ;
- **le lecteur de l'écart** (rapprocher `detail.plan` du playbook courant et chiffrer la dérive) —
  c'est le temps 3 lui-même, et il a maintenant sa donnée. Nommé dans « La boucle de confrontation
  du plan ».

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### Persister le `MulliganOutcome` — déménagé de `.agent/plan-de-deck.md`

- [x] **Persister le `MulliganOutcome` — livré (task-15, 2026-08-15), et l'item était faux aux
      trois quarts.** Il affirmait que « les deux chemins HTTP jettent ce retour » ; la
      vérification en base sur une partie réelle dit le contraire, et depuis longtemps :
      `session_decisions.detail` porte `setAside` et `drawn` (chemin humain depuis `2dfd3d3`,
      chemin CPU depuis `6190ce5`) et `decided_by` porte la politique qui a **réellement** répondu.
      L'item s'était fermé tout seul par la task-14, exactement là où son propre énoncé le
      conditionnait — « tant que `deck_plan` se replie sur tout le corpus ».

      **Trois textes cherchaient l'information dans le SNAPSHOT et concluaient de son absence là
      qu'elle n'existait nulle part** : cet item, le docblock `#repli` de
      `RiftboundSeatPolicyResolver` (qui citait en prime une méthode `::decideFor()` inexistante)
      et `.agent/database.md`. Les trois sont corrigés. La leçon se garde : l'état est dans le
      snapshot, le **choix** est dans le journal, et chercher l'un à la place de l'autre fait
      conclure à un trou qui n'est pas là.

      **Ce que la task a réellement ajouté est la VERSION du plan**, la seule chose qu'aucun champ
      ne pouvait dire et que « Le cycle du plan » exige mot pour mot. `decided_by` nomme le critère
      (`keeps_for:chain_distance:…`), jamais le fichier qui l'a produit — or un critère se compare
      au playbook *courant*, ce qui cesse d'être juste dès la première re-dérivation, et le bornage
      du ⚖️ n°1 a déplacé **quatre** plans sous des listes inchangées.

      | Décidé (Raulnet, 2026-08-15) | Ce qui a été écrit |
      |---|---|
      | ⚖️ A — ce qui identifie une version | `derivedFrom.contentFingerprint`, une empreinte du **contenu dérivé**. `list.fingerprint` identifie ce qui a été *analysé* et ne suffisait pas ; `derivedAt` ne date qu'au jour |
      | ⚖️ B — la forme dans `detail` | `plan: {slug, version}` et **pas** le critère, que `decided_by` porte déjà — deux vérités à tenir d'accord pour aucune question de plus |
      | Périmètre | écrire la version **maintenant** : chaque partie jouée sans elle est perdue pour le temps 3 |

      **La subtilité qu'il a fallu résoudre, et elle est structurelle** : une empreinte ne peut pas
      porter sur un contenu qui la contient. Elle porte donc sur le payload dont les **deux** champs
      remplis par l'écrivain (`derivedAt`, `contentFingerprint`) sont neutralisés — exactement
      l'objet que `dateFor()` comparait déjà, d'où une normalisation **commune** plutôt que deux qui
      divergeraient. Sans quoi la date se justifierait par l'empreinte et l'empreinte par la date.

      **Mesuré** : re-dérivation du corpus = **25 fichiers, 25 insertions, 0 suppression** — une
      ligne chacun, `derivedAt` inchangé, ce qui est la preuve d'idempotence rétroactive ; second
      passage = `0 écrit, 25 inchangé`. Le dry-run est intact — **236 → 236** lignes de
      `session_decisions` sur 20 000 parties, à 6 527/s.

      **Écarté nommément** : le `Boardgame` 1.12, refusé sur doctrine et non sur coût — l'effet de
      la 117 est déjà dans l'état, *quelles* cartes ont été écartées n'est nécessaire à aucune
      reprise, donc c'est de l'historique et pas de l'état ; et le journal parallèle, refusé par
      §12.12 sans qu'il faille l'instruire. L'instruction complète est dans
      `docs/tasks/task-15-persister-le-mulligan-outcome.md`.
