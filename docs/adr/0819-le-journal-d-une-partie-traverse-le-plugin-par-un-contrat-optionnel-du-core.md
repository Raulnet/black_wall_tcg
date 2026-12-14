# ADR 0819 — Le journal d'une partie traverse le plugin par un contrat optionnel du Core

**Date** : 2026-12-14
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-14, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E9-plateau/4.3-le-journal-masque-par-siege.md`

## Contexte

L'ADR 0730 veut un journal masqué par siège. L'agent de la fiche E9/4.3 a livré le service du plugin Cyberpunk qui masque à la lecture, et s'est arrêté devant le Core : `GET /api/sessions/{id}/journal` ne passe par aucun plugin et ne sait pas pour quel siège masquer.

## Décision

Le Core reçoit un contrat optionnel, `GameSessionJournalInterface`, sur le modèle de `GameSessionConcedeInterface` : la route du journal demande au fournisseur du jeu de servir le journal pour le siège de l'utilisateur.

## Conséquences

- Un jeu sans fournisseur sert son journal entier : Riftbound et One Piece ne bougent pas.
- Un compte qui n'est aucun siège lit le journal entier.
- `.agent/plugin.md` reçoit la ligne du contrat et `.agent/routing.md` la phrase de la route, au merge.

## Corps

La question posée par Fable :

> « Journal masqué (E9/4.3) — par où le journal masqué passe-t-il ? Le plugin Cyberpunk sait maintenant servir le journal masqué pour un siège, mais la route `GET /api/sessions/{id}/journal` est au Core, ne passe par aucun plugin et ne sait pas pour quel siège masquer : aujourd'hui tout le monde lit le journal brut. L'agent a voulu ajouter un contrat au Core ; son écriture a été refusée par le garde d'autorisation et il s'est arrêté. Toucher au Core est ta décision. »

La réponse de Raulnet, parmi « Un contrat optionnel du Core », « Une méthode de plus sur le contrat de partie », « Une route du plugin Cyberpunk » :

> « Un contrat optionnel du Core »

## Origine

Conversation du 2026-12-14, sans texte antérieur à recopier.
