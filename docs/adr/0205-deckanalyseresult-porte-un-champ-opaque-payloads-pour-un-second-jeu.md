# ADR 0205 — `DeckAnalyseResult` porte un champ opaque `payloads` pour un second jeu

**Date** : 2026-11-15
**Statut** : acceptée
**Décideur** : Raulnet, ⚖️ E3-1 pris sur sa recommandation (voie B) par l'[ADR 0204](0204-e3-one-piece-s-ouvre-avant-e4-l-analyse-de-deck-sans-compilateur.md) — rédigé par l'agent de la fiche E3/1.1
**Task** : `docs/tasks/one-piece/E3-analyse-de-deck/1.1-deckanalyseresult-payloads-le-champ-opaque-d-un-second-jeu.md`

## Contexte

`DeckAnalyseResult` et l'entité `DeckAnalyse` portaient vingt-huit payloads nommés (les vingt-sept KPI et la borne `maxUses`) — `runeConsistencyByTurn`,
`runeEconomy`, `legendProfile`, `battlefieldSelection`… —, chacun une colonne `json` de `deck_analyse`, tous
obligatoires au constructeur. Ces noms sont ceux des KPI de Riftbound : un second jeu (One Piece, E3) devait soit
remplir ceux dont le nom convient et laisser les autres vides (voie A, `runeEconomy` portant des DON!!), soit faire
migrer Riftbound vers un champ commun (voie C, vingt-huit colonnes, le sérialiseur, la page des KPI et la remesure de
Riftbound pendant que la phase 3 les lit). `CADRAGE.md` de l'étape recommandait la voie B ; l'ADR 0204 l'a retenue.

## Décision

- `App\Core\Deck\Analysis\DeckAnalyseResult` reçoit `array $payloads`, une map **opaque** `identifiant de KPI →
  payload` que le Core stocke et rend sans la lire. Le vocabulaire des identifiants appartient au plugin.
- Les vingt-huit payloads nommés (vingt-sept KPI et `maxUses`) deviennent **facultatifs** (défaut `[]`), sans changer de nom ni d'ordre : l'appelant
  Riftbound, qui les passe tous par leur nom, ne change pas. `cards` et `parameters` reçoivent le même défaut, parce
  qu'un paramètre facultatif ne peut pas précéder un paramètre obligatoire ; `payloads` vient en dernier.
- `App\Core\Deck\Entity\DeckAnalyse` reçoit la colonne `payloads` (`json`, défaut `{}` en base), par une migration
  d'**une** colonne ; `DeckAnalyseService` l'écrit comme les autres.
- `CorpusValueWalker` parcourt aussi `payloads`, par les **mêmes quatre règles** : chaque entrée est un KPI
  distribué sous son propre identifiant (`opening_hand.…`, pas `payloads.opening_hand.…`), comme un champ nommé
  l'est sous le sien ; une entrée qui s'appellerait `cards` ou `parameters` reste écartée par la règle 1.
- Un jeu nouveau n'écrit que dans `payloads` ; Riftbound continue d'écrire ses champs nommés et laisse `payloads`
  vide.

## Conséquences

- **Riftbound ne change pas d'un octet** : `payloads` est vide pour lui, le marcheur n'y trouve aucun chemin, sa ligne
  de base suivie se régénère sans diff et `deck-remeasure` rend la même sortie (mesures de la fiche E3/1.1).
- **La dette que cette voie laisse** : les vingt-huit colonnes nommées de Riftbound ne migrent pas vers `payloads`
  (voie C). `deck_analyse` porte donc deux formes pour la même chose, l'une nommée par Riftbound, l'autre opaque ;
  la migration est hors du chantier One Piece et se cadrera par son propre ADR.
- Une analyse One Piece stockée a ses vingt-huit colonnes nommées à `[]` : un écran commun qui les lirait
  (`DeckAnalysisSummary`, la page d'analyse) ne montre rien pour elle, et c'est au palier B de le décider.
- Une collision entre un identifiant de `payloads` et le nom d'un champ nommé écrirait les deux sous le même chemin
  de ligne de base ; elle ne se produit pas tant qu'un jeu n'écrit que dans l'un des deux, ce que cette décision
  pose.

## Origine

`docs/tasks/one-piece/E3-analyse-de-deck/CADRAGE.md`, ⚖️ E3-1 voie B, retenue par l'ADR 0204 le 2026-11-15 ; rédigé
pour la fiche E3/1.1.
