# One Piece — E4 : Compilateur

**Chantier :** one-piece · **Étape :** E4 · **Source :** [`ROADMAP.md`](../ROADMAP.md#etapes) § E4, [ADR 0207](../../../adr/0207-e4-one-piece-s-ouvre-le-compilateur-du-texte-anglais-palier-a.md), [ADR 0206](../../../adr/0206-le-compilateur-one-piece-lit-le-texte-anglais-le-francais-est-un-plus.md)

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> le texte de règle de chaque carte est compilé hors ligne, de façon déterministe, en connaissance structurée validée par un schéma versionné — le pendant du `CardAst` de Riftbound, écrit pour ce jeu.

*Recopié mot pour mot de la roadmap du chantier.*

## Critère de sortie

> `onepiece:ast:generate` couvre le corpus ; les trois rapports (non résolu, non parsé, écarts) existent et leur compte est publié **par Set** ; aucun LLM, aucun texte interprété à l'exécution.

*Recopié mot pour mot de la roadmap du chantier.*

## Tasks

Vingt-trois tasks, dont dix-neuf cadrées par Fable le 2026-11-16 et quatre insérées le même jour — la `1.3.1` après les livraisons des 1.2, 1.3 et 1.4, la `1.4.1` après celles des 2.1, 2.2 et 2.3, la `1.4.2` et la `2.3.1` après celle de la 2.4 —, ([ADR 0207](../../../adr/0207-e4-one-piece-s-ouvre-le-compilateur-du-texte-anglais-palier-a.md)) : le **palier A** de [`CADRAGE.md`](CADRAGE.md) — compiler le
texte **anglais** de chaque **numéro** de carte ([ADR 0206](../../../adr/0206-le-compilateur-one-piece-lit-le-texte-anglais-le-francais-est-un-plus.md)). Les tasks de Set s'insèrent après le Set témoin
(`5.1.1`, `5.1.2`…), une par Set, dans l'ordre du sélecteur ; leur nombre n'est pas promis.

**Dix tasks insérées le 2026-11-16, les vingt-trois premières livrées** ([ADR 0214](../../../adr/0214-le-schema-cardast-one-piece-monte-en-1-2-une-seule-montee-dix-familles.md),
[`CADRAGE-SCHEMA-1.2.md`](CADRAGE-SCHEMA-1.2.md)) : la montée du schéma en 1.2 (`1.2.1`, `1.4.3`, `2.3.2`, `2.4.1`,
`2.4.2`, `3.1.1`), le **registre par carte** (`4.3.1`, [ADR 0215](../../../adr/0215-chaque-carte-one-piece-a-une-ligne-dans-un-registre-suivi-traitee-partielle-ou-non.md)), les gardes qui recompilent (`4.3.2`),
`OP-01` rejoué (`5.1.0`) et le premier Set suivant (`5.1.1`, `OP-02`).

**Une onzième le même jour** ([ADR 0221](../../../adr/0221-une-forme-longue-qui-dit-la-meme-chose-qu-un-mot-clef-one-piece-se-compile-en-ce-mot-clef.md)) : la `2.4.3`, les conditions de l'attaque et les formes longues d'un mot-clef.

| Task | Titre | Vague |
|---|---|---|
| [0.1](0.1-la-recolte-anglaise-complete.md) | La récolte anglaise complète | V0 |
| [0.2](0.2-le-recensement-des-formes-du-texte-anglais.md) | Le recensement des formes du texte anglais | V0 |
| [1.1](1.1-le-corpus-porte-la-face-anglaise-de-chaque-carte.md) | Le corpus porte la face anglaise de chaque carte | V1 |
| [1.2](1.2-cardast-schema-json.md) | `CardAst.schema.json` | V1 |
| [1.2.1](1.2.1-cardast-schema-json-1-2.md) | `CardAst.schema.json` 1.2 | V1 |
| [1.3](1.3-les-dictionnaires-fermes-du-compilateur.md) | Les dictionnaires fermés du compilateur | V1 |
| [1.3.1](1.3.1-les-dictionnaires-apres-le-schema-et-le-lexique.md) | Les dictionnaires après le schéma et le lexique | V1 |
| [1.4](1.4-le-lexique-anglais.md) | Le lexique anglais | V1 |
| [1.4.1](1.4.1-le-lexique-apres-le-lexeur-le-segmenteur-et-les-selecteurs.md) | Le lexique après le lexeur, le segmenteur et les sélecteurs | V1 |
| [1.4.2](1.4.2-le-lexique-apres-le-parseur-d-instructions.md) | Le lexique après le parseur d'instructions | V1 |
| [1.4.3](1.4.3-le-lexique-apres-le-schema-1-2.md) | Le lexique après le schéma 1.2 | V1 |
| [2.1](2.1-onepiecetextlexer.md) | `OnePieceTextLexer` | V2 |
| [2.2](2.2-onepieceeffectsegmenter.md) | `OnePieceEffectSegmenter` | V2 |
| [2.3](2.3-onepieceselectorparser.md) | `OnePieceSelectorParser` | V2 |
| [2.3.1](2.3.1-le-parseur-de-selecteurs-apres-le-parseur-d-instructions.md) | Le parseur de sélecteurs après le parseur d'instructions | V2 |
| [2.3.2](2.3.2-le-parseur-de-selecteurs-sur-le-schema-1-2.md) | Le parseur de sélecteurs sur le schéma 1.2 | V2 |
| [2.4](2.4-onepieceinstructionparser.md) | `OnePieceInstructionParser` | V2 |
| [2.4.1](2.4.1-le-parseur-d-instructions-l-acteur-la-cause-la-zone.md) | Le parseur d'instructions : l'acteur, la cause, la zone objet | V2 |
| [2.4.2](2.4.2-le-parseur-d-instructions-l-alternative-et-les-valeurs-calculees.md) | Le parseur d'instructions : l'alternative et les valeurs calculées | V2 |
| [2.4.3](2.4.3-les-conditions-de-l-attaque-et-les-formes-longues-d-un-mot-clef.md) | Les conditions de l'attaque et les formes longues d'un mot-clef | V2 |
| [2.5](2.5-onepiececostparser.md) | `OnePieceCostParser` | V2 |
| [3.1](3.1-onepieceastassembler.md) | `OnePieceAstAssembler` | V3 |
| [3.1.1](3.1.1-l-assembleur-et-les-rapports-sur-le-schema-1-2.md) | L'assembleur et les rapports sur le schéma 1.2 | V3 |
| [3.2](3.2-onepieceastvalidator.md) | `OnePieceAstValidator` | V3 |
| [4.1](4.1-onepiece-ast-generate.md) | `onepiece:ast:generate` | V4 |
| [4.2](4.2-les-trois-rapports-du-compilateur.md) | Les trois rapports du compilateur | V4 |
| [4.3](4.3-le-fichier-de-couverture-suivi.md) | Le fichier de couverture suivi | V4 |
| [4.3.1](4.3.1-le-registre-par-carte.md) | Le registre par carte | V4 |
| [4.3.2](4.3.2-les-gardes-de-couverture-recompilent.md) | Les gardes de couverture recompilent | V4 |
| [5.1](5.1-op-01-le-set-temoin.md) | `OP-01`, le Set témoin | V5 |
| [5.1.0](5.1.0-op-01-rejoue-sur-le-schema-1-2.md) | `OP-01` rejoué sur le schéma 1.2 | V5 |
| [5.1.1](5.1.1-op-02.md) | `OP-02` | V5 |
| [5.1.2](5.1.2-les-cartes-des-quatre-decks.md) | Les cartes des quatre decks | V5 |
| [5.1.3](5.1.3-la-montee-1-7-et-les-dernieres-cartes-des-decks.md) | La montée 1.7 et les dernières cartes des decks | V5 |
| [5.1.4](5.1.4-les-quatre-dernieres-cartes-des-decks.md) | Les quatre dernières cartes des decks | V5 |
| [5.1.5](5.1.5-la-montee-1-8.md) | La montée 1.8 | V5 |
| [5.1.6](5.1.6-op-03.md) | `OP-03` | V5 |
| [5.1.7](5.1.7-op-04.md) | `OP-04` | V5 |
| [5.1.8](5.1.8-op-05.md) | `OP-05` | V5 |
| [5.1.9](5.1.9-op-06.md) | `OP-06` | V5 |
| [5.1.10](5.1.10-op-07.md) | `OP-07` | V5 |
| [5.1.11](5.1.11-op-08.md) | `OP-08` | V5 |
| [5.1.12](5.1.12-op-09.md) | `OP-09` | V5 |
| [5.1.13](5.1.13-op-10.md) | `OP-10` | V5 |
| [5.1.14](5.1.14-op-11.md) | `OP-11` | V5 |
| [5.1.15](5.1.15-op-12.md) | `OP-12` | V5 |
| [5.1.16](5.1.16-op-13.md) | `OP-13` | V5 |
| [5.1.17](5.1.17-op14-eb04.md) | `OP14-EB04` | V5 |
| [5.1.18](5.1.18-op15-eb04.md) | `OP15-EB04` | V5 |
| [5.1.19](5.1.19-op-16.md) | `OP-16` | V5 |
| [5.1.20](5.1.20-op-17.md) | `OP-17` | V5 |
| [5.1.21](5.1.21-op-18.md) | `OP-18` | V5 |
| [5.1.22](5.1.22-les-extensions-les-decks-de-demarrage-et-les-promos.md) | Les extensions, les decks de démarrage et les promos | V5 |
| [5.1.23](5.1.23-une-precision-imprimee-une-fois.md) | Une précision imprimée une fois | V5 |
| [5.1.24](5.1.24-la-montee-1-9-la-selection-les-valeurs-et-les-comptes.md) | La montée 1.9 : la sélection, les valeurs et les comptes | V5 |
| [5.1.25](5.1.25-la-montee-1-9-les-evenements-et-les-conditions.md) | La montée 1.9 : les événements et les conditions | V5 |
| [5.1.26](5.1.26-la-montee-1-9-les-instructions-et-les-remplacements.md) | La montée 1.9 : les instructions et les remplacements | V5 |
| [5.1.26.1](5.1.26.1-la-montee-1-9-les-sept-familles-restantes.md) | La montée 1.9 : les sept familles restantes | V5 |
| [5.1.27](5.1.27-les-formes-lisibles-sans-montee.md) | Les formes lisibles sans montée | V5 |
| [5.1.28](5.1.28-les-reponses-du-22-novembre.md) | Les réponses du 22 novembre : Zoro, Brook, la main posée au deck | V5 |
| [5.1.29](5.1.29-les-cartes-entrees-le-22-novembre.md) | Les cartes entrées le 22 novembre : zéro reste sans nom | V5 |
| [5.1.30](5.1.30-les-cartes-que-l-ast-retient-au-moteur.md) | Les cartes que l'AST retient au moteur | V5 |
| [5.1.31](5.1.31-la-montee-1-10.md) | La montée 1.10 | V5 |
| [5.2](5.2-onepiece-index-build.md) | `onepiece:index:build` | V5 |
| [5.3](5.3-la-documentation-du-pipeline.md) | La documentation du pipeline | V5 |
| [5.4](5.4-la-faq-officielle.md) | La FAQ officielle | V5 |

**Ordre de lancement** : 0.1 ; puis 0.2 ‖ 1.1 ; puis 1.3 ; 1.2 ‖ 1.4 ; 1.3.1 ‖ 3.2 ; 2.1 ; 2.2 ‖ 2.3 ; 2.4 ‖ 2.5 ; 3.1 ‖ 3.2 ; 4.1 ;
4.2 ; 4.3 ; 5.1 ; les tasks de Set ; 5.2 ; 5.3.
Puis : 1.2.1 ‖ 4.3.1 ; 1.4.3 ; 2.3.2 ‖ 2.4.1 ; 2.4.2 ; 3.1.1 ; 4.3.2 ; 2.4.3 ; 5.1.0 ; 5.1.1 et les Sets suivants.

## Vagues

- **V0** questions ouvertes et décisions — 0.1, 0.2 ; les ⚖️ sont tranchés par les ADR 0206 et 0207
- **V1** contrats — 1.1, 1.2, 1.2.1, 1.3, 1.3.1, 1.4, 1.4.1, 1.4.2, 1.4.3
- **V2** services logiques — 2.1, 2.2, 2.3, 2.3.1, 2.3.2, 2.4, 2.4.1, 2.4.2, 2.4.3, 2.5
- **V3** services métier — 3.1, 3.1.1, 3.2
- **V4** exposants — 4.1, 4.2, 4.3, 4.3.1, 4.3.2
- **V5** consommateurs — 5.1, 5.1.0, 5.1.1, 5.1.2, 5.1.3, 5.1.4, 5.1.5, 5.1.6, 5.1.7, 5.1.8, 5.1.9, 5.1.10, 5.1.11, 5.1.12, 5.1.13, 5.1.14, 5.1.15, 5.1.16, 5.1.17, 5.1.18, 5.1.19, 5.1.20, 5.1.21, 5.1.22, 5.1.23, 5.1.24, 5.1.25, 5.1.26, 5.1.26.1, 5.1.27, 5.1.28, 5.1.29, 5.1.30, 5.1.31, 5.2, 5.3, 5.4

## ⚖️ à trancher au cadrage de l'étape

**E4-1** et **E4-2** tranchés par Raulnet ([ADR 0206](../../../adr/0206-le-compilateur-one-piece-lit-le-texte-anglais-le-francais-est-un-plus.md)) : l'anglais est la langue de référence, le français un plus ; une
carte se compile une fois, par numéro. **E4-3** à **E4-9** pris le 2026-11-16 sur les recommandations de
[`CADRAGE.md`](CADRAGE.md) ([ADR 0207](../../../adr/0207-e4-one-piece-s-ouvre-le-compilateur-du-texte-anglais-palier-a.md)) : artefacts générés, couverture suivie ; `OP-01` Set témoin puis un Set par
task ; parenthèses écartées et comptées ; noms et types résolus contre le corpus ; vocabulaire relevé avant d'être
écrit ; tests d'or par Set et index des effets ; fermeture en deux temps.
**E4-10** à **E4-19** pris le 2026-11-16 sur les recommandations de [`CADRAGE-SCHEMA-1.2.md`](CADRAGE-SCHEMA-1.2.md#a-trancher) ([ADR 0214](../../../adr/0214-le-schema-cardast-one-piece-monte-en-1-2-une-seule-montee-dix-familles.md)).

## Hors périmètre

L'exécution des effets (E5) ; la seconde vague de KPI de deck ; le lexique français (palier B) ; les FAQ et les
errata hors du texte imprimé ; les cartes DON!! ; toute traduction ; toute classe de `Plugin/Riftbound/Ast/`.
