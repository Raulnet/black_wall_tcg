# Task 47 — Qui cite quoi : l'impact d'un diff de règles sur le code, les dictionnaires et la doc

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
