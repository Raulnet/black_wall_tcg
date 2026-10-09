# Task 47 — Qui cite quoi : l'impact d'un diff de règles sur le code, les dictionnaires et la doc

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 21 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-08-26.** Hors série, préparatoire, troisième du triptyque règlement (45 → 46 → 47).
La task-46 dit **ce qui a changé** dans le règlement ; celle-ci dit **ce que ça touche** dans le
dépôt, et comment on le traite sans rien oublier. Le projet a fait le choix (README § « Méthode de
travail ») de citer chaque règle **par son numéro** dans les docblocks, les enums, les tasks et les
`.agent/*.md` — c'est ce qui rend le code lisible contre le règlement, et c'est aussi ce qui le
rend **cassable** par une renumérotation. Cette task transforme cette dette latente en un rapport
mécanique. Dépend de la 46 (le JSON du diff). Zéro moteur, zéro schéma.

## Le fait

Personne ne sait aujourd'hui combien de numéros de règles le dépôt cite, ni où. Estimation à vue
(à **mesurer** en tranche 1) : plusieurs centaines d'occurrences réparties entre

| Où | Forme | Exemple |
|---|---|---|
| Docblocks du plugin (`src/Plugin/Riftbound/`) | `rule 431.2`, `(363)`, `431.2.c` | `AwaitingKind` cite sa règle par valeur |
| `.agent/*.md` (9 fichiers auto-chargés) | `315.2.a.1`, `#might-bonus` → 137 | `moteur.md` |
| `docs/tasks/task-*.md` (44 fichiers) | tableau « Le fait », sections « Références » | task-43 : `363, 477.3, 478-480, 141.1.a.1, 740.2.a` |
| `Resources/Knowledge/*.json` | `EffectDictionary`, `KeywordDictionary` : alignés sur 408–444 et 805–829 | `Quick-Draw` → 819 |
| Tests | noms de tests, `@see`, assertions sur les codes de refus | `RiftboundMightModifierFidelityTest` |
| `docs/*.md`, `CLAUDE.md` du plugin | prose | « la 318 fait du Cleanup une Outstanding Task » |

Trois natures de citation, qui ne se traitent pas pareil :

- **structurelle** — le code *dépend* de la règle (un `match` sur un mot-clé, un handler
  `effectId` aligné sur une action 408–444, un `AwaitingKind`) : un changement de texte est
  potentiellement un changement de comportement, donc une task ;
- **documentaire** — un docblock ou un `.agent` explique *pourquoi* en citant la règle : un
  renumérotage se corrige mécaniquement, un changement de texte se relit ;
- **historique** — une task fermée cite la règle telle qu'elle était : on **ne réécrit pas**, on
  ajoute une note datée si le numéro a bougé.

## Références

- `docs/tasks/README.md` § « Méthode de travail » (« Une règle se cite par son numéro dans les
  docblocks du plugin — et jamais dans le `CLAUDE.md` racine ») — la règle qui rend cette task
  nécessaire et possible.
- `tools/rules/diff-rulebook.py --format=json` (task-46, tranche 1) : l'entrée.
- `Resources/Knowledge/EffectDictionary.json`, `KeywordDictionary.json` et le « Contrôle 2 »
  de `RULES_INDEX.md` (croiser dictionnaire ↔ règlement — c'est ce contrôle qui a rattrapé
  `Quick-Draw` ; il devient un test).
- `docs/CARDAST.md` (les trois rapports, `report-gaps`) : la discipline de mesure que le rapport
  d'impact imite.
- `.agent/roadmap.md` « Mis de côté ».

## Spécification — trois tranches

### Tranche 1 — le recensement `tools/rules/cite-rulebook.py` (sans diff, sur `main`)

