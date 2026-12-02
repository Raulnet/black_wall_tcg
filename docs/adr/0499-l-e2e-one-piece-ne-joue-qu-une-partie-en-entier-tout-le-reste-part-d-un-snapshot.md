# ADR 0499 — L'e2e ne joue qu'une partie en entier ; tout le reste part d'un snapshot

**Date** : 2026-12-02
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/task-242-les-scenarios-e2e-partent-d-un-snapshot-enregistre-en-fixture.md`

## Contexte

Les ADR 0492 et 0494 font partir les scénarios e2e d'un snapshot enregistré en fixture. La fiche de la task 242 gardait « tels quels » les scénarios dont l'objet est de monter une partie, et son relevé compte 158 scénarios One Piece qui jouent aujourd'hui chacun leur partie depuis le début.

## Décision

Raulnet, le 2026-12-02, pendant que la E5/5.6 s'écrit : « Avec les Snapshot tu ne devrais qu'avoir qu'une partie jouer en entier, le reste devrais ce faire via un snapshot pour les test E2E ».

## Conséquences

- Dans la suite e2e, un seul scénario joue une partie du début à la fin ; tout autre scénario part d'un snapshot de fixture et revient à son point par retour arrière (ADR 0494).
- La tranche 2 de la task 242 se cadre sur cette règle : la carte des parties de fixture ne garde aucun autre scénario qui rejoue sa partie.
- Lecture de Fable, à confirmer : la partie jouée en entier est celle qui couvre la création de la session et la mise en place à l'écran ; les scénarios de mise en place qui affirment un tirage partent eux aussi d'une fixture, à l'état d'ouverture.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-02, sans texte antérieur à recopier.
