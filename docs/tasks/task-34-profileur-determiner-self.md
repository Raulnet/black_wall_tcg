# Task 34 — deck-analyse : le profileur lit `determiner: self` de travers (15 cartes)

**Cadrée le 2026-08-25, sur `main` à `042e82f`.** Pipeline **deck-analyse** (KPI), pas moteur :
une tranche, zéro schéma de partie, zéro CSS. Un KPI publié est **faux** aujourd'hui, et la
baseline suivie l'a dit : à la task-27, `resources/deck-baseline/riftbound.json` a bougé
(`combatModifiers.modifierCopies.byScope.self`, q3 5 → 6) pour un changement d'**un** artefact —
attribué à un défaut **préexistant** du profileur, non corrigé là parce qu'il aurait noyé un diff
d'artefact dans un diff de KPI de tout le corpus.

## Le fait

`RiftboundBoardKpi` (l. ~1424, `byScope = ['self', 'board', 'target']`) lit un `modifier` dont la
cible porte `determiner: 'self'` comme « la carte se grandit **elle-même** ». Or `self` est aussi la
forme que `TargetNodeFactory::forReference()` écrit sur **toute référence** (`reference.role:
target_binding`, `event_param`) — « *ready **it*** », « *give **that unit** +1* ». Mesuré à la
task-27 : **15 cartes** mal classées (14 `target_binding` + 1 `event_param`) rangées en `self` au
lieu de `target`.

## Références

