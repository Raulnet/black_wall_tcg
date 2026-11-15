# One Piece — E0 : Règlement

**Chantier :** one-piece · **Étape :** E0 · **Source :** [`ROADMAP.md`](../ROADMAP.md#etapes) § E0, [ADR 0178](../../../adr/0178-le-chantier-one-piece-est-ouvert-en-parallele-de-la-phase-3-borne-a-e0-e2.md)

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> le règlement officiel de One Piece Card Game est dans `src/Plugin/OnePieceCardGame/document/`, chargé en base par `onepiece:rules:import` (câblé dans `make db`), indexé par numéro et découpé par chapitre, avec le `CLAUDE.md` du plugin qui dit comment le chercher.

*Recopié mot pour mot de la roadmap du chantier.*

## Critère de sortie

> `make rules-index GAME=onepiece` régénère l'index, `make rules-check` est vert sans `GAME`, `/rules` et `GET /api/rules/one_piece/{numéro}` servent le jeu dans sa langue de référence, la révision déclarée par le document est sur `game.rules_version`, et la table de `CLAUDE.md` racine a sa quatrième ligne.

*Recopié mot pour mot de la roadmap du chantier.*

## Tasks

**Étape fermée le 2026-11-15** : 13 tasks livrées, 4 abandonnées (1.1.2, 3.1, 4.2, 5.1.1), chacune avec sa raison.
Vérification de fermeture jouée sur `main` : suite `core` **449 tests verts** ; `make js-e2e-full` **98 / 99** — le
seul rouge est `session-drag` « les marques retombent », connu et antérieur au chantier ; `make rules-check` vert,
`deck-index-check` compris (34 index identiques). Reste à Raulnet : cocher [`VALIDATION.md`](../VALIDATION.md) dans
le navigateur, et trancher ⚖️ E0-9.

Douze tasks (onze cadrées le 2026-11-14, la 1.1.1 insérée le même jour sur le relevé de la 1.1), cadrées par Fable sur le document déposé par Raulnet
(`.local/one_piece_rule_comprehensive.pdf`, Règles complètes 1.2.1 du 28/08/2026, en français).

| Task | Titre | Vague |
|---|---|---|
| [1.1](1.1-le-reglement-en-markdown-une-entree-par-ligne.md) | Le règlement en markdown, une entrée par ligne | V1 |
| [1.1.1](1.1.1-rules-mk-la-recette-qui-garde-la-conversion.md) | `rules.mk`, la recette qui garde la conversion | V1 |
| [1.1.2](1.1.2-le-reglement-sans-ligne-vide-entre-deux-entrees.md) | Le règlement sans ligne vide entre deux entrées | V1 |
| [1.1.3](1.1.3-les-numeros-du-reglement-s-ecrivent-a-points.md) | Les numéros du règlement s'écrivent à points | V1 |
| [1.2](1.2-la-locale-de-reference-d-un-reglement-est-sur-game.md) | La locale de référence d'un règlement est sur `game` | V1 |
| [1.3](1.3-rulereferenceextractorinterface-la-grammaire-des-renvois-appartient-au-plugin.md) | `RuleReferenceExtractorInterface`, la grammaire des renvois appartient au plugin | V1 |
| [2.1](2.1-onepiecerulebookparser.md) | `OnePieceRulebookParser` | V2 |
| [2.2](2.2-onepiecerulereferenceextractor.md) | `OnePieceRuleReferenceExtractor` | V2 |
| [2.3](2.3-index-rulebook-l-index-par-numero.md) | `index-rulebook.py`, l'index par numéro | V2 |
| [2.4](2.4-split-rulebook-un-fichier-par-chapitre.md) | `split-rulebook.py`, un fichier par chapitre | V2 |
| [3.1](3.1-les-ancetres-d-une-regle-se-lisent-de-son-parent.md) | Les ancêtres d'une règle se lisent de son parent | V3 |
| [4.1](4.1-onepiece-rules-import.md) | `onepiece:rules:import` | V4 |
| [4.2](4.2-rules-mk-la-recette-du-reglement.md) | `rules.mk`, la recette du règlement | V4 |
| [5.1](5.1-rules-et-l-api-servent-la-locale-de-reference-du-jeu.md) | `/rules` et l'API servent la locale de référence du jeu | V5 |
| [5.1.1](5.1.1-un-numero-a-tirets-s-adresse-et-s-affiche.md) | Un numéro à tirets s'adresse et s'affiche | V5 |
| [5.1.2](5.1.2-l-ecran-des-regles-sert-un-reglement-qui-n-est-pas-en-anglais.md) | L'écran des règles sert un règlement qui n'est pas en anglais | V5 |
| [5.2](5.2-le-guide-de-recherche-du-plugin.md) | Le guide de recherche du plugin | V5 |

## Vagues

- **V0** questions ouvertes et décisions — aucune task : l'ADR 0178 ouvre le chantier, les ⚖️ d'étape sont ci-dessous
- **V1** contrats — 1.1, 1.1.1, 1.1.2, 1.1.3, 1.2, 1.3
- **V2** services logiques — 2.1, 2.2, 2.3, 2.4
- **V3** services métier — 3.1 (abandonnée, ADR 0183) : rien à livrer
- **V4** exposants — 4.1 ; 4.2 abandonnée (sans objet : la recette est née en 1.1.1 et fermée par la 2.4)
- **V5** consommateurs — 5.1, 5.1.1 (abandonnée), 5.1.2, 5.2

## ⚖️ à trancher au cadrage de l'étape

Six ⚖️ que le cadrage a fait apparaître, **pris sur leur recommandation** (Raulnet a demandé le cadrage sans les
rouvrir) ; un avis contraire avant le lancement d'une fiche la réécrit.

- **E0-1 — La conversion du PDF.** Un script du plugin (`tools/rules/onepiece/convert-rulebook.py`) sur la sortie de
  `pdftotext -layout`, rejouable, plutôt que le convertisseur en ligne retouché à la main : le document sort de Word,
  son texte est propre, et 480 entrées se vérifient par un compte (1.1).
- **E0-2 — La forme du markdown.** Un chapitre est un titre `## N. Titre` ; toute autre entrée numérotée tient sur
  **une ligne** (`1.2.1.1. texte` — à points depuis l'ADR 0183), sans indentation ; ni sommaire, ni numéro de page (1.1) ; **une ligne vide
  sépare deux entrées**, sans quoi le markdown rendu les fond en un paragraphe (la 1.1.2, qui les retirait, est
  abandonnée — Raulnet, 2026-11-14).
- **E0-3 — La locale de référence.** Une colonne `game.rules_locale`, écrite par l'import comme `rules_version`
  (ADR 0085), lue par `/rules` et l'API à la place de la constante `en_EN` ; un ADR (1.2, 5.1).
- **E0-4 — La grammaire des renvois.** Un contrat Core `RuleReferenceExtractorInterface` ; la classe actuelle
  (`rule N.N`) l'implémente et reste le défaut des trois commandes existantes, sans changement de comportement ; One
  Piece fournit la sienne ; un ADR (1.3, 2.2).
- **E0-5 — Le câblage dans `make db`.** `onepiece:rules:import` entre dans `rules-import-all`, à côté de Magic : le
  plugin n'a pas encore de `game:create` (4.1).
- **E0-9 — Le fil d'Ariane d'une règle sans titre** (relevé de la 5.1.2, **ouvert, à trancher par Raulnet**) : une
  entrée-intitulé de One Piece (`1.2`, « Fin de la partie ») n'y montre que son numéro. La faire retomber sur son
  libellé changerait 449 des 511 pages de règle Riftbound mesurées, dont les ancêtres sans titre sont des phrases
  entières. Recommandation : laisser ainsi (l'intitulé se lit dans le bloc « Contexte » juste dessous) ; l'alternative
  propre est que le parseur One Piece range un intitulé dans `title`, par une marque du document — pas un repli
  d'écran.
- **E0-6 — La révision stockée.** `game.rules_version` reçoit la date que le document déclare, recopiée telle quelle
  (`28/08/2026`, ADR 0085) ; le numéro de version `1.2.1` se lit dans l'index et dans le nom du fichier (2.1, 2.3).

## Hors périmètre

- Le règlement de tournoi, les FAQ et les clarifications par carte.
- Toute seconde langue : la version anglaise entrera comme seconde locale le jour où elle servira.
- `diff`, `impact` et recensement des citations : aucune seconde révision n'existe et rien dans `src/` ne cite encore
  un numéro de ce règlement.
- Toute carte, toute entité de carte, tout mot-clef en dictionnaire (E1).
