# ADR 0803 — « Spend a rival Unit » peut choisir une Unit déjà dépensée

**Date** : 2026-12-13
**Statut** : acceptée
**Décideur** : Raulnet (question reposée le 2026-12-13) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/2.23.8-spend-a-rival-unit-n-offre-que-les-units-pretes.md`

## Contexte

Les ADR 0771 et 0799 limitaient Offduty Malfini aux Units prêtes et ne suivaient la FAQ que pour Memory Relapse. L'agent de la fiche 2.23.8 a trouvé une seconde entrée de FAQ, Q66 de Corporate Surveillance, qui dit la même chose que la Q172.

## Décision

Tout « Spend a rival Unit » qui choisit sa cible offre toute Unit rivale, prête ou déjà dépensée : Memory Relapse, Corporate Surveillance, Offduty Malfini, Sandayu Oda et Padre compris. Une Unit déjà dépensée n'est pas dépensée de nouveau.

## Conséquences

- Remplace les ADR 0771 et 0799.
- Le filtre « prêtes seulement » posé par la fiche 2.23.1 sur la cible d'un `spend` rival est retiré par la fiche 2.23.8, avec sa mesure rejouée.

## Corps

La question posée par Fable :

> « « Spend a rival Unit », suite — l'agent a trouvé une seconde entrée de FAQ. Corporate Surveillance (Program, coût 2) : « Spend a rival Unit with cost 4 or less. » FAQ Q66 : « When resolving this Program's effect can you choose a Unit that was already in the spent position before the Program was activated? — Yes. » Avec Memory Relapse (Q172, même réponse), la FAQ dit deux fois qu'un « Spend a rival Unit » peut choisir une Unit déjà dépensée. Elle ne dit rien pour Offduty Malfini (« {Play} Spend this Unit and a rival Unit. »), Sandayu Oda (« {Play} Spend a rival Unit for each friendly value-pair of Gigs. ») ni Padre (« Spend a rival Unit. »). Aujourd'hui le moteur n'offre que les prêtes, sauf Memory Relapse (corrigée, non fusionnée). Que fait-on ? »

La réponse de Raulnet :

> « Toutes peuvent choisir une dépensée »

## Origine

Conversation du 2026-12-13, sans texte antérieur à recopier.
