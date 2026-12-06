# CLAUDE.md — plugin One Piece Card Game

Ce fichier est chargé **uniquement quand on travaille dans ce répertoire**
([ADR 0092](../../../docs/adr/0092-le-contexte-se-charge-par-domaine-de-travail.md)) : travailler sur Riftbound charge
la guidance de Riftbound, jamais celle-ci.

## Ce que ce plugin EST

- **Le règlement est intégré** : les Règles complètes officielles (version 1.2.1, mise à jour du `28/08/2026`) sont en
  base par `onepiece:rules:import`, que `make db` lance juste après `onepiece:game:create`, indexées par numéro,
  découpées par chapitre, et servies par `/rules?game=<id>` et `GET /api/rules/one_piece/{numéro}`.
- **Le corpus de cartes est intégré** : `make db` crée le jeu et importe les 4 771 impressions des 3 001 cartes par
  `onepiece:game:create` (`Entity/CardOnePiece`, table `card_one_piece`, CTI sous `card`, une ligne par impression
  clefée par `Card::$originId` dans le Set du sélecteur —
  [ADR 0191](../../../docs/adr/0191-une-ligne-de-carte-one-piece-par-impression-les-sets-sont-ceux-du-selecteur.md)) et télécharge les images manquantes dans
  `public/images/game/one_piece/cards/`, de l'hôte français, anglais ou anglais asiatique et d'aucun autre (ignoré par git — un navigateur n'affiche pas celles du site officiel,
  [ADR 0190](../../../docs/adr/0190-make-db-telecharge-les-images-one-piece-en-local.md)) ; le corpus suivi (`Cards/*.json`, schémas dans `Resources/Schema/`) vient de
  `onepiece:cards:fetch`, qui lit la liste française et prend à la liste anglaise les Sets que la française ne sert
  pas ([ADR 0199](../../../docs/adr/0199-les-sets-absents-de-la-liste-francaise-viennent-de-la-liste-officielle-anglaise.md)),
  et à la liste asia-en les numéros qu'aucune des deux ne sert ([ADR 0314](../../../docs/adr/0314-le-corpus-one-piece-prend-a-la-liste-asia-en-les-numeros-qu-aucune-autre-ne-sert.md),
  [`document/corpus/`](document/corpus/README.md)) ;
  chaque carte y porte aussi sa face anglaise, lue sur la liste anglaise entière que `--from-cache-en` rejoue
  ([ADR 0208](../../../docs/adr/0208-le-corpus-one-piece-porte-la-face-anglaise-de-chaque-carte.md)) ; `/cards?game=<id>` le filtre par le catalogue du jeu (`Query/`) ; le dictionnaire fermé
  des mots-clefs (`Resources/Dictionary/keywords.json`) est gardé par `onepiece:keywords:discover`.
- **Les listes de deck s'importent** : `onepiece:decks:import` (`make onepiece-decks-import`, que `make db` lance
  après `onepiece:game:create`) lit chaque `.txt` de `Resources/Decks/` dans le format de son `CLAUDE.md` et en fait
  un deck importé ; une liste que le parseur ne lit pas telle quelle, ou qui nomme un numéro inconnu, est refusée
  entière, et la commande sort en erreur. Le dossier suit deux listes de démonstration et quatre listes réelles exportées de
  onepiecetopdecks ([fiche E2/2.1.1](../../../docs/tasks/one-piece/E2-construction-de-deck/2.1.1-le-format-de-liste-de-onepiecetopdecks.md)).
