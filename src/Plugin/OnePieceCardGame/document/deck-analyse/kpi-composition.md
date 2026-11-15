# La famille Composition

Deux KPI, calculés par `Kpi/OnePieceCompositionKpi`, **sans aucune probabilité** et sans lire aucun texte d'effet. Le
modèle de jeu qu'ils appliquent est dans [`game-model.md`](game-model.md#deck) ; chaque règle est citée par son numéro
dans `../OnePiece_Regles_completes_fr_FR.md`.

<a id="principe"></a>
## Ce que la famille dit, et ce qu'elle ne dit pas

- **Des comptes d'exemplaires** : chaque table somme les exemplaires des cartes qui portent la valeur, et une valeur
  que le deck ne porte pas n'a **pas de clef** (jamais un 0). Les clefs sont triées, la sortie déterministe.
- **Les groupes sont ceux du corpus** (⚖️ E3-4) : catégorie, mot-clef imprimé et type viennent de
  `OnePiecePopulationGroups`, les mêmes que ceux de la [famille Pioche](kpi-draw.md#groupes) ; aucun rôle n'est inventé.
- **Le type est compté tel que la population le porte** : les caractéristiques d'un numéro fusionné sont celles de sa
  première impression rencontrée, et deux impressions de langues différentes n'écrivent pas leurs types de la même
  façon ([ADR 0200](../../../../../docs/adr/0200-le-corpus-one-piece-dit-la-langue-d-une-carte.md)). Rien n'est
  traduit.
- **Le KPI ne sait pas quel type le Leader demande** : il dit combien d'exemplaires portent un type, jamais si ce type
  est celui que le texte du Leader récompense — ce texte n'est pas lu (synergies de type, hors périmètre).
- **`legality` recopie la légalité existante** : il ne recalcule aucun contrôle.

<a id="composition"></a>
## `composition` — de quoi le deck est fait

**Mesure**, sur les cartes du deck (le Leader à part) :

| Clef | Ce qu'elle compte | Règle |
|---|---|---|
| `by_category` | les exemplaires par catégorie, sa valeur stable (`personnage`, `evenement`, `lieu`) | 2.2, 5.1.2.1 |
| `by_color` | les exemplaires par couleur ; une carte multicolore compte dans **chacune** de ses couleurs | 2.3, 2.3.5 |
| `off_leader_color_copies` | les exemplaires dont **aucune** couleur n'est une couleur du Leader | 5.1.2.2 |
| `by_type` | les exemplaires par type imprimé, une carte à plusieurs types comptant dans chacun | 2.4, 2.4.2 |
| `by_attribute` | les exemplaires par attribut, une carte à plusieurs attributs comptant dans chacun | 2.5, 2.5.4, 2.5.5 |
| `by_keyword` | les exemplaires par mot-clef du dictionnaire fermé que la carte imprime | 4.1.2 |
| `power_by_cost` | par coût imprimé, les Personnages : `copies`, et sur ceux qui impriment une puissance `min`, `max`, `mean` (moyenne pondérée par les exemplaires) ; `without_power` compte à part ceux qui n'en impriment pas | 2.6, 2.6.2, 2.7 |
| `leader` | le Leader : `number`, `life`, `power`, `colors` (valeurs stables, triées) | 2.9, 5.1.2 |
| `deck_size` | les cartes du deck, exemplaires compris (`OnePiecePopulation::size()`) | 5.1.2 |

Un Leader bicolore a deux couleurs dans `leader.colors`, et `by_color` sépare les deux parts du deck. `by_color`
somme donc à plus que `deck_size` dès qu'une carte est multicolore. Dans `power_by_cost`, un coût dont aucun Personnage
n'imprime de puissance publie `min`, `max` et `mean` à `null` — une réponse, que la ligne de base compte à part — et un
Personnage sans coût imprimé n'est sur aucune ligne. Une puissance modifiée par un effet (2.6.3) n'est pas modélisée.
**Formule** : des sommes d'exemplaires, `mean = Σ(puissance · exemplaires) / Σ exemplaires`.

Sortie réelle sur `demonstration-ace-rouge.txt` (puissances et attributs du corpus suivi) ; `json_encode` y écrit
`2000.0` en `2000` :

```json
{"by_attribute": {"distance": 6, "frappe": 8, "special": 16, "tranche": 12},
 "by_category": {"evenement": 6, "lieu": 2, "personnage": 42},
 "by_color": {"rouge": 50},
 "by_keyword": {"activate_main": 2, "blocker": 4, "counter": 4, "double_attack": 2, "ko": 15, "main": 2,
                "on_ko": 11, "on_play": 31, "opponents_turn": 4, "rush": 8, "trigger": 2, "when_attacking": 4,
                "your_turn": 2},
 "by_type": {"Hommes-poissons": 4, "Pays de Wano": 4, "Quatre Empereurs": 8, "Royaume d'Alabasta": 4,
             "Équipage de Barbe Blanche": 50},
 "deck_size": 50,
 "leader": {"colors": ["rouge"], "life": 5, "number": "OP16-001", "power": 5000},
 "off_leader_color_copies": 0,
 "power_by_cost": {"1": {"copies": 8, "max": 2000, "mean": 2000, "min": 2000, "without_power": 0},
                   "3": {"copies": 8, "max": 5000, "mean": 3500, "min": 2000, "without_power": 0},
                   "8": {"copies": 2, "max": 10000, "mean": 10000, "min": 10000, "without_power": 0}}}
```

(`power_by_cost` est abrégé à trois de ses huit coûts.)

<a id="legality"></a>
## `legality` — le verdict et la checklist, recopiés

**Mesure** : la checklist de `Deck/OnePieceDeckLegality` et son verdict par `Deck/Legality/OnePieceDeckVerdict`,
recopiés tels quels, dans l'ordre de la checklist. **Règle** : celles que la checklist cite déjà, ligne par ligne —
5.1.2 (un Leader, cinquante cartes, le deck DON!!), 5.1.2.1, 5.1.2.2, 5.1.2.3, 5.1.2.4 — et `null` pour la ligne de
format, qu'aucune règle des Règles complètes ne fonde et qui reste `open`.

- **Chaque ligne** (`checks`) : `subject`, `status` (`pass`, `fail`, `open`), `rule`, `label` (la phrase de la
  légalité), `actual`, `expected`, et `culprits` — les cartes accusées, **par numéro de carte** : la légalité les
  accuse par identifiant de base, qui change d'une base à l'autre, et le KPI les réécrit comme l'écran du constructeur.
- **Le verdict** (`verdict`) : `state` (`legal`, `to_check`, `not_legal`), `failing_count`, `open_count`,
  `failing_subjects`, `culprits` (par numéro), `label`.
- **Le format est `null`** : l'analyse n'en nomme aucun, donc la ligne de format répond par le drapeau `Card::$banned`
  et le dit. Un deck « Construction holds » (`to_check`) n'est jamais « Legal » tant qu'aucun format n'est saisi.

Contrairement aux autres services de `Kpi/`, ce KPI prend le `Deck` et non la population : la checklist est une
fonction des lignes du deck, et sa ligne de format lit la base.

Sortie réelle sur `demonstration-ace-rouge.txt`, deux lignes sur huit :

```json
{"checks": [
   {"actual": 0, "culprits": [], "expected": 4, "label": "Au plus 4 cartes par numéro de carte", "rule": "5.1.2.3",
    "status": "pass", "subject": "copiesByNumber"},
   {"actual": 0, "culprits": [], "expected": null,
    "label": "Aucun format saisi (repli sur le drapeau Card::$banned) : aucune carte bannie, restreinte ou en paire interdite — aucune règle des Règles complètes ne fonde la légalité de format",
    "rule": null, "status": "open", "subject": "formatLegality"}],
 "verdict": {"culprits": [], "failing_count": 0, "failing_subjects": [],
             "label": "Construction holds — 1 point to check by hand", "open_count": 1, "state": "to_check"}}
```
