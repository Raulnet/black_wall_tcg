# ADR 0364 — Le moteur One Piece sort du Draft par les contrats du Core, un snapshot par fait ; E6 s'ouvre, une task par action

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : Raulnet, en conversation (quatre réponses) — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/README.md`

## Contexte

Le moteur One Piece est en Draft (ADR 0250) : en mémoire, sans table ni route. La fiche E5/5.1 a posé neuf ⚖️ de sortie
du Draft, sans en prendre aucun. Le 2026-11-23, Raulnet demande la création d'une partie (sélection des joueurs et des
decks), le démarrage du plateau, puis les actions et leurs animations une par une, en disant pour chacune ce que le
snapshot porte. Quatre questions lui ont été posées.

## Décision

1. **Ce qu'une partie persiste** (⚖️ 1 de la fiche E5/5.1) : **un snapshot par fait**, comme Riftbound — une ligne
   `game_snapshots` par action acceptée, l'état complet à chaque fois.
2. **Les routes** (⚖️ 3) : les routes génériques du Core (`POST /api/sessions`, `/state`, `/action`, `/advance`). One
   Piece implémente les trois contrats de siège (`GameSessionSetupInterface`, `GameSessionLifecycleInterface`,
   `GameSessionPlayInterface` — ⚖️ 4, pour ces trois-là).
3. **Les sièges de la première version** : un humain contre un siège CPU. CPU contre CPU reste en ligne de commande.
4. **Le découpage du plateau** : E6 s'ouvre, **une task par action**, dans l'ordre d'une partie. Chaque task dit ce que
   le snapshot porte pour son action, ce que la projection sert au siège et quelle animation du kit la montre ; Raulnet
   valide chaque task avant la suivante.

## Conséquences

- Les ⚖️ 2 (le tampon de paiement), 5 (la version d'état), 6 (le comportement par défaut), 7 (`#[Draft]` et son garde)
  et 8 (le registre dans `rules-check`) ne sont pas pris ici : chacun se pose à la task qui en a besoin. Le ⚖️ 9 n'a plus
  d'objet, toutes les questions de règle ayant leur réponse.
- Les contrats de siège sont du code de moteur : leurs tasks s'insèrent en E5 (`1.4`, `4.3` et suivantes), dont ils sont
  le critère de sortie ; E6 porte l'écran.
- Le design Ink Panel entre dans le dépôt par E6 (ADR 0184).

## Corps

Le moteur One Piece sort du Draft par les trois contrats de siège du Core et écrit un snapshot par fait ; le plateau
(E6) s'ouvre en humain contre CPU, une task par action, chacune disant ce que le snapshot porte.

## Origine

Réponses de Raulnet du 2026-11-23 aux quatre questions « Snapshot », « Routes », « Sièges », « Découpage ».