1. Parcourt `src/Plugin/Riftbound/`, `.agent/`, `docs/`, `tests/Plugin/Riftbound/`,
   `Resources/Knowledge/` et extrait chaque citation de numéro de règle avec son fichier, sa
   ligne, sa nature (**structurelle** si dans un fichier `.php` hors docblock ou dans un `.json` ;
   **documentaire** si docblock, `.agent`, `docs/*.md`, `CLAUDE.md` ; **historique** si
   `docs/tasks/`). La grammaire des citations est à **mesurer** sur le dépôt, pas à supposer :
   l'agent commence par `grep -rnoE "\b[0-9]{3}(\.[0-9a-z]+)*\b"` et trie ce qui remonte — un
   `431` peut être une règle, un HTTP 431, ou un nombre. Ce que la grammaire ne sait pas classer
   est **listé**, pas ignoré.
2. Chaque numéro cité est vérifié contre le règlement : **une citation vers un numéro qui n'existe
   pas est une erreur aujourd'hui**, avant tout nouveau Set. L'agent mesure et rend la liste ;
   chaque cas est soit une faute de frappe (corrigée dans cette task), soit une règle FR citée
   depuis l'EN, soit un numéro inventé — nommé.
3. Sortie : `docs/rules-citations.md` (tableau par règle : combien de citations, de quelle
   nature, où) — le pendant côté dépôt de ce que `/api/rules/riftbound/{index}` sait côté base
   (« qui cite cette règle »). Les règles **les plus citées** sont celles dont un changement coûte
   le plus : ce classement est un résultat en soi.
4. **Le contrôle dictionnaire ↔ règlement devient un test** : tout mot-clé de `805–829` est dans
   `KeywordDictionary.json`, toute action de `408–444` a son entrée dans `EffectDictionary.json`
   ou est nommée comme non exécutée ; toute entrée du dictionnaire s'ancre dans une règle (sauf
   `mighty`, 707, déjà documenté). Ce test **rougit** le jour où le Set ajoute un mot-clé —
   c'est son rôle.

### Tranche 2 — le rapport d'impact `make rules-impact`

1. Croise le JSON du diff (task-46) avec le recensement : pour chaque règle `changed`, `removed`
   ou prise dans un décalage, la liste des citations touchées, groupées par nature. Sortie
   `docs/rules-impact-YYYY-MM-DD.md`, dans le même style que les tableaux de mesure des tasks.
2. Pour un **décalage** (`432 → 433`, `k=1` sur un bloc), le rapport propose le renommage
   mécanique des citations documentaires (`sed` avec les couples exacts, jamais une regex
   large) — et **ne l'applique pas** : la proposition est relue, puis appliquée en un commit
   séparé « renumérotation NNN–MMM (Set X) ».
3. Pour une règle `changed` citée de façon **structurelle**, le rapport ouvre une ligne dans une
   **task d'accompagnement du Set** (`task-NN-set-<nom>.md`, créée par l'agent avec la grille
   habituelle) : une ligne = une règle = une tranche à tarifer. Le rapport ne juge pas de
   l'impact réel — il garantit que rien n'est oublié.
4. Pour une citation **historique** (`docs/tasks/`), le rapport propose une note en tête du fichier :
   « *règle 432 renumérotée 433 le YYYY-MM-DD (Set X) ; les numéros ci-dessous sont ceux de la
   version du YYYY-MM-DD* » — le texte de la task ne bouge pas.

### Tranche 3 — répétition à blanc

1. L'agent **rejoue tout le chemin** (task-46 runbook + `rules-impact`) avec un règlement synthétique :
   le `.md` actuel où il insère une règle `431.6`, renumérote `432–435` en `433–436`, réécrit le texte
   de `819. Quick-Draw`, et retire `829. Flow`. Le rapport d'impact doit lister : les citations de
   `432–435` à renuméroter, les citations structurelles de `Quick-Draw` (le dictionnaire, les
   handlers), `Flow` comme règle supprimée encore citée. Ce scénario devient **un test** (fixtures
   dans `tests/…/Rules/`).
2. Le `CLAUDE.md` du plugin § « Mettre à jour le règlement » (task-46) gagne son étape 4 en détail :
   la commande, le fichier produit, et la règle « **aucun import en base avant que le rapport
   d'impact soit traité** » — traité = chaque ligne cochée, renumérotée ou ouverte en task.
