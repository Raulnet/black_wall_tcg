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

| Task | Titre | Vague |
|---|---|---|
| [0.1](0.1-la-recolte-anglaise-complete.md) | La récolte anglaise complète | V0 |
| [0.2](0.2-le-recensement-des-formes-du-texte-anglais.md) | Le recensement des formes du texte anglais | V0 |
| [1.1](1.1-le-corpus-porte-la-face-anglaise-de-chaque-carte.md) | Le corpus porte la face anglaise de chaque carte | V1 |
| [1.2](1.2-cardast-schema-json.md) | `CardAst.schema.json` | V1 |
| [1.3](1.3-les-dictionnaires-fermes-du-compilateur.md) | Les dictionnaires fermés du compilateur | V1 |
| [1.3.1](1.3.1-les-dictionnaires-apres-le-schema-et-le-lexique.md) | Les dictionnaires après le schéma et le lexique | V1 |
| [1.4](1.4-le-lexique-anglais.md) | Le lexique anglais | V1 |
| [1.4.1](1.4.1-le-lexique-apres-le-lexeur-le-segmenteur-et-les-selecteurs.md) | Le lexique après le lexeur, le segmenteur et les sélecteurs | V1 |
| [1.4.2](1.4.2-le-lexique-apres-le-parseur-d-instructions.md) | Le lexique après le parseur d'instructions | V1 |
| [2.1](2.1-onepiecetextlexer.md) | `OnePieceTextLexer` | V2 |
| [2.2](2.2-onepieceeffectsegmenter.md) | `OnePieceEffectSegmenter` | V2 |
| [2.3](2.3-onepieceselectorparser.md) | `OnePieceSelectorParser` | V2 |
| [2.3.1](2.3.1-le-parseur-de-selecteurs-apres-le-parseur-d-instructions.md) | Le parseur de sélecteurs après le parseur d'instructions | V2 |
| [2.4](2.4-onepieceinstructionparser.md) | `OnePieceInstructionParser` | V2 |
| [2.5](2.5-onepiececostparser.md) | `OnePieceCostParser` | V2 |
| [3.1](3.1-onepieceastassembler.md) | `OnePieceAstAssembler` | V3 |
| [3.2](3.2-onepieceastvalidator.md) | `OnePieceAstValidator` | V3 |
| [4.1](4.1-onepiece-ast-generate.md) | `onepiece:ast:generate` | V4 |
| [4.2](4.2-les-trois-rapports-du-compilateur.md) | Les trois rapports du compilateur | V4 |
| [4.3](4.3-le-fichier-de-couverture-suivi.md) | Le fichier de couverture suivi | V4 |
| [5.1](5.1-op-01-le-set-temoin.md) | `OP-01`, le Set témoin | V5 |
| [5.2](5.2-onepiece-index-build.md) | `onepiece:index:build` | V5 |
| [5.3](5.3-la-documentation-du-pipeline.md) | La documentation du pipeline | V5 |

**Ordre de lancement** : 0.1 ; puis 0.2 ‖ 1.1 ; puis 1.3 ; 1.2 ‖ 1.4 ; 1.3.1 ‖ 3.2 ; 2.1 ; 2.2 ‖ 2.3 ; 2.4 ‖ 2.5 ; 3.1 ‖ 3.2 ; 4.1 ;
4.2 ; 4.3 ; 5.1 ; les tasks de Set ; 5.2 ; 5.3.

## Vagues

- **V0** questions ouvertes et décisions — 0.1, 0.2 ; les ⚖️ sont tranchés par les ADR 0206 et 0207
- **V1** contrats — 1.1, 1.2, 1.3, 1.3.1, 1.4, 1.4.1, 1.4.2
- **V2** services logiques — 2.1, 2.2, 2.3, 2.3.1, 2.4, 2.5
- **V3** services métier — 3.1, 3.2
- **V4** exposants — 4.1, 4.2, 4.3
- **V5** consommateurs — 5.1, 5.2, 5.3

## ⚖️ à trancher au cadrage de l'étape

**E4-1** et **E4-2** tranchés par Raulnet ([ADR 0206](../../../adr/0206-le-compilateur-one-piece-lit-le-texte-anglais-le-francais-est-un-plus.md)) : l'anglais est la langue de référence, le français un plus ; une
carte se compile une fois, par numéro. **E4-3** à **E4-9** pris le 2026-11-16 sur les recommandations de
[`CADRAGE.md`](CADRAGE.md) ([ADR 0207](../../../adr/0207-e4-one-piece-s-ouvre-le-compilateur-du-texte-anglais-palier-a.md)) : artefacts générés, couverture suivie ; `OP-01` Set témoin puis un Set par
task ; parenthèses écartées et comptées ; noms et types résolus contre le corpus ; vocabulaire relevé avant d'être
écrit ; tests d'or par Set et index des effets ; fermeture en deux temps.

## Hors périmètre

L'exécution des effets (E5) ; la seconde vague de KPI de deck ; le lexique français (palier B) ; les FAQ et les
errata hors du texte imprimé ; les cartes DON!! ; toute traduction ; toute classe de `Plugin/Riftbound/Ast/`.
