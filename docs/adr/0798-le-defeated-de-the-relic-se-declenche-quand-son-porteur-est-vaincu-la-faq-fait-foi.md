# ADR 0798 — Le {Defeated} de The Relic se déclenche quand son porteur est vaincu : la FAQ fait foi

**Date** : 2026-12-13
**Statut** : acceptée
**Décideur** : Raulnet (question reposée le 2026-12-13) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/2.23.7-le-defeated-d-un-gear-se-lit-sur-son-porteur-vaincu.md`

## Contexte

L'ADR 0763 avait été pris sur une question posée sans la FAQ. L'agent de la fiche 2.23.7 a trouvé la FAQ Q265 et les règles 4.11.3 et 4.11.3.1, qui disent l'inverse.

## Décision

Le `{Defeated}` imprimé sur un Gear se lit sur son porteur : il se déclenche quand le porteur est vaincu, et pas quand un effet vainc le Gear lui-même.

## Conséquences

- Remplace l'ADR 0763.
- Le moteur de `main` exécute déjà cette lecture : la correction écrite par la fiche 2.23.7 n'est pas fusionnée, la fiche livre les tests qui tiennent la lecture de la FAQ.

## Corps

La question posée par Fable :

> « Doute 17 à reprendre — The Relic. Je t'ai posé la question sans chercher dans la FAQ, ce que ta règle demande (ADR 0562). L'agent l'a trouvée. FAQ Q265 : « When you resolve the {Defeated} effect to bottom-deck the equipped Unit or Legend, will the Gear that moved with it to the trash also be bottom-decked? — No. » La FAQ décrit donc le {Defeated} de The Relic qui se résout quand le PORTEUR est vaincu, le Gear parti au trash avec lui. Règle 4.11.3 : « The bottom textbox contains effects inherited by the Unit or Legend the Gear is equipped to. Read the bottom textbox as if it's printed on that Unit or Legend. » Règle 4.11.3.1 : « Effects described in a Gear card's bottom textbox apply only to the Unit or Legend the Gear is equipped to, not the Gear itself. » Tu avais répondu « seulement si le Gear est visé » ; l'agent l'a codé (non fusionné). Que fait-on ? »

La réponse de Raulnet :

> « La FAQ fait foi : porteur vaincu »

## Origine

Conversation du 2026-12-13, sans texte antérieur à recopier.
