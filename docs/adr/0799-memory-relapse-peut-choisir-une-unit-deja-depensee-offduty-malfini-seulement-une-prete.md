# ADR 0799 — Memory Relapse peut choisir une Unit déjà dépensée, Offduty Malfini seulement une prête

**Date** : 2026-12-13
**Statut** : remplacée par ADR-0803
**Décideur** : Raulnet (question reposée le 2026-12-13) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/2.23.8-spend-a-rival-unit-n-offre-que-les-units-pretes.md`

## Contexte

L'ADR 0771 disait que le moteur offrait toute Unit rivale à Offduty Malfini : c'était faux depuis la fiche 2.23.1, il n'offre que les prêtes. L'agent de la fiche 2.23.8 a relevé que Memory Relapse suit le même filtre, ce que la FAQ Q172 contredit.

## Décision

Memory Relapse peut choisir une Unit rivale déjà dépensée, qui reçoit « can't ready » (FAQ Q172) ; Offduty Malfini et les autres « Spend a rival Unit » n'offrent que les Units prêtes.

## Conséquences

- Précise l'ADR 0771, dont la décision reste et dont la conséquence « le moteur exécute l'autre lecture » était fausse.
- La fiche 2.23.8 corrige Memory Relapse et tient Malfini par ses tests.

## Corps

La question posée par Fable :

> « Doute 31 à reprendre — « Spend a rival Unit ». Deux choses que je t'ai mal dites. (1) Le moteur n'offrait déjà QUE les Units prêtes pour Offduty Malfini (depuis la fiche 2.23.1) : ta réponse « seulement une Unit prête » ne change donc rien au moteur. (2) La FAQ parle d'une carte voisine. Memory Relapse : « Spend a rival Unit. It can't ready until your next turn. » FAQ Q172 : « Can you choose a rival Unit that is already spent when resolving this effect? — Yes. » Le moteur n'offre aujourd'hui que les Units prêtes pour Memory Relapse aussi, ce que la FAQ contredit. Pour Malfini (« {Play} Spend this Unit and a rival Unit. »), la FAQ ne dit rien sur ce point. Que fait-on ? »

La réponse de Raulnet :

> « Memory Relapse suit la FAQ, Malfini reste prêtes seulement »

## Origine

Conversation du 2026-12-13, sans texte antérieur à recopier.
