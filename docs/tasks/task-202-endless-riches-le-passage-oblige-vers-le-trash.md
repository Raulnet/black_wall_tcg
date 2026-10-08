# Task 202 — Endless Riches : le passage obligé vers le Trash

**Cadrée le 2026-10-08**, task dédiée décidée par Raulnet le 2026-10-07 (« si Endless Riches est trop complexe, on
peut la faire en task dédiée ») et jugée telle par la 194 au relevé d'entrée. Son cadrage est celui que la 194 a écrit
([`#endless-riches-194`](task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md#endless-riches-194)) ; ce dossier le reprend
tel quel, en lui donnant son numéro, sa base et sa mesure. Part au merge de la 200 et **avant la 201**, qui ferme VEN.
Règles du plan inchangées : code générique, numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée
refait au lancement, une carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro
ligne de JS, `riftbound:playbook:derive` rejoué en T5.

## Le fait

| Carte | Rang | Refus | Listes |
|---|---|---|---|
| Endless Riches (`ven-022-166`) | 22 | `targeting_effect` `banish:determiner:all` (tenu par `VendettaRanksTwoToTwentyNineTest`) | Endless Jinx, Endless Riches Jinx |

> *When you play this, banish your hand and trash, then [Burn 7]. / Skip your Draw Phase. / You may play cards from
> your trash. / If a card would go to your trash from anywhere other than your Main Deck, banish it instead.*

**La grammaire écrit déjà les quatre textes** (relu sur l'artefact par la 194) : un `card_played` sur soi à trois pas,
un `replacement` sur `draw_phase_started` vers `no_effect`, une `static` `optional` `play` depuis le Trash, un
`replacement` sur `entered_trash` hors `is_coming_from_main_deck` vers `banish`. **Tout le travail est au moteur**, et
la carte n'est VRAIE qu'avec ses quatre textes : trois sur quatre n'est pas une option (le combo repose sur le
quatrième).

## Les quatre pièces (la 194, mot pour mot ; les règles à relire)

1. **Bannir une population ENTIÈRE de zone** (427.1, 427.5) — `banish:determiner:all` sur la main puis le Trash du
   contrôleur. Le Banish par zone existe pour une population typée (193, `#bannir-depuis-une-zone`) ; il manque le
   déterminant `all` sans type, sur deux zones successives. Une tranche courte.
2. **Skip your Draw Phase** (443.1, 443.2, 443.2.a, 443.4, 315.4) — aucun `draw_phase_started` n'est crié ; la Draw
   Phase est la tâche `TurnTaskId::DrawCard` (`RiftboundTurnEngine::carryOut()`, 315.4.b). Un Skip est un
   **Replacement de procédure** : la tâche est remplacée par rien, et ce qui se déclencherait dessus ne se déclenche
   pas (443.2.a). **La 195 a écrit `ProcedureReplacement`** (Sandstone Chimera sur la Channel Phase, Otterpus sur le
   Score) : le Skip s'y range, relu au moment de la tâche, jamais une tâche retirée de la file. Une tranche.
3. **Jouer depuis le Trash au coût imprimé** (419.1.a, 366.1) — l'origine Trash existe pour des coûts ALTERNATIFS
   (`AlternatePlayCost::Flow`, `::Legion`, `RiftboundPlayableCards::fromTrash()`), clefée par la valeur de coût ; il
   faut une origine à **coût imprimé** ouverte par une passive du Board pour TOUTES les cartes du Trash du contrôleur
   (unités avec leur Location, gears, sorts), une valeur d'`AlternatePlayCost` de plus (la relecture LÈVE sur une valeur
   inconnue : **un schéma**), l'offre et la reprise (`PlayCard::originZone()`, 444.2.a). Une tranche avec son schéma.
4. **Le passage obligé « vers le Trash »** (369.1, 370.1.b) — toute carte qui irait au Trash d'ailleurs que du Main
   Deck est bannie, tant que la source est sur le Board. Les sites relevés par la 194 au `grep` :
   - `ZoneTransfer::into()` — le point de passage de `Discard` (422), `Kill` (428), `Burn` (440 — depuis le deck :
     EXCLU par la carte) et `PlaceInZone` (destination Trash) ;
   - `LeaveChain::leave()` — un sort qui a résolu (359.3.d) et un sort contré (425.1.a.1) — qui pose la carte lui-même ;
   - `Cleanup` (le retrait des cartes cachées, 466.5.c) — qui pose la carte lui-même.

   Le remplacement vit en **UN point** (la stance de `RevealFromDeck`, 189, et de `ZoneTransfer`) : les deux sites qui
   contournent `ZoneTransfer` y passent d'abord, puis le Replacement est lu là, avec l'origine (« *anywhere other than
   your Main Deck* ») et le propriétaire (« *your trash* »). Les cris `entered_trash` / `left_board` restent justes (une
   carte bannie n'entre pas au Trash). **La seule pièce qui touche des sites que toutes les parties traversent** : la
   remesure CPU complète est obligatoire. Relever au lancement si d'autres sites posent une carte au Trash sans
   `ZoneTransfer` (le `grep` de la 194 date du 2026-10-08 ; les 195 → 200 ont pu en ajouter).

**Deux Endless Riches** sur le Board : la 372 (deux Replacements sur un même événement, un seul contrôleur — aucune
question d'ordre, le nommer, comme la 189 pour deux Void Hatchlings).

## Ce qui existe (fichiers)

- `Banish` (427), `TargetZone::Banishment` et `$banishedBySource` (193), `#bannir-depuis-une-zone` ;
- `ProcedureReplacement`, `ProcedureReplacements`, `ProcedureReplacementShape` (195) ; `RiftboundTurnEngine::carryOut()` ;
- `AlternatePlayCost` (`Flow` 198, `Legion` 179), `RiftboundPlayableCards::fromTrash()`, `PlayCard::originZone()`,
  `withDesignatedOrigin()` (198) ;
- `ZoneTransfer::into()`, `LeaveChain::leave()`, `Cleanup`, `RevealFromDeck` (189 : le passage obligé modèle) ;
- `Burn` (440), `RiftboundTriggerDetector`, `GameEvent` (`entered_trash`, `left_board`).

## Tranches

- **T1 — le passage obligé vers le Trash** (pièce 4) : `LeaveChain::leave()` et `Cleanup` passent par `ZoneTransfer`,
  aucun comportement ne change (Lux / Garen identique graine par graine, série de référence) ; puis le Replacement lu
  en ce point. C'est la tranche qui porte le risque : elle s'écrit et se mesure AVANT les trois autres.
- **T2 — le Skip et le Banish de zone** (pièces 2 et 1) : `ProcedureReplacement` sur `TurnTaskId::DrawCard` ;
  `banish:determiner:all`.
- **T3 — l'origine de jeu au coût imprimé** (pièce 3), schéma d'état et ADR.
- **T4 — la mesure** : couverture globale ET par Set ; paires CPU 30 parties, « avant » graine par graine : Lux
  Proving Grounds / Garen Proving Grounds (identique attendu, série de référence), **`Endless Jinx` / Garen et
  `Endless Riches Jinx` / Garen** (la paire qui bouge le plus — combien de parties posent Endless Riches, combien de
  cartes jouées depuis le Trash, combien bannies par le passage obligé, lu au journal), plus **trois paires qui ne
  jouent PAS la carte** (Vex Champion Deck, Shen Champion Deck, Baron Do Mf Things contre Garen) pour prouver que le
  passage obligé ne déplace rien ailleurs ; 0 gel.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent, playbooks (Endless Jinx et Endless
  Riches Jinx re-dérivés : leurs chaînes changent) ; le relevé de VEN restant pour la 201.

## Sortie attendue

−1 VEN (une impression). Schéma d'état attendu (l'origine de jeu au coût imprimé) — un numéro, un ADR. Aucun ⚖️ :
chaque pièce suit une règle lue.
