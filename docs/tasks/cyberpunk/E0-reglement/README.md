# Cyberpunk — E0 : Règlement

**Chantier :** cyberpunk · **Étape :** E0 · **Source :** demande de Raulnet du 2026-12-03, en conversation ([ADR 0513](../../../adr/0513-le-reglement-cyberpunk-recoit-son-parseur-et-revient-en-base.md))

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> le règlement officiel de Cyberpunk TCG est chargé en base par `cyberpunk:rules:import` (câblé dans `make db`), une ligne par numéro, et se consulte par `/rules` et par l'API comme celui de Riftbound et de One Piece.

*Écrit par Fable sur la demande de Raulnet : ce chantier n'a pas de roadmap.*

## Critère de sortie

> `cyberpunk:rules:import --dry-run` ne laisse aucune ligne du document non classée sans la nommer ; `make db` charge le règlement ; `/rules` l'affiche et `GET /api/rules/cyberpunk_tcg/{numéro}` rend une règle.

## Tasks

| Task | Titre | Vague |
|---|---|---|
| [1.1](1.1-le-reglement-revision-nov-17-2026-remplace-celui-du-sep-1.md) | Le règlement, révision « NOV 17, 2026 », remplace celui du « SEP 1 » | V1 |
| [1.2](1.2-la-faq-officielle-convertie-et-indexee-par-carte.md) | La FAQ officielle, convertie et indexée par carte | V1 |
| [2.1](2.1-cyberpunkrulebookparser.md) | `CyberpunkRulebookParser` | V2 |
| [2.2](2.2-cyberpunkrulereferenceextractor.md) | `CyberpunkRuleReferenceExtractor` | V2 |
| [3.1](3.1-game-rules-porte-le-titre-de-sommaire-d-une-regle.md) | `game_rules` porte le titre de sommaire d'une règle | V3 |
| [3.2](3.2-chercher-par-titre-de-sommaire-demande-le-chapitre.md) | Chercher par titre de sommaire demande le chapitre | V3 |
| [4.1](4.1-cyberpunk-rules-import-rebranche-dans-make-db.md) | `cyberpunk:rules:import` rebranché dans `make db` | V4 |

## Vagues

- **V0** questions ouvertes et décisions — rien de cadré (les questions vivent dans la fiche 2.1)
- **V1** contrats — 1.1 (le document lui-même), 1.2 (la FAQ officielle, ADR 0552) ; `RulebookParserInterface` et `RuleReferenceExtractorInterface` existent au Core
- **V2** logique — 2.1, 2.2
- **V3** métier — 3.2 (ADR 0542) ; 3.1 (le titre de sommaire en base, ADR 0531)
- **V4** exposants — 4.1
- **V5** consommateurs — rien de cadré

## ⚖️ à trancher au cadrage de l'étape

Trois, posées dans la fiche [2.1](2.1-cyberpunkrulebookparser.md#questions) : ce qu'est un chapitre en base, le sort des sous-titres sans numéro, la forme de la révision.

## Hors périmètre

- L'index et le découpage du document (`tools/rules/cyberpunk/`, déjà livrés), la correction du document lui-même, un diff de révisions, toute règle implémentée.
