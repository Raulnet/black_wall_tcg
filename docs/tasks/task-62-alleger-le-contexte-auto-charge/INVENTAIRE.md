# Task 62 — Inventaire et rapport d'exécution

Publié avant tout déménagement supplémentaire, comme le point 2 du cadrage le demande — le
tri automatique est une proposition, pas un verdict.

## `.agent/mesures.md` (293 Ko avant)

Fichier entièrement composé de blocs de MESURE (`<a id="...">`), 175 ancres. Dissous par
`tools/docs/dissolve_mesures.py --apply` : chaque bloc attribué à sa task par un pipeline de
signaux (nom d'ancre `duree-cpu-NN` > mention `task-NN` datée dans le corps > section
`####` qui la nomme > héritage du bloc précédent), écrit mot pour mot dans la section
`## Mesures` du dossier `docs/tasks/task-NN-*.md` correspondant.

- **169 blocs déménagés** vers 30 dossiers de task (`task-07` à `task-58`) ;
- **6 doublons détectés et NON dupliqués** (le dossier portait déjà le même constat, sous un
  autre anchor déjà présent) : `task-40`, `task-41` (×2), `task-31`, `task-52`, `task-53` ;
- **0 orphelin** : les 175 anchors d'origine sont tous attribués ;
- `.agent/mesures.md` régénéré comme un **index** (`tools/docs/measures_index.py`,
  `make measures-index`) : chaque entrée porte sa propre balise `<a id>` (identique à
  l'ancienne), donc un lien externe non corrigé résout toujours. **293 Ko → ~15 Ko.**

## `CLAUDE.md` — bloc `## Commands`

Découpé en **23 groupes** (commentaires `#` + commandes) par `tools/docs/shrink_commands_block.py`.
Pour chaque groupe dont le commentaire cite un `task-NN` dont le dossier existe, le
commentaire entier part dans ce dossier (section `## Journal des .agent`, mot pour mot) et
la ligne devient `# <première phrase> — voir docs/tasks/task-NN-*.md`.

- **7 groupes déménagés** vers 7 dossiers (`task-17`, `task-20`, `task-23`, `task-27`,
  `task-31`, `task-36`, `task-45`) ;
- **16 groupes conservés**, dont **15 sans `task-NN` identifiable** — de la doctrine
  générale de commande (ex. la discipline `make test`, le contrat `db-e2e`/`e2e-server`) ou
  un unique très gros groupe (l'historique complet d'`effects:coverage`, qui mêle des
  dizaines de tasks sans séparateur de ligne vide exploitable) déménagé en bloc vers
  `task-27` (la première task qu'il cite) — **écart au cadrage nommé** : ce n'est pas une
  attribution parfaite (le contenu couvre les tasks 23 à 58), mais rien n'est perdu et rien
  n'est dupliqué ;
- `CLAUDE.md` : **143 237 → 31 882 octets** (-78 %).

## `.agent/moteur.md`, `.agent/plateau.md`, `.agent/database.md`, `.agent/routing.md`, `.agent/plan-de-deck.md`, `.agent/ai.md`

**NON traités par un déménagement automatique** — écart au cadrage nommé, assumé plutôt que
caché. Ces fichiers mêlent, dans les MÊMES blocs (souvent un seul item `- [x]` qui porte une
doctrine ET plusieurs mises à jour datées imbriquées), de la doctrine courante et des
récits de tranche — contrairement à `mesures.md` (100 % mesure) et au bloc Commands
(comment/commande clairement séparés), une extraction automatique par ancre risquait de
couper une phrase de doctrine en deux ou de déplacer un invariant encore vrai. 52 ancres
nommées (32 + 20) restent en place, avec leur contenu daté ; database.md porte ses 18
récits de version de schéma non convertis en ADR. C'est le plus gros reliquat du chantier —
voir la section « Mesures de fin » du rapport final pour le chiffre de contexte qui en
résulte.

## ADR

Un seul ADR écrit : `docs/adr/0000-format-des-adr.md`, qui décrit sa propre forme —
condition posée par le cadrage (« le premier, qui se décrit lui-même »). Les dizaines de
`⚖️` tranchés dans `moteur.md`/`plateau.md`/`database.md`/`ai.md` n'ont **pas** été extraits
en ADR individuels — même écart que ci-dessus, nommé plutôt que simulé.
