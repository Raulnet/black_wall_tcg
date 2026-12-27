# ADR 0886 — Un deck a plusieurs plans de jeu, selon l'archétype rencontré

**Date** : 2026-12-20
**Statut** : acceptée ; amendée par l'[ADR 0924](0924-un-plan-de-jeu-decouvert-par-simulation-vaut-par-sa-decouverte-et-un-deck-en-a-un-par-archetype-adverse-et-par-main-de-depart.md) — la main de départ entre dans ce qui choisit un plan
**Décideur** : Raulnet (conversation du 2026-12-20) — rédigé par Fable
**Task** : aucune — touche le schéma du playbook, à cadrer avec l'étape des plans de la phase 3

## Contexte

Le playbook d'un deck porte aujourd'hui un seul archétype et un seul `planPrior` ; l'ADR 0885 vient de séparer le KPI brut d'un deck de son KPI sur X parties.

## Décision

Un KPI dit des choses différentes selon les archétypes qui se rencontrent, donc un deck a plusieurs plans de jeu, un par archétype rencontré.

## Conséquences

- **Le KPI brut ne change pas de valeur, il change de poids** *(lecture de Fable)* : la lecture par matchup vit dans le plan, jamais dans le KPI — `RiftboundArchetypePrior` continue d'interdire de repondérer un KPI selon un archétype.
- **Le KPI sur X parties est par matchup dès l'origine** *(lecture de Fable)* : l'adversaire est dans sa clef (ADR 0885), et c'est lui qui dit quel plan gagne dans une cellule.
- **Chaque deck garde un plan par défaut** *(lecture de Fable)*, pour l'adversaire sans signature : le prior d'archétype s'abstient sur la majorité des listes du corpus.
- **L'archétype adverse est une croyance, pas un fait** *(lecture de Fable)* : changer de plan quand elle bouge est une bascule de plan, soumise au frein à l'oscillation.
- **La cellule est « archétype », scindée par domaine seulement si la mesure le demande** *(lecture de Fable)* : Raulnet nomme « Midrange X domain », et chaque cellule demande son échantillon.
- **Les sous-plans vivent chez le plugin** (ADR 0883).
- **Recommandation de Fable, non tranchée** : réserver la place dans le schéma du playbook avant que le dériveur n'écrive `planPrior` — une table indexée par archétype adverse, avec la seule entrée `default` tant que rien n'est mesuré —, pour ne pas réécrire les playbooks deux fois.

## Corps

Raulnet, 2026-12-20 :

> « Autre point c'est KPI pour dire des chose différente en fonction des Différent archetype, Un deck Aggro Vs un deck Control vs un deck Midrange X domain. Ne donneras pas le même résultat Donc Plsuieur Plan de jeux en fonction de l'archetype rencontrer »

## Origine

Conversation du 2026-12-20, sans texte antérieur à recopier.
