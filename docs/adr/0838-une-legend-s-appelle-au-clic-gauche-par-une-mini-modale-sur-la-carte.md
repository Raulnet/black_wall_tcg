# ADR 0838 — Une Legend s'appelle au clic gauche, par une mini-modale sur la carte

**Date** : 2026-12-14
**Statut** : remplacée par l'ADR 0839
**Décideur** : Raulnet (dit en conversation le 2026-12-14) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E9-plateau/5.6.1-call-a-legend-au-clic-droit-avec-son-bouton-et-son-prix.md`

## Contexte

Sur le plateau Cyberpunk, « Call a Legend » se joue par le clic droit sur le dos d'une Legend (le menu de la fiche E9/5.6) ou par le bouton de VOS GESTES. Raulnet, après une partie, demande le geste direct sur la carte.

## Décision

Un clic gauche sur une Legend ouvre une mini-modale sur la carte, avec un bouton « [Call] a Legend » ; le clic sur ce bouton paie automatiquement et révèle la Legend choisie.

## Conséquences

- Le moteur Cyberpunk paie seul le coût de Call : il n'existe pas de prépaiement aujourd'hui, donc l'étape 3 est le paiement automatique du serveur. « Déjà prépayé » n'aura de sens que le jour où un prépaiement existera.
- Le clic droit et le bouton de VOS GESTES ne sont pas retirés par cette décision.

## Corps

Le message de Raulnet :

> « pour le moment les taille sont bonne. Il manque une action pour jouer une legend
> 1- click gauche sur une legend
> 2- mini modal sur la carte avec un bouton "[call] a legend"
> 3- click sur le bouton paiement automatique ou si il est déjà prépayer
> 4- reveal/call la legend selectionner »

## Origine

Conversation du 2026-12-14, sans texte antérieur à recopier.
