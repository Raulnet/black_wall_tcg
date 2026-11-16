# ADR 0223 — Le moteur One Piece commence en Draft, sur les decks en place, pendant que l'AST se termine

**Date** : 2026-11-17
**Statut** : acceptée
**Décideur** : Raulnet (en conversation, la montée du schéma `CardAst` livrée, 2 045 cartes traitées sur 2 648 à texte)
**Task** : `docs/tasks/one-piece/ROADMAP.md` (E5, à cadrer)

## Contexte

Fable venait de dire que le plus gros du chantier est après l'AST — le moteur (E5) — et qu'aujourd'hui rien ne lit les
artefacts compilés hormis des rapports : un AST sans lecteur ne montre ses manques qu'au jour où un moteur l'exécute.
Le cadrage de E4 (⚖️ E4-9) fermait le palier A avant toute suite, et l'ADR 0178 (OP-2) faisait attendre le moteur
jusqu'à la fermeture de la phase 3 de Riftbound.

## Décision

Rien n'empêche de commencer le moteur avec les Sets déjà en place et les decks déjà en place, dans un répertoire dédié
avec une annotation de Draft, pendant qu'une autre session termine l'AST.

## Conséquences

- **E5 s'ouvre en parallèle de E4**, sans attendre que chaque Set soit couvert ; l'ADR 0178 est amendé sur ce point
  (OP-2 : « le moteur attend la fermeture de la phase 3 ») et ⚖️ E4-9 sur l'ordre, pas sur la fermeture du palier A.
- **Le périmètre de départ est ce qui existe** : les quatre listes réelles de `Resources/Decks/` — soixante-quatre
  numéros distincts, dont cinquante et un sont traités au registre et treize gardent un reste (mesuré le 2026-11-17).
  Le moteur est le premier lecteur des artefacts : ce qu'il ne peut pas exécuter remonte à l'AST comme un manque nommé.
- **Draft** : un répertoire dédié du plugin, marqué comme tel ; ce qui y vit peut être réécrit ou jeté.
- **Deux sessions** : l'une termine l'AST, l'autre commence le moteur.
- **Lecture de Fable, à confirmer au cadrage de E5** : « Draft » veut dire aucun contrat stable — pas de table, pas de
  route, pas d'écran, rien dans `make db`, aucune version d'état promise — ; le Draft garde les gardes du dépôt (tests,
  `stan`, aucune classe d'un autre plugin, ADR 0064) ; il sort du Draft par un ADR. Les deux sessions ne partagent
  aucun fichier de code : seuls les index générés et le suivi se croisent, et se régénèrent au merge.

## Corps

Raulnet, 2026-11-17 :

> Rien de nous empêche de commencer le moteur avec les set dèjà en place et les deck déjà en place, dans un repertoire
> dédier avec une annotation de Draft, pendant qu'une autre session termine l'ast

## Origine

Dit en conversation ; consigné en ADR seul.