3. `docs/tasks/README.md` : un § « Quand un nouveau Set sort » de dix lignes qui renvoie au runbook
   et nomme la task d'accompagnement du Set comme point d'entrée des règles nouvelles.

## Décisions ⚖️ — TRANCHÉES le 2026-08-26 (Raulnet)

**n°1 = A** (`docs/rules-citations.md` suivi, `--check`) ; **n°2** : l'agent mesure et propose (< 20 → ici). **À ne pas « corriger »** : les cadrages 26, 28, 29, 33 citent des numéros DÉMENTIS et gardés avec leur démenti daté (« 429.1 n'autorise rien », « 702.2.a inexistante ») — ce sont des citations HISTORIQUES au sens de cette task, pas des fautes.

Le texte des options est gardé pour ce qu'il a coûté de les écarter.

**⚖️ n°1 — où vit le rapport de citations : `docs/` suivi, ou généré à la demande ?** **A
(recommandée)** — suivi dans `docs/rules-citations.md`, régénéré par `make rules-index` (task-45), avec
`--check` : un docblock qui cite un numéro inexistant rougit au commit, pas au prochain Set.
**B** — généré seulement, jamais commité : moins de churn, mais l'erreur de citation n'est vue que
lorsqu'on la cherche.

**⚖️ n°2 — corriger les citations fautives trouvées en tranche 1 dans cette task, ou les ouvrir ?**
Dépend du nombre : si < 20, ici (un commit) ; sinon, une liste dans `roadmap.md` et un commit par
fichier. L'agent mesure et propose.

## Critères d'acceptation

- `cite-rulebook.py` sur `main` : zéro citation vers un numéro inexistant (ou chacune nommée avec sa
  raison) ; le test dictionnaire ↔ règlement vert.
- Le scénario synthétique de la tranche 3 produit un rapport d'impact qui liste exactement les
  quatre familles attendues, et ce rapport est une fixture de test.
- Un agent qui ne connaît pas le projet, avec le `CLAUDE.md` du plugin seul, sait quoi faire d'un
  nouveau PDF de la première à la dernière étape — Raulnet le fait rejouer à blanc une fois avant
  la sortie du Set.

## Hors périmètre — nommé

L'implémentation d'une règle nouvelle du Set (une task chacune, tarifée par `effects:coverage`) ;
les cartes du Set (`cards.json`, le pipeline CardAst : ils ont leur propre discipline dans
`docs/CARDAST.md`, et un Set est d'abord un problème de **cartes**, que cette task ne couvre pas —
à nommer dans `roadmap.md` comme la task jumelle : « ingérer un nouveau Set de cartes ») ; le
règlement de tournoi ; le règlement Cyberpunk (même outillage, même chemin, quand il en aura
besoin).

---

## Tranche 1 — LIVRÉE (2026-08-27)

`tools/rules/cite-rulebook.py` (~700 lignes, stdlib seule), `docs/rules-citations.md` **suivi**
(⚖️ n°1, option A), 18 tests `unittest` et un test PHP. `make rules-index` écrit désormais **deux**
fichiers dérivés, `make rules-check` a une **quatrième** garde.

### Le recensement, mesuré

| | |
|---|---|
| Candidats bruts (`grep -rnoE`) | ~49 800 |
| Candidats après masques | **19 949** |
| **Citations retenues** | **15 695** |
| — structurelles (`.php` hors commentaire, `.json`) | **2 000** |
| — documentaires (docblocks, `.agent`, `docs`, `document/`) | **11 338** |
| — historiques (`docs/tasks/`) | **2 357** |
| Règles distinctes citées | **1 141** sur 2 381 (**48 %**) |
| Fichiers citants | **490** |
| Citations vers un numéro **inexistant** | **94** sur 33 numéros |
| Candidats que la grammaire **ne classe pas** | **2 532** |
| Durée | **1,60 s** |

**Par racine** : `src/Plugin/Riftbound` 7 587, `tests/Plugin/Riftbound` 3 307, `docs` 2 625,
`tests/Api` 1 053, `.agent` 1 013, `CLAUDE.md` **75**.