- **L'analyse de deck existe** : `Kpi/OnePieceDeckAnalyse` (`DeckAnalyseInterface`) mesure vingt-quatre KPI
  hypergéométriques, que `make db` calcule pour chaque deck importé et que la ligne de base suivie
  (`resources/deck-baseline/one_piece.json`) distribue ; dix lisent l'effet compilé, dont neuf disent « non mesuré » sans
  les artefacts ([`kpi-effect.md`](document/deck-analyse/kpi-effect.md#lecture)). Elle est documentée dans
  [`document/deck-analyse/`](document/deck-analyse/README.md), ses limites dans
  [`limits.md`](document/deck-analyse/limits.md). Le constructeur la montre et la rejoue à la demande
  ([E2/5.4](../../../docs/tasks/one-piece/E2-construction-de-deck/5.4-le-constructeur-montre-l-analyse-du-deck.md)).
- **Le texte anglais de chaque carte se compile hors ligne** (`Ast/`, `onepiece:ast:generate`) en un artefact validé
  par numéro, avec ses rapports, sa couverture suivie et l'index des effets ; le point d'entrée, avant tout travail
  sous `Ast/`, est [`document/ast/README.md`](document/ast/README.md).
- **Le moteur est en Draft** sous `Game/`, chaque classe portant `#[Draft]` : avant tout travail dessus, lire
  [`document/engine/README.md`](document/engine/README.md) ; les versions de son contrat d'état sont dans
  [`.agent/database.md`](.agent/database.md) ; il se joue par les routes de session du Core, ses seules portes hors de
  `Game/` ([la porte](document/engine/README.md#la-porte)).
- **Ni IA**, et aucune des quatre interfaces obligatoires de
  `.agent/plugin.md` ; le plugin implémente les contrats optionnels du catalogue, de la légalité et du constructeur de
  deck.
- L'avancement se lit dans la [roadmap du chantier](../../../docs/tasks/one-piece/ROADMAP.md), jamais ici.

**La langue de référence est `fr_FR`** (`game.rules_locale`,
[ADR 0180](../../../docs/adr/0180-la-locale-de-reference-d-un-reglement-est-sur-game.md)) : le document est la
publication française, et aucune autre langue n'est chargée. Un mot-clef s'écrit donc `[Bloqueur]`, pas `[Blocker]` ;
le dictionnaire porte aussi la forme qu'impriment les cartes anglaises, sous le même identifiant
([ADR 0201](../../../docs/adr/0201-le-dictionnaire-des-mots-clefs-one-piece-porte-la-forme-anglaise.md)).

**Les numéros s'écrivent À POINTS dans tout le dépôt** (`1.2.1.1`) — le markdown, la base, `/rules`, l'index, le
code — alors que le PDF officiel les imprime **à tirets** (`1-2-1-1.`)
([ADR 0183](../../../docs/adr/0183-les-numeros-du-reglement-one-piece-s-ecrivent-a-points.md)). Un numéro recopié du
PDF se réécrit avant d'être cherché.

## Chercher une règle

`document/OnePiece_Regles_completes_fr_FR.md` fait **977 lignes** (11 chapitres, 474 règles, jusqu'à six niveaux) et
**n'est pas auto-chargé**. Le lire en entier coûte **≈ 16 700 tokens** et n'a aucune raison d'être.

**Trois accès, dans cet ordre.**

### 1. Le numéro connu — `grep`, et le piège de CE format

```
grep -nE '^7\.1\.3\. ' document/OnePiece_Regles_completes_fr_FR.md     # la seule entrée 7.1.3
grep -nE '^7\.1\.3\.' document/OnePiece_Regles_completes_fr_FR.md      # 7.1.3 et ses sous-règles
grep -nE '^## 7\. ' document/OnePiece_Regles_completes_fr_FR.md        # un chapitre
```

**Un numéro est le préfixe d'un autre, et le point est un joker de regex.** Le motif s'ancre (`^`), échappe chaque
point et finit par **le point et une espace** pour ne rendre qu'une entrée. Mesuré : `^2.1.` rend 27 lignes (dont
`2.10` → `2.17` et leurs enfants), `^2\.1\.` en rend 5 (`2.1` et ses sous-règles), `^2\.1\. ` en rend 1. Le même joker
fait lire à `^7.1.3. ` la forme à tirets du PDF.

### 2. L'index — `document/RULES_INDEX.md`

**Généré, jamais édité à la main** (`make rules-index GAME=onepiece`). Il donne le **numéro** quand on ne connaît que
le mot : les onze chapitres et leurs comptes, les intitulés de profondeur 2 et 3 par chapitre, la table des
**24 mots-clefs** du chapitre 10 (forme imprimée → numéro), les **cinq numéros que le PDF imprime hors forme** et les
renvois d'un chapitre vers un autre. Il ne porte aucun numéro de ligne. Puis le `grep` de l'accès 1.

### 3. `Read` d'un CHAPITRE — `document/sections/`

Onze fichiers, un par chapitre, **copie mot pour mot** précédée d'un bandeau : le `grep` de l'accès 1 y est aussi
juste que sur le document, qui reste la seule source. Il sert quand on connaît le chapitre sans le numéro.

| | ≈ tokens |
|---|---|
| le document entier | **16 662** |
| un chapitre, en médiane (`01-presentation-du-jeu.md`) | 1 493 |
| le plus gros (`08-activer-et-resoudre-des-effets.md`) | 3 814 |
| le plus petit (`09-traitement-des-regles.md`) | 402 |

Ne jamais éditer un fichier de `sections/` ni l'index : `make rules-index GAME=onepiece` les réécrit, `make rules-check`
refuse un fichier périmé, manquant ou en trop. Mesure : octets / 4
([fiche 2.4](../../../docs/tasks/one-piece/E0-reglement/2.4-split-rulebook-un-fichier-par-chapitre.md#mesures)).

## L'outillage de CE règlement

**Les outils de Riftbound et de Cyberpunk ne s'appliquent pas ici**, et c'est une règle
([ADR 0064](../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)) : ni leurs index, ni leur
recensement des citations, ni leur `diff`. L'outillage de ce jeu vit dans `tools/rules/onepiece/` — la conversion du
PDF (`convert-rulebook.py`), l'index, le découpage — et n'importe rien d'un autre plugin.

```bash
make rules-index GAME=onepiece     # reconvertit le PDF, puis régénère l'index et les 11 chapitres
make rules-check GAME=onepiece     # les quatre gardes : conversion, index, chapitres, tests
make rules-check                   # tous les plugins — la garde d'avant-merge

php bin/console onepiece:rules:import --dry-run    # 485 entrées (11 chapitres, 474 règles), 48 renvois
```

Les deux cibles `make` tournent sur l'**hôte** (Python 3 standard). **Rejouer la conversion demande `pdftotext`**
(poppler) : sans lui, la recette le dit et vérifie quand même l'index et les chapitres. Le parseur et l'extracteur de
renvois de ce document sont dans `Service/RuleImport/`.

## La FAQ officielle

- **La source** : <https://en.onepiece-cardgame.com/rules/faq/>, les réponses officielles de Bandai aux questions sur
  les cartes et les règles ; beaucoup de réponses à un doute sur une carte viennent de là.
- **Elle est gitignorée** (`Resources/Knowledge/Faq/`), donc **vide sur un poste neuf ou un worktree neuf** : vide ou
  ancienne, lancer `make onepiece-faq-fetch` (réseau, environ une minute, ne recharge que ce qui manque ou a changé de
  révision).
- **Chercher** : `make onepiece-faq ARGS="--card=OP06-009"`, ou `--search="…"`, `--category="…"`.
- **Avant de poser à Raulnet une question de sens sur une carte ou une règle, chercher la carte dans la FAQ et citer la
  réponse de Bandai** : une réponse de la FAQ prime sur une lecture de mémoire.
- Le reste — le format, la mise à jour, ce que le découpage ne sait pas : [`document/faq/README.md`](document/faq/README.md).

## Limites connues

- Les renvois du texte (« voir 6.5.6. ») sont des liens dans `/rules`.
- Le fil d'Ariane d'une entrée-intitulé sans titre (`1.2`, « Fin de la partie ») n'y montre que son numéro (⚖️ E0-9,
  ouvert — [README de E0](../../../docs/tasks/one-piece/E0-reglement/README.md)).
- Le règlement de tournoi n'est pas intégré.
