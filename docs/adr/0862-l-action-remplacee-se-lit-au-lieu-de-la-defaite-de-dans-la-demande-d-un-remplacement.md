# ADR 0862 — L'action remplacée se lit « Au lieu de la défaite de … » dans la demande d'un remplacement

**Date** : 2026-12-16
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-16, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E9-plateau/5.39-les-remplacements.md`

## Contexte

La fiche E9/5.39 montre la demande d'un remplacement facultatif (Jackie Welles: Mama's Favorite, « you may pay 1 €$ …
instead », règle 10.26). Sous le titre servi « Appliquer l'effet ? » ([ADR 0856](0856-la-modale-de-l-effet-facultatif-prend-le-libelle-servi-pour-titre.md)),
l'écran écrit l'action remplacée, « Au lieu de la défaite de Meredith Stout … », puis les entrées « Appliquer · 1 €$ »
et « Ne pas appliquer ». L'épreuve de design écrit pour le même cas « Payer 1 €$ pour qu'elle soit vaincue à la
place ? ».

## Décision

L'écran garde sa phrase : « Au lieu de la défaite de … », qui nomme la carte dont la défaite est remplacée. Le prix
se lit sur l'entrée « Appliquer · 1 €$ ».

## Conséquences

- Aucun changement de code : c'est ce que la fiche 5.39 a livré.
- La phrase de l'épreuve n'est pas reprise, et le serveur n'a rien de plus à servir pour la composer.

## Corps

Question posée à Raulnet le 2026-12-16 :

> « Fiche 5.39, demande de Jackie Welles: Mama's Favorite (« you may pay 1 €$ … instead », règle 10.26). L'écran écrit
> aujourd'hui, sous le titre servi « Appliquer l'effet ? », l'action remplacée sous la forme « Au lieu de la défaite de
> Meredith Stout … », puis les entrées « Appliquer · 1 €$ » et « Ne pas appliquer ». L'épreuve de design écrit pour le
> même cas « Payer 1 €$ pour qu'elle soit vaincue à la place ? ». Quelle phrase l'écran doit-il porter pour l'action
> remplacée ? »

Réponses proposées, sans recommandation : « Au lieu de la défaite de … » (en place) ; la phrase de l'épreuve ; les
deux lignes.

Réponse de Raulnet, mot pour mot :

> « Au lieu de la défaite de … » (en place)

## Origine

Question de forme rapportée par l'agent de la fiche 5.39, posée après sa fusion sur `main`.