**Les dix fichiers les plus citants** disent où vit la dette : `.agent/moteur.md` **680**,
`docs/tasks/task-19-…md` 523, `PlayCard.php` 366, `ReplayableScenarioTest.php` 332, `Cleanup.php`
303, `RiftboundEffectCompiler.php` 299, `PlayCardTest.php` 268, `Boardgame.php` 245.

**Les dix règles les plus citées** — un résultat en soi, parce qu'il dit ce qu'un Set casserait en
premier :

| Rang | Règle | Citations | Ce qu'elle est |
|---|---|---|---|
| 1 | **355.8** | **267** | choisir une cible |
| 2 | **422.1.a** | **220** | le contrôleur désigne les cartes à défausser |
| 3 | **444** | **189** | payer un coût |
| 4 | **117** | **173** | le Mulligan |
| 5 | **340.1** | **143** | une résolution s'exécute *in their entirety* |
| 6 | **164.2.b** | **125** | recycler une rune |
| 7 | **419.1.a** | **110** | jouer depuis la main ou la Champion Zone |
| 8 | **164.2.a** | **107** | épuiser une rune |
| 9 | **383.3.d** | **106** | l'ordre des déclenchements d'un même siège |
| 9 | **337.1** | **106** | ce qu'un item doit à son contrôleur |

### La grammaire est MESURÉE, et ce qu'elle refuse est NOMMÉ

Elle est en couches, chacune comptée : **masques** d'abord (identifiant de carte **6 264**, ligne de
tableau de mesure **1 508**, date **1 153**, URL 12), puis **refus nommés** (millier **766**,
`pas-un-numero-du-reglement` **644**, unité 74, code HTTP **56**, pourcentage 38, flottant 2), puis
**preuves** — un candidat n'est retenu que si l'une porte :

| Preuve | Citations | Ce qu'elle constate |
|---|---|---|
| `segment` | 11 986 | `355.8` — un segment détaillé, qu'aucun compte n'écrit |
| `mot` | 1 555 | « la 444 », « rule 431.2 », « voir 106 » |
| `parenthese` | 988 | `(377/381)` — **tous** les nombres de la parenthèse sont des règles |
| `plage` | 486 | `473-480`, dont les **deux** bornes existent |
| `tete-de-commentaire` | 438 | `// 434 — le second sélecteur`, suivi d'un séparateur |
| `chaine` | 207 | une chaîne PHP/JSON entière |

