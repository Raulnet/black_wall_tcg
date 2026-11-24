# ADR 0363 — Le tampon de paiement One Piece d'un humain vit dans une ligne en base, sans historique

**Date** : 2026-11-24
**Statut** : acceptée
**Décideur** : Raulnet, en conversation (« ligne en base pour le tampon ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/4.11-le-tampon-de-paiement-d-un-humain.md`

## Contexte

L'ADR 0224 place le tampon de paiement au serveur, visible des deux joueurs, jamais dans un snapshot ni dans le journal
des faits. Le Draft le tenait en mémoire (`LiveGame::$buffer`). Par les routes, un siège CPU paie en un seul geste dans
la requête ; un siège humain est refusé (`payment_not_served`), parce que rien ne garde son tampon entre deux requêtes.
La fiche 5.1 du moteur avait laissé la question ouverte : mémoire du processus, cache volatil par session, ou ligne
sans historique.

## Décision

Le tampon de paiement d'un siège humain vit dans **une ligne en base, sans historique** : une table du plugin, une ligne
au plus par partie, écrasée à chaque geste, supprimée quand le paiement est effectué ou abandonné.

## Conséquences

- Un rechargement de page, un vidage de cache ou un redémarrage ne font pas disparaître des DON!! engagées.
- La ligne n'est ni un snapshot ni un fait : un geste du tampon n'écrit aucun rang et aucune ligne de journal
  (ADR 0224). Revenir à un rang enregistré perd le tampon, comme avant.
- La table appartient au plugin One Piece ; le Core n'est pas modifié et un autre jeu ne la lit pas (ADR 0064).
- Le siège CPU continue de payer en un geste, sans passer par la ligne.

## Corps

Le tampon de paiement d'un humain vit dans une ligne en base, sans historique.

## Origine

Décision de Raulnet du 2026-11-24, en conversation, sur la question 2 de la fiche E5/5.1 (« le tampon de paiement à la
sortie »), posée au cadrage de « jouer un Personnage ».
