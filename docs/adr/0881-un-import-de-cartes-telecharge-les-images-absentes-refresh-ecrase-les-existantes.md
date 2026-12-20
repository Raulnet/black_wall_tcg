# ADR 0881 — Un import de cartes télécharge les images absentes ; `refresh` écrase les existantes

**Date** : 2026-12-20
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : aucune — décision dite hors d'une fiche, après un `make db` qui laissait les cartes Cyberpunk sans image

## Contexte

Sur un poste sans dossier d'images, `make db` importait les cartes Cyberpunk sans une seule image : `cyberpunk:game:create` ne faisait jamais de requête, et chaque jeu portait sa propre convention (`--skip-images` pour Riftbound, `--with-images` et `--force` pour One Piece, `--refresh` seul pour Cyberpunk, qui ne téléchargeait que les absentes).

## Décision

Raulnet, le 2026-12-20 : « Pour les command d'import de cartes, 'tout les jeux), la command importe les iamges si elle n'existe pas, refresh ecrase les image existante. » Puis, sur l'alignement des trois jeux, `make db` compris pour Cyberpunk : « oui, écris l'ADR et aligne les trois jeux », et : « il manque la barde laoding pour l'import des images on ne vois pas la progression ».

## Conséquences

- Une commande d'import de cartes (`{jeu}:game:create`, `{jeu}:cards:import`) télécharge par défaut les images absentes du disque, et ne fait aucune requête quand il n'en manque aucune.
- `--refresh` retélécharge les images déjà présentes et les écrase ; pour Cyberpunk il refait aussi la récolte (ADR 0506).
- Le téléchargement se suit par une barre de progression, un pas par image demandée.
- Lecture de Fable : `--no-images` ne fait aucune requête, et c'est ce que passent les bases de test (`db-test`, `db-e2e`) pour One Piece et Cyberpunk ; `--skip-images` reste l'ancien nom de l'option de Riftbound.
- Lecture de Fable : `--with-images` de `onepiece:game:create` est retirée, et `--force` de `onepiece:cards:import` devient `--refresh`.
- Lecture de Fable : pour Cyberpunk, une image absente redemande les pages de la source — l'URL signée d'une image vit cinq minutes, le cache ne peut pas la donner — sans écrire ni le cache ni le corpus suivi ; `make db` fait donc des requêtes vers le service tiers tant qu'une image manque, et une source qui ne répond pas ne fait pas échouer l'import.
- Lecture de Fable : la miniature d'une image Riftbound écrasée se régénère par `riftbound:cards:thumbnails --force`.
- Raulnet, le même jour, sur l'ordre de l'import Cyberpunk : « importe les cartes d'abord, puis les images, comme One Piece » — les cartes sont en base avant la première requête d'image, et chaque ligne reçoit son image une fois téléchargée.
- Amende ADR 0190 (`onepiece:game:create` sans option télécharge désormais) et ADR 0506 (un `--refresh` écrase aussi les images).

## Corps

*(décision dite en conversation : les citations de la section « Décision » sont le corps.)*

## Origine

Rédigé directement le 2026-12-20, sans texte antérieur à recopier.