**Trois bornes ont été trouvées en mesurant et non prévues**, chacune sur une fausse citation
réelle : `(280 pas)` et `(617/617)` sont des mesures et non des règles, d'où l'exigence que **tout**
le contenu d'une parenthèse soit un numéro de règlement ; `* 576 parties, c'est-à-dire…` ouvre une
ligne de commentaire par trois chiffres, d'où le séparateur obligatoire ; et
`…php:227-236` est une plage de **lignes**, d'où l'exigence que les deux bornes existent au
règlement. Le code HTTP a coûté une correction de plus : le nom réel est
`assertResponseStatusCodeSame` et non `assertStatusCodeSame`, ce que seule la mesure a dit — refus
0 → **56**, citations 15 703 → 15 647.

### La borne la plus importante : un fichier suivi ne se dérive que de fichiers suivis

Deux façons de la casser ont été trouvées **en la cassant** :

- **`Resources/Knowledge/` porte deux sorties GÉNÉRÉES** à côté de ses dictionnaires — les 1 180
  artefacts de `CardAst/` et `InteractionIndex.json`. Les compter ferait rendre à `make rules-check`
  un verdict qui dépend de *quand on a lancé le pipeline*. Le JSON n'est donc lu qu'en **enfant
  direct** de `Knowledge/`, plus un tuple `GENERATED` explicite, et un test tient les deux sens ;
- **le rapport se lisait LUI-MÊME** : `docs/` est dans le périmètre, donc chaque régénération
  changeait le compte qu'elle venait d'écrire. `docs/rules-citations.md` et `docs/rules-impact-*`
  sont exclus, et un test l'affirme — **un recensement qui ne converge pas ne dit rien**.

### Les 94 citations fautives — mesurées, listées, NON corrigées (⚖️ n°2)

Le ⚖️ disait « < 20 → ici ». Elles sont **94**, sur **33 numéros**, donc elles sont **ouvertes**
dans `.agent/roadmap.md` § « Mis de côté » et publiées dans `docs/rules-citations.md`. Elles se
lisent en une phrase : une **révision antérieure** du règlement numérotait autrement, et les
docblocks de `Ast/Grammar/` l'ont gardée.

| Famille | Occ. | Ce qu'elle nommait |
|---|---|---|
| `472.x` | **20** | les **couches** — 473-480 aujourd'hui, 472 étant la victoire |
| `741.x` | **12** | « alone » / « in combat » — 740.2.a et 741 les portent |
| `181/182/184` | **17** | le contrôle et les désignations, aujourd'hui en 189-190 |
| `459-466` divers | **17** | des sous-règles de Combat qui n'ont pas survécu |
| autres | **23** | une par une, dans le rapport |

**DIX DES 94 SONT CETTE DOCUMENTATION ELLE-MÊME**, et c'est nommé plutôt que caché : nommer un
numéro périmé pour le décrire **est** une citation de ce numéro. Le compte valait **84** avant que
l'entrée de `roadmap.md` soit écrite (**+5**), et **89** avant ce dossier (**+5** de plus, dont
trois pour le numéro que la tranche 3 **insère** dans son règlement synthétique — il existe là-bas
et pas ici, donc le recenseur a raison de le signaler). Les soustraire demanderait au recenseur de
savoir qu'un texte parle *d'*une citation au lieu d'en faire une — c'est-à-dire de **lire**, ce que
la grammaire ne fait pas et ne doit pas prétendre faire.

**⚠️ ET SEPT CITATIONS FAUSSES SONT INDÉTECTABLES PAR CONSTRUCTION**, trouvées à la lecture et non
par la commande : sept docblocks citent `449-453` pour le **Recall**, or la 449-453 est le Standard
Move et le Recall est ailleurs. Les deux numéros **existent**, donc aucun contrôle d'existence ne
peut les voir — ce qui borne exactement ce que cette commande promet : elle vérifie qu'un numéro
existe, jamais qu'il dit ce qu'on lui fait dire.

### Le `CLAUDE.md` racine cite 75 numéros — un écart LISTÉ et non corrigé

La règle du dépôt dit « *ce fichier ne doit citer aucun numéro de règle* ». Il en cite **75**,
**tous** dans le bloc `## Commands` (les docblocks de commandes recopiés). C'est publié comme une
section à part du recensement, et le fichier porte désormais un ⚠️ sous sa propre règle. **Rien
n'est corrigé ici** : la consigne était de lister.

### Le contrôle dictionnaire ↔ règlement est devenu un TEST

`tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php` (suite `cardast`, 5 tests,
**209 assertions**) remplace le « Contrôle 2 » manuel de `RULES_INDEX.md` : il parse le règlement
suivi par `NumberedMarkdownRulebookParser` et confronte `KeywordDictionary` (805-829) et
`EffectDictionary` (408-444) aux numéros réellement présents.

**Trois exceptions sont NOMMÉES plutôt que tolérées** — `408` (le cadre des Game Actions), `411`
et `444` ne sont pas des actions exécutées —, et **deux mécaniques n'ont aucune règle qui les
définisse** (`mighty`, `return`). Un test garde le seul écart connu (`gain_control` → `464.1.b`,
inexistant) **dans les deux sens** : il rougit si l'écart est corrigé sans être retiré de la liste.

---

## Tranche 2 — LIVRÉE (2026-08-27)

`tools/rules/impact-rulebook.py` et `make rules-impact OLD=… NEW=… DATE=… SET=…`. Il croise le
diff de la task-46 avec le recensement de la tranche 1 et écrit
`docs/rules-impact-YYYY-MM-DD.md` — **la date est une option**, jamais un `date.today()` implicite
dans un fichier suivi.