- `docs/DECK_ANALYSE.md` (la couche générique), `src/Plugin/Riftbound/document/deck-analyse/`
  (`kpi-board.md` — le KPI concerné, `verification.md`, `limits.md`), `docs/tasks/task-27-…`
  section « livrée » (la mesure et l'attribution).
- `RiftboundBoardKpi`, `TargetNodeFactory::forReference()`, le schéma CardAst (`reference.role`).
- `riftbound:deck-analyse:remeasure` (429 valeurs), `app:deck:baseline` (le fichier suivi),
  `resources/deck-baseline/riftbound.json`.
- `docs/PROJECT_GUIDELINES.md` — un seuil est mesuré, jamais choisi ; une distribution qui bouge se
  publie avec sa cause.

## Spécification — une tranche

1. Le profileur distingue un **vrai** `self` (`reference.role: self`, ou aucune référence —
   « *I get +1* ») d'une **référence** (`role: target_binding` → `target` ; `event_param` → la
   portée du sujet de l'événement, à trancher par la lecture des 15 cartes) — par la **forme** de
   l'artefact, jamais par un nom de carte.
2. Un test sur fixtures qui tient les trois formes, et un test **daté** sur les 15 cartes réelles
   (elles sont nommées dans le dossier de la task-27).
3. `make deck-remeasure` : l'écart attendu est **non nul** et c'est le résultat — publié valeur par
   valeur (`kpi-board.md` gagne son paragraphe daté). `app:deck:baseline` régénérée et **committée**
   avec le diff expliqué ligne par ligne.
4. `riftbound:playbook:derive` : aucun playbook ne devrait bouger (les chaînes ne lisent pas ce
   KPI) — mesuré, un écart se publie.

## Décisions ⚖️

### ⚖️ n°1 — la portée d'un `event_param`

« *When you play a unit, give **it** +1* » : la cible est l'unité jouée — ni `self` ni une cible
désignée. **Option A** : `target` (c'est un autre objet que la carte) ; **Option B** : une quatrième
portée `event` (« l'objet de l'événement ») — un champ de plus dans un payload que la baseline
distribue, donc une montée de version du KPI. **Recommandation : A**, en nommant la perte (un
lecteur ne distingue plus « ciblé » de « désigné par l'événement ») dans `limits.md` — une seule
carte est concernée.

**Tranché (Raulnet, 2026-08-25) : A.**

## Mesure de fin

`remeasure` : N valeurs déplacées, toutes attribuées ; baseline : diff committé et expliqué ;
`make test` +N ; `deck` suite verte ; aucune autre distribution ne bouge que celles nommées.

## Hors périmètre — nommé

Les autres lectures du profileur (aucune n'a été mesurée fausse), le moteur, `ChainLink`.

---

## Tranche 1 — livrée (2026-08-26)

### Livré

- **`RiftboundRecursionProfiler::modifierScope()`** — la portée d'un modificateur de Might se lit
  sur `target.reference.role` et non sur `target.determiner`. Trois branches, par la **forme** de
  l'artefact et jamais par un nom de carte : `each` → `board`, `determiner` autre que `self` →
  `target`, et sous `determiner: 'self'` c'est le **rôle** qui tranche — `self` (ou aucune
  référence) → `self`, tout autre rôle → `target`. Le raisonnement est sur la méthode
  (`#determiner-self-ment`) avec le vocabulaire fermé qu'il lit (23 valeurs, `ReferenceNode.role`) ;
- **quatre fixtures** (`scope-self-role`, `scope-self-bare`, `scope-self-binding`,
  `scope-self-event`) identiques au champ `reference` près, et le test qui les tient
  (`test_a_reference_is_not_the_card_itself`) — c'est la forme qui prouve que le `determiner` ne
  discrimine rien : les quatre le portent à `self`.
- **un test DATÉ sur les quinze cartes réelles**
  (`test_the_real_corpus_scopes_its_might_modifiers_by_reference_role`), qui affirme les **deux**
  bords : aucune des quinze ne rend `self`, et les **97** `role: self` restent `self` ;
- **la ligne de base régénérée et committée**, deux distributions déplacées sur 708 ;
- **la documentation** : `kpi-board.md#determiner-self` (la mesure, le diff, les six decks),
  `limits.md#determiner-self` (la perte du ⚖️ A), `limits.md#profileur-aveugle-effect-text` (la
  trouvaille ci-dessous), `verification.md#ce-que-la-remesure-ne-voit-pas` (pourquoi un `0 écart`
  ne dit pas qu'un KPI n'a pas bougé).

### Trouvé

- **⚠️ `deck-remeasure` rend 0 ÉCART, là où le cadrage annonçait « l'écart attendu est NON NUL et
  c'est le résultat ».** Le point 3 de la spécification confondait deux gardes : **aucune balise de
  remesure ne chiffre `byScope`** — la section `modifierCopies` est de la prose et un tableau
  d'exemples —, donc la commande ne pouvait rien voir. C'est la **ligne de base** qui porte le
  résultat, et c'est déjà elle qui avait parlé à la task-27 avec le même `429 valeurs / 0 écart` à
  côté. Les deux gardes sont complémentaires et aucun ne subsume l'autre ; c'est écrit dans
  `verification.md` plutôt que constaté une troisième fois ;
- **⚠️ LE PROFILEUR NE LIT QUE `abilities`, jamais `effectTextAbilities`** — mesuré en cherchant
  pourquoi le corpus rendait 101 `role: self` et le profileur 97. **Quatre** modificateurs de Might
  vivent dans la section 136 (`Brutalizer`, `Soul Sword`, `Pendulum Blade`, `Hand Hammer`), et
  `src/Plugin/Riftbound/CLAUDE.md` avertit de ce piège depuis le schéma 2.151 (« *a reader that
  names `abilities` sees only half the card* »). **Ce n'est pas une lecture fausse, c'est une
  cécité** — et les compter tels quels serait faux à son tour, la 136.2.d faisant de « *I* » le
  **porteur** et non le gear. Nommé dans `limits.md`, **non corrigé** : c'est un chantier qui
  déplacerait la même distribution une seconde fois ;
- **les trois exemples publiés par `kpi-board.md` sont INCHANGÉS**, et c'est le contrôle qui borne
  le correctif plutôt qu'un heureux hasard : `Spiderling` porte `role: self`, `Trifarian War Camp`
  un `determiner: each`, `Punch First` un `determiner: a` — aucun ne passait par la branche fautive ;
- **les deux sommes déplacées ne se compensent pas** (−14 / +6), et l'écart est **structurel** :
  `byScope` compte les exemplaires d'un deck une fois par portée **présente**, jamais par nœud. Trois
  des six decks déplacés comptaient déjà une cible, donc leur perte à gauche n'a aucune contrepartie
  à droite. La prédiction faite avant de mesurer (« Azir et Yi gagnent +3 chacun ») était **fausse** :
  ce sont `Best Of Ivern` (+3), `Shen` (+2) et `Lee Sin` (+1) ;
- **`determiner: 'self'` sans référence N'EXISTE PAS au corpus** — 116 modificateurs le portent, 116
  ont une référence. La branche est écrite et tenue par une fixture quand même : un lecteur ne doit
  pas dépendre d'une vacuité de corpus, et c'est là que le `determiner` parlerait seul.

### Mesuré

| | avant | après |
|---|---|---|
| `make test` | 1 947 | **1 949** (36 187 assertions) |
| `test-suites-check` | 1 947 = 1157+205+497+88 | **1 949 = 1157+205+499+88** |
| `deck-remeasure` | 429 valeurs, 0 écart | **429 valeurs, 0 écart** |
| ligne de base — chemins comparés | — | **708**, dont **2** déplacés |
| `byScope.self` | médiane 3, q3 6, somme 129 | médiane **2**, q3 **5**, somme **115** |
| `byScope.target` | médiane 2, q3 3, somme 92 | médiane 2, q3 **4**, somme **98** |
| `byScope.board` | — | **inchangée au chiffre près** |
| `riftbound:playbook:derive` | — | **0 écrit, 26 inchangés, 10 sans chaîne** |
| `riftbound:effects:coverage` | 18 / 89 / 1 073 | **18 / 89 / 1 073**, inchangée |
| `--coverage` de la remesure | 47 sur 61, 14 tableaux | **47 sur 66, 16 tableaux** |

`make stan` **[OK] No errors**, `phpstan-baseline.neon` **inchangée**, `make cs` 0 fichier sur 689.

**Les six decks déplacés**, sur les 33 qui portent un main deck :

| Deck | `self` | `target` |
|---|---|---|
| `Azir Emperor Of The Sands Germany Rocklho` | 3 → **0** | 9 → 9 |
| `Best Of Ivern Rqutrecht` | 6 → **3** | 3 → **6** |
| `Lee Sin Champion Deck` | 7 → **6** | 3 → **4** |
| `Shen Champion Deck` | 9 → **7** | 5 → **7** |
| `Vex Champion Deck` | 4 → **2** | 2 → 2 |
| `Yi Proving Grounds` | 6 → **3** | 6 → 6 |

**Les quinze cartes**, avec leur forme et leur portée :

| Carte | Texte | Rôle | avant → après |
|---|---|---|---|
| `En Garde` (ogn-046-298) | « *give a friendly unit +1 …* » | `target_binding` | self → **target** |
| `Mask of Foresight` (ogn-060-298) | « *when a friendly unit attacks alone, give **it** +1* » | `target_binding` | self → **target** |
| `Nine-Tailed Fox` (ogn-255-298, ogn-303-298, ogn-303-star-298) | « *give **it** -1, to a minimum of 1* » | `target_binding` | self → **target** |
| `Back-Alley Bar` (ogn-277-298) | « *when a unit moves from here, give **it** +1* » | `target_binding` | self → **target** |
| `Wuju Bladesman` (ogs-019-024) | « *while a friendly unit defends alone, **it** gets +2* » | `target_binding` | self → **target** |
| `Combat Experience` (unl-031-219) | « *give a unit +1 … give **it** +3 instead* » | `target_binding` | self → **target** |
| `Friendship` (unl-046-219) | « *choose a unit. Give **it** +1 for each tag* » | `target_binding` | self → **target** |
| `Forbidding Waste` (unl-210-219) | « *while a unit here is defending alone, **it** has -2* » | `target_binding` | self → **target** |
| `Resonating Strike` (ven-034-166) | « *move that unit … and give **it** +2* » | `target_binding` | self → **target** |
| `Decree of Focus` (ven-040-166) | « *choose a friendly unit … give **it** +4* » | `target_binding` | self → **target** |
| `Guttural Roar` (ven-072-166) | « *give a unit +2 … give **it** +4 instead* » | `target_binding` | self → **target** |
| `Shadow Dash` (ven-148-166) | « *they each get +1* » | `target_binding` | self → **target** |
| `Pirate's Haven` (ogn-143-298) | « *when you ready a friendly unit, give **it** +1* » | **`event_param`** | self → **target** (⚖️ A) |

### Écarté nommément

- **la quatrième portée `event`** (⚖️ n°1, option B) — un champ de plus dans un payload que la ligne
  de base distribue, pour **une** carte qu'aucun deck du corpus ne porte au main deck. La perte est
  nommée dans `limits.md#determiner-self` avec ce qui la rouvrirait : un second producteur ;
- **la cécité à `effectTextAbilities`** (4 cartes) — trouvée ici, hors périmètre, et son correctif
  n'est pas « lire la seconde liste » mais résoudre « *me* » contre le filtre `attachTo` de
  l'`[Equip]` (136.2.d, 718.3). Elle déplacerait la **même** distribution une seconde fois ;
- **les autres lectures du profileur** — hors périmètre du cadrage, et toujours aucune mesurée
  fausse. Le balayage de cette task n'a porté que sur les nœuds `modifier` de Might ;
- **`riftbound:game:measure`** — non nécessaire et non joué : aucune règle de jeu ne bouge, le
  moteur n'est pas touché (`riftbound:effects:coverage` inchangée au chiffre près en est le
  contrôle), et ce chantier est du pipeline deck-analyse ;
- **les treize cartes du site `ModifierGrantParser::trailingClause`** (task-27) : un site se tarife
  avant de se corriger, et rien ici n'y touche.

### À vérifier au merge

- **`make js-e2e` / `js-test` n'ont pas été rejoués** — aucune ligne de JS, de CSS ni de projection
  ne bouge, et ce chantier ne traverse pas le moteur de partie : une prédiction, pas une mesure ;
- **`make db-e2e` n'a pas été rejouée**, pour la même raison — les sept plateaux pré-montés sont des
  parties, et un KPI de deck n'en écrit aucune ;
- **aucun deck n'a été ré-analysé en base** (`app:deck:analyse`) : les `deck_analyse` stockées
  portent encore l'ancienne portée. Elles sont recalculées à la demande et la ligne de base est
  régénérée depuis le corpus courant, donc rien ne les lit de travers — mais une lecture de
  `/decks/{id}/analyse` sur une analyse **stockée avant ce commit** montrera l'ancien `byScope`.
