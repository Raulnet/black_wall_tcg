# ADR 0204 — E3 de One Piece s'ouvre avant E4 : l'analyse de deck, sans compilateur

**Date** : 2026-11-15
**Statut** : acceptée
**Décideur** : Raulnet (« *on ouvre E3 One Piece, fais le cadrage* », puis, sur la question de l'ordre, « *Ok, on suis ton Ordre E3 etr E4* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E3-analyse-de-deck/README.md` (treize fiches cadrées le même jour)

## Contexte

[L'ADR 0178](0178-le-chantier-one-piece-est-ouvert-en-parallele-de-la-phase-3-borne-a-e0-e2.md) bornait le chantier à
E0 → E2, fermées le 2026-11-15. `docs/tasks/one-piece/E3-analyse-de-deck/CADRAGE.md` propose quatorze KPI en cinq
familles, dont aucun ne lit un texte d'effet, et sept ⚖️ (`E3-1` → `E3-7`), chacun avec une recommandation. Raulnet
demande si le compilateur (E4) ne doit pas passer d'abord ; Fable répond que E3 tel que cadré n'en dépend pas, que
ses nombres sont un plancher tant que la pioche et la recherche par effet ne sont pas lues, et recommande E3 puis
E4. Raulnet retient cet ordre, sans amender une recommandation.

## Décision

E3 s'ouvre maintenant, **avant E4**, sur le palier A du cadrage. Les sept ⚖️ sont pris sur leur recommandation.
E4 vient ensuite et se cadre à son tour, par son propre ADR.

## Conséquences

- **L'ordre** : l'analyse de E3 ne mesure que ce que les colonnes d'une carte et le règlement donnent. Ce qu'elle
  ne mesure pas est nommé dans `limits.md` ; les KPI d'effet s'ajoutent après E4 sous une nouvelle version
  d'algorithme, sans refaire les quatorze premiers.
- **E3-1** : voie B — `DeckAnalyseResult::$payloads` et une colonne `deck_analyse.payloads`, les 27 champs nommés
  devenant facultatifs ; Riftbound ne change pas d'un octet ; la migration de ses 27 colonnes (voie C) reste une
  dette nommée, hors de ce chantier. La fiche 1.1 écrit l'ADR de ce contrat.
- **E3-2** : palier A seul — calculer, stocker, situer, documenter, câbler `make db` ; l'écran d'analyse (palier B)
  se décide après, par un ADR. Le palier A corrige seulement un écran commun qui montrerait un nombre faux.
- **E3-3** : la ligne de base est écrite et suivie sur six decks, son dénominateur dans le fichier.
- **E3-4** : les groupes sont ceux que le corpus porte ; aucun rôle n'est inventé avant E4.
- **E3-5** : tours 1 à 10, publiés pour les deux sièges.
- **E3-6** : un test à valeur exacte calculée à la main par KPI ; pas de commande de remesure.
- **E3-7** : un deck dont le Leader n'a pas de Vie en base est refusé, nommé.
- Le cadrage proposait une task de V0 (mesurer les écrans communs) : elle est fondue dans la 4.1, qui a alors une
  analyse stockée à montrer ; l'étape compte treize fiches.

## Origine

`docs/tasks/one-piece/E3-analyse-de-deck/CADRAGE.md`, proposé et retenu le 2026-11-15.
