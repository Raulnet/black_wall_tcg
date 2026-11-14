# One Piece — E2 : Construction de deck

**Chantier :** one-piece · **Étape :** E2 · **Source :** [`ROADMAP.md`](../ROADMAP.md#etapes) § E2, [ADR 0178](../../../adr/0178-le-chantier-one-piece-est-ouvert-en-parallele-de-la-phase-3-borne-a-e0-e2.md)

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> un deck de One Piece Card Game se construit à l'écran ou s'importe d'une liste, et le plugin dit s'il est légal selon les règles de construction du jeu et la légalité du format.

*Recopié mot pour mot de la roadmap du chantier.*

## Critère de sortie

> `DeckLegalityInterface` est implémentée par le plugin et chaque refus cite la règle qui le fonde ; un deck se compose depuis le navigateur de cartes avec les sections du jeu ; une liste s'importe par commande, de façon idempotente.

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

Aucun ⚖️ de chantier ne tombe ici ; le format de liste et sa source se tranchent au cadrage de l'étape. Raulnet a
ouvert cette étape « si possible » : son cadrage commence par dire ce que E1 a rendu possible.

## Hors périmètre

Toute mesure du deck (E3, non ouverte) ; les chaînes d'un deck.
