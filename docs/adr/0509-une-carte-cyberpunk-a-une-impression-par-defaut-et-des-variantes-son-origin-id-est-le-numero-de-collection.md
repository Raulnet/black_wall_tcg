# ADR 0509 — Une carte Cyberpunk a une impression par défaut et des variantes ; son `originId` est le numéro de collection, pas l'identifiant d'impression

**Date** : 2026-12-02
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E1-corpus/1.2-l-impression-par-defaut-ses-variantes-et-la-fiche-detail.md`

## Contexte

La cyberpunk E1/1.1 importe une ligne `card` par impression et écrit dans `Card::$originId` l'identifiant de l'impression (`printings[].id`, un UUID) ; le numéro de collection vit dans `card_cyberpunk.collector_number`. La fiche détail d'une carte Cyberpunk tombe sur le gabarit par défaut et ne montre aucune caractéristique.

## Décision

Raulnet, le 2026-12-02, après avoir ouvert les cartes importées : « Il faut des modif sur l'import des carte cyberpunk, la fiche details n'est pas du tout remply, en 1, il y a une confusion entre le printing_id et le print_number > collector_number. Le endpoint API retour une collection de cartes avec en premier la carte par default avec un printing_id qui correspond à l'image à afficher sont print_number (l'originId) et les carateristique de la carte cost power, ram, etc..  puis une liste de variante dans printings qui contient l'id (printing_id), le collector_number (originId) et les iamge pour chaque variantes ».

## Conséquences

- Le modèle de la source est : une carte, avec son impression par défaut (`printing_id`, son image, son `print_number`) et ses caractéristiques (coût, puissance, RAM, …), puis ses variantes dans `printings` (`id`, `collector_number`, image).
- `originId` d'une ligne est son numéro de collection : `print_number` pour l'impression par défaut, `collector_number` pour une variante. L'identifiant d'impression est une donnée à part, qui nomme l'image.
- La fiche détail d'une carte Cyberpunk montre ses caractéristiques.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-02, sans texte antérieur à recopier.