**Cinq sections, une par famille de traitement**, parce qu'un décalage, un texte qui change et une
règle retirée ne se corrigent pas de la même façon :

| § | Ce qu'elle porte | Ce qu'on en fait |
|---|---|---|
| 1 | les blocs **décalés**, un `sed` de couples exacts par bloc | **PROPOSÉ, non appliqué** |
| 1 bis | les citations **structurelles** d'un bloc décalé | relire, pas seulement renommer |
| 2 | les règles dont le **texte** change et que le code cite | une **task**, squelette en §5 |
| 3 | les citations **historiques** | une note **datée** en tête ; le texte ne bouge pas |
| 4 | les règles **retirées** encore citées | le seul cas que `--check` rougira tout seul |
| 5 | le squelette de la task d'accompagnement du Set | à copier dans `docs/tasks/` |

**Un `sed` de couples exacts et jamais une regex large** : `s/(^|[^0-9.])485\.7([^0-9]|$)/\1486.7\2/g`
— le point est **échappé**, les deux côtés sont **bornés**, et les couples vont du numéro **le plus
haut au plus bas**, sans quoi un renommage en croiserait un autre. Un script par **bloc** décalé,
appliqué à une liste de fichiers, plutôt qu'un script répété par fichier (le premier jet faisait
**442 Ko**).

**La task-NN du Set n'est pas créée sur `main`** : elle est **générée dans la sortie**, avec la
grille habituelle (Le fait / une ligne = une règle = une tranche / les règles nouvelles / critères
d'acceptation).

---

## Tranche 3 — LIVRÉE (2026-08-27)

Le **rejeu à blanc** : un règlement **synthétique** construit dans `var/` par les quatre gestes
qu'un Set produit — insérer `431.6`, renuméroter `432-435` → `433-436`, réécrire `819. Quick-Draw`,
retirer `829. Flow` — puis la chaîne complète `diff → impact`. Le scénario **est** un test
(`tools/rules/test_impact_rulebook.py`, la synthèse comprise), donc il se rejoue seul.

**Le rapport liste les QUATRE familles attendues**, mesuré :

| Famille | Ce que le rapport dit |
|---|---|
| **décalage** | **417** règles décalées, **2 427** citations (318 S / 1 716 D / 393 H), **9** blocs, chacun avec son `sed` |
| **texte changé** | **819** (le dictionnaire de mots-clefs, ligne 417) et **819.1** — la §2, donc une task |
| **retirée** | **235** règles, **1 005** citations, dont **829** avec ses 21 citations |
| **ajoutée** | **225** numéros, dont **431.6**, en §5 « à tarifer » |

**Quatre défauts du rendu ont été trouvés PAR le rejeu** et non par lecture : le `sed` répété par
fichier (442 Ko), le point non échappé dans le motif, l'ordre des couples (bas → haut renommait
deux fois), et une §2 qui mélangeait `changed` et `shifted` — **819, la seule règle réécrite, était
poussée hors du tableau tronqué** par 417 décalages. Elle ne porte plus que les `changed`.

---

## Ce qui a été livré — inventaire

| Fichier | |
|---|---|
| `tools/rules/cite-rulebook.py` | le recensement |
| `tools/rules/impact-rulebook.py` | le croisement diff × recensement |
| `tools/rules/test_cite_rulebook.py` | 18 tests (grammaire, natures, convergence, fichiers générés) |
| `tools/rules/test_impact_rulebook.py` | 12 tests, dont la synthèse du rejeu à blanc |
| `tools/rules/fixtures/repo/` | un mini-dépôt, une ligne par cas de grammaire |
| `docs/rules-citations.md` | **suivi**, régénéré, `--check` |
| `tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php` | le contrôle 2, devenu un test |
| `Makefile` | `rules-index` écrit deux fichiers, `rules-check` a 4 gardes, `rules-impact` |
| `src/Plugin/Riftbound/CLAUDE.md` | l'étape 5 « impact » **en détail**, et ⚠️ **aucun import avant traitement** |
| `docs/tasks/README.md` | § « Quand un nouveau Set sort » |
| `.agent/roadmap.md` | la task jumelle « ingérer un nouveau Set », les 89 fautes, les sept `449-453` |
| `tools/rules/README.md` | les deux scripts, les bornes, les familles |

