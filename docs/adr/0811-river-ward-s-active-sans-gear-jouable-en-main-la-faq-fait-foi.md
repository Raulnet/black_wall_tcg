# ADR 0811 — River Ward s'active sans Gear jouable en main : la FAQ fait foi

**Date** : 2026-12-13
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-13, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/2.23.12-river-ward-s-active-sans-gear-jouable-en-main.md`

## Contexte

L'agent de la fiche E8/2.23.10 a relevé que le moteur refuse l'activation de River Ward: Detective on the Hunt quand la main n'a aucun Gear jouable, ce qui a rendu la nouvelle offre absente des 64 parties mesurées (148 refus).

## Décision

L'effet `{Quick}` `{Spend}` de River Ward est offert même sans Gear jouable en main : River Ward se dépense et ne joue rien (FAQ Q219).

## Conséquences

- Le moteur refuse aujourd'hui (effet jugé invalide, `10.20.1`) : fiche de correction E8/2.23.12, qui relève les autres entrées de FAQ de la même forme (« can you activate … even if … — Yes ») sans les trancher.

## Corps

La question posée par Fable :

> « Doute 2 de la 2.23.10 — River Ward: Detective on the Hunt : « {Quick} {Spend} Play a Gear… » (un Gear de coût 2 ou moins, depuis la main). FAQ Q219 : « Can you activate the {Quick}{Spend} effect on River Ward and fail to play a Gear from your hand? — Yes. » Aujourd'hui le moteur REFUSE l'activation quand la main n'a aucun Gear jouable (effet jugé invalide, règle 10.20.1), en phase principale comme en React Step ; à la résolution, ne rien jouer est déjà permis. Peut-on activer River Ward sans Gear jouable en main ? »

La réponse de Raulnet :

> « Oui, la FAQ fait foi »

## Origine

Conversation du 2026-12-13, sans texte antérieur à recopier.
