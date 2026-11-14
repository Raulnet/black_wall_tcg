# One Piece — E1 : Corpus et mots-clefs

**Chantier :** one-piece · **Étape :** E1 · **Source :** [`ROADMAP.md`](../ROADMAP.md#etapes) § E1, [ADR 0178](../../../adr/0178-le-chantier-one-piece-est-ouvert-en-parallele-de-la-phase-3-borne-a-e0-e2.md)

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> chaque carte de One Piece Card Game est une ligne `cards` + `cards_one_piece` (CTI), rattachée à son Set, importée de façon idempotente, navigable par `/cards`, et chaque mot-clef qu'elle imprime est déclaré dans un dictionnaire fermé du plugin.

*Recopié mot pour mot de la roadmap du chantier.*

## Critère de sortie

> `make db` importe le corpus ; `/cards?game=one_piece` filtre par les caractéristiques du jeu et par mot-clef ; `getConvertedCost()` répond pour chaque carte ; `onepiece:keywords:discover` ne trouve plus aucun mot-clef imprimé qu'aucun dictionnaire ne déclare ; la légalité se lit par format.

*Recopié mot pour mot de la roadmap du chantier.*

## Tasks

*Aucune task cadrée : l'étape se cadre avec Raulnet au moment de la démarrer.*

## Vagues

- **V0** questions ouvertes et décisions — rien de cadré
- **V1** contrats — rien de cadré
- **V2** services logiques — rien de cadré
- **V3** services métier — rien de cadré
- **V4** exposants — rien de cadré
- **V5** consommateurs — rien de cadré

## ⚖️ à trancher au cadrage de l'étape

Recopiés de la roadmap du chantier, numéros d'origine :

- **OP-5** — la source des cartes : la première task (V0) mesure deux sources sur un Set, l'ADR suit la mesure.
- **OP-6** — la légalité à trois états : `card_legality` évolue au Core, par version + ADR.
- **OP-7** — le recensement de ce que le Core suppose de Riftbound, en tête d'étape.
- **OP-4**, sa condition : si le corpus français est incomplet, la langue de référence bascule avant cette étape.

## Hors périmètre

Toute lecture du texte d'une carte au-delà du lexique (un mot-clef est nommé, son effet n'est pas compilé) ; les
illustrations alternatives comme cartes distinctes ; les prix.
