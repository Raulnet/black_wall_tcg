# Phase 3 — E3 : le découpage proposé, à valider avant le premier cadrage

*Préparé le 2026-11-09 (Raulnet : « *On peut préparer le cadrage de E3* »), le jour de la fermeture de E2. Ce fichier
n'est ni une task ni le README : c'est la **proposition de découpage** de l'étape, posée pour que Raulnet la valide ou
la corrige, après quoi chaque ligne devient une fiche cadrée dans ce dossier, au grain de
l'[ADR 0167](../../../adr/0167-une-task-est-un-service-numerote-dans-sa-vague.md) (un contrat ou un service par task,
numérotée dans sa vague), dans l'ordre dit ici. Il se périme le jour où la dernière task de E3 est cadrée — on le
remplace alors par une ligne du README qui dit « découpée le … ». Rien ici n'est tranché : les ⚖️ portent une
recommandation, Raulnet confirme ou tranche autrement.*

> **Validé le 2026-11-10** ([ADR 0169](../../../adr/0169-le-decoupage-de-e3-est-valide-sur-ses-recommandations.md)) : le découpage A → F et les treize ⚖️ sur leur recommandation (Raulnet : « *Ok pour le cadrage E3, tu peux écrire les fiches* »). **Cadré le même jour** : cinquante-deux fiches (`1.1` → `5.5` — la proposition disait « cinquante », sa table en compte 18 + 19 + 7 + 3 + 5 = 52), listées dans le [README](README.md). Le texte ci-dessous est celui de la proposition, inchangé.
>
> **Note du 2026-11-11** ([ADR 0174](../../../adr/0174-le-balayage-terminal-a-un-budget-de-copies-par-decision-dit-dans-la-trace.md)) : la 3.7 a mesuré un pas de 8 h 54 quand l'adversaire campe à un point de la victoire (porte 2 active, balayage combinatoire). Le bloc D gagne une task d'insertion, [3.5.1](3.5.1-le-balayage-deduplique-ses-etats-et-porte-un-budget-de-copies.md) : déduplication des états, but de la porte 2 restreint, budget de copies par décision, dit dans la trace. « *Jamais par un nombre de nœuds* » (RFT-IA-007, E3-8 ci-dessous) est amendé par l'ADR ; cinquante-trois fiches.
>
> **Note du 2026-11-11, bis** ([ADR 0175](../../../adr/0175-le-fait-enregistre-est-le-jeu-avec-son-paiement-un-geste-de-rune-n-est-une-decision-pour-personne.md)) : la même mesure a compté 80 gestes de rune sur 92 décisions de la chaîne. Le bloc D gagne une seconde insertion, [2.12.1](2.12.1-la-chaine-ne-decide-jamais-un-geste-de-rune.md) : `add` et `undo` sortent de `A(S)`, écartés et dits. Le paiement en une étape du jeu (383.3.a) pour les deux sièges est une task de moteur d'après E3 ; cinquante-quatre fiches.

<a id="ce-que-e3-doit-livrer"></a>
## Ce que E3 doit livrer, mot pour mot

Guideline §14, point 3 : « *les lectures par lieu, les flux, les termes de système, l'horloge du mode dans l'état et les
paramètres du mode, la phase ; les portes et `D(S)` ; la comparaison en cinq étages et le tirage à graine. La lisibilité
prime sur la force.* » Roadmap, case 3 : « *Q17 se tranche ici, avant le test d'accord sur les bandes : les positions de
référence au-delà d'Utrecht.* » Trois objets de natures différentes, et une seule frontière qui les traverse :

```
lectures ──► termes de système ──► portes · D(S) · comparaison ──► une politique de Main Phase nommée
 (§6.1)         (§6.2, §6.3)             (§7.1 → §7.3)                      (§7.5)
une lecture est une règle   un terme est une classe    un étage est muet avant le précédent   decided_by = chain:{profil}
```

