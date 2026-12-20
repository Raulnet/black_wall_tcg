# ADR 0885 — Le KPI brut d'un deck et le KPI d'un deck sur X parties sont deux choses

**Date** : 2026-12-20
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-20) — rédigé par Fable
**Task** : aucune

## Contexte

L'étude `.local/studies/black_wall_tcg_studies.md` propose d'enregistrer « tous les KPI du dictionnaire à chaque tour » de chaque simulation et de promouvoir les anomalies en KPI `discovered` ; Fable y voyait un mélange avec les KPI de deck, calculés sur une liste et fondés chacun sur une règle.

## Décision

Le KPI brut d'un deck et le KPI d'un deck sur X parties sont deux choses distinctes, et ne se confondent pas.

## Conséquences

- **Le KPI brut se calcule sur la liste seule** : exact, sans partie ni adversaire ; il change quand la liste, le texte d'une carte ou une règle change. C'est ce que `deck_analyse` porte aujourd'hui.
- **Le KPI sur X parties est une fréquence observée** *(lecture de Fable)* : il dépend de l'adversaire, de la politique qui joue, des graines et de la version du moteur, tous dans sa clef avec la révision du règlement ; il porte son échantillon.
- **Le second est une mesure** *(lecture de Fable)* : il ne se reconstruit pas, il se refait par son run, et ne s'écrit jamais dans un champ du premier — la stance déjà tenue par `riftbound:mulligan:measure` et par l'ADR 0705.
- **La découverte ne porte que sur le second** *(lecture de Fable)* : le dictionnaire des KPI de liste n'est pas touché, et aucun KPI `discovered` n'y entre.
- **Ce qui s'enregistre à chaque tour, ce sont les termes de l'évaluateur** *(lecture de Fable)* ; le KPI sur X parties en est l'agrégat.
- **Les deux se confrontent** *(lecture de Fable)* : le premier prédit, le second observe, et l'écart vérifie le modèle du premier.
- **Le second remplit l'étage « mémoire du deck » de la comparaison** *(lecture de Fable)*, que la guideline laisse vide en v1 : la décision le lit, donc le coach peut en parler.
- **Deux noms sont proposés par Fable, non tranchés** : « KPI de liste » et « mesure de parties ».

## Corps

Raulnet, 2026-12-20 :

> « Je pênse qu'il faut distinguer 2 choses. Les kpi brut d'un deck et les KPI d'un deck sur X parties. ce n'est pas la même choses ? »

## Origine

Conversation du 2026-12-20, sans texte antérieur à recopier.