**Mesuré** : Python **81 tests / ~3,9 s**, PHP `make test` **2 054 tests / 39 250 assertions**
(suites 1237+217+499+101 = 2054), `make stan` `[OK] No errors`, `make cs` 0 fichier sur 738,
`make rules-check` vert (4 gardes).

## Ce qui N'A PAS été fait, et pourquoi

- **les 94 citations fautives ne sont pas corrigées** — ⚖️ n°2, « < 20 → ici » ; elles sont 94, donc
  listées et ouvertes ;
- **les 75 citations du `CLAUDE.md` racine ne sont pas retirées** — la consigne était de les lister
  comme un écart à part ;
- **les numéros démentis des tasks 26, 28, 29 et 33 ne sont pas touchés** — ce sont des citations
  **historiques** avec leur démenti daté, pas des fautes ;
- **`.agent/moteur.md`, `routing.md` et `database.md` ne sont pas édités** — un autre agent y
  travaillait ; le recenseur les **lit**, c'est tout.

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md`, **mot pour mot** (task-152, 2026-09-24).

### Depuis `.agent/roadmap.md` (task-152, 2026-09-24) — les citations vers un numéro absent

**LES 94 CITATIONS VERS UN NUMÉRO QUE LE RÈGLEMENT NE PORTE PAS — mesurées, listées, non
corrigées** (task-47, ⚖️ n°2 : au-delà de vingt, on liste et on ouvre). Elles portent sur **33
numéros distincts** et se lisent en une phrase : une **révision antérieure** du règlement
numérotait autrement, et les docblocks de `Ast/Grammar/` l'ont gardée — `472.x` pour les couches
(20 occurrences, elles sont en 473-480 aujourd'hui), `741.x` pour « *alone* » et « *in combat* »
(12), `181.1`/`182.1.d`/`184.5` pour l'état d'entrée d'un token (14), une famille Combat en
`459`-`466` (19). Cinq sont **légitimes** : leur propre texte les dément (« *ces numéros
n'existent pas* »), ou ce sont des notations. Le détail file par file est dans
`docs/rules-citations.md` § « Citations vers un numéro que le règlement ne porte pas ». Ce qui le
débloque n'est pas une commande : c'est de **relire le règlement citation par citation** pour
chacune, ce qu'aucun garde ne peut faire — `document/deck-analyse/roadmap.md#etape-12-citations`
l'a déjà démontré sur six autres.

**⚠️ DIX DES 94 SONT CETTE DOCUMENTATION**, et c'est nommé plutôt que caché : nommer un numéro
périmé pour le décrire **est** une citation de ce numéro, donc le recensement compte les cinq
familles listées ci-dessus (**+5**) et les cinq que le dossier de la task-47 reprend (**+5**). Le
compte valait **84** avant que cette entrée soit écrite. Les soustraire
demanderait au recenseur de savoir qu'un texte parle *d'*une citation au lieu d'en faire une —
c'est-à-dire de lire, ce que la grammaire ne fait pas et ne doit pas prétendre faire.

**Et SEPT citations de plus sont fausses SANS être détectables** : `449-453` est cité pour Recall
dans `Lexicon.json` (×2), `EffectDictionary.json`, `CardAst.schema.json` (×2),
`ActionEffectParser.php`, `TriggerVerbMap.php` et `EffectVerbMap.php`, alors que Recall est en
**454-458** — `#etape-12-citations` avait corrigé les entrées `returned` et `recall`, et ces
sept-là ont survécu à la même passe. Le numéro **existe**, donc aucune vérification d'existence ne
les verra jamais. Elles ne sont pas corrigées ici pour la raison qui vaut pour les 84 : deux
d'entre elles vivent dans un `$comment` de `CardAst.schema.json`, dont toute modification demande
de décider si le schéma monte de version.