E3 est **la première étape de la phase 3 qui peut changer une décision** : E1 et E2 ont posé la Connaissance et la chaîne
offline à côté du chemin de jeu, E3 écrit la politique qui les lit. C'est précisément pourquoi la politique **n'est pas le
défaut** ([⚖️ E3-1](#arbitrages-e3)) : `game:measure` reste nul graine par graine sur toute l'étape, et la chaîne se mesure
en plus, sous son nom, sans verdict.

E3 ne touche **ni l'AST ni les dictionnaires** (une classification qui manque est une task CardAst, pas une ligne de E3),
**ni le portefeuille** (E4 : rôles, viabilité, frein, composition du tour), **ni le coach** (E5 : gabarit, profil de
qualité, revue, Projection conservée). Là où un terme de §6 lit « un plan viable » ou « le Play actif », E3 pose un point
d'extension que E4 remplit ([⚖️ E3-5](#arbitrages-e3)).

<a id="ce-qui-existe"></a>
## Ce qui existe déjà, et que E3 étend au lieu de refaire

| Objet de E3 | Ce qui existe | Où |
|---|---|---|
| les lectures d'état | `StateReading` : `points` (194), `hand` (108.7), `might` (142.4.b), `on_board` (106) en **différence moi moins lui**, lues par `RiftboundLookahead::readings()` sur une **copie** de la partie un pas plus loin (ADR 0103) ; `on_board` agrège base et champs de bataille — c'est l'agrégat que §6.1 et `03-1-1` §8 demandent de **scinder** | `Game/Decision/Scoring/`, `Service/GameSetup/RiftboundLookahead.php` |
| les lectures d'action et l'étage 4 | `ActionFeature` (neuf lectures, chacune sa règle), `LinearFeatureScorer`, `SeatWeights` (`uniform`, profils `design`, `heuristic_weights` `measured`) — **à conserver tel quel comme étage 4** (§13) | `Game/Decision/Scoring/`, `Core/AI/Scoring/` |
| ce qu'un siège a le droit de lire | `PlayGameContext` (cases, decklists, `Knowledge`, `Projection` vide), `PlayGameContextFactory`, les 7 cases et les niveaux ; `Knowledge` au niveau 1 porte `PublicFacts` (par siège : tailles, trash, base, runes, unités **par index de champ**, `hiddenAt` 811, `deployedGear` 830, points, mulligan ; et le tour, la Chain, les tenants) — les quatre lectures par lieu de `03-1-1` §8 ont déjà leur **matière**, sauf la Might courante et l'état prêt / épuisé des runes | E1 (1.4 → 1.6, 1.12, 3.1, 3.8), E2 (1.6.1) |
| l'historique public | `PublicHistory` : la suite des **projections masquées** d'un siège, une par snapshot ; `PublicFactsReader` lit des faits publics depuis n'importe laquelle — un **flux** (§6.1) se lit donc entre deux pas sans nouveau contrat | E1 (1.14, 3.7) |
| les termes rendus par un siège | `Term` (`measured` / `unavailable` / `refused`, un scalaire et son échelle native, ADR 0166) ; `RiftboundPlayGame::terms()` rend **exactement un** terme, `evaluation: unavailable (no_evaluator)`, et son test est « *fait pour rougir quand E3 arrive* » ; `ScenarioRunner` lit ces termes comme **niveau explication** | `Core/Evaluation/`, `Service/GameSetup/RiftboundPlayGame.php`, `Scenario/ScenarioRunner.php` |
| les paramètres du mode | `GameMode` : un cas `1v1_duel`, `victoryScore()` 8, `battlefieldCount()` 2, `playerCount()`, `extraRuneOnTheDraw()` ; **aucun paramètre d'overtime**, aucune horloge dans l'état (`Boardgame::SCHEMA_VERSION` 1.106) ; la règle est dans le dépôt : `document/RiftboundTournamentRules_en_EN.md` 408.2 (le tour en cours puis trois tours, victoire à deux points d'écart, sinon nulle, 408.4 en élimination directe) | `Game/GameMode.php`, `Game/Boardgame.php` |
| la phase du **moteur** | `Phase` : `awaken`, `beginning`, `channel`, `draw`, `main`, `ending` (316) — une phase de **tour**, pas la phase de §6.3, qui se dérive de la position et de l'horloge ; les deux ne doivent pas partager un nom | `Game/Phase.php` |
| la classification lue en partie | `InteractionIndex` 1.3, section `classification` : famille, cadence, côté, vitesse, `ResourceSource` (déclencheur, forme, durabilité, condition, restriction), puissance remplaçable, coût ; `ClassificationVersion` exposée, **enregistrée nulle part** (⚖️ E2-2 : E3 l'écrit avec la première politique qui lit) | E2 (A) |
| l'index du deck et les Plays | `DeckIndexReader`, `DeckIndex::usagesOf()` / `servesStep()`, `CardUsage`, compilé **au niveau 1** (`DeckIndexCompiler.php#niveau-1` : « *un niveau par siège viendra avec la politique qui le câble (E3)* ») ; `PlayStore` et ses trois Plays `candidate` ; 34 index suivis à **zéro usage** (aucun Playbook ne référence un Play, le dériveur l'écrit et le dit) | E2 (B, D) |
| les données du deck | `DeckValues` : sept `Term` en **aveux** (`not_derived`) — classes d'importance, priorité des coûts, rigidité, `θ`, `ε`, attitude, prior ; aucune valeur dans les 34 Playbooks, par décision (⚖️ E2-7) | E2 (C) |
| le vocabulaire des préconditions | `PreconditionVariable` : 35 cas **observés**, `box()` `null` pour tous ; `Play.schema.json` (`formatVersion: 1`) **énumère** ces cas — une dérivée est une montée de version + ADR (règle 3) | E2 (1.6, 1.8) |
| l'aléa | `RandomOperations` : `shuffle(opération, cartes)`, `pickOne(opération, n)` — une opération **nommée**, dérivée de la graine de la partie, jamais un flux partagé ; `DeclaredRandomOperations` en scénario (graine `null`) | E1 (B) |
| le scénario et son coureur | `Scenario.schema.json` v1 (`from_start` / `from_snapshot`, lignes avec triplet, `expected_profile`, `decisive_hypothesis`, `reversal_condition`, `verdict`), `ScenarioReader`, `ScenarioRunner` (verdict + explication), un fichier suivi (`lux-garen-opening-placement`) | E1 (C) |
| les politiques et leur résolution | `MainPhasePolicy::choose(MainPhaseView): ?string` (« *le point d'insertion de la phase 3* »), `RiftboundSeatPolicyResolver` (`deck_plan` défaut, `best_score:`, `plays_everything`, repli nommé), `session_decisions.detail` (`plan`, `scores`) | `Game/Decision/MainPhase/`, `Service/GameSetup/` |
| le catalogue des variables et les fiches | `docs/etude/variables.md` (échelle native, ancrage, rôle), les fiches `02-9`, `03-1-1`, `04-2-1`, `04-2-2`, `05-3-3`, `07-5-1` → `07-5-4`, `08-6-1`, `08-6-2`, `10-8-3`, `12-9-17` — chaque terme de §6 y cite sa définition et sa décision | `docs/etude/` |

**Ce qui n'existe pas** : une lecture par lieu, un flux, un terme de système, une échelle de pertinence et ses bandes,
`θ` lu par quelque chose, un paramètre d'overtime, une horloge dans l'état, une phase de position, une porte, un balayage
terminal, un audit de réponse, un regroupement d'actions en options, `D(S)`, un vecteur de coût de ligne, une dominance,
une comparaison étagée, un tirage à graine de décision, une politique qui lise l'index du deck ou la classification, une
version d'évaluateur, une version enregistrée dans une décision, une position de référence au-delà du premier fichier.

<a id="decoupage"></a>
## Le découpage proposé — six blocs, dans l'ordre des dépendances

```
A  les lectures            les stocks par lieu, les flux et leur fenêtre, le revenu attendu, ce que le contexte de jeu lit en plus
B  le mode et l'horloge    les paramètres du mode, l'horloge dans l'état, la fin en overtime, la phase de position, N(s)
C  l'évaluateur            le vocabulaire des termes, l'échelle et ses bandes, les lecteurs de termes, les termes rendus par PlayGame
D  les portes et D(S)      les options, les quatre portes, le balayage terminal, l'audit de réponse, l'espace de décision
E  la comparaison          le vecteur de coût, la dominance, les cinq étages, le tirage, la politique nommée, les versions
F  l'ancrage               les scénarios de 10-8-3, Charm sous deux decks, une porte ouverte, les positions de référence (Q17), le test d'accord
```

A et B sont indépendants ; C dépend de A et B ; D de C ; E de D ; F de E (un scénario joue la politique). **Un seul agent
à la fois** : l'ordre est A → F, et le grain ADR 0167 est proposé plus bas, vague par vague.

### A — Les lectures : par lieu, en flux, et ce que le contexte lit en plus

- **La scission d'`on_board`** (§6.1, `03-1-1` §8) : présence en **base** (unités) et, **par champ de bataille** (deux en
  Duel), **quatre lectures séparées, jamais pondérées entre elles** — unités présentes (109), Might engagée (142.4.b),
  carte cachée (811.1.b), équipement déployé (830.1.b) —, chacune en différence moi moins lui. `PublicFacts` porte déjà
  les unités, `hiddenAt` et `deployedGear` par index de champ ; il lui manque la **Might courante** de chaque unité et
  l'**état prêt / épuisé des runes** (publics, 109 et 107.1.d), que la projection masquée doit servir. Comment ces
  lectures entrent dans le vecteur plat de l'étage 4 est le [⚖️ E3-3](#arbitrages-e3).
- **Les flux** (§6.1, `05-3-3` §8) : la variation d'un stock entre deux pas de l'historique public — revenu de runes,
  cartes piochées, points, Might posée — en classes *accélère / stable / ralentit*, sur une **fenêtre d'un tour** par
  défaut (du début de mon dernier tour à maintenant) et, quand un Play actif déclare ses tours clés, **aussi** entre ces
  jalons : deux classes côte à côte, jamais une moyenne. La matière est là : `PublicHistory` garde une projection par
  pas, `PublicFactsReader` lit l'une ou l'autre.
- **Le revenu attendu au prochain tour** = 2 + ramp **visible** (`07-bilan` Q27) : la première lecture **de la
  classification en partie** — les `ResourceSource` des permanents publics dont la condition tient sur le plateau
  (K'Sante tient un champ, Seal of Focus est prêt), jamais devinés. C'est ce qui fait entrer l'index général dans le
  contexte de jeu ([⚖️ E3-6](#arbitrages-e3)) : `PlayGameContext` porte **l'index du deck du siège** et **la
  classification** lus par les lecteurs de E2, et le compilateur passe du niveau 1 fixé au **niveau des cases du siège**.

### B — Le mode et l'horloge : des paramètres lus, une phase dérivée

- **Les paramètres du mode** (§6.3, `07-5-3` §9) : Victory Score, nombre de champs, et l'**overtime** de 408.2 — le tour
  en cours puis trois tours, victoire à **deux points d'écart**, sinon **nulle** ; la variante 408.4 est un **second jeu
  de paramètres**, pas une autre mécanique. Tous lus depuis `GameMode`, **jamais écrits dans une politique**
  (RFT-IA-006).
- **L'horloge dans l'état** (`04-2-2` §8, point 4) : « *l'état porte le temps restant ou le drapeau overtime* ». Une
  variable d'état **globale à la partie** (`07-5-3` §9, Q29), donc une montée du contrat d'état du snapshot (1.106 →
  1.107, ADR, table de `src/Plugin/Riftbound/.agent/database.md`), et le moteur qui **compte les tours supplémentaires**
  et **termine la partie** en 408.2.b — une issue *nulle* que le Core ne connaît pas encore. Le temps atteint est
  **déclaré**, jamais mesuré par le serveur ([⚖️ E3-4](#arbitrages-e3)).
- **La phase de position** (§6.3) : dérivée de la classe de `N(s)`, du revenu de runes atteint par rapport aux tours
  clés des Plays, de l'état du portefeuille, et de l'horloge — **jamais du numéro de tour** ; l'**overtime l'emporte**
  sur les trois conditions de position (horizon deux tours, objectif = l'écart de deux points, seuls les Plays dont
  l'horizon tient restent viables). La condition « portefeuille » est le point d'extension de E4 ([⚖️ E3-5](#arbitrages-e3)).
  Elle ne s'appelle pas `Phase` : ce nom est pris par la phase de tour du moteur (316).
- **Le tempo de points** (`07-5-3`) : `N(s) = ⌈(Victory − s) / k⌉`, `PT = N(adv) − N(moi)`, en overtime l'écart de
  deux points — les premiers termes de système, parce qu'ils ne lisent que le score et le mode.

### C — L'évaluateur : des termes nommés, une échelle, des classes

- **Le vocabulaire fermé des termes** (§6.1) : un enum dont chaque cas porte sa **nature** (stock, flux, système), son
  **échelle native** (exacte pour un stock, classes pour un flux ou un terme de système), la **fiche** qui le définit et
  les **entrées** qu'il lit (lectures, Connaissance, index du deck, Playbook, mode). La frontière RFT-IA-004 est tenue
  par construction : un stock ne lit qu'une règle, un terme de système ne lit que des stocks, la plage et le Playbook.
- **L'échelle de pertinence et ses bandes** (§6.4, `02-9`) : la valeur d'une **option** est un niveau absolu, **0-10 à
  titre provisoire**, ancré par des bandes nommées (*non pertinent / marginal / pertinent / très pertinent*, bornes à
  fixer avec les positions de référence) ; `θ` est une **frontière de bande** sur cette échelle. Le passage à 0-5 est le
  ⚖️ n°8, qui ne se tranche qu'**après** le test d'accord ([⚖️ 8](#arbitrages-e3)).
- **Les termes de système de §6.2, un lecteur chacun** : tempo de points et `N(s)` (B) ; **retard de reconstruction**
  adverse (Q27 : le plus petit `t` tel que les runes adverses disponibles couvrent le coût **payé** pour la puissance
  retirée, revenu 2 + ramp visible, `R' = R − P + 2`, classes *0 / 1 / 2 et plus*, un **maximum connu**) ;
  **inévitabilité** (`08-6-1` §8 : *le temps me favorise / neutre / le favorise*, en partie sur les indices publics — revenu,
  pioche, Might en base, Plays qui deviennent disponibles — sans simuler ; le contrefactuel simulé est la revue, E5) ;
  **qualité de main** et **carte active / latente / morte** (`04-2-1` : la part des cartes en main qui servent une étape
  d'un Play viable dans l'horizon — lue dans l'index du deck, [⚖️ E3-5](#arbitrages-e3)) ; **largeur de plage**
  (`06-4-6`, depuis les hypothèses de plans de la Connaissance : *étroite / large*, `unavailable` tant que l'évidence
  est `no_evidence`) ; **souplesse** `|D(S)|` (D) ; **pression** (`07-5-2` : le rétrécissement de `D(S)` adverse — lue
  sur l'audit de réponse et la plage, en classes) ; **alignement** (E). **Dégât au plan** et **classe de réalisation /
  convertibilité** (`05-3-4`, `06-4-4`) lisent la ligne normale adverse et l'horloge d'un avantage : nommés dans le
  vocabulaire, `unavailable` avec leur raison jusqu'à E4 / E5 — jamais omis.
- **`RiftboundPlayGame::terms()` rend les termes de l'évaluateur** : le test de E1 « exactement un terme » rougit **comme
  prévu** et se réécrit ; le niveau explication du `ScenarioRunner` devient lisible.
- **La version de l'évaluateur** (§10) : une constante du vocabulaire des termes, montée par ADR quand il change — la
  forme de `SCHEMA_VERSION`, pas une empreinte (ce qui change une évaluation est le code, pas une donnée).

### D — Les portes et l'espace de décision

- **Les options** (§7.2, `07-bilan` Q26) : regrouper `A(S)` en trois niveaux — (1) les **équivalences mécaniques**
  éliminées par le plugin (deux copies de la même carte, mêmes runes, même cible) ; (2) le regroupement par **étape de
  Play** (deux « jouer Charm » qui servent deux étapes sont **deux options**, `DeckIndex::usagesOf()`) ; (3) hors Play,
  par la **classification de l'index général** (famille, cadence, côté) — le groupe **non classé n'est jamais écarté**
  et se compte (le marqueur de contexte non anticipé qu'il posera est E5).
- **Les quatre portes** (§7.1, `12-9-17` §8), chacune muette avant la précédente : **victoire forcée** → **défaite à
  empêcher** → **légalité et arithmétique** (dont 473.1.b) → **audit de réponse**. Le **balayage terminal** s'active
  quand `N(s) ≤ 1` pour soi (porte 1) ou pour l'adversaire à son prochain tour (porte 2), ne génère que les actions qui
  **rapprochent d'un point**, s'arrête quand le **budget du tour** est épuisé, **jamais à un nombre de nœuds**
  (RFT-IA-007), et répond *trouvé* (avec la séquence) ou *non trouvé*. Il joue sur des **copies** — l'extension du
  `RiftboundLookahead` d'un pas à une séquence, côté arbitre ([⚖️ E3-8](#arbitrages-e3)). La porte 3 ne calcule rien :
  une séquence trouvée est **rejouée** sur la copie et le moteur en fait l'arithmétique — un refus du moteur ferme la
  porte. L'**audit de réponse** classe sur les ressources publiques adverses : *aucune / limitée / ouverte*, et
  **incertain** quand aucune rune n'est prête mais que la plage porte des cartes à coût nul lisibles dans la
  classification (case `opponent_decklist`), ou que notre séquence déclenche un effet public adverse ; incertain **ne
  bloque pas** et se dit.
- **`D(S)`** (§7.2, `07-5-1` §8) : les options dont la pertinence atteint `θ` ; `|D|` est la souplesse, vide est une
  situation critique, un est un tour forcé. `θ` est un aveu dans les 34 Playbooks : ce que la chaîne fait d'un aveu est
  le [⚖️ E3-2](#arbitrages-e3).

### E — La comparaison et la politique

- **Le vecteur de coût d'une ligne** (`08-6-2`, `06-4-7`) : six dimensions — runes, cartes, tempo, flexibilité,
  engagement, développement perdu — enum fermé, **distinct** du vecteur de réservation de E2 (quatre dimensions du coût
  payé par une étape, ⚖️ E2-5). Chaque dimension cite ce qu'elle lit ; trois sont des lectures dérivées (tempo,
  flexibilité, engagement) et viennent des termes de C.
- **Les cinq étages puis le recours** (§7.3, `08-6-2` §8), chacun muet avant le précédent : (1) **dominance** — gain au
  moins égal, coût supérieur sur aucune dimension, puis les **classes d'importance** du deck ; (2) **alignement** — la
  ligne qui sert l'étape suivante du Play actif ou un plan viable, une ligne qui en sert deux vaut davantage ; (3) la
  **priorité des dimensions de coût** du deck, en filet ; (4) le **profil** — `LinearFeatureScorer` sur `ActionFeature`
  et les lectures d'état, `heuristic_weights`, **conservé tel quel** ; (5) la **mémoire du deck**, **vide en v1** et
  dite ; recours : le **tirage à graine** depuis (graine de la partie, numéro de décision), « première option » d'un ordre
  stable **seulement sans graine** ([⚖️ E3-7](#arbitrages-e3)). **Le deck filtre, le profil départage** (`04-2-1` §8) :
  aucun nombre ne traverse la frontière, RFT-IA-005 tenu par un test qui lit la source.
- **La politique** (§7.5) : une `MainPhasePolicy` de plus, **pure**, qui lit une vue construite par l'arbitre — par
  option : son groupe, les termes de son état d'arrivée (joué sur une copie, ADR 0103), son vecteur de coût ; pour
  l'état : ses termes, `θ`, les valeurs du deck, les poids, la graine ; les portes : leurs résultats — et rend
  l'identifiant choisi avec sa **trace** (quelle porte, `|D|`, quel étage a tranché). Résolue par
  `RiftboundSeatPolicyResolver` depuis un `behaviour` **nommé**, `decided_by` = `chain:{profil}` ; les autres genres
  d'attente du profil gardent leurs politiques existantes (`best_after:`) ; le repli d'un deck sans Playbook v2 est une
  politique **nommée** (RFT-IA-012). **Pas le défaut** ([⚖️ E3-1](#arbitrages-e3)).
- **Les versions dans la décision** (§10, ⚖️ E2-2 laissé à E3) : `session_decisions.detail` porte, avec `plan` et
  `scores`, les versions de l'**évaluateur**, du **service de croyance**, du **Playbook**, des **Plays** épinglés, de la
  **classification**, de l'**index du deck**, la **graine** et les **cases** — le Core stocke sans lire, aucune colonne
  ([⚖️ E3-10](#arbitrages-e3)).

### F — L'ancrage : les scénarios et les positions de référence

- **Les trois scénarios de `10-8-3`** (⚖️ n°9 de E1, tranché) : *le score évident* (prendre le point ou non selon
  l'état du prochain tour), *même coup, deux positions* (verdict **opposé** sur la même action selon la puissance
  adverse en base et la souplesse de la main — le test que « l'objet évalué est le futur créé »), *la séquence qui
  décide* (deux miroirs, objectif de position inversé — le test d'inévitabilité). Positions construites **à la main**
  sur les paires mesurées, comme le premier fichier.
- ***Charm* sous deux decks** (note du 2026-10-22 §6, point 4) : « même carte, deux decks, deux usages » — un deck
  d'attaque et un deck de contrôle **de fixture**, deux Playbooks v2 de fixture qui référencent un Play chacun, deux
  index compilés, deux regroupements différents de la même action. Le premier test de l'index du deck **lu** par une
  politique.
- **Une position « porte 1 ouverte »**, à la main : le balayage terminal trouve la séquence, l'audit répond *aucune
  réponse possible*, et la variante dégradée (une rune de moins) la ferme — la forme d'Utrecht-B, que l'ADR 0166 laisse
  en pause.
- **Les positions de référence et le test d'accord** (Q17, ⚖️ n°8) : des positions réparties sur toute l'étendue de
  l'échelle, **classées à la main dans une bande** puis relues par une seconde personne ; l'écart de plus d'un point sur
  une même position est la **mesure** qui tranche 0-10 contre 0-5. Une position de référence est un **fichier suivi**
  ([⚖️ E3-9](#arbitrages-e3)), pas une ligne de base que `make db` efface.

<a id="grain"></a>
## Le grain proposé — cinquante tasks, par vague

Un contrat ou un service par ligne (ADR 0167), numérotées dans leur vague ; les fiches s'écrivent **après** validation,
dans cet ordre. Les lettres rappellent le bloc.

| Vague | Task | Livrable | Bloc |
|---|---|---|---|
| V0 | — | rien à livrer : les ⚖️ ci-dessous se tranchent à la validation, en **un ADR** écrit par Fable | |
| V1 | 1.1 | `PublicFacts` porte la **Might courante** de chaque unité (142.4.b) et l'état **prêt / épuisé** des runes (107.1.d) — la projection masquée les sert ; insertion à côté de la 1.6.1 de E2 | A |
| V1 | 1.2 | les lectures par lieu : `StateReading` scindé (`base_units`, et par champ `battlefield_units`, `battlefield_might`, `battlefield_hidden`, `battlefield_deployed_gear`), `BattlefieldReadings` par index ; `on_board` retiré (⚖️ E3-3) | A |
| V1 | 1.3 | `Flow`, `FlowClass` (*accélère / stable / ralentit*), `FlowWindow` (un tour ; les tours clés d'un Play) | A |
| V1 | 1.4 | `PlayGameContext` porte l'**index du deck** du siège et la **classification** (`InteractionIndex`) — ce que la décision lit de précalculé, jamais l'AST (⚖️ E3-6) | A |
| V1 | 1.5 | `ModeParameters` — Victory Score, nombre de champs, overtime (tours accordés, écart, issue), variante 408.4 ; lus depuis `GameMode` | B |
| V1 | 1.6 | `ModeClock` — l'horloge dans l'état : temps atteint (tour déclaré) et tours supplémentaires restants ; contrat d'état **1.106 → 1.107**, ADR, table des versions (⚖️ E3-4) | B |
| V1 | 1.7 | `PositionPhase` — *early / mid / late / overtime*, ses quatre conditions nommées, l'overtime l'emporte | B |
| V1 | 1.8 | `EvaluationTerm` — le vocabulaire fermé des termes : nature, échelle native, fiche, entrées lues ; `EvaluatorVersion` | C |
| V1 | 1.9 | `PertinenceBand` et l'échelle 0-10 provisoire ; `θ` comme frontière de bande (⚖️ 8) | C |
| V1 | 1.10 | `PreconditionVariable` : les **dérivées** de E3 par insertion (paliers restants, tempo de points, phase de position, revenu attendu, retard de reconstruction, souplesse, inévitabilité), chacune son origine `derived` et sa **case** ; `Play.schema.json` **1 → 2** + ADR (⚖️ E3-6) | C |
| V1 | 1.11 | `Option` et `OptionGroup` — la clef de regroupement : équivalence mécanique, étape de Play, famille, non classé | D |
| V1 | 1.12 | `Gate`, `GateResult` — les quatre portes, *trouvé / non trouvé* avec séquence, les classes de l'audit dont *incertain* | D |
| V1 | 1.13 | `DecisionSpace` — `D(S)`, `|D|`, `θ` lu, *critique* et *forcé* | D |
| V1 | 1.14 | `LineCostVector` et `LineCostDimension` — les six dimensions de `08-6-2`, distinctes de `Reservation` | E |
| V1 | 1.15 | `ComparisonStage` (cinq étages, recours) et `ComparisonTrace` — ce que la décision consigne | E |
| V1 | 1.16 | `ChainView` — ce que la politique lit : options avec termes d'arrivée, vecteur de coût et groupe ; termes de l'état ; valeurs du deck ; poids ; graine ; portes | E |
| V1 | 1.17 | `DecisionVersions` — ce que §10 enregistre dans `detail` : évaluateur, croyance, Playbook, Plays, classification, index du deck, graine, cases (⚖️ E3-10) | E |
| V1 | 1.18 | `Scenario.schema.json` **1 → 2** : la position `from_state` (un état gelé, suivi) et la bande de référence d'une position ; ADR (⚖️ E3-9) | F |
| V2 | 2.1 | `StockReader` — `PublicFacts` → les stocks en différence moi moins lui, par lieu | A |
| V2 | 2.2 | `FlowReader` — deux pas de `PublicHistory` et une fenêtre → les classes de flux | A |
| V2 | 2.3 | `ExpectedIncomeReader` — 2 + ramp visible, depuis les `ResourceSource` des permanents publics dont la condition tient | A |
| V2 | 2.4 | `PointTempoReader` — `N(s)`, `PT`, l'écart en overtime | B |
| V2 | 2.5 | `PositionPhaseReader` — la phase depuis `N(s)`, le revenu contre les tours clés, l'horloge ; le portefeuille en point d'extension (⚖️ E3-5) | B |
| V2 | 2.6 | `RebuildDelayReader` — le retard de reconstruction adverse, classes *0 / 1 / 2 et plus* | C |
| V2 | 2.7 | `InevitabilityReader` — la classe depuis les indices publics, sans simuler | C |
| V2 | 2.8 | `HandQualityReader` — qualité de main et carte *active / latente / morte* contre les Plays servis dont les préconditions tiennent (⚖️ E3-5) | C |
| V2 | 2.9 | `RangeWidthReader` — la largeur de plage depuis les hypothèses de plans ; `unavailable` sans évidence | C |
| V2 | 2.10 | `StateEvaluator` — compose les lecteurs → `array<string, Term>` clefé par `EvaluationTerm` ; un terme qu'une entrée manque est `unavailable` avec sa raison | C |
| V2 | 2.11 | `OptionPertinence` — le niveau 0-10 d'une option depuis les termes de son état d'arrivée et les classes d'importance ; `unavailable` quand les classes sont un aveu (⚖️ E3-2) | C |
| V2 | 2.12 | `OptionGrouper` — `A(S)` → options, trois niveaux, le groupe non classé compté | D |
| V2 | 2.13 | `ResponseAudit` — la porte 4 sur les ressources publiques adverses, *incertain* par la classification et la case `opponent_decklist` | D |
| V2 | 2.14 | `DecisionSpaceBuilder` — `D(S)` depuis les pertinences et `θ` ; `D(S) = A(S)` dit quand `θ` est indisponible (⚖️ E3-2) | D |
| V2 | 2.15 | `Dominance` — l'étage 1 sur (gain, vecteur de coût), puis les classes d'importance quand elles sont mesurées | E |
| V2 | 2.16 | `LineComparator` — les cinq étages puis le recours, chacun muet avant le précédent, la trace | E |
| V2 | 2.17 | `DecisionDraw` — le tirage à graine par `RandomOperations::pickOne()` sous une opération clefée par le numéro de décision ; première option sans graine (⚖️ E3-7) | E |
| V2 | 2.18 | `ChainMainPhasePolicy` — pure, lit `ChainView`, rend l'identifiant et la trace ; `name()` = `chain:{profil}` | E |
| V2 | 2.19 | `AgreementReport` — deux lectures de bandes sur les mêmes positions → les écarts de plus d'un point (⚖️ 8) | F |
| V3 | 3.1 | la projection masquée et `PublicFactsReader` servent la Might courante et l'état des runes | A |
| V3 | 3.2 | `PlayGameContextFactory` porte l'index du deck compilé **au niveau des cases du siège** et la classification ; `DeckIndexCompiler` sort du niveau 1 fixé | A |
| V3 | 3.3 | l'horloge dans le moteur : le temps atteint déclaré par une action de session, le compte des tours supplémentaires, la fin 408.2.b (victoire à deux d'écart, sinon **nulle**) | B |
| V3 | 3.4 | `RiftboundPlayGame::terms()` rend les termes de `StateEvaluator` ; le test « exactement un terme » de E1 réécrit | C |
| V3 | 3.5 | `TerminalSweep` — les portes 1 et 2 sur des copies, bornées par le but et le budget du tour, l'adversaire en politique déclarée (⚖️ E3-8) | D |
| V3 | 3.6 | `ChainViewFactory` — l'arbitre joue chaque option sur une copie, lit ses termes d'arrivée et son vecteur de coût, interroge les portes, construit `ChainView` | E |
| V3 | 3.7 | `RiftboundSeatPolicyResolver` résout `chain:{profil}` ; `detail` porte la trace et `DecisionVersions` ; le repli nommé (⚖️ E3-1) | E |
| V4 | 4.1 | `riftbound:game:measure --behaviour1=chain:uniform` sur les deux paires contre `deck_plan`, publié sans verdict ; le défaut inchangé et `game:measure` nul (⚖️ E3-1) | E |
| V4 | 4.2 | `riftbound:scenario:freeze` — un snapshot d'une session → une position `from_state` suivie (⚖️ E3-9) | F |
| V4 | 4.3 | `riftbound:scenario:agreement` — deux fichiers de lectures → `AgreementReport` | F |
| V5 | 5.1 | les trois scénarios de `10-8-3`, à la main, verts aux deux niveaux | F |
| V5 | 5.2 | *Charm* sous deux decks — fixtures de decks, de Playbooks v2 et d'index ; deux options pour une action | F |
| V5 | 5.3 | une position « porte 1 ouverte » et sa variante dégradée — le balayage trouve, puis ne trouve plus | F |
| V5 | 5.4 | les positions de référence de Raulnet (Q17) : gelées, classées, relues ; le rapport d'accord publié ; ⚖️ n°8 tranché par ADR sur cette mesure | F |
| V5 | 5.5 | la mesure de clôture de E3 (A → F, avant/après), la chaîne mesurée, et le `js-e2e-full` de fin d'étape | |

Cinquante tasks. Le nombre est une proposition, pas un engagement : une fiche qui se révèle double se coupe par insertion
(`2.4.1`), jamais par renumérotation. C'est l'étape la plus longue de la guideline parce qu'elle porte **deux** de ses
sections (§6 et §7) là où E1 et E2 en portaient une chacune.

<a id="arbitrages-e3"></a>
## ⚖️ à trancher, avec recommandation

Ceux que la guideline et la roadmap posent à E3 (n°7, n°8, Q17), puis ceux que ce découpage fait apparaître, numérotés
`E3-n`.

7. **Le nom et le découpage des services du plugin** (guideline §15, « étapes 1 à 3 », part de E3). Recommandation :
   l'**évaluateur** est `StateEvaluator` et ses lecteurs, dans **`Game/Decision/Evaluation/`** (ils lisent des vues et
   le contexte, sous le test de frontière de E1) ; l'**arbitre** est ce qu'il est déjà, `Service/GameSetup/`
   (`RiftboundAdvanceSession`), étendu de `ChainViewFactory` et `TerminalSweep` (ils jouent des copies) ; la **politique**
   est `ChainMainPhasePolicy` dans `Game/Decision/MainPhase/`, `behaviour` `chain:{profil}` ; les portes et la
   comparaison dans `Game/Decision/Chain/`. La phase de position s'appelle `PositionPhase`, jamais `Phase`. Rien au Core
   que `Term`, qui transporte sans lire. *Écarté* : un `Evaluator/` au Core (il devrait énumérer les termes de tous les
   jeux) ; un service unique « évaluateur-arbitre » (il lirait le plateau et la vue à la fois, ADR 0065).
8. **L'échelle 0-10 ou 0-5** (guideline §15, « après le test d'accord »). Recommandation : **ne se tranche pas au
   cadrage**, par construction — la guideline la subordonne au test d'accord, qui n'a pas encore ses positions. E3 garde
   **0-10 provisoire** avec des bandes nommées (1.9), livre l'outillage du test (2.19, 4.3) et ses positions (5.4), et
   le ⚖️ se tranche **par ADR sur la mesure de la 5.4** : si deux relecteurs placent une même position à plus d'un point
   d'écart, l'échelle passe à 0-5 (`02-9`). *Écarté* : choisir maintenant (ce serait le seuil choisi que `02-9` refuse).
- **Q17 — les positions de référence au-delà d'Utrecht : quelles parties, qui relit.** Recommandation : **des parties
  jouées par Raulnet contre le CPU** (`deck_plan`) dans l'application, sur les **deux paires mesurées** (Lux / Garen,
  Azir / Viktor), dont il marque huit à douze positions réparties sur toute l'étendue de l'échelle (deux au moins par
  bande, les extrémités comprises : une porte ouverte, un espace vide) ; chacune **gelée** en fichier suivi (4.2) et
  **classée à la main** dans une bande par Raulnet. **La seconde lecture est celle d'une seconde personne que Raulnet
  nomme** ; tant qu'elle n'existe pas, le test d'accord est **en attente et dit**, l'échelle reste provisoire, et la
  relecture différée par Raulnet lui-même n'en tient pas lieu (ce n'est pas un second relecteur). Les trois scénarios de
  `10-8-3` et la porte ouverte de la 5.3 **comptent** comme positions de référence (chacune porte sa bande attendue).
  *Écarté* : des parties CPU contre CPU (aucune position n'y est jugée par un humain) ; les VOD d'Utrecht (en pause,
  ADR 0166) ; Fable comme second relecteur (la méthode demande deux lectures **humaines**, et un relecteur qui a écrit
  l'échelle ne la teste pas).
- **E3-1 — La chaîne n'est pas le défaut.** Recommandation : `chain:{profil}` est un `behaviour` **nommé**, `deck_plan`
  reste le défaut jusqu'à la confrontation (E5) ; chaque task de E3 rejoue `game:measure` **identique graine par
  graine** (le défaut ne change pas), et la 4.1 ajoute une ligne **chain contre deck_plan** sur les deux paires,
  publiée sans verdict et reprise à chaque task de E qui la déplace. La raison est celle de l'ADR 0090 : un défaut ne
  nomme pas ce qu'aucune base ni aucune confrontation ne fonde — et « la lisibilité prime sur la force » (§14) dit
  qu'on ne juge pas la chaîne à son taux de victoire en E3. *Écarté* : basculer le défaut en E3 (la mesure cesserait de
  prouver que l'étape n'a rien cassé) ; ne pas la mesurer du tout (on ne saurait pas si elle joue).
- **E3-2 — Ce que la chaîne fait d'un aveu.** Les 34 Playbooks portent `θ`, les classes d'importance et la priorité des
  coûts en `not_derived` (⚖️ E2-7), et RFT-IA-006 interdit un nombre dans le code. Recommandation : **un étage dont la
  donnée est `unavailable` est muet et le dit** — `D(S) = A(S)` avec `theta: unavailable` dans la trace, dominance
  **pure** sans classes d'importance, étage 3 muet ; la décision descend alors aux portes, à la dominance, à
  l'alignement, au profil et au tirage. **Aucune valeur par défaut, nulle part.** Les valeurs **déclarées** n'existent
  qu'en **fixtures de test** (la discipline des `Declared*` de E1), pour exercer chaque étage ; le dériveur n'écrit
  **toujours rien** : dériver `θ` ou les classes demande les positions de référence et une confrontation, ce que la 5.4
  commence et que E5 poursuit. *Écarté* : un `θ` « de conception » (`PROJECT_GUIDELINES.md`, `02-9`) ; refuser de jouer
  un deck dont `θ` est un aveu (la chaîne ne jouerait aucun deck réel, et rien ne se mesurerait).
- **E3-3 — Les lectures par lieu dans le vecteur de l'étage 4.** `03-1-1` §8 demande quatre lectures par lieu, « jamais
  pondérées entre elles », et dit que l'**agrégat se recalcule au besoin**. Recommandation : les **termes** gardent le
  grain du lieu (un `Term` par lecture et par champ, `battlefield_might:0`), pour l'évaluateur et le coach ; le vecteur
  plat que `LinearFeatureScorer` pondère reçoit **une entrée par lecture**, agrégée sur les lieux (la somme des
  différences — l'agrégat recalculé), donc cinq clefs à la place d'`on_board` : `base_units`, `battlefield_units`,
  `battlefield_might`, `battlefield_hidden`, `battlefield_deployed_gear`. « Jamais pondérées entre elles » est tenu :
  aucune clef ne mêle deux natures. `uniform` reste à 1 partout ; les profils `design` qui citaient `on_board` sont
  réécrits et la mesure le dit. *Écarté* : une clef par (lecture, lieu) dans `heuristic_weights` (un poids par index de
  champ, que rien ne fonde : les deux lieux du Duel sont symétriques) ; garder `on_board` à côté (deux lectures du même
  objet).
- **E3-4 — L'horloge déclarée, jamais mesurée.** Recommandation : le mode **déclare** ses paramètres (1.5) ; le **temps
  atteint est un fait déclaré** à la partie — par une action de session (`POST /api/sessions/{id}/clock`, ou l'option
  d'un scénario), à partir de laquelle le moteur compte le tour en cours puis trois tours, et termine en 408.2.b ;
  l'état porte l'horloge (1.6, contrat 1.107). Le serveur ne lit **jamais** l'heure : une partie à graine entière reste
  rejouable pas à pas, et un scénario d'overtime est un fichier. Une partie non chronométrée a une horloge **inerte** et
  dite, ce que `04-2-2` §8 nomme déjà comme issue possible. *Écarté* : une horloge murale côté serveur (non rejouable, et
  deux rejeux de la même graine finiraient différemment) ; reporter l'horloge à E5 (la phase de position et la
  viabilité en overtime sont dans le critère de sortie de E3).
- **E3-5 — Sans portefeuille, ce qu'est un « plan viable ».** Plusieurs termes de §6 lisent le portefeuille (alignement,
  qualité de main, phase, fenêtre des tours clés, regroupement par étape), et le portefeuille est E4. Recommandation :
  en E3, **un plan viable est un Play servi par l'index du deck du siège dont les préconditions de l'étape courante
  tiennent** sur les faits publics (le catalogue statique de §3.3, lu et vérifié) ; « le Play actif » est le premier
  d'entre eux dans l'ordre du Playbook. E4 remplace cette lecture par le portefeuille (rôles, viabilité, Plays en
  cours) **par insertion**, sans changer la forme d'un terme. Conséquence dite : sur les 34 decks réels (zéro usage),
  ces termes sont `unavailable (no_play_served)` et l'étage 2 est muet ; ils ne se mesurent qu'en fixtures (5.2) jusqu'à
  la première dérivation de Plays. *Écarté* : attendre E4 pour ces termes (la chaîne n'aurait pas d'étage 2 et *Charm*
  sous deux decks ne se testerait pas) ; un portefeuille provisoire en E3 (ce serait E4 sans son nom).
- **E3-6 — Les dérivées entrent par famille, et la première case ouvre `hidden_at_level`.** Recommandation :
  `PreconditionVariable` gagne les dérivées de E3 **en une task** (1.10), chacune avec son origine `derived`, le lecteur
  qui la calcule et sa **case** — le revenu attendu et le retard de reconstruction n'en demandent aucune (tout est
  public), l'audit *incertain* et la largeur de plage demandent `opponent_decklist` ; `Play.schema.json` passe en
  `formatVersion` 2 (l'enum y est écrit, règle 3), ADR, le lecteur lit les deux. **Dès la première variable à case**, le
  refus `hidden_at_level` de E2 devient atteignable, le compilateur compile **au niveau des cases du siège** (3.2), et le
  test que les fiches 2.5 et 2.8 de E2 n'ont pas pu écrire s'écrit. Le contexte de jeu porte l'index du deck et la
  classification **lus**, jamais l'AST (§4 : « *elle ne retraduit jamais l'AST en partie* »). *Écarté* : une task par
  variable (sept montées du même schéma) ; lire la classification depuis `Resources/Knowledge/` en partie sans passer par
  le contexte (une lecture hors des cases).
- **E3-7 — Le tirage à graine est une opération nommée de `RandomOperations`.** Recommandation : `DecisionDraw` appelle
  `pickOne()` sous une opération **clefée par le numéro de décision** (`decision_tiebreak:{n}`) — dérivée de la graine
  de la partie, jamais un flux partagé (`08-6-2` §8), rejouable ; sous `DeclaredRandomOperations` (scénario, graine
  `null`) le recours est la **première option** d'un ordre d'énumération stable, celui de l'offre — « seulement sans
  graine », exactement ce que la note du 2026-10-21 demande d'un test. La graine est déjà enregistrée avec la partie ;
  le numéro de décision est le rang. *Écarté* : un `mt_rand` à part (un second flux) ; la première option partout
  (biais d'énumération, que la fiche écarte).
- **E3-8 — Ce que le balayage terminal suppose de l'adversaire.** Recommandation : les portes 1 et 2 jouent sur des
  **copies** avec un adversaire qui **passe** (une politique déclarée, celle de E1), et c'est l'**audit de réponse**
  (porte 4) qui dit s'il pouvait répondre — une victoire *trouvée* sous un audit *ouvert* n'est pas forcée, et la
  trace le dit. La **porte 2** cherche le dernier point adverse avec **ce que son plateau public permet** (unités,
  activations, légende), sa main étant inconnue ; quand sa main pourrait l'ouvrir (cartes à coût nul dans la plage),
  elle rend *incertain*, jamais *trouvé*. Les bornes sont le **but** (seules les actions qui touchent un lieu de score
  ou les ressources du tour entrent) et le **budget du tour** (la réservation épuisée), aucun nombre de nœuds
  (RFT-IA-007) ; un balayage dont le budget est fini par règle termine. *Écarté* : un plafond de nœuds mesuré
  (`12-9-17` §8 l'écarte) ; un adversaire qui répond au pire cas dans le balayage (ce serait une recherche à deux
  joueurs, profondeur 2, hors v1).
- **E3-9 — Une position de référence est un fichier suivi.** `from_snapshot` cite une session et un rang que `make db`
  efface. Recommandation : `Scenario.schema.json` **2** ajoute `from_state` — l'état gelé d'un snapshot, écrit dans le
  fichier, et une **bande de référence** par position (la lecture humaine, avec son relecteur et sa date) ; une
  commande `riftbound:scenario:freeze` écrit ce fichier depuis une session de l'application. La relecture d'un v1 reste
  exacte. *Écarté* : garder les positions en base (elles disparaîtraient au premier `make db`) ; les écrire à la main
  depuis l'écran (illisible pour une position de milieu de partie).
- **E3-10 — La forme des versions dans `detail`.** Recommandation : un sous-objet `versions` de
  `session_decisions.detail` — `evaluator` (constante du vocabulaire des termes, montée par ADR), `belief` (constante
  de `BeliefService`, même forme), `playbook` (`{slug, version}`, celui que `plan` porte déjà), `plays` (`[{id,
  version}]` épinglés), `classification` (`ClassificationVersion`), `deckIndex` (`DeckIndexVersion`) —, plus `seed` et
  `boxes` ; écrit par la seule politique qui lit ces données, **absent** quand `deck_plan` répond (une version d'une
  donnée non lue serait un mensonge, ⚖️ E2-2). Le Core stocke sans lire : aucune colonne, aucun enum côté Core.
  *Écarté* : une colonne par version (le Core énumérerait les versions de tous les jeux) ; l'écrire pour toute
  politique (elle n'a pas lu).

<a id="hors-e3"></a>
## Ce qui n'est pas E3, nommé

- Le **portefeuille** et tout ce qui le fait vivre : rôles, viabilité, Plays en cours, réservations composées, liens,
  horizon, frein à l'oscillation, composition du tour (E4) — E3 n'en pose que le point d'extension (⚖️ E3-5).
- Le **profil de qualité** (§7.4, « il explique, il ne décide pas »), le gabarit de sortie, la revue, le tour de
  rétrécissement, la Projection conservée, le bluff, le modèle adverse, le marqueur de contexte non anticipé (E5) ; la
  **mémoire du deck** (vide en v1, et dite) ; la **découverte** des Plays ; la **dérivation** de `θ`, des classes
  d'importance, de la priorité des coûts par le dériveur (la 5.4 produit la matière, la confrontation tranche).
- La chaîne aux **autres genres d'attente** (Reaction, Showdown, cible, mode, choix…) : `chain:{profil}` garde pour eux
  les politiques existantes ; les y porter est une étape à cadrer après la confrontation.
- **Utrecht-A et Utrecht-B** (en pause, ADR 0166) ; la **profondeur épistémique 2** ; le **Bo3** ; une horloge **murale**.
- Toute modification de l'AST, de `CardAst.schema.json` ou d'un dictionnaire — le `modifier` des 245 cartes non classées
  est une task CardAst, pas une ligne de E3.
- Le passage de la chaîne en **défaut** (⚖️ E3-1).

<a id="mesures-e3"></a>
## Ce que chaque task mesure

`make test` avant/après par suite (`core`, `cardast`, `deck`, `engine`), `make test-suites-check`, `make stan`,
`make cs-check`, `make docs-check` ; **`make ast-report` et `make effects-coverage` identiques** (E3 lit la classification,
ne la touche pas) ; **`make deck-remeasure` sans dérive** ; **`make deck-index-check` vert** (3.2 change le niveau de
compilation : les 34 index à zéro usage ne doivent pas bouger, et s'ils bougent la fiche le dit) ; `game:measure`
Lux/Garen et Azir/Viktor 30 graines, **identiques graine par graine sur toute l'étape** (le défaut ne change pas) — les
tasks qui pourraient les déplacer sont la 1.2 (si `best_score` ou `plays_everything` lisaient `on_board` : la fiche le
mesure), la 3.1 (la projection sert deux champs de plus) et la 3.3 (une partie sans temps déclaré ne doit pas voir son
horloge) ; **à partir de la 3.7, une ligne de plus** : `game:measure --behaviour1=chain:uniform` contre `deck_plan` sur
les deux paires, publiée sans verdict ; pour C : les termes rendus sur la position du premier scénario, un par un ; pour
D : `|D(S)|` et le résultat des portes sur chaque scénario ; pour E : la trace de chaque décision d'une partie `chain`
(quel étage a tranché, combien de fois le tirage), et `detail.versions` présent ; pour F : les scénarios verts aux deux
niveaux, et le rapport d'accord. La **mesure de clôture** (5.5) rejoue tout contre le `main` d'avant la 1.1, comme la 5.2
de E2.
